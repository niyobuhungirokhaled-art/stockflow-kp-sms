@extends('layouts.business')

@section('title', 'Product Settings')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4 bg-primary text-white">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-2 text-white">{{ __('messages.product_settings') }}</h3>
                    <p class="text-white-50 mb-0">{{ __('messages.product_settings_desc') }}</p>
                </div>
                <a href="{{ route('tenant.categories_units.export-excel') }}" class="btn btn-light rounded-pill px-4 shadow-sm">
                    <i class="fas fa-file-excel me-2 text-success"></i> Export Excel
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Categories Section --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-tags me-2 text-primary"></i>{{ __('messages.categories') }}</h5>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#importCategoryModal">
                        <i class="fas fa-file-import"></i>
                    </button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                        <i class="fas fa-plus me-1"></i> Add
                    </button>
                </div>
            </div>
            <div class="card-body">
                @if($stockBranch)
                    <form action="{{ route('tenant.categories_units.index') }}" method="GET" class="mb-3">
                        <label for="category-stock-branch" class="form-label small text-muted">{{ __('categories_units.stock_branch', ['branch' => $stockBranch->name]) }}</label>
                        <input type="hidden" name="search_category" value="{{ request('search_category') }}">
                        <input type="hidden" name="search_unit" value="{{ request('search_unit') }}">
                        <div class="d-flex gap-2">
                            <select id="category-stock-branch" name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected($stockBranch->id == $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            <noscript><button type="submit" class="btn btn-primary btn-sm">{{ __('messages.search') }}</button></noscript>
                        </div>
                    </form>
                @endif
                <div class="mb-3">
                    <form action="{{ route('tenant.categories_units.index') }}" method="GET" class="d-flex gap-2">
                        @if($stockBranch)
                            <input type="hidden" name="branch_id" value="{{ $stockBranch->id }}">
                        @endif
                        <input type="text"
                            name="search_category"
                            class="form-control form-control-sm bg-light border-0 shadow-none"
                            placeholder="{{ __('messages.search_category') }}"
                            value="{{ request('search_category') }}">
                        <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm">Search</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="bg-light">
                            <tr class="small">
                                <th class="border-0">Name</th>
                                <th class="border-0 text-end">{{ __('categories_units.remaining_stock') }}</th>
                                <th class="border-0">Status</th>
                                <th class="border-0 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categories as $category)
                            <tr>
                                <td class="fw-medium small">{{ $category->name }}</td>
                                <td class="text-end small">
                                    @forelse($categoryStocks->get($category->id, collect()) as $stock)
                                        <div class="text-nowrap {{ $stock->remaining_quantity > 0 ? 'text-success' : 'text-danger' }}">
                                            {{ rtrim(rtrim(number_format((float) $stock->remaining_quantity, 3), '0'), '.') }}
                                            <span class="text-muted">{{ $stock->short_name ?: $stock->unit_name }}</span>
                                        </div>
                                    @empty
                                        <span class="text-muted">0</span>
                                    @endforelse
                                </td>
                                <td>
                                    <span class="badge rounded-pill {{ $category->status === 'active' ? 'bg-soft-success text-success' : 'bg-soft-secondary text-secondary' }}" style="font-size: 0.7rem;">
                                        {{ ucfirst($category->status) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-icon-only text-info"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editCategoryModal{{ $category->id }}"
                                        title="Edit">
                                        <i class="fas fa-edit small"></i>
                                    </button>

                                    <form action="{{ route('tenant.categories.destroy', $category->id) }}"
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Delete this category?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-icon-only text-danger" title="Delete">
                                            <i class="fas fa-trash small"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-5">
                                    <div class="mb-2"><i class="fas fa-folder-open fs-2 opacity-25"></i></div>
                                    <span class="small">No categories found.</span>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($categories->hasPages())
                <div class="border-top pt-3 d-flex justify-content-between align-items-center">
                    <div class="small text-muted" style="font-size: 0.75rem;">
                        {{ $categories->total() }} results
                    </div>
                    <div class="pagination-sm">
                        {{ $categories->appends(['search_unit' => request('search_unit'), 'search_category' => request('search_category'), 'branch_id' => $stockBranch?->id])->links() }}
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Units Section --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-ruler-combined me-2 text-primary"></i>{{ __('messages.units') }}</h5>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#importUnitModal">
                        <i class="fas fa-file-import"></i>
                    </button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#createUnitModal">
                        <i class="fas fa-plus me-1"></i> Add
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <form action="{{ route('tenant.categories_units.index') }}" method="GET" class="d-flex gap-2">
                        @if($stockBranch)
                            <input type="hidden" name="branch_id" value="{{ $stockBranch->id }}">
                        @endif
                        <input type="text"
                            name="search_unit"
                            class="form-control form-control-sm bg-light border-0 shadow-none"
                            placeholder="{{ __('messages.search_unit') }}"
                            value="{{ request('search_unit') }}">
                        <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm">Search</button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="bg-light">
                            <tr class="small">
                                <th class="border-0">{{ __('messages.name') }}</th>
                                <th class="border-0">{{ __('messages.short_name') }}</th>
                                <th class="border-0 text-end">{{ __('messages.action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($units as $unit)
                            <tr>
                                <td class="fw-medium small">{{ $unit->name }}</td>
                                <td class="text-muted small">{{ $unit->short_name }}</td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-icon-only text-info"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editUnitModal{{ $unit->id }}"
                                        title="Edit">
                                        <i class="fas fa-edit small"></i>
                                    </button>

                                    <form action="{{ route('tenant.units.destroy', $unit->id) }}"
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Delete this unit?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-icon-only text-danger" title="Delete">
                                            <i class="fas fa-trash small"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-5">
                                    <div class="mb-2"><i class="fas fa-box-open fs-2 opacity-25"></i></div>
                                    <span class="small">No units found.</span>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($units->hasPages())
                <div class="border-top pt-3 d-flex justify-content-between align-items-center">
                    <div class="small text-muted" style="font-size: 0.75rem;">
                        {{ $units->total() }} results
                    </div>
                    <div class="pagination-sm">
                        {{ $units->appends(['search_category' => request('search_category'), 'search_unit' => request('search_unit'), 'branch_id' => $stockBranch?->id])->links() }}
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Create Category Modal --}}
<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.categories.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Category name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Description"></textarea>
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Category Modals --}}
@foreach($categories as $category)
<div class="modal fade" id="editCategoryModal{{ $category->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.categories.update', $category->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" value="{{ $category->name }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ $category->description }}</textarea>
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ $category->status == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $category->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

{{-- Create Unit Modal --}}
<div class="modal fade" id="createUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.units.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Unit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Kilogram" required>
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Short Name</label>
                        <input type="text" name="short_name" class="form-control" placeholder="kg" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Unit</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Unit Modals --}}
