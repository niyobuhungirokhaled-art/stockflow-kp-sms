@extends('layouts.superadmin')

@section('title', 'Edit Customer Prospect')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-header text-white" style="background-color: #008080;">
        <h4 class="mb-0 text-white">Edit Customer Prospect</h4>
    </div>
    <div class="card-body p-4">
        <form action="{{ route('superadmin.customer-prospects.update', $prospect) }}" method="POST">
            @csrf
            @method('PUT')
            @include('superadmin.customer-prospects.partials.form', ['submitLabel' => 'Update Prospect'])
        </form>
    </div>
</div>
@endsection
