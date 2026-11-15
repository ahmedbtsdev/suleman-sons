<?php

declare(strict_types=1);

namespace App\Providers;

use App\Listeners\AuthAuditSubscriber;
use App\Policies\ActivityPolicy;
use App\Services\Mail\MailConfigurator;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Password policy (5.3). uncompromised() calls the HIBP range API; it is only
        // enabled in production so local runs and tests never depend on the network.
        Password::defaults(function () {
            $rule = Password::min(12)->mixedCase()->numbers()->symbols();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        Event::subscribe(AuthAuditSubscriber::class);

        // Runtime SMTP from MailSettings (9.2): on boot and before every queued job.
        $this->app->booted(fn () => app(MailConfigurator::class)->apply());
        Event::listen(JobProcessing::class, fn () => app(MailConfigurator::class)->apply());

        Gate::policy(Activity::class, ActivityPolicy::class);
    }
}
