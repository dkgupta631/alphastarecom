<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * App\Services\Acleda\ApiCheckoutService::ensureSchema() used to be the only place this table was created.
     */
    public function up(): void
    {
        if (Schema::hasTable('acleda_api_transactions')) {
            return;
        }

        Schema::create('acleda_api_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('platform_code', 50);
            $table->string('reference', 100);
            $table->string('checkout_token', 120)->nullable()->index();
            $table->uuid('session_reference')->nullable()->index();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->boolean('customer_created')->default(false);
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3);
            $table->text('callback_url');
            $table->text('return_url')->nullable();
            $table->string('status', 20)->default('PENDING')->index();
            $table->json('order_ids')->nullable();
            $table->json('items')->nullable();
            $table->string('combo_hash', 64)->nullable()->index();
            $table->json('customer_payload')->nullable();
            $table->string('bank_txid', 64)->nullable();
            $table->string('bank_reference', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('callback_status', 20)->nullable();
            $table->string('callback_sent_status', 20)->nullable();
            $table->unsignedInteger('callback_attempts')->default(0);
            $table->unsignedSmallInteger('callback_http_code')->nullable();
            $table->text('callback_response')->nullable();
            $table->timestamp('callback_sent_at')->nullable();
            $table->timestamps();
            $table->unique(['platform_code', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acleda_api_transactions');
    }
};
