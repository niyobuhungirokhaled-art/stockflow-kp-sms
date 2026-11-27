@extends('layouts.business')

@section('title', 'Hotel Stock Locations')

@push('styles')
<style>
    .locations-wrapper {
        padding: 1.5rem;
    }
    .badge-type-main_store { background: #dbeafe; color: #1e40af; }
    .badge-type-kitchen { background: #fee2e2; color: #991b1b; }
    .badge-type-cold_room { background: #cff4fc; color: #055160; }
    .badge-type-dry_store { background: #fef3c7; color: #92400e; }
    .badge-type-restaurant_kitchen { background: #ffedd5; color: #9a3412; }
    .badge-type-banquet_kitchen { background: #f3e8ff; color: #6b21a8; }
    .badge-type-bar_store { background: #e0e7ff; color: #3730a3; }
    .badge-type-other { background: #f1f5f9; color: #475569; }

    .sf-table-thead {
        background-color: #f8fafc;
        color: #475569;
    }

    /* Dark Mode Adaptive Overrides */
    html[data-bs-theme="dark"] .badge-type-main_store { background: rgba(59, 130, 246, 0.2) !important; color: #60a5fa !important; border: 1px solid rgba(59, 130, 246, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-kitchen { background: rgba(239, 68, 68, 0.2) !important; color: #f87171 !important; border: 1px solid rgba(239, 68, 68, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-cold_room { background: rgba(6, 182, 212, 0.2) !important; color: #22d3ee !important; border: 1px solid rgba(6, 182, 212, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-dry_store { background: rgba(245, 158, 11, 0.2) !important; color: #fbbf24 !important; border: 1px solid rgba(245, 158, 11, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-restaurant_kitchen { background: rgba(249, 115, 22, 0.2) !important; color: #fb923c !important; border: 1px solid rgba(249, 115, 22, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-banquet_kitchen { background: rgba(168, 85, 247, 0.2) !important; color: #c084fc !important; border: 1px solid rgba(168, 85, 247, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-bar_store { background: rgba(99, 102, 241, 0.2) !important; color: #818cf8 !important; border: 1px solid rgba(99, 102, 241, 0.3) !important; }
    html[data-bs-theme="dark"] .badge-type-other { background: rgba(100, 116, 139, 0.2) !important; color: #94a3b8 !important; border: 1px solid rgba(100, 116, 139, 0.3) !important; }

    html[data-bs-theme="dark"] .sf-table-thead,
    html[data-bs-theme="dark"] .sf-table-thead th {
        background-color: #0b1329 !important;
        color: #94a3b8 !important;
        border-bottom-color: #1e293b !important;
    }
</style>
@endpush

@section('content')
<div class="locations-wrapper container-fluid">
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
                <i class="bi bi-boxes text-primary me-2"></i>{{ __('messages.stock_locations_management') }}
            </h3>
            <p class="text-muted mb-0 small">{{ __('messages.stock_locations_desc') }}</p>
        </div>
        <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#createLocationModal">
            <i class="bi bi-plus-lg me-1"></i> {{ __('messages.add_stock_location') }}
        </button>
    </div>

    <!-- Search & Filter Card -->
    <div class="card border-0 rounded-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('tenant.hotel.inventory-locations.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Search by location code, name..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="location_type" class="form-select" onchange="this.form.submit()">
                        <option value="">All Location Types</option>
                        <option value="main_store" {{ request('location_type') === 'main_store' ? 'selected' : '' }}>Main Store</option>
                        <option value="kitchen" {{ request('location_type') === 'kitchen' ? 'selected' : '' }}>Main Kitchen</option>
                        <option value="restaurant_kitchen" {{ request('location_type') === 'restaurant_kitchen' ? 'selected' : '' }}>Restaurant Kitchen</option>
                        <option value="banquet_kitchen" {{ request('location_type') === 'banquet_kitchen' ? 'selected' : '' }}>Banquet Kitchen</option>
                        <option value="cold_room" {{ request('location_type') === 'cold_room' ? 'selected' : '' }}>Cold Room</option>
                        <option value="dry_store" {{ request('location_type') === 'dry_store' ? 'selected' : '' }}>Dry Store</option>
                        <option value="bar_store" {{ request('location_type') === 'bar_store' ? 'selected' : '' }}>Bar Store</option>
                        <option value="other" {{ request('location_type') === 'other' ? 'selected' : '' }}>Other</option>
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
                    @if(request()->anyFilled(['search', 'location_type', 'status']))
                        <a href="{{ route('tenant.hotel.inventory-locations.index') }}" class="btn btn-outline-secondary rounded-3" title="Clear Filters"><i class="bi bi-x-circle"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Locations Table Card -->
    <div class="card border-0 rounded-0 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="sf-table-thead">
                    <tr>
                        <th class="ps-4">Code</th>
                        <th>Location Name</th>
                        <th>Type</th>
                        <th class="text-center">Stock Items</th>
                        <th class="text-center">Default Store</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($locations as $location)
                        <tr>
                            <td class="ps-4">
                                <a href="{{ route('tenant.hotel.inventory-locations.show', $location->id) }}" class="fw-bold font-monospace text-primary text-decoration-none">
                                    {{ $location->code }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route('tenant.hotel.inventory-locations.show', $location->id) }}" class="fw-bold text-dark text-decoration-none hover-primary">
                                    {{ $location->name }}
                                </a>
                                @if($location->description)
                                    <small class="text-muted d-block text-truncate" style="max-width: 280px;">{{ $location->description }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge rounded-pill px-3 py-1 badge-type-{{ $location->location_type }}">
                                    {{ strtoupper(str_replace('_', ' ', $location->location_type)) }}
                                </span>
                            </td>
                            <td class="text-center fw-bold fs-6">
                                <a href="{{ route('tenant.hotel.inventory-locations.show', $location->id) }}" class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 text-decoration-none">
                                    <i class="bi bi-box-seam me-1"></i>{{ $location->stocks_count }} Items
                                </a>
                            </td>
                            <td class="text-center">
                                @if($location->is_default)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 fw-bold"><i class="bi bi-star-fill me-1"></i>DEFAULT</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($location->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">Active</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group">
                                    <a href="{{ route('tenant.hotel.inventory-locations.show', $location->id) }}" class="btn btn-sm btn-outline-info" title="View Store Allocated Inventory">
                                        <i class="bi bi-eye me-1"></i> View Store Items
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editLocationModal{{ $location->id }}" title="Edit Location">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    @if($location->stocks_count == 0)
                                        <form action="{{ route('tenant.hotel.inventory-locations.destroy', $location->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to remove this stock location?');" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Location"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        <!-- Edit Location Modal -->
                        <div class="modal fade" id="editLocationModal{{ $location->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0 shadow">
                                    <form action="{{ route('tenant.hotel.inventory-locations.update', $location->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header border-bottom">
                                            <h5 class="modal-title fw-bold"><i class="bi bi-pencil me-2 text-primary"></i>Edit Inventory Location</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">Code <span class="text-danger">*</span></label>
                                                <input type="text" name="code" class="form-control text-uppercase" value="{{ $location->code }}" required>
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label fw-bold">Location Name <span class="text-danger">*</span></label>
                                                <input type="text" name="name" class="form-control" value="{{ $location->name }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Location Type <span class="text-danger">*</span></label>
                                                <select name="location_type" class="form-select" required>
                                                    <option value="main_store" {{ $location->location_type === 'main_store' ? 'selected' : '' }}>Main Store</option>
                                                    <option value="kitchen" {{ $location->location_type === 'kitchen' ? 'selected' : '' }}>Main Kitchen</option>
                                                    <option value="restaurant_kitchen" {{ $location->location_type === 'restaurant_kitchen' ? 'selected' : '' }}>Restaurant Kitchen</option>
                                                    <option value="banquet_kitchen" {{ $location->location_type === 'banquet_kitchen' ? 'selected' : '' }}>Banquet Kitchen</option>
                                                    <option value="cold_room" {{ $location->location_type === 'cold_room' ? 'selected' : '' }}>Cold Room</option>
                                                    <option value="dry_store" {{ $location->location_type === 'dry_store' ? 'selected' : '' }}>Dry Store</option>
                                                    <option value="bar_store" {{ $location->location_type === 'bar_store' ? 'selected' : '' }}>Bar Store</option>
                                                    <option value="other" {{ $location->location_type === 'other' ? 'selected' : '' }}>Other</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Sort Order</label>
                                                <input type="number" min="0" name="sort_order" class="form-control" value="{{ $location->sort_order ?? 0 }}">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-bold">Description</label>
                                                <textarea name="description" class="form-control" rows="2">{{ $location->description }}</textarea>
                                            </div>
                                            <div class="col-6">
                                                <div class="form-check form-switch p-2 bg-light rounded-3">
                                                    <input class="form-check-input ms-0 me-2" type="checkbox" name="is_default" value="1" {{ $location->is_default ? 'checked' : '' }}>
                                                    <label class="form-check-label fw-bold text-dark">Default Branch Store</label>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="form-check form-switch p-2 bg-light rounded-3">
                                                    <input class="form-check-input ms-0 me-2" type="checkbox" name="is_active" value="1" {{ $location->is_active ? 'checked' : '' }}>
                                                    <label class="form-check-label fw-bold text-dark">Active Location</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary rounded-pill px-4">Update Location</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-boxes fs-1 d-block mb-2 text-secondary"></i>
                                No hotel inventory locations defined yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($locations->hasPages())
            <div class="card-footer bg-white border-0 py-3">
                {{ $locations->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Create Location Modal -->
<div class="modal fade" id="createLocationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('tenant.hotel.inventory-locations.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Hotel Inventory Location</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control text-uppercase" placeholder="e.g. KITCHEN-01" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Location Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Main Kitchen Store" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Location Type <span class="text-danger">*</span></label>
                        <select name="location_type" class="form-select" required>
                            <option value="main_store">Main Store</option>
                            <option value="kitchen" selected>Main Kitchen</option>
                            <option value="restaurant_kitchen">Restaurant Kitchen</option>
                            <option value="banquet_kitchen">Banquet Kitchen</option>
                            <option value="cold_room">Cold Room</option>
                            <option value="dry_store">Dry Store</option>
                            <option value="bar_store">Bar Store</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Sort Order</label>
                        <input type="number" min="0" name="sort_order" class="form-control" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Optional notes about this stock location..."></textarea>
                    </div>
                    <div class="col-6">
                        <div class="form-check form-switch p-2 bg-light rounded-3">
                            <input class="form-check-input ms-0 me-2" type="checkbox" name="is_default" value="1">
                            <label class="form-check-label fw-bold text-dark">Default Branch Store</label>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-check form-switch p-2 bg-light rounded-3">
                            <input class="form-check-input ms-0 me-2" type="checkbox" name="is_active" value="1" checked>
                            <label class="form-check-label fw-bold text-dark">Active Location</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Save Location</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
