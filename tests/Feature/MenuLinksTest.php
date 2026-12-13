<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\User;
use Tests\TestCase;

/** Every link in every role's menu opens (no "not allowed" or error pages). Uses the demo home. */
class MenuLinksTest extends TestCase
{
    public function test_menu_links_open_for_each_role(): void
    {
        config(['security.two_factor.enabled' => false]);
        if (! Facility::where('name', 'Evergreen Demo Home (sample data)')->exists()) {
            $this->artisan('kasscare:demo', ['email' => 'demo@example.com']);
        }
        $f = Facility::where('name', 'Evergreen Demo Home (sample data)')->firstOrFail();
        $bad = [];
        foreach (['admin', 'caregiver', 'provider', 'family'] as $role) {
            $user = $role === 'provider'
                ? User::where('role', 'provider')->whereIn('id', \DB::table('facility_provider')->where('facility_id', $f->id)->pluck('provider_id'))->first()
                : User::where('role', $role)->where('facility_id', $f->id)->whereNull('deactivated_at')->first();
            if (! $user) {
                continue;
            }
            $this->followingRedirects();
            $html = $this->actingAs($user)->withSession(['facility_id' => $f->id])->get('/dashboard')->getContent();
            preg_match_all('~<a\s[^>]*href="(?:https?://localhost)?(/[^"#]*)"~', $html, $m);
            $links = array_unique(array_filter($m[1], fn ($h) => ! str_contains($h, '.pdf') && ! str_contains($h, '.zip') && ! str_contains($h, '/invoice/')));
            foreach ($links as $href) {
                $path = parse_url(html_entity_decode($href), PHP_URL_PATH) ?: '/';
                if (str_contains($path, 'logout')) {
                    continue;
                }
                $code = $this->actingAs($user)->withSession(['facility_id' => $f->id])->get($path)->getStatusCode();
                if ($code >= 400) {
                    $bad[] = "{$role}: {$path} -> {$code}";
                }
            }
            $this->assertNotEmpty($links, "no menu links found for {$role}");
        }
        $this->assertSame([], $bad, implode("\n", $bad));
    }
}
