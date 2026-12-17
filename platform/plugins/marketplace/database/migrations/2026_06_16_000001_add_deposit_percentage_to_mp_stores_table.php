<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('mp_stores', 'deposit_percentage')) {
            return;
        }

        Schema::table('mp_stores', function (Blueprint $table): void {
            $table->decimal('deposit_percentage', 5, 2)->nullable()->after('tax_state');
        });
    }

    public function down(): void
    {
        Schema::table('mp_stores', fn (Blueprint $table) => $table->dropColumn('deposit_percentage'));
    }
};
