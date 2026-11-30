<?php

use App\Models\AtcTraining\Checklist;
use App\Models\AtcTraining\StudentNote;
use App\Models\Tickets\Ticket;
use App\Models\Users\Role;
use App\Models\Users\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(AuthorizationSeeder::class);
});

it('escapes flash messages and preserves safe note formatting', function () {
    $this->withSession([
        'success' => '<b>Display name</b>',
        'success_action' => ['url' => '/staff', 'label' => 'View staff contacts'],
    ])->get('/privacy')
        ->assertOk()->assertSee('&lt;b&gt;Display name&lt;/b&gt;', false)
        ->assertDontSee('<b>Display name</b>', false)
        ->assertSee('href="/staff">View staff contacts</a>', false);

    $note = new StudentNote(['content' => '<p onclick="alert(1)">Text <u>note</u><img src=x onerror=alert(1)><script>alert(1)</script></p>']);
    expect((string) $note->safeContent())->toBe('<p>Text <u>note</u></p>');
    $ticket = new Ticket(['message' => '[Link](javascript:alert(1))']);
    expect((string) $ticket->toHtml('message'))->not->toContain('href="javascript:');
});

it('reserves admin identifiers and prevents custom role name collisions', function () {
    $manager = User::factory()->create();
    $manager->givePermissionTo('roles.manage');
    $this->actingAs($manager)->post('/admin/settings/addrole', ['name' => 'Admin'])
        ->assertSessionHasErrors('name');

    $legacy = Role::create(['name' => 'Admin', 'slug' => 'admin']);
    $legacy->permissions()->attach(\App\Models\Users\Permission::pluck('id'));
    $collision = Role::create(['name' => 'Administrator', 'slug' => 'custom']);
    $manager->assignRole($legacy);
    $manager->assignRole($collision);
    expect($manager->fresh()->isAdministrator())->toBeFalse()
        ->and($manager->fresh()->hasRole('administrator'))->toBeFalse()
        ->and($manager->fresh()->hasPermissionTo('site-settings.manage'))->toBeFalse()
        ->and(User::factory()->administrator()->create()->isAdministrator())->toBeTrue();
});

it('restricts global checklist changes to training administrators', function () {
    $checklist = Checklist::create(['name' => 'Shared']);
    $this->actingAs(User::factory()->mentor()->create())
        ->delete(route('training.checklists.destroy', $checklist))->assertForbidden();
    $this->assertModelExists($checklist);
    $this->actingAs(User::factory()->staff()->create())
        ->patch(route('training.checklists.update', $checklist), ['name' => 'Updated'])
        ->assertRedirect();
    expect($checklist->fresh()->name)->toBe('Updated');
});

it('logs out deleted users on their next request', function () {
    $user = User::factory()->create(['deleted' => true]);
    $this->actingAs($user)->getJson('/dashboard')->assertUnauthorized();
    $this->assertGuest();
    $this->actingAs(User::factory()->create())->get('/privacy')->assertOk();
});
