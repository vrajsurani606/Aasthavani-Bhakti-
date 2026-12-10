<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ThankYouController extends Controller
{
    public function show(Request $request)
    {
        $orderRef = trim((string) $request->query('order_id', ''));
        $transaction = null;

        if ($orderRef !== '') {
            $transaction = PaymentTransaction::with(['plan', 'subscription', 'user'])
                ->where(function ($q) use ($orderRef) {
                    $q->where('transaction_reference', $orderRef)
                        ->orWhere('gateway_order_id', $orderRef)
                        ->orWhere('gateway_payment_id', $orderRef);
                })
                ->when(Auth::check(), fn ($q) => $q->where('user_id', Auth::id()))
                ->latest('id')
                ->first();
        } elseif (Auth::check()) {
            $transaction = PaymentTransaction::with(['plan', 'subscription', 'user'])
                ->where('user_id', Auth::id())
                ->latest('id')
                ->first();
        }

        return view('client.thank_you', compact('transaction', 'orderRef'));
    }
}
