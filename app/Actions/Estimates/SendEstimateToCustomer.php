<?php

declare(strict_types=1);

namespace App\Actions\Estimates;

use App\Enums\NotificationEvent;
use App\Jobs\Middleware\ConfigureMailFromSettings;
use App\Models\EmailLog;
use App\Models\Estimate;
use App\Notifications\EstimateCustomerNotification;
use App\Services\Mail\TemplateRenderer;
use App\Services\Notifications\RuleEngine;
use App\Settings\EstimatorSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

/**
 * 7.10: queued job that generates the estimate PDF and mails it to the customer (template estimate_customer,
 * PDF attached). Skipped when EstimatorSettings.email_pdf_enabled is off or the template is inactive.
 * Sets estimates.emailed_at (so the 30-day prune keeps it), writes email_logs and fires estimate.emailed.
 */
final class SendEstimateToCustomer implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(public Estimate $estimate, public string $email, public string $customerName)
    {
        $this->onQueue('mail');
        $this->afterCommit();
    }

    /** Whether "email me a copy" can be offered/sent at all. */
    public static function enabled(): bool
    {
        try {
            $on = app(EstimatorSettings::class)->email_pdf_enabled;
        } catch (Throwable) {
            $on = true;
        }

        return $on && app(TemplateRenderer::class)->isActive('estimate_customer');
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new ConfigureMailFromSettings];
    }

    public function handle(GenerateEstimatePdf $pdf): void
    {
        if (! self::enabled() || ! filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $path = $pdf->handle($this->estimate, $this->customerName);
        $subject = 'Estimate '.$this->estimate->reference;
        $error = null;

        try {
            Notification::route('mail', $this->email)->notifyNow(new EstimateCustomerNotification($this->estimate, $this->customerName, $path));
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        EmailLog::query()->create([
            'template_key' => 'estimate_customer',
            'to_address' => $this->email,
            'subject' => $subject,
            'status' => $error === null ? 'sent' : 'failed',
            'error' => $error,
            'related_type' => $this->estimate->getMorphClass(),
            'related_id' => $this->estimate->getKey(),
            'sent_at' => now(),
        ]);

        if ($error !== null) {
            Log::channel('leads')->warning('estimate email failed', ['estimate' => $this->estimate->reference]);
            throw new RuntimeException($error);
        }

        $this->estimate->forceFill(['emailed_at' => now()])->saveQuietly();

        if ($this->estimate->lead !== null) {
            $this->estimate->lead->notes()->create([
                'type' => 'note',
                'body' => "Estimate {$this->estimate->reference} emailed to the customer (PDF attached).",
                'occurred_at' => now(),
            ]);

            app(RuleEngine::class)->dispatch(NotificationEvent::EstimateEmailed->value, [
                'lead' => $this->estimate->lead,
                'title' => "Estimate {$this->estimate->reference} emailed to {$this->estimate->lead->name}",
            ]);
        }
    }
}
