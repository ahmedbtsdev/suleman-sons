<?php

declare(strict_types=1);

use App\Enums\LeadStatus;
use App\Filament\Pages\LeadBoard;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Models\Lead;
use App\Models\LeadStatusHistory;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

// Phase 2 Kanban LeadBoard (8.2, track I): columns per LeadStatus, moves through ChangeLeadStatus with
// history, workflow and LeadPolicy; LeadResource row scope and PII masking.

beforeEach(function (): void {
    Notification::fake();
    seedRoles();
    $this->admin = staff('admin');
});

function boardLead(array $attributes = []): Lead
{
    $lead = Lead::factory()->create();
    $lead->forceFill($attributes)->saveQuietly();

    return $lead->fresh();
}

function boardColumns(): array
{
    return collect(Livewire::test(LeadBoard::class)->instance()->columns())->keyBy('status')->all();
}

it('has one column per LeadStatus with counts and cards', function (): void {
    $this->actingAs($this->admin);
    boardLead(['status' => 'new']);
    boardLead(['status' => 'new']);
    boardLead(['status' => 'quoted']);
    boardLead(['status' => 'spam', 'is_spam' => true]);

    $columns = boardColumns();
    expect(array_keys($columns))->toBe(array_map(fn (LeadStatus $s): string => $s->value, LeadStatus::cases()))
        ->and($columns['new']['count'])->toBe(2)
        ->and($columns['new']['cards'])->toHaveCount(2)
        ->and($columns['quoted']['count'])->toBe(1)
        ->and($columns['spam']['count'])->toBe(1)
        ->and($columns['won']['count'])->toBe(0);

    $card = $columns['new']['cards'][0];
    expect($card['can_move'])->toBeTrue()
        ->and(array_column($card['allowed'], 'value'))->toBe(['contacted', 'on_hold', 'spam']);

    $this->get('/admin/lead-board')->assertOk()->assertSee('Lead board')->assertSee('x-on:dragstart', false)->assertSee('Move to…');
});

it('scopes the board like LeadResource: sales see assigned + unassigned leads only', function (): void {
    $sales = staff('sales');
    $other = staff('sales');
    $mine = boardLead(['assigned_to' => $sales->id]);
    $open = boardLead(['assigned_to' => null]);
    $theirs = boardLead(['assigned_to' => $other->id]);

    $this->actingAs($sales);
    $refs = collect(boardColumns()['new']['cards'])->pluck('reference')->all();
    expect($refs)->toContain($mine->reference, $open->reference)->not->toContain($theirs->reference);

    // "Only my leads".
    $onlyMine = Livewire::test(LeadBoard::class)->set('onlyMine', true)->instance()->columns();
    expect(collect($onlyMine)->firstWhere('status', 'new')['cards'])->toHaveCount(1);

    // A direct Livewire call on someone else's lead changes nothing.
    Livewire::test(LeadBoard::class)->call('moveLead', $theirs->id, 'contacted')->assertNotified('You may not change this lead');
    expect($theirs->fresh()->status)->toBe(LeadStatus::New);
});

it('masks phones exactly like LeadResource and gives viewers a read-only board', function (): void {
    $lead = boardLead(['phone' => '0300 1234567']);

    $this->actingAs(staff('viewer'));
    $card = boardColumns()['new']['cards'][0];
    expect($card['phone'])->not->toBe('0300 1234567')->toContain('•')
        ->and($card['can_move'])->toBeFalse()
        ->and($card['allowed'])->toBe([]);
    $this->get('/admin/lead-board')->assertOk()->assertDontSee('0300 1234567')->assertDontSee('x-on:dragstart', false)->assertDontSee('Move to…');

    Livewire::test(LeadBoard::class)->call('moveLead', $lead->id, 'contacted')->assertNotified('You may not change this lead');
    expect($lead->fresh()->status)->toBe(LeadStatus::New);

    $this->actingAs(staff('sales'));
    expect(boardColumns()['new']['cards'][0]['phone'])->toBe('0300 1234567');
});

