<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class InventoryExport implements FromView, ShouldAutoSize, WithTitle
{
    protected $products;
    protected $summary;
    protected $filters;

    public function __construct($products, $summary, $filters)
    {
        $this->products = $products;
        $this->summary = $summary;
        $this->filters = $filters;
    }

    public function view(): View
    {
        return view('tenant.reports.exports.inventory_excel', [
            'products' => $this->products,
            'summary' => $this->summary,
            'filters' => $this->filters
        ]);
    }

    public function title(): string
    {
        return 'Inventory Stock Report';
    }
}
