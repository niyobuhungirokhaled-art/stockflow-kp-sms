<main class="invoice">
    <table class="header"><tr>
        <td>
            <h2>{{ $business->name }}</h2>
            <p class="muted">{{ $business->address }}</p>
            <p class="muted">{{ $business->phone }}</p>
            <p class="muted">{{ $business->email }}</p>
        </td>
        <td class="right">
            <h1>{{ __('customer_invoice.title') }}</h1>
            <p class="muted">{{ __('customer_invoice.subtitle') }}</p>
            <p>{{ __('customer_invoice.reference') }}: {{ $reference }}</p>
            <p>{{ __('customer_invoice.as_of') }}: {{ $issuedAt->format('d M Y, H:i') }}</p>
        </td>
    </tr></table>
    <table class="parties"><tr>
        <td>
            <div class="label">{{ __('customer_invoice.bill_to') }}</div>
            <h2>{{ $customer->name }}</h2>
            <p>{{ $customer->phone }}</p>
            <p>{{ $customer->email }}</p>
            <p class="muted">{{ $customer->address }}</p>
        </td>
        <td class="right">
            <div class="label">{{ __('customer_invoice.scope') }}</div>
            <p>{{ $branch?->name ?? __('customer_invoice.all_branches') }}</p>
            <p class="muted">{{ __('customer_invoice.sales_count') }}: {{ $sales->count() }}</p>
        </td>
    </tr></table>
    <table class="summary"><tr>
        <td><div class="label">{{ __('customer_invoice.total') }}</div><div class="amount">{{ $currency }} {{ number_format($totals['total'], 2) }}</div></td>
        <td><div class="label">{{ __('customer_invoice.paid') }}</div><div class="amount">{{ $currency }} {{ number_format($totals['paid_amount'], 2) }}</div></td>
        <td><div class="label">{{ __('customer_invoice.balance_due') }}</div><div class="amount">{{ $currency }} {{ number_format($totals['due_amount'], 2) }}</div></td>
    </tr></table>
    @if($sales->isEmpty())
        <div class="empty">{{ __('customer_invoice.empty') }}</div>
    @else
        <p class="note">{{ __('customer_invoice.note') }}</p>
    @endif
</main>
@if($sales->isNotEmpty())
    <section class="invoice invoice-details">
        <h2>{{ __('customer_invoice.due_sales') }} — {{ $customer->name }}</h2>
        <p class="muted">{{ $reference }} · {{ $currency }}</p>
        @include('tenant.customers.partials.due-invoice-attachments')
    </section>
@endif
