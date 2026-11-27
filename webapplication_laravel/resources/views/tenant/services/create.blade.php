@extends('layouts.business')

@section('title', __('messages.add_service'))

@section('content')
@php
    $user = auth()->user();
    $bizCategoryText = strtolower(($user?->business?->category?->slug ?? '') . ' ' . ($user?->business?->category?->name ?? '') . ' ' . ($user?->business?->name ?? ''));
    $isSwahili = app()->getLocale() === 'sw';

    $defaultServiceExample = $isSwahili 
        ? 'mfano: Ufungaji, Matengenezo, Ushauri' 
        : 'e.g. Installation, Maintenance, Consultation';

    if (str_contains($bizCategoryText, 'auto') || str_contains($bizCategoryText, 'garage') || str_contains($bizCategoryText, 'car') || str_contains($bizCategoryText, 'motor') || str_contains($bizCategoryText, 'spare')) {
        $defaultServiceExample = $isSwahili 
            ? 'mfano: Kubadili Oil ya Injini, Wheel Alignment, Kurekebisha Breki'
            : 'e.g. Engine Oil Change, Wheel Alignment, Brake Repair';
    } elseif (str_contains($bizCategoryText, 'electr') || str_contains($bizCategoryText, 'phone') || str_contains($bizCategoryText, 'computer') || str_contains($bizCategoryText, 'it') || str_contains($bizCategoryText, 'tech')) {
        $defaultServiceExample = $isSwahili
            ? 'mfano: Kubadili Kioo cha Simu, Kufunga Programu, Matengenezo ya Kompyuta'
            : 'e.g. Screen Replacement, Software Installation, Diagnostics';
    } elseif (str_contains($bizCategoryText, 'clean') || str_contains($bizCategoryText, 'laundry') || str_contains($bizCategoryText, 'wash')) {
        $defaultServiceExample = $isSwahili
            ? 'mfano: Dobi/Kufua Nguo, Usafi wa Ndani, Usafi wa Zulia'
            : 'e.g. Dry Cleaning, Deep Cleaning, Express Wash';
    } elseif (str_contains($bizCategoryText, 'clinic') || str_contains($bizCategoryText, 'med') || str_contains($bizCategoryText, 'health') || str_contains($bizCategoryText, 'pharm') || str_contains($bizCategoryText, 'dental')) {
        $defaultServiceExample = $isSwahili
            ? 'mfano: Ushauri wa Daktari, Vipimo vya Maabara, Usafi wa Meno'
            : 'e.g. General Consultation, Lab Checkup, Dental Cleaning';
    } elseif (str_contains($bizCategoryText, 'salon') || str_contains($bizCategoryText, 'barber') || str_contains($bizCategoryText, 'beauty') || str_contains($bizCategoryText, 'hair')) {
        $defaultServiceExample = $isSwahili
            ? 'mfano: Kunyoa & Styling, Kusuka Nywele, Usafi wa Uso (Facial)'
            : 'e.g. Haircut & Styling, Braiding, Facial Treatment';
    } elseif (str_contains($bizCategoryText, 'hotel') || str_contains($bizCategoryText, 'lodge') || str_contains($bizCategoryText, 'bar') || str_contains($bizCategoryText, 'restaur')) {
        $defaultServiceExample = $isSwahili
            ? 'mfano: Kuandaa Ukumbi, Huduma ya Chumba, Usafiri wa Uwanja wa Ndege'
            : 'e.g. Event Hosting, Room Laundry, Airport Pickup';
    } elseif (str_contains($bizCategoryText, 'print') || str_contains($bizCategoryText, 'station') || str_contains($bizCategoryText, 'studio') || str_contains($bizCategoryText, 'photo')) {
        $defaultServiceExample = $isSwahili
            ? 'mfano: Kuchapa Mabango, Kufunga Vitabu (Binding), Upigaji Picha'
            : 'e.g. Banner Printing, Document Binding, Photography';
    } elseif (str_contains($bizCategoryText, 'hardw') || str_contains($bizCategoryText, 'construct') || str_contains($bizCategoryText, 'plumb')) {
        $defaultServiceExample = $isSwahili
            ? 'mfano: Matengenezo ya Mabomba, Kufunga Mifumo ya Umeme, Ukaguzi'
            : 'e.g. Plumbing Repair, Electrical Wiring, Site Inspection';
    }
@endphp

