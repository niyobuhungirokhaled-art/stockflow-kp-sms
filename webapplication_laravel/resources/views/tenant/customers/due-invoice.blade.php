@extends('layouts.business')

@section('title', __('customer_invoice.title').' — '.$customer->name)

@push('styles')
@include('tenant.customers.partials.due-invoice-styles')
@endpush

@section('content')
@include('tenant.customers.partials.due-navigation', ['activeTab' => 'invoice'])
<div class="due-invoice-preview">
    @include('tenant.customers.partials.due-invoice-document')
</div>
@endsection
