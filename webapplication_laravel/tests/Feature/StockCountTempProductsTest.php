<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockCountProject;
use App\Models\StockCountTempProduct;
use App\Models\User;
use App\Services\StockCount\ApprovedProductImport;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StockCountTempProductsTest extends TestCase
{
    private string $databaseFile;

    private User $supervisor;

    private User $counter;

    private User $other;

    private StockCountProject $project;

    private StockCountProject $otherProject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->databaseFile = tempnam(sys_get_temp_dir(), 'count_test_');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $this->databaseFile]);
        DB::purge('sqlite');
        DB::statement('PRAGMA foreign_keys = ON');
        DB::statement('PRAGMA busy_timeout = 5000');
        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('name');
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            foreach (['name', 'email', 'password', 'role', 'status'] as $field) {
                $t->string($field);
            }
            $t->unsignedBigInteger('business_id')->nullable();
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id();
            $t->morphs('tokenable');
            $t->string('name');
            $t->string('token', 64)->unique();
            $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });
        foreach (['2026_04_04_000003_create_categories_table.php', '2026_04_04_000004_create_units_table.php', '2026_04_04_000005_create_products_table.php', '2026_04_04_000006_create_product_stocks_table.php', '2026_11_23_120000_create_stock_count_team_members_table.php', '2026_11_23_130000_create_stock_count_staging_tables.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        (require database_path('migrations/2026_11_23_140000_create_stock_count_shelf_assignments.php'))->up();
        DB::table('businesses')->insert([['id' => 1, 'name' => 'Client A'], ['id' => 2, 'name' => 'Client B']]);
        DB::table('branches')->insert([['id' => 1, 'business_id' => 1, 'name' => 'A1'], ['id' => 2, 'business_id' => 2, 'name' => 'B1'], ['id' => 3, 'business_id' => 1, 'name' => 'A2']]);
        $this->supervisor = $this->makeUser('supervisor');
        $this->counter = $this->makeUser('counter');
        $this->other = $this->makeUser('counter');
        $this->project = StockCountProject::create(['name' => 'Stock take A', 'business_id' => 1, 'branch_id' => 1, 'created_by' => $this->supervisor->id]);
        $this->otherProject = StockCountProject::create(['name' => 'Stock take B', 'business_id' => 2, 'branch_id' => 2, 'created_by' => $this->supervisor->id]);
        foreach ([$this->supervisor, $this->counter, $this->other] as $user) {
            $this->assign($user, $this->project, $user->id === $this->supervisor->id ? 'supervisor' : 'counter');
        }
        $this->assign($this->supervisor, $this->otherProject, 'supervisor');
        $this->as($this->counter);
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        if (isset($this->databaseFile)) {
            foreach (['', '-wal', '-shm'] as $suffix) {
                @unlink($this->databaseFile.$suffix);
            }
        }
        parent::tearDown();
    }

    private function makeUser(string $role): User
    {
        $u = User::create(['name' => ucfirst($role), 'email' => Str::uuid().'@example.test', 'password' => Hash::make('password123'), 'role' => 'stock_count_member', 'status' => 'active']);
        $u->stockCountTeamMember()->create(['employee_code' => Str::uuid(), 'role' => $role, 'status' => 'active']);

        return $u;
    }

    private function assign(User $u, StockCountProject $p, string $role = 'counter'): void
    {
        $p->members()->create(['team_member_id' => $u->stockCountTeamMember->id, 'role' => $role]);
    }

    private function as(User $u): void
    {
        Sanctum::actingAs($u, ['stock-count']);
    }

    private function url(?StockCountProject $project = null): string
    {
        return '/api/counting/projects/'.($project ?? $this->project)->id.'/temp-products';
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['uuid' => (string) Str::uuid(), 'name' => 'New Tea', 'unit' => 'pcs', 'barcode' => 'TEA-01', 'purchase_price' => '10.00', 'selling_price' => '15.50'], $overrides);
    }

    private function createTemp(array $data = []): int
    {
        return $this->postJson($this->url(), $this->payload($data))->assertCreated()->json('data.id');
    }

    private function official(int $business = 1, ?int $branch = 1, array $overrides = []): Product
    {
        return Product::create(array_merge(['business_id' => $business, 'branch_id' => $branch, 'name' => '  NEW   tea ', 'sku' => null, 'barcode' => null, 'buy_price' => '20', 'sell_price' => '30'], $overrides));
    }

    public function test_authentication_and_active_project_membership_are_required(): void
    {
        $this->app['auth']->forgetGuards();
        $this->getJson($this->url())->assertUnauthorized();
        $this->as($this->counter);
        $this->getJson($this->url($this->otherProject))->assertForbidden();
        $this->counter->stockCountTeamMember()->update(['status' => 'inactive']);
        $this->postJson($this->url(), $this->payload())->assertForbidden();
        $this->as($this->other);
        $this->other->update(['status' => 'inactive']);
        $this->getJson($this->url())->assertForbidden();
    }

    public function test_creation_is_staged_and_same_uuid_retries_are_idempotent(): void
    {
        $payload = $this->payload();
        $first = $this->postJson($this->url(), $payload)->assertCreated()->assertJsonPath('meta.replayed', false);
        $retry = $this->postJson($this->url(), array_merge($payload, ['purchase_price' => 10]))->assertOk()->assertJsonPath('meta.replayed', true);
        $this->assertSame($first->json('data.id'), $retry->json('data.id'));
        $this->assertDatabaseCount('stock_count_temp_products', 1);
        $this->assertDatabaseCount('stock_count_product_events', 1);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_stocks', 0);
        $this->assertDatabaseHas('stock_count_temp_products', ['created_by' => $this->counter->id, 'status' => 'pending']);
        $this->getJson($this->url().'?search=New')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_uuid_conflicts_in_payload_owner_and_project_do_not_leak_data(): void
    {
        $data = $this->payload();
        $this->postJson($this->url(), $data)->assertCreated();
        $this->postJson($this->url(), array_merge($data, ['name' => 'Different']))->assertConflict();
        $this->as($this->other);
        $this->postJson($this->url(), $data)->assertConflict();
        $this->as($this->supervisor);
        $this->postJson($this->url($this->otherProject), $data)->assertConflict();
        $this->assertDatabaseCount('stock_count_temp_products', 1);
    }

    public function test_sql_constraint_prevents_duplicate_uuid_even_outside_controller(): void
    {
        $id = $this->createTemp();
        $copy = StockCountTempProduct::findOrFail($id)->getAttributes();
        unset($copy['id']);
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('stock_count_temp_products')->insert($copy);
    }

    public function test_counters_edit_only_own_pending_products_with_assignment_permissions(): void
    {
        $id = $this->createTemp();
        $this->patchJson($this->url().'/'.$id, ['name' => 'Edited'])->assertOk();
        $this->as($this->other);
        $this->patchJson($this->url().'/'.$id, ['name' => 'Stolen'])->assertForbidden();
        $this->as($this->counter);
        $this->project->members()->where('team_member_id', $this->counter->stockCountTeamMember->id)->update(['can_edit_products' => false, 'can_create_products' => false]);
        $this->patchJson($this->url().'/'.$id, ['name' => 'Denied'])->assertForbidden();
        $this->postJson($this->url(), $this->payload())->assertForbidden();
        $this->as($this->supervisor);
        $this->patchJson($this->url().'/'.$id, ['name' => 'Reviewed'])->assertOk();
    }

    public function test_validation_blocks_audit_status_quantity_and_invalid_prices(): void
    {
        foreach ([['created_by' => $this->supervisor->id], ['status' => 'approved'], ['quantity' => 10], ['purchase_price' => '-1'], ['selling_price' => '1.234'], ['name' => ''], ['image_path' => 'stock-count/../../secret']] as $override) {
            $this->postJson($this->url(), $this->payload($override))->assertUnprocessable();
        }
        $this->assertDatabaseCount('stock_count_temp_products', 0);
    }

    public function test_supervisor_matches_only_same_business_and_branch_and_approves_with_audit(): void
    {
        $id = $this->createTemp();
        $official = $this->official();
        $foreign = $this->official(2, 2, ['name' => 'Foreign']);
        $branch = $this->official(1, 3, ['name' => 'Other branch']);
        DB::table('product_stocks')->insert(['business_id' => 1, 'branch_id' => 1, 'product_id' => $official->id, 'quantity' => 77, 'average_cost' => 20]);
        $snapshot = DB::table('product_stocks')->get()->toJson();
        $catalog = DB::table('products')->get()->toJson();
        $this->postJson($this->url().'/'.$id.'/approve')->assertForbidden();
        $this->postJson($this->url().'/'.$id.'/match', ['stockflow_product_id' => $official->id])->assertForbidden();
        $this->as($this->supervisor);
        $this->getJson($this->url().'/'.$id.'/matches')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $official->id);
        $this->postJson($this->url().'/'.$id.'/approve')->assertConflict()->assertJsonCount(1, 'matches');
        foreach ([$foreign, $branch] as $invalid) {
            $this->postJson($this->url().'/'.$id.'/match', ['stockflow_product_id' => $invalid->id])->assertNotFound();
        }
        $this->postJson($this->url().'/'.$id.'/match', ['stockflow_product_id' => $official->id])->assertOk()->assertJsonPath('data.status', 'matched');
        $this->postJson($this->url().'/'.$id.'/approve')->assertOk()->assertJsonPath('data.status', 'approved');
        $this->postJson($this->url().'/'.$id.'/approve')->assertOk();
        $this->patchJson($this->url().'/'.$id, ['name' => 'After review'])->assertConflict();
        $this->assertDatabaseHas('stock_count_temp_products', ['id' => $id, 'matched_by' => $this->supervisor->id, 'reviewed_by' => $this->supervisor->id]);
        $this->assertDatabaseCount('stock_count_product_events', 3);
        $this->assertSame($snapshot, DB::table('product_stocks')->get()->toJson());
        $this->assertSame($catalog, DB::table('products')->get()->toJson());
    }

    public function test_cross_project_ids_are_never_accessible_even_for_assigned_supervisor(): void
    {
        $id = $this->createTemp();
        $this->as($this->supervisor);
        $url = $this->url($this->otherProject).'/'.$id;
        $this->getJson($url)->assertNotFound();
        $this->patchJson($url, ['name' => 'Wrong project'])->assertNotFound();
        $this->postJson($url.'/approve')->assertNotFound();
        $this->getJson($url.'/matches')->assertNotFound();
    }

    public function test_approval_and_rejection_do_not_create_official_products_or_stock(): void
    {
        $first = $this->createTemp();
        $second = $this->createTemp(['barcode' => null]);
        $this->as($this->supervisor);
        $this->postJson($this->url().'/'.$first.'/approve')->assertOk();
        $this->postJson($this->url().'/'.$second.'/reject', ['reason' => 'Needs correction'])->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->postJson($this->url().'/'.$second.'/approve')->assertConflict();
        $this->assertDatabaseHas('stock_count_product_events', ['temp_product_id' => $second, 'action' => 'rejected', 'reason' => 'Needs correction']);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_stocks', 0);
    }

    public function test_shelf_assignments_limit_counters_to_their_own_shelves(): void
    {
        $id = $this->createTemp();
        $shelf = $this->project->zones()->create(['name' => 'A1']);
        $otherShelf = $this->project->zones()->create(['name' => 'A2']);
        $teamId = $this->counter->stockCountTeamMember->id;
        $url = '/api/counting/projects/'.$this->project->id;
        $assignmentUrl = $url.'/zones/'.$shelf->id.'/members';
        $this->putJson($assignmentUrl, ['team_member_ids' => [$teamId]])->assertForbidden();
        $this->as($this->supervisor);
        $this->putJson($assignmentUrl, ['team_member_ids' => [$teamId]])->assertOk();
        $this->putJson($assignmentUrl, ['team_member_ids' => [999999]])->assertUnprocessable();
        $this->as($this->counter);
        $this->getJson($url)->assertOk()->assertJsonPath('data.shelf_assignments_enabled', true)
            ->assertJsonPath('data.zones.0.assigned_to_me', true);
        $entry = ['uuid' => (string) Str::uuid(), 'temp_product_id' => $id, 'quantity' => '1', 'device_id' => 'phone', 'counted_at' => '2026-01-01T10:00:00Z'];
        $this->postJson($url.'/entries', $entry + ['zone_id' => $otherShelf->id])->assertForbidden();
        $this->postJson($url.'/entries', $entry + ['zone_id' => $shelf->id])->assertCreated();
    }

    public function test_shelf_configuration_is_scoped_to_active_project_supervisors(): void
    {
        $url = '/api/counting/projects/'.$this->project->id;
        $this->getJson($url)->assertOk()->assertJsonPath('data.can_manage_shelves', false);
        $this->postJson($url.'/zones', ['name' => 'A1'])->assertForbidden();
        $this->as($this->supervisor);
        $this->getJson($url)->assertOk()->assertJsonPath('data.can_manage_shelves', true);
        $id = $this->postJson($url.'/zones', ['name' => 'A1'])->assertCreated()->json('data.id');
        $this->patchJson($url.'/zones/'.$id, ['name' => 'A2'])->assertOk()->assertJsonPath('data.name', 'A2');
        $foreign = $this->otherProject->zones()->create(['name' => 'B1']);
        $this->patchJson($url.'/zones/'.$foreign->id, ['name' => 'B2'])->assertNotFound();
        $this->project->update(['status' => 'closed']);
        $this->patchJson($url.'/zones/'.$id, ['name' => 'A3'])->assertConflict();
    }

    public function test_count_entries_are_idempotent_separate_events_and_aggregate_by_zone(): void
    {
        $id = $this->createTemp();
        $zone = $this->project->zones()->create(['name' => 'Shelf A']);
        $entry = ['uuid' => (string) Str::uuid(), 'temp_product_id' => $id, 'quantity' => '2.500', 'zone_id' => $zone->id, 'device_id' => 'phone-a', 'counted_at' => '2026-01-01T10:00:00Z'];
        $url = '/api/counting/projects/'.$this->project->id.'/entries';
        $this->postJson($url, $entry)->assertCreated();
        $this->postJson($url, $entry)->assertOk()->assertJsonPath('meta.replayed', true);
        $this->postJson($url, array_merge($entry, ['quantity' => 3]))->assertConflict();
        $this->as($this->other);
        $this->postJson($url, array_merge($entry, ['uuid' => (string) Str::uuid(), 'quantity' => '1.250', 'device_id' => 'phone-b']))->assertCreated();
        $totals = $this->getJson('/api/counting/projects/'.$this->project->id.'/totals')->assertOk()->assertJsonPath('data.zones.0.needs_duplicate_review', true);
        $this->assertEquals(3.75, $totals->json('data.totals.0.quantity'));
        $this->assertDatabaseCount('stock_count_entries', 2);
        $product = StockCountTempProduct::findOrFail($id);
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.product_name', $product->name)
            ->assertJsonPath('data.0.counter_name', $this->other->name)
            ->assertJsonPath('data.0.shelf_name', 'Shelf A')
            ->assertJsonPath('data.0.product_barcode', $product->barcode)
            ->assertJsonPath('data.0.product_unit', $product->unit);
        $this->getJson($url.'?mine=1')->assertOk()->assertJsonCount(1, 'data');
        $this->assertArrayNotHasKey('quantity', StockCountTempProduct::findOrFail($id)->toArray());
        $this->assertDatabaseCount('product_stocks', 0);
    }

    public function test_entries_require_exactly_one_valid_tenant_product_and_zone(): void
    {
        $id = $this->createTemp();
        $foreign = $this->official(2, 2);
        $zone = $this->otherProject->zones()->create(['name' => 'Foreign']);
        $base = ['uuid' => (string) Str::uuid(), 'quantity' => '1', 'device_id' => 'a', 'counted_at' => '2026-01-01T10:00:00Z'];
        $url = '/api/counting/projects/'.$this->project->id.'/entries';
        $this->postJson($url, $base)->assertUnprocessable();
        $this->postJson($url, $base + ['temp_product_id' => 0])->assertUnprocessable();
        $this->postJson($url, $base + ['temp_product_id' => $id, 'zone_id' => 0])->assertUnprocessable();
        $this->postJson($url, $base + ['temp_product_id' => $id, 'official_product_id' => $foreign->id])->assertUnprocessable();
        $this->postJson($url, $base + ['official_product_id' => $foreign->id])->assertNotFound();
        $this->postJson($url, $base + ['temp_product_id' => $id, 'zone_id' => $zone->id])->assertNotFound();
        $this->assertDatabaseCount('stock_count_entries', 0);
    }

    public function test_database_rejects_invalid_product_source_combinations(): void
    {
        $this->expectException(QueryException::class);
        DB::table('stock_count_entries')->insert(['uuid' => Str::uuid(), 'project_id' => $this->project->id, 'user_id' => $this->counter->id, 'device_id' => 'a', 'quantity' => 1, 'counted_at' => now(), 'submission_hash' => str_repeat('a', 64)]);
    }

    public function test_closed_project_and_demoted_team_supervisor_cannot_write(): void
    {
        $id = $this->createTemp();
        $this->project->update(['status' => 'closed']);
        $this->postJson($this->url(), $this->payload())->assertConflict();
        $this->project->update(['status' => 'active']);
        $this->as($this->supervisor);
        $this->supervisor->stockCountTeamMember()->update(['role' => 'counter']);
        $this->postJson($this->url().'/'.$id.'/approve')->assertForbidden();
    }

    public function test_supervisor_creates_project_and_assigns_team_without_tenant_spoofing(): void
    {
        $this->postJson('/api/counting/projects', ['name' => 'Test', 'business_id' => 1, 'branch_id' => 1])->assertForbidden();
        $this->as($this->supervisor);
        $this->postJson('/api/counting/projects', ['name' => 'Test', 'business_id' => 1, 'branch_id' => 2])->assertUnprocessable();
        $p = $this->postJson('/api/counting/projects', ['name' => 'Test', 'business_id' => 1, 'branch_id' => 1])->assertCreated()->json('data.id');
        $this->assertDatabaseHas('stock_count_project_members', ['project_id' => $p, 'team_member_id' => $this->supervisor->stockCountTeamMember->id, 'role' => 'supervisor']);
        $this->postJson('/api/counting/projects/'.$p.'/members', ['team_member_id' => $this->counter->stockCountTeamMember->id, 'role' => 'counter', 'can_count' => false])->assertOk();
        $this->as($this->counter);
        $this->getJson('/api/counting/projects/'.$p)->assertOk();
        $this->postJson('/api/counting/projects/'.$p.'/zones', ['name' => 'Shelf'])->assertForbidden();
    }

    public function test_explicit_approved_catalog_import_requires_mapping_and_never_posts_stock(): void
    {
        $id = $this->createTemp();
        $this->as($this->supervisor);
        $this->postJson($this->url().'/'.$id.'/approve')->assertOk();
        DB::table('units')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Pieces', 'short_name' => 'pcs']);
        $service = app(ApprovedProductImport::class);
        $official = $service->import($this->supervisor, StockCountTempProduct::findOrFail($id), 1);
        $repeat = $service->import($this->supervisor, StockCountTempProduct::findOrFail($id), 1);
        $this->assertSame($official->id, $repeat->id);
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('product_stocks', 0);
        $this->assertDatabaseHas('stock_count_product_events', ['temp_product_id' => $id, 'action' => 'catalog_imported']);
    }

    public function test_counting_bearer_tokens_are_accepted_without_opening_business_api_access(): void
    {
        $token = $this->counter->createToken('stockflow-count', ['stock-count'])->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson($this->url())->assertOk();
        $this->withToken($token)->getJson('/api/business-categories')->assertForbidden();
    }

    public function test_concurrent_offline_submissions_return_one_creation_and_one_replay(): void
    {
        if (! function_exists('proc_open')) {
            $this->markTestSkipped('Process creation is required for concurrency testing.');
        }
        DB::statement('PRAGMA journal_mode = WAL');
        $token = $this->counter->createToken('concurrency-test', ['stock-count'])->plainTextToken;
        $input = json_encode(['database' => $this->databaseFile, 'token' => $token,
            'url' => $this->url(), 'payload' => $this->payload()], JSON_THROW_ON_ERROR);
        $workers = [];
        try {
            for ($i = 0; $i < 2; $i++) {
                $process = proc_open([PHP_BINARY, base_path('tests/Fixtures/stock_count_submission_worker.php')],
                    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
                $this->assertIsResource($process);
                stream_set_timeout($pipes[1], 15);
                fwrite($pipes[0], $input."\n");
                fflush($pipes[0]);
                $workers[] = [$process, $pipes];
            }
            foreach ($workers as [$process, $pipes]) {
                $this->assertSame("ready\n", fgets($pipes[1]));
            }
            foreach ($workers as [$process, $pipes]) {
                fwrite($pipes[0], "go\n");
                fclose($pipes[0]);
            }
            $statuses = [];
            foreach ($workers as [$process, $pipes]) {
                $output = stream_get_contents($pipes[1]);
                $error = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $this->assertSame(0, proc_close($process), $error);
                $result = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
                $statuses[] = $result['status'];
                $this->assertContains($result['status'], [200, 201], $output);
            }
            $workers = [];
            sort($statuses);
            $this->assertSame([200, 201], $statuses);
            $this->assertDatabaseCount('stock_count_temp_products', 1);
            $this->assertDatabaseCount('stock_count_product_events', 1);
        } finally {
            foreach ($workers as [$process, $pipes]) {
                foreach ($pipes as $pipe) {
                    if (is_resource($pipe)) {
                        fclose($pipe);
                    }
                }
                if (is_resource($process)) {
                    proc_terminate($process);
                    proc_close($process);
                }
            }
        }
    }

    public function test_candidates_include_barcode_sku_and_shared_business_catalog_only(): void
    {
        $id = $this->createTemp(['name' => 'Unique stage name', 'sku' => 'SKU-1']);
        $barcode = $this->official(1, null, ['name' => 'Barcode match', 'barcode' => 'TEA-01']);
        $sku = $this->official(1, 1, ['name' => 'SKU match', 'sku' => 'SKU-1']);
        $this->official(2, 2, ['name' => 'Unique stage name', 'barcode' => 'TEA-01', 'sku' => 'SKU-1']);
        $this->as($this->supervisor);
        $response = $this->getJson($this->url().'/'.$id.'/matches')->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame([$barcode->id, $sku->id], array_column($response->json('data'), 'id'));
        $this->assertSame(['barcode'], $response->json('data.0.reasons'));
        $this->assertSame(['sku'], $response->json('data.1.reasons'));
    }

    public function test_matched_temporary_and_official_counts_share_canonical_totals(): void
    {
        $id = $this->createTemp();
        $official = $this->official();
        $entry = ['quantity' => '2', 'device_id' => 'phone-a', 'counted_at' => '2026-01-01T10:00:00Z'];
        $url = '/api/counting/projects/'.$this->project->id.'/entries';
        $this->postJson($url, $entry + ['uuid' => Str::uuid(), 'temp_product_id' => $id])->assertCreated();
        $this->postJson($url, $entry + ['uuid' => Str::uuid(), 'official_product_id' => $official->id])->assertCreated();
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.product_name', $official->name);
        $this->as($this->supervisor);
        $this->postJson($this->url().'/'.$id.'/match', ['stockflow_product_id' => $official->id])->assertOk();
        $this->getJson('/api/counting/projects/'.$this->project->id.'/totals')->assertOk()
            ->assertJsonCount(1, 'data.totals')->assertJsonPath('data.totals.0.official_product_id', $official->id)
            ->assertJsonPath('data.totals.0.quantity', '4')->assertJsonPath('data.zones.0.needs_duplicate_review', true);
    }

    public function test_counting_permissions_rejected_sources_and_foreign_temp_sources_are_enforced(): void
    {
        $id = $this->createTemp();
        $entry = ['uuid' => (string) Str::uuid(), 'quantity' => 1, 'device_id' => 'phone', 'counted_at' => '2026-01-01T10:00:00Z', 'temp_product_id' => $id];
        $url = '/api/counting/projects/'.$this->project->id.'/entries';
        $this->project->members()->where('team_member_id', $this->counter->stockCountTeamMember->id)->update(['can_count' => false]);
        $this->postJson($url, $entry)->assertForbidden();
        $this->as($this->supervisor);
        $this->postJson('/api/counting/projects/'.$this->otherProject->id.'/entries', $entry)->assertNotFound();
        $this->postJson($this->url().'/'.$id.'/reject', ['reason' => 'Invalid'])->assertOk();
        $this->postJson($url, $entry)->assertConflict();
    }

    public function test_counting_admin_can_still_create_projects(): void
    {
        $this->supervisor->stockCountTeamMember()->update(['role' => 'admin']);
        $this->as($this->supervisor);
        $this->postJson('/api/counting/projects', ['name' => 'Admin project', 'business_id' => 1, 'branch_id' => 1])->assertCreated();
    }

    public function test_mobile_client_selectors_and_team_directory_are_supervisor_only(): void
    {
        $this->getJson('/api/counting/projects/options')->assertForbidden();
        $this->getJson('/api/counting/projects/'.$this->project->id.'/team-options')->assertForbidden();
        $this->as($this->supervisor);
        $options = $this->getJson('/api/counting/projects/options?search=Client%20A')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', 1)->assertJsonCount(2, 'data.0.branches');
        $this->assertSame(['id', 'name', 'branches'], array_keys($options->json('data.0')));
        $this->counter->stockCountTeamMember()->update(['status' => 'inactive']);
        $this->getJson('/api/counting/projects/'.$this->project->id.'/team-options')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/counting/projects/'.$this->project->id)->assertOk()->assertJsonPath('data.business_name', 'Client A')->assertJsonPath('data.my_assignment.role', 'supervisor')->assertJsonCount(3, 'data.members');
        $this->getJson('/api/counting/projects')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.entries_count', 0);
        $unassigned = $this->makeUser('supervisor');
        $this->as($unassigned);
        $this->getJson('/api/counting/projects/'.$this->project->id.'/team-options')->assertForbidden();
    }

    public function test_supervisor_creates_products_counts_and_reads_project_summary(): void
    {
        $this->as($this->supervisor);
        $id = $this->createTemp();
        $this->postJson('/api/counting/projects/'.$this->project->id.'/entries', [
            'uuid' => (string) Str::uuid(), 'temp_product_id' => $id, 'quantity' => '12.5',
            'device_id' => 'supervisor-phone', 'counted_at' => '2026-01-01T10:00:00Z',
        ])->assertCreated();
        $this->getJson('/api/counting/projects/'.$this->project->id.'/summary')->assertOk()
            ->assertJsonPath('data.total_products', 1)->assertJsonPath('data.counted_products', 1)
            ->assertJsonPath('data.progress', 100)->assertJsonPath('data.events', 1)
            ->assertJsonPath('data.members.0.user_id', $this->supervisor->id);
        $this->as($this->counter);
        $this->getJson('/api/counting/projects/'.$this->project->id.'/entries?mine=1')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/counting/projects/'.$this->otherProject->id.'/summary')->assertForbidden();
        $this->assertDatabaseCount('product_stocks', 0);
    }
}
