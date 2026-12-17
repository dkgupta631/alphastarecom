<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('ec_customers', 'vendor_secret_key')) {
            Schema::table('ec_customers', function (Blueprint $table): void {
                $table->longText('vendor_secret_key')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Existing null values cannot safely be converted to a required secret.
    }
};
