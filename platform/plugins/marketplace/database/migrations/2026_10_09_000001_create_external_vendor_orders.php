<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mp_vendor_api_keys', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('store_id')->index();
            $table->string('name', 80);
            $table->string('key_hash', 64)->unique();
            $table->string('key_prefix', 16);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
        Schema::create('mp_external_orders', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->uuid('reference')->unique();
            $table->unsignedBigInteger('store_id')->index();
            $table->unsignedBigInteger('order_id')->unique();
            $table->unsignedBigInteger('api_key_id');
            $table->string('source', 50);
            $table->string('external_order_id', 100);
            $table->string('idempotency_key', 100);
            $table->string('payload_hash', 64);
            $table->string('currency', 3);
            $table->json('external_customer')->nullable();
            $table->json('payment_actor')->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'source', 'external_order_id'], 'mp_external_order_source_unique');
            $table->unique(['store_id', 'idempotency_key'], 'mp_external_order_retry_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mp_external_orders');
        Schema::dropIfExists('mp_vendor_api_keys');
    }
};
