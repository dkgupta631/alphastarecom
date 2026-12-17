<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ec_customers', fn (Blueprint $table) => $table->string('vendor_website_url', 2048)->nullable());
        Schema::table('mp_vendor_api_keys', function (Blueprint $table): void {
            $table->string('vendor_url', 2048)->nullable();
            $table->string('return_url', 2048)->nullable();
        });
        Schema::table('mp_external_orders', function (Blueprint $table): void {
            $table->string('source_url', 2048)->nullable();
            $table->string('return_url', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mp_external_orders', fn (Blueprint $table) => $table->dropColumn(['source_url', 'return_url']));
        Schema::table('mp_vendor_api_keys', fn (Blueprint $table) => $table->dropColumn(['vendor_url', 'return_url']));
        Schema::table('ec_customers', fn (Blueprint $table) => $table->dropColumn('vendor_website_url'));
    }
};
