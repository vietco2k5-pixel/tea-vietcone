<?php

namespace App\Domain\Cart;

use App\Domain\Account\Enums\UserStatus;
use App\Models\User;
use App\Notifications\CartReminderVi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Giỏ bỏ quên của khách có tài khoản: món không đụng tới sau N ngày thì gửi một email nhắc,
 * thêm M ngày nữa vẫn không đụng tới thì xóa khỏi giỏ. Không bao giờ xóa món chưa được nhắc.
 */
class CleanAbandonedCarts
{
    /** Số khách được nhắc tối đa mỗi lượt, để một lượt cron không chạy quá lâu. */
    public const BATCH = 20;

    /** @return array{reminded:int, removed:int} */
    public function run(): array
    {
        $removed = CartItem::query()
            ->where('reminded_at', '<=', now()->subDays((int) config('shop.cart.remove_after_days')))
            ->delete();

        $userIds = $this->idle()->whereIn('user_id', User::query()->where('status', UserStatus::Active)->select('id'))
            ->distinct()->orderBy('user_id')->limit(self::BATCH)->pluck('user_id');
        $reminded = 0;
        foreach (User::query()->findMany($userIds) as $user) {
            $reminded += $this->remind($user) ? 1 : 0;
        }

        return ['reminded' => $reminded, 'removed' => $removed];
    }

    private function remind(User $user): bool
    {
        $items = $this->idle()->where('user_id', $user->id)->with('variant.product')->orderBy('id')->get();
        $now = now()->startOfSecond();
        // Đánh dấu trước khi gửi để hai lượt cron chạy chồng nhau không gửi hai email.
        // Dùng toBase() để không đổi updated_at (mốc khách đụng vào giỏ lần cuối).
        $claimed = $this->idle()->whereKey($items->modelKeys())->toBase()->update(['reminded_at' => $now]);
        if ($claimed === 0) {
            return false;
        }

        try {
            Notification::send($user, new CartReminderVi($items, $now->copy()->addDays((int) config('shop.cart.remove_after_days'))));
        } catch (Throwable $e) {
            Log::warning('Gửi email nhắc giỏ hàng thất bại', ['user' => $user->id, 'error' => $e->getMessage()]);
            // Chưa báo được cho khách thì chưa tính là đã nhắc; lượt sau gửi lại.
            CartItem::query()->whereKey($items->modelKeys())->where('reminded_at', $now)->toBase()->update(['reminded_at' => null]);

            return false;
        }

        return true;
    }

    /** @return Builder<CartItem> */
    private function idle(): Builder
    {
        return CartItem::query()->whereNull('reminded_at')
            ->where('updated_at', '<=', now()->subDays((int) config('shop.cart.remind_after_days')));
    }
}
