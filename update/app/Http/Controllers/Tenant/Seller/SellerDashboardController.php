<?php

namespace App\Http\Controllers\Tenant\Seller;

use App\Http\Controllers\Controller;
use App\Services\Tenant\Seller\SellerDashboardService;
use Illuminate\Http\Request;

class SellerDashboardController extends Controller
{
    protected $sellerDashboardService;

    public function __construct(SellerDashboardService $sellerDashboardService)
    {
        $this->sellerDashboardService = $sellerDashboardService;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        $sellerStats = $this->sellerDashboardService->getStats(
            $user->id,
            $business->id,
            $user->branch_id
        );

        $recentTransactions = $this->sellerDashboardService->getRecentTransactions(
            $user->id,
            $business->id
        );

        return view('seller.dashboard', compact('sellerStats', 'recentTransactions'));
    }
}
