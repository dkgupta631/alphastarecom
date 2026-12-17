<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ec_invoices', 'delivery_type')) {
            return;
        }

        Schema::table('ec_invoices', function (Blueprint $table): void {
            $table->string('delivery_type', 50)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('ec_invoices', fn (Blueprint $table) => $table->dropColumn('delivery_type'));
    }
};
