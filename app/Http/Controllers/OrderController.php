<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Razorpay\Api\Api as RazorpayApi;

class OrderController extends Controller
{
    private function razorpay(): RazorpayApi
    {
        return new RazorpayApi(
            env('RAZORPAY_KEY'),
            env('RAZORPAY_SECRET')
        );
    }

    // Get authenticated user's orders
    public function index(Request $request)
    {
        $orders = Order::with('orderItems.product')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($orders, 200);
    }

    // Get single order (owner or admin)
    public function show(Request $request, $id)
    {
        $order = Order::with('orderItems.product')->find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        if ($order->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        return response()->json($order, 200);
    }

    // Place a new order from cart
    public function store(Request $request)
    {
        $request->validate([
            'shipping_address' => 'required|string',
        ]);

        $cartItems = Cart::with('product')
            ->where('user_id', $request->user()->id)
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty.'], 422);
        }

        // Validate stock and calculate total
        foreach ($cartItems as $item) {
            if ($item->product->stock_quantity < $item->quantity) {
                return response()->json([
                    'message' => "Insufficient stock for {$item->product->name}.",
                ], 422);
            }
        }

        $total = $cartItems->sum(fn($item) => $item->product->discounted_price * $item->quantity);

        // Create Razorpay order (amount in paise)
        try {
            $razorpayOrder = $this->razorpay()->order->create([
                'amount'          => (int) round($total * 100),
                'currency'        => 'INR',
                'payment_capture' => 1,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Payment gateway error: ' . $e->getMessage()], 500);
        }

        // Create order in DB
        $order = Order::create([
            'user_id'           => $request->user()->id,
            'total_amount'      => $total,
            'shipping_address'  => $request->shipping_address,
            'payment_status'    => 'pending',
            'order_status'      => 'pending',
            'razorpay_order_id' => $razorpayOrder->id,
        ]);

        // Create order items and deduct stock
        foreach ($cartItems as $item) {
            OrderItem::create([
                'order_id'   => $order->id,
                'product_id' => $item->product_id,
                'quantity'   => $item->quantity,
                'price'      => $item->product->discounted_price,
            ]);

            $item->product->decrement('stock_quantity', $item->quantity);
        }

        // Clear cart
        Cart::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'order'            => $order->load('orderItems.product'),
            'razorpay_order_id'=> $razorpayOrder->id,
            'razorpay_key'     => env('RAZORPAY_KEY'),
            'amount'           => (int) round($total * 100),
            'currency'         => 'INR',
        ], 201);
    }

    // Update order/payment status after Razorpay callback
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'payment_status'      => 'sometimes|in:pending,paid,failed',
            'order_status'        => 'sometimes|in:pending,processing,shipped,delivered,cancelled',
            'status'              => 'sometimes|in:pending,processing,shipped,delivered,cancelled',
            'razorpay_payment_id' => 'sometimes|string',
        ]);

        $order = Order::find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        // Support both 'status' and 'order_status' keys
        $orderStatus = $request->order_status ?? $request->status;

        if (isset($orderStatus) && !$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if (isset($request->payment_status) && $order->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($request->razorpay_payment_id && $request->razorpay_signature) {
            try {
                $this->razorpay()->utility->verifyPaymentSignature([
                    'razorpay_order_id'   => $order->razorpay_order_id,
                    'razorpay_payment_id' => $request->razorpay_payment_id,
                    'razorpay_signature'  => $request->razorpay_signature,
                ]);
            } catch (\Exception $e) {
                $order->update(['payment_status' => 'failed']);
                return response()->json(['message' => 'Payment verification failed.'], 422);
            }
        }

        $updates = array_filter([
            'payment_status'      => $request->payment_status,
            'order_status'        => $orderStatus,
            'razorpay_payment_id' => $request->razorpay_payment_id,
        ], fn($v) => !is_null($v));

        $order->update($updates);

        return response()->json($order->load('orderItems.product'), 200);
    }

    // Admin: get all orders
    public function adminIndex(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $orders = Order::with('orderItems.product', 'user')
            ->latest()
            ->limit(100)
            ->get();

        return response()->json($orders, 200);
    }

    // Admin: dashboard stats
    public function dashboardStats(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $revenue       = Order::where('payment_status', 'paid')->sum('total_amount');
        $total_orders  = Order::count();
        $total_products = \App\Models\Product::count();
        $total_customers = \App\Models\User::where('role', 'customer')->count();

        return response()->json([
            'revenue'         => number_format($revenue, 2, '.', ''),
            'total_revenue'   => number_format($revenue, 2, '.', ''),
            'total_orders'    => $total_orders,
            'orders_count'    => $total_orders,
            'total_products'  => $total_products,
            'products_count'  => $total_products,
            'total_customers' => $total_customers,
            'customers_count' => $total_customers,
        ], 200);
    }
}
