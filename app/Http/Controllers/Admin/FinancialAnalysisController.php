<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SellerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class FinancialAnalysisController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->startOfMonth();
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();
        $paidOrders = Order::query()->where('payment_status', 'paid')->whereBetween('placed_at', [$from, $to]);
        $sellerPayouts = SellerOrder::query()->whereHas('order', fn ($query) => $query->where('payment_status', 'paid')->whereBetween('placed_at', [$from, $to]));

        return view('admin.finances.index', [
            'active' => 'finances',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'paidOrderCount' => (clone $paidOrders)->count(),
            'grossSales' => (float) (clone $paidOrders)->sum('total'),
            'sellerCommissions' => (float) (clone $paidOrders)->sum('commission_total'),
            'serviceFees' => (float) (clone $paidOrders)->sum('service_fee'),
            'deliveryCollected' => (float) (clone $paidOrders)->sum('shipping_total'),
            'payoutHeld' => (float) (clone $sellerPayouts)->where('payout_status', 'held')->sum('seller_amount'),
            'payoutEligible' => (float) (clone $sellerPayouts)->where('payout_status', 'eligible')->sum('seller_amount'),
            'payoutRequested' => (float) (clone $sellerPayouts)->where('payout_status', 'requested')->sum('seller_amount'),
            'payoutProcessing' => (float) (clone $sellerPayouts)->whereIn('payout_status', ['processing', 'otp_required'])->sum('seller_amount'),
            'payoutPaid' => (float) (clone $sellerPayouts)->where('payout_status', 'paid')->sum('seller_amount'),
            'eligibleOrders' => (clone $sellerPayouts)->with(['sellerProfile:id,business_name', 'order:id,order_number'])->where('payout_status', 'eligible')->latest('payout_eligible_at')->limit(20)->get(),
        ]);
    }
}
