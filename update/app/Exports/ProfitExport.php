<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class ProfitExport implements FromView, ShouldAutoSize, WithTitle
{
    protected $profitData;
    protected $filters;

    public function __construct($profitData, $filters)
    {
        $this->profitData = $profitData;
        $this->filters = $filters;
    }

    public function view(): View
    {
        return view('tenant.reports.exports.profit_excel', [
            'profitData' => $this->profitData,
            'filters' => $this->filters
        ]);
    }

    public function title(): string
    {
        return 'Profit and Loss Report';
    }
}
