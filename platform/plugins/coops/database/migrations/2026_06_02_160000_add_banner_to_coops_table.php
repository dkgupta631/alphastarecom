<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('coops', 'banner')) {
            return;
        }

        Schema::table('coops', function (Blueprint $table): void {
            $table->string('banner')->nullable()->after('logo');
        });
    }

    public function down(): void
    {
        Schema::table('coops', function (Blueprint $table): void {
            $table->dropColumn('banner');
        });
    }
};
