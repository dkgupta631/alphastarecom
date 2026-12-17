<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('mp_stores', 'vendor_payment_methods')) {
            return;
        }

        Schema::table('mp_stores', function (Blueprint $table): void {
            $table->longText('vendor_payment_methods')->nullable()->after('delivery_fee_exhibition_booth');
        });
    }

    public function down(): void
    {
        Schema::table('mp_stores', fn (Blueprint $table) => $table->dropColumn('vendor_payment_methods'));
    }
};
