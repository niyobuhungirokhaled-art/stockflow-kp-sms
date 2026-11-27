<?php

namespace App\Services\Tenant\Sales;

use App\Models\InvoiceSetting;
use App\Models\Sale;

class InvoiceTheme
{
    public function forSale(Sale $sale, ?InvoiceSetting $settings = null): array
    {
        // IDs keep the design stable when a shop or branch is renamed.
        $businessKey = (string) ($sale->business_id ?? $sale->business?->id ?? $sale->business?->name ?? 'business');
        $branchKey = (string) ($sale->branch_id ?? $sale->branch?->id ?? $sale->branch?->name ?? 'main');
        $seed = (int) sprintf('%u', crc32($businessKey . ':' . $branchKey));
        $branchColor = $this->color($sale->branch?->layout_settings['invoice_color'] ?? null);
        $businessColor = $this->color($settings?->invoice_color);

        if ($branchColor) {
            $primary = $branchColor;
        } elseif (!$sale->branch && $businessColor) {
            $primary = $businessColor;
        } else {
            // Adjacent branch IDs get well-separated hues, with the business color as a seed.
            $businessSeed = (int) sprintf('%u', crc32($businessKey . ':' . ($businessColor ?? 'auto')));
            $branchOffset = is_numeric($branchKey) ? (int) $branchKey : (int) sprintf('%u', crc32($branchKey));
            $hue = fmod($businessSeed % 360 + $branchOffset * 137.508, 360);
            $primary = $this->hueColor($hue);
        }

        // Keep white text readable, even when a saved custom color is very pale.
        while ($this->luminance($primary) > 0.183) {
            $primary = $this->mix($primary, '#000000', 0.12);
        }

        return [
            'primary' => $primary,
            'dark' => $this->mix($primary, '#000000', 0.25),
            'soft' => $this->mix($primary, '#ffffff', 0.95),
            'tint' => $this->mix($primary, '#ffffff', 0.90),
            'border' => $this->mix($primary, '#ffffff', 0.80),
            'layout' => ['ribbon', 'classic', 'outline'][$seed % 3],
        ];
    }

    private function color(?string $color): ?string
    {
        return $color && preg_match('/^#[0-9a-f]{6}$/i', $color) ? strtolower($color) : null;
    }

    private function mix(string $from, string $to, float $weight): string
    {
        $rgb = [];
        foreach ([1, 3, 5] as $offset) {
            $rgb[] = (int) round(hexdec(substr($from, $offset, 2)) * (1 - $weight) + hexdec(substr($to, $offset, 2)) * $weight);
        }

        return sprintf('#%02x%02x%02x', ...$rgb);
    }

    private function hueColor(float $hue): string
    {
        $chroma = 0.52;
        $x = $chroma * (1 - abs(fmod($hue / 60, 2) - 1));
        $rgb = match ((int) floor($hue / 60)) {
            0 => [$chroma, $x, 0],
            1 => [$x, $chroma, 0],
            2 => [0, $chroma, $x],
            3 => [0, $x, $chroma],
            4 => [$x, 0, $chroma],
            default => [$chroma, 0, $x],
        };

        return sprintf('#%02x%02x%02x', ...array_map(fn ($channel) => (int) round(($channel + 0.10) * 255), $rgb));
    }

    private function luminance(string $color): float
    {
        $channels = [];
        foreach ([1, 3, 5] as $offset) {
            $value = hexdec(substr($color, $offset, 2)) / 255;
            $channels[] = $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }

        return $channels[0] * 0.2126 + $channels[1] * 0.7152 + $channels[2] * 0.0722;
    }
}
