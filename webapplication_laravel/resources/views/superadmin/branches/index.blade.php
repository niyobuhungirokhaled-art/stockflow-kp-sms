@extends('layouts.superadmin')

@section('title', isset($business) ? $business->name . ' - Branches' : 'Business Branches')

@section('header_title')
<span class="d-inline-flex align-items-center">
    <i class="fas fa-code-branch me-2 text-warning"></i>
    <span>{{ isset($business) ? $business->name : 'Business' }}</span>
    <span class="fs-6 fw-normal text-white-50 ms-2">&mdash; Registered Branches</span>
</span>
@endsection

@section('header_subtitle')
View branch outlets, physical locations, assigned staff, and branch-specific stock & sales volume.
@endsection

@section('header_actions')
<div class="d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
    <a href="{{ route('superadmin.businesses') }}" class="btn btn-sm btn-light shadow-sm fw-semibold">
        <i class="fas fa-arrow-left me-1"></i> Businesses
    </a>
    @if(isset($business))
    <a href="{{ route('superadmin.businesses.products', $business->id) }}" class="btn btn-sm btn-outline-light fw-semibold">
        <i class="fas fa-boxes me-1"></i> Products & Sales
    </a>
    <a href="{{ route('superadmin.businesses.subscription.edit', $business->id) }}" class="btn btn-sm btn-outline-light fw-semibold">
        <i class="fas fa-calendar-check me-1"></i> Subscription
    </a>
    @endif
</div>
@endsection

