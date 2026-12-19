<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

class VerifyEmailVi extends VerifyEmail
{
    public const EXPIRE_MINUTES = 60;

    protected function verificationUrl($notifiable): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(self::EXPIRE_MINUTES), [
            'id' => $notifiable->getKey(),
            'hash' => sha1($notifiable->getEmailForVerification()),
        ]);
    }

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Xác minh địa chỉ email – Chè Việt Tân Cương')
            ->greeting('Xin chào!')
            ->line('Cảm ơn bạn đã đăng ký tài khoản tại Chè Việt Tân Cương. Vui lòng bấm nút bên dưới để xác minh email.')
            ->action('Xác minh email', $url)
            ->line('Liên kết có hiệu lực trong '.self::EXPIRE_MINUTES.' phút. Nếu bạn không đăng ký, hãy bỏ qua email này.')
            ->salutation('Trân trọng, Chè Việt Tân Cương');
    }
}
