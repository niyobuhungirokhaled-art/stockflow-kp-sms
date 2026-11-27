@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <h4 class="mb-0 text-white">Edit Permission</h4>
            <a href="{{ route('superadmin.permissions.index') }}" class="btn btn-sm btn-light">Back to List</a>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('superadmin.permissions.update', $permission) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Label <span class="text-danger">*</span></label>
                        <input type="text" name="label" class="form-control" value="{{ old('label', $permission->label) }}" placeholder="e.g. View Reports" required>
                        <div class="small text-muted mt-1">Human-readable name for the UI.</div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">System Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $permission->name) }}" placeholder="e.g. report.view" required>
                        <div class="small text-muted mt-1">Unique internal key (dots allowed).</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Module</label>
                    <input type="text" name="module" list="moduleSuggestions" class="form-control" value="{{ old('module', $permission->module) }}" placeholder="e.g. Finance, Inventory">
                    <datalist id="moduleSuggestions">
                        @foreach($modules as $module)
                            <option value="{{ $module }}">
                        @endforeach
                    </datalist>
                    <div class="small text-muted mt-1">Select an existing module/model or enter a new one.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Explain what this permission allows...">{{ old('description', $permission->description) }}</textarea>
                </div>

                <div class="mb-4">
                    <div class="form-check form-switch p-3 border rounded">
                        <input class="form-check-input ms-0 me-3" type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $permission->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold" for="is_active">
                            Permission is Active
                        </label>
                        <div class="small text-muted">Inactive permissions are hidden from mapping UIs.</div>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-1"></i> Update Permission
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection