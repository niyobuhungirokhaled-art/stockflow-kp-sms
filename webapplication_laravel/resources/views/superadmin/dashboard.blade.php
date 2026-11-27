@extends('layouts.superadmin')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <div class="header-title">
                    <h4 class="card-title">SuperAdmin Dashboard</h4>
                </div>
            </div>
            <div class="card-body">
                @if(isset($expiringBusinesses) && $expiringBusinesses->count() > 0)
                <div class="alert alert-soft-warning border-0 shadow-none mb-4" style="background-color: rgba(255, 193, 7, 0.1);">
                    <h6 class="alert-heading text-warning fw-bold mb-3"><i class="fas fa-bell me-2"></i> Businesses Needing Attention</h6>
                    <div class="row">
                        @foreach($expiringBusinesses as $eb)
                        <div class="col-md-4 mb-2">
                            <div class="d-flex align-items-center bg-white p-2 border rounded shadow-sm">
                                <div class="avatar-40 rounded bg-soft-{{ $eb->activeSubscription->status === 'expired' ? 'danger' : 'warning' }} d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                    <i class="fas {{ $eb->activeSubscription->status === 'expired' ? 'fa-lock' : 'fa-hourglass-half' }}"></i>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <h6 class="mb-0 text-truncate small fw-bold">{{ $eb->name }}</h6>
                                    <div class="small text-muted" style="font-size: 0.7rem;">
                                        {{ ucfirst($eb->activeSubscription->status) }}: {{ $eb->activeSubscription->status === 'trial' ? $eb->activeSubscription->trial_ends_at->format('d M') : 'Expired' }}
                                    </div>
                                </div>
                                <a href="{{ route('superadmin.businesses.subscription.edit', $eb->id) }}" class="btn btn-xs btn-outline-primary ms-2" style="padding: 2px 8px; font-size: 0.65rem;">Manage</a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <p>Welcome to the Super Admin Dashboard. From here you can manage the entire system.</p>

                <div class="row mt-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h6>Total Businesses</h6>
                                <h3>{{ \App\Models\Business::count() }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h6>Total Users</h6>
                                <h3>{{ \App\Models\User::count() }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h6>Active Subscriptions</h6>
                                <h3>{{ \App\Models\Business::where('status', 'active')->count() }}</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-white py-3 border-light">
                                <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-chart-line me-2"></i>System Usage Trends</h5>
                            </div>
                            <div class="card-body">
                                <div id="usageChart" style="min-height: 350px;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-header bg-white py-3 border-light">
                                <h5 class="mb-0 fw-bold text-success"><i class="fas fa-wallet me-2"></i>Revenue Collection</h5>
                            </div>
                            <div class="card-body">
                                <div id="revenueChart" style="min-height: 350px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-white py-3 border-light d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold"><i class="fas fa-history me-2 text-info"></i>Latest Activity Insights</h5>
                                <span class="badge bg-soft-info text-info rounded-pill">Real-time</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="bg-light">
                                            <tr>
                                                <th class="border-0">Metric</th>
                                                <th class="border-0 text-center">Current Total</th>
                                                <th class="border-0 text-center">Increase (6mo)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><i class="fas fa-store me-2 text-primary"></i>Total Businesses</td>
                                                <td class="text-center fw-bold">{{ number_format(\App\Models\Business::count()) }}</td>
                                                <td class="text-center text-success">+{{ number_format(array_sum($usageData['businesses'])) }}</td>
                                            </tr>
                                            <tr>
                                                <td><i class="fas fa-shopping-cart me-2 text-success"></i>System-wide Sales</td>
                                                <td class="text-center fw-bold">{{ number_format(\App\Models\Sale::count()) }}</td>
                                                <td class="text-center text-info">+{{ number_format(array_sum($usageData['sales'])) }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
    (function() {
        let retryCount = 0;

        function initCharts() {
            console.log('StockFlowKP Dashboard: Attempting to init charts...');
            if (typeof ApexCharts === 'undefined') {
                if (retryCount < 20) {
                    retryCount++;
                    setTimeout(initCharts, 300);
                } else {
                    console.error('StockFlowKP Dashboard: ApexCharts load timeout');
                    document.querySelector("#usageChart").innerHTML = '<div class="alert alert-danger m-3">Failed to load chart library. Please check your internet connection.</div>';
                }
                return;
            }

            try {
                const businessesData = @json($usageData['businesses']);
                const salesData = @json($usageData['sales']);
                const revenueData = @json($usageData['revenue']);
                const monthsData = @json($usageData['months']);

                console.log('StockFlowKP Dashboard: Data loaded', {
                    businessesData,
                    salesData,
                    revenueData
                });

                // Usage Trends Chart
                const usageDataSum = businessesData.reduce((a, b) => a + b, 0) + salesData.reduce((a, b) => a + b, 0);
                if (usageDataSum > 0) {
                    const usageOptions = {
                        series: [{
                            name: 'New Businesses',
                            type: 'column',
                            data: businessesData
                        }, {
                            name: 'Total Sales',
                            type: 'line',
                            data: salesData
                        }],
                        chart: {
                            height: 350,
                            type: 'line',
                            toolbar: {
                                show: false
                            },
                            zoom: {
                                enabled: false
                            }
                        },
                        stroke: {
                            width: [0, 4],
                            curve: 'smooth'
                        },
                        plotOptions: {
                            bar: {
                                borderRadius: 8,
                                columnWidth: '50%'
                            }
                        },
                        colors: ['#008080', '#5bc0de'],
                        labels: monthsData,
                        xaxis: {
                            type: 'category'
                        },
                        yaxis: [{
                            title: {
                                text: 'New Businesses'
                            }
                        }, {
                            opposite: true,
                            title: {
                                text: 'Sales Transactions'
                            }
                        }],
                        legend: {
                            position: 'top',
                            horizontalAlign: 'left'
                        }
                    };
                    new ApexCharts(document.querySelector("#usageChart"), usageOptions).render();
                } else {
                    document.querySelector("#usageChart").innerHTML = '<div class="d-flex align-items-center justify-content-center h-100" style="min-height:350px;"><div class="text-center"><i class="fas fa-chart-bar fa-3x text-light mb-3"></i><p class="text-muted">No usage data found for the last 6 months.</p></div></div>';
                }

                // Revenue Collection Chart
                const revenueDataSum = revenueData.reduce((a, b) => a + b, 0);
                if (revenueDataSum > 0) {
                    const revenueOptions = {
                        series: revenueData,
                        chart: {
                            type: 'donut',
                            height: 350
                        },
                        labels: monthsData,
                        colors: ['#008080', '#009a9a', '#00b3b3', '#00cccc', '#00e6e6', '#00ffff'],
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '75%',
                                    labels: {
                                        show: true,
                                        total: {
                                            show: true,
                                            label: 'Total Revenue',
                                            formatter: function(w) {
                                                return '{{ number_format(array_sum($usageData["revenue"])) }} TSH'
                                            }
                                        }
                                    }
                                }
                            }
                        },
                        dataLabels: {
                            enabled: false
                        },
                        legend: {
                            position: 'bottom'
                        }
                    };
                    new ApexCharts(document.querySelector("#revenueChart"), revenueOptions).render();
                } else {
                    document.querySelector("#revenueChart").innerHTML = '<div class="d-flex align-items-center justify-content-center h-100" style="min-height:350px;"><div class="text-center"><i class="fas fa-wallet fa-3x text-light mb-3"></i><p class="text-muted">No revenue collected yet.</p></div></div>';
                }
                console.log('StockFlowKP Dashboard: Charts rendered successfully');
            } catch (err) {
                console.error('StockFlowKP Dashboard: Chart init error:', err);
            }
        }

        window.addEventListener('load', initCharts);
    })();
</script>
@endpush