<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('payments', 'payment_reference_id')) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->string('payment_reference_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Existing null references must not be replaced with fabricated values.
    }
};
