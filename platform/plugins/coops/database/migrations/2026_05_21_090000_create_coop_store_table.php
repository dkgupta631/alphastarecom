<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('coop_store')) {
            return;
        }

        Schema::create('coop_store', function (Blueprint $table): void {
            $table->foreignId('coop_id')->constrained('coops')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('mp_stores')->cascadeOnDelete();
            $table->primary(['coop_id', 'store_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coop_store');
    }
};
