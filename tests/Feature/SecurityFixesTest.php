<?php

namespace Tests\Feature;

use App\Models\AtcTraining\Checklist;
use App\Models\AtcTraining\StudentNote;
use App\Models\Tickets\Ticket;
use App\Models\Users\Permission;
use App\Models\Users\Role;
use App\Models\Users\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AuthorizationSeeder::class);
    }

    public function test_it_escapes_flash_messages_and_preserves_safe_note_formatting(): void
    {
        $this->withSession([
            'success' => '<b>Display name</b>',
            'success_action' => ['url' => '/staff', 'label' => 'View staff contacts'],
        ])->get('/privacy')
            ->assertOk()
            ->assertSee('&lt;b&gt;Display name&lt;/b&gt;', false)
            ->assertDontSee('<b>Display name</b>', false)
            ->assertSee('href="/staff">View staff contacts</a>', false);

        $note = new StudentNote(['content' => '<p onclick="alert(1)">Text <u>note</u><img src=x onerror=alert(1)><script>alert(1)</script></p>']);
        $this->assertSame('<p>Text <u>note</u></p>', (string) $note->safeContent());

        $ticket = new Ticket(['message' => '[Link](javascript:alert(1))']);
        $this->assertStringNotContainsString('href="javascript:', (string) $ticket->toHtml('message'));
    }

    public function test_it_reserves_admin_identifiers_and_prevents_custom_role_name_collisions(): void
    {
        $manager = User::factory()->create();
        $manager->givePermissionTo('roles.manage');
        $this->actingAs($manager)->post('/admin/settings/addrole', ['name' => 'Admin'])
            ->assertSessionHasErrors('name');

        $legacy = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $legacy->permissions()->attach(Permission::pluck('id'));
        $collision = Role::create(['name' => 'Administrator', 'slug' => 'custom']);
        $manager->assignRole($legacy);
        $manager->assignRole($collision);

        $this->assertFalse($manager->fresh()->isAdministrator());
        $this->assertFalse($manager->fresh()->hasRole('administrator'));
        $this->assertFalse($manager->fresh()->hasPermissionTo('site-settings.manage'));
        $this->assertTrue(User::factory()->administrator()->create()->isAdministrator());
    }

    public function test_it_restricts_global_checklist_changes_to_training_administrators(): void
    {
        $checklist = Checklist::create(['name' => 'Shared']);
        $this->actingAs(User::factory()->mentor()->create())
            ->delete(route('training.checklists.destroy', $checklist))->assertForbidden();
        $this->assertModelExists($checklist);

        $this->actingAs(User::factory()->staff()->create())
            ->patch(route('training.checklists.update', $checklist), ['name' => 'Updated'])
            ->assertRedirect();
        $this->assertSame('Updated', $checklist->fresh()->name);
    }

    public function test_it_logs_out_deleted_users_on_their_next_request(): void
    {
        $user = User::factory()->create(['deleted' => true]);
        $this->actingAs($user)->getJson('/dashboard')->assertUnauthorized();
        $this->assertGuest();

        $this->actingAs(User::factory()->create())->get('/privacy')->assertOk();
    }
}
