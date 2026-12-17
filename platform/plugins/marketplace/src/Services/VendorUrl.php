<?php

namespace Botble\Marketplace\Services;

use Illuminate\Validation\ValidationException;

class VendorUrl
{
    public static function parts(?string $url): ?array
    {
        if (! $url || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)
            || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $parts = parse_url($url);
        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            return null;
        }
        $parts['scheme'] = strtolower($parts['scheme']);
        $parts['host'] = strtolower($parts['host']);
        $parts['port'] = $parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80);
        return $parts;
    }

    public static function sameHost(?string $left, ?string $right): bool
    {
        $a = self::parts($left); $b = self::parts($right);
        return $a && $b && $a['host'] === $b['host'];
    }

    public static function sameOrigin(?string $left, ?string $right): bool
    {
        $a = self::parts($left); $b = self::parts($right);
        return $a && $b && $a['scheme'] === $b['scheme'] && $a['host'] === $b['host'] && $a['port'] === $b['port'];
    }

    public static function validateWebsite(?string $url, string $field = 'vendor_website_url'): void
    {
        if (! self::parts($url)) {
            throw ValidationException::withMessages([$field => 'A valid HTTP(S) vendor website URL without credentials or fragments is required.']);
        }
    }

    public static function validateReturn(string $website, ?string $return): void
    {
        if (! self::sameOrigin($website, $return)) {
            throw ValidationException::withMessages(['return_url' => 'Payment return URL must use the registered vendor scheme, exact hostname and port. Subdomains are not allowed.']);
        }
    }
}