@foreach($units as $unit)
<div class="modal fade" id="editUnitModal{{ $unit->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.units.update', $unit->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Edit Unit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" value="{{ $unit->name }}" required>
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Short Name</label>
                        <input type="text" name="short_name" class="form-control" value="{{ $unit->short_name }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Unit</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

{{-- Import Category Modal --}}
<div class="modal fade" id="importCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.categories.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Import Categories</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <h6 class="alert-heading fw-bold">CSV Format Instructions:</h6>
                        <ul class="mb-0">
                            <li>Column 1: <strong>Name</strong> (Required)</li>
                            <li>Column 2: <strong>Description</strong> (Optional)</li>
                            <li>Column 3: <strong>Status</strong> (Optional: active/inactive)</li>
                        </ul>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-bold">Choose CSV File</label>
                        <input type="file" name="file" class="form-control" accept=".csv" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Import Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Import Unit Modal --}}
<div class="modal fade" id="importUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tenant.units.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Import Units</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        <h6 class="alert-heading fw-bold">CSV Format Instructions:</h6>
                        <ul class="mb-0">
                            <li>Column 1: <strong>Name</strong> (Required, e.g. Kilogram)</li>
                            <li>Column 2: <strong>Short Name</strong> (Required, e.g. kg)</li>
                        </ul>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-bold">Choose CSV File</label>
                        <input type="file" name="file" class="form-control" accept=".csv" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Import Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
