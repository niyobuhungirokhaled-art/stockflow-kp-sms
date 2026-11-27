@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <h4 class="mb-0 text-white">Create New Permission</h4>
            <a href="{{ route('superadmin.permissions.index') }}" class="btn btn-sm btn-light">Back to List</a>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('superadmin.permissions.store') }}" method="POST">
                @csrf

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Label <span class="text-danger">*</span></label>
                        <input type="text" name="label" class="form-control @error('label') is-invalid @enderror" value="{{ old('label') }}" placeholder="e.g. Manage Dashboard" required>
                        @error('label')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="small text-muted mt-1">Human-readable name for the UI.</div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">System Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="e.g. dashboard.manage" required>
                        @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="small text-muted mt-1">Unique internal key (dots allowed).</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Module</label>
                    <input type="text" name="module" list="moduleSuggestions" class="form-control @error('module') is-invalid @enderror" value="{{ old('module') }}" placeholder="e.g. Finance, Settings">
                    <datalist id="moduleSuggestions">
                        @foreach($modules as $module)
                            <option value="{{ $module }}">
                        @endforeach
                    </datalist>
                    @error('module')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="small text-muted mt-1">Select an existing module/model or enter a new one.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Description</label>
                    <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3" placeholder="What does this permission allow?">{{ old('description') }}</textarea>
                    @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <div class="form-check form-switch p-3 border rounded">
                        <input class="form-check-input ms-0 me-3" type="checkbox" name="is_active" id="is_active" value="1" checked>
                        <label class="form-check-label fw-bold" for="is_active">
                            Permission is Active
                        </label>
                        <div class="small text-muted">Inactive permissions are excluded from mapping tools.</div>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-plus-circle me-1"></i> Create Permission
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection