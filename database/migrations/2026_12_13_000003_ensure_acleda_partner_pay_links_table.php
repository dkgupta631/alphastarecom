<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 2026_11_18_000002_create_acleda_partner_pay_links is recorded as run in production,
     * but the table is missing there. Create it if it is absent.
     */
    public function up(): void
    {
        if (Schema::hasTable('acleda_partner_pay_links')) {
            return;
        }

        (require __DIR__.'/2026_11_18_000002_create_acleda_partner_pay_links.php')->up();
    }

    public function down(): void
    {
        // The table belongs to 2026_11_18_000002_create_acleda_partner_pay_links.
    }
};
