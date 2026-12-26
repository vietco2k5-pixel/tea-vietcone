<?php

namespace App\Notifications;

use App\Domain\Cart\CartItem;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class CartReminderVi extends Notification
{
    /** @param Collection<int, CartItem> $items */
    public function __construct(public Collection $items, public CarbonInterface $removeAt) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = (new MailMessage)
            ->subject('Giỏ hàng của quý khách còn sản phẩm chưa đặt – Chè Việt Tân Cương')
            ->greeting('Xin chào '.$notifiable->name.'!')
            ->line('Quý khách có sản phẩm đã thêm vào giỏ nhưng chưa thực hiện mua:');
        foreach ($this->items as $item) {
            $m->line("- {$item->variant->product->name} ({$item->variant->label()}) × {$item->quantity}");
        }

        return $m
            ->line('Nếu quý khách còn nhu cầu, hãy vào giỏ hàng và hoàn tất các bước để đặt hàng.')
            ->action('Mở giỏ hàng', url('/gio-hang'))
            ->line('Nếu không còn nhu cầu, xin hãy xóa sản phẩm khỏi giỏ, hoặc hệ thống sẽ tự xóa sau '
                .config('shop.cart.remove_after_days').' ngày (từ '.$this->removeAt->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y').').')
            ->salutation('Trân trọng, Chè Việt Tân Cương');
    }
}
