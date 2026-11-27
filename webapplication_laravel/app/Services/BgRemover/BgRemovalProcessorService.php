<?php

namespace App\Services\BgRemover;

use App\Models\BgRemovalJob;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class BgRemovalProcessorService
{
    public const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public const MAX_DIMENSION = 8000;

    /**
     * Validate actual file bytes, MIME type, and image dimensions before staging.
     *
     * @return array{mime: string, ext: string, width: int, height: int, size: int}
     */
    public function validateUploadedImage(UploadedFile $file): array
    {
        $maxBytes = (int) config('services.bg_remover.max_file_bytes', 10 * 1024 * 1024);
        $size = (int) $file->getSize();

        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('Image size exceeds the maximum allowed limit (Max 10 MB).');
        }

        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath)) {
            throw new RuntimeException('Uploaded image file could not be read.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($realPath);

        if (!isset(self::ALLOWED_MIMES[$detectedMime])) {
            throw new RuntimeException('Unsupported image format. Please upload JPG, PNG, or WebP.');
        }

        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1])) {
            throw new RuntimeException('Uploaded file is not a valid image.');
        }

        [$width, $height] = [(int) $imageInfo[0], (int) $imageInfo[1]];
        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            throw new RuntimeException('Image dimensions are too large (Max 8000x8000 px).');
        }

        return [
            'mime' => $detectedMime,
            'ext' => self::ALLOWED_MIMES[$detectedMime],
            'width' => $width,
            'height' => $height,
            'size' => $size,
        ];
    }

    /**
     * Process the image using Python (rembg / scipy-pillow) when available on the server,
     * and automatically fall back to built-in Pure PHP GD segmentation if Python or
     * external packages are not installed on the deployment server.
     *
     * @return array{transparent_path: string, white_bg_path: string, width: int, height: int, processing_time_ms: int}
     */
    public function processJobImage(BgRemovalJob $job): array
    {
        $disk = Storage::disk('local');

        if (!$job->original_path || !$disk->exists($job->original_path)) {
            throw new RuntimeException('Original image file was not found in storage.');
        }

        $baseDir = 'bg-remover/jobs/' . $job->business_id . '/' . $job->uuid;
        $transparentRelPath = $baseDir . '/transparent.png';
        $whiteBgRelPath = $baseDir . '/white_bg.png';

        $inputAbsPath = $disk->path($job->original_path);
        $transparentAbsPath = $disk->path($transparentRelPath);
        $whiteBgAbsPath = $disk->path($whiteBgRelPath);

        $outDir = dirname($transparentAbsPath);
        if (!is_dir($outDir)) {
            @mkdir($outDir, 0775, true);
        }

        $startedAt = microtime(true);
        $meta = null;

        // 1. Try Python worker first if proc_open & Python are available on this server
        if (function_exists('proc_open')) {
            $meta = $this->tryPythonWorker($inputAbsPath, $transparentAbsPath, $whiteBgAbsPath);
        }

        // 2. Zero-Install Fallback: Pure PHP GD segmentation if Python is not installed or failed
        if ($meta === null || !$disk->exists($transparentRelPath) || !$disk->exists($whiteBgRelPath)) {
            $meta = $this->removeBackgroundWithPhpGd($inputAbsPath, $transparentAbsPath, $whiteBgAbsPath);
        }

        $elapsedMs = max(1, (int) round((microtime(true) - $startedAt) * 1000));

        if (!$disk->exists($transparentRelPath) || !$disk->exists($whiteBgRelPath)) {
            throw new RuntimeException('Processed output images could not be saved.');
        }

        return [
            'transparent_path' => $transparentRelPath,
            'white_bg_path' => $whiteBgRelPath,
            'width' => isset($meta['width']) ? (int) $meta['width'] : (int) $job->width,
            'height' => isset($meta['height']) ? (int) $meta['height'] : (int) $job->height,
            'processing_time_ms' => $elapsedMs,
        ];
    }

    /**
     * Attempt to run scripts/bg_remover_worker.py via available Python binary.
     * Returns decoded JSON metadata on success, or null if Python/packages are unavailable.
     */
    protected function tryPythonWorker(string $inputAbsPath, string $transparentAbsPath, string $whiteBgAbsPath): ?array
    {
        $scriptPath = (string) config('services.bg_remover.script_path', base_path('scripts/bg_remover_worker.py'));
        if (!is_file($scriptPath)) {
            return null;
        }

        $candidates = array_filter([
            (string) config('services.bg_remover.python_binary', ''),
            base_path('.venv-bg-remover/bin/python'),
            '/usr/bin/python3',
            '/usr/local/bin/python3',
            'python3',
            'python',
        ]);

        $pythonBinary = 'python3';
        foreach ($candidates as $candidate) {
            if (str_contains($candidate, '/')) {
                if (is_file($candidate) && is_executable($candidate)) {
                    $pythonBinary = $candidate;
                    break;
                }
            } else {
                $pythonBinary = $candidate;
                break;
            }
        }

        $u2netHome = (string) config('services.bg_remover.u2net_home', storage_path('app/models/.u2net'));
        if (!is_dir($u2netHome)) {
            @mkdir($u2netHome, 0775, true);
        }

        $timeoutSeconds = max(30, (int) config('services.bg_remover.timeout_seconds', 120));

        try {
            $process = new Process(
                [
                    $pythonBinary,
                    $scriptPath,
                    '--input',
                    $inputAbsPath,
                    '--output-transparent',
                    $transparentAbsPath,
                    '--output-white',
                    $whiteBgAbsPath,
                ],
                base_path(),
                [
                    'U2NET_HOME' => $u2netHome,
                    'NUMBA_CACHE_DIR' => sys_get_temp_dir() . '/numba_cache',
                    'OMP_NUM_THREADS' => '2',
                ],
                null,
                $timeoutSeconds
            );

            $process->run();

            if ($process->isSuccessful() && is_file($transparentAbsPath) && is_file($whiteBgAbsPath)) {
                $stdout = trim($process->getOutput());
                return json_decode($stdout, true) ?: ['ok' => true];
            }
        } catch (\Throwable $e) {
            // Fall through automatically to PHP GD engine
        }

        return null;
    }

    /**
     * Built-in Pure PHP GD background remover so deployment works 100% without
     * requiring Python, pip, rembg, or scipy on the host server.
     *
     * @return array{ok: bool, width: int, height: int, engine: string}
     */
    protected function removeBackgroundWithPhpGd(string $inputAbsPath, string $transparentAbsPath, string $whiteBgAbsPath): array
    {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('Neither Python worker nor PHP GD extension is available on this server.');
        }

        $rawBytes = @file_get_contents($inputAbsPath);
        if ($rawBytes === false) {
            throw new RuntimeException('Could not read input image bytes.');
        }

        $srcImg = @imagecreatefromstring($rawBytes);
        if (!$srcImg) {
            throw new RuntimeException('PHP GD could not decode the uploaded image.');
        }

        $origW = imagesx($srcImg);
        $origH = imagesy($srcImg);

        // Downsample to an analysis grid (max 360px) for fast border flood-fill segmentation
        $maxWorkDim = 360;
        $scale = min(1.0, $maxWorkDim / max(1, max($origW, $origH)));
        $workW = max(16, (int) round($origW * $scale));
        $workH = max(16, (int) round($origH * $scale));

        $workImg = imagecreatetruecolor($workW, $workH);
        imagealphablending($workImg, false);
        imagesavealpha($workImg, true);
        imagecopyresampled($workImg, $srcImg, 0, 0, 0, 0, $workW, $workH, $origW, $origH);

        $totalPx = $workW * $workH;
        $rArr = array_fill(0, $totalPx, 0);
        $gArr = array_fill(0, $totalPx, 0);
        $bArr = array_fill(0, $totalPx, 0);

        for ($y = 0; $y < $workH; $y++) {
            $rowOffset = $y * $workW;
            for ($x = 0; $x < $workW; $x++) {
                $rgb = imagecolorat($workImg, $x, $y);
                $idx = $rowOffset + $x;
                $rArr[$idx] = ($rgb >> 16) & 0xFF;
                $gArr[$idx] = ($rgb >> 8) & 0xFF;
                $bArr[$idx] = $rgb & 0xFF;
            }
        }
        imagedestroy($workImg);

        // Sample border clusters along all 4 edges + upper wall band
        $clusters = [];
        $stepX = max(1, (int) floor($workW / 12));
        $stepY = max(1, (int) floor($workH / 12));

        for ($x = 0; $x < $workW; $x += $stepX) {
            $iTop = $x;
            $iBot = ($workH - 1) * $workW + $x;
            $clusters[] = [$rArr[$iTop], $gArr[$iTop], $bArr[$iTop]];
            $clusters[] = [$rArr[$iBot], $gArr[$iBot], $bArr[$iBot]];
        }
        for ($y = 0; $y < $workH; $y += $stepY) {
            $iLeft = $y * $workW;
            $iRight = $y * $workW + ($workW - 1);
            $clusters[] = [$rArr[$iLeft], $gArr[$iLeft], $bArr[$iLeft]];
            $clusters[] = [$rArr[$iRight], $gArr[$iRight], $bArr[$iRight]];
        }

        // Deduplicate similar clusters
        $uniqueClusters = [];
        foreach ($clusters as $c) {
            $merged = false;
            foreach ($uniqueClusters as $u) {
                $dSq = ($c[0] - $u[0]) ** 2 + ($c[1] - $u[1]) ** 2 + ($c[2] - $u[2]) ** 2;
                if ($dSq < 196) {
                    $merged = true;
                    break;
                }
            }
            if (!$merged) {
                $uniqueClusters[] = $c;
            }
        }

        // Compute minimum color distance to border clusters for each work pixel
        $distArr = array_fill(0, $totalPx, 255.0);
        for ($i = 0; $i < $totalPx; $i++) {
            $r = $rArr[$i];
            $g = $gArr[$i];
            $b = $bArr[$i];
            $minDSq = 999999.0;
            foreach ($uniqueClusters as $c) {
                $dSq = ($r - $c[0]) ** 2 + ($g - $c[1]) ** 2 + ($b - $c[2]) ** 2;
                if ($dSq < $minDSq) {
                    $minDSq = $dSq;
                }
            }
            $distArr[$i] = sqrt($minDSq);
        }

        // Border-connected BFS flood fill
        $isBg = array_fill(0, $totalPx, false);
        $queue = [];
        $qHead = 0;

        for ($x = 0; $x < $workW; $x++) {
            $topIdx = $x;
            $botIdx = ($workH - 1) * $workW + $x;
            if ($distArr[$topIdx] <= 55.0) {
                $isBg[$topIdx] = true;
                $queue[] = $topIdx;
            }
            if ($distArr[$botIdx] <= 46.0) {
                $isBg[$botIdx] = true;
                $queue[] = $botIdx;
            }
        }
        for ($y = 1; $y < $workH - 1; $y++) {
            $lIdx = $y * $workW;
            $rIdx = $y * $workW + ($workW - 1);
            if ($distArr[$lIdx] <= 52.0) {
                $isBg[$lIdx] = true;
                $queue[] = $lIdx;
            }
            if ($distArr[$rIdx] <= 52.0) {
                $isBg[$rIdx] = true;
                $queue[] = $rIdx;
            }
        }

        while ($qHead < count($queue)) {
            $curr = $queue[$qHead++];
            $cy = intdiv($curr, $workW);
            $cx = $curr - ($cy * $workW);
            $cr = $rArr[$curr];
            $cg = $gArr[$curr];
            $cb = $bArr[$curr];

            $tol = ($cy < $workH * 0.62) ? 46.0 : 38.0;

            $neighbors = [];
            if ($cx > 0) $neighbors[] = $curr - 1;
            if ($cx < $workW - 1) $neighbors[] = $curr + 1;
            if ($cy > 0) $neighbors[] = $curr - $workW;
            if ($cy < $workH - 1) $neighbors[] = $curr + $workW;

            foreach ($neighbors as $nb) {
                if ($isBg[$nb]) continue;
                $stepDiff = sqrt(($cr - $rArr[$nb]) ** 2 + ($cg - $gArr[$nb]) ** 2 + ($cb - $bArr[$nb]) ** 2);
                if ($stepDiff <= 22.0 && $distArr[$nb] <= $tol) {
                    $isBg[$nb] = true;
                    $queue[] = $nb;
                }
            }
        }

        // Build full-resolution transparent PNG & white-background PNG
        $transImg = imagecreatetruecolor($origW, $origH);
        imagealphablending($transImg, false);
        imagesavealpha($transImg, true);
        $fullyTransparent = imagecolorallocatealpha($transImg, 0, 0, 0, 127);
        imagefill($transImg, 0, 0, $fullyTransparent);

        $whiteImg = imagecreatetruecolor($origW, $origH);
        $whiteColor = imagecolorallocate($whiteImg, 255, 255, 255);
        imagefill($whiteImg, 0, 0, $whiteColor);

        for ($y = 0; $y < $origH; $y++) {
            $wy = min($workH - 1, (int) floor($y * $workH / $origH));
            $wRow = $wy * $workW;
            for ($x = 0; $x < $origW; $x++) {
                $wx = min($workW - 1, (int) floor($x * $workW / $origW));
                $wIdx = $wRow + $wx;

                if ($isBg[$wIdx]) {
                    continue;
                }

                // Soft feathering if adjacent work pixel is background
                $bgCount = 0;
                if ($wx > 0 && $isBg[$wIdx - 1]) $bgCount++;
                if ($wx < $workW - 1 && $isBg[$wIdx + 1]) $bgCount++;
                if ($wy > 0 && $isBg[$wIdx - $workW]) $bgCount++;
                if ($wy < $workH - 1 && $isBg[$wIdx + $workW]) $bgCount++;

                $rgb = imagecolorat($srcImg, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                $gdAlpha = $bgCount >= 2 ? 45 : ($bgCount === 1 ? 20 : 0);
                $colTrans = imagecolorallocatealpha($transImg, $r, $g, $b, $gdAlpha);
                imagesetpixel($transImg, $x, $y, $colTrans);

                if ($gdAlpha === 0) {
                    $colWhite = imagecolorallocate($whiteImg, $r, $g, $b);
                } else {
                    $op = (127 - $gdAlpha) / 127.0;
                    $wr = (int) round($r * $op + 255 * (1.0 - $op));
                    $wg = (int) round($g * $op + 255 * (1.0 - $op));
                    $wb = (int) round($b * $op + 255 * (1.0 - $op));
                    $colWhite = imagecolorallocate($whiteImg, $wr, $wg, $wb);
                }
                imagesetpixel($whiteImg, $x, $y, $colWhite);
            }
        }

        imagepng($transImg, $transparentAbsPath, 6);
        imagepng($whiteImg, $whiteBgAbsPath, 6);

        imagedestroy($srcImg);
        imagedestroy($transImg);
        imagedestroy($whiteImg);

        return [
            'ok' => true,
            'width' => $origW,
            'height' => $origH,
            'engine' => 'php-gd',
        ];
    }

    /**
     * Delete stored files for a job while preserving its database history record.
     */
    public function cleanupJobFiles(BgRemovalJob $job): void
    {
        $disk = Storage::disk('local');
        $dir = 'bg-remover/jobs/' . $job->business_id . '/' . $job->uuid;

        foreach ([$job->original_path, $job->transparent_png_path, $job->white_bg_path] as $path) {
            if ($path && $disk->exists($path)) {
                $disk->delete($path);
            }
        }

        if ($disk->exists($dir)) {
            $disk->deleteDirectory($dir);
        }
    }
}
