<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Razorpay\Api\Api as RazorpayApi;

class PaymentController extends Controller
{
    private function razorpay(): RazorpayApi
    {
        return new RazorpayApi(
            env('RAZORPAY_KEY'),
            env('RAZORPAY_SECRET')
        );
    }

    public function createOrder(Request $request)
    {
        $request->validate([
            'total_amount' => 'required|numeric|min:1',
        ]);

        try {
            $order = $this->razorpay()->order->create([
                'amount'          => (int) round($request->total_amount * 100),
                'currency'        => 'INR',
                'payment_capture' => 1,
            ]);

            return response()->json([
                'order_id' => $order->id,
                'amount'   => $order->amount,
                'currency' => $order->currency,
                'key'      => env('RAZORPAY_KEY'),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Payment gateway error: ' . $e->getMessage()], 500);
        }
    }

    public function verifyPayment(Request $request)
    {
        $request->validate([
            'razorpay_payment_id' => 'required|string',
            'razorpay_order_id'   => 'required|string',
            'razorpay_signature'  => 'required|string',
            'order_id'            => 'required|exists:orders,id',
        ]);

        $order = Order::findOrFail($request->order_id);

        try {
            $this->razorpay()->utility->verifyPaymentSignature([
                'razorpay_order_id'   => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_signature'  => $request->razorpay_signature,
            ]);
        } catch (\Exception $e) {
            $order->update(['payment_status' => 'failed']);
            return response()->json(['message' => 'Payment verification failed.'], 422);
        }

        $order->update([
            'payment_status'      => 'paid',
            'order_status'        => 'processing',
            'razorpay_order_id'   => $request->razorpay_order_id,
            'razorpay_payment_id' => $request->razorpay_payment_id,
        ]);

        return response()->json([
            'message' => 'Payment verified successfully.',
            'order'   => $order->load('orderItems.product'),
        ]);
    }
}
