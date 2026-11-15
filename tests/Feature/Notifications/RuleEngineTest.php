<?php

declare(strict_types=1);

use App\Actions\Leads\ChangeLeadStatus;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\NotificationRule;
use App\Notifications\Leads\LeadAssignedNotification;
use App\Notifications\Leads\NewLeadNotification;
use App\Notifications\Leads\RepeatSubmissionNotification;
use App\Notifications\RuleEventNotification;
use App\Services\Leads\LeadRouter;
use App\Services\Notifications\RuleEngine;
use App\Settings\LeadSettings;
use App\Settings\NotificationSettings;
use Database\Seeders\NotificationRuleSeeder;
use Illuminate\Support\Facades\Notification;

// 9.4 RuleEngine (M10): seeded defaults = Phase-1 behaviour; "a rule Commercial → user X assigns and notifies".

function ruleEnquiry(array $overrides = []): array
{
    return array_merge([
        'name' => 'Bilal Ahmed', 'phone' => '0300 7654321', 'location' => 'Satellite Town, Gujranwala',
        'projectType' => 'New House', 'plotSize' => '10 Marla', 'form_elapsed_ms' => '9000', 'source' => 'enquiry_form',
    ], $overrides);
}

beforeEach(function (): void {
    Notification::fake();
    seedRoles();
    $this->admin = staff('admin');
    $this->sales = staff('sales', ['accepts_leads' => true]);
    $this->salesOff = staff('sales', ['accepts_leads' => false]);
    $this->inactiveAdmin = staff('admin', ['is_active' => false]);
});

it('seeds the three 9.4 default rules (create-only)', function (): void {
    expect(NotificationRule::query()->orderBy('id')->pluck('event')->all())
        ->toBe(['lead.created', 'lead.repeat_submission', 'review.submitted']);

    NotificationRule::query()->where('event', 'lead.created')->update(['is_active' => false]);
    (new NotificationRuleSeeder)->run();
    expect(NotificationRule::query()->count())->toBe(3)
        ->and(NotificationRule::query()->where('event', 'lead.created')->value('is_active'))->toBeFalse();
});

it('reproduces the Phase-1 defaults: admins + accepting sales by mail + database, extra emails by mail', function (): void {
    $settings = app(NotificationSettings::class);
    $settings->extra_lead_emails = ['owner@example.com', 'not-an-email'];
    $settings->save();

    $this->post('/api/v1/enquiries', ruleEnquiry())->assertStatus(201);

    Notification::assertSentTo($this->admin, NewLeadNotification::class, fn (NewLeadNotification $n, array $channels) => $channels === ['mail', 'database']);
    Notification::assertSentTo($this->sales, NewLeadNotification::class);
    Notification::assertNotSentTo([$this->salesOff, $this->inactiveAdmin], NewLeadNotification::class);
    Notification::assertSentOnDemand(NewLeadNotification::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'owner@example.com' && $channels === ['mail']);
    Notification::assertSentOnDemandTimes(NewLeadNotification::class, 1);

    expect(app(LeadRouter::class)->leadRecipients()->pluck('id')->sort()->values()->all())
        ->toBe(collect([$this->admin->id, $this->sales->id])->sort()->values()->all());
});

it('M10: a rule "Commercial → user X" assigns the lead to X and notifies X', function (): void {
    $bilal = staff('sales', ['accepts_leads' => false, 'name' => 'Bilal']);
    NotificationRule::query()->create([
        'name' => 'Commercial → Bilal', 'event' => 'lead.created', 'sort' => 10,
        'conditions' => ['project_type' => ['Commercial Construction']],
        'actions' => ['assign_to_user_id' => $bilal->id, 'notify_users' => [$bilal->id], 'channels' => ['mail', 'database']],
    ]);

    $this->post('/api/v1/enquiries', ruleEnquiry(['projectType' => 'Commercial Construction']))->assertStatus(201);
    $commercial = Lead::query()->sole();

    expect($commercial->assigned_to)->toBe($bilal->id)->and($commercial->assigned_at)->not->toBeNull();
    Notification::assertSentTo($bilal, LeadAssignedNotification::class, fn ($n) => $n->assignedByName === 'Rule: Commercial → Bilal' && $n->lead->is($commercial));
    Notification::assertSentTo($bilal, NewLeadNotification::class);
    Notification::assertSentTo($this->admin, NewLeadNotification::class); // the default rule still runs

    // A non-commercial lead is not assigned and Bilal is not told about it.
    Notification::fake();
    $this->post('/api/v1/enquiries', ruleEnquiry(['phone' => '0311 2223334', 'projectType' => 'New House']))->assertStatus(201);
    $house = Lead::query()->where('project_type', 'New House')->sole();
    expect($house->assigned_to)->toBeNull();
    Notification::assertNotSentTo($bilal, NewLeadNotification::class);
});

it('applies a rule assignment before the round robin, and the round robin otherwise', function (): void {
    $settings = app(LeadSettings::class);
    $settings->assignment_mode = 'round_robin';
    $settings->save();
    $x = staff('sales', ['accepts_leads' => false]);
    NotificationRule::query()->create(['name' => 'Estimator → X', 'event' => 'lead.created', 'sort' => 5,
        'conditions' => ['source' => ['estimator']], 'actions' => ['assign_to_user_id' => $x->id, 'channels' => ['database']]]);

    $this->post('/api/v1/enquiries', ruleEnquiry(['source' => 'estimator']))->assertStatus(201);
    $this->post('/api/v1/enquiries', ruleEnquiry(['phone' => '0311 2223334']))->assertStatus(201);

    expect(Lead::query()->where('source', 'estimator')->value('assigned_to'))->toBe($x->id)
        ->and(Lead::query()->where('source', 'enquiry_form')->value('assigned_to'))->toBe($this->sales->id);
});