@push('styles')
<style>
    html[data-bs-theme="dark"] .sf-pricing-box {
        background: #0e172e !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] #serviceMarginBadge {
        background: #152243 !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .modal-content {
        background: #0e172e;
        color: #f8fafc;
    }
</style>
@endpush

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4 d-flex align-items-center gap-2" role="alert">
    <i class="bi bi-check-circle-fill fs-5"></i>
    <div>{{ session('success') }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4 d-flex align-items-center gap-2" role="alert">
    <i class="bi bi-exclamation-circle-fill fs-5"></i>
    <div>{{ session('error') }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.add_new_service') }}</h3>
            <p class="text-muted small mb-0">{{ __('messages.define_new_service_help') }}</p>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <button type="button" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#importModal" style="font-size: 0.85rem; border-radius: 8px;">
                <i class="bi bi-upload text-primary"></i>
                <span>{{ __('messages.import') }}</span>
            </button>
            <a href="{{ route('tenant.services.export.excel') }}" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold" style="font-size: 0.85rem; border-radius: 8px;">
                <i class="bi bi-file-earmark-excel text-success"></i>
                <span>{{ __('messages.export_excel') }}</span>
            </a>
            <a href="{{ route('tenant.services.export.pdf') }}" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold" style="font-size: 0.85rem; border-radius: 8px;">
                <i class="bi bi-file-earmark-pdf text-danger"></i>
                <span>{{ __('messages.export_pdf') }}</span>
            </a>
            <a href="{{ route('tenant.services.index') }}" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold" style="font-size: 0.85rem; border-radius: 8px;">
                <i class="bi bi-arrow-left"></i>
                <span>{{ __('messages.back') }}</span>
            </a>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body p-4">
        <form action="{{ route('tenant.services.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="row">
                <div class="{{ $branches->count() === 1 ? 'col-md-12' : 'col-md-6' }} mb-3">
                    <label for="service_category_id" class="form-label fw-bold">{{ __('messages.category') }} <span class="text-danger">*</span></label>
                    <select name="service_category_id" id="service_category_id" class="form-select @error('service_category_id') is-invalid @enderror" required>
                        <option value="">{{ __('messages.select_category') }}</option>
                        @foreach($categories as $category)
                        <option value="{{ $category->id }}" data-category-name="{{ strtolower($category->name) }}" {{ old('service_category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('service_category_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                @if($branches->count() === 1)
                    <input type="hidden" name="branch_id" id="branch_id" value="{{ $branches->first()->id }}">
                @else
                <div class="col-md-6 mb-3">
                    <label for="branch_id" class="form-label fw-bold">{{ __('messages.branch') }}</label>
                    <select name="branch_id" id="branch_id" class="form-select @error('branch_id') is-invalid @enderror">
                        <option value="">{{ __('messages.all_branches') }}</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ (old('branch_id') == $branch->id || $selectedBranch == $branch->id) ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    @error('branch_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                @endif
            </div>

            <div class="mb-3">
                <label for="name" class="form-label fw-bold">{{ __('messages.name') }} <span class="text-danger">*</span></label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required placeholder="{{ $defaultServiceExample }}" data-default-placeholder="{{ $defaultServiceExample }}">
                @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="p-3 rounded-3 mb-3 border sf-pricing-box" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-calculator text-primary"></i>
                            <span>{{ __('messages.service_pricing_and_labour') }}</span>
                        </h6>
                        <small class="text-muted">{{ __('messages.service_pricing_help') }}</small>
                    </div>
                    <div class="px-3 py-1.5 rounded-pill border bg-white shadow-xs d-inline-flex align-items-center gap-2" id="serviceMarginBadge">
                        <span class="text-muted small fw-semibold">{{ __('messages.estimated_margin') }}:</span>
                        <span class="fw-extrabold text-success" id="serviceMarginVal">0.00 {{ business_setting('currency', 'TZS') }}</span>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="price" class="form-label fw-bold mb-1">
                            {{ __('messages.service_price') }} <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" name="price" id="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price') }}" required placeholder="0.00">
                            <span class="input-group-text">{{ business_setting('currency', 'TZS') }}</span>
                        </div>
                        <small class="text-muted" style="font-size: 0.75rem;">{{ __('messages.default_customer_price_help') }}</small>
                        @error('price')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="cost" class="form-label fw-bold mb-1">
                            {{ __('messages.labour_cost') }}
                        </label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" name="cost" id="cost" class="form-control @error('cost') is-invalid @enderror" value="{{ old('cost', 0) }}" placeholder="0.00">
                            <span class="input-group-text">{{ business_setting('currency', 'TZS') }}</span>
                        </div>
                        <small class="text-muted" style="font-size: 0.75rem;">{{ __('messages.technician_labour_cost_help') }}</small>
                        @error('cost')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="duration" class="form-label fw-bold mb-1">{{ __('messages.duration') }} ({{ __('messages.optional') }})</label>
                        <div class="input-group">
                            <input type="number" name="duration" id="duration" class="form-control @error('duration') is-invalid @enderror" value="{{ old('duration') }}" placeholder="{{ __('messages.duration_placeholder') }}">
                            <span class="input-group-text">{{ __('messages.minutes') }}</span>
                        </div>
                        <small class="text-muted" style="font-size: 0.75rem;">{{ __('messages.estimated_completion_time_help') }}</small>
                        @error('duration')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label fw-bold">{{ __('messages.description') }}</label>
                <textarea name="description" id="description" rows="3" class="form-control @error('description') is-invalid @enderror" placeholder="{{ __('messages.describe_this_service') }}">{{ old('description') }}</textarea>
                @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold">{{ __('messages.service_images') }} <span class="text-muted small fw-normal">({{ __('messages.optional') }})</span> <span class="badge bg-secondary ms-2">{{ __('messages.multiple_images_allowed') }}</span></label>
                <div class="input-group">
                    <span class="input-group-text bg-light">
                        <i class="bi bi-images text-muted"></i>
                    </span>
                    <input type="file" name="images[]" id="serviceImages" class="form-control @error('images') is-invalid @enderror" accept="image/*" multiple>
                </div>
                <div class="form-text text-muted small">{{ __('messages.service_images_help') }}</div>
                @error('images')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4 d-flex gap-4 flex-wrap">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="status" id="status" checked value="1">
                    <label class="form-check-label fw-bold" for="status">{{ __('messages.active_status') }}</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_online_visible" id="is_online_visible" value="1">
                    <label class="form-check-label fw-bold text-success" for="is_online_visible">
                        <i class="bi bi-globe2 me-1"></i> {{ __('messages.show_online') }}
                    </label>
                </div>
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-primary py-2.5 fw-bold" style="background-color: #1264f4; border-color: #1264f4; border-radius: 8px;">
                    <i class="bi bi-check2-circle me-1"></i> {{ __('messages.save_service') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <form action="{{ route('tenant.services.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="importModalLabel">{{ __('messages.import_services') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-4 text-center">
                        <i class="bi bi-file-earmark-excel fs-1 text-success mb-2 d-block"></i>
                        <p class="text-muted small">{{ __('messages.upload_services_file_desc') }}</p>
                        <a href="{{ route('tenant.services.import.template') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                            <i class="bi bi-download me-1"></i> {{ __('messages.download_template') }}
                        </a>
                    </div>
                    
                    @if($branches->count() === 1)
                        <input type="hidden" name="branch_id" id="import_branch_id" value="{{ $branches->first()->id }}">
                    @else
                    <div class="mb-4">
                        <label for="import_branch_id" class="form-label fw-semibold">{{ __('messages.target_branch') }}</label>
                        <select name="branch_id" id="import_branch_id" class="form-select rounded-3">
                            <option value="">{{ __('messages.all_branches') }}</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="mb-3">
                        <label for="import_file" class="form-label fw-semibold">{{ __('messages.choose_file') }} <span class="text-danger">*</span></label>
                        <input type="file" name="file" id="import_file" class="form-control rounded-3" accept=".xlsx,.xls,.csv" required>
                        <div class="form-text text-muted small mt-1">{{ __('messages.file_formats_help_10mb') }}</div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 justify-content-end">
                    <button type="button" class="btn btn-light border px-4 py-2 rounded-3" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-primary px-4 py-2 rounded-3 text-white" style="background-color: #1264f4;">
                        <i class="bi bi-upload me-1"></i> {{ __('messages.import_services') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const categorySelect = document.getElementById('service_category_id');
        const nameInput = document.getElementById('name');
        if (!categorySelect || !nameInput) return;

        const isSwahili = {{ app()->getLocale() === 'sw' ? 'true' : 'false' }};

        function getSmartPlaceholder(catText) {
            if (!catText) return nameInput.getAttribute('data-default-placeholder');
            const c = catText.toLowerCase();
            if (c.includes('auto') || c.includes('garage') || c.includes('car') || c.includes('engine') || c.includes('vehicle') || c.includes('tairi') || c.includes('gari')) {
                return isSwahili ? 'mfano: Kubadili Oil ya Injini, Kurekebisha Breki, Ukaguzi wa Gari' : 'e.g. Engine Oil Change, Brake Pad Replacement, Diagnostics';
            }
            if (c.includes('electr') || c.includes('wiring') || c.includes('solar') || c.includes('umeme')) {
                return isSwahili ? 'mfano: Kufunga Umeme, Mifumo ya Sola, Kutatua Hitilafu' : 'e.g. Electrical Wiring, Solar Installation, Fault Troubleshooting';
            }
            if (c.includes('it') || c.includes('comp') || c.includes('phone') || c.includes('repair') || c.includes('softw') || c.includes('simu')) {
                return isSwahili ? 'mfano: Kubadili Kioo, Kufunga Programu, Matengenezo ya Simu/Kompyuta' : 'e.g. Screen Replacement, OS Installation, Hardware Repair';
            }
            if (c.includes('clean') || c.includes('laundry') || c.includes('wash') || c.includes('usafi') || c.includes('dobi')) {
                return isSwahili ? 'mfano: Dobi/Kufua, Usafi wa Ndani, Kuosha Zulia' : 'e.g. Dry Cleaning, Deep Cleaning, Carpet Wash';
            }
            if (c.includes('salon') || c.includes('barber') || c.includes('hair') || c.includes('beauty') || c.includes('nywele') || c.includes('urembo')) {
                return isSwahili ? 'mfano: Kunyoa & Styling, Kusuka Nywele, Usafi wa Uso' : 'e.g. Haircut & Styling, Braiding, Manicure';
            }
            if (c.includes('med') || c.includes('clinic') || c.includes('lab') || c.includes('dental') || c.includes('afya') || c.includes('tiba')) {
                return isSwahili ? 'mfano: Ushauri wa Daktari, Vipimo vya Maabara, Usafi wa Meno' : 'e.g. General Consultation, Laboratory Test, Checkup';
            }
            if (c.includes('print') || c.includes('design') || c.includes('photo') || c.includes('chapa')) {
                return isSwahili ? 'mfano: Kuchapa Mabango, Usanifu wa Nembo, Kufunga Vitabu' : 'e.g. Large Format Printing, Logo Design, Document Binding';
            }
            if (c.includes('plumb') || c.includes('water') || c.includes('bomba')) {
                return isSwahili ? 'mfano: Kurekebisha Bomba Linakovuja, Kufunga Hita ya Maji' : 'e.g. Pipe Leak Repair, Water Heater Installation';
            }
            if (c.includes('transp') || c.includes('deliv') || c.includes('cargo') || c.includes('usafiri')) {
                return isSwahili ? 'mfano: Usafirishaji wa Haraka, Mizigo ya Mkoani' : 'e.g. Express Delivery, Local Cargo Transport';
            }
            return (isSwahili ? 'mfano: Huduma ya ' : 'e.g. Standard ') + categorySelect.options[categorySelect.selectedIndex].text.trim() + (isSwahili ? '' : ' Service');
        }

        categorySelect.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            const catName = selectedOption ? (selectedOption.getAttribute('data-category-name') || '') : '';
            nameInput.setAttribute('placeholder', getSmartPlaceholder(catName));
        });

        const priceInput = document.getElementById('price');
        const costInput = document.getElementById('cost');
        const marginVal = document.getElementById('serviceMarginVal');
        const currency = '{{ business_setting('currency', 'TZS') }}';

        function updateMargin() {
            if (!priceInput || !costInput || !marginVal) return;
            const p = parseFloat(priceInput.value) || 0;
            const c = parseFloat(costInput.value) || 0;
            const margin = p - c;
            marginVal.textContent = margin.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;
            marginVal.className = margin >= 0 ? 'fw-extrabold text-success' : 'fw-extrabold text-danger';
        }

        if (priceInput && costInput) {
            priceInput.addEventListener('input', updateMargin);
            costInput.addEventListener('input', updateMargin);
            updateMargin();
        }
    });
</script>
@endpush
