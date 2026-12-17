<?php

namespace App\Services;

use Botble\Ecommerce\Facades\Cart;
use Botble\Ecommerce\Facades\OrderHelper;
use Botble\Ecommerce\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * VIP pay link: amounts below the cheapest catalogue product are charged as a
 * "Technical Support Charge".
 *
 * How it works (no ACLEDA code is touched):
 *  - one hidden product (SKU ALPHASTARECOM-TECH-SUPPORT, price 0.00) is put in the cart,
 *  - the whole requested amount becomes the pay-link "change", which the existing
 *    PaymentPageServiceProvider hooks add to the order and to the ACLEDA payment,
 *  - every charge is recorded in the technical_support_charges table
 *    (the callback URL stays in ec_customers.vendor_secret_key, like every VIP payment).
 */
class TechnicalSupportCharge
{
    public const SKU = 'ALPHASTARECOM-TECH-SUPPORT';

    public const NAME = 'Technical Support Charge';

    public const TABLE = 'technical_support_charges';

    public static function ensureTable(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            // The callback URL lives in ec_customers.vendor_secret_key (VIP pay-link flow), not here.
            if (Schema::hasColumn(self::TABLE, 'callback_url')) {
                Schema::table(self::TABLE, function (Blueprint $t): void {
                    $t->dropColumn('callback_url');
                });
            }

            return;
        }

        Schema::create(self::TABLE, function (Blueprint $t): void {
            $t->id();
            $t->string('reference', 32)->index();
            $t->unsignedBigInteger('customer_id')->nullable()->index();
            $t->string('email', 120);
            $t->string('name', 120)->nullable();
            $t->string('mobile', 30)->nullable();
            $t->decimal('amount', 15, 2);
            $t->string('currency', 3);
            $t->string('channel', 10)->nullable();
            $t->string('checkout_token', 120)->nullable()->index();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->unsignedBigInteger('store_id')->nullable();
            $t->string('status', 20)->default('PENDING')->index();
            $t->timestamps();
        });
    }

    /** The hidden 0.00 product that carries the charge through the normal checkout. */
    public static function product(): ?Product
    {
        $product = Product::query()->where('sku', self::SKU)->first();
        if ($product) {
            if ((string) $product->status !== 'published' || (float) $product->price != 0.0) {
                DB::table('ec_products')->where('id', $product->getKey())->update(['status' => 'published', 'price' => 0, 'sale_price' => null]);
                $product = Product::query()->find($product->getKey());
            }

            return $product;
        }

        // Same store and product type as the cheapest catalogue product, so the checkout behaves the same.
        $ref = DB::table('ec_products')
            ->where('status', 'published')
            ->where('is_variation', 0)
            ->where('price', '>', 0)
            ->orderBy('price')
            ->first();

        $now = now();
        $row = [
            'name' => self::NAME,
            'sku' => self::SKU,
            'status' => 'published',
            'price' => 0,
            'sale_price' => null,
            'is_variation' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $optional = [
            'description' => 'Technical support charge for VIP pay-link payments.',
            'content' => '',
            'images' => '[]',
            'quantity' => 0,
            'with_storehouse_management' => 0,
            'allow_checkout_when_out_of_stock' => 1,
            'stock_status' => 'in_stock',
            'is_featured' => 0,
            'order' => 0,
            'weight' => 0,
            'length' => 0,
            'wide' => 0,
            'height' => 0,
            'product_type' => $ref->product_type ?? 'physical',
            'store_id' => $ref->store_id ?? null,
            'approved_by' => $ref->approved_by ?? 0,
        ];
        foreach ($optional as $col => $val) {
            if (Schema::hasColumn('ec_products', $col)) {
                $row[$col] = $val;
            }
        }

        try {
            $id = DB::table('ec_products')->insertGetId($row);
        } catch (\Throwable $e) {
            Log::error('technical-support-charge: could not create product', ['error' => $e->getMessage()]);

            return null;
        }

        return Product::query()->find($id);
    }

    /**
     * Empties the cart and adds the support product.
     * Returns the store id the change must be charged on, or null when it cannot be done.
     */
    public static function addToCart(): ?int
    {
        $product = self::product();
        if (! $product) {
            return null;
        }

        $cart = Cart::instance('cart');
        $cart->destroy();

        try {
            OrderHelper::handleAddCart($product, new Request(['qty' => 1]));
        } catch (\Throwable $e) {
            Log::error('technical-support-charge: add-to-cart failed', ['product' => $product->getKey(), 'error' => $e->getMessage()]);
            $cart->destroy();

            return null;
        }

        if (! $cart->content()->firstWhere('id', $product->getKey())) {
            return null;
        }

        return (int) ($product->store_id ?? 0);
    }

    public static function record(array $data): void
    {
        try {
            self::ensureTable();
            $product = Product::query()->where('sku', self::SKU)->first();
            DB::table(self::TABLE)->insert([
                'reference' => (string) ($data['reference'] ?? ''),
                'customer_id' => $data['customer_id'] ?? null,
                'email' => (string) ($data['email'] ?? ''),
                'name' => $data['name'] ?? null,
                'mobile' => $data['mobile'] ?? null,
                'amount' => round((float) ($data['amount'] ?? 0), 2),
                'currency' => (string) ($data['currency'] ?? 'USD'),
                'channel' => $data['channel'] ?? null,
                'checkout_token' => $data['token'] ?? null,
                'product_id' => $product?->getKey(),
                'store_id' => $product?->store_id,
                'status' => 'PENDING',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('technical-support-charge: could not record charge', ['error' => $e->getMessage()]);
        }
    }

    /** Keeps the support product out of shop listings and search (cart/checkout look it up by id). */
    public static function hideFromShop($model, $filters = [], $params = [])
    {
        foreach ((array) ($params['condition'] ?? []) as $key => $cond) {
            if ($key === 'ec_products.id' || $key === 'id' || (is_array($cond) && in_array($cond[0] ?? null, ['ec_products.id', 'id'], true))) {
                return $model;
            }
        }

        return $model->where(function ($q): void {
            $q->whereNull('ec_products.sku')->orWhere('ec_products.sku', '!=', self::SKU);
        });
    }
}
