<?php

namespace App\Notifications;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusChangedVi extends Notification
{
    /** Trạng thái được báo qua email. */
    public const NOTIFY = [OrderStatus::Confirmed, OrderStatus::Shipping, OrderStatus::DeliveryFailed, OrderStatus::Completed, OrderStatus::Cancelled];

    public function __construct(public Order $order, public OrderStatus $status, public ?string $note = null) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $o = $this->order;
        $line = match ($this->status) {
            OrderStatus::Confirmed => 'Cửa hàng đã xác nhận đơn và sẽ chuẩn bị hàng sớm.',
            OrderStatus::Shipping => 'Đơn đã được bàn giao cho đơn vị vận chuyển'.($o->tracking_code ? ", mã vận đơn {$o->tracking_code}" : '').'.',
            OrderStatus::DeliveryFailed => 'Lần giao vừa rồi chưa thành công. Cửa hàng sẽ liên hệ để sắp xếp giao lại.',
            OrderStatus::Completed => 'Đơn đã giao thành công. Cảm ơn bạn đã tin chọn chè Tân Cương. Bạn có thể tải phiếu bán hàng trong trang đơn hàng.',
            OrderStatus::Cancelled => 'Đơn đã bị hủy'.($this->note ? ": {$this->note}" : '.'),
            default => 'Trạng thái đơn: '.$this->status->label().'.',
        };

        return (new MailMessage)
            ->subject("Đơn {$o->order_code}: {$this->status->label()} – Chè Việt Tân Cương")
            ->greeting('Xin chào '.$o->recipient_name.'!')
            ->line($line)
            ->action('Xem đơn hàng', url('/tai-khoan/don-hang/'.$o->order_code))
            ->salutation('Trân trọng, Chè Việt Tân Cương');
    }
}
