<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acleda_partner_pay_links', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('vendor_key_id');
            $table->string('order_id', 64);
            $table->char('idempotency_hash', 64);
            $table->char('request_hash', 64);
            $table->text('token');
            $table->timestamp('expires_at');
            $table->unique(['store_id', 'idempotency_hash'], 'acleda_pay_link_retry_unique');
            $table->unique(['store_id', 'order_id'], 'acleda_pay_link_order_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acleda_partner_pay_links');
    }
};
