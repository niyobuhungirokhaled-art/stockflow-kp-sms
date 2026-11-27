@extends('layouts.business')

@section('title', 'Manage Tables')

@section('content')
<div class="container-fluid mt-5 pt-3">

<!-- Tabs Navigation -->
<ul class="nav nav-pills mb-4 gap-2" id="tableTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active rounded-pill px-4 fw-bold shadow-sm" id="floor-plan-tab" data-bs-toggle="pill" data-bs-target="#floor-plan" type="button" role="tab" aria-controls="floor-plan" aria-selected="true">
            <i class="ri-map-pin-line me-1"></i> Floor Plan
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-bold shadow-sm" id="directory-tab" data-bs-toggle="pill" data-bs-target="#directory" type="button" role="tab" aria-controls="directory" aria-selected="false">
            <i class="ri-layout-grid-line me-1"></i> Table Directory
        </button>
    </li>
</ul>

<div class="tab-content" id="tableTabsContent">
    <!-- TAB 1: FLOOR PLAN -->
    <div class="tab-pane fade show active" id="floor-plan" role="tabpanel" aria-labelledby="floor-plan-tab">
        <div class="row g-4">
            <!-- UPANDE WA KUSHOTO: Control Panel -->
            <div class="col-lg-4 col-md-5">
                <div class="card glass-card h-100 shadow-sm border-0">
                    <div class="card-header bg-transparent border-0 pt-4 pb-2 d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="fw-bold text-dark mb-0">Manage Floor Plan</h4>
                            <p class="text-muted small">Design your restaurant/bar layout.</p>
                        </div>
                        <button class="btn btn-soft-success btn-sm rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                            <i class="ri-file-excel-2-line me-1"></i> Import
                        </button>
                    </div>
                    <div class="card-body">
                        <!-- Fomu ya Kuongeza Meza -->
                        <div class="bg-soft-primary p-4 rounded-4 mb-4 border border-primary border-opacity-10">
                            <h6 class="fw-bold text-primary mb-3"><i class="ri-add-box-line me-1"></i> Add New Table</h6>
                            <form action="{{ route('tenant.tables.store') }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label text-dark fw-semibold small">Table Number / Name</label>
                                    <input type="text" name="table_number" class="form-control shadow-none" placeholder="e.g. VIP 1, T-5" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-dark fw-semibold small">Capacity (Seats)</label>
                                    <input type="number" name="capacity" class="form-control shadow-none" value="4" min="1" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label text-dark fw-semibold small">Shape</label>
                                    <select name="shape" class="form-select shadow-none" required>
                                        <option value="round">Round</option>
                                        <option value="square">Square</option>
                                        <option value="rectangle">Rectangle</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 fw-bold rounded-pill">
                                    Create Table
                                </button>
                            </form>
                        </div>

                        <!-- Orodha ya Meza na Status -->
                        <div>
                            <h6 class="fw-bold text-dark mb-3">Table Overview</h6>
                            <ul class="list-group list-group-flush border-0 rounded-4 overflow-hidden shadow-sm">
                                @forelse($tables as $table)
                                <li class="list-group-item d-flex justify-content-between align-items-center bg-white border-bottom p-3">
                                    <div>
                                        <span class="fw-bold text-dark fs-6">{{ $table->table_number }}</span> 
                                        <div class="text-muted small fw-semibold">{{ $table->capacity }} seats</div>
                                    </div>
                                    <div class="d-flex gap-2 align-items-center">
                                        <div class="d-flex flex-column gap-1">
                                            <form action="{{ route('tenant.tables.generate-qr', $table->id) }}" method="POST" class="d-inline m-0">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-icon {{ $table->qr_code_token ? 'btn-soft-primary' : 'btn-soft-secondary' }}" title="Generate/Reset QR">
                                                    <i class="ri-qr-code-line"></i>
                                                </button>
                                            </form>
                                            @if($table->qr_code_token)
                                                <button type="button" class="btn btn-sm btn-icon btn-soft-success" title="Print QR" onclick="showQrModal('{{ $table->table_number }}', '{{ env('STOREFRONT_URL', 'http://192.168.3.12:5173') . '/?b=' . base64_encode($table->branch_id) . '&table=' . urlencode($table->table_number) }}')">
                                                    <i class="ri-printer-line"></i>
                                                </button>
                                            @endif
                                        </div>

                                        <!-- Status Badge -->
                                        @if($table->status == 'available')
                                            <span class="badge bg-soft-success text-success rounded-pill px-3 py-2">Available</span>
                                        @elseif($table->status == 'occupied')
                                            <span class="badge bg-soft-danger text-danger rounded-pill px-3 py-2">Occupied</span>
                                        @else
                                            <span class="badge bg-soft-warning text-warning rounded-pill px-3 py-2">Reserved</span>
                                        @endif

                                        <!-- Actions Dropdown -->
                                        <div class="dropdown ms-2">
                                            <a href="#" class="text-secondary" id="dropdownMenuButton{{ $table->id }}" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="ri-more-2-fill fs-5"></i>
                                            </a>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3" aria-labelledby="dropdownMenuButton{{ $table->id }}">
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center" href="#" 
                                                       onclick="openEditModal({{ $table->id }}, '{{ $table->table_number }}', {{ $table->capacity }}, '{{ $table->shape ?? 'round' }}')">
                                                        <i class="ri-pencil-line me-2 text-primary"></i> Edit
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form action="{{ route('tenant.tables.destroy', $table->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this table?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item d-flex align-items-center text-danger">
                                                            <i class="ri-delete-bin-line me-2"></i> Delete
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </li>
                                @empty
                                <li class="list-group-item text-center text-muted py-4 bg-light">
                                    <i class="ri-restaurant-line fs-2 mb-2 d-block opacity-50"></i>
                                    No tables added yet.
                                </li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- UPANDE WA KULIA: The Canvas (Drag & Drop Area) -->
            <div class="col-lg-8 col-md-7">
                <div class="card glass-card h-100 shadow-sm border-0" id="floor-plan-canvas">
                    <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center p-4">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Visual Layout</h5>
                            <small class="text-muted">Drag and drop tables to arrange them.</small>
                        </div>
                        <button id="saveLayoutBtn" class="btn btn-dark rounded-pill px-4 shadow-sm d-none" style="transition: all 0.3s ease;">
                            <i class="ri-save-3-line me-1"></i> Save Layout
                        </button>
                    </div>
                    
                    <div class="card-body p-0">
                        <!-- Wrapper inayosogeza (Scrollable Container) -->
                        <div class="overflow-auto border-top" style="height: 75vh; cursor: crosshair;">
                            <!-- Eneo la Gridi kubwa zaidi -->
                            <div class="position-relative" 
                                 style="width: 2500px; height: 2500px; min-width: 100%; min-height: 100%; background-color: #f8fafc;" id="dropzone">
                                
                                <!-- Premium Architectural Grid Background -->
                                <div class="position-absolute w-100 h-100" style="
                                    background-image: 
                                      linear-gradient(#cbd5e1 2px, transparent 2px),
                                      linear-gradient(90deg, #cbd5e1 2px, transparent 2px),
                                      linear-gradient(#e2e8f0 1px, transparent 1px),
                                      linear-gradient(90deg, #e2e8f0 1px, transparent 1px);
                                    background-size: 100px 100px, 100px 100px, 20px 20px, 20px 20px;
                                    background-position: -2px -2px, -2px -2px, -1px -1px, -1px -1px;
                                    pointer-events: none;
                                    z-index: 0;
                                "></div>

                            @foreach($tables as $table)
                            @php
                                $shapeClass = 'rounded-circle';
                                $tableWidth = '85px';
                                $tableHeight = '85px';
                                if (($table->shape ?? 'round') == 'square') {
                                    $shapeClass = 'rounded-4';
                                } elseif (($table->shape ?? 'round') == 'rectangle') {
                                    $shapeClass = 'rounded-4';
                                    $tableWidth = '110px';
                                    $tableHeight = '70px';
                                }
                            @endphp
                            <!-- Kila Meza Inachorwa Hapa -->
                            @php
                                $statusBorder = match($table->current_status) {
                                    'available' => 'bg-white border border-success',
                                    'occupied' => 'bg-white border border-danger',
                                    'reserved' => 'bg-white border border-warning',
                                    'upcoming' => 'bg-white border border-primary', // Blue for partial booking
                                    default => 'bg-white border border-secondary'
                                };
                            @endphp
                            <div class="position-absolute cursor-move {{ $shapeClass }} shadow d-flex flex-column align-items-center justify-content-center draggable-table transition-transform {{ $statusBorder }}"
                                style="width: {{ $tableWidth }}; height: {{ $tableHeight }}; left: {{ $table->x_position }}px; top: {{ $table->y_position }}px; cursor: grab; border-width: 3px !important; box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;"
                                data-id="{{ $table->id }}"
                                data-number="{{ $table->table_number }}"
                                data-capacity="{{ $table->capacity }}"
                                data-shape="{{ $table->shape ?? 'round' }}"
                                data-reservations='{{ json_encode($table->reservations->map(function($r) { return ["id" => $r->id, "time" => \Carbon\Carbon::parse($r->reserved_from)->format("H:i")." - ".\Carbon\Carbon::parse($r->reserved_until)->format("H:i"), "customer" => $r->customer ? $r->customer->name : "Walk-in Guest", "guests" => $r->guests_count, "is_overdue" => $r->is_overdue]; })) }}'>
                                
                                <!-- Visual Chairs -->
                                <div class="position-absolute rounded-pill bg-secondary" style="width: 25px; height: 6px; top: -10px; opacity: 0.3;"></div>
                                <div class="position-absolute rounded-pill bg-secondary" style="width: 25px; height: 6px; bottom: -10px; opacity: 0.3;"></div>
                                <div class="position-absolute rounded-pill bg-secondary" style="width: 6px; height: 25px; left: -10px; opacity: 0.3;"></div>
                                <div class="position-absolute rounded-pill bg-secondary" style="width: 6px; height: 25px; right: -10px; opacity: 0.3;"></div>

                                <span class="fw-bold text-dark fs-5">{{ $table->table_number }}</span>
                                <span class="text-muted fw-semibold text-center" style="font-size: 0.60rem; line-height: 1.2;">
                                    @if($table->current_status == 'occupied' || $table->current_status == 'reserved')
                                        <div class="{{ $table->current_status == 'occupied' ? 'text-danger' : 'text-warning' }}">{{ $table->current_guests }} Pax</div>
                                        <div>{{ max(0, $table->capacity - $table->current_guests) }} Left</div>
                                    @elseif($table->current_status == 'upcoming')
                                        <div class="text-primary">Upcoming</div>
                                        <div>{{ $table->upcoming_guests }} Pax</div>
                                    @else
                                        <div class="text-success">Available</div>
                                        <div>{{ $table->capacity }} Seats</div>
                                    @endif
                                </span>
                                
                                @if($table->qr_code_token)
                                    <div class="position-absolute bg-primary rounded-circle d-flex align-items-center justify-content-center shadow" style="width: 22px; height: 22px; bottom: 0; right: 0; transform: translate(20%, 20%); border: 2px solid #fff; z-index: 2;">
                                        <i class="ri-qr-code-line text-white" style="font-size: 11px;" title="Has QR"></i>
                                    </div>
                                @endif
                                
                                @if($table->reservations && $table->reservations->count() > 0)
                                    <div class="position-absolute bg-warning rounded-circle d-flex align-items-center justify-content-center shadow" style="width: 22px; height: 22px; top: 0; right: 0; transform: translate(20%, -20%); border: 2px solid #fff; z-index: 2;" title="{{ $table->reservations->count() }} upcoming bookings today">
                                        <span class="text-white fw-bold" style="font-size: 10px;">{{ $table->reservations->count() }}</span>
                                    </div>
                                @endif

                                @if($table->pending_orders_count > 0)
                                    <div onclick="showPendingOrders(event, this, '{{ $table->table_number }}')" data-orders="{{ htmlspecialchars(json_encode($table->orders->map(function($o) { return ['id' => $o->id, 'order_number' => $o->order_number, 'total_amount' => $o->total_amount, 'time_ago' => $o->created_at->diffForHumans(), 'items' => $o->items->map(function($i) { return ['name' => $i->product->name ?? 'Item', 'qty' => $i->quantity, 'price' => $i->price]; })]; })), ENT_QUOTES, 'UTF-8') }}" class="position-absolute bg-danger rounded-circle d-flex align-items-center justify-content-center shadow" style="width: 24px; height: 24px; top: 0; left: 0; transform: translate(-30%, -30%); border: 2px solid #fff; z-index: 3; animation: pulse 1.5s infinite; cursor: pointer;" title="{{ $table->pending_orders_count }} pending orders ({{ number_format($table->pending_orders_total) }} TZS)">
                                        <span class="text-white fw-bold d-flex align-items-center gap-1" style="font-size: 11px;">
                                            <i class="ri-restaurant-2-line"></i> {{ $table->pending_orders_count }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                            @endforeach

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: TABLE DIRECTORY (GRID VIEW) -->
    <div class="tab-pane fade" id="directory" role="tabpanel" aria-labelledby="directory-tab">
        <form id="bulkDeleteForm" action="{{ route('tenant.tables.bulk-destroy') }}" method="POST">
            @csrf
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold text-dark mb-0">Table Directory</h4>
                    <p class="text-muted small">Detailed view of all your tables.</p>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" id="bulkDeleteBtn" class="btn btn-danger rounded-pill px-4 fw-bold shadow-sm d-none" onclick="return confirm('Are you sure you want to delete the selected tables?');">
                        <i class="ri-delete-bin-line me-1"></i> Delete Selected
                    </button>
                    <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm" onclick="document.getElementById('floor-plan-tab').click();">
                        <i class="ri-add-line me-1"></i> Add New Table
                    </button>
                </div>
            </div>

            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
                @forelse($tables as $table)
                <div class="col">
                    <div class="card glass-card h-100 border-0 shadow-sm position-relative overflow-hidden">
                        <!-- Bulk Select Checkbox -->
                        <div class="position-absolute top-0 end-0 p-3" style="z-index: 10;">
                            <div class="form-check">
                                <input class="form-check-input table-checkbox shadow-sm" type="checkbox" name="table_ids[]" value="{{ $table->id }}" style="transform: scale(1.3); cursor: pointer;">
                            </div>
                        </div>

                        <!-- Status Indicator Top Line -->
                        @php
                            $bgColor = match($table->current_status) {
                                'available' => '#10b981',
                                'occupied' => '#ef4444',
                                'reserved' => '#f59e0b',
                                'upcoming' => '#3b82f6',
                                default => '#6b7280'
                            };
                        @endphp
                        <div class="position-absolute top-0 start-0 w-100" style="height: 4px; background-color: {{ $bgColor }};"></div>
                    
                    <div class="card-body p-4 text-center mt-2">
                        <!-- Shape Icon -->
                        <div class="d-inline-flex justify-content-center align-items-center mb-3 text-secondary bg-light" 
                             style="width: 60px; height: 60px; border-radius: {{ ($table->shape ?? 'round') == 'round' ? '50%' : '15px' }}; border: 2px solid #e2e8f0;">
                            @if(($table->shape ?? 'round') == 'round')
                                <i class="ri-record-circle-line fs-2"></i>
                            @elseif(($table->shape ?? 'round') == 'square')
                                <i class="ri-checkbox-blank-line fs-2"></i>
                            @else
                                <i class="ri-rectangle-line fs-2"></i>
                            @endif
                        </div>

                        <h4 class="fw-bold text-dark mb-1">{{ $table->table_number }}</h4>
                        
                        <!-- Status Badge -->
                        <div class="mb-3">
                            @if($table->current_status == 'available')
                                <span class="badge bg-soft-success text-success rounded-pill px-3">Available</span>
                            @elseif($table->current_status == 'occupied')
                                <span class="badge bg-soft-danger text-danger rounded-pill px-3">Occupied</span>
                            @elseif($table->current_status == 'upcoming')
                                <span class="badge bg-soft-primary text-primary rounded-pill px-3">Partial Booking</span>
                            @else
                                <span class="badge bg-soft-warning text-warning rounded-pill px-3">Reserved</span>
                            @endif
                        </div>

                        <!-- Active Reservation Details -->
                        @if($table->reservations && $table->reservations->count() > 0)
                            <div class="bg-light rounded-3 p-2 mb-3 text-start small border border-warning border-opacity-25" style="max-height: 100px; overflow-y: auto;">
                                <div class="text-muted fw-bold mb-1" style="font-size: 0.7rem;">UPCOMING TODAY:</div>
                                @foreach($table->reservations as $activeRes)
                                    <div class="mb-1 border-bottom pb-1 {{ $activeRes->is_overdue ? 'opacity-75' : '' }}">
                                        <strong class="d-block text-dark"><i class="ri-user-line me-1"></i>{{ $activeRes->customer ? $activeRes->customer->name : 'Walk-in Guest' }} <span class="badge bg-secondary ms-1">{{ $activeRes->guests_count }} pax</span></strong>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-muted" style="font-size: 0.75rem;"><i class="ri-time-line me-1"></i>{{ \Carbon\Carbon::parse($activeRes->reserved_from)->format('H:i') }} - {{ \Carbon\Carbon::parse($activeRes->reserved_until)->format('H:i') }}</span>
                                            @if($activeRes->is_overdue)
                                                <span class="badge bg-danger" style="font-size: 0.6rem;">Overdue</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="d-flex justify-content-center gap-3 text-muted small mb-4">
                            <span><i class="ri-group-line me-1"></i> {{ $table->capacity }} Seats</span>
                            <span><i class="ri-shape-line me-1"></i> {{ ucfirst($table->shape ?? 'Round') }}</span>
                        </div>

                        <div class="d-flex justify-content-between gap-2">
                            <!-- QR Action -->
                            <div class="flex-grow-1 d-flex flex-column gap-1">
                                <form action="{{ route('tenant.tables.generate-qr', $table->id) }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm w-100 {{ $table->qr_code_token ? 'btn-soft-primary' : 'btn-light' }} fw-semibold rounded-pill">
                                        <i class="ri-qr-code-line me-1"></i> {{ $table->qr_code_token ? 'Reset QR' : 'Gen QR' }}
                                    </button>
                                </form>
                                @if($table->qr_code_token)
                                    <button type="button" class="btn btn-sm w-100 btn-success fw-semibold rounded-pill" onclick="showQrModal('{{ $table->table_number }}', '{{ env('STOREFRONT_URL', 'http://192.168.3.12:5173') . '/?b=' . base64_encode($table->branch_id) . '&table=' . urlencode($table->table_number) }}')">
                                        <i class="ri-printer-line me-1"></i> Print
                                    </button>
                                @endif
                            </div>

                            <!-- Edit Action -->
                            <button class="btn btn-sm btn-dark rounded-pill px-3" 
                                    onclick="openEditModal({{ $table->id }}, '{{ $table->table_number }}', {{ $table->capacity }}, '{{ $table->shape ?? 'round' }}')">
                                <i class="ri-pencil-line"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12 text-center py-5">
                <i class="ri-layout-grid-line text-muted mb-3" style="font-size: 3rem;"></i>
                <h5 class="fw-bold text-muted">No tables found.</h5>
                <p class="text-muted small">Import from Excel or add manually on the Floor Plan tab.</p>
            </div>
            @endforelse
            </div>
        </form>
    </div>
</div>
</div>

@push('modals')
<!-- Edit Table Modal -->
<div class="modal fade" id="editTableModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-light border-0">
                <h5 class="modal-title fw-bold text-dark"><i class="ri-edit-2-line me-2 text-primary"></i>Edit Table</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editTableForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-dark fw-semibold small">Table Number / Name</label>
                        <input type="text" name="table_number" id="edit_table_number" class="form-control shadow-none" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-dark fw-semibold small">Capacity (Seats)</label>
                        <input type="number" name="capacity" id="edit_capacity" class="form-control shadow-none" min="1" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label text-dark fw-semibold small">Shape</label>
                        <select name="shape" id="edit_shape" class="form-select shadow-none" required>
                            <option value="round">Round</option>
                            <option value="square">Square</option>
                            <option value="rectangle">Rectangle</option>
                        </select>
                    </div>

                    <!-- Upcoming Reservations Section -->
                    <div class="mt-4 pt-3 border-top d-none" id="edit_reservations_container">
                        <label class="form-label text-dark fw-semibold small mb-2"><i class="ri-calendar-event-line text-warning me-1"></i> Upcoming Reservations Today</label>
                        <div id="edit_reservations_list" class="bg-light rounded-3 p-3 border border-warning border-opacity-25" style="max-height: 150px; overflow-y: auto;">
                            <!-- Populated via JS -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 d-flex justify-content-between">
                    <div>
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold" onclick="submitDeleteForm()">
                            <i class="ri-delete-bin-line me-1"></i> Delete
                        </button>
                    </div>
                    <div>
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Update Table</button>
                    </div>
                </div>
            </form>
            
            <!-- Hidden Delete Form -->
            <form id="deleteTableForm" method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</div>

<!-- Import Excel Modal -->
<div class="modal fade" id="importExcelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-light border-0">
                <h5 class="modal-title fw-bold text-dark"><i class="ri-file-excel-2-fill me-2 text-success"></i>Import Tables</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('tenant.tables.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4 text-center">
                    <div class="mb-4">
                        <div class="p-4 bg-soft-success rounded-circle d-inline-flex mb-3">
                            <i class="ri-upload-cloud-2-line text-success" style="font-size: 2.5rem;"></i>
                        </div>
                        <h6 class="fw-bold text-dark">Upload your Excel or CSV file</h6>
                        <p class="text-muted small mb-2">Ensure your file has <code>table_number</code>, <code>capacity</code>, and <code>shape</code> columns.</p>
                        
                        <a href="{{ route('tenant.tables.template') }}" class="btn btn-sm btn-outline-success rounded-pill fw-bold">
                            <i class="ri-download-cloud-2-line me-1"></i> Download Template
                        </a>
                    </div>
                    
                    <div class="mb-3 text-start">
                        <label for="excelFile" class="form-label fw-semibold small text-dark">Select File</label>
                        <input type="file" name="file" id="excelFile" class="form-control form-control-lg shadow-none fs-6" accept=".xlsx, .xls, .csv" required>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                        <i class="ri-upload-2-line me-1"></i> Upload & Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush

<!-- Print QR Modal -->
<div class="modal fade" id="printQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden text-center">
            <div class="modal-header bg-light border-0">
                <h5 class="modal-title fw-bold text-dark w-100" id="qrModalTitle">Table QR Code</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="printQrArea">
                <h4 class="fw-bold mb-3 text-dark" id="qrTableNameDisplay">Table</h4>
                <div class="bg-white p-2 d-inline-block rounded-3 border mb-3">
                    <img id="qrCodeImage" src="" alt="QR Code" class="img-fluid" style="width: 200px; height: 200px;">
                </div>
                <p class="small text-muted mb-0">Scan to order from this table</p>
                <div class="mt-2 text-primary fw-semibold" style="font-size: 0.8rem;">Powered by StockFlow</div>
            </div>
            <div class="modal-footer bg-light border-0 justify-content-center">
                <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold" onclick="printQr()">
                    <i class="ri-printer-fill me-1"></i> Print
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Pending Orders Modal -->
<div class="modal fade" id="pendingOrdersModal" tabindex="-1" aria-labelledby="pendingOrdersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-danger text-white border-0" style="border-radius: 16px 16px 0 0;">
                <h5 class="modal-title fw-bold" id="pendingOrdersModalLabel">
                    <i class="ri-restaurant-2-line me-2"></i> Pending Orders: <span id="poTableName"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div id="pendingOrdersList" class="list-group list-group-flush rounded-bottom">
                    <!-- Orders will be injected here via JS -->
                </div>
            </div>
            <div class="modal-footer border-0 bg-light rounded-bottom" style="border-radius: 0 0 16px 16px;">
                <button type="button" class="btn btn-secondary rounded-pill fw-bold px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Hidden form for Quick Cancel/No-Show to avoid nested forms -->
<form id="quickCancelResForm" method="POST" class="d-none">
    @csrf
    @method('PATCH')
    <input type="hidden" name="status" value="no_show">
</form>

@push('scripts')
<script>
    function showQrModal(tableName, url) {
        document.getElementById('qrModalTitle').innerText = 'QR: ' + tableName;
        document.getElementById('qrTableNameDisplay').innerText = tableName;
        document.getElementById('qrCodeImage').src = 'https://api.qrserver.com/v1/create-qr-code/?size=500x500&margin=15&ecc=H&format=png&data=' + encodeURIComponent(url);
        var modal = new bootstrap.Modal(document.getElementById('printQrModal'));
        modal.show();
    }

    function printQr() {
        var printContents = document.getElementById('printQrArea').innerHTML;
        var originalContents = document.body.innerHTML;

        document.body.innerHTML = '<div style="text-align:center; padding: 50px;">' + printContents + '</div>';
        window.print();
        document.body.innerHTML = originalContents;
        window.location.reload();
    }

    function showPendingOrders(event, element, tableName) {
        event.stopPropagation(); // Prevent opening the table edit modal
        
        document.getElementById('poTableName').innerText = tableName;
        const ordersList = document.getElementById('pendingOrdersList');
        ordersList.innerHTML = '';
        
        const ordersJson = element.getAttribute('data-orders');

        try {
            const orders = JSON.parse(ordersJson);
            
            if (orders.length === 0) {
                ordersList.innerHTML = '<div class="p-4 text-center text-muted">No pending orders found.</div>';
            } else {
                orders.forEach(order => {
                    let itemsHtml = '';
                    order.items.forEach(item => {
                        itemsHtml += `<div class="d-flex justify-content-between text-muted" style="font-size: 0.85rem;">
                            <span>${item.qty}x ${item.name}</span>
                            <span>TZS ${new Intl.NumberFormat().format(item.price * item.qty)}</span>
                        </div>`;
                    });

                    ordersList.innerHTML += `
                        <div class="list-group-item p-4 border-bottom">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-danger rounded-pill px-3 py-2 fw-bold">#${order.order_number}</span>
                                <span class="text-secondary fw-semibold" style="font-size: 0.85rem;">
                                    <i class="ri-time-line"></i> Requested ${order.time_ago}
                                </span>
                            </div>
                            <div class="mb-3">
                                ${itemsHtml}
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                <span class="fw-bold text-dark">Total:</span>
                                <span class="fw-bold fs-5 text-dark">TZS ${new Intl.NumberFormat().format(order.total_amount)}</span>
                            </div>
                            <div class="mt-3 text-end">
                                <a href="/tenant/orders" class="btn btn-sm btn-outline-danger rounded-pill fw-bold px-3">Manage Order</a>
                            </div>
                        </div>
                    `;
                });
            }
        } catch (e) {
            ordersList.innerHTML = '<div class="p-4 text-center text-danger">Error loading orders.</div>';
        }

        var modal = new bootstrap.Modal(document.getElementById('pendingOrdersModal'));
        modal.show();
    }

    function openEditModal(id, number, capacity, shape, reservationsJson) {
        document.getElementById('edit_table_number').value = number;
        document.getElementById('edit_capacity').value = capacity;
        document.getElementById('edit_shape').value = shape;
        document.getElementById('editTableForm').action = `/tenant/tables/${id}`;
        document.getElementById('deleteTableForm').action = `/tenant/tables/${id}`;

        // Handle reservations
        const resContainer = document.getElementById('edit_reservations_container');
        const resList = document.getElementById('edit_reservations_list');
        
        try {
            const reservations = JSON.parse(reservationsJson || '[]');
            if(reservations.length > 0) {
                resContainer.classList.remove('d-none');
                resList.innerHTML = reservations.map(r => `
                    <div class="mb-3 border-bottom pb-2 last-border-0 ${r.is_overdue ? 'border-danger' : ''}">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong class="d-block text-dark small"><i class="ri-user-line me-1"></i>${r.customer} <span class="badge bg-secondary ms-1">${r.guests} pax</span></strong>
                                <span class="text-muted" style="font-size: 0.75rem;"><i class="ri-time-line me-1"></i>${r.time}</span>
                                ${r.is_overdue ? '<div class="text-danger mt-1" style="font-size: 0.7rem;"><i class="ri-alarm-warning-line me-1"></i>Grace period exceeded or expired!</div>' : ''}
                            </div>
                            ${r.is_overdue ? `
                            <button type="button" class="btn btn-sm btn-danger rounded-pill px-2" style="font-size: 0.7rem;" onclick="if(confirm('Mark as No Show and free up this table?')) { const f = document.getElementById('quickCancelResForm'); f.action = '/tenant/reservations/${r.id}/status'; f.submit(); }">Free Table</button>
                            ` : ''}
                        </div>
                    </div>
                `).join('');
            } else {
                resContainer.classList.add('d-none');
                resList.innerHTML = '';
            }
        } catch(e) {
            resContainer.classList.add('d-none');
        }

        var modal = new bootstrap.Modal(document.getElementById('editTableModal'));
        modal.show();
    }

    function submitDeleteForm() {
        if(confirm('Are you sure you want to delete this table?')) {
            document.getElementById('deleteTableForm').submit();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Bulk Delete Logic
        const checkboxes = document.querySelectorAll('.table-checkbox');
        const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');

        checkboxes.forEach(cb => {
            cb.addEventListener('change', () => {
                const checked = document.querySelectorAll('.table-checkbox:checked').length;
                if(checked > 0) {
                    bulkDeleteBtn.classList.remove('d-none');
                } else {
                    bulkDeleteBtn.classList.add('d-none');
                }
            });
        });

        // Floor Plan Logic
        const tables = document.querySelectorAll('.draggable-table');
        const dropzone = document.getElementById('dropzone');
        const saveBtn = document.getElementById('saveLayoutBtn');
        let updatedPositions = [];

        tables.forEach(table => {
            let isDragging = false;
            let startX, startY, initialX, initialY, clickStartX, clickStartY;

            table.addEventListener('mousedown', (e) => {
                isDragging = true;
                table.style.cursor = 'grabbing';
                table.classList.add('shadow-lg');
                table.style.transform = 'scale(1.05)';
                startX = e.clientX;
                startY = e.clientY;
                clickStartX = e.clientX;
                clickStartY = e.clientY;
                initialX = table.offsetLeft;
                initialY = table.offsetTop;
                table.style.zIndex = 1000; // Iwe juu ya zote wakati inavutwa
            });

            document.addEventListener('mousemove', (e) => {
                if (!isDragging) return;
                e.preventDefault();
                
                const dx = e.clientX - startX;
                const dy = e.clientY - startY;
                
                let newX = initialX + dx;
                let newY = initialY + dy;
                
                // Mipaka ya kutokuzidi nje ya Canvas
                const maxX = dropzone.clientWidth - table.clientWidth;
                const maxY = dropzone.clientHeight - table.clientHeight;
                
                newX = Math.max(0, Math.min(newX, maxX));
                newY = Math.max(0, Math.min(newY, maxY));
                
                table.style.left = `${newX}px`;
                table.style.top = `${newY}px`;
                
                saveBtn.classList.remove('d-none'); // Onyesha kitufe cha kusave
            });



            document.addEventListener('mouseup', (e) => {
                if (isDragging) {
                    isDragging = false;
                    table.style.cursor = 'grab';
                    table.classList.remove('shadow-lg');
                    table.style.transform = 'scale(1)';
                    table.style.zIndex = 1;
                    // Detect if it was just a click (minimal movement)
                    if (e && Math.abs(e.clientX - clickStartX) < 5 && Math.abs(e.clientY - clickStartY) < 5) {
                        const id = table.getAttribute('data-id');
                        const number = table.getAttribute('data-number');
                        const capacity = table.getAttribute('data-capacity');
                        const shape = table.getAttribute('data-shape');
                        const res = table.getAttribute('data-reservations');
                        openEditModal(id, number, capacity, shape, res);
                    }
                    
                    // Hifadhi positions mpya kwenye Array
                    const id = table.getAttribute('data-id');
                    const x = parseFloat(table.style.left);
                    const y = parseFloat(table.style.top);
                    
                    // Ondoa entry ya zamani kama ipo, kisha weka mpya
                    updatedPositions = updatedPositions.filter(p => p.id !== id);
                    updatedPositions.push({ id, x_position: x, y_position: y });
                }
            });
        });

        // Tuma API Call kusave kwenye Database
        if(saveBtn) {
            saveBtn.addEventListener('click', () => {
                const originalText = saveBtn.innerHTML;
                saveBtn.innerHTML = '<i class="spinner-border spinner-border-sm me-1"></i> Saving...';
                saveBtn.disabled = true;
                
                fetch('{{ route("tenant.tables.update-layout") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ positions: updatedPositions })
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        saveBtn.classList.add('d-none');
                        updatedPositions = [];
                        
                        // Notify if supported
                        if (typeof $.notify === 'function') {
                            $.notify(data.message, "success");
                        } else {
                            alert(data.message);
                        }
                    }
                })
                .catch(error => {
                    console.error('Error saving layout:', error);
                    alert('Error saving layout.');
                })
                .finally(() => {
                    saveBtn.innerHTML = originalText;
                    saveBtn.disabled = false;
                });
            });
        }
    });
</script>

<style>
@keyframes pulse {
    0% {
        transform: translate(-30%, -30%) scale(0.95);
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
    }
    70% {
        transform: translate(-30%, -30%) scale(1);
        box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
    }
    100% {
        transform: translate(-30%, -30%) scale(0.95);
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
    }
}
    .draggable-table {
        user-select: none;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
</style>
@endpush
@endsection
