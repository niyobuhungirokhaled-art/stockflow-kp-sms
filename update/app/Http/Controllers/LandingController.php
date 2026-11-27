<?php

namespace App\Http\Controllers;

use App\Services\StockFlowKP\PlanService;
use Illuminate\Http\Request;

class LandingController extends Controller
{

    public function __construct(
        protected PlanService $planService
    ) {}


    public function index()
    {
        $plans = $this->planService->getActivePlans();
        $user_count = \App\Models\User::count();
        $business_count = \App\Models\Business::count();
        return view('welcome', compact('plans', 'user_count', 'business_count'));
    }
}