it('moves a card through ChangeLeadStatus: history, activity and first_contacted_at', function (): void {
    $this->actingAs($this->admin);
    $lead = boardLead();

    Livewire::test(LeadBoard::class)->call('moveLead', $lead->id, 'contacted')->assertNotified("{$lead->reference} moved to Contacted");

    $fresh = $lead->fresh();
    expect($fresh->status)->toBe(LeadStatus::Contacted)
        ->and($fresh->first_contacted_at)->not->toBeNull()
        ->and(LeadStatusHistory::query()->where('lead_id', $lead->id)->where('from_status', 'new')->where('to_status', 'contacted')->where('user_id', $this->admin->id)->exists())->toBeTrue()
        ->and(Activity::query()->where('log_name', 'leads')->where('event', 'status_changed')->where('subject_id', $lead->id)->exists())->toBeTrue();
});

it('rejects a move the 8.2 workflow does not allow', function (): void {
    $this->actingAs($this->admin);
    $lead = boardLead();

    Livewire::test(LeadBoard::class)->call('moveLead', $lead->id, 'won')->assertNotified('Status not changed');
    Livewire::test(LeadBoard::class)->call('moveLead', $lead->id, 'bogus');

    expect($lead->fresh()->status)->toBe(LeadStatus::New)
        ->and(LeadStatusHistory::query()->where('lead_id', $lead->id)->count())->toBe(0);
});

it('asks for the lost reason before moving to lost, and the optional value for won', function (): void {
    $this->actingAs($this->admin);
    $lost = boardLead(['status' => 'contacted']);
    $won = boardLead(['status' => 'quoted']);

    Livewire::test(LeadBoard::class)
        ->call('moveLead', $lost->id, 'lost')
        ->assertActionMounted('completeMove');
    expect($lost->fresh()->status)->toBe(LeadStatus::Contacted); // nothing happens until the modal is submitted

    Livewire::test(LeadBoard::class)
        ->callAction('completeMove', data: ['lost_reason' => null], arguments: ['lead' => $lost->id, 'status' => 'lost'])
        ->assertHasActionErrors(['lost_reason' => 'required']);
    expect($lost->fresh()->status)->toBe(LeadStatus::Contacted);

    Livewire::test(LeadBoard::class)
        ->callAction('completeMove', data: ['lost_reason' => 'price', 'note' => 'Too expensive'], arguments: ['lead' => $lost->id, 'status' => 'lost'])
        ->assertHasNoActionErrors();
    expect($lost->fresh())->status->toBe(LeadStatus::Lost)->lost_reason->value->toBe('price')
        ->and(LeadStatusHistory::query()->where('lead_id', $lost->id)->value('note'))->toBe('Too expensive');

    Livewire::test(LeadBoard::class)
        ->callAction('completeMove', data: ['won_value_pkr' => 6500000], arguments: ['lead' => $won->id, 'status' => 'won'])
        ->assertHasNoActionErrors();
    expect($won->fresh())->status->toBe(LeadStatus::Won)->won_value_pkr->toBe(6500000)->closed_at->not->toBeNull();
});

it('lets a sales user move an unassigned lead, and filters the board by search', function (): void {
    $sales = staff('sales');
    $lead = boardLead(['name' => 'Zubair Board Test', 'assigned_to' => null]);
    boardLead(['name' => 'Someone Else']);

    $this->actingAs($sales);
    Livewire::test(LeadBoard::class)->call('moveLead', $lead->id, 'contacted');
    expect($lead->fresh()->status)->toBe(LeadStatus::Contacted);

    $columns = Livewire::test(LeadBoard::class)->set('search', 'Zubair')->instance()->columns();
    expect(array_sum(array_column($columns, 'count')))->toBe(1);
});

it('is not available to a content editor', function (): void {
    $this->actingAs(staff('content_editor'));
    expect(LeadBoard::canAccess())->toBeFalse();
    $this->get('/admin/lead-board')->assertForbidden();
});

it('regression: the table "Change status" action can mark a lead lost (enum select state)', function (): void {
    // Found while building the board: Filament's enum select returns the LostReason case, which
    // ChangeLeadStatus used to cast to string (Error). The board and the table share the fix.
    $this->actingAs($this->admin);
    $lead = boardLead(['status' => 'contacted']);

    Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
        ->callAction('changeStatus', data: ['status' => 'lost', 'lost_reason' => 'not_reachable'])
        ->assertHasNoActionErrors();

    expect($lead->fresh())->status->toBe(LeadStatus::Lost)->lost_reason->value->toBe('not_reachable');
});
