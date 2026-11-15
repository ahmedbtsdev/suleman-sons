<?php

declare(strict_types=1);

use App\Filament\Clusters\Estimator\Resources\RateVersions\Pages\EditRateVersion;
use App\Filament\Resources\FollowUps\Pages\ManageFollowUps;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Models\FollowUp;
use App\Models\Lead;
use Database\Seeders\LeadsEstimatorPermissionsSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Unit\Estimator\Support\DbFixture;

// Tests 19 and 20 (16.2) and the rate-version actions.

// The test-18 rows for the track C pages live in tests/Feature/Permissions/PermissionMatrixTest.php.

beforeEach(function (): void {
    seedRoles();
    (new LeadsEstimatorPermissionsSeeder)->run();
});

it('19: sales sees only assigned and unassigned leads, in the list and by URL', function (): void {
    $sales = staff('sales');
    $other = staff('sales');
    $mine = Lead::factory()->assignedTo($sales->id)->create();
    $free = Lead::factory()->create();
    $theirs = Lead::factory()->assignedTo($other->id)->create();

    $this->actingAs($sales);
    Livewire::test(ListLeads::class, ['activeTab' => 'open'])
        ->assertCanSeeTableRecords([$mine, $free])
        ->assertCanNotSeeTableRecords([$theirs]);

    $this->get("/admin/leads/{$mine->id}")->assertOk();
    $this->get("/admin/leads/{$free->id}")->assertOk();
    $this->get("/admin/leads/{$theirs->id}")->assertForbidden();
    $this->get("/admin/leads/{$theirs->id}/edit")->assertForbidden();

    // Admin sees everything.
    $this->actingAs(staff('admin'));
    Livewire::test(ListLeads::class, ['activeTab' => 'open'])->assertCanSeeTableRecords([$mine, $free, $theirs]);
});

it('19b: sales sees only their own follow-ups', function (): void {
    $sales = staff('sales');
    $mine = FollowUp::factory()->create(['assigned_to' => $sales->id]);
    $theirs = FollowUp::factory()->create(['assigned_to' => staff('sales')->id]);

    $this->actingAs($sales);
    Livewire::test(ManageFollowUps::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);
});

it('20: a viewer sees the masked phone and no export action; admin sees both', function (): void {
    $lead = Lead::factory()->create(['phone' => '03001234567', 'phone_e164' => '+923001234567', 'email' => 'ahmed@example.com']);

    $this->actingAs(staff('viewer'));
    $this->get("/admin/leads/{$lead->id}")->assertOk()
        ->assertSee('0300•••••67')
        ->assertDontSee('03001234567')
        ->assertDontSee('ahmed@example.com');
    Livewire::test(ListLeads::class)->assertActionHidden('export');
    Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
        ->assertActionHidden('changeStatus')
        ->assertActionHidden('assign');

    $this->actingAs(staff('sales'));
    Livewire::test(ListLeads::class)->assertActionHidden('export'); // sales: not granted by default

    $this->actingAs(staff('admin'));
    $this->get("/admin/leads/{$lead->id}")->assertOk()->assertSee('03001234567');
    Livewire::test(ListLeads::class)->assertActionVisible('export');
});

it('gates Activate behind publish_rate_version and Verify behind verify_rate_version', function (): void {
    DbFixture::seedConfig();
    $version = DbFixture::version(['status' => 'draft', 'is_verified' => false, 'effective_from' => now()->addDay()->toDateString()]);

    // A role that may edit rate versions but holds neither custom permission.
    $role = Role::findOrCreate('rate_editor', 'web');
    $role->givePermissionTo(['ViewAny:RateVersion', 'View:RateVersion', 'Update:RateVersion']);
    $editor = staff('viewer');
    $editor->syncRoles(['rate_editor']);

    $this->actingAs($editor->fresh());
    Livewire::test(EditRateVersion::class, ['record' => $version->getRouteKey()])
        ->assertActionHidden('activate')
        ->assertActionHidden('verify');

    $this->actingAs(staff('admin'));
    Livewire::test(EditRateVersion::class, ['record' => $version->getRouteKey()])
        ->assertActionVisible('activate')
        ->assertActionVisible('verify');
});
