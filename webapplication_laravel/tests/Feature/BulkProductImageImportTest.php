<?php

namespace Tests\Feature;

use App\Jobs\ProcessBulkProductImages;
use App\Models\{BulkProductImageImport, Product, ProductGalleryImage, User};
use App\Services\Tenant\{BulkProductImageMatcher, BulkProductImageService};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Bus, DB, Schema, Storage};
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class BulkProductImageImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if ($socket = getenv('BULK_IMAGE_TEST_SOCKET')) {
            config(['database.default' => 'bulk_image_test', 'database.connections.bulk_image_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_bulk_image_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('bulk_image_test');
        } elseif (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        } else {
            $this->markTestSkipped('Requires SQLite or an isolated BULK_IMAGE_TEST_SOCKET database.');
        }
        Schema::disableForeignKeyConstraints();
        foreach (['bulk_product_image_import_items', 'bulk_product_image_imports', 'product_gallery_images', 'products', 'branches', 'businesses', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
        Schema::create('products', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('branch_id');
            $table->string('name'); $table->string('sku')->nullable(); $table->string('image')->nullable(); $table->timestamps();
        });
        Schema::create('businesses', function (Blueprint $table) { $table->id(); $table->string('name'); });
        Schema::create('branches', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->string('name'); $table->string('status')->default('active');
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->string('role'); $table->string('name');
        });
        (require database_path('migrations/2026_10_17_160000_create_bulk_product_image_imports.php'))->up();
        DB::table('businesses')->insert([['id' => 1, 'name' => 'Shop'], ['id' => 2, 'name' => 'Other Shop']]);
        DB::table('branches')->insert([
            ['id' => 66, 'business_id' => 1, 'name' => 'Main'], ['id' => 67, 'business_id' => 1, 'name' => 'Other'],
            ['id' => 68, 'business_id' => 2, 'name' => 'Foreign'],
        ]);
        DB::table('users')->insert([
            ['id' => 7, 'business_id' => 1, 'role' => 'business_owner', 'name' => 'Owner'],
            ['id' => 8, 'business_id' => 1, 'role' => 'seller', 'name' => 'Seller'],
            ['id' => 9, 'business_id' => 2, 'role' => 'business_owner', 'name' => 'Foreign Owner'],
        ]);
        Product::insert([
            ['id' => 101, 'business_id' => 1, 'branch_id' => 66, 'name' => 'Cream', 'sku' => 'CREAM-01', 'image' => null],
            ['id' => 102, 'business_id' => 1, 'branch_id' => 66, 'name' => 'Lotion', 'sku' => 'LOT_2', 'image' => 'products/existing.png'],
            ['id' => 103, 'business_id' => 1, 'branch_id' => 67, 'name' => 'Other branch', 'sku' => 'OTHER', 'image' => null],
            ['id' => 104, 'business_id' => 2, 'branch_id' => 68, 'name' => 'Foreign shop', 'sku' => 'FOREIGN', 'image' => null],
        ]);
        Storage::fake('local'); Storage::fake('public');
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureHasBranch::class,
            \App\Http\Middleware\CheckSubscription::class,
            \App\Http\Middleware\SetBusinessTimezone::class,
        ]);
    }

    private function image(): string
    {
        $image = imagecreatetruecolor(24, 24);
        ob_start(); imagepng($image); $bytes = ob_get_clean(); imagedestroy($image);
        return $bytes;
    }

    private function draft(array $files, string $mode = 'auto'): BulkProductImageImport
    {
        $token = (string) Str::uuid();
        $path = 'bulk-product-images/' . $token . '/upload.zip';
        Storage::disk('local')->makeDirectory(dirname($path));
        $zip = new ZipArchive;
        $zip->open(Storage::disk('local')->path($path), ZipArchive::CREATE);
        foreach ($files as $name => $bytes) { $zip->addFromString($name, $bytes ?? $this->image()); }
        $zip->close();
        return BulkProductImageImport::create([
            'token' => $token, 'business_id' => 1, 'branch_id' => 66, 'user_id' => 7,
            'match_by' => $mode, 'archive_path' => $path, 'status' => 'scanning', 'expires_at' => now()->addDay(),
        ]);
    }

    private function scan(array $files, string $mode = 'auto'): BulkProductImageImport
    {
        $import = $this->draft($files, $mode);
        (new BulkProductImageService)->scan($import);
        return $import->fresh();
    }

    public function test_preview_matches_only_current_business_and_branch_without_changing_products(): void
    {
        $import = $this->scan(['folder/101.jpg' => null, 'lot_2.png' => null, '103.jpg' => null, 'FOREIGN.png' => null]);
        $this->assertSame('ready', $import->status);
        $this->assertSame(2, $import->items()->where('status', 'matched')->count());
        $this->assertSame(2, $import->items()->where('status', 'unmatched')->count());
        $this->assertNull(Product::find(101)->image);
        $this->assertSame('products/existing.png', Product::find(102)->image);
        $this->assertNull($import->archive_path);
    }

    public function test_gallery_suffixes_and_exact_skus_and_duplicate_targets_are_handled(): void
    {
        $import = $this->scan(['101.jpg' => null, '101_1.png' => null, '101_2.png' => null, 'LOT_2.png' => null]);
        $this->assertSame(2, $import->items()->where('status', 'invalid')->count());
        $gallery = $import->items()->where('filename', '101_2.png')->first();
        $this->assertEquals(2, $gallery->position);
        $this->assertEquals(101, $gallery->product_id);
        $exactSku = $import->items()->where('filename', 'LOT_2.png')->first();
        $this->assertEquals(1, $exactSku->position);
        $this->assertEquals(102, $exactSku->product_id);
    }

    public function test_numeric_sku_collision_is_ambiguous_until_mode_is_explicit(): void
    {
        $a = new Product(['sku' => 'CREAM']); $a->id = 101;
        $b = new Product(['sku' => '101']); $b->id = 202;
        $matcher = new BulkProductImageMatcher(collect([$a, $b]));
        $this->assertNull($matcher->match('101', 'auto')['product']);
        $this->assertSame(101, $matcher->match('101', 'id')['product']->id);
        $this->assertSame(202, $matcher->match('101', 'sku')['product']->id);
    }

    public function test_unsafe_paths_and_non_images_never_become_public(): void
    {
        $import = $this->scan(['../101.jpg' => null, '/101.png' => null, '101.php' => '<?php echo 1;', '101.webp' => 'not an image']);
        $this->assertSame(4, $import->items()->where('status', 'invalid')->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertNull(Product::find(101)->image);
    }

    public function test_save_keeps_existing_by_default_and_saves_main_and_gallery(): void
    {
        $import = $this->scan(['101.jpg' => null, '101_2.png' => null, '102.png' => null]);
        $import->update(['status' => 'saving']);
        (new BulkProductImageService)->save($import);
        $this->assertSame('completed', $import->fresh()->status);
        $this->assertSame(2, $import->items()->where('status', 'success')->count());
        $this->assertSame(1, $import->items()->where('status', 'skipped')->count());
        Storage::disk('public')->assertExists(Product::find(101)->image);
        Storage::disk('public')->assertExists(ProductGalleryImage::where('product_id', 101)->first()->path);
        $this->assertSame('products/existing.png', Product::find(102)->image);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_explicit_overwrite_does_not_replace_image_changed_after_preview(): void
    {
        $import = $this->scan(['101.jpg' => null, '102.png' => null]);
        Product::whereKey(101)->update(['image' => 'products/changed.png']);
        $import->update(['status' => 'saving', 'overwrite' => true]);
        (new BulkProductImageService)->save($import);
        $this->assertSame('products/changed.png', Product::find(101)->image);
        $this->assertNotSame('products/existing.png', Product::find(102)->image);
        $this->assertSame(1, $import->items()->where('status', 'skipped')->count());
    }

    public function test_products_moved_to_another_branch_after_preview_are_skipped(): void
    {
        $import = $this->scan(['101.jpg' => null]);
        Product::whereKey(101)->update(['branch_id' => 67]);
        $import->update(['status' => 'saving']);
        (new BulkProductImageService)->save($import);
        $this->assertNull(Product::find(101)->image);
        $this->assertSame('skipped', $import->items()->first()->status);
    }

    public function test_non_owners_are_blocked_from_every_endpoint(): void
    {
        $this->actingAs(User::find(8));
        $base = '/tenant/inventory/bulk-images';
        foreach ([$base, $base . '/token', $base . '/token/image/1', $base . '/token/report'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
        $this->postJson($base)->assertForbidden();
        $this->postJson($base . '/token/confirm')->assertForbidden();
    }

    public function test_other_owner_cannot_read_confirm_or_download_another_business_import(): void
    {
        $import = $this->scan(['101.jpg' => null]);
        $this->actingAs(User::find(9));
        $base = '/tenant/inventory/bulk-images/' . $import->token;
        $this->getJson($base)->assertNotFound();
        $this->getJson($base . '/report')->assertNotFound();
        $this->getJson($base . '/image/' . $import->items()->first()->id)->assertNotFound();
        $this->postJson($base . '/confirm', ['overwrite' => true])->assertNotFound();
    }

    public function test_owner_can_confirm_once_and_expired_preview_is_rejected(): void
    {
        Bus::fake([ProcessBulkProductImages::class]);
        config(['queue.default' => 'database']);
        $this->actingAs(User::find(7));
        $import = $this->scan(['101.jpg' => null]);
        $url = '/tenant/inventory/bulk-images/' . $import->token . '/confirm';
        $this->postJson($url, ['overwrite' => false])->assertAccepted();
        $this->postJson($url, ['overwrite' => true])->assertStatus(409);
        Bus::assertDispatched(ProcessBulkProductImages::class, 1);
        $expired = $this->scan(['101.jpg' => null]);
        $expired->update(['expires_at' => now()->subMinute()]);
        $this->postJson('/tenant/inventory/bulk-images/' . $expired->token . '/confirm', ['overwrite' => false])->assertStatus(422);
    }

    public function test_owner_upload_starts_preview_and_rejects_foreign_branch(): void
    {
        Bus::fake([ProcessBulkProductImages::class]);
        config(['queue.default' => 'database']);
        $this->actingAs(User::find(7));
        $draft = $this->draft(['101.jpg' => null]);
        $file = new UploadedFile(Storage::disk('local')->path($draft->archive_path), 'images.zip', 'application/zip', null, true);
        $this->post('/tenant/inventory/bulk-images', ['branch_id' => 66, 'match_by' => 'auto', 'file' => $file], ['Accept' => 'application/json'])->assertAccepted()->assertJsonStructure(['token']);
        Bus::assertDispatched(ProcessBulkProductImages::class, 1);
        $this->postJson('/tenant/inventory/bulk-images', ['branch_id' => 68, 'match_by' => 'auto'])->assertJsonValidationErrors('branch_id');
    }
    public function test_preview_and_private_images_are_accessible_only_to_importing_owner(): void
    {
        $import = $this->scan(['101.jpg' => null]);
        $row = $import->items()->first();
        $this->actingAs(User::find(7));
        $base = '/tenant/inventory/bulk-images/' . $import->token;
        $this->getJson($base)->assertOk()->assertJsonPath('counts.matched', 1)
            ->assertJsonPath('items.data.0.product_id', 101)->assertJsonPath('items.data.0.position', 1);
        $this->get($base . '/image/' . $row->id)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $otherOwner = User::find(7)->replicate(); $otherOwner->id = 999;
        $this->actingAs($otherOwner);
        $this->getJson($base)->assertNotFound();
    }

    public function test_report_escapes_spreadsheet_formulas(): void
    {
        $import = $this->scan(['=101.jpg' => null]);
        $this->actingAs(User::find(7));
        $response = $this->get('/tenant/inventory/bulk-images/' . $import->token . '/report')->assertOk();
        $this->assertStringContainsString("'=101.jpg", $response->streamedContent());
    }

    public function test_expired_staging_is_cleaned_without_removing_saved_product_files(): void
    {
        $import = $this->scan(['101.jpg' => null]);
        Storage::disk('public')->put('products/existing.png', $this->image());
        $import->update(['expires_at' => now()->subDays(2)]);
        DB::table('bulk_product_image_imports')->where('id', $import->id)->update(['updated_at' => now()->subDays(2)]);
        $this->artisan('inventory:cleanup-image-imports')->assertSuccessful();
        $this->assertSame('expired', $import->fresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Storage::disk('public')->assertExists('products/existing.png');
    }

    public function test_revoked_owner_cannot_save_a_queued_import(): void
    {
        $import = $this->scan(['101.jpg' => null]);
        DB::table('users')->where('id', 7)->update(['role' => 'seller']);
        $this->expectException(\RuntimeException::class);
        (new BulkProductImageService)->save($import);
    }

    public function test_job_failure_marks_unsaved_matches_failed_and_cleans_private_files(): void
    {
        $import = $this->scan(['101.jpg' => null]);
        (new ProcessBulkProductImages($import->id, 'save'))->failed(new \RuntimeException('Upload expired.'));
        $this->assertSame('failed', $import->fresh()->status);
        $this->assertSame('failed', $import->items()->first()->status);
        $this->assertNull(Product::find(101)->image);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_unavailable_branch_cannot_receive_queued_images(): void
    {
        $import = $this->scan(['101.jpg' => null]);
        DB::table('branches')->where('id', 66)->update(['status' => 'inactive']);
        $this->expectException(\RuntimeException::class);
        (new BulkProductImageService)->save($import);
    }

    public function test_new_preview_remains_visible_across_web_and_worker_timezones(): void
    {
        $originalTimezone = date_default_timezone_get();
        $originalConfig = config('app.timezone');
        try {
            date_default_timezone_set('Etc/GMT+12');
            config(['app.timezone' => 'Etc/GMT+12']);
            $import = $this->draft(['101.jpg' => null]);
            date_default_timezone_set('Pacific/Kiritimati');
            config(['app.timezone' => 'Pacific/Kiritimati']);
            (new ProcessBulkProductImages($import->id, 'scan'))->handle(new BulkProductImageService);
            $import->refresh();
            $this->assertFalse($import->previewHasExpired());
            $this->assertGreaterThan(23 * 3600, $import->expires_at->timestamp - now('UTC')->timestamp);
            $this->actingAs(User::find(7));
            $base = '/tenant/inventory/bulk-images/' . $import->token;
            $data = $this->getJson($base)->assertOk()->assertJsonPath('expired', false)->json();
            $this->assertStringStartsWith('/tenant/inventory/bulk-images/', $data['items']['data'][0]['preview_url']);
            $this->get($data['items']['data'][0]['preview_url'])->assertOk()->assertHeader('Content-Type', 'image/webp');
        } finally {
            date_default_timezone_set($originalTimezone);
            config(['app.timezone' => $originalConfig]);
        }
    }

    public function test_expired_preview_does_not_publish_broken_thumbnail_links(): void
    {
        $import = $this->scan(['101.jpg' => null]);
        $import->update(['expires_at' => now('UTC')->subMinute()]);
        $this->actingAs(User::find(7));
        $base = '/tenant/inventory/bulk-images/' . $import->token;
        $this->getJson($base)->assertOk()->assertJsonPath('expired', true)->assertJsonPath('items.data.0.preview_url', null);
        $this->get($base . '/image/' . $import->items()->first()->id)->assertStatus(410);
    }

    public function test_cleanup_worker_does_not_expire_active_preview_in_a_different_timezone(): void
    {
        $import = $this->scan(['101.jpg' => null]);
        $import->update(['expires_at' => now('UTC')->addHours(2)]);
        DB::table('bulk_product_image_imports')->where('id', $import->id)->update(['updated_at' => now('UTC')->subDays(2)]);
        $originalTimezone = date_default_timezone_get();
        try {
            date_default_timezone_set('Pacific/Kiritimati');
            $this->artisan('inventory:cleanup-image-imports')->assertSuccessful();
            $this->assertSame('ready', $import->fresh()->status);
            Storage::disk('local')->assertExists($import->items()->first()->source_path);
        } finally {
            date_default_timezone_set($originalTimezone);
        }
    }

    public function test_scan_is_not_rejected_using_a_preview_deadline_before_preview_exists(): void
    {
        $import = $this->draft(['101.jpg' => null]);
        $import->update(['expires_at' => now('UTC')->subDays(2)]);
        (new ProcessBulkProductImages($import->id, 'scan'))->handle(new BulkProductImageService);
        $this->assertSame('ready', $import->fresh()->status);
        $this->assertFalse($import->fresh()->previewHasExpired());
        $this->assertSame(1, $import->items()->where('status', 'matched')->count());
    }

    public function test_confirmed_save_survives_preview_expiring_while_waiting_in_queue(): void
    {
        $import = $this->scan(['101.jpg' => null]);
        $import->update(['status' => 'saving', 'expires_at' => now('UTC')->subHours(2)]);
        $this->artisan('inventory:cleanup-image-imports')->assertSuccessful();
        $this->assertSame('saving', $import->fresh()->status);
        Storage::disk('local')->assertExists($import->items()->first()->source_path);
        (new ProcessBulkProductImages($import->id, 'save'))->handle(new BulkProductImageService);
        $this->assertSame('completed', $import->fresh()->status);
        Storage::disk('public')->assertExists(Product::find(101)->image);
    }

    public function test_cleanup_keeps_archive_while_scan_is_queued(): void
    {
        $import = $this->draft(['101.jpg' => null]);
        $import->update(['expires_at' => now('UTC')->subDays(2)]);
        $this->artisan('inventory:cleanup-image-imports')->assertSuccessful();
        $this->assertSame('scanning', $import->fresh()->status);
        Storage::disk('local')->assertExists($import->archive_path);
    }

}
