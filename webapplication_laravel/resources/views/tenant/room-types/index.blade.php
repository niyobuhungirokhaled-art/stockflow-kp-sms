@extends('layouts.business')

@section('title', 'Room Types')

@section('content')
<style>
    :root {
        --rt-primary: #1264f4;
        --rt-border-color: #e2e8f0;
    }
    .rt-card {
        background: #ffffff;
        border: 1px solid var(--rt-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    html[data-bs-theme="dark"] .rt-card {
        background: #1e293b;
        border-color: #334155;
    }
    .room-type-thumb {
        width: 72px;
        height: 72px;
        border-radius: 12px;
        object-fit: cover;
        border: 1px solid #e2e8f0;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .room-type-thumb:hover {
        transform: scale(1.06);
        box-shadow: 0 4px 12px rgba(0,0,0,0.12);
    }
    .gallery-preview-img {
        width: 100%;
        height: 200px;
        object-fit: cover;
        border-radius: 10px;
    }
    .rt-card, .page-header-card { border-radius: 0 !important; }
</style>

<div class="card page-header-card border-0 shadow-sm mb-4" style="border-radius: 14px;">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.room_types_management') }}</h3>
            <p class="text-muted mb-0 small">{{ __('messages.room_types_desc') }}</p>
        </div>
        <a href="{{ route('tenant.room-types.create') }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.88rem; border-radius: 10px; background-color: #1264f4; border-color: #1264f4;">
            <i class="bi bi-plus-lg"></i> {{ __('messages.add_room_type') }}
        </a>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px;">
    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="rt-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3" style="width: 50px;">#</th>
                    <th class="py-3" style="width: 100px;">Photo Gallery</th>
                    <th class="py-3">{{ __('messages.room_type') }}</th>
                    <th class="py-3">Amenities & Features</th>
                    <th class="py-3">Capacity</th>
                    <th class="py-3">Base Price per Night</th>
                    <th class="py-3">{{ __('messages.status') }}</th>
                    <th class="text-end pe-4 py-3">{{ __('messages.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($roomTypes as $roomType)
                @php
                    $images = $roomType->images ?? [];
                    $primaryImg = count($images) > 0 ? (str_starts_with($images[0], 'http') ? $images[0] : asset('storage/' . $images[0])) : null;
                    $amenities = $roomType->amenities ?? [];
                @endphp
                <tr>
                    <td class="ps-4 fw-bold text-secondary" style="font-size: 0.85rem;">
                        {{ ($roomTypes->currentPage() - 1) * $roomTypes->perPage() + $loop->iteration }}
                    </td>
                    <td>
                        @if($primaryImg)
                            <div class="position-relative d-inline-block">
                                <img src="{{ $primaryImg }}" alt="{{ $roomType->name }}" class="room-type-thumb" data-bs-toggle="modal" data-bs-target="#galleryModal{{ $roomType->id }}">
                                @if(count($images) > 1)
                                    <span class="position-absolute bottom-0 end-0 badge bg-dark text-white rounded-pill shadow-sm" style="font-size: 9.5px; padding: 3px 6px;">+{{ count($images) - 1 }} photos</span>
                                @endif
                            </div>
                        @else
                            <div class="room-type-thumb d-flex flex-column align-items-center justify-content-center bg-light text-muted border" data-bs-toggle="tooltip" title="No photos uploaded">
                                <i class="bi bi-images fs-4 opacity-40 mb-1"></i>
                                <span style="font-size: 9px;" class="fw-bold">No Photos</span>
                            </div>
                        @endif
                    </td>
                    <td>
                        <div class="fw-extrabold text-dark d-flex align-items-center gap-2" style="font-size: 0.95rem;">
                            {{ $roomType->name }}
                            <span class="badge bg-light text-secondary border px-2 py-0.5 fw-bold" style="font-size: 11px;">{{ $roomType->code }}</span>
                        </div>
                        <div class="text-muted small mt-1" style="font-size: 0.78rem;">{{ $roomType->description ?? 'No description provided' }}</div>
                    </td>
                    <td>
                        @if(!empty($amenities))
                        <div class="d-flex flex-wrap gap-1" style="max-width: 320px;">
                            @foreach(array_slice($amenities, 0, 4) as $amenity)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1" style="font-weight: 600; font-size: 10.5px; border-radius: 6px;">
                                <i class="bi bi-check2 me-1"></i> {{ $amenity }}
                            </span>
                            @endforeach
                            @if(count($amenities) > 4)
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1" style="font-size: 10.5px; border-radius: 6px;">+{{ count($amenities) - 4 }} more</span>
                            @endif
                        </div>
                        @else
                        <span class="text-muted small italic opacity-75">No amenities assigned</span>
                        @endif
                    </td>
                    <td>
                        <span class="small fw-semibold text-secondary"><i class="bi bi-people me-1"></i> {{ $roomType->capacity }} Person(s)</span>
                    </td>
                    <td>
                        <span class="fw-bold text-success" style="font-size: 0.95rem;">{{ number_format($roomType->base_price, 2) }}</span>
                    </td>
                    <td>
                        @if($roomType->status == 'active')
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill fw-bold">Active</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill fw-bold">Inactive</span>
                        @endif
                    </td>
                    <td class="text-end pe-4">
                        <div class="d-flex justify-content-end align-items-center gap-2">
                            <a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('tenant.room-types.edit', $roomType->id) }}">
                                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit
                            </a>
                            <form action="{{ route('tenant.room-types.destroy', $roomType->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this room type?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap">
                                    <i class="bi bi-trash me-1" aria-hidden="true"></i> Delete
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>

                <!-- Gallery Modal for this Room Type -->
                @if(count($images) > 0)
                <div class="modal fade" id="galleryModal{{ $roomType->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content border-0 shadow" style="border-radius: 16px;">
                            <div class="modal-header border-bottom">
                                <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                                    <i class="bi bi-images text-primary"></i> {{ $roomType->name }} - Photo Gallery ({{ count($images) }})
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row g-3">
                                    @foreach($images as $img)
                                    @php
                                        $fullUrl = str_starts_with($img, 'http') ? $img : asset('storage/' . $img);
                                    @endphp
                                    <div class="col-6 col-md-4">
                                        <a href="{{ $fullUrl }}" target="_blank" class="d-block position-relative">
                                            <img src="{{ $fullUrl }}" alt="Photo" class="gallery-preview-img shadow-sm border">
                                            @if($loop->first)
                                                <span class="position-absolute top-0 start-0 m-2 badge bg-primary text-white">Cover</span>
                                            @endif
                                        </a>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted small">
                        <i class="bi bi-tags fs-1 opacity-25 d-block mb-3"></i>
                        <h5>No Room Types Found</h5>
                        <p class="text-muted small mb-3">Define room pricing types like Single Room, Double Room, or VIP Suite to get started.</p>
                        <a href="{{ route('tenant.room-types.create') }}" class="btn btn-primary btn-sm px-4 fw-bold" style="background-color: #1264f4; border-color: #1264f4;">
                            <i class="bi bi-plus-lg me-1"></i> Add First Room Type
                        </a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($roomTypes->hasPages())
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
        <div class="small text-muted">
            Showing {{ $roomTypes->firstItem() }} to {{ $roomTypes->lastItem() }} of {{ $roomTypes->total() }} results
        </div>
        <div>
            {{ $roomTypes->links() }}
        </div>
    </div>
    @endif
</div>
@endsection
