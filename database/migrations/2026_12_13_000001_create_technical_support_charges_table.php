<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * App\Services\TechnicalSupportCharge::ensureTable() used to be the only place this table was created.
     */
    public function up(): void
    {
        if (Schema::hasTable('technical_support_charges')) {
            return;
        }

        Schema::create('technical_support_charges', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 32)->index();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->string('email', 120);
            $table->string('name', 120)->nullable();
            $table->string('mobile', 30)->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3);
            $table->string('channel', 10)->nullable();
            $table->string('checkout_token', 120)->nullable()->index();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->string('status', 20)->default('PENDING')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technical_support_charges');
    }
};
