@extends('layouts.business')

@section('title', 'Laundry Services Catalog')

@push('styles')
<style>
    .laundry-wrapper {
        width: 100%;
        padding: 0;
    }
    .badge-wash { background: #dbeafe; color: #1e40af; }
    .badge-wash_iron { background: #e0e7ff; color: #3730a3; }
    .badge-iron_only { background: #fef3c7; color: #92400e; }
    .badge-dry_clean { background: #f3e8ff; color: #6b21a8; }
    .laundry-wrapper .card { border-radius: 0 !important; }
</style>
@endpush

@section('content')
<div class="laundry-wrapper container-fluid">
    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <ul class="mb-0 small fw-bold list-unstyled">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="bi bi-gear text-primary me-2"></i>Laundry Services Catalog
            </h3>
            <p class="text-muted mb-0 small">Manage prices, service types, and turnaround times for hotel laundry items.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.laundry.orders.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-receipt me-1"></i> Laundry Orders
            </a>
            <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#createServiceModal">
                <i class="bi bi-plus-lg me-1"></i> Add Service
            </button>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card border-0 rounded-4 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.laundry.services.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Search by service code, name..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="service_type" class="form-select" onchange="this.form.submit()">
                        <option value="">All Service Types</option>
                        <option value="wash" {{ request('service_type') === 'wash' ? 'selected' : '' }}>Wash</option>
                        <option value="wash_iron" {{ request('service_type') === 'wash_iron' ? 'selected' : '' }}>Wash & Iron</option>
                        <option value="iron_only" {{ request('service_type') === 'iron_only' ? 'selected' : '' }}>Ironing Only</option>
                        <option value="dry_clean" {{ request('service_type') === 'dry_clean' ? 'selected' : '' }}>Dry Clean</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary w-100 rounded-3"><i class="bi bi-funnel me-1"></i> Filter</button>
                    @if(request()->anyFilled(['search', 'service_type', 'status']))
                        <a href="{{ route('tenant.laundry.services.index') }}" class="btn btn-outline-secondary rounded-3" title="Clear Filters"><i class="bi bi-x-circle"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Services Table Card -->
    <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Code</th>
                        <th>Service Name</th>
                        <th>Service Type</th>
                        <th class="text-end">Standard Price</th>
                        <th class="text-end">Express Price</th>
                        <th class="text-center">Est. Minutes</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $service)
                        <tr>
                            <td class="ps-4 fw-bold font-monospace text-primary">{{ $service->code }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $service->name }}</div>
                                @if($service->description)
                                    <small class="text-muted d-block text-truncate" style="max-width: 250px;">{{ $service->description }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge rounded-pill px-3 py-1 badge-{{ $service->service_type }}">
                                    {{ strtoupper(str_replace('_', ' ', $service->service_type)) }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-dark">
                                {{ number_format($service->price, 2) }}
                            </td>
                            <td class="text-end fw-bold text-primary">
                                {{ $service->express_price !== null ? number_format($service->express_price, 2) : '—' }}
                            </td>
                            <td class="text-center small text-muted">
                                {{ $service->turnaround_minutes ? $service->turnaround_minutes . ' mins' : '—' }}
                            </td>
                            <td class="text-center">
                                @if($service->isActive())
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">Active</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editServiceModal{{ $service->id }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form action="{{ route('tenant.laundry.services.destroy', $service->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to remove this service?');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <!-- Edit Service Modal -->
                        <div class="modal fade" id="editServiceModal{{ $service->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0 shadow">
                                    <form action="{{ route('tenant.laundry.services.update', $service->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header border-bottom">
                                            <h5 class="modal-title fw-bold"><i class="bi bi-pencil me-2 text-primary"></i>Edit Laundry Service</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">Code <span class="text-danger">*</span></label>
                                                <input type="text" name="code" class="form-control text-uppercase" value="{{ $service->code }}" required>
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label fw-bold">Service Name <span class="text-danger">*</span></label>
                                                <input type="text" name="name" class="form-control" value="{{ $service->name }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Service Type <span class="text-danger">*</span></label>
                                                <select name="service_type" class="form-select" required>
                                                    <option value="wash" {{ $service->service_type === 'wash' ? 'selected' : '' }}>Wash</option>
                                                    <option value="wash_iron" {{ $service->service_type === 'wash_iron' ? 'selected' : '' }}>Wash & Iron</option>
                                                    <option value="iron_only" {{ $service->service_type === 'iron_only' ? 'selected' : '' }}>Ironing Only</option>
                                                    <option value="dry_clean" {{ $service->service_type === 'dry_clean' ? 'selected' : '' }}>Dry Clean</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                                                <select name="status" class="form-select" required>
                                                    <option value="active" {{ $service->status === 'active' ? 'selected' : '' }}>Active</option>
                                                    <option value="inactive" {{ $service->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Standard Price <span class="text-danger">*</span></label>
                                                <input type="number" step="0.01" min="0" name="price" class="form-control" value="{{ $service->price }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Express Price</label>
                                                <input type="number" step="0.01" min="0" name="express_price" class="form-control" value="{{ $service->express_price }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Turnaround (Minutes)</label>
                                                <input type="number" min="0" name="turnaround_minutes" class="form-control" value="{{ $service->turnaround_minutes }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Sort Order</label>
                                                <input type="number" min="0" name="sort_order" class="form-control" value="{{ $service->sort_order ?? 0 }}">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-bold">Description</label>
                                                <textarea name="description" class="form-control" rows="2">{{ $service->description }}</textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary rounded-pill px-4">Update Service</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-basket fs-1 d-block mb-2 text-secondary"></i>
                                No laundry services found in catalog.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($services->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $services->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Create Service Modal -->
<div class="modal fade" id="createServiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('tenant.laundry.services.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Laundry Service</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control text-uppercase" placeholder="e.g. SHT01" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Service Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Gents Shirt Wash & Iron" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Service Type <span class="text-danger">*</span></label>
                        <select name="service_type" class="form-select" required>
                            <option value="wash">Wash</option>
                            <option value="wash_iron" selected>Wash & Iron</option>
                            <option value="iron_only">Ironing Only</option>
                            <option value="dry_clean">Dry Clean</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Standard Price <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="price" class="form-control" placeholder="0.00" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Express Price</label>
                        <input type="number" step="0.01" min="0" name="express_price" class="form-control" placeholder="0.00">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Turnaround (Minutes)</label>
                        <input type="number" min="0" name="turnaround_minutes" class="form-control" placeholder="120">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Sort Order</label>
                        <input type="number" min="0" name="sort_order" class="form-control" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Optional service notes or instructions..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Save Service</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
