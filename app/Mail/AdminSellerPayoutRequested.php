<?php

namespace App\Mail;

use App\Models\SellerPayoutRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminSellerPayoutRequested extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public SellerPayoutRequest $payoutRequest)
    {
        $this->payoutRequest->loadMissing('sellerProfile.user');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Seller payout request · '.$this->payoutRequest->paystack_reference);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.orders.admin-payout-requested');
    }
}
