@extends('layouts.business')

@section('title', 'Manage Events')

@section('content')
<div class="container-fluid mt-5 pt-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0">Events & Special Occasions</h3>
            <p class="text-muted small">Manage upcoming events and see table bookings tied to them.</p>
        </div>
        <div>
            <button class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#createEventModal">
                <i class="ri-add-line me-1"></i> Create Event
            </button>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row mb-4 g-3">
        <div class="col-md-4">
            <div class="card bg-primary text-white shadow-sm border-0 glass-card">
                <div class="card-body d-flex align-items-center">
                    <div class="bg-white bg-opacity-25 rounded-circle p-3 me-3">
                        <i class="ri-calendar-check-line fs-3"></i>
                    </div>
                    <div>
                        <h6 class="card-title fw-semibold mb-1">Upcoming Events</h6>
                        <h3 class="mb-0 fw-bold">{{ $upcomingEvents->count() }}</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white shadow-sm border-0 glass-card">
                <div class="card-body d-flex align-items-center">
                    <div class="bg-white bg-opacity-25 rounded-circle p-3 me-3">
                        <i class="ri-group-line fs-3"></i>
                    </div>
                    <div>
                        <h6 class="card-title fw-semibold mb-1">Total Guests Booked</h6>
                        <h3 class="mb-0 fw-bold">{{ $upcomingEvents->sum(function($e) { return $e->reservations->sum('guests_count'); }) }}</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-pills mb-4 gap-2" id="eventTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active rounded-pill px-4 fw-semibold" id="upcoming-tab" data-bs-toggle="pill" data-bs-target="#upcoming" type="button" role="tab">
                <i class="ri-calendar-todo-fill me-1"></i> Upcoming
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-pill px-4 fw-semibold text-muted bg-white border" id="past-tab" data-bs-toggle="pill" data-bs-target="#past" type="button" role="tab">
                <i class="ri-history-line me-1"></i> Past Events
            </button>
        </li>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content" id="eventTabsContent">
        <!-- Upcoming Tab -->
        <div class="tab-pane fade show active" id="upcoming" role="tabpanel">
            @if($upcomingEvents->isEmpty())
                <div class="text-center py-5">
                    <i class="ri-calendar-event-line fs-1 text-muted opacity-25 d-block mb-3"></i>
                    <h5 class="text-secondary fw-bold">No Upcoming Events</h5>
                    <p class="text-muted">You don't have any events scheduled yet.</p>
                </div>
            @else
                <div class="row g-4">
                    @foreach($upcomingEvents as $event)
                        <div class="col-md-6 col-lg-4">
                            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden position-relative hover-lift">
                                <!-- Banner -->
                                @if($event->banner_image)
                                    <div style="height: 160px; background-image: url('{{ Storage::url($event->banner_image) }}'); background-size: cover; background-position: center;"></div>
                                @else
                                    <div style="height: 160px; background: linear-gradient(135deg, #3b82f6, #8b5cf6);" class="d-flex align-items-center justify-content-center">
                                        <i class="ri-vip-crown-line text-white opacity-50" style="font-size: 4rem;"></i>
                                    </div>
                                @endif
                                
                                <!-- Date Badge -->
                                <div class="position-absolute bg-white shadow-sm rounded-3 text-center px-3 py-2" style="top: 15px; left: 15px;">
                                    <div class="text-danger fw-bold fs-5" style="line-height: 1;">{{ \Carbon\Carbon::parse($event->start_time)->format('d') }}</div>
                                    <div class="text-uppercase fw-semibold" style="font-size: 0.7rem;">{{ \Carbon\Carbon::parse($event->start_time)->format('M') }}</div>
                                </div>

                                <!-- Action Dropdown -->
                                <div class="dropdown position-absolute" style="top: 15px; right: 15px;">
                                    <button class="btn btn-sm btn-light rounded-circle shadow-sm" type="button" data-bs-toggle="dropdown" style="width: 32px; height: 32px;">
                                        <i class="ri-more-2-fill"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                                        <li>
                                            <a class="dropdown-item py-2 fw-semibold" href="#" onclick="openEditModal({{ $event->toJson() }})">
                                                <i class="ri-pencil-line me-2 text-primary"></i> Edit Event
                                            </a>
                                        </li>
                                        <li>
                                            <form action="{{ route('tenant.events.destroy', $event->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this event?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="dropdown-item py-2 fw-semibold text-danger">
                                                    <i class="ri-delete-bin-line me-2"></i> Delete Event
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>

                                <div class="card-body pt-4">
                                    <h5 class="card-title fw-bold text-dark mb-1">{{ $event->title }}</h5>
                                    <p class="text-muted small mb-3">
                                        <i class="ri-time-line me-1"></i> 
                                        {{ \Carbon\Carbon::parse($event->start_time)->format('h:i A') }} - 
                                        {{ \Carbon\Carbon::parse($event->end_time)->format('h:i A') }}
                                    </p>
                                    
                                    @if($event->description)
                                        <p class="text-secondary small text-truncate-2 mb-3" style="min-height: 40px;">{{ $event->description }}</p>
                                    @endif
                                </div>
                                
                                <div class="card-footer bg-white border-top p-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="text-primary fw-bold">
                                            <i class="ri-bookmark-3-line me-1"></i> {{ $event->reservations->count() }} Bookings
                                        </div>
                                        <div class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                                            <i class="ri-group-line me-1"></i> {{ $event->reservations->sum('guests_count') }} Pax Expected
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Past Tab -->
        <div class="tab-pane fade" id="past" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Event</th>
                                    <th>Date & Time</th>
                                    <th>Total Bookings</th>
                                    <th>Total Guests</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pastEvents as $event)
                                    <tr>
                                        <td class="ps-4 fw-semibold text-dark">{{ $event->title }}</td>
                                        <td>
                                            {{ \Carbon\Carbon::parse($event->start_time)->format('d M Y') }}<br>
                                            <small class="text-muted">{{ \Carbon\Carbon::parse($event->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($event->end_time)->format('H:i') }}</small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border">{{ $event->reservations->count() }}</span></td>
                                        <td><span class="badge bg-secondary">{{ $event->reservations->sum('guests_count') }} Pax</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No past events.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($pastEvents->hasPages())
                    <div class="card-footer bg-white border-top py-3">
                        {{ $pastEvents->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Create Event Modal -->
<div class="modal fade" id="createEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="createEventForm" action="{{ route('tenant.events.store') }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow rounded-4">
            @csrf
            <div class="modal-header border-bottom px-4 pt-4">
                <div>
                    <h5 class="modal-title fw-bold text-dark">Create Event</h5>
                    <p class="text-muted small mb-0">Add a new event or special occasion.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold text-secondary small">Event Title *</label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g., Live Jazz Friday">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-secondary small">Start Date & Time *</label>
                        <input type="datetime-local" name="start_time" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-secondary small">End Date & Time *</label>
                        <input type="datetime-local" name="end_time" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-secondary small">Banner Image (Optional)</label>
                    <input type="file" name="banner_image" class="form-control" accept="image/*">
                    <div class="form-text">Recommended size: 800x400px.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-secondary small">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Details about the event..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3 bg-light rounded-bottom-4">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4">Create Event</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Event Modal -->
<div class="modal fade" id="editEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editEventForm" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow rounded-4">
            @csrf @method('PUT')
            <div class="modal-header border-bottom px-4 pt-4">
                <div>
                    <h5 class="modal-title fw-bold text-dark">Edit Event</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold text-secondary small">Event Title *</label>
                    <input type="text" name="title" id="edit_title" class="form-control" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-secondary small">Start Date & Time *</label>
                        <input type="datetime-local" name="start_time" id="edit_start_time" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-secondary small">End Date & Time *</label>
                        <input type="datetime-local" name="end_time" id="edit_end_time" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-secondary small">Update Banner Image</label>
                    <input type="file" name="banner_image" class="form-control" accept="image/*">
                    <div class="form-text">Leave blank to keep current image.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-secondary small">Description</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3 bg-light rounded-bottom-4">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4">Update Event</button>
            </div>
        </form>
    </div>
</div>

<style>
.hover-lift { transition: transform 0.2s ease, box-shadow 0.2s ease; }
.hover-lift:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important; }
.text-truncate-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
</style>

@push('scripts')
<script>
    function openEditModal(event) {
        document.getElementById('editEventForm').action = '/tenant/events/' + event.id;
        document.getElementById('edit_title').value = event.title;
        // Format datetime for input type="datetime-local" (YYYY-MM-DDThh:mm)
        document.getElementById('edit_start_time').value = event.start_time.slice(0, 16);
        document.getElementById('edit_end_time').value = event.end_time.slice(0, 16);
        document.getElementById('edit_description').value = event.description || '';
        
        new bootstrap.Modal(document.getElementById('editEventModal')).show();
    }

    // Smart Image Compressor
    async function compressImage(file, maxWidth = 1200) {
        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = (event) => {
                const img = new Image();
                img.src = event.target.result;
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    let width = img.width;
                    let height = img.height;
                    
                    if (width > maxWidth) {
                        height = Math.round((height * maxWidth) / width);
                        width = maxWidth;
                    }
                    
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);
                    
                    canvas.toBlob((blob) => {
                        resolve(new File([blob], file.name.replace(/\.[^/.]+$/, "") + ".jpg", {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        }));
                    }, 'image/jpeg', 0.8);
                };
            };
        });
    }

    async function handleFormSubmit(e) {
        const fileInput = this.querySelector('input[type="file"]');
        if (fileInput && fileInput.files.length > 0) {
            e.preventDefault();
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Optimizing...';
            submitBtn.disabled = true;

            try {
                const compressedFile = await compressImage(fileInput.files[0]);
                const dt = new DataTransfer();
                dt.items.add(compressedFile);
                fileInput.files = dt.files;
                this.submit();
            } catch (error) {
                console.error('Compression failed', error);
                this.submit(); // Submit original if compression fails
            }
        }
    }

    document.getElementById('createEventForm').addEventListener('submit', handleFormSubmit);
    document.getElementById('editEventForm').addEventListener('submit', handleFormSubmit);
</script>
@endpush
@endsection
