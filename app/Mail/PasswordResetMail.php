<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public $token;
    public $user;
    public $domain_name;

    public function __construct($user, $token, $domain_name)
    {
        $this->user  = $user;
        $this->token = $token;
        $this->domain_name = $domain_name;
    }

    public function build()
    {
        return $this->subject('Password Reset Request')
                    ->view('emails.password_reset')
                    ->with([
                        'name'  => $this->user->name,
                        'token' => $this->token,
                        'domain_name' => $this->domain_name,
                    ]);
    }
}
