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

    public function pricing()
    {
        $plans = $this->planService->getActivePlans();
        return view('pricing', compact('plans'));
    }

    public function about()
    {
        return view('about');
    }

    public function features()
    {
        return view('features');
    }
}