it('matches source, project type, city (contains, case-insensitive) and status; an unknown condition never matches', function (): void {
    $lead = Lead::factory()->create(['source' => 'estimator', 'project_type' => 'Commercial Construction', 'city_location' => 'DHA, Lahore', 'status' => 'new']);
    $rule = fn (array $conditions): NotificationRule => new NotificationRule(['conditions' => $conditions, 'actions' => []]);
    $ctx = ['lead' => $lead];

    expect(RuleEngine::matches($rule([]), $ctx))->toBeTrue()
        ->and(RuleEngine::matches($rule(['source' => ['estimator'], 'city_contains' => 'lahore']), $ctx))->toBeTrue()
        ->and(RuleEngine::matches($rule(['project_type' => ['commercial construction'], 'status' => ['new', 'contacted']]), $ctx))->toBeTrue()
        ->and(RuleEngine::matches($rule(['source' => ['assistant']]), $ctx))->toBeFalse()
        ->and(RuleEngine::matches($rule(['city_contains' => 'Karachi']), $ctx))->toBeFalse()
        ->and(RuleEngine::matches($rule(['status' => ['won']]), $ctx))->toBeFalse()
        ->and(RuleEngine::matches($rule(['budget_over' => 1]), $ctx))->toBeFalse()
        ->and(RuleEngine::matches($rule(['source' => ['estimator']]), []))->toBeFalse(); // no lead in the context
});

it('honours sort order and stop_processing, ignores inactive rules and merges channels per user', function (): void {
    NotificationRule::query()->create(['name' => 'Inactive', 'event' => 'lead.created', 'sort' => 1, 'is_active' => false,
        'actions' => ['notify_users' => [$this->salesOff->id], 'channels' => ['database']]]);
    NotificationRule::query()->create(['name' => 'Lahore stop', 'event' => 'lead.created', 'sort' => 10, 'stop_processing' => true,
        'conditions' => ['city_contains' => 'lahore'], 'actions' => ['notify_users' => [$this->admin->id], 'channels' => ['database']]]);
    NotificationRule::query()->create(['name' => 'Everyone mail', 'event' => 'lead.created', 'sort' => 20,
        'actions' => ['notify_users' => [$this->admin->id], 'channels' => ['mail']]]);

    $lahore = Lead::factory()->create(['city_location' => 'Lahore']);
    $plan = app(RuleEngine::class)->evaluate('lead.created', ['lead' => $lahore]);
    expect($plan->userIds())->toBe([$this->admin->id])
        ->and($plan->users[$this->admin->id]['channels'])->toBe(['database']);

    $other = Lead::factory()->create(['city_location' => 'Gujranwala']);
    $plan = app(RuleEngine::class)->evaluate('lead.created', ['lead' => $other]);
    expect($plan->users[$this->admin->id]['channels'])->toEqualCanonicalizing(['mail', 'database']) // "Everyone mail" + default rule
        ->and($plan->userIds())->not->toContain($this->salesOff->id);
});

it('sends nothing for spam leads', function (): void {
    $spam = Lead::factory()->status('spam')->create();

    expect(app(RuleEngine::class)->evaluate('lead.created', ['lead' => $spam])->isEmpty())->toBeTrue();
});

it('routes a repeat submission to the assignee, or to the rule-1 roles when unassigned (database only)', function (): void {
    $assigned = Lead::factory()->create(['assigned_to' => $this->sales->id]);
    app(LeadRouter::class)->repeatSubmission($assigned, 'SS-L-2026-00077', 'Estimator', null);
    Notification::assertSentTo($this->sales, RepeatSubmissionNotification::class, fn ($n, array $channels) => $channels === ['database']);
    Notification::assertNotSentTo($this->admin, RepeatSubmissionNotification::class);

    Notification::fake();
    $unassigned = Lead::factory()->create();
    app(LeadRouter::class)->repeatSubmission($unassigned, 'SS-L-2026-00078', 'Estimator', null);
    Notification::assertSentTo([$this->admin, $this->sales], RepeatSubmissionNotification::class);
    Notification::assertNotSentTo($this->salesOff, RepeatSubmissionNotification::class);
});

it('fires lead.status_changed rules with a generic notification', function (): void {
    NotificationRule::query()->create(['name' => 'Won → admins', 'event' => 'lead.status_changed', 'sort' => 1,
        'conditions' => ['status' => ['won']], 'actions' => ['notify_roles' => ['admin'], 'channels' => ['database']]]);
    $lead = Lead::factory()->status('quoted')->create();

    app(ChangeLeadStatus::class)->handle($lead, LeadStatus::Won, $this->admin);

    Notification::assertSentTo($this->admin, RuleEventNotification::class, fn (RuleEventNotification $n) => str_contains($n->title, $lead->reference) && $n->channels === ['database']);
});

it('the review.submitted default rule notifies admins (for the reviews module)', function (): void {
    app(RuleEngine::class)->dispatch('review.submitted', ['title' => 'New review', 'body' => 'Pending approval', 'url' => 'https://example.com/admin/reviews/1']);

    Notification::assertSentTo($this->admin, RuleEventNotification::class, fn (RuleEventNotification $n) => $n->title === 'New review');
    Notification::assertNotSentTo($this->sales, RuleEventNotification::class);
});
