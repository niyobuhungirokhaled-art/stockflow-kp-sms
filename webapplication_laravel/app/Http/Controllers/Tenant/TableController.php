<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Table;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\TablesImport;

class TableController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $business = auth()->user()->business;
        
        // Ensure user is associated with a branch or we get the first active branch for testing
        // Ideally, tenant dashboard shows data for the selected/current branch
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;
        
        $tables = Table::with(['reservations' => function($q) {
                $q->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                  ->whereDate('reserved_from', '>=', today())
                  ->with('customer')
                  ->orderBy('reserved_from', 'asc');
            }, 'orders' => function($q) {
                $q->where('status', 'pending')->with('items.product');
            }])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->get();

        $now = now();
        $gracePeriodMinutes = 30; // 30 minutes grace period
        
        foreach ($tables as $table) {
            $table->current_status = 'available'; // Default
            $table->current_guests = 0;
            $table->upcoming_guests = 0;
            $table->pending_orders_count = $table->orders->count();
            $table->pending_orders_total = $table->orders->sum('total_amount');
            
            // If table has a hardcoded out-of-order status, keep it (optional)
            if ($table->status == 'out_of_order') {
                $table->current_status = 'out_of_order';
            } else {
                // Check if there are active reservations happening RIGHT NOW
                $activeNow = $table->reservations->filter(function ($res) use ($now) {
                    return $res->reserved_from <= $now && $res->reserved_until >= $now && in_array($res->status, ['pending', 'confirmed', 'checked_in']);
                });

                if ($activeNow->count() > 0) {
                    $hasCheckedIn = $activeNow->contains('status', 'checked_in');
                    $table->current_status = $hasCheckedIn ? 'occupied' : 'reserved';
                    $table->current_guests = $activeNow->sum('guests_count');
                } else {
                    // Check if there are upcoming reservations later today
                    $upcoming = $table->reservations->filter(function ($res) use ($now) {
                        return $res->reserved_from > $now && in_array($res->status, ['pending', 'confirmed']);
                    });

                    if ($upcoming->count() > 0) {
                        $table->current_status = 'upcoming';
                        $table->upcoming_guests = $upcoming->first()->guests_count; // Just show the next upcoming pax
                    }
                }
            }

            // Decorate reservations with overdue flag
            $table->reservations->each(function($res) use ($now, $gracePeriodMinutes) {
                $isPastGracePeriod = $now->greaterThan(\Carbon\Carbon::parse($res->reserved_from)->addMinutes($gracePeriodMinutes));
                $isExpired = $now->greaterThan(\Carbon\Carbon::parse($res->reserved_until));

                $res->is_overdue = in_array($res->status, ['pending', 'confirmed']) && ($isPastGracePeriod || $isExpired);
            });
        }

        return view('tenant.tables.index', compact('tables'));
    }

    /**
     * Store a newly created table.
     */
    public function store(Request $request)
    {
        $request->validate([
            'table_number' => 'required|string|max:255',
            'capacity' => 'required|integer|min:1',
            'shape' => 'required|in:round,square,rectangle',
        ]);

        $business = auth()->user()->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        // Check for uniqueness of table_number within this branch
        $exists = Table::where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('table_number', $request->table_number)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'Table number already exists in this branch.');
        }

        Table::create([
            'business_id' => $business->id,
            'branch_id' => $branchId,
            'table_number' => $request->table_number,
            'capacity' => $request->capacity,
            'shape' => $request->shape,
            'status' => 'available',
            'area' => 'Chini',
            'x_position' => 20, // Default slightly offset from top-left
            'y_position' => 20,
            'qr_code_token' => Str::uuid()->toString(),
        ]);

        return redirect()->route('tenant.tables.index')->with('success', 'Table added successfully!');
    }

    /**
     * Update the layout (X, Y positions) of multiple tables via AJAX.
     */
    public function updateLayout(Request $request)
    {
        $positions = $request->input('positions', []);
        $business = auth()->user()->business;
        
        $updatedCount = 0;
        foreach ($positions as $pos) {
            if (isset($pos['id'], $pos['x_position'], $pos['y_position'])) {
                Table::where('id', $pos['id'])
                    ->where('business_id', $business->id) // Security check
                    ->update([
                        'x_position' => (float) $pos['x_position'],
                        'y_position' => (float) $pos['y_position'],
                    ]);
                $updatedCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Layout saved. $updatedCount tables updated."
        ]);
    }

    /**
     * Generate or regenerate a QR code token for a specific table.
     */
    public function generateQr(Table $table)
    {
        // Security check
        if ($table->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        // Always generate a fresh one or just generate if null
        // Let's generate a fresh one
        $table->update([
            'qr_code_token' => Str::uuid()->toString()
        ]);

        return redirect()->back()->with('success', 'QR Code generated successfully for ' . $table->table_number);
    }

    /**
     * Update the specified table.
     */
    public function update(Request $request, Table $table)
    {
        if ($table->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        $request->validate([
            'table_number' => 'required|string|max:255',
            'capacity' => 'required|integer|min:1',
            'shape' => 'required|in:round,square,rectangle',
        ]);

        // Check uniqueness excluding current table
        $exists = Table::where('business_id', $table->business_id)
            ->where('branch_id', $table->branch_id)
            ->where('table_number', $request->table_number)
            ->where('id', '!=', $table->id)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'Table number already exists in this branch.');
        }

        $table->update([
            'table_number' => $request->table_number,
            'capacity' => $request->capacity,
            'shape' => $request->shape,
        ]);

        return redirect()->back()->with('success', 'Table updated successfully!');
    }

    /**
     * Remove the specified table.
     */
    public function destroy(Table $table)
    {
        if ($table->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        $table->delete();

        return redirect()->back()->with('success', 'Table deleted successfully!');
    }

    /**
     * Bulk remove tables.
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'table_ids' => 'required|array',
            'table_ids.*' => 'integer|exists:tables,id'
        ]);

        $businessId = auth()->user()->business->id;

        // Security check: Only delete tables belonging to this business
        Table::whereIn('id', $request->table_ids)
             ->where('business_id', $businessId)
             ->delete();

        return redirect()->back()->with('success', count($request->table_ids) . ' tables deleted successfully!');
    }

    /**
     * Import tables from Excel/CSV.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,csv,xls|max:2048'
        ]);

        $business = auth()->user()->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        try {
            Excel::import(new TablesImport($business->id, $branchId), $request->file('file'));
            return redirect()->back()->with('success', 'Tables imported successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error importing file. Please ensure it has table_number, capacity, and shape columns. Details: ' . $e->getMessage());
        }
    }

    /**
     * Download the Excel template with 40 sample tables.
     */
    public function downloadTemplate()
    {
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=tables_template.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['table_number', 'capacity', 'shape'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            $shapes = ['round', 'square', 'rectangle'];
            
            for ($i = 1; $i <= 40; $i++) {
                $shape = $shapes[array_rand($shapes)];
                $capacity = ($shape == 'round') ? 4 : (($shape == 'square') ? 4 : 6);
                
                fputcsv($file, [
                    'T-' . str_pad($i, 2, '0', STR_PAD_LEFT),
                    $capacity,
                    $shape
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
