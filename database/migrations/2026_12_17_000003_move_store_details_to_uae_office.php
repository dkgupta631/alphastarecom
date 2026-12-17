<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Store details (Admin -> Ecommerce -> Settings -> Store) move from the old Malaysia office to the UAE office.
 * These feed invoices, order emails and the shipping origin. The primary store location
 * (still Botble's "Martfury" demo data) is updated to match.
 */
return new class extends Migration
{
    private const STORE = [
        'name' => 'AlphaStarEcom',
        'phone' => '+(971) 55 541 7598',
        'email' => 'nitin@alphastarsolutions.com',
        'address' => 'Compass Building, Al Shohada Road, AL Hamra Industrial Zone-FZ',
        'city' => 'Ras Al Khaimah',
        'state' => 'Ras Al Khaimah',
        'country' => 'AE',
    ];

    public function up(): void
    {
        $settings = [
            'ecommerce_store_phone' => self::STORE['phone'],
            'ecommerce_store_email' => self::STORE['email'],
            'ecommerce_store_address' => self::STORE['address'],
            'ecommerce_store_city' => self::STORE['city'],
            'ecommerce_store_state' => self::STORE['state'],
            'ecommerce_store_country' => self::STORE['country'],
        ];

        foreach ($settings as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now()]);
        }

        if (Schema::hasTable('ec_store_locators')) {
            $location = [
                'name' => self::STORE['name'],
                'email' => self::STORE['email'],
                'phone' => self::STORE['phone'],
                'address' => self::STORE['address'],
                'city' => self::STORE['city'],
                'state' => self::STORE['state'],
                'country' => self::STORE['country'],
                'updated_at' => now(),
            ];

            if (DB::table('ec_store_locators')->where('is_primary', 1)->exists()) {
                DB::table('ec_store_locators')->where('is_primary', 1)->update($location);
            } else {
                DB::table('ec_store_locators')->insert($location + [
                    'is_primary' => 1,
                    'is_shipping_location' => 1,
                    'created_at' => now(),
                ]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        // Data update only; restore the old values from a database backup if needed.
    }
};
