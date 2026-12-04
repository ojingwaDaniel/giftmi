<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Mail\SellerPayoutEligible;
use App\Models\Order;
use App\Models\SellerOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class OrderReceiptController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $order = $request->user()->orders()->with(['items.review', 'items.sellerOrder', 'sellerOrders.sellerProfile', 'sellerOrders.items'])->findOrFail($order->id);
        abort_unless($order->payment_status === 'paid', 404);

        return view('customer.orders.receipt', [
            'order' => $order,
            'dashboardUrl' => route('customer.dashboard'),
            'homeUrl' => route('home'),
            'statusMessage' => session('status'),
        ]);
    }

    public function download(Request $request, Order $order): Response
    {
        $order = $request->user()->orders()->with('items')->findOrFail($order->id);
        abort_unless($order->payment_status === 'paid', 404);

        $escape = static fn (string $value): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: '');
        $text = static fn (float $x, float $y, string $value, int $size = 10, string $color = '0.14 0.16 0.14'): string => "BT /F1 {$size} Tf {$color} rg {$x} {$y} Td (".$escape($value).") Tj ET\n";
        $line = static fn (float $y): string => "0.89 0.87 0.82 RG 0.7 w 50 {$y} m 545 {$y} l S\n";
        $itemPages = $order->items->chunk(17);
        if ($itemPages->isEmpty()) {
            $itemPages = collect([collect()]);
        }
        $pageStreams = [];
        foreach ($itemPages as $pageIndex => $items) {
            $stream = "0.09 0.24 0.21 rg 0 738 595 104 re f\n";
            $stream .= $text(50, 795, 'GIFTMI', 22, '1 1 1').$text(50, 774, 'PAYMENT RECEIPT', 9, '0.85 0.72 0.47');
            $stream .= $text(50, 750, 'ORDER  '.$order->order_number, 9, '1 1 1');
            $stream .= $text(382, 795, 'PAID', 8, '0.85 0.72 0.47');
            $stream .= $text(382, 779, $order->placed_at?->format('M j, Y  g:i A') ?? $order->updated_at->format('M j, Y  g:i A'), 9, '1 1 1');
            $stream .= $text(50, 713, 'BILLED TO', 8, '0.50 0.54 0.50');
            $stream .= $text(50, 696, $request->user()->name, 11, '0.09 0.24 0.21');
            $stream .= $text(50, 680, $request->user()->email, 9, '0.40 0.43 0.40');
            if ($order->requested_delivery_date) {
                $stream .= $text(50, 663, 'REQUESTED ARRIVAL BY  '.$order->requested_delivery_date->format('M j, Y'), 9, '0.40 0.43 0.40');
            }
            $stream .= $text(50, 646, 'ITEM', 8, '0.50 0.54 0.50').$text(400, 646, 'QTY', 8, '0.50 0.54 0.50').$text(455, 646, 'AMOUNT (NGN)', 8, '0.50 0.54 0.50').$line(635);
            $y = 612;
            foreach ($items as $item) {
                $title = mb_strlen($item->listing_title) > 48 ? mb_substr($item->listing_title, 0, 45).'...' : $item->listing_title;
                $stream .= $text(50, $y, $title, 10, '0.14 0.16 0.14').$text(405, $y, (string) $item->quantity, 10, '0.14 0.16 0.14');
                $stream .= $text(455, $y, number_format((float) $item->total, 2), 10, '0.14 0.16 0.14').$line($y - 12);
                $y -= 25;
            }
            if ($pageIndex === $itemPages->count() - 1) {
                $y = min($y - 12, 170);
                $stream .= $text(330, $y, 'Items subtotal', 9, '0.40 0.43 0.40').$text(455, $y, number_format((float) $order->subtotal, 2), 9);
                $stream .= $text(330, $y - 20, 'Delivery', 9, '0.40 0.43 0.40').$text(455, $y - 20, number_format((float) $order->shipping_total - (float) $order->rush_delivery_fee, 2), 9);
                $summaryY = $y - 40;
                if ((float) $order->rush_delivery_fee > 0) {
                    $stream .= $text(330, $summaryY, 'Priority delivery', 9, '0.40 0.43 0.40').$text(455, $summaryY, number_format((float) $order->rush_delivery_fee, 2), 9);
                    $summaryY -= 20;
                }
                $stream .= $text(330, $summaryY, 'Customer service', 9, '0.40 0.43 0.40').$text(455, $summaryY, number_format((float) $order->service_fee, 2), 9);
                $stream .= $line($summaryY - 12).$text(330, $summaryY - 34, 'TOTAL PAID', 12, '0.09 0.24 0.21').$text(455, $summaryY - 34, number_format((float) $order->total, 2), 12, '0.09 0.24 0.21');
                $stream .= $text(50, 55, 'Thank you for choosing Giftmi. Make every moment giftable.', 9, '0.40 0.43 0.40');
            } else {
                $stream .= $text(50, 55, 'Continued on the next page', 9, '0.40 0.43 0.40');
            }
            $pageStreams[] = $stream;
        }
        $pageReferences = collect($pageStreams)->keys()->map(fn (int $index): string => (string) (4 + ($index * 2)).' 0 R')->implode(' ');
        $objects = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids ['.$pageReferences.'] /Count '.count($pageStreams).' >>', '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        foreach ($pageStreams as $index => $stream) {
            $pageObject = 4 + ($index * 2);
            $streamObject = $pageObject + 1;
            $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$streamObject.' 0 R >>';
            $objects[] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream";
        }
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset)."\n";
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="giftmi-'.$order->order_number.'-receipt.pdf"']);
    }

    public function confirmDelivery(Request $request, SellerOrder $sellerOrder): RedirectResponse
    {
        $sellerOrder = SellerOrder::query()
            ->whereHas('order', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('sellerProfile.user', 'order')
            ->findOrFail($sellerOrder->id);
        abort_unless($sellerOrder->status === 'delivered', 409, 'The seller must mark this delivery complete first.');
        if ($sellerOrder->delivery_method === 'shipbubble') {
            abort_unless($sellerOrder->logisticsShipment()->whereNotNull('courier_delivered_at')->exists(), 409, 'The courier has not confirmed delivery yet.');
        }
        abort_if($sellerOrder->customer_confirmed_at, 409, 'This delivery is already confirmed.');

        DB::transaction(function () use ($sellerOrder): void {
            $lockedSellerOrder = SellerOrder::query()->lockForUpdate()->findOrFail($sellerOrder->id);
            abort_unless($lockedSellerOrder->status === 'delivered' && ! $lockedSellerOrder->customer_confirmed_at, 409);
            $lockedSellerOrder->update([
                'customer_confirmed_at' => now(),
                'payout_status' => 'eligible',
                'payout_eligible_at' => now(),
            ]);

            $order = Order::query()->lockForUpdate()->findOrFail($lockedSellerOrder->order_id);
            if (! $order->sellerOrders()->whereNull('customer_confirmed_at')->exists()) {
                $order->update(['status' => 'completed']);
            }
        });

        try {
            Mail::to($sellerOrder->sellerProfile->user->email)->send(new SellerPayoutEligible($sellerOrder->fresh('order')));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()->route('customer.orders.receipt', $sellerOrder->order)
            ->with('status', 'Delivery confirmed. The seller’s payout is now eligible for processing.');
    }
}
