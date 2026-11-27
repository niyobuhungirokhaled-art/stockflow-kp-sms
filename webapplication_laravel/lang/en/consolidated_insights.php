<?php
return [
 'finance'=>'Financial breakdown', 'cogs'=>'Cost of goods sold', 'gross'=>'Gross profit', 'opex'=>'Operating expenses', 'losses'=>'Stock losses',
 'comparison'=>'Previous period comparison', 'previous'=>'Previous', 'current'=>'Current', 'change'=>'Change', 'new'=>'No percentage baseline',
 'payments'=>'Sales receipts by payment method', 'payments_note'=>'Net receipts during the selected period, including debt collections and refunds. These are not till or bank balances.',
 'method'=>'Payment method', 'amount'=>'Amount', 'debt'=>'Outstanding invoice balances', 'debt_note'=>'Current unpaid balances on sales dated up to the selected end date; this is not a historical closing balance.',
 'cover'=>'Estimated stock cover (days)', 'cover_note'=>'Current stock at purchase cost / daily product COGS for the selected period, through today. This is an estimate, not turnover based on average inventory.',
 'none'=>'No sales / not available', 'slow'=>'Slow-moving stock (60+ days)', 'slow_note'=>'Days since the last sale with unreturned units, or product creation if never sold. This does not measure the age of each purchase batch.',
 'product'=>'Product', 'quantity'=>'Quantity', 'days'=>'Days without a sale', 'band'=>'Age band',
 'suggestions'=>'Potential internal stock transfers', 'suggestions_note'=>'Matches use the same product ID. Quantities retain the donor’s minimum stock; suggestions are independent and require review before transfer.',
 'from'=>'From', 'to'=>'To', 'transfer'=>'Review transfer', 'empty'=>'No records for this scope.',
 'transit'=>'Internal stock in transit', 'transit_note'=>'Current unreceived quantities at dispatch cost, for transfers whose source and destination are both in your accessible branches. Internal transfers are excluded from revenue.',
 'top_products'=>'Top 5 products per branch', 'top_customers'=>'Top customers by invoice revenue', 'customer'=>'Customer', 'revenue'=>'Revenue', 'profit'=>'Gross profit', 'margin'=>'Gross margin', 'share'=>'Invoice revenue share',
 'performers_note'=>'Invoice revenue excludes tax and is allocated across lines after invoice discounts. Product quantities and costs deduct returns. Customer profit excludes operating expenses.',
 'download'=>'Download XLSX', 'limited'=>'Showing :shown of :total records. XLSX includes all matching slow stock and suggestions.',
];