@push('styles')
<style>
    .smart-dashboard-wrap {
        position: relative;
        margin-top: 0.5rem;
    }
    .smart-table thead th {
        background-color: #f8fafc;
        color: #475569;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
        border-top: none;
        padding: 12px 16px;
    }
    .smart-table tbody td {
        padding: 14px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .smart-table tbody tr:hover {
        background-color: #f8fafc;
    }
</style>
@endpush

@section('content')
<div class="smart-dashboard-wrap">

    @if(isset($business))
    <!-- Business Snapshot Card -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; background: linear-gradient(to right, #ffffff, #fbfcfd);">
        <div class="card-body p-3">
            <div class="row align-items-center g-3">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center">
                        <div class="avatar-48 rounded-3 me-3 d-flex align-items-center justify-content-center text-white fw-bold shadow-sm" style="background: linear-gradient(135deg, #008080 0%, #005959 100%); width: 48px; height: 48px; font-size: 1.25rem;">
                            {{ strtoupper(substr($business->name, 0, 2)) }}
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="mb-0 fw-bold text-dark">{{ $business->name }}</h5>
                                <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.7rem;">CODE: {{ $business->code }}</span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-3 mt-1 small text-muted">
                                <span><i class="fas fa-user-tie text-teal me-1" style="color: #008080;"></i> {{ $business->owner->name ?? 'N/A' }}</span>
                                <span><i class="fas fa-phone text-teal me-1" style="color: #008080;"></i> {{ $business->owner->phone ?? ($business->phone ?? 'N/A') }}</span>
                                <span class="badge bg-soft-info text-info border" style="font-size: 0.68rem;">
                                    <i class="fas fa-crown me-1 text-warning"></i> {{ $business->activeSubscription->plan->name ?? ($business->plan->name ?? 'Standard Plan') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="d-flex justify-content-lg-end gap-2 text-center">
                        <div class="px-3 py-2 bg-light rounded-3 border">
                            <div class="h5 mb-0 fw-bold" style="color: #008080;">{{ count($branches) }}</div>
                            <small class="text-muted text-uppercase" style="font-size: 0.68rem;">Branches</small>
                        </div>
                        <a href="{{ route('superadmin.businesses.products', $business->id) }}" class="text-decoration-none">
                            <div class="px-3 py-2 bg-light rounded-3 border hover-bg-light">
                                <div class="h5 mb-0 fw-bold text-dark">{{ number_format($branches->sum('products_count')) }}</div>
                                <small class="text-muted text-uppercase" style="font-size: 0.68rem;">Products</small>
                            </div>
                        </a>
                        <a href="{{ route('superadmin.businesses.products', $business->id) }}" class="text-decoration-none">
                            <div class="px-3 py-2 bg-light rounded-3 border hover-bg-light">
                                <div class="h5 mb-0 fw-bold text-primary">{{ number_format($branches->sum('sales_count')) }}</div>
                                <small class="text-muted text-uppercase" style="font-size: 0.68rem;">Sales Orders</small>
                            </div>
                        </a>
                        <div class="px-3 py-2 bg-light rounded-3 border">
                            <div class="h5 mb-0 fw-bold text-info">{{ number_format($branches->sum('users_count')) }}</div>
                            <small class="text-muted text-uppercase" style="font-size: 0.68rem;">Staff</small>
                        </div>
                        <a href="{{ route('superadmin.businesses.products', $business->id) }}" class="btn btn-sm btn-teal text-white d-flex align-items-center ms-2" style="background-color: #008080;">
                            <i class="fas fa-boxes me-1"></i> View All Products & Sales
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Branches Table Card -->
    <div class="card border-0 shadow-sm" style="border-radius: 14px;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark">
                <i class="fas fa-code-branch me-2 text-teal" style="color: #008080;"></i>
                Registered Branches ({{ count($branches) }})
            </h5>
            <small class="text-muted">Click on Products or Sales to view detailed stock and transaction history.</small>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table smart-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th width="40" class="ps-4">#</th>
                            <th>Branch Name</th>
                            <th>Branch Code</th>
                            <th>Location / Contacts</th>
                            <th class="text-center">Products</th>
                            <th class="text-center">Sales Recorded</th>
                            <th class="text-center">Staff Members</th>
                            <th width="120" class="text-center">Status</th>
                            <th>Created Date</th>
                            <th width="200" class="text-center pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($branches as $branch)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-40 rounded-3 me-2 d-flex align-items-center justify-content-center bg-light border text-teal shadow-none" style="width: 40px; height: 40px; color: #008080;">
                                        <i class="fas fa-store"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark fs-6">{{ $branch->name }}</div>
                                        <div class="d-flex align-items-center gap-1 mt-1">
                                            @if(!empty($branch->is_main))
                                                <span class="badge bg-primary text-white" style="font-size: 0.65rem;">Main Branch</span>
                                            @endif
                                            @if(!empty($branch->type))
                                                <span class="badge bg-light text-muted border" style="font-size: 0.65rem;">{{ ucfirst($branch->type) }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ $branch->code ?? 'N/A' }}</span>
                            </td>
                            <td>
                                <div class="small">
                                    @if($branch->phone)
                                        <div><i class="fas fa-phone me-1 text-muted"></i> {{ $branch->phone }}</div>
                                    @endif
                                    @if($branch->email)
                                        <div class="text-muted"><i class="fas fa-envelope me-1 text-muted"></i> {{ $branch->email }}</div>
                                    @endif
                                    @if($branch->address)
                                        <div class="text-muted"><i class="fas fa-map-marker-alt me-1 text-muted"></i> {{ Str::limit($branch->address, 30) }}</div>
                                    @endif
                                    @if(!$branch->phone && !$branch->email && !$branch->address)
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-center">
                                @if(isset($business))
                                <a href="{{ route('superadmin.businesses.products', ['id' => $business->id, 'branch_id' => $branch->id]) }}" class="text-decoration-none" title="Filter products by this branch">
                                    <span class="badge bg-soft-dark text-dark border px-2 py-1">
                                        <i class="fas fa-box-open me-1 text-teal" style="color: #008080;"></i> {{ number_format($branch->products_count ?? 0) }}
                                    </span>
                                </a>
                                @else
                                <span class="badge bg-light text-muted border">{{ number_format($branch->products_count ?? 0) }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if(isset($business))
                                <a href="{{ route('superadmin.businesses.products', ['id' => $business->id, 'branch_id' => $branch->id]) }}" class="text-decoration-none" title="View sales of this branch">
                                    <span class="badge bg-soft-primary text-primary border px-2 py-1">
                                        <i class="fas fa-shopping-cart me-1"></i> {{ number_format($branch->sales_count ?? 0) }}
                                    </span>
                                </a>
                                @else
                                <span class="badge bg-light text-muted border">{{ number_format($branch->sales_count ?? 0) }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-soft-info text-info border px-2 py-1">
                                    <i class="fas fa-users me-1"></i> {{ number_format($branch->users_count ?? 0) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill bg-{{ ($branch->status ?? 'active') === 'active' ? 'success' : 'danger' }}" style="font-size: 0.7rem;">
                                    {{ ucfirst($branch->status ?? 'active') }}
                                </span>
                            </td>
                            <td class="text-muted small">
                                {{ optional($branch->created_at)->format('d M Y') ?? '-' }}
                            </td>
                            <td class="text-center pe-4">
                                @if(isset($business))
                                <a href="{{ route('superadmin.businesses.products', ['id' => $business->id, 'branch_id' => $branch->id]) }}" class="btn btn-sm btn-outline-success" title="View Products & Sales for this branch">
                                    <i class="fas fa-boxes me-1"></i> Products & Sales
                                </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="fas fa-store-slash fa-3x mb-2 d-block text-muted opacity-50"></i>
                                <h6 class="text-muted fw-bold">No Branches Found</h6>
                                <p class="small text-muted mb-0">This business currently has no branches recorded.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
