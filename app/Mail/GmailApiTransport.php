<?php

namespace App\Mail;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * 透過 Gmail API（HTTPS）寄信。
 *
 * Render 免費方案擋掉對外的 SMTP 連接埠（25、465、587），所以 smtp.gmail.com 連不上；
 * Gmail API 走 443 埠不受影響。需要一組有 gmail.send 權限的 refresh token。
 */
class GmailApiTransport extends AbstractTransport
{
    public function __construct(
        private string $clientId,
        private string $clientSecret,
        private string $refreshToken,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $raw = rtrim(strtr(base64_encode($message->toString()), '+/', '-_'), '=');

        Http::timeout(20)
            ->withToken($this->accessToken())
            ->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', ['raw' => $raw])
            ->throw();
    }

    /** 用 refresh token 換 access token（有效約 1 小時，快取 50 分鐘） */
    private function accessToken(): string
    {
        return Cache::remember('gmail-api-token:'.md5($this->refreshToken), now()->addMinutes(50), function () {
            return Http::asForm()->timeout(20)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'refresh_token' => $this->refreshToken,
                    'grant_type' => 'refresh_token',
                ])
                ->throw()
                ->json('access_token');
        });
    }

    public function __toString(): string
    {
        return 'gmail+api://default';
    }
}
