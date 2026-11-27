@extends('layouts.business')

@section('title', 'Building Floors')

@section('content')
<style>
    :root {
        --flr-primary: #1264f4;
        --flr-border-color: #e2e8f0;
    }
    .flr-card {
        background: #ffffff;
        border: 1px solid var(--flr-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    html[data-bs-theme="dark"] .flr-card {
        background: #1e293b;
        border-color: #334155;
    }
    .flr-card, .page-header-card { border-radius: 0 !important; }
</style>

<div class="card page-header-card border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.floor_management') }}</h3>
            <p class="text-muted mb-0 small">{{ __('messages.floor_desc') }}</p>
        </div>
        <button type="button" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 fw-bold" data-bs-toggle="modal" data-bs-target="#createFloorModal" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
            <i class="bi bi-layers"></i> {{ __('messages.add_new_floor') }}
        </button>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ $errors->first() }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="flr-card mb-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3" style="width: 60px;">#</th>
                    <th class="py-3">Floor Name</th>
                    <th class="py-3">Floor Number / Code</th>
                    <th class="py-3">Description</th>
                    <th class="py-3 text-center">Assigned Rooms</th>
                    <th class="text-end pe-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($floors as $floor)
                <tr>
                    <td class="ps-4 fw-bold text-secondary" style="font-size: 0.85rem;">
                        {{ $loop->iteration }}
                    </td>
                    <td>
                        <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 0.9rem;">
                            <i class="bi bi-layers text-primary"></i> {{ $floor->name }}
                        </div>
                    </td>
                    <td>
                        @if($floor->floor_number)
                            <span class="badge bg-light text-secondary border px-2 py-1 fw-bold">{{ $floor->floor_number }}</span>
                        @else
                            <span class="text-muted small">N/A</span>
                        @endif
                    </td>
                    <td>
                        <span class="text-muted small">{{ $floor->description ?? 'No description provided' }}</span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-info-subtle text-info border border-info-subtle px-3 py-1 rounded-pill fw-bold">
                            <i class="bi bi-door-closed me-1"></i> {{ $floor->rooms_count ?? 0 }} Room(s)
                        </span>
                    </td>
                    <td class="text-end pe-4">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary px-3 py-1 fw-bold rounded-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editFloorModal{{ $floor->id }}" style="font-size: 0.8rem;">
                                <i class="bi bi-pencil me-1"></i> Edit
                            </button>
                            <form action="{{ route('tenant.floors.destroy', $floor->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete {{ $floor->name }}? Rooms assigned to this floor will have their floor set to unassigned.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger px-3 py-1 fw-bold rounded-2" style="font-size: 0.8rem;">
                                    <i class="bi bi-trash me-1"></i> Delete
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>

                <!-- Edit Floor Modal -->
                <div class="modal fade" id="editFloorModal{{ $floor->id }}" tabindex="-1" aria-labelledby="editFloorModalLabel{{ $floor->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header border-bottom">
                                <h5 class="modal-title fw-bold" id="editFloorModalLabel{{ $floor->id }}">
                                    <i class="bi bi-pencil-square text-primary me-2"></i> Edit Floor
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form action="{{ route('tenant.floors.update', $floor->id) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <div class="modal-body p-4">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Floor Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" value="{{ old('name', $floor->name) }}" required placeholder="e.g. Ground Floor, 1st Floor, VIP Deck">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Floor Number / Code</label>
                                        <input type="text" name="floor_number" class="form-control" value="{{ old('floor_number', $floor->floor_number) }}" placeholder="e.g. 0, 1, FL-02">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Description</label>
                                        <textarea name="description" class="form-control" rows="3" placeholder="Optional notes or details about this floor">{{ old('description', $floor->description) }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer border-top bg-light">
                                    <button type="button" class="btn btn-light border px-4 fw-bold" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary px-4 fw-bold" style="background-color: #1264f4; border-color: #1264f4;">Update Floor</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted small">
                        <i class="bi bi-layers fs-1 opacity-25 d-block mb-3"></i>
                        <h5>No Building Floors Found</h5>
                        <p class="text-muted small mb-3">Add floors to organize rooms by levels in your property.</p>
                        <button type="button" class="btn btn-primary btn-sm px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#createFloorModal" style="background-color: #1264f4; border-color: #1264f4;">
                            <i class="bi bi-plus-lg me-1"></i> Add First Floor
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Create Floor Modal -->
<div class="modal fade" id="createFloorModal" tabindex="-1" aria-labelledby="createFloorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="createFloorModalLabel">
                    <i class="bi bi-layers-plus text-primary me-2"></i> Add New Floor
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('tenant.floors.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Floor Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. Ground Floor, 1st Floor, Executive Level">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Floor Number / Code</label>
                        <input type="text" name="floor_number" class="form-control" value="{{ old('floor_number') }}" placeholder="e.g. 0, 1, FL-01">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Optional notes or details about this floor">{{ old('description') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light border px-4 fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold" style="background-color: #1264f4; border-color: #1264f4;">Save Floor</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
