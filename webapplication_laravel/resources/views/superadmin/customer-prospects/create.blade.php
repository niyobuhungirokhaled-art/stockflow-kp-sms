@extends('layouts.superadmin')

@section('title', 'Add Customer Prospect')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-header text-white" style="background-color: #008080;">
        <h4 class="mb-0 text-white">Add Customer Prospect</h4>
    </div>
    <div class="card-body p-4">
        <form action="{{ route('superadmin.customer-prospects.store') }}" method="POST">
            @csrf
            @include('superadmin.customer-prospects.partials.form', ['submitLabel' => 'Save Prospect'])
        </form>
    </div>
</div>
@endsection
