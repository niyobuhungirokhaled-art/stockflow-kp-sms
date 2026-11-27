@extends('layouts.business')

@section('title', __('messages.service_record') . ' - #' . $service_record->record_no)

@section('content')
<div class="container-fluid px-4 py-5" style="background-color: #f8fafc; min-height: 100vh;">
    <!-- Header Section -->
    <div class="d-flex align-items-center justify-content-between mb-5">
        <div>
            <h1 class="fw-black text-slate-900 mb-1" style="font-weight: 800; letter-spacing: -1px; color: #0f172a;">{{ __('messages.technical_report') }}</h1>
            <div class="d-flex align-items-center text-slate-500">
                <span class="badge bg-indigo-soft text-indigo me-2" style="background-color: rgba(79, 70, 229, 0.1); color: #4f46e5; border-radius: 6px; padding: 5px 10px;">
                    <i class="fas fa-clipboard-check me-1"></i> #{{ $service_record->record_no }}
                </span>
                <span class="text-muted small"><i class="fas fa-chevron-right mx-2 small opacity-50"></i> {{ $service_record->service->name ?? __('messages.unknown') }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.service-requests.index') }}" class="btn btn-white shadow-sm border rounded-3 px-4 py-2 font-medium">
                <i class="fas fa-arrow-left me-2"></i> {{ __('messages.back') }}
            </a>
            <a href="{{ route('tenant.service-records.pdf', $service_record->id) }}" target="_blank" class="btn btn-dark rounded-3 shadow-sm px-4 py-2 font-medium" style="background-color: #0f172a;">
                <i class="fas fa-print me-2"></i> {{ __('messages.print') }}
            </a>
        </div>
    </div>

    <div class="row">
        <!-- Main Report Content -->
        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100" style="border-radius: 20px;">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="mb-0 fw-bold text-slate-800"><i class="fas fa-tools text-indigo-500 me-2"></i>{{ __('messages.execution_details') }}</h5>
                </div>
                <div class="card-body p-4">
                    
                    <!-- Timing -->
                    <div class="row mb-4">
                        <div class="col-sm-4 mb-3 mb-sm-0">
                            <div class="p-3 rounded-3" style="background-color: #f8fafc;">
                                <span class="d-block small text-slate-500 fw-bold mb-1 text-uppercase">{{ __('messages.started_at') }}</span>
                                <span class="fw-bold text-slate-800">{{ $service_record->started_at ? \Carbon\Carbon::parse($service_record->started_at)->format('d M Y, h:i A') : 'N/A' }}</span>
                            </div>
                        </div>
                        <div class="col-sm-4 mb-3 mb-sm-0">
                            <div class="p-3 rounded-3" style="background-color: #f8fafc;">
                                <span class="d-block small text-slate-500 fw-bold mb-1 text-uppercase">{{ __('messages.completed_at') }}</span>
                                <span class="fw-bold text-slate-800">{{ $service_record->completed_at ? \Carbon\Carbon::parse($service_record->completed_at)->format('d M Y, h:i A') : 'N/A' }}</span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="p-3 rounded-3 bg-indigo-50" style="background-color: #eef2ff;">
                                <span class="d-block small text-indigo fw-bold mb-1 text-uppercase">{{ __('messages.duration') }}</span>
                                <span class="fw-bold text-indigo-700 fs-5">{{ $service_record->formatted_duration }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Work Done -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-slate-700 text-uppercase small ls-wide mb-3">{{ __('messages.work_done') }}</h6>
                        <div class="p-4 rounded-3 border bg-white shadow-sm" style="border-left: 4px solid #4f46e5 !important;">
                            <p class="mb-0 text-slate-700 lh-lg">{{ $service_record->work_done ?: 'N/A' }}</p>
                        </div>
                    </div>

                    <!-- Conditions -->
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <h6 class="fw-bold text-slate-700 text-uppercase small ls-wide mb-3">{{ __('messages.before_condition') }}</h6>
                            <div class="p-3 rounded-3 bg-slate-50 h-100" style="background-color: #f8fafc;">
                                <p class="mb-0 text-slate-600">{{ $service_record->before_condition ?: 'N/A' }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold text-slate-700 text-uppercase small ls-wide mb-3">{{ __('messages.after_condition') }}</h6>
                            <div class="p-3 rounded-3 bg-emerald-50 h-100" style="background-color: #f0fdf4;">
                                <p class="mb-0 text-emerald-800">{{ $service_record->after_condition ?: 'N/A' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Findings & Recommendations -->
                    <div class="row mb-0">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <h6 class="fw-bold text-slate-700 text-uppercase small ls-wide mb-3">{{ __('messages.findings') }}</h6>
                            <div class="p-3 rounded-3 border-dashed h-100" style="border: 1px dashed #cbd5e1;">
                                <p class="mb-0 text-slate-600">{{ $service_record->findings ?: 'N/A' }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold text-slate-700 text-uppercase small ls-wide mb-3">{{ __('messages.recommendations') }}</h6>
                            <div class="p-3 rounded-3 border-dashed bg-amber-50 h-100" style="border: 1px dashed #fcd34d; background-color: #fffbeb;">
                                <p class="mb-0 text-amber-800">{{ $service_record->recommendations ?: 'N/A' }}</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="col-lg-4 mb-4">
            
            <!-- Status Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-4" style="border-radius: 20px;">
                <div class="card-body p-4 text-center">
                    @if($service_record->isVerified())
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center bg-emerald-100 rounded-circle" style="width: 64px; height: 64px;">
                        <i class="fas fa-check-double text-emerald-600 fs-3" style="color: #059669;"></i>
                    </div>
                    <h5 class="fw-bold text-slate-800 mb-1">{{ __('messages.verified') }}</h5>
                    <p class="text-slate-500 small mb-0">{{ __('messages.verified_by') }}: <span class="fw-bold">{{ $service_record->verifier->name ?? __('messages.unknown') }}</span></p>
                    @else
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center bg-amber-100 rounded-circle" style="width: 64px; height: 64px;">
                        <i class="fas fa-clock text-amber-600 fs-3" style="color: #d97706;"></i>
                    </div>
                    <h5 class="fw-bold text-slate-800 mb-1">{{ __('messages.unverified') }}</h5>
                    <p class="text-slate-500 small mb-3">{{ __('messages.pending_verification') }}</p>
                    
                    <form action="{{ route('tenant.service-records.verify', $service_record->id) }}" method="POST" onsubmit="return confirm('{{ __('messages.confirm_verify_record') }}')">
                        @csrf
                        <button type="submit" class="btn w-100 fw-bold" style="background-color: #059669; color: white; border-radius: 10px;">
                            <i class="fas fa-check-circle me-2"></i> {{ __('messages.verify') }}
                        </button>
                    </form>
                    @endif
                </div>
            </div>

            <!-- Meta Details -->
            <div class="card border-0 shadow-sm rounded-4" style="border-radius: 20px;">
                <div class="card-body p-4">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center border-bottom-0">
                            <span class="text-slate-500"><i class="fas fa-user text-slate-400 me-2"></i>{{ __('messages.customer') }}</span>
                            <span class="fw-bold text-slate-800">{{ $service_record->customer->name ?? __('messages.guest') }}</span>
                        </li>
                        <li class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center border-bottom-0">
                            <span class="text-slate-500"><i class="fas fa-wrench text-slate-400 me-2"></i>{{ __('messages.technician') }}</span>
                            <span class="fw-bold text-slate-800">{{ $service_record->technician->name ?? __('messages.system') }}</span>
                        </li>
                        <li class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center border-bottom-0">
                            <span class="text-slate-500"><i class="fas fa-calendar-alt text-slate-400 me-2"></i>{{ __('messages.next_service_date') }}</span>
                            <span class="fw-bold text-slate-800">{{ $service_record->next_service_date ? \Carbon\Carbon::parse($service_record->next_service_date)->format('d M Y') : 'N/A' }}</span>
                        </li>
                        <li class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center border-bottom-0">
                            <span class="text-slate-500"><i class="fas fa-store text-slate-400 me-2"></i>{{ __('messages.branch') }}</span>
                            <span class="fw-bold text-slate-800">{{ $service_record->branch->name ?? 'Main' }}</span>
                        </li>
                    </ul>
                </div>
            </div>

        </div>
    </div>
</div>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    
    .ls-wide {
        letter-spacing: 0.05em;
    }

    @media print {
        body {
            background-color: white !important;
        }
        .container-fluid {
            background-color: white !important;
            padding: 0 !important;
        }
        .btn, .badge {
            display: none !important;
        }
        .card {
            box-shadow: none !important;
            border: 1px solid #e2e8f0 !important;
            margin-bottom: 20px !important;
        }
        .bg-indigo-50 {
            background-color: white !important;
            border: 1px solid #e2e8f0 !important;
        }
    }
</style>
@endsection
