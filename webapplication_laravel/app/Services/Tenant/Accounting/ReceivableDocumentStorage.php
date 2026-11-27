<?php

namespace App\Services\Tenant\Accounting;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReceivableDocumentStorage
{
    public const MAX_STORED_BYTES = 2 * 1024 * 1024;

    public function store(UploadedFile $file, int $businessId): array
    {
        if ($file->getMimeType() === 'application/pdf' && $file->getSize() > self::MAX_STORED_BYTES) {
            throw ValidationException::withMessages(['attachments' => __('receivables.document_too_large')]);
        }
        $contents = file_get_contents($file->getRealPath());
        $name = $file->getClientOriginalName();
        $extension = $file->extension();
        if (in_array($file->getMimeType(), ['image/jpeg', 'image/png'], true)) {
            $compressed = $this->compress($file);
            // Small images are already economical; keep the smaller representation.
            if (strlen($compressed) < strlen($contents)) {
                $contents = $compressed;
                $extension = 'jpg';
                $name = pathinfo($name, PATHINFO_FILENAME).'.jpg';
            }
        }
        if (strlen($contents) > self::MAX_STORED_BYTES) {
            throw ValidationException::withMessages(['attachments' => __('receivables.document_too_large')]);
        }
        $path = 'receivables/'.$businessId.'/'.Str::uuid().'.'.$extension;
        if (! Storage::disk('local')->put($path, $contents)) {
            throw ValidationException::withMessages(['attachments' => __('receivables.upload_failed')]);
        }

        return ['path' => $path, 'name' => $name, 'original_name' => $file->getClientOriginalName(),
            'sha256' => hash_file('sha256', $file->getRealPath()), 'size' => strlen($contents)];
    }

    private function compress(UploadedFile $file): string
    {
        $dimensions = @getimagesize($file->getRealPath());
        if (! $dimensions || $dimensions[0] * $dimensions[1] > 20000000 || ! function_exists('imagecreatefromstring')) {
            throw ValidationException::withMessages(['attachments' => __('receivables.image_unreadable')]);
        }
        $source = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $source) {
            throw ValidationException::withMessages(['attachments' => __('receivables.image_unreadable')]);
        }
        $target = null;
        try {
            // Bake camera orientation into the pixels before removing image metadata.
            if ($file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
                $exif = @exif_read_data($file->getRealPath());
                $orientation = (int) ($exif['Orientation'] ?? 1);
                if (in_array($orientation, [2, 4, 5, 7], true)) {
                    imageflip($source, IMG_FLIP_HORIZONTAL);
                }
                $angle = match ($orientation) {
                    3, 4 => 180,
                    6, 7 => -90,
                    5, 8 => 90,
                    default => 0,
                };
                if ($angle) {
                    $rotated = imagerotate($source, $angle, 0);
                    if ($rotated === false) {
                        throw ValidationException::withMessages(['attachments' => __('receivables.image_unreadable')]);
                    }
                    imagedestroy($source);
                    $source = $rotated;
                }
            }
            $scale = min(1, 1920 / max(imagesx($source), imagesy($source)));
            $width = max(1, (int) round(imagesx($source) * $scale));
            $height = max(1, (int) round(imagesy($source) * $scale));
            $target = imagecreatetruecolor($width, $height);
            imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
            imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
            ob_start();
            try {
                if (! imagejpeg($target, null, 82)) {
                    throw ValidationException::withMessages(['attachments' => __('receivables.image_unreadable')]);
                }

                return ob_get_contents();
            } finally {
                ob_end_clean();
            }
        } finally {
            imagedestroy($source);
            if ($target) {
                imagedestroy($target);
            }
        }
    }
}
