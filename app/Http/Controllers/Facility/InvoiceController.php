<?php

namespace App\Http\Controllers\Facility;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Facility;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\InvoiceIssued;
use App\Support\StripeConnect;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/**
 * Private-pay billing: the home invoices a resident's family each month.
 * Families pay online by card or bank into the home's own Stripe account,
 * or the home marks cash and checks as paid.
 */
class InvoiceController extends Controller
{
    private function facility(): Facility
    {
        $id = Tenant::selectedFacilityId(auth()->user());
        abort_unless($id, 403, 'Please choose a facility first.');

        return Facility::findOrFail($id);
    }

    private function invoice(Facility $facility, $id): Invoice
    {
        return Invoice::where('facility_id', $facility->id)->findOrFail($id);
    }

    public function index(Request $request)
    {
        $facility = $this->facility();
        $status = $request->input('status');
        $invoices = Invoice::with('client')->where('facility_id', $facility->id)
            ->when(in_array($status, ['draft', 'sent', 'paid', 'void'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('issue_date')->orderByDesc('id')->paginate(30)->withQueryString();

        $open = Invoice::where('facility_id', $facility->id)->where('status', 'sent')->get();
        $tz = config('app.local_timezone');
        $totals = [
            'outstanding' => $open->sum(fn ($i) => $i->balanceCents()),
            'overdue' => $open->filter->isOverdue()->sum(fn ($i) => $i->balanceCents()),
            'paid_month' => (int) Invoice::where('facility_id', $facility->id)->where('status', 'paid')
                ->where('paid_at', '>=', now($tz)->startOfMonth()->utc())->sum('amount_paid_cents'),
        ];

        return view('facility.invoices.index', compact('facility', 'invoices', 'totals', 'status'));
    }

    public function create(Request $request)
    {
        $facility = $this->facility();
        $residents = Client::withoutGlobalScopes()->where('facility_id', $facility->id)->orderBy('name')->get();
        $tz = config('app.local_timezone');
        $month = now($tz)->startOfMonth();
        $clientId = $request->integer('client_id') ?: null;

        // The family member on file, if there is one, is who gets the bill.
        $family = User::where('role', 'family')->whereIn('client_id', $residents->pluck('id'))->get()->keyBy('client_id');

        $invoice = new Invoice([
            'client_id' => $clientId,
            'issue_date' => now($tz)->toDateString(),
            'due_date' => now($tz)->addDays(15)->toDateString(),
            'period_start' => $month->toDateString(),
            'period_end' => $month->copy()->endOfMonth()->toDateString(),
            'items' => [['description' => 'Room, board and care — ' . $month->format('F Y'), 'qty' => 1, 'unit_cents' => 0]],
        ]);

        return view('facility.invoices.form', compact('facility', 'residents', 'invoice', 'family'));
    }

    public function store(Request $request)
    {
        $facility = $this->facility();
        $data = $this->validated($request, $facility);

        $invoice = Invoice::create($data + [
            'facility_id' => $facility->id,
            'number' => Invoice::nextNumber($facility->id),
            'status' => 'draft',
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('facility.invoices.show', $invoice)->with('success', 'Invoice saved as a draft. Check it, then press Send.');
    }

    public function show($id)
    {
        $facility = $this->facility();
        $invoice = $this->invoice($facility, $id);

        return view('facility.invoices.show', compact('facility', 'invoice'));
    }

    public function edit($id)
    {
        $facility = $this->facility();
        $invoice = $this->invoice($facility, $id);
        abort_unless(in_array($invoice->status, ['draft', 'sent'], true) && ! $invoice->amount_paid_cents, 403, 'Paid or void invoices cannot be changed.');
        $residents = Client::withoutGlobalScopes()->where('facility_id', $facility->id)->orderBy('name')->get();
        $family = User::where('role', 'family')->whereIn('client_id', $residents->pluck('id'))->get()->keyBy('client_id');

        return view('facility.invoices.form', compact('facility', 'residents', 'invoice', 'family'));
    }

    public function update(Request $request, $id)
    {
        $facility = $this->facility();
        $invoice = $this->invoice($facility, $id);
        abort_unless(in_array($invoice->status, ['draft', 'sent'], true) && ! $invoice->amount_paid_cents, 403, 'Paid or void invoices cannot be changed.');
        $invoice->update($this->validated($request, $facility));

        return redirect()->route('facility.invoices.show', $invoice)->with('success', 'Invoice updated.');
    }

    /** Email the family a link to view and pay. */
    public function send($id)
    {
        $facility = $this->facility();
        $invoice = $this->invoice($facility, $id);
        abort_if(in_array($invoice->status, ['paid', 'void'], true), 403);
        if (! $invoice->bill_to_email) {
            return back()->with('error', 'Add the family\'s email address first (press Edit).');
        }
        if ($invoice->total_cents <= 0) {
            return back()->with('error', 'The invoice total is $0. Add the amount first.');
        }

        try {
            Notification::route('mail', $invoice->bill_to_email)->notify(new InvoiceIssued($invoice));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The email could not be sent. Please try again in a few minutes.');
        }
        $invoice->forceFill(['status' => 'sent', 'sent_at' => now()])->save();

        return back()->with('success', 'Invoice emailed to ' . $invoice->bill_to_email . '.');
    }

    public function markPaid(Request $request, $id)
    {
        $facility = $this->facility();
        $invoice = $this->invoice($facility, $id);
        abort_if(in_array($invoice->status, ['paid', 'void'], true), 403);
        $data = $request->validate([
            'method' => ['required', 'in:cash,check,bank,card,other'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);
        $cents = isset($data['amount']) ? (int) round($data['amount'] * 100) : null;
        if ($cents !== null && $cents > $invoice->balanceCents()) {
            return back()->withErrors(['amount' => 'That is more than the balance of ' . Invoice::money($invoice->balanceCents()) . '.']);
        }
        if (! empty($data['reference'])) {
            $invoice->notes = trim(($invoice->notes ? $invoice->notes . "\n" : '') . 'Payment ' . Invoice::METHODS[$data['method']] . ': ' . $data['reference']);
        }
        if ($invoice->status === 'draft') {
            $invoice->status = 'sent';
        }
        $invoice->markPaid($data['method'], $cents);

        return back()->with('success', $invoice->status === 'paid' ? 'Marked as paid.' : 'Payment recorded. Balance: ' . Invoice::money($invoice->balanceCents()) . '.');
    }

    public function void($id)
    {
        $facility = $this->facility();
        $invoice = $this->invoice($facility, $id);
        abort_if($invoice->status === 'paid' || $invoice->amount_paid_cents > 0, 403, 'An invoice with payments cannot be voided. Refund it in Stripe instead.');
        $invoice->forceFill(['status' => 'void'])->save();

        return back()->with('success', 'Invoice voided.');
    }

    /** Next month's invoices for every resident, copied from their last invoice. */
    public function copyLastMonth()
    {
        $facility = $this->facility();
        $tz = config('app.local_timezone');
        $month = now($tz)->startOfMonth();
        $made = 0;

        $lastPerClient = Invoice::where('facility_id', $facility->id)->where('status', '!=', 'void')
            ->orderByDesc('issue_date')->orderByDesc('id')->get()->unique('client_id');

        foreach ($lastPerClient as $last) {
            $already = Invoice::where('facility_id', $facility->id)->where('client_id', $last->client_id)
                ->whereDate('period_start', $month->toDateString())->exists();
            if ($already || ! Client::withoutGlobalScopes()->current()->where('facility_id', $facility->id)->whereKey($last->client_id)->exists()) {
                continue;
            }
            $items = array_map(function ($it) use ($month) {
                $it['description'] = preg_replace('/\b(January|February|March|April|May|June|July|August|September|October|November|December) \d{4}\b/', $month->format('F Y'), $it['description']);

                return $it;
            }, $last->items ?? []);
            Invoice::create([
                'facility_id' => $facility->id,
                'client_id' => $last->client_id,
                'number' => Invoice::nextNumber($facility->id),
                'bill_to_name' => $last->bill_to_name,
                'bill_to_email' => $last->bill_to_email,
                'issue_date' => now($tz)->toDateString(),
                'due_date' => now($tz)->addDays(15)->toDateString(),
                'period_start' => $month->toDateString(),
                'period_end' => $month->copy()->endOfMonth()->toDateString(),
                'items' => $items,
                'total_cents' => Invoice::totalOf($items),
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);
            $made++;
        }

        return redirect()->route('facility.invoices.index', ['status' => 'draft'])
            ->with($made ? 'success' : 'error', $made ? "{$made} draft " . str('invoice')->plural($made) . ' made for ' . $month->format('F') . '. Check them, then send.' : 'Nothing to copy: every resident already has a ' . $month->format('F') . ' invoice, or there are no earlier invoices.');
    }

    // ---- Getting paid online (Stripe Connect) ----

    public function payments()
    {
        $facility = $this->facility();
        if ($facility->stripe_connect_id && ! $facility->stripe_connect_ready && StripeConnect::configured()) {
            try {
                StripeConnect::refresh($facility);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return view('facility.invoices.payments', ['facility' => $facility->fresh()]);
    }

    public function connect()
    {
        $facility = $this->facility();
        if (! StripeConnect::configured()) {
            return redirect()->route('facility.invoices.payments')->with('error', 'Online payments are not switched on for KassCare yet. Please try again later.');
        }
        try {
            return redirect()->away(StripeConnect::onboardingUrl($facility, route('facility.invoices.payments'), route('facility.invoices.connect')));
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('facility.invoices.payments')->with('error', 'Stripe could not start the sign-up. Please try again, or call KassCare support.');
        }
    }

    public function stripeDashboard()
    {
        $facility = $this->facility();
        abort_unless($facility->stripe_connect_id, 404);
        try {
            return redirect()->away(StripeConnect::dashboardUrl($facility));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Please finish the Stripe sign-up first.');
        }
    }

    private function validated(Request $request, Facility $facility): array
    {
        $data = $request->validate([
            'client_id' => ['required', 'integer'],
            'bill_to_name' => ['required', 'string', 'max:120'],
            'bill_to_email' => ['nullable', 'email', 'max:190'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.description' => ['nullable', 'string', 'max:200'],
            'items.*.qty' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'items.*.amount' => ['nullable', 'numeric', 'min:-100000', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], ['items.*.amount' => 'price', 'items.*.qty' => 'quantity']);

        abort_unless(Client::withoutGlobalScopes()->where('facility_id', $facility->id)->whereKey($data['client_id'])->exists(), 403);

        $items = [];
        foreach ($data['items'] as $it) {
            $desc = trim((string) ($it['description'] ?? ''));
            if ($desc === '') {
                continue;
            }
            $items[] = ['description' => $desc, 'qty' => (float) ($it['qty'] ?? 1) ?: 1, 'unit_cents' => (int) round(((float) ($it['amount'] ?? 0)) * 100)];
        }
        if (! $items) {
            throw \Illuminate\Validation\ValidationException::withMessages(['items' => 'Add at least one line with a description.']);
        }
        $total = Invoice::totalOf($items);
        if ($total < 0) {
            throw \Illuminate\Validation\ValidationException::withMessages(['items' => 'The total cannot be below $0.']);
        }

        return [
            'client_id' => (int) $data['client_id'],
            'bill_to_name' => $data['bill_to_name'],
            'bill_to_email' => $data['bill_to_email'] ?? null,
            'issue_date' => $data['issue_date'],
            'due_date' => $data['due_date'] ?? null,
            'period_start' => $data['period_start'] ?? null,
            'period_end' => $data['period_end'] ?? null,
            'items' => $items,
            'total_cents' => $total,
            'notes' => $data['notes'] ?? null,
        ];
    }
}
