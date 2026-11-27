<?php

use Illuminate\Support\Facades\Auth;

if (!function_exists('business_setting')) {
    /**
     * Get business setting value.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function business_setting($key, $default = null)
    {
        $user = Auth::user();
        if (!$user || !$user->business_id) {
            return $default;
        }

        $business = $user->business;
        if (!$business) {
            return $default;
        }

        // Check if settings relationship exists and is loaded
        $settings = $business->settings;

        if (!$settings) {
            return $default;
        }

        return $settings->{$key} ?? $default;
    }
}

if (!function_exists('format_quantity')) {
    /** Display stock quantities without dropping fractional measurements. */
    function format_quantity($quantity): string
    {
        return rtrim(rtrim(number_format((float) $quantity, 3, '.', ','), '0'), '.');
    }
}
