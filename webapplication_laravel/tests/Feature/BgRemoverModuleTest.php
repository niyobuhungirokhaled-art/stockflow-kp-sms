<?php

namespace Tests\Feature;

use App\Jobs\ProcessBgRemovalJob;
use App\Models\BgRemovalJob;
use App\Models\BgRemovalPayment;
use App\Models\BgRemovalPlan;
use App\Models\BgRemovalSubscription;
use App\Models\User;
use App\Services\BgRemover\BgRemovalProcessorService;
use App\Services\BgRemover\BgRemovalQuotaService;
use App\Services\BgRemover\BgRemovalSubscriptionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class BgRemoverModuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if ($socket = (getenv('BG_REMOVER_TEST_SOCKET') ?: getenv('BULK_IMAGE_TEST_SOCKET'))) {
            config([
                'database.default' => 'bg_remover_test',
                'database.connections.bg_remover_test' => [
                    'driver' => 'mysql',
                    'unix_socket' => $socket,
                    'database' => 'stockflow_bg_remover_test',
                    'username' => 'root',
                    'password' => '',
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                ],
            ]);
            DB::purge('bg_remover_test');
        } elseif (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => ':memory:',
            ]);
            DB::purge('sqlite');
        } else {
            $this->markTestSkipped('Requires SQLite or BG_REMOVER_TEST_SOCKET MySQL instance.');
        }

        Schema::disableForeignKeyConstraints();
        foreach ([
            'bg_removal_usage_logs',
            'bg_removal_jobs',
            'bg_removal_payments',
            'bg_removal_subscriptions',
            'bg_removal_plans',
            'payment_accounts',
            'branches',
            'businesses',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->string('phone')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('role');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_number');
            $table->string('account_name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        (require database_path('migrations/2026_10_18_100000_create_bg_removal_tables.php'))->up();

        DB::table('businesses')->insert([
            ['id' => 1, 'name' => 'Kariakoo Traders', 'code' => 'KT-001', 'phone' => '0712345678', 'status' => 'active'],
            ['id' => 2, 'name' => 'Arusha Electronics', 'code' => 'AE-002', 'phone' => '0787654321', 'status' => 'active'],
        ]);

        DB::table('branches')->insert([
            ['id' => 10, 'business_id' => 1, 'name' => 'Main Branch', 'status' => 'active'],
            ['id' => 20, 'business_id' => 2, 'name' => 'Arusha Branch', 'status' => 'active'],
        ]);

        DB::table('users')->insert([
            ['id' => 1, 'business_id' => null, 'branch_id' => null, 'role' => 'super_admin', 'name' => 'Super Admin', 'email' => 'admin@stockflow.test'],
            ['id' => 11, 'business_id' => 1, 'branch_id' => 10, 'role' => 'business_owner', 'name' => 'Owner One', 'email' => 'owner1@stockflow.test'],
            ['id' => 22, 'business_id' => 2, 'branch_id' => 20, 'role' => 'business_owner', 'name' => 'Owner Two', 'email' => 'owner2@stockflow.test'],
        ]);

        Storage::fake('local');
        Storage::fake('public');

        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureHasBranch::class,
            \App\Http\Middleware\CheckSubscription::class,
            \App\Http\Middleware\SetBusinessTimezone::class,
        ]);
    }

    private function makePngBytes(int $w = 32, int $h = 32): string
    {
        $im = imagecreatetruecolor($w, $h);
        $red = imagecolorallocate($im, 220, 40, 40);
        imagefill($im, 0, 0, $red);
        ob_start();
        imagepng($im);
        $bytes = (string) ob_get_clean();
        imagedestroy($im);
        return $bytes;
    }

    public function test_default_plans_are_seeded_correctly(): void
    {
        $plans = BgRemovalPlan::orderBy('sort_order')->get();
        $this->assertCount(4, $plans);
        $this->assertSame(['Free Trial', 'Starter', 'Business', 'Pro'], $plans->pluck('name')->all());
        $this->assertSame([5, 50, 250, 1000], $plans->pluck('image_limit')->all());
    }

    public function test_new_business_gets_5_free_images_automatically_and_is_blocked_on_6th_image(): void
    {
        Bus::fake([ProcessBgRemovalJob::class]);

        $owner = User::findOrFail(11);
        $this->assertSame(0, BgRemovalSubscription::where('business_id', 1)->count());

        // Uploading 5 images without paying automatically provisions the 5-image Free Trial
        for ($i = 1; $i <= 5; $i++) {
            $file = UploadedFile::fake()->createWithContent("free-{$i}.png", $this->makePngBytes());
            $this->actingAs($owner)
                ->postJson(route('tenant.bg-remover.upload'), ['image' => $file])
                ->assertStatus(202);
        }

        $sub = BgRemovalSubscription::with('plan')->where('business_id', 1)->firstOrFail();
        $this->assertSame('free-trial', $sub->plan->slug);
        $this->assertSame(5, $sub->image_limit);
        $this->assertSame(5, $sub->images_reserved);
        $this->assertSame(0, $sub->remainingImages());

        // 6th image upload is blocked until they purchase Starter, Business, or Pro
        $sixthFile = UploadedFile::fake()->createWithContent('free-6.png', $this->makePngBytes());
        $res = $this->actingAs($owner)
            ->postJson(route('tenant.bg-remover.upload'), ['image' => $sixthFile])
            ->assertStatus(422)
            ->json();

        $this->assertStringContainsString('5 za bure', $res['message']);
    }

    public function test_manual_payment_does_not_activate_subscription_until_superadmin_approves(): void
    {
        $owner = User::findOrFail(11);
        $admin = User::findOrFail(1);
        $businessPlan = BgRemovalPlan::where('slug', 'business')->firstOrFail();

        $this->actingAs($owner)
            ->post(route('tenant.bg-remover.pay', $businessPlan->slug), [
                'duration_months' => 1,
                'payment_channel' => 'mobile_money',
                'payer_phone' => '0712345678',
                'reference' => 'mp261018xyz',
            ])
            ->assertRedirect(route('tenant.bg-remover.plans'));

        $payment = BgRemovalPayment::firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('MP261018XYZ', $payment->reference);
        $this->assertSame(0, BgRemovalSubscription::where('business_id', 1)->count());

        // Duplicate transaction reference must be rejected
        $this->actingAs($owner)
            ->from(route('tenant.bg-remover.checkout', $businessPlan->slug))
            ->post(route('tenant.bg-remover.pay', $businessPlan->slug), [
                'duration_months' => 1,
                'payment_channel' => 'mobile_money',
                'reference' => 'MP261018XYZ',
            ])
            ->assertSessionHasErrors('reference');

        // SuperAdmin approves the payment -> subscription activates with 250 images
        $this->actingAs($admin)
            ->post(route('superadmin.bg-remover.payments.approve', $payment->id))
            ->assertRedirect();

        $payment->refresh();
        $this->assertSame('paid', $payment->status);

        $sub = BgRemovalSubscription::where('business_id', 1)->where('status', 'active')->firstOrFail();
        $this->assertSame(250, $sub->image_limit);
        $this->assertSame(0, $sub->images_used);
        $this->assertSame(0, $sub->images_reserved);
        $this->assertTrue($sub->isActive());
    }

    public function test_renewal_resets_quota_and_does_not_roll_over_unused_images(): void
    {
        $admin = User::findOrFail(1);
        $starterPlan = BgRemovalPlan::where('slug', 'starter')->firstOrFail();
        $service = app(BgRemovalSubscriptionService::class);

        $firstSub = $service->createAdminDirectPayment(
            \App\Models\Business::findOrFail(1),
            $starterPlan,
            $admin,
            1,
            5000,
            'REF-FIRST-001'
        );

        $firstSub->update(['images_used' => 12]);
        $this->assertSame(38, $firstSub->remainingImages());

        // Renew with Starter again -> old subscription expires, new subscription has exactly 50 (not 88)
        $secondSub = $service->createAdminDirectPayment(
            \App\Models\Business::findOrFail(1),
            $starterPlan,
            $admin,
            1,
            5000,
            'REF-SECOND-002'
        );

        $firstSub->refresh();
        $this->assertSame('expired', $firstSub->status);
        $this->assertSame('active', $secondSub->status);
        $this->assertSame(50, $secondSub->image_limit);
        $this->assertSame(0, $secondSub->images_used);
        $this->assertSame(50, $secondSub->remainingImages());
    }

    public function test_atomic_quota_reservation_blocks_overuse_and_releases_on_failed_processing(): void
    {
        Bus::fake([ProcessBgRemovalJob::class]);

        $owner = User::findOrFail(11);
        $starterPlan = BgRemovalPlan::where('slug', 'starter')->firstOrFail();

        // Create an active subscription with only 2 images left
        $sub = BgRemovalSubscription::create([
            'business_id' => 1,
            'plan_id' => $starterPlan->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(29),
            'image_limit' => 2,
            'images_reserved' => 0,
            'images_used' => 0,
        ]);

        $file1 = UploadedFile::fake()->createWithContent('shoe-1.png', $this->makePngBytes());
        $file2 = UploadedFile::fake()->createWithContent('shoe-2.png', $this->makePngBytes());
        $file3 = UploadedFile::fake()->createWithContent('shoe-3.png', $this->makePngBytes());

        // 1st upload reserves 1 slot
        $res1 = $this->actingAs($owner)
            ->postJson(route('tenant.bg-remover.upload'), ['image' => $file1])
            ->assertStatus(202)
            ->json();

        // 2nd upload reserves the 2nd slot
        $res2 = $this->actingAs($owner)
            ->postJson(route('tenant.bg-remover.upload'), ['image' => $file2])
            ->assertStatus(202)
            ->json();

        $sub->refresh();
        $this->assertSame(2, $sub->images_reserved);
        $this->assertSame(0, $sub->images_used);
        $this->assertSame(0, $sub->remainingImages());

        // 3rd concurrent upload before jobs finish MUST be rejected with 422
        $this->actingAs($owner)
            ->postJson(route('tenant.bg-remover.upload'), ['image' => $file3])
            ->assertStatus(422);

        // Now simulate Job 1 failing -> reserved slot must be released idempotently
        $job1 = BgRemovalJob::where('uuid', $res1['job']['uuid'])->firstOrFail();
        $quotaService = app(BgRemovalQuotaService::class);
        $quotaService->releaseQuota($job1, 'Python worker failed');
        $quotaService->releaseQuota($job1, 'Duplicate failure call'); // idempotency check

        $sub->refresh();
        $job1->refresh();
        $this->assertSame('failed', $job1->status);
        $this->assertSame('released', $job1->quota_state);
        $this->assertSame(1, $sub->images_reserved);
        $this->assertSame(0, $sub->images_used);
        $this->assertSame(1, $sub->remainingImages());

        // Now simulate Job 2 succeeding -> reserved slot becomes consumed
        $job2 = BgRemovalJob::where('uuid', $res2['job']['uuid'])->firstOrFail();
        $transparentPath = 'bg-remover/jobs/1/' . $job2->uuid . '/transparent.png';
        $whitePath = 'bg-remover/jobs/1/' . $job2->uuid . '/white_bg.png';
        Storage::disk('local')->put($transparentPath, $this->makePngBytes());
        Storage::disk('local')->put($whitePath, $this->makePngBytes());

        $quotaService->confirmConsumption($job2, $transparentPath, $whitePath, 840, 32, 32);
        $quotaService->confirmConsumption($job2, $transparentPath, $whitePath, 840, 32, 32); // idempotency check

        $sub->refresh();
        $job2->refresh();
        $this->assertSame('completed', $job2->status);
        $this->assertSame('consumed', $job2->quota_state);
        $this->assertSame(0, $sub->images_reserved);
        $this->assertSame(1, $sub->images_used);
        $this->assertSame(1, $sub->remainingImages());

        // Business 1 owner can download both Transparent PNG and White BG PNG
        $this->actingAs($owner)
            ->get(route('tenant.bg-remover.download', [$job2->uuid, 'transparent']))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('tenant.bg-remover.download', [$job2->uuid, 'white']))
            ->assertOk();

        // Foreign business owner (Business 2) CANNOT view or download Business 1's processed image
        $foreignOwner = User::findOrFail(22);
        $this->actingAs($foreignOwner)
            ->get(route('tenant.bg-remover.download', [$job2->uuid, 'transparent']))
            ->assertNotFound();

        $this->actingAs($foreignOwner)
            ->getJson(route('tenant.bg-remover.status', $job2->uuid))
            ->assertNotFound();
    }

    public function test_expired_subscription_blocks_image_upload(): void
    {
        $owner = User::findOrFail(11);
        $starterPlan = BgRemovalPlan::where('slug', 'starter')->firstOrFail();

        BgRemovalSubscription::create([
            'business_id' => 1,
            'plan_id' => $starterPlan->id,
            'status' => 'active',
            'starts_at' => now()->subDays(31),
            'ends_at' => now()->subMinute(),
            'image_limit' => 50,
            'images_reserved' => 0,
            'images_used' => 5,
        ]);

        $file = UploadedFile::fake()->createWithContent('bag.png', $this->makePngBytes());

        $this->actingAs($owner)
            ->postJson(route('tenant.bg-remover.upload'), ['image' => $file])
            ->assertStatus(422);

        $this->assertSame('expired', BgRemovalSubscription::firstOrFail()->status);
    }

    public function test_superadmin_refund_cancels_active_subscription_and_cleanup_command_releases_stuck_jobs(): void
    {
        $admin = User::findOrFail(1);
        $proPlan = BgRemovalPlan::where('slug', 'pro')->firstOrFail();
        $service = app(BgRemovalSubscriptionService::class);

        $sub = $service->createAdminDirectPayment(
            \App\Models\Business::findOrFail(1),
            $proPlan,
            $admin,
            1,
            30000,
            'REF-PRO-999'
        );

        $payment = BgRemovalPayment::where('reference', 'REF-PRO-999')->firstOrFail();
        $this->assertSame('paid', $payment->status);
        $this->assertSame('active', $sub->status);

        // Create a stuck reserved job older than 30 minutes
        $sub->update(['images_reserved' => 1]);
        $stuckJob = BgRemovalJob::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'business_id' => 1,
            'user_id' => 11,
            'subscription_id' => $sub->id,
            'original_filename' => 'stuck.png',
            'status' => 'processing',
            'quota_state' => 'reserved',
            'file_size_bytes' => 1024,
            'expires_at' => now()->addDay(),
        ]);
        DB::table('bg_removal_jobs')->where('id', $stuckJob->id)->update([
            'created_at' => now()->subMinutes(45),
        ]);

        $this->artisan('bg-remover:cleanup-files')->assertExitCode(0);

        $sub->refresh();
        $stuckJob->refresh();
        $this->assertSame(0, $sub->images_reserved);
        $this->assertSame('failed', $stuckJob->status);
        $this->assertSame('released', $stuckJob->quota_state);

        // SuperAdmin refunds the payment -> subscription is cancelled
        $this->actingAs($admin)
            ->post(route('superadmin.bg-remover.payments.refund', $payment->id), [
                'admin_notes' => 'Customer requested refund',
            ])
            ->assertRedirect();

        $payment->refresh();
        $sub->refresh();
        $this->assertSame('refunded', $payment->status);
        $this->assertSame('cancelled', $sub->status);
    }
}

