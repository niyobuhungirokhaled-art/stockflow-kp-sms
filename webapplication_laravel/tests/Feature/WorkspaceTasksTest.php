<?php

namespace Tests\Feature;

use App\Models\{Business, Plan, Subscription, User, WorkspaceTask};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class WorkspaceTasksTest extends TestCase
{
    private string $layoutDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('businesses', fn (Blueprint $t) => $t->id());
        Schema::create('branches', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('business_id'); $t->string('name'); });
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('business_id'); $t->unsignedBigInteger('branch_id')->nullable();
            $t->string('name'); $t->string('role'); $t->string('status')->default('active');
        });
        DB::table('businesses')->insert([['id' => 1], ['id' => 2]]);
        DB::table('branches')->insert([['id' => 10, 'business_id' => 1, 'name' => 'Main'], ['id' => 20, 'business_id' => 1, 'name' => 'Other branch'], ['id' => 30, 'business_id' => 2, 'name' => 'Other business']]);
        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => null, 'name' => 'Owner', 'role' => 'business_owner'],
            ['id' => 2, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Seller', 'role' => 'seller'],
            ['id' => 3, 'business_id' => 1, 'branch_id' => 20, 'name' => 'Technician', 'role' => 'technician'],
            ['id' => 4, 'business_id' => 2, 'branch_id' => 30, 'name' => 'Other user', 'role' => 'seller'],
            ['id' => 5, 'business_id' => 1, 'branch_id' => null, 'name' => 'No branch', 'role' => 'seller'],
        ]);
        (require database_path('migrations/2026_11_12_155847_create_workspace_tasks_table.php'))->up();
        $this->withoutMiddleware([\App\Http\Middleware\CheckSubscription::class]);
        $this->layoutDirectory = sys_get_temp_dir().'/stockflow-tasks-'.uniqid();
        mkdir($this->layoutDirectory.'/layouts', 0700, true);
        file_put_contents($this->layoutDirectory.'/layouts/business.blade.php', "@yield('content')");
        $this->app['view']->getFinder()->prependLocation($this->layoutDirectory);
        $this->actor(1);
    }
    protected function tearDown(): void
    {
        unlink($this->layoutDirectory.'/layouts/business.blade.php');
        rmdir($this->layoutDirectory.'/layouts'); rmdir($this->layoutDirectory);
        parent::tearDown();
    }
    private function actor(int $id, string $plan = 'Enterprise', string $subscriptionStatus = 'active'): User
    {
        $user = User::findOrFail($id);
        $business = (new Business)->forceFill(['id' => $user->business_id, 'name' => 'Business', 'type' => 'pos']);
        $business->setRelation('settings', null)->setRelation('category', null)->setRelation('branches', collect());
        $business->setRelation('activeSubscription', (new Subscription(['status' => $subscriptionStatus]))->setRelation('plan', new Plan(['name' => $plan])));
        $user->setRelation('business', $business)->setRelation('managedBranches', collect())->setRelation('permissions', collect());
        $this->actingAs($user);
        return $user;
    }
    private function task(array $overrides = []): WorkspaceTask
    {
        return WorkspaceTask::create($overrides + ['business_id' => 1, 'created_by' => 1, 'title' => 'Check stock']);
    }
    private function data(array $overrides = []): array
    {
        return $overrides + ['title' => 'Prepare orders', 'description' => 'Check all pending orders', 'priority' => 'high', 'status' => 'pending', 'visibility' => 'business', 'assigned_to' => 2];
    }
    public function test_enterprise_members_without_hr_permissions_can_list_create_and_see_business_tasks(): void
    {
        $task = $this->task();
        foreach ([1, 2, 3, 5] as $id) {
            $this->actor($id);
            $this->get(route('tenant.workspace-tasks.index'))->assertOk()->assertSee('Check stock');
            $this->get(route('tenant.workspace-tasks.create'))->assertOk();
            $this->get(route('tenant.workspace-tasks.show', $task))->assertOk();
        }
        $this->post(route('tenant.workspace-tasks.store'), $this->data(['business_id' => 2, 'created_by' => 4]))->assertRedirect();
        $created = WorkspaceTask::latest('id')->first();
        $this->assertSame(1, $created->business_id);
        $this->assertSame(5, $created->created_by);
        $this->assertSame('business', $created->visibility);
    }
    public function test_other_plans_expired_and_missing_subscriptions_are_denied(): void
    {
        foreach (['Basic', 'Professional'] as $plan) {
            $this->actor(2, $plan);
            $this->getJson(route('tenant.workspace-tasks.index'))->assertForbidden();
            $this->postJson(route('tenant.workspace-tasks.store'), $this->data())->assertForbidden();
        }
        $this->actor(2, subscriptionStatus: 'expired');
        $this->getJson(route('tenant.workspace-tasks.index'))->assertForbidden();
        $user = $this->actor(2);
        $user->business->setRelation('activeSubscription', null);
        $this->getJson(route('tenant.workspace-tasks.index'))->assertForbidden();
    }
    public function test_visibility_scopes_apply_to_lists_counts_and_direct_links(): void
    {
        $public = $this->task(['title' => 'Public']);
        $branch = $this->task(['title' => 'Other branch secret', 'visibility' => 'branch', 'branch_id' => 20]);
        $private = $this->task(['title' => 'Private secret', 'visibility' => 'private', 'assigned_to' => 3]);
        $other = $this->task(['title' => 'Other tenant secret', 'business_id' => 2, 'created_by' => 4]);
        $this->actor(2);
        $this->get(route('tenant.workspace-tasks.index'))->assertOk()->assertSee('Public')
            ->assertDontSee('Other branch secret')->assertDontSee('Private secret')->assertDontSee('Other tenant secret')
            ->assertViewHas('counts', fn ($counts) => $counts['all'] === 1);
        foreach ([$branch, $private, $other] as $task) {
            $this->get(route('tenant.workspace-tasks.show', $task))->assertNotFound();
            $this->patch(route('tenant.workspace-tasks.status', $task), ['status' => 'completed'])->assertNotFound();
        }
        $this->actor(3);
        $this->get(route('tenant.workspace-tasks.show', $private))->assertOk();
        $this->get(route('tenant.workspace-tasks.show', $branch))->assertOk();
    }
    public function test_assignee_can_complete_and_reopen_but_cannot_edit_or_delete_another_users_task(): void
    {
        $task = $this->task(['assigned_to' => 2]);
        $this->actor(2);
        $this->patch(route('tenant.workspace-tasks.status', $task), ['status' => 'completed'])->assertRedirect();
        $this->assertTrue($task->fresh()->isCompleted());
        $this->assertNotNull($task->fresh()->completed_at);
        $this->patch(route('tenant.workspace-tasks.status', $task), ['status' => 'in_progress'])->assertRedirect();
        $this->assertNull($task->fresh()->completed_at);
        $this->putJson(route('tenant.workspace-tasks.update', $task), $this->data())->assertForbidden();
        $this->deleteJson(route('tenant.workspace-tasks.destroy', $task))->assertForbidden();
        $this->actor(3);
        $this->patchJson(route('tenant.workspace-tasks.status', $task), ['status' => 'completed'])->assertForbidden();
    }
    public function test_creator_can_edit_and_delete_and_completion_date_is_consistent(): void
    {
        $this->actor(2);
        $task = $this->task(['created_by' => 2]);
        $this->get(route('tenant.workspace-tasks.edit', $task))->assertOk();
        $this->put(route('tenant.workspace-tasks.update', $task), $this->data(['status' => 'completed']))->assertRedirect();
        $this->assertNotNull($task->fresh()->completed_at);
        $this->put(route('tenant.workspace-tasks.update', $task), $this->data(['status' => 'pending']))->assertRedirect();
        $this->assertNull($task->fresh()->completed_at);
        $this->delete(route('tenant.workspace-tasks.destroy', $task))->assertRedirect(route('tenant.workspace-tasks.index'));
        $this->assertDatabaseMissing('workspace_tasks', ['id' => $task->id]);
    }
    public function test_assignment_branch_and_date_validation_reject_invalid_inputs(): void
    {
        $this->post(route('tenant.workspace-tasks.store'), $this->data(['assigned_to' => 4]))->assertSessionHasErrors('assigned_to');
        $this->post(route('tenant.workspace-tasks.store'), $this->data(['visibility' => 'branch', 'branch_id' => 30]))->assertSessionHasErrors('branch_id');
        $this->post(route('tenant.workspace-tasks.store'), $this->data(['visibility' => 'branch', 'branch_id' => 20]))->assertSessionHasErrors('assigned_to');
        $this->post(route('tenant.workspace-tasks.store'), $this->data(['start_at' => '2026-11-13T10:00', 'due_at' => '2026-11-12T10:00']))->assertSessionHasErrors('due_at');
        $this->post(route('tenant.workspace-tasks.store'), $this->data(['status' => 'invalid']))->assertSessionHasErrors('status');
        $this->actor(2);
        $this->postJson(route('tenant.workspace-tasks.store'), $this->data(['visibility' => 'branch', 'branch_id' => 20]))->assertForbidden();
        $this->assertSame(0, WorkspaceTask::count());
    }
    public function test_overdue_and_mine_filters_exclude_completed_and_cancelled_work(): void
    {
        $this->task(['assigned_to' => 2, 'due_at' => now()->subDay()]);
        $this->task(['status' => 'completed', 'due_at' => now()->subDay()]);
        $this->task(['status' => 'cancelled', 'due_at' => now()->subDay()]);
        $this->task(['due_at' => now()->addDay()]);
        $this->actor(2);
        $this->get(route('tenant.workspace-tasks.index', ['overdue' => 1, 'mine' => 1]))->assertOk()
            ->assertViewHas('tasks', fn ($tasks) => $tasks->total() === 1)
            ->assertViewHas('counts', fn ($counts) => $counts['overdue'] === 1);
    }

    public function test_owner_sees_and_can_delete_all_business_tasks_and_completed_tasks_move_to_history(): void
    {
        $branch = $this->task(['title' => 'Active branch task', 'visibility' => 'branch', 'branch_id' => 20]);
        $private = $this->task(['title' => 'Staff private task', 'created_by' => 2, 'assigned_to' => 3, 'visibility' => 'private']);
        $completed = $this->task(['title' => 'Finished task', 'status' => 'completed', 'completed_at' => now()]);
        $owner = $this->actor(1);
        $this->get(route('tenant.workspace-tasks.show', $branch))->assertOk();
        $this->get(route('tenant.workspace-tasks.show', $private))->assertOk();
        $this->get(route('tenant.workspace-tasks.index'))
            ->assertOk()
            ->assertViewHas('tasks', fn ($tasks) => !$tasks->getCollection()->contains('id', $completed->id))
            ->assertDontSee('Finished task');
        $this->get(route('tenant.workspace-tasks.index', ['tab' => 'history']))
            ->assertOk()->assertSee('Finished task')->assertDontSee('Active branch task')
            ->assertViewHas('tasks', fn ($tasks) => $tasks->getCollection()->contains('id', $completed->id));
        $access = app(\App\Services\Tenant\Workspace\WorkspaceTaskAccess::class);
        $this->assertTrue($access->canManage($owner, $private));
        $this->assertTrue($access->canUpdateStatus($owner, $private));
        $this->delete(route('tenant.workspace-tasks.destroy', $private))->assertRedirect(route('tenant.workspace-tasks.index'));
        $this->assertDatabaseMissing('workspace_tasks', ['id' => $private->id]);
    }

    public function test_completing_from_the_list_keeps_search_and_scope_filters(): void
    {
        $task = $this->task(['title' => 'Check shelves', 'assigned_to' => 2]);
        $this->actor(2);
        $this->patch(route('tenant.workspace-tasks.status', $task), [
            'status' => 'completed', 'from_index' => 1, 'tab' => 'active',
            'search' => 'Check', 'priority' => 'high', 'mine' => 1,
        ])->assertRedirect(route('tenant.workspace-tasks.index', [
            'tab' => 'active', 'search' => 'Check', 'priority' => 'high', 'mine' => 1,
        ]));
        $this->assertSame('completed', $task->fresh()->status);
    }

    public function test_completed_status_filter_opens_the_completed_tab(): void
    {
        $this->task(['title' => 'Archived work', 'status' => 'completed', 'completed_at' => now()]);
        $this->actor(1);
        $this->get(route('tenant.workspace-tasks.index', ['tab' => 'active', 'status' => 'completed']))
            ->assertOk()->assertViewHas('tab', 'history')->assertSee('Archived work');
    }

    public function test_manager_branch_visibility_checks_tenant_scoped_assignments_and_private_membership(): void
    {
        $main = $this->task(['visibility' => 'branch', 'branch_id' => 10]);
        $other = $this->task(['visibility' => 'branch', 'branch_id' => 20, 'assigned_to' => 2]);
        $private = $this->task(['visibility' => 'private', 'created_by' => 3, 'assigned_to' => 2]);
        $foreignBranch = $this->task(['visibility' => 'branch', 'branch_id' => 30]);
        $manager = $this->actor(2);
        $manager->forceFill(['role' => 'manager']);
        $manager->setRelation('managedBranches', collect([\App\Models\Branch::findOrFail(30)]));
        $this->assertEqualsCanonicalizing([$main->id, $private->id], WorkspaceTask::visibleTo($manager)->pluck('id')->all());
        $this->get(route('tenant.workspace-tasks.show', $other))->assertNotFound();
        $manager->setRelation('managedBranches', collect([\App\Models\Branch::findOrFail(20)]));
        $this->assertTrue(WorkspaceTask::visibleTo($manager)->whereKey($other->id)->exists());
        // Even inconsistent historical records cannot turn a foreign primary branch into access.
        $manager->forceFill(['branch_id' => 30])->syncOriginalAttribute('branch_id');
        $this->assertFalse(WorkspaceTask::visibleTo($manager)->whereKey($foreignBranch->id)->exists());
    }

    public function test_visible_to_without_a_business_returns_no_tasks(): void
    {
        $this->task();
        $this->assertSame(0, WorkspaceTask::visibleTo(new User(['role' => 'seller']))->count());
    }
}
