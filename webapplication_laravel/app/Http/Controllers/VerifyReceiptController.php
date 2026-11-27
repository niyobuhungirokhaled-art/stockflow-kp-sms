<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sale;

class VerifyReceiptController extends Controller
{
    public function show($sale_id)
    {
        $sale = Sale::with(['items.product', 'items.service', 'customer', 'creator', 'business', 'branch'])->find($sale_id);

        if (!$sale) {
            abort(404, 'Receipt not found or invalid.');
        }

        return view('verify_receipt', compact('sale'));
    }
}
