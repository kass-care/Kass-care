<?php

namespace App\Services\Billing;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to the Claim.MD API (https://api.claim.md). Every call is a POST
 * with the AccountKey; we ask for JSON back.
 */
class ClaimMdClient
{
    public function configured(): bool
    {
        return filled(config('billing.claimmd.account_key'));
    }

    /** Upload one 837P file. Returns the decoded reply. */
    public function uploadClaimFile(string $x12, string $filename): array
    {
        $response = Http::timeout(60)
            ->acceptJson()
            ->attach('File', $x12, $filename)
            ->post($this->url('/services/upload/'), [
                'AccountKey' => $this->key(),
                'Filename' => $filename,
            ]);

        return $this->decode($response);
    }

    /** Claim acknowledgements / rejections since the last ResponseID. */
    public function responses(string $lastResponseId = '0'): array
    {
        return $this->form('/services/response/', ['ResponseID' => $lastResponseId]);
    }

    /** New remittances (ERAs). */
    public function eraList(): array
    {
        return $this->form('/services/eralist/', ['NewOnly' => '1']);
    }

    /** One remittance, claim by claim. */
    public function eraDetail(string $eraId): array
    {
        return $this->form('/services/eradata/', ['eraid' => $eraId]);
    }

    /** Real-time coverage (eligibility) check. */
    public function eligibility(array $fields): array
    {
        return $this->form('/services/eligdata/', $fields);
    }

    private function form(string $path, array $fields): array
    {
        $response = Http::timeout(60)
            ->acceptJson()
            ->asForm()
            ->post($this->url($path), ['AccountKey' => $this->key()] + $fields);

        return $this->decode($response);
    }

    private function decode($response): array
    {
        if (! $response->successful()) {
            throw new RuntimeException('Claim.MD returned HTTP ' . $response->status());
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Claim.MD sent a reply KassCare could not read.');
        }

        // Claim.MD reports problems as an "error" element.
        $error = self::find($data, 'error');
        if ($error && is_array($error) && (isset($error['error_mesg']) || isset($error['message']))) {
            throw new RuntimeException('Claim.MD: ' . ($error['error_mesg'] ?? $error['message']));
        }

        return $data;
    }

    private function url(string $path): string
    {
        return rtrim((string) config('billing.claimmd.base_url'), '/') . $path;
    }

    private function key(): string
    {
        $key = config('billing.claimmd.account_key');
        if (! $key) {
            throw new RuntimeException('No Claim.MD account key is set (CLAIMMD_ACCOUNT_KEY).');
        }

        return $key;
    }

    /** First value under $key anywhere in a nested reply. */
    public static function find(array $data, string $key)
    {
        if (array_key_exists($key, $data)) {
            return $data[$key];
        }
        foreach ($data as $value) {
            if (is_array($value) && ($found = self::find($value, $key)) !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * All records in a nested reply that contain every one of $keys
     * (Claim.MD may return one record as an object or many as a list).
     */
    public static function records(array $data, array $keys): array
    {
        $out = [];
        $walk = function ($node) use (&$walk, &$out, $keys) {
            if (! is_array($node)) {
                return;
            }
            $isRecord = true;
            foreach ($keys as $k) {
                if (! array_key_exists($k, $node)) {
                    $isRecord = false;
                    break;
                }
            }
            if ($isRecord) {
                $out[] = $node;
            }
            foreach ($node as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($data);

        return $out;
    }
}
