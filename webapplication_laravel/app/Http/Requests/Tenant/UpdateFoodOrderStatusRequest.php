<?php

namespace App\Http\Requests\Tenant;

use App\Models\FoodOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFoodOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    FoodOrder::STATUS_ACCEPTED,
                    FoodOrder::STATUS_PREPARING,
                    FoodOrder::STATUS_READY,
                    FoodOrder::STATUS_DELIVERING,
                    FoodOrder::STATUS_DELIVERED,
                    'completed',
                    FoodOrder::STATUS_CANCELLED,
                ]),
            ],
            'cancel_reason' => ['nullable', 'required_if:status,cancelled', 'string', 'max:500'],
        ];
    }
}
