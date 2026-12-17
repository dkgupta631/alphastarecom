<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ec_customers', 'is_international_vendor')) {
            Schema::table('ec_customers', function (Blueprint $table): void {
                $table->boolean('is_international_vendor')->default(false)->after('is_vendor');
            });
        }

        if (! Schema::hasColumn('mp_stores', 'international_logo')) {
            Schema::table('mp_stores', function (Blueprint $table): void {
                $table->string('international_logo')->nullable()->after('logo');
            });
        }
    }

    public function down(): void
    {
        Schema::table('mp_stores', fn (Blueprint $table) => $table->dropColumn('international_logo'));
        Schema::table('ec_customers', fn (Blueprint $table) => $table->dropColumn('is_international_vendor'));
    }
};
