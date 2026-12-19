<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordVi extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        return rtrim(config('app.url'), '/').'/dat-lai-mat-khau?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }

    protected function buildMailMessage($url): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Đặt lại mật khẩu – Chè Việt Tân Cương')
            ->greeting('Xin chào!')
            ->line('Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.')
            ->action('Đặt lại mật khẩu', $url)
            ->line("Liên kết có hiệu lực trong {$minutes} phút. Nếu bạn không yêu cầu, hãy bỏ qua email này.")
            ->salutation('Trân trọng, Chè Việt Tân Cương');
    }
}
