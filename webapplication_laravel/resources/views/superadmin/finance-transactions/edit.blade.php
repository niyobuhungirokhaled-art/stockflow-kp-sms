@extends('layouts.superadmin')

@section('title', 'Edit Finance Transaction')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header text-white" style="background-color: #008080;">
                <h4 class="card-title mb-0 text-white">Edit Income or Expense</h4>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('superadmin.finance.update', $transaction) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('superadmin.finance-transactions.partials.form', [
                        'transaction' => $transaction,
                        'submitLabel' => 'Update Transaction',
                    ])
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
