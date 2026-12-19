<?php

namespace App\Console\Commands;

use App\Domain\Audit\Audit;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('shop:grant-admin {email : Email của tài khoản đã đăng ký}')]
#[Description('Cấp quyền quản trị cho một tài khoản và đăng xuất các phiên hiện có của tài khoản đó')]
class GrantAdmin extends Command
{
    public function handle(): int
    {
        $user = User::where('email', mb_strtolower($this->argument('email')))->first();
        if (! $user) {
            $this->error('Không tìm thấy tài khoản.');

            return self::FAILURE;
        }

        $user->forceFill(['role' => 'admin'])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        Audit::record('user.granted_admin', $user, ['email' => $user->email]);
        $this->info("Đã cấp quyền quản trị cho {$user->email}. Hãy đăng nhập lại.");

        return self::SUCCESS;
    }
}
