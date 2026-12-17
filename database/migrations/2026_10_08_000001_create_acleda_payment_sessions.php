<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acleda_payment_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('reference')->unique();
            $table->string('checkout_token', 120)->index();
            $table->string('mode', 30);
            $table->decimal('amount', 18, 2);
            $table->string('currency', 3);
            $table->string('status', 20)->default('PENDING');
            $table->json('context');
            $table->text('bank_session')->nullable();
            $table->string('bank_token_hash', 64)->nullable()->unique();
            $table->string('payment_reference_id')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acleda_payment_sessions');
    }
};
