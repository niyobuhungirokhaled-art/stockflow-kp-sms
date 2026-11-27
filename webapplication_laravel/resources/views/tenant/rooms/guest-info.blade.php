@extends('layouts.business')

@section('title', 'Guest Info & Directory - Room ' . $room->room_number)

@section('content')
<style>
    :root {
        --ginfo-card-bg: #ffffff;
        --ginfo-border: #e2e8f0;
    }
    
    html[data-bs-theme="dark"] {
        --ginfo-card-bg: #0b1329;
        --ginfo-border: #1e293b;
    }

    .ginfo-container {
        background-color: var(--ginfo-card-bg) !important;
        border: 1px solid var(--ginfo-border) !important;
        border-radius: 20px;
    }

    .ginfo-nav-tab {
        border-radius: 12px;
        padding: 12px 20px;
        font-weight: 600;
        font-size: 0.88rem;
        color: #64748b;
        border: 1px solid transparent;
        transition: all 0.2s ease;
    }

    .ginfo-nav-tab.active {
        background-color: #1264f4 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 14px rgba(18, 100, 244, 0.3);
    }
</style>

<div class="container-fluid px-4 py-4" style="max-width: 100%;">

    <!-- Header Section -->
    <div class="ginfo-container mb-4 p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('tenant.rooms.index') }}" class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-arrow-left fs-5"></i>
                </a>
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 52px; height: 52px; background: rgba(18, 100, 244, 0.15); border: 1px solid rgba(18, 100, 244, 0.3);">
                    <i class="bi bi-info-circle-fill fs-3 text-primary"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-1 d-flex align-items-center gap-2">
                        Guest Information & Directory
                        <span class="badge bg-primary rounded-pill px-3 fs-6">Room {{ $room->room_number }}</span>
                    </h3>
                    <p class="text-muted small mb-0">
                        Configure Wi-Fi, instructions, facility manuals, contact numbers, and digital PDF documents for guests.
                    </p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-semibold d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#bulkApplyModal">
                    <i class="bi bi-copy fs-5 text-primary"></i> Copy / Bulk Apply to Other Rooms
                </button>
                <a href="{{ route('tenant.rooms.index') }}" class="btn btn-outline-secondary rounded-pill px-4 py-2 fw-semibold">
                    <i class="bi bi-x-circle me-1"></i> Back to Rooms List
                </a>
            </div>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4">
            <div class="d-flex align-items-center">
                <i class="bi bi-check-circle-fill me-2 fs-5 text-success"></i>
                <div><strong>Success!</strong> {{ session('success') }}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5 text-danger"></i>
                <div>
                    <strong>Please check form errors:</strong>
                    <ul class="mb-0 mt-1 small">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Main Navigation Tabs -->
    <ul class="nav nav-pills gap-2 mb-4" id="ginfoTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link ginfo-nav-tab active" id="wifi-tab" data-bs-toggle="tab" data-bs-target="#wifi-pane" type="button" role="tab">
                <i class="bi bi-wifi me-2"></i> 📶 Wi-Fi & Contacts
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link ginfo-nav-tab" id="rules-tab" data-bs-toggle="tab" data-bs-target="#rules-pane" type="button" role="tab">
                <i class="bi bi-book me-2"></i> 📖 Guide & Instructions
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link ginfo-nav-tab" id="equipment-tab" data-bs-toggle="tab" data-bs-target="#equipment-pane" type="button" role="tab">
                <i class="bi bi-tv me-2"></i> 📺 Equipment & Services
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link ginfo-nav-tab" id="documents-tab" data-bs-toggle="tab" data-bs-target="#documents-pane" type="button" role="tab">
                <i class="bi bi-file-earmark-pdf me-2"></i> 📁 PDF Manuals ({{ $room->documents->count() }})
            </button>
        </li>
    </ul>

    <!-- Single Form for Main Guest Info -->
    <form action="{{ route('tenant.rooms.guest-info.update', $room->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="tab-content" id="ginfoTabContent">
            
            <!-- TAB 1: Wi-Fi & Contacts -->
            <div class="tab-pane fade show active" id="wifi-pane" role="tabpanel">
                <div class="ginfo-container p-4 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2 text-primary">
                        <i class="bi bi-wifi fs-4"></i> Wi-Fi Access Information
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Wi-Fi Network Name (SSID)</label>
                            <input type="text" name="wifi_name" class="form-control rounded-3" value="{{ old('wifi_name', $info->wifi_name) }}" placeholder="e.g. Hotel_Guest_5G">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Wi-Fi Password</label>
                            <input type="text" name="wifi_password" class="form-control rounded-3" value="{{ old('wifi_password', $info->wifi_password) }}" placeholder="e.g. GuestPass2026!">
                        </div>
                    </div>
                </div>

                <div class="ginfo-container p-4 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2 text-info">
                        <i class="bi bi-telephone-fill fs-4"></i> Useful Service Contacts
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Reception Phone</label>
                            <input type="text" name="reception_phone" class="form-control rounded-3" value="{{ old('reception_phone', $info->reception_phone) }}" placeholder="e.g. 100 or +255...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Room Service Phone</label>
                            <input type="text" name="room_service_phone" class="form-control rounded-3" value="{{ old('room_service_phone', $info->room_service_phone) }}" placeholder="e.g. 101">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Housekeeping Phone</label>
                            <input type="text" name="housekeeping_phone" class="form-control rounded-3" value="{{ old('housekeeping_phone', $info->housekeeping_phone) }}" placeholder="e.g. 102">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-danger">Emergency Phone</label>
                            <input type="text" name="emergency_phone" class="form-control rounded-3 border-danger border-opacity-50" value="{{ old('emergency_phone', $info->emergency_phone) }}" placeholder="e.g. 911 / 112">
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: Guide & Instructions -->
            <div class="tab-pane fade" id="rules-pane" role="tabpanel">
                <div class="ginfo-container p-4 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2 text-success">
                        <i class="bi bi-journal-text fs-4"></i> Main Room Guide
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Guide Title</label>
                            <input type="text" name="guide_title" class="form-control rounded-3" value="{{ old('guide_title', $info->guide_title ?? 'Room ' . $room->room_number . ' Welcome Guide') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Upload Guide PDF (Optional)</label>
                            <input type="file" name="guide_pdf" class="form-control rounded-3" accept=".pdf">
                            @if($info->guide_pdf)
                                <div class="mt-2">
                                    <a href="{{ $info->guide_pdf_url }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill">
                                        <i class="bi bi-file-earmark-pdf me-1"></i> View Current PDF Guide
                                    </a>
                                </div>
                            @endif
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Welcome Description / Overview</label>
                            <textarea name="guide_description" class="form-control rounded-3" rows="3" placeholder="Welcome to Room {{ $room->room_number }}! Enjoy your stay with us...">{{ old('guide_description', $info->guide_description) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="ginfo-container p-4 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2 text-warning">
                        <i class="bi bi-shield-exclamation fs-4"></i> Instructions & House Rules
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Check-in Instructions</label>
                            <textarea name="check_in_instructions" class="form-control rounded-3" rows="3" placeholder="Check-in time is from 14:00 PM...">{{ old('check_in_instructions', $info->check_in_instructions) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Check-out Instructions</label>
                            <textarea name="check_out_instructions" class="form-control rounded-3" rows="3" placeholder="Please leave room key at reception before 11:00 AM...">{{ old('check_out_instructions', $info->check_out_instructions) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">House Rules</label>
                            <textarea name="house_rules" class="form-control rounded-3" rows="3" placeholder="No smoking inside the room. Quiet hours after 22:00 PM...">{{ old('house_rules', $info->house_rules) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-danger">Emergency Instructions</label>
                            <textarea name="emergency_instructions" class="form-control rounded-3 border-danger border-opacity-50" rows="3" placeholder="In case of fire, use the main stairwell exit...">{{ old('emergency_instructions', $info->emergency_instructions) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: Equipment & Services -->
            <div class="tab-pane fade" id="equipment-pane" role="tabpanel">
                <div class="ginfo-container p-4 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2 text-purple" style="color: #a855f7;">
                        <i class="bi bi-tv-fill fs-4"></i> Room Equipment Usage Instructions
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">📺 TV Instructions</label>
                            <textarea name="tv_instructions" class="form-control rounded-3" rows="3" placeholder="Turn on using red power button...">{{ old('tv_instructions', $info->tv_instructions) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">❄️ Air Conditioner (AC)</label>
                            <textarea name="ac_instructions" class="form-control rounded-3" rows="3" placeholder="Recommended temp is 22°C...">{{ old('ac_instructions', $info->ac_instructions) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">🔐 Safe Box Instructions</label>
                            <textarea name="safe_box_instructions" class="form-control rounded-3" rows="3" placeholder="Enter 4-digit code then press #...">{{ old('safe_box_instructions', $info->safe_box_instructions) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">🚿 Hot Water Instructions</label>
                            <textarea name="hot_water_instructions" class="form-control rounded-3" rows="3" placeholder="Turn handle left for hot water...">{{ old('hot_water_instructions', $info->hot_water_instructions) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">☎️ In-Room Telephone</label>
                            <textarea name="telephone_instructions" class="form-control rounded-3" rows="3" placeholder="Dial 0 for operator...">{{ old('telephone_instructions', $info->telephone_instructions) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="ginfo-container p-4 mb-4">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2 text-info">
                        <i class="bi bi-cup-hot-fill fs-4"></i> Hotel Services & Amenities Info
                    </h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">🍳 Breakfast Information</label>
                            <textarea name="breakfast_information" class="form-control rounded-3" rows="3" placeholder="Served at main restaurant 06:30 AM - 10:00 AM...">{{ old('breakfast_information', $info->breakfast_information) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">🍽 Restaurant Information</label>
                            <textarea name="restaurant_information" class="form-control rounded-3" rows="3" placeholder="Open daily until 23:00 PM...">{{ old('restaurant_information', $info->restaurant_information) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">🧺 Laundry Service</label>
                            <textarea name="laundry_information" class="form-control rounded-3" rows="3" placeholder="Same-day laundry available if collected before 09:00 AM...">{{ old('laundry_information', $info->laundry_information) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">🅿 Parking Information</label>
                            <textarea name="parking_information" class="form-control rounded-3" rows="3" placeholder="Free guest parking at basement level B1...">{{ old('parking_information', $info->parking_information) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 4: Digital Documents -->
            <div class="tab-pane fade" id="documents-pane" role="tabpanel">
                <div class="ginfo-container p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 d-flex align-items-center gap-2 text-primary">
                            <i class="bi bi-files fs-4"></i> Room Digital Documents (PDF Manuals, Menus, Rules)
                        </h5>
                        <button type="button" class="btn btn-primary rounded-pill px-4 py-2 fw-bold text-white" data-bs-toggle="modal" data-bs-target="#uploadDocModal">
                            <i class="bi bi-plus-lg me-1"></i> Upload New Document
                        </button>
                    </div>

                    @if($room->documents->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr class="text-secondary small text-uppercase" style="font-size: 0.75rem;">
                                        <th>Document Title</th>
                                        <th>Category Type</th>
                                        <th>Sort Order</th>
                                        <th>Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($room->documents as $doc)
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-white">{{ $doc->title }}</div>
                                                @if($doc->description)
                                                    <div class="small text-muted">{{ $doc->description }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-body border rounded-pill px-3 py-1 fw-semibold text-uppercase" style="font-size: 0.72rem;">
                                                    {{ str_replace('_', ' ', $doc->document_type) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-dark text-white rounded-pill px-3 py-1">{{ $doc->sort_order }}</span>
                                            </td>
                                            <td>
                                                @if($doc->is_visible)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-bold" style="font-size: 0.72rem;">Visible</span>
                                                @else
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fw-bold" style="font-size: 0.72rem;">Hidden</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <div class="d-flex align-items-center justify-content-end gap-2">
                                                    <a href="{{ $doc->file_url }}" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-semibold">
                                                        <i class="bi bi-eye"></i> View PDF
                                                    </a>
                                                    <form action="{{ route('tenant.rooms.documents.destroy', [$room->id, $doc->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete document {{ $doc->title }}?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle p-1.5" style="width: 34px; height: 34px;">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-file-earmark-pdf fs-1 opacity-25 d-block mb-3"></i>
                            <h6 class="fw-bold">No Room Documents Uploaded Yet</h6>
                            <p class="small mb-0">Upload TV Manuals, AC Guides, Restaurant Menus, or Emergency Guides for this room.</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        <!-- Sticky Save Footer -->
        <div class="ginfo-container p-3 d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="form-check form-switch ms-2">
                <input class="form-check-input" type="checkbox" name="is_active" id="isActiveSwitch" value="1" {{ old('is_active', $info->is_active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label fw-bold" for="isActiveSwitch">Enable Guest Directory for Room {{ $room->room_number }}</label>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="submit" class="btn btn-primary rounded-pill px-5 py-2.5 fw-bold shadow-sm text-white" style="background-color: #1264f4; border-color: #1264f4;">
                    <i class="bi bi-check-circle-fill me-1"></i> Save Room Directory Settings
                </button>
            </div>
        </div>
    </form>

</div>

<!-- Upload New Document Modal -->
<div class="modal fade" id="uploadDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-bottom p-3">
                <h5 class="modal-title fw-bold">Upload Room Document / Manual</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('tenant.rooms.documents.store', $room->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Document Title</label>
                        <input type="text" name="title" class="form-control rounded-3" placeholder="e.g. TV Instructions Guide" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Category / Type</label>
                        <select name="document_type" class="form-select rounded-3" required>
                            <option value="room_guide">Room Guide</option>
                            <option value="tv_manual">TV Manual</option>
                            <option value="ac_manual">AC Manual</option>
                            <option value="safe_manual">Safe Box Manual</option>
                            <option value="menu">Restaurant / Room Service Menu</option>
                            <option value="emergency">Emergency Guide</option>
                            <option value="rules">House Rules</option>
                            <option value="other" selected>Other Document</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select File (PDF, DOC, PNG, JPG)</label>
                        <input type="file" name="file" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description (Optional)</label>
                        <textarea name="description" class="form-control rounded-3" rows="2" placeholder="Brief note about this PDF guide..."></textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label fw-bold">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control rounded-3" value="0">
                        </div>
                        <div class="col-6 d-flex align-items-end mb-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_visible" value="1" checked id="docVisibleCheck">
                                <label class="form-check-label fw-bold small" for="docVisibleCheck">Visible to Guest</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold text-white">Upload Document</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Apply to Other Rooms Modal -->
<div class="modal fade" id="bulkApplyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-header border-bottom p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="bi bi-copy fs-4"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0">Copy Directory Info to Other Rooms</h5>
                        <small class="text-muted">Apply Room {{ $room->room_number }}'s Wi-Fi, instructions, contacts, and PDFs to multiple rooms in 1 click.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('tenant.rooms.guest-info.bulk-update') }}" method="POST">
                @csrf
                <input type="hidden" name="source_room_id" value="{{ $room->id }}">
                <input type="hidden" name="room_type_id" value="{{ $room->room_type_id }}">
                <input type="hidden" name="floor_id" value="{{ $room->floor_id }}">

                <div class="modal-body p-4">
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2">Select Target Rooms Mode:</label>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-check card p-3 border rounded-3 cursor-pointer">
                                    <input class="form-check-input" type="radio" name="target_mode" id="modeRoomType" value="room_type" checked onclick="toggleCustomRoomSelection(false)">
                                    <label class="form-check-label fw-bold w-100" for="modeRoomType">
                                        All {{ $room->roomType->name ?? 'Same Room Type' }} Rooms
                                        <div class="text-muted small fw-normal">Apply to all rooms of type "{{ $room->roomType->name ?? 'Standard' }}"</div>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check card p-3 border rounded-3 cursor-pointer">
                                    <input class="form-check-input" type="radio" name="target_mode" id="modeFloor" value="floor" onclick="toggleCustomRoomSelection(false)">
                                    <label class="form-check-label fw-bold w-100" for="modeFloor">
                                        All {{ $room->floorRelation->name ?? 'Same Floor' }} Rooms
                                        <div class="text-muted small fw-normal">Apply to all rooms located on {{ $room->floorRelation->name ?? 'this floor' }}</div>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check card p-3 border rounded-3 cursor-pointer">
                                    <input class="form-check-input" type="radio" name="target_mode" id="modeAll" value="all" onclick="toggleCustomRoomSelection(false)">
                                    <label class="form-check-label fw-bold w-100" for="modeAll">
                                        All Rooms in Hotel Branch
                                        <div class="text-muted small fw-normal">Apply globally to all physical rooms in this branch</div>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check card p-3 border rounded-3 cursor-pointer">
                                    <input class="form-check-input" type="radio" name="target_mode" id="modeSelected" value="selected" onclick="toggleCustomRoomSelection(true)">
                                    <label class="form-check-label fw-bold w-100" for="modeSelected">
                                        Select Specific Rooms
                                        <div class="text-muted small fw-normal">Hand-pick specific rooms using checkboxes</div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Custom Room Checklist (Hidden by default) -->
                    <div id="customRoomChecklist" class="mb-4 d-none">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-bold mb-0">Select Target Rooms:</label>
                            <button type="button" class="btn btn-sm btn-link text-decoration-none" onclick="toggleSelectAllRooms(true)">Select All</button>
                        </div>
                        <div class="border rounded-3 p-3 bg-body-tertiary" style="max-height: 220px; overflow-y: auto;">
                            <div class="row g-2">
                                @foreach($allRooms as $otherRoom)
                                    @if($otherRoom->id !== $room->id)
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input target-room-checkbox" type="checkbox" name="target_room_ids[]" value="{{ $otherRoom->id }}" id="chkRoom{{ $otherRoom->id }}">
                                                <label class="form-check-label small" for="chkRoom{{ $otherRoom->id }}">
                                                    Room <strong>{{ $otherRoom->room_number }}</strong> ({{ $otherRoom->roomType->name ?? 'Standard' }})
                                                </label>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Document Cloning Option -->
                    <div class="card p-3 border-info border-opacity-30 bg-info bg-opacity-10 rounded-3">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="clone_documents" value="1" checked id="cloneDocsCheck">
                            <label class="form-check-label fw-bold text-body" for="cloneDocsCheck">
                                📁 Copy Attached PDF Manuals & Documents Too
                                <div class="small text-muted fw-normal">Clones Room {{ $room->room_number }}'s PDF guides (TV manual, Menu, Emergency PDF) to target rooms.</div>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold text-white" style="background-color: #1264f4;">
                        <i class="bi bi-check-circle-fill me-1"></i> Apply Settings to Selected Rooms
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function toggleCustomRoomSelection(show) {
        const el = document.getElementById('customRoomChecklist');
        if (el) {
            if (show) el.classList.remove('d-none');
            else el.classList.add('d-none');
        }
    }

    function toggleSelectAllRooms(state) {
        document.querySelectorAll('.target-room-checkbox').forEach(chk => chk.checked = state);
    }
</script>
@endsection
