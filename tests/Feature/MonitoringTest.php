<?php

namespace Tests\Feature;

use App\Support\ErrorAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Crash emails (no patient information, not repeated) and the daily health check. */
class MonitoringTest extends TestCase
{
    public function test_crash_email_has_no_patient_details_and_is_not_repeated(): void
    {
        Cache::flush();
        $this->app['env'] = 'production';
        config(['monitoring.alert_email' => 'ops@example.com', 'mail.default' => 'array']);

        $e = new \RuntimeException('SQL failed for patient Mary Otieno DOB 1944-03-02');
        ErrorAlert::report($e);
        ErrorAlert::report($e); // same error again: no second email
        ErrorAlert::report(new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('nope')); // a normal 404 is ignored

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $body = $messages[0]->getOriginalMessage()->getTextBody();
        $this->assertStringContainsString('RuntimeException', $body);
        $this->assertStringContainsString('MonitoringTest.php', $body);
        $this->assertStringNotContainsString('Mary', $body);
        $this->assertStringNotContainsString('1944', $body);
    }

    public function test_health_check_runs_and_reports(): void
    {
        $this->artisan('kasscare:health')->expectsOutputToContain('Off-site backup copies are not set up yet.');
    }
}
