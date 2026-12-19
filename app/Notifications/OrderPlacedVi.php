<?php

namespace App\Notifications;

use App\Domain\Order\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedVi extends Notification
{
    public function __construct(public Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;
        $m = (new MailMessage)
            ->subject("Đã nhận đơn {$o->order_code} – Chè Việt Tân Cương")
            ->greeting('Xin chào '.$o->recipient_name.'!')
            ->line("Cửa hàng đã nhận đơn {$o->order_code}, tổng thanh toán ".number_format($o->total_amount, 0, ',', '.').' đ.')
            ->line('Phương thức thanh toán: '.$o->payment_method->label().'.');
        if ($o->payment_expires_at) {
            $m->line('Vui lòng hoàn tất thanh toán trước '.$o->payment_expires_at->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y').', sau thời điểm này đơn sẽ tự hủy.');
        }

        return $m->action('Xem đơn hàng', url('/tai-khoan/don-hang/'.$o->order_code))
            ->salutation('Trân trọng, Chè Việt Tân Cương');
    }
}
