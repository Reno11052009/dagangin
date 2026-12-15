<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_returns', function (Blueprint $table) {
            $table->string('refund_status')->nullable()->after('status');
            $table->string('refund_method')->nullable()->after('refund_status');
            $table->decimal('refund_amount', 12, 2)->nullable()->after('refund_method');
            $table->string('refund_reference')->nullable()->after('refund_amount');
            $table->timestamp('refunded_at')->nullable()->after('refund_reference');
        });
    }

    public function down(): void
    {
        Schema::table('order_returns', function (Blueprint $table) {
            $table->dropColumn(['refund_status', 'refund_method', 'refund_amount', 'refund_reference', 'refunded_at']);
        });
    }
};
