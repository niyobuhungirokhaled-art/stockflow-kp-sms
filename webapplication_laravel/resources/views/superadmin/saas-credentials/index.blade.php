@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <div>
                <h4 class="mb-0 text-white">SaaS Credentials</h4>
                <p class="text-white-50 small mb-0">Manage and store information about SaaS services and their credentials securely.</p>
            </div>
            <a href="{{ route('superadmin.saas-credentials.create') }}" class="btn btn-sm btn-light">
                <i class="fas fa-plus me-1"></i> Add Credential
            </a>
        </div>
        <div class="card-body">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            <div class="table-responsive rounded border shadow-none">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="50" class="ps-4">#</th>
                            <th>Name</th>
                            <th>URL</th>
                            <th>Username</th>
                            <th>Description</th>
                            <th width="200" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($credentials as $credential)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td>
                                <h6 class="mb-0 fw-bold">{{ $credential->name }}</h6>
                            </td>
                            <td>
                                @if($credential->url)
                                    <a href="{{ $credential->url }}" target="_blank" class="text-primary text-decoration-none">
                                        {{ str()->limit($credential->url, 30) }}
                                        <i class="fas fa-external-link-alt ms-1 small"></i>
                                    </a>
                                @else
                                    <span class="text-muted small">N/A</span>
                                @endif
                            </td>
                            <td>
                                @if($credential->username)
                                    <code class="text-secondary fw-bold">{{ $credential->username }}</code>
                                @else
                                    <span class="text-muted small">N/A</span>
                                @endif
                            </td>
                            <td>
                                <span class="text-muted small">{{ str()->limit($credential->description, 50) }}</span>
                            </td>
                            <td class="text-center">
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="{{ route('superadmin.saas-credentials.edit', $credential) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('superadmin.saas-credentials.destroy', $credential) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this credential?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No SaaS credentials found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
