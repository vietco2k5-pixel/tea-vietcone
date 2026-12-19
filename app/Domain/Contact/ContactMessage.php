<?php

namespace App\Domain\Contact;

use Illuminate\Database\Eloquent\Model;

/** Tin nhắn khách gửi từ trang Liên hệ; quản trị viên xem và đánh dấu đã xử lý. */
class ContactMessage extends Model
{
    protected $fillable = ['user_id', 'name', 'email', 'phone', 'message', 'status'];
}
