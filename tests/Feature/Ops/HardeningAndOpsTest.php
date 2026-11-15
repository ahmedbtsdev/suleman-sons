<?php

declare(strict_types=1);

use App\Enums\ContentStatus;
use App\Filament\Pages\Backups;
use App\Http\Middleware\SecurityHeaders;
use App\Jobs\RunBackupJob;
use App\Models\ConstructionStage;
use App\Models\Faq;
use App\Providers\HardeningServiceProvider;
use App\Settings\LeadSettings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Unit\Estimator\Support\DbFixture;

// M14 Phase 1: security headers + CSP, sanitizer on save, backups page, scheduler, boot checks; plus the
// ConstructionStage drafts integration.

it('sends the security headers and the public CSP on the site and the API', function (): void {
    $response = $this->get('/api/v1/health');

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'")
        ->toContain("img-src 'self' data: https:")
        ->toContain("style-src 'self' 'unsafe-inline' https://fonts.googleapis.com")
        ->toContain("font-src 'self' https://fonts.gstatic.com")
        ->toContain("script-src 'self' 'unsafe-inline'")
        ->not->toContain('challenges.cloudflare.com')
        ->and($response->headers->has('Strict-Transport-Security'))->toBeFalse();
});

it('adds the captcha host to the CSP only when that provider is enabled', function (): void {
    $settings = app(LeadSettings::class);
    $settings->captcha_provider = 'turnstile';
    $settings->save();

    expect(SecurityHeaders::publicCsp())->toContain('script-src \'self\' \'unsafe-inline\' https://challenges.cloudflare.com')
        ->toContain('frame-src https://challenges.cloudflare.com');
});

it('does not put the public CSP on the Filament panel, which is DENY-framed', function (): void {
    $response = $this->get('/admin/login');

    $response->assertOk()->assertHeader('X-Frame-Options', 'DENY');
    expect($response->headers->has('Content-Security-Policy'))->toBeFalse();
});

it('refuses to boot in production without IP_HASH_KEY', function (): void {
    expect(fn () => HardeningServiceProvider::assertProductionSecrets(''))->toThrow(RuntimeException::class, 'IP_HASH_KEY is required in production');
    HardeningServiceProvider::assertProductionSecrets('abc123');
});

it('sanitizes rich-text fields on save, live and in drafts', function (): void {
    $faq = new Faq;
    $faq->fill([
        'number_label' => '99',
        'question' => ['en' => 'Q?'],
        'answer' => ['en' => '<p onclick="x()">Hi <script>alert(1)</script><a href="#cost-estimator">estimate</a><img src=x onerror=y></p>'],
    ]);
    $faq->save();

    $stored = $faq->fresh()->getTranslation('answer', 'en');
    expect($stored)->toBe('<p>Hi <a href="#cost-estimator">estimate</a></p>');

    $faq->publish();
    $faq->saveDraft(['answer' => ['en' => '<h3>T</h3><iframe src="https://evil"></iframe><strong>ok</strong>']]);
    expect($faq->fresh()->pending_changes['attributes']['answer']['en'])->toBe('<h3>T</h3><strong>ok</strong>');
});

it('ships the no-PHP rule for uploads under /storage', function (): void {
    $htaccess = (string) file_get_contents(storage_path('app/public/.htaccess'));
    expect($htaccess)->toContain('Require all denied')->toContain('php');
    expect((string) file_get_contents(public_path('.htaccess')))->toContain('RewriteRule ^storage/.*\.(php\d?|phtml|phar)$ - [F,L,NC]');
});

it('lists backups, queues "Run backup now" and lets only a super admin download', function (): void {
    seedRoles();
    Storage::fake('backups');
    Storage::disk('backups')->put('sulaimansons/2026-11-14-02-00-00.zip', 'zip-bytes');
    Queue::fake();

    $super = staff('super_admin');
    $admin = staff('admin');

    $this->actingAs(staff('sales'))->get('/admin/backups')->assertForbidden();

    $this->actingAs($admin)->get('/admin/backups')->assertOk()->assertSee('2026-11-14-02-00-00.zip')->assertDontSee('Download');
    Livewire::actingAs($admin)->test(Backups::class)->callAction('runBackup');
    Queue::assertPushed(RunBackupJob::class);
    $this->actingAs($admin)->get(route('ops.backups.download', ['disk' => 'backups', 'file' => '2026-11-14-02-00-00.zip']))->assertForbidden();

    $this->actingAs($super)->get('/admin/backups')->assertSee('Download');
    $download = $this->actingAs($super)->get(route('ops.backups.download', ['disk' => 'backups', 'file' => '2026-11-14-02-00-00.zip']));
    $download->assertOk()->assertDownload('2026-11-14-02-00-00.zip');
    expect($download->streamedContent())->toBe('zip-bytes')
        ->and(Activity::query()->where('log_name', 'export')->where('description', 'Backup downloaded')->exists())->toBeTrue();

    $this->actingAs($super)->get(route('ops.backups.download', ['disk' => 'backups', 'file' => 'missing.zip']))->assertNotFound();
    $this->actingAs($super)->get(route('ops.backups.download', ['disk' => 'local', 'file' => 'x.zip']))->assertNotFound();
});

it('schedules every Phase-1 task of 15.5', function (): void {
    $events = collect(app(Schedule::class)->events())->map(fn ($e): string => preg_replace('/^.*artisan"?\s+/', '', (string) $e->command).' @ '.$e->expression);
    $expected = [
        'schedule:heartbeat' => '* * * * *',
        'queue:work' => '* * * * *',
        'content:publish-scheduled' => '* * * * *',
        'leads:send-followup-reminders' => '*/15 * * * *',
        'leads:daily-digest' => null,
        'backup:clean' => '30 1 * * *',
        'backup:run' => '0 2 * * *',
        'backup:monitor' => '0 6 * * *',
        'activitylog:clean' => '30 4 * * *',
        'estimates:rollup-daily' => '50 4 * * *',
        'estimates:prune-orphans' => '0 5 * * *',
        'leads:prune-spam' => '10 5 * * *',
        'content:prune-revisions' => '20 5 * * *',
        'model:prune' => '0 0 * * *',
        'queue:prune-failed' => '0 0 * * *',
        'queue:prune-batches' => '0 0 * * *',
    ];

    foreach ($expected as $command => $cron) {
        $match = $events->first(fn (string $e): bool => str_starts_with($e, $command));
        expect($match)->not->toBeNull("{$command} is scheduled");
        if ($cron !== null) {
            expect($match)->toEndWith('@ '.$cron);
        }
    }
});

it('runs ConstructionStage through drafts and revisions (status is the ContentStatus enum)', function (): void {
    DbFixture::seedConfig();
    $stage = ConstructionStage::query()->where('key', 'red_structure')->firstOrFail();

    expect($stage->status)->toBe(ContentStatus::Published)
        ->and($stage->revisions()->count())->toBe(1);

    $stage->saveDraft(['summary' => ['en' => 'Changed summary']]);
    expect($stage->fresh()->getTranslation('summary', 'en'))->not->toBe('Changed summary')
        ->and($stage->fresh()->hasPendingChanges())->toBeTrue();

    $stage->fresh()->publish();
    expect($stage->fresh()->getTranslation('summary', 'en'))->toBe('Changed summary')
        ->and($stage->revisions()->count())->toBe(2);

    // Re-seeding never overwrites edited copy.
    DbFixture::seedConfig();
    expect($stage->fresh()->getTranslation('summary', 'en'))->toBe('Changed summary');
});
