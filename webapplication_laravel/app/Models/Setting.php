<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'currency',
        'timezone',
        'low_stock_notification',
        'allow_negative_stock',
        'receipt_footer',
        'lipa_namba',
        'lipa_name',
        'lipa_operator',
        'bank_account_number',
        'bank_name',
        'bank_account_name',
        'payment_instructions',
        'hk_start_time',
        'hk_end_time',
        'hk_default_duration',
        'hk_auto_daily_task',
        'hk_auto_dirty_checkout',
        'hk_stayover_enabled',
        'hk_stayover_start_time',
        'hk_stayover_end_time',
        'hk_checkout_cleaning_duration',
        'hk_inspection_required',
        'hotel_minibar_enabled',
        'minibar_auto_charge_consumption',
        'minibar_allow_food',
        'minibar_allow_beverage',
        'minibar_allow_other',
        'minibar_use_pos_price',
        'minibar_allow_price_override',
        'minibar_require_staff_confirmation',
        'minibar_default_restock_method',
        'hotel_laundry_enabled',
        'hotel_charge_to_room_enabled',
        'hotel_external_outlets_enabled',
        'hotel_room_service_enabled',
        'ctr_require_active_checkin',
        'ctr_require_open_folio',
        'ctr_auto_post_folio',
        'ctr_allow_direct_payment',
        'ctr_require_confirmation',
        'profit_share_enabled',
        'profit_share_percentage',
    ];

    protected $casts = [
        'low_stock_notification' => 'boolean',
        'allow_negative_stock' => 'boolean',
        'profit_share_enabled' => 'boolean',
        'profit_share_percentage' => 'decimal:2',
        'hk_auto_daily_task' => 'boolean',
        'hk_auto_dirty_checkout' => 'boolean',
        'hk_stayover_enabled' => 'boolean',
        'hk_inspection_required' => 'boolean',
        'hotel_minibar_enabled' => 'boolean',
        'hotel_laundry_enabled' => 'boolean',
        'hotel_charge_to_room_enabled' => 'boolean',
        'hotel_external_outlets_enabled' => 'boolean',
        'hotel_room_service_enabled' => 'boolean',
        'ctr_require_active_checkin' => 'boolean',
        'ctr_require_open_folio' => 'boolean',
        'ctr_auto_post_folio' => 'boolean',
        'ctr_allow_direct_payment' => 'boolean',
        'ctr_require_confirmation' => 'boolean',
        'minibar_auto_charge_consumption' => 'boolean',
        'minibar_allow_food' => 'boolean',
        'minibar_allow_beverage' => 'boolean',
        'minibar_allow_other' => 'boolean',
        'minibar_use_pos_price' => 'boolean',
        'minibar_allow_price_override' => 'boolean',
        'minibar_require_staff_confirmation' => 'boolean',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
