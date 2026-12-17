<?php

namespace App\Services\Acleda;

use App\Models\AcledaPaymentSession;
use Botble\Ecommerce\Models\Customer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class Settings
{
    public const CHANNELS = ['khqr', 'card'];

    private const SECRET_FIELDS = ['merchant_id', 'login_id', 'password', 'secret'];

    /** .env/config first; falls back to credentials saved earlier in Admin > Payment methods (encrypted). */
    /** 'live' = default for every customer; 'sandbox' = only customers listed in ACLEDA_SANDBOX_EMAILS. */
    private static string $profile = 'live';

    private const SANDBOX_KEYS = ['base_url', 'merchant_path', 'merchant_name', 'merchant_id', 'login_id', 'password', 'secret'];

    public static function profile(): string
    {
        return self::$profile;
    }

    public static function useProfile(?string $profile): void
    {
        self::$profile = $profile === 'sandbox' ? 'sandbox' : 'live';
    }

    public static function isSandboxEmail(?string $email): bool
    {
        $email = strtolower(trim((string) $email));
        if ($email === '') {
            return false;
        }
        $list = array_filter(array_map(fn ($e) => strtolower(trim($e)), explode(',', (string) config('acleda.sandbox_emails', ''))));

        return in_array($email, $list, true);
    }

    public static function payLinkProfile(): ?string
    {
        $profile = config('acleda.paylink_profile');

        return in_array($profile, ['sandbox', 'live'], true) ? $profile : null;
    }

    public static function profileForCustomer($customerId): string
    {
        $email = $customerId ? Customer::query()->whereKey($customerId)->value('email') : null;

        return self::isSandboxEmail($email) ? 'sandbox' : 'live';
    }

    /** Uses the profile saved on the payment attempt (falls back to the customer's email). */
    public static function useForSession(AcledaPaymentSession $session): string
    {
        $env = $session->context['acleda_env'] ?? null;
        self::useProfile(in_array($env, ['live', 'sandbox'], true) ? $env : self::profileForCustomer($session->context['customer_id'] ?? null));

        return self::$profile;
    }

    public function get(string $key): string
    {
        if (self::$profile === 'sandbox' && in_array($key, self::SANDBOX_KEYS, true)) {
            $value = (string) config('acleda.sandbox.'.$key, '');
            if ($value !== '' || ! in_array($key, [...self::SECRET_FIELDS, 'merchant_path'], true)) {
                return $value;
            }

            // Empty sandbox credential: use the one saved in Admin > Payment methods (never the Live value).
            return $this->stored($key);
        }

        $value = (string) config('acleda.'.$key, '');
        if ($value !== '' || ! in_array($key, [...self::SECRET_FIELDS, 'merchant_path'], true)) {
            return $value;
        }

        return $this->stored($key);
    }

    private function stored(string $key): string
    {
        $stored = (string) get_payment_setting($key, 'acleda', '');
        if ($stored !== '' && in_array($key, self::SECRET_FIELDS, true)) {
            try {
                return Crypt::decryptString($stored);
            } catch (\Throwable) {
                return '';
            }
        }

        return $stored;
    }

    public function configured(): bool
    {
        if (! config('acleda.enabled')) {
            return false;
        }
        foreach (['base_url', 'merchant_path', 'merchant_id', 'login_id', 'password', 'secret'] as $key) {
            if ($this->get($key) === '') {
                return false;
            }
        }

        return (bool) preg_match('/^[A-Za-z0-9_-]+$/D', $this->get('merchant_path'))
            && str_starts_with($this->get('base_url'), 'https://');
    }

    /** Shown on checkout only when configured and the store currency is USD or KHR. */
    public function available(): bool
    {
        // Shoppers browsing in EUR/GBP still get ACLEDA: the order total is then charged in the
        // store's base currency (USD), see AcledaServiceProvider::inAcledaCurrency().
        return $this->configured()
            && (in_array(strtoupper((string) get_application_currency()?->title), PaymentService::CURRENCIES, true)
                || in_array(strtoupper((string) cms_currency()->getDefaultCurrency()?->title), PaymentService::CURRENCIES, true));
    }

    public function assertAvailable(): void
    {
        if (! $this->configured()) {
            throw ValidationException::withMessages(['payment_method' => 'ACLEDA payment is not available right now.']);
        }
    }

    public static function channel(?string $channel): string
    {
        return in_array($channel, self::CHANNELS, true) ? $channel : 'khqr';
    }

    /** One hosted ACLEDA payment covers the whole checkout, so every store must use it. */
    public static function validateStoreMethods(?string $global, array $stores): void
    {
        if (($global === 'acleda' || in_array('acleda', $stores, true))
            && ($global !== 'acleda' || array_diff($stores, ['acleda']))) {
            throw ValidationException::withMessages(['payment_method' => 'Select the same ACLEDA option for every store in this checkout, or use another payment method.']);
        }
    }
}
