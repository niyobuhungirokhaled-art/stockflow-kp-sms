<?php

namespace App\Events;

use App\Models\FoodOrder;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FoodOrderPreparationStarted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public FoodOrder $order)
    {
    }
}
