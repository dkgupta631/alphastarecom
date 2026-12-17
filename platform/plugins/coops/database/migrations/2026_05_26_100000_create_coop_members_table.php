<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('coop_members')) {
            return;
        }

        Schema::create('coop_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coop_id')->constrained('coops')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('phone', 60);
            $table->string('designation', 150);
            $table->string('profile_image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['coop_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coop_members');
    }
};
