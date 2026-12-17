<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ec_orders', 'security_deposit_txn')) {
            return;
        }

        Schema::table('ec_orders', function (Blueprint $table): void {
            $table->string('security_deposit_txn')->nullable()->after('delivery_type');
            $table->string('security_deposit_proof', 500)->nullable()->after('security_deposit_txn');
            $table->decimal('security_deposit_amount', 10, 2)->default(0)->after('security_deposit_proof');
        });
    }

    public function down(): void
    {
        Schema::table('ec_orders', fn (Blueprint $table) => $table->dropColumn(['security_deposit_txn', 'security_deposit_proof', 'security_deposit_amount']));
    }
};
