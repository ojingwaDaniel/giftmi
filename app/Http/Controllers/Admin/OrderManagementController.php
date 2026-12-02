<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderManagementController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['user:id,name,email', 'items.sellerOrder.sellerProfile:id,business_name', 'sellerOrders.sellerProfile:id,business_name'])
            ->latest('placed_at')
            ->latest('id')
            ->paginate(25);

        $orders->getCollection()->transform(function (Order $order): Order {
            $sellerStatuses = $order->sellerOrders->pluck('status');

            $fulfillmentStatus = match (true) {
                $order->payment_status !== 'paid' => 'Payment pending',
                $sellerStatuses->isEmpty() => str($order->status)->replace('_', ' ')->headline()->toString(),
                $sellerStatuses->every(fn (string $status): bool => $status === 'delivered') => 'Delivered',
                $sellerStatuses->contains('dispatched') && $sellerStatuses->contains('processing') => 'Partially dispatched',
                $sellerStatuses->contains('dispatched') => 'Dispatched',
                $sellerStatuses->contains('delivered') => 'Partially delivered',
                default => 'Processing',
            };

            $order->setAttribute('admin_fulfillment_status', $fulfillmentStatus);

            return $order;
        });

        return view('admin.orders.index', [
            'orders' => $orders,
            'active' => 'orders',
            'statusMessage' => session('status'),
        ]);
    }
}
