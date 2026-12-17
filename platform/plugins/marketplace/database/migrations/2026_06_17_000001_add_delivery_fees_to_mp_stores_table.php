<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('mp_stores', 'delivery_fee_address')) {
            return;
        }

        Schema::table('mp_stores', function (Blueprint $table): void {
            $table->decimal('delivery_fee_address', 10, 2)->default(0)->comment('Delivery fee for Address delivery type')->after('deposit_percentage');
            $table->decimal('delivery_fee_store_pickup', 10, 2)->default(0)->comment('Delivery fee for Store Pickup delivery type')->after('delivery_fee_address');
            $table->decimal('delivery_fee_exhibition_booth', 10, 2)->default(0)->comment('Delivery fee for Exhibition Booth delivery type')->after('delivery_fee_store_pickup');
        });
    }

    public function down(): void
    {
        Schema::table('mp_stores', fn (Blueprint $table) => $table->dropColumn(['delivery_fee_address', 'delivery_fee_store_pickup', 'delivery_fee_exhibition_booth']));
    }
};
