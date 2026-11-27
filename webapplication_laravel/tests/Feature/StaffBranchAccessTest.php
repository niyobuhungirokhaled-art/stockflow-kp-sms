<?php

namespace Tests\Feature;

use App\Http\Middleware\ManagerBranchAccess;
use App\Models\{Branch, Business, User};
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class StaffBranchAccessTest extends TestCase
{
    private function actor(string $role = 'seller'): User
    {
        $user = (new User)->forceFill(['id' => 5, 'business_id' => 1, 'branch_id' => 10, 'role' => $role]);
        $user->setRelation('business', (new Business)->forceFill(['id' => 1]));
        $user->setRelation('managedBranches', collect());

        return $user;
    }

    private function request(User $user, array $filters = [], string $name = 'tenant.reports.inventory'): Request
    {
        $this->actingAs($user);
        $request = Request::create('/test', 'GET', $filters);
        $request->setLaravelSession($this->app['session']->driver());
        $request->setUserResolver(fn () => $user);
        $route = (new Route('GET', '/test', fn () => null))->name($name);
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);
        $this->app->instance('request', $request);

        return $request;
    }

    private function middleware(): ManagerBranchAccess
    {
        return new class extends ManagerBranchAccess {
            protected function findBranch(int $id): Branch
            {
                return (new Branch)->forceFill(['id' => $id, 'business_id' => 1, 'name' => 'Assigned branch']);
            }
        };
    }

    public function test_other_branches_and_malformed_filters_are_rejected_for_all_staff(): void
    {
        foreach (['seller', 'accountant', 'store_keeper', 'receptionist'] as $role) {
            foreach ([11, [10, 11], 'all', '10.0'] as $branchId) {
                $request = $this->request($this->actor($role), ['branch_id' => $branchId]);
                try {
                    $this->middleware()->handle($request, fn () => $this->fail('Unauthorized branch reached the controller.'));
                    $this->fail('Expected a branch access denial.');
                } catch (HttpException $exception) {
                    $this->assertSame(403, $exception->getStatusCode());
                }
            }
        }
    }

    public function test_empty_filters_and_stale_sessions_cannot_expand_inventory_or_exports(): void
    {
        // MySQL's lazy connection can compile scope bindings without a PDO driver or database.
        config(['database.default' => 'mysql']);
        foreach (['tenant.reports.inventory', 'tenant.reports.inventory.export-excel', 'tenant.reports.inventory.export-pdf', 'tenant.reports.sales'] as $name) {
            foreach ([[], ['branch_id' => ''], ['branch_id' => 10]] as $filters) {
                $request = $this->request($this->actor(), $filters, $name);
                $request->session()->put('branch_id', 99);
                $this->middleware()->handle($request, function ($request) {
                    $this->assertSame(10, $request->input('branch_id'));
                    $this->assertSame(10, $request->session()->get('branch_id'));
                    $this->assertSame([10], $request->attributes->get('manager_branch_context')['assigned_ids']);
                    // The branch picker query also restricts IDs and business, without loading a database.
                    $this->assertSame([10, 1], Branch::query()->getBindings());

                    return response('', 204);
                });
            }
        }
    }

    public function test_staff_without_an_assigned_branch_is_denied_instead_of_seeing_all_branches(): void
    {
        $user = $this->actor();
        $user->branch_id = null;
        $request = $this->request($user);
        $this->expectException(HttpException::class);
        $this->middleware()->handle($request, fn () => response('', 204));
    }

    public function test_unassigned_bound_records_are_rejected(): void
    {
        $request = $this->request($this->actor(), [], 'tenant.branches.switch');
        $request->route()->setParameter('branch', (new Branch)->forceFill(['id' => 11]));
        $this->expectException(HttpException::class);
        $this->middleware()->handle($request, fn () => response('', 204));
    }

    public function test_owner_without_a_branch_filter_retains_business_access(): void
    {
        $request = $this->request($this->actor('business_owner'));
        $response = $this->middleware()->handle($request, fn () => response('', 204));
        $this->assertSame(204, $response->getStatusCode());
        $this->assertNull($request->attributes->get('manager_branch_context'));
    }

    public function test_manager_can_select_an_assigned_branch_but_cannot_select_another(): void
    {
        $user = new class extends User {
            public function assignedBranchIds(): array
            {
                return [10, 11];
            }
        };
        $user->forceFill(['id' => 5, 'business_id' => 1, 'branch_id' => 10, 'role' => 'manager']);
        $user->setRelation('business', (new Business)->forceFill(['id' => 1]));
        $request = $this->request($user, ['branch_id' => 11]);
        $this->middleware()->handle($request, function ($request) {
            $this->assertSame(11, $request->input('branch_id'));
            $this->assertSame([10, 11], $request->attributes->get('manager_branch_context')['assigned_ids']);

            return response('', 204);
        });
        $request = $this->request($user, ['branch_id' => 12]);
        $this->expectException(HttpException::class);
        $this->middleware()->handle($request, fn () => response('', 204));
    }
}
