<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Customer;
use App\Services\StockFlowKP\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class SaleController extends Controller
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

        if ($request->has('payment_status')) {
            if ($request->payment_status == 'loan') {
                $query->whereIn('payment_status', ['due', 'partial']);
            } else {
                $query->where('payment_status', $request->payment_status);
            }
        }

        if ($request->has('has_tax')) {
            if ($request->has_tax == 'yes') {
                $query->where('tax', '>', 0);
            } elseif ($request->has_tax == 'no') {
                $query->where(function ($q) {
                    $q->whereNull('tax')->orWhere('tax', 0);
                });
            }
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        } elseif ($user->branch_id && !$user->isBusinessOwner()) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('date_range')) {
            switch ($request->date_range) {
                case 'today':
                    $query->whereDate('sale_date', now());
                    break;
                case 'yesterday':
                    $query->whereDate('sale_date', now()->subDay());
                    break;
                case 'this_week':
                    $query->whereBetween('sale_date', [now()->startOfWeek(), now()->endOfWeek()]);
                    break;
                case 'last_7_days':
                    $query->whereBetween('sale_date', [now()->subDays(6)->startOfDay(), now()->endOfDay()]);
                    break;
                case 'this_month':
                    $query->whereMonth('sale_date', now()->month)->whereYear('sale_date', now()->year);
                    break;
                case 'last_month':
                    $query->whereMonth('sale_date', now()->subMonth()->month)->whereYear('sale_date', now()->subMonth()->year);
                    break;
                case 'last_30_days':
                    $query->whereBetween('sale_date', [now()->subDays(29)->startOfDay(), now()->endOfDay()]);
                    break;
                case 'this_year':
                    $query->whereYear('sale_date', now()->year);
                    break;
                case 'custom':
                    if ($request->filled('start_date') && $request->filled('end_date')) {
                        $query->whereBetween('sale_date', [$request->start_date, $request->end_date]);
                    }
                    break;
            }
        }

        $totalSalesAmount = (clone $query)->sum('total');
        $netSalesAmount = (clone $query)->sum(DB::raw('total - COALESCE(tax, 0)'));

        $totalQuantitySold = \App\Models\SaleItem::whereIn('sale_id', (clone $query)->select('id'))->sum('quantity');

        $sales = $query->latest()->paginate(15);
        $branches = $business->branches()->where('status', 'active')->get();

        return view('tenant.sales.index', compact('sales', 'totalSalesAmount', 'netSalesAmount', 'totalQuantitySold', 'branches'));
    }

    public function create(Request $request)
    {
        $business = Auth::user()->business;
        $branchId = $request->get('branch_id');

        $branches = $business->branches()->where('status', 'active')->get();

        if (!$branchId && $branches->count() > 1) {
            return view('tenant.inventory.select_branch', [
                'branches' => $branches,
                'target_route' => 'tenant.sales.create',
                'title' => 'Select Branch for Sale',
                'subtitle' => 'Please select a branch from which inventory will be sold.',
                'button_label' => 'Select Branch'
            ]);
        }

        if (!$branchId && $branches->count() === 1) {
            $branchId = $branches->first()->id;
        }

        if (!$branchId) {
            return redirect()
                ->route('tenant.sales.index')
                ->with('error', 'No active branches found.');
        }

        if (!$branches->contains('id', (int) $branchId)) {
            abort(403, 'Invalid branch selected.');
        }

        $suppliers = \App\Models\Supplier::where('business_id', $business->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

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

        return view('tenant.sales.create', compact(
            'customers',
            'products',
            'suppliers',
            'categories',
            'branchId'
        ));
    }

    public function store(Request $request)
    {
        $business = Auth::user()->business;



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
                ->route('tenant.sales.show', $sale->id)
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
        $business = Auth::user()->business;



        $sale->load([
            'customer',
            'branch',
            'items.product',
            'creator',
            'payments.receiver',
        ]);

        return view('tenant.sales.show', compact('sale'));
    }

    public function createPayment(Sale $sale)
    {
        $business = Auth::user()->business;


        return view('tenant.sales.payments.create', compact('sale'));
    }

    public function addPayment(Request $request, Sale $sale)
    {
        $business = Auth::user()->business;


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
                ->route('tenant.sales.show', $sale->id)
                ->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    public function print(Sale $sale)
    {
        $business = Auth::user()->business;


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
        $business = Auth::user()->business;

        try {
            $this->saleService->delete($sale);

            return redirect()
                ->route('tenant.sales.index')
                ->with('success', 'Sale deleted successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Error deleting sale: ' . $e->getMessage());
        }
    }
}
