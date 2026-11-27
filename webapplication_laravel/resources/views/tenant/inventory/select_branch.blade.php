@extends('layouts.business')

@section('title', 'Select Branch')
@section('content')
<div class="card border-0 shadow-sm mb-4 text-center">
    <div class="card-body p-4">
        <h4 class="mb-2">{{ $title ?? 'Select Branch' }}</h4>
        <p class="text-muted mb-0">{{ $subtitle ?? 'Choose a branch to proceed.' }}</p>
    </div>
</div>

<div class="d-flex justify-content-center">
    <div class="w-100" style="max-width: 1000px;">

        <div class="row justify-content-center">
            @foreach($branches as $branch)
            <div class="col-md-4 col-sm-6 mb-4 d-flex justify-content-center">
                <div class="card border-0 shadow-sm h-100 text-center" style="max-width: 280px; width:100%;">
                    <div class="card-body p-4">
                        <i class="fas fa-store fa-3x text-primary mb-3"></i>
                        <h5>{{ $branch->name }}</h5>
                        <p class="text-muted small">{{ $branch->address ?? 'No address available' }}</p>

                        <a href="{{ route($target_route ?? 'tenant.inventory.index', ['branch_id' => $branch->id]) }}"
                            class="btn btn-primary btn-sm w-100">
                            {{ $button_label ?? 'Select' }}
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

    </div>
</div>

@endsection