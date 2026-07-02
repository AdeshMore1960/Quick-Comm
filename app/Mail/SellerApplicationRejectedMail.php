<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

class SellerApplicationRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $rejectionReason;

    public function __construct(User $user, $rejectionReason = null)
    {
        $this->user = $user;
        $this->rejectionReason = $rejectionReason;
    }

    public function build()
    {
        return $this->subject('Update on Your Seller Application')
                    ->view('emails.seller-application-rejected');
    }
}
