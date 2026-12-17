<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('coops')) {
            return;
        }

        Schema::create('coops', function (Blueprint $table): void {
            $table->id();
            $table->string('coop_id', 40)->unique()->nullable();
            $table->string('name');
            $table->string('govt_registration_id')->unique();
            $table->string('country_registered', 120);
            $table->text('address');
            $table->string('telephone_number', 60);
            $table->string('whatsapp_number', 60)->nullable();
            $table->string('telegram_number', 120)->nullable();
            $table->string('principal_contact_name', 150);
            $table->string('email')->unique();
            $table->string('organization_type', 60);
            $table->string('other_organization_type', 120)->nullable();
            $table->text('description');
            $table->string('sector', 150);
            $table->text('sector_description')->nullable();
            $table->string('logo')->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coops');
    }
};
