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
        $orderRef = trim((string) (
            $request->input('transaction_reference')
            ?: $request->input('merchantOrderId')
            ?: $request->input('razorpay_order_id')
            ?: $request->input('order_id')
            ?: $request->query('order_id', '')
        ));
        $transaction = null;
        $requiresLogin = false;

        if (Auth::check()) {
            $query = PaymentTransaction::with(['plan', 'subscription', 'user'])
                ->where('user_id', Auth::id());

            if ($orderRef !== '') {
                $query->where(function ($q) use ($orderRef) {
                    $q->where('transaction_reference', $orderRef)
                        ->orWhere('gateway_order_id', $orderRef)
                        ->orWhere('gateway_payment_id', $orderRef);
                });
            } else {
                $query->where('status', 'completed');
            }

            $transaction = $query->latest('id')->first();
        } else {
            $requiresLogin = $orderRef !== '';
        }

        return view('client.thank_you', compact('transaction', 'orderRef', 'requiresLogin'));
    }
}
