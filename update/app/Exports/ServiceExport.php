<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class ServiceExport implements FromView, ShouldAutoSize, WithTitle
{
    protected $records;
    protected $summary;
    protected $serviceBreakdown;
    protected $filters;

    public function __construct($records, $summary, $serviceBreakdown, $filters)
    {
        $this->records = $records;
        $this->summary = $summary;
        $this->serviceBreakdown = $serviceBreakdown;
        $this->filters = $filters;
    }

    public function view(): View
    {
        return view('tenant.reports.exports.services_excel', [
            'records' => $this->records,
            'summary' => $this->summary,
            'serviceBreakdown' => $this->serviceBreakdown,
            'filters' => $this->filters
        ]);
    }

    public function title(): string
    {
        return 'Service Performance Report';
    }
}
