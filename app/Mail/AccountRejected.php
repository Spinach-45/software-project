<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** 共用帳號：註冊被管理員退回時寄給使用者的通知信 */
class AccountRejected extends Mailable
{
    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '【'.config('app.name').'】帳號申請未通過審核');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.account-rejected');
    }
}
