<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acleda_payment_sessions', function (Blueprint $table): void {
            $table->timestamp('partner_callback_due_at')->nullable()->index();
            $table->unsignedInteger('partner_callback_attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('acleda_payment_sessions', function (Blueprint $table): void {
            $table->dropIndex(['partner_callback_due_at']);
            $table->dropColumn(['partner_callback_due_at', 'partner_callback_attempts']);
        });
    }
};
