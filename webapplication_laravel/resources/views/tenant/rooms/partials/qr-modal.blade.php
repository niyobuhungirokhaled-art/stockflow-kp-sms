@php
    $hotelAppUrl = env('HOTEL_MANAGEMENT_URL', env('REACT_APP_URL', 'https://hospitality.stockflow.world'));
    $qrUrl = rtrim($hotelAppUrl, '/') . '/?' . http_build_query(['room' => $room->room_number, 'room_id' => $room->id, 'branch_id' => $room->branch_id]);
    try {
        $qrCodeSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(280)->margin(1)->errorCorrection('H')->color(12, 22, 40)->generate($qrUrl);
    } catch (\Throwable $error) {
        $qrCodeSvg = null;
    }
@endphp
<div class="modal fade" id="qrModal{{ $room->id }}" tabindex="-1" aria-labelledby="qrModalLabel{{ $room->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="qrModalLabel{{ $room->id }}">{{ __('rooms.qr') }} · {{ $room->room_number }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('rooms.close') }}"></button></div>
        <div class="modal-body">
            <div id="printableQrArea{{ $room->id }}" class="room-qr-card">
                <p>{{ auth()->user()->business->name }}</p>
                <h4>{{ __('rooms.number', ['number' => $room->room_number]) }}</h4>
                <p>{{ $room->roomType->name ?? __('rooms.not_set') }}</p>
                @if($qrCodeSvg)<div class="my-3">{!! $qrCodeSvg !!}</div>@else<p class="text-muted">{{ __('rooms.qr_unavailable') }}</p>@endif
                <p class="mb-0">{{ __('rooms.qr_help') }}</p>
            </div>
        </div>
        <div class="modal-footer">
            <a href="{{ $qrUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary">{{ __('rooms.open_guest_page') }}</a>
            @if($qrCodeSvg)<button type="button" class="btn btn-primary" onclick="printQrCard('printableQrArea{{ $room->id }}')"><i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('rooms.print_qr') }}</button>@endif
        </div>
    </div></div>
</div>
