@extends('layouts.superadmin')

@section('title', 'Edit Customer Visit')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-header text-white" style="background-color: #008080;">
        <h4 class="mb-0 text-white">Edit Customer Visit</h4>
    </div>
    <div class="card-body p-4">
        <form action="{{ route('superadmin.customer-visits.update', $visit) }}" method="POST">
            @csrf
            @method('PUT')
            @include('superadmin.customer-prospects.partials.visit-form', ['hideProspect' => false])
            <div class="d-flex justify-content-between mt-4">
                <a href="{{ route('superadmin.customer-prospects.show', $visit->prospect) }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Cancel</a>
                <button class="btn text-white" style="background-color: #008080;"><i class="fas fa-save me-1"></i> Update Visit</button>
            </div>
        </form>
    </div>
</div>
@endsection
