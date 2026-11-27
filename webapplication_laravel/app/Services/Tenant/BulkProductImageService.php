<?php

namespace App\Services\Tenant;

use App\Models\{Branch, BulkProductImageImport, Product, ProductGalleryImage, User};
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class BulkProductImageService
{
    public const MAX_FILES = 10000;
    public const MAX_IMAGE_BYTES = 8388608;
    public const MAX_TOTAL_BYTES = 536870912;

    public function scan(BulkProductImageImport $import): void
    {
        $zip = new ZipArchive;
        if ($zip->open(Storage::disk('local')->path($import->archive_path)) !== true) {
            throw new RuntimeException('The ZIP file could not be opened.');
        }
        try {
            if ($zip->numFiles > self::MAX_FILES + 1000) {
                throw new RuntimeException('ZIP contains too many entries. Maximum: 10,000 images.');
            }
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $total += $stat['size'];
                if ($total > self::MAX_TOTAL_BYTES) {
                    throw new RuntimeException('Uncompressed ZIP exceeds 512 MB. Split it into smaller ZIP files.');
                }
            }
            $products = Product::query()->where('business_id', $import->business_id)
                ->where('branch_id', $import->branch_id)->get(['id', 'sku', 'name', 'image']);
            $matcher = new BulkProductImageMatcher($products);
            $gallery = ProductGalleryImage::whereIn('product_id', $products->pluck('id'))->get()
                ->keyBy(fn ($image) => $image->product_id . ':' . $image->position);
            $fileCount = 0;
            $stagedBytes = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = $stat['name'];
                if (str_ends_with($name, '/')) {
                    continue;
                }
                if (++$fileCount > self::MAX_FILES) {
                    throw new RuntimeException('Maximum: 10,000 images per ZIP.');
                }
                $row = ['filename' => mb_substr($name, 0, 1024), 'status' => 'unmatched'];
                try {
                    $this->validateEntry($name, $stat['size'], $stat['comp_size']);
                    $zip->getExternalAttributesIndex($i, $opsys, $attributes);
                    if (($attributes >> 16 & 0170000) === 0120000) {
                        throw new RuntimeException('Symbolic links are not supported.');
                    }
                    $match = $matcher->match(pathinfo(basename($name), PATHINFO_FILENAME), $import->match_by);
                    $row['position'] = $match['position'];
                    $row['reason'] = $match['reason'];
                    if ($product = $match['product']) {
                        $row['product_id'] = $product->id;
                        $row['product_name'] = $product->name;
                        $row['previous_path'] = $match['position'] === 1 ? $product->image : $gallery->get($product->id . ':' . $match['position'])?->path;
                        $bytes = $zip->getFromIndex($i, self::MAX_IMAGE_BYTES + 1);
                        if ($bytes === false || strlen($bytes) !== $stat['size']) {
                            throw new RuntimeException('Image could not be read completely.');
                        }
                        $encoded = $this->encodeImage($bytes);
                        unset($bytes);
                        $stagedBytes += strlen($encoded);
                        if ($stagedBytes > self::MAX_TOTAL_BYTES) {
                            throw new RuntimeException('Optimized images exceed 512 MB. Split the ZIP into smaller uploads.');
                        }
                        $row['source_path'] = $this->directory($import) . '/' . Str::uuid() . '.webp';
                        if (!Storage::disk('local')->put($row['source_path'], $encoded)) {
                            throw new RuntimeException('Could not stage the image.');
                        }
                        $row['status'] = 'matched';
                    }
                } catch (RuntimeException $error) {
                    $row['status'] = 'invalid';
                    $row['reason'] = $error->getMessage();
                }
                $import->items()->create($row);
            }
            // Reject every duplicate target. Never silently let ZIP ordering pick a winner.
            $duplicates = $import->items()->where('status', 'matched')->select('product_id', 'position')
                ->groupBy('product_id', 'position')->havingRaw('COUNT(*) > 1')->get();
            foreach ($duplicates as $duplicate) {
                $import->items()->where('product_id', $duplicate->product_id)->where('position', $duplicate->position)
                    ->update(['status' => 'invalid', 'reason' => 'Multiple files target the same product image. Rename or remove duplicates.']);
            }
            $import->update(['status' => 'ready', 'expires_at' => now('UTC')->addDay()]);
        } finally {
            $zip->close();
            Storage::disk('local')->delete($import->archive_path);
            $import->update(['archive_path' => null]);
        }
    }

    public function save(BulkProductImageImport $import): void
    {
        $owner = User::find($import->user_id);
        if (!$owner?->isBusinessOwner() || (int) $owner->business_id !== (int) $import->business_id) {
            throw new RuntimeException('The importing account no longer has business owner access.');
        }
        if (!Branch::whereKey($import->branch_id)->where('business_id', $import->business_id)->where('status', 'active')->exists()) {
            throw new RuntimeException('The selected branch is no longer available.');
        }
        $import->items()->where('status', 'matched')->chunkById(100, function ($rows) use ($import) {
            foreach ($rows as $row) {
                $newPath = null;
                try {
                    DB::transaction(function () use ($import, $row, &$newPath) {
                        $product = Product::whereKey($row->product_id)->where('business_id', $import->business_id)
                            ->where('branch_id', $import->branch_id)->lockForUpdate()->first();
                        if (!$product) {
                            $row->update(['status' => 'skipped', 'reason' => 'Product is no longer in this branch.']);
                            return;
                        }
                        $gallery = $row->position == 1 ? null : ProductGalleryImage::where('product_id', $product->id)->where('position', $row->position)->first();
                        $currentPath = $row->position == 1 ? $product->image : $gallery?->path;
                        if (($currentPath ?? '') !== ($row->previous_path ?? '')) {
                            $row->update(['status' => 'skipped', 'reason' => 'Image changed since preview. Upload again to review the new image.']);
                            return;
                        }
                        if ($currentPath && !$import->overwrite) {
                            $row->update(['status' => 'skipped', 'reason' => 'Existing image kept.']);
                            return;
                        }
                        $newPath = 'products/' . $import->business_id . '/' . Str::uuid() . '.webp';
                        $stream = Storage::disk('local')->readStream($row->source_path);
                        if (!is_resource($stream)) {
                            throw new RuntimeException('Staged image is missing.');
                        }
                        try {
                            if (!Storage::disk('public')->put($newPath, $stream)) {
                                throw new RuntimeException('Image storage failed.');
                            }
                        } finally {
                            fclose($stream);
                        }
                        if ($row->position == 1) {
                            $product->update(['image' => $newPath]);
                        } else {
                            ProductGalleryImage::updateOrCreate(['product_id' => $product->id, 'position' => $row->position], ['path' => $newPath]);
                        }
                        $row->update(['status' => 'success', 'reason' => null]);
                    });
                } catch (\Throwable $error) {
                    if ($newPath) {
                        Storage::disk('public')->delete($newPath);
                    }
                    report($error);
                    $row->update(['status' => 'failed', 'reason' => 'Could not save image. Try this file again.']);
                }
            }
        });
        $import->update(['status' => 'completed']);
        $this->cleanup($import);
    }

    public function validateEntry(string $name, int $size, int $compressed): void
    {
        if (str_contains($name, "\0") || str_contains($name, '\\') || str_starts_with($name, '/')
            || preg_match('~(^|/)\.\.?(/|$)|^[a-z]:~i', $name)) {
            throw new RuntimeException('Unsafe ZIP path.');
        }
        if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new RuntimeException('Only JPG, PNG and WebP images are supported.');
        }
        if ($size < 1 || $size > self::MAX_IMAGE_BYTES || $size / max(1, $compressed) > 200) {
            throw new RuntimeException('Image exceeds 8 MB or has an unsafe compression ratio.');
        }
    }

    public function encodeImage(string $bytes): string
    {
        $info = @getimagesizefromstring($bytes);
        if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)
            || $info[0] * $info[1] > 12000000) {
            throw new RuntimeException('Invalid image or image exceeds 12 megapixels.');
        }
        $source = @imagecreatefromstring($bytes);
        if (!$source) {
            throw new RuntimeException('Image cannot be decoded.');
        }
        $scale = min(1, 1600 / max($info[0], $info[1]));
        $target = imagecreatetruecolor(max(1, (int) round($info[0] * $scale)), max(1, (int) round($info[1] * $scale)));
        imagealphablending($target, false);
        imagesavealpha($target, true);
        try {
            imagecopyresampled($target, $source, 0, 0, 0, 0, imagesx($target), imagesy($target), $info[0], $info[1]);
            ob_start();
            $ok = imagewebp($target, null, 85);
            $encoded = ob_get_clean();
            if (!$ok || !$encoded) {
                throw new RuntimeException('Image conversion failed.');
            }
            return $encoded;
        } finally {
            imagedestroy($source);
            imagedestroy($target);
        }
    }

    public function directory(BulkProductImageImport $import): string
    {
        return 'bulk-product-images/' . $import->token;
    }

    public function cleanup(BulkProductImageImport $import): void
    {
        Storage::disk('local')->deleteDirectory($this->directory($import));
        $import->items()->update(['source_path' => null]);
    }
}
