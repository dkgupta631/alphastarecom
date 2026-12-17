<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('it_suppliers')) {
            Schema::create('it_suppliers', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('contact_person')->nullable();
                $table->string('country')->nullable();
                $table->string('phone')->nullable();
                $table->string('status')->default('active');
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('it_proposal_in')) {
            Schema::create('it_proposal_in', function (Blueprint $table): void {
                $table->id();
                $table->string('proposal_no')->unique();
                $table->date('proposal_date');
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->string('supplier_name')->nullable();
                $table->string('supplier_email')->nullable();
                $table->string('supplier_contact_person')->nullable();
                $table->string('supplier_country')->nullable();
                $table->string('customer_name')->nullable();
                $table->string('customer_email')->nullable();
                $table->string('customer_contact_person')->nullable();
                $table->string('subject')->nullable();
                $table->text('description')->nullable();
                $table->date('closing_date');
                $table->string('currency', 10)->default('MYR');
                $table->decimal('isc_cost', 15, 2)->default(0);
                $table->decimal('our_cost', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->string('status')->default('draft');
                $table->string('trade_financing_status')->default('not_applied');
                $table->string('application_number')->nullable();
                $table->text('internal_remarks')->nullable();
                $table->text('approval_remarks')->nullable();
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('it_proposal_out')) {
            Schema::create('it_proposal_out', function (Blueprint $table): void {
                $table->id();
                $table->string('proposal_no')->unique();
                $table->date('proposal_date');
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->string('supplier_name')->nullable();
                $table->string('supplier_email')->nullable();
                $table->string('supplier_contact_person')->nullable();
                $table->string('customer_name')->nullable();
                $table->string('customer_email')->nullable();
                $table->string('customer_contact_person')->nullable();
                $table->string('subject');
                $table->text('description');
                $table->date('closing_date');
                $table->string('currency', 10)->default('MYR');
                $table->decimal('isc_cost', 15, 2)->default(0);
                $table->decimal('our_cost', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->string('status')->default('draft');
                $table->text('internal_remarks')->nullable();
                $table->text('approval_remarks')->nullable();
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('it_proposal_documents')) {
            Schema::create('it_proposal_documents', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('proposal_id');
                $table->string('proposal_type');
                $table->string('file_path');
                $table->string('file_name');
                $table->string('description')->nullable();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('it_proposal_documents');
        Schema::dropIfExists('it_proposal_out');
        Schema::dropIfExists('it_proposal_in');
        Schema::dropIfExists('it_suppliers');
    }
};
