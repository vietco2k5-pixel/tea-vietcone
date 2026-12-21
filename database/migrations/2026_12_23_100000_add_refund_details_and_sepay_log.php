<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hủy đơn có lý do cố định và tài khoản nhận hoàn tiền; hoàn tiền phân biệt hoàn đơn với hoàn tiền chuyển trùng;
 * nhật ký giao dịch SePay để quản trị viên thấy webhook có đến hay không.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_cancellation_requests', function (Blueprint $t) {
            $t->string('reason_code', 40)->nullable()->after('user_id');
            $t->string('refund_bank', 20)->nullable();
            $t->string('refund_account_no', 30)->nullable();
            $t->string('refund_account_name', 100)->nullable();
        });

        Schema::table('refunds', function (Blueprint $t) {
            // order: hoàn tiền của đơn (tính vào trạng thái thanh toán); duplicate: trả lại tiền khách chuyển trùng/thừa.
            $t->string('kind', 20)->default('order')->after('payment_id');
            $t->string('source_reference', 64)->nullable()->unique(); // mã giao dịch ngân hàng sinh ra khoản hoàn (chống tạo trùng)
            $t->string('bank', 20)->nullable();
            $t->string('account_no', 30)->nullable();
            $t->string('account_name', 100)->nullable();
        });

        Schema::create('sepay_transactions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sepay_id')->nullable()->index();
            $t->string('source', 10); // webhook | api
            $t->string('transfer_type', 5);
            $t->unsignedBigInteger('amount');
            $t->string('order_code', 20)->nullable();
            $t->string('reference_code', 64)->nullable();
            $t->string('content', 255)->nullable();
            $t->string('outcome', 40);
            $t->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sepay_transactions');
        Schema::table('refunds', function (Blueprint $t) {
            $t->dropUnique(['source_reference']);
            $t->dropColumn(['kind', 'source_reference', 'bank', 'account_no', 'account_name']);
        });
        Schema::table('order_cancellation_requests', function (Blueprint $t) {
            $t->dropColumn(['reason_code', 'refund_bank', 'refund_account_no', 'refund_account_name']);
        });
    }
};
