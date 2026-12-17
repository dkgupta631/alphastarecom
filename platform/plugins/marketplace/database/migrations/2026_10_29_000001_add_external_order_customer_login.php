<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mp_external_orders', fn (Blueprint $table) => $table->boolean('require_customer_login')->default(false));
    }

    public function down(): void
    {
        Schema::table('mp_external_orders', fn (Blueprint $table) => $table->dropColumn('require_customer_login'));
    }
};
