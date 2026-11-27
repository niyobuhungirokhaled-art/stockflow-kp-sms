<?php

namespace App\Http\Controllers\Tenant\Seller;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Customer;
use App\Models\Branch;
use App\Services\StockFlowKP\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class SellerSaleController extends Controller
{
    public function __construct(
        protected SaleService $saleService
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $business = $user->business;

        $query = Sale::with(['customer', 'branch', 'creator'])
            ->where('business_id', $business->id);

        if ($user->isSeller()) {
            $query->where('created_by', $user->id);
        }

        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'loan') {
                $query->whereIn('payment_status', ['due', 'partial']);
            } else {
                $query->where('payment_status', $request->payment_status);
            }
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('has_tax')) {
            $request->has_tax === 'yes' ? $query->where('tax', '>', 0) : $query->where('tax', 0);
        }

        $statsQuery = clone $query;

        $totalSalesAmount = $statsQuery->sum('total');
        $totalTaxAmount   = $statsQuery->sum('tax');
        $netSalesAmount   = $totalSalesAmount - $totalTaxAmount;

        $totalQuantitySold = $statsQuery->withSum('items', 'quantity')
            ->get()
            ->sum('items_sum_quantity');

        $branches = $business->branches;
        $sales = $query->latest()->paginate(15);

        return view('seller.sales.index', compact(
            'sales',
            'branches',
            'totalSalesAmount',
            'netSalesAmount',
            'totalQuantitySold'
        ));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $business = $user->business;
        $branchId = $user->branch_id;

        if (!$branchId) {
            $branches = $business->branches()->where('status', 'active')->get();
            if ($branches->count() === 1) {
                $branchId = $branches->first()->id;
            } else {
                return view('tenant.inventory.select_branch', [
                    'branches' => $branches,
                    'target_route' => 'seller.sales.create',
                    'title' => 'Select Branch for Sale',
                    'subtitle' => 'Please select a branch from which inventory will be sold.',
                    'button_label' => 'Select Branch'
                ]);
            }
        }

        $customers = Customer::where('business_id', $business->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $products = Product::where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->with(['stocks' => function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            }])
            ->get();

        $categories = \App\Models\Category::where('business_id', $business->id)
            ->whereHas('products', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->where('status', 'active');
            })->get();

        return view('seller.sales.create', compact(
            'customers',
            'products',
            'categories',
            'branchId'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $business = $user->business;

        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'sale_no' => ['nullable', 'string', 'max:255'],
            'sale_date' => ['required', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'sale_status' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.price' => ['required', 'numeric', 'gte:0'],
        ]);

        try {
            $sale = $this->saleService->create($validated);

            return redirect()
                ->route('seller.sales.show', $sale->id)
                ->with('success', 'Sale created successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function show(Sale $sale)
    {
        $user = Auth::user();
        abort_if($sale->business_id !== $user->business_id, 403);
        if ($user->isSeller()) {
            abort_if($sale->created_by !== $user->id, 403);
        }

        $sale->load([
            'customer',
            'branch',
            'items.product',
            'creator',
            'payments.receiver',
        ]);

        return view('seller.sales.show', compact('sale'));
    }

    public function createPayment(Sale $sale)
    {
        $user = Auth::user();
        abort_if($sale->business_id !== $user->business_id, 403);
        if ($user->isSeller()) {
            abort_if($sale->created_by !== $user->id, 403);
        }
        abort_if($sale->due_amount <= 0, 403);

        return view('seller.sales.payments.create', compact('sale'));
    }

    public function addPayment(Request $request, Sale $sale)
    {
        abort_if($sale->business_id !== auth()->user()->business_id, 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'string', 'max:50'],
            'paid_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);

        try {
            $this->saleService->recordPayment($sale, $validated);

            return redirect()
                ->back()
                ->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    public function print(Sale $sale)
    {
        $business = auth()->user()->business;
        abort_if($sale->business_id !== $business->id, 403);

        $sale->load(['customer', 'branch', 'items.product', 'creator']);
        $settings = $business->setting;

        $logo = null;
        if ($business->logo && Storage::disk('public')->exists($business->logo)) {
            $logo = base64_encode(Storage::disk('public')->get($business->logo));
            $logo = 'data:image/png;base64,' . $logo;
        }

        $pdf = Pdf::loadView('tenant.sales.invoice', compact('sale', 'settings', 'logo'));

        return $pdf->stream('Invoice-' . $sale->sale_no . '.pdf');
    }

    /**
     * Remove the specified sale from storage.
     */
    public function destroy(Sale $sale)
    {
        $user = Auth::user();
        abort_if($sale->business_id !== $user->business_id, 403);

        if ($user->isSeller()) {
            abort_if($sale->created_by !== $user->id, 403);
        }

        try {
            $this->saleService->delete($sale);

            return redirect()
                ->route('seller.sales.index')
                ->with('success', 'Sale deleted successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Error deleting sale: ' . $e->getMessage());
        }
    }
}
