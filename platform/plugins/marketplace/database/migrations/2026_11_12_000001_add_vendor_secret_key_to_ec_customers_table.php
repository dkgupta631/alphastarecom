<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ec_customers', 'vendor_secret_key')) {
            return;
        }

        Schema::table('ec_customers', function (Blueprint $table): void {
            $table->longText('vendor_secret_key')->nullable()->after('vendor_website_url');
        });
    }

    public function down(): void
    {
        Schema::table('ec_customers', fn (Blueprint $table) => $table->dropColumn('vendor_secret_key'));
    }
};
