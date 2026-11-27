<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchToolResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'branch_id' => $this->branch_id,
            'name' => $this->name,
            'code' => $this->code,
            'type' => $this->type,
            'unit' => $this->unit,
            'cost_price' => $this->cost_price,
            'stock_quantity' => $this->stock_quantity,
            'condition' => $this->condition,
            'created_at' => $this->created_at ? $this->created_at->toIso8601String() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->toIso8601String() : null,
            'branch' => $this->whenLoaded('branch'),
            'active_service_request' => $this->active_service_request,
            'service_requests' => $this->relationLoaded('serviceRequests') 
                ? $this->serviceRequests->map(function($req) {
                    return [
                        'id' => $req->id,
                        'service_number' => $req->service_number,
                        'status' => $req->status,
                        'created_at' => $req->pivot->created_at ? $req->pivot->created_at->toIso8601String() : null,
                        'quantity_used' => $req->pivot->quantity_used,
                        'customer_name' => $req->customer ? $req->customer->name : 'Walk-in',
                    ];
                })
                : [],
            'stock_movements' => $this->relationLoaded('stockMovements')
                ? $this->stockMovements->map(function($mov) {
                    return [
                        'id' => $mov->id,
                        'type' => $mov->type,
                        'source' => $mov->source,
                        'quantity' => $mov->quantity,
                        'before_quantity' => $mov->before_quantity,
                        'after_quantity' => $mov->after_quantity,
                        'note' => $mov->note,
                        'created_by_name' => $mov->creator ? $mov->creator->name : null,
                        'created_at' => $mov->created_at ? $mov->created_at->toIso8601String() : null,
                    ];
                })
                : [],
        ];
    }
}
