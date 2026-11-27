<?php

namespace App\Http\Requests\Tenant;

use App\Models\FoodOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateFoodOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_type'               => ['required', 'string', Rule::in([FoodOrder::TYPE_ROOM_SERVICE, FoodOrder::TYPE_RESTAURANT, FoodOrder::TYPE_TAKEAWAY])],
            'room_service_request_id'  => ['nullable', 'integer', 'exists:service_requests,id'],
            'checkin_id'               => ['nullable', 'integer', 'exists:check_ins,id'],
            'reservation_id'           => ['nullable', 'integer', 'exists:reservationshotel,id'],
            'room_id'                  => ['nullable', 'integer', 'exists:rooms,id'],
            'guest_id'                 => ['nullable', 'integer', 'exists:guests,id'],
            'charged_to_room'          => ['nullable', 'boolean'],
            'service_charge'           => ['nullable', 'numeric', 'min:0'],
            'discount_amount'          => ['nullable', 'numeric', 'min:0'],
            'guest_notes'              => ['nullable', 'string', 'max:1000'],
            'kitchen_notes'            => ['nullable', 'string', 'max:1000'],
            'items'                    => ['required', 'array', 'min:1'],
            'items.*.product_id'       => ['required', 'integer', 'exists:products,id'],
            'items.*.product_recipe_id'=> ['nullable', 'integer', 'exists:product_recipes,id'],
            'items.*.quantity'         => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price'       => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_amount'  => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_amount'       => ['nullable', 'numeric', 'min:0'],
            'items.*.notes'            => ['nullable', 'string', 'max:500'],
        ];
    }
}
