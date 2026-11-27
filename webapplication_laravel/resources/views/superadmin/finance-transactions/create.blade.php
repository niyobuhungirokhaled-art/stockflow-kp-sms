@extends('layouts.superadmin')

@section('title', 'Add Finance Transaction')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header text-white" style="background-color: #008080;">
                <h4 class="card-title mb-0 text-white">Add Income or Expense</h4>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('superadmin.finance.store') }}" method="POST">
                    @csrf
                    @include('superadmin.finance-transactions.partials.form', [
                        'transaction' => null,
                        'submitLabel' => 'Save Transaction',
                    ])
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
