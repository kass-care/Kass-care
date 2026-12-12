<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Private-pay invoices a home sends to a resident's family, paid by card
 * or bank through the home's own Stripe account (Stripe Connect), or
 * marked paid by hand for cash and checks.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('facility_id')->index();
                $table->unsignedBigInteger('client_id')->index();
                $table->string('number', 30);
                $table->string('bill_to_name', 120);
                $table->string('bill_to_email', 190)->nullable();
                $table->date('issue_date');
                $table->date('due_date')->nullable();
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->json('items');
                $table->integer('total_cents')->default(0);
                $table->integer('amount_paid_cents')->default(0);
                $table->string('status', 20)->default('draft'); // draft, sent, paid, void
                $table->string('public_token', 64)->unique();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('paid_method', 20)->nullable(); // card, bank, cash, check, other
                $table->string('stripe_checkout_session_id', 120)->nullable();
                $table->string('stripe_payment_intent_id', 120)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->unique(['facility_id', 'number']);
            });
        }

        Schema::table('facilities', function (Blueprint $table) {
            if (! Schema::hasColumn('facilities', 'stripe_connect_id')) {
                $table->string('stripe_connect_id', 60)->nullable();
            }
            if (! Schema::hasColumn('facilities', 'stripe_connect_ready')) {
                $table->boolean('stripe_connect_ready')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::table('facilities', function (Blueprint $table) {
            foreach (['stripe_connect_id', 'stripe_connect_ready'] as $c) {
                if (Schema::hasColumn('facilities', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
