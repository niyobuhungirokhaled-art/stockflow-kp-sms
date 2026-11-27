@extends('layouts.business')
@section('title', __('rooms.title'))
@section('content')
@php
    $currency = business_setting('currency', 'TZS');
@endphp
<style>
    .rooms-page .card { border-radius: 0 !important; }
    .rooms-page .rooms-tabs { display: flex; flex-wrap: wrap; gap: .5rem; }
    .rooms-page .rooms-tabs a { padding: .45rem .85rem; border-radius: 8px; text-decoration: none; color: var(--bs-secondary-color, #64748b); border: 1px solid var(--bs-border-color, #e2e8f0); }
    .rooms-page .rooms-tabs a[aria-current="page"] { background: var(--bs-primary-bg-subtle, #eff6ff); color: var(--bs-primary, #1264f4); border-color: var(--bs-primary-border-subtle, #bfdbfe); }
    .rooms-page .rooms-table th { font-size: .85rem; font-weight: 600; white-space: nowrap; }
    .rooms-page .rooms-table td, .rooms-page .rooms-table th { padding: 1rem; vertical-align: middle; }
    .rooms-page .rooms-table td { font-size: .95rem; }
    .rooms-page .rooms-table .badge { font-size: .8rem; font-weight: 500; }
    .rooms-page .rooms-actions { display: flex; justify-content: flex-end; align-items: center; gap: .5rem; }
    .rooms-page .rooms-actions .btn { min-height: 34px; }
    .room-qr-card { text-align: center; background: #fff; color: #1e293b; padding: 1.5rem; border: 1px solid #e2e8f0; border-radius: 12px; }
    .room-qr-card svg, .room-qr-card img { width: 240px; max-width: 100%; height: auto; }
    @media(max-width: 575px) { .rooms-page .rooms-header-actions { width: 100%; } .rooms-page .rooms-header-actions > * { flex: 1; } }
</style>
<div class="rooms-page">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div><h3 class="fw-bold mb-1">{{ __('rooms.title') }}</h3><p class="text-muted mb-0">{{ __('rooms.description') }}</p></div>
            <div class="rooms-header-actions d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#manageFloorsModal"><i class="bi bi-layers me-1" aria-hidden="true"></i>{{ __('rooms.floors') }}</button>
                <a href="{{ route('tenant.rooms.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('rooms.add') }}</a>
            </div>
        </div>
    </div>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="card border-0 shadow-sm">
        <div class="card-body border-bottom p-3 p-md-4">
            <nav class="rooms-tabs mb-3" aria-label="{{ __('rooms.filter_status') }}">
                @foreach(['all', 'available', 'occupied', 'cleaning', 'maintenance'] as $status)
                    @php
                        $active = $status === 'all' ? !request('status') : request('status') === $status || ($status === 'cleaning' && request('status') === 'dirty');
                    @endphp
                    <a href="{{ route('tenant.rooms.index', array_merge(request()->only('search', 'floor_id'), $status === 'all' ? [] : ['status' => $status])) }}" @if($active) aria-current="page" @endif>{{ __('rooms.' . $status) }} <span class="ms-1 fw-semibold">{{ $roomCounts[$status] ?? 0 }}</span></a>
                @endforeach
            </nav>
            <form action="{{ route('tenant.rooms.index') }}" method="GET" class="row g-2 align-items-end">
                @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
                <div class="col-md-6"><label for="room-search" class="form-label small">{{ __('rooms.search') }}</label><input id="room-search" name="search" type="search" maxlength="100" class="form-control" placeholder="{{ __('rooms.search_hint') }}" value="{{ request('search') }}"></div>
                <div class="col-md-3"><label for="room-floor" class="form-label small">{{ __('rooms.floor') }}</label><select id="room-floor" name="floor_id" class="form-select"><option value="">{{ __('rooms.all_floors') }}</option>@foreach($floors as $floor)<option value="{{ $floor->id }}" @selected(request('floor_id') == $floor->id)>{{ $floor->name }}</option>@endforeach</select></div>
                <div class="col-md-3 d-flex gap-2"><button type="submit" class="btn btn-primary">{{ __('rooms.filter') }}</button>@if(request()->filled('search') || request()->filled('floor_id') || request()->filled('status'))<a href="{{ route('tenant.rooms.index') }}" class="btn btn-outline-secondary">{{ __('rooms.reset') }}</a>@endif</div>
            </form>
        </div>
        <form id="bulkDeleteRoomsForm" action="{{ route('tenant.rooms.bulk-delete') }}" method="POST">@csrf @method('DELETE')</form>
        <div id="bulkRoomActionsBar" class="d-none p-3 border-bottom bg-danger-subtle d-flex justify-content-between align-items-center gap-2" role="status">
            <span><strong id="selectedRoomsCount">0</strong> {{ __('rooms.selected') }}</span><button type="button" id="bulkDeleteRoomsBtn" class="btn btn-sm btn-outline-danger">{{ __('rooms.delete_selected') }}</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover rooms-table mb-0">
                <thead class="bg-light"><tr><th style="width:40px"><input type="checkbox" id="selectAllRooms" class="form-check-input" aria-label="{{ __('rooms.select_all') }}"></th><th>{{ __('rooms.room') }}</th><th>{{ __('rooms.type') }}</th><th>{{ __('rooms.floor') }}</th><th>{{ __('rooms.status') }}</th><th class="text-end">{{ __('rooms.nightly_rate') }}</th><th class="text-end">{{ __('rooms.actions') }}</th></tr></thead>
                <tbody>
                    @forelse($rooms as $room)
                        @php
                            $color = ['available' => 'success', 'occupied' => 'primary', 'dirty' => 'warning', 'cleaning' => 'warning', 'maintenance' => 'secondary'][$room->status] ?? 'secondary';
                            $rate = $room->price_override ?? $room->roomType?->base_price ?? 0;
                        @endphp
                        <tr>
                            <td><input type="checkbox" name="room_ids[]" form="bulkDeleteRoomsForm" value="{{ $room->id }}" class="form-check-input room-checkbox" aria-label="{{ __('rooms.select_room', ['number' => $room->room_number]) }}"></td>
                            <td><a class="fw-semibold text-decoration-none" href="{{ route('tenant.rooms.edit', $room->id) }}">{{ __('rooms.number', ['number' => $room->room_number]) }}</a>@if($room->name)<small class="text-muted d-block">{{ $room->name }}</small>@endif</td>
                            <td>{{ $room->roomType->name ?? __('rooms.not_set') }}</td>
                            <td>{{ $room->floorRelation->name ?? $room->floor ?: __('rooms.not_set') }}</td>
                            <td><span class="badge bg-{{ $color }}-subtle text-{{ $color }} border">{{ __('rooms.' . $room->status) }}</span></td>
                            <td class="text-end text-nowrap"><span class="fw-semibold">{{ number_format($rate, 2) }}</span><small class="text-muted d-block">{{ $currency }}</small></td>
                            <td><div class="rooms-actions">
                                <a href="{{ route('tenant.rooms.edit', $room->id) }}" class="btn btn-sm btn-outline-secondary">{{ __('rooms.edit') }}</a>
                                <div class="dropdown"><button type="button" class="btn btn-sm btn-light border dropdown-toggle" data-bs-toggle="dropdown" data-bs-boundary="viewport" data-room-actions aria-expanded="false" aria-label="{{ __('rooms.more_for_room', ['number' => $room->room_number]) }}">{{ __('rooms.more') }}</button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="{{ route('tenant.rooms.history', $room->id) }}"><i class="bi bi-clock-history me-2" aria-hidden="true"></i>{{ __('rooms.history') }}</a></li>
                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#qrModal{{ $room->id }}"><i class="bi bi-qr-code me-2" aria-hidden="true"></i>{{ __('rooms.qr') }}</button></li>
                                        <li><a class="dropdown-item" href="{{ route('tenant.rooms.guest-info.edit', $room->id) }}"><i class="bi bi-info-circle me-2" aria-hidden="true"></i>{{ __('rooms.guest_info') }}</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><form action="{{ route('tenant.rooms.destroy', $room->id) }}" method="POST" onsubmit="return confirm(@js(__('rooms.delete_confirm', ['number' => $room->room_number])))">@csrf @method('DELETE')<button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2" aria-hidden="true"></i>{{ __('rooms.delete') }}</button></form></li>
                                    </ul>
                                </div>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-door-open d-block fs-2 mb-2" aria-hidden="true"></i><p class="mb-2">{{ __('rooms.empty') }}</p>@if(request()->filled('search') || request()->filled('status') || request()->filled('floor_id'))<a href="{{ route('tenant.rooms.index') }}">{{ __('rooms.clear_filters') }}</a>@else<a href="{{ route('tenant.rooms.create') }}" class="btn btn-sm btn-primary">{{ __('rooms.add') }}</a>@endif</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="small text-muted">{{ __('rooms.showing', ['from' => $rooms->firstItem() ?? 0, 'to' => $rooms->lastItem() ?? 0, 'total' => $rooms->total()]) }}</span>
            {{ $rooms->links() }}
        </div>
    </div>
</div>

@include('tenant.rooms.partials.floors-modal')
@foreach($rooms as $room)
    @include('tenant.rooms.partials.qr-modal')
@endforeach

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Position row menus against the viewport so the responsive table cannot clip them.
    document.querySelectorAll('[data-room-actions]').forEach(toggle => {
        bootstrap.Dropdown.getOrCreateInstance(toggle, {
            boundary: 'viewport',
            popperConfig: config => ({ ...config, strategy: 'fixed' }),
        });
    });
    const selectAll = document.getElementById('selectAllRooms');
    const boxes = Array.from(document.querySelectorAll('.room-checkbox'));
    const bar = document.getElementById('bulkRoomActionsBar');
    function updateSelection() {
        const count = boxes.filter(box => box.checked).length;
        document.getElementById('selectedRoomsCount').textContent = count;
        bar.classList.toggle('d-none', count === 0);
        selectAll.checked = boxes.length > 0 && count === boxes.length;
        selectAll.indeterminate = count > 0 && count < boxes.length;
    }
    selectAll.addEventListener('change', function () { boxes.forEach(box => box.checked = this.checked); updateSelection(); });
    boxes.forEach(box => box.addEventListener('change', updateSelection));
    document.getElementById('bulkDeleteRoomsBtn').addEventListener('click', function () {
        if (boxes.some(box => box.checked) && confirm(@js(__('rooms.bulk_delete_confirm')))) {
            document.getElementById('bulkDeleteRoomsForm').requestSubmit();
        }
    });
    updateSelection();
});
function printQrCard(areaId) {
    const content = document.getElementById(areaId);
    const preview = window.open('', '_blank', 'height=750,width=650');
    if (!content || !preview) return;
    preview.opener = null;
    preview.document.write('<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Room QR</title><style>body{font:18px system-ui,sans-serif;padding:32px;text-align:center;color:#1e293b}svg,img{width:260px;max-width:100%;height:auto}h4{font-size:28px}button{display:none}</style></head><body>' + content.innerHTML + '</body></html>');
    preview.document.close();
    preview.addEventListener('load', function () { preview.focus(); preview.print(); }, {once:true});
}
</script>
@endpush
@endsection
