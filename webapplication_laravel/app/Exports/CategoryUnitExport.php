<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class CategoryUnitExport implements WithMultipleSheets
{
    protected $categories;
    protected $units;

    public function __construct($categories, $units)
    {
        $this->categories = $categories;
        $this->units = $units;
    }

    public function sheets(): array
    {
        return [
            new CategorySheet($this->categories),
            new UnitSheet($this->units),
        ];
    }
}

class CategorySheet implements \Maatwebsite\Excel\Concerns\FromView, \Maatwebsite\Excel\Concerns\ShouldAutoSize, \Maatwebsite\Excel\Concerns\WithTitle
{
    protected $categories;

    public function __construct($categories)
    {
        $this->categories = $categories;
    }

    public function view(): \Illuminate\Contracts\View\View
    {
        return view('tenant.categories_units.exports.categories_excel', [
            'categories' => $this->categories
        ]);
    }

    public function title(): string
    {
        return 'Product Categories';
    }
}

class UnitSheet implements \Maatwebsite\Excel\Concerns\FromView, \Maatwebsite\Excel\Concerns\ShouldAutoSize, \Maatwebsite\Excel\Concerns\WithTitle
{
    protected $units;

    public function __construct($units)
    {
        $this->units = $units;
    }

    public function view(): \Illuminate\Contracts\View\View
    {
        return view('tenant.categories_units.exports.units_excel', [
            'units' => $this->units
        ]);
    }

    public function title(): string
    {
        return 'Measurement Units';
    }
}
