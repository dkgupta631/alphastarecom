<?php

namespace App\Services\Acleda;

use Illuminate\Http\Request;

class CharityPayLink
{
    public function verifiedIntent(Request $request): array
    {
        $data = $request->validate([
            'order_id' => ['required', 'string', 'regex:/^paylink-[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}$/D'],
            'amount' => ['required', 'string', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/D', 'numeric', 'gt:0'],
            'currency' => ['required', 'in:USD,KHR'],
            'channel' => ['required', 'in:card,khqr'],
            'expires' => ['required', 'integer'],
            'signature' => ['required', 'string', 'size:64'],
        ]);

        $url = config('charity_paylink.return_url');
        abort_unless(strlen(config('charity_paylink.secret')) >= 32
            && filter_var($url, FILTER_VALIDATE_URL)
            && parse_url($url, PHP_URL_SCHEME) === 'https'
            && parse_url($url, PHP_URL_QUERY) === null
            && parse_url($url, PHP_URL_FRAGMENT) === null, 503, 'Charity payments are unavailable.');

        $signed = self::signature('start', [$data['order_id'], $data['amount'], $data['currency'], $data['channel'], (string) $data['expires'], $url]);
        abort_unless(hash_equals($signed, $data['signature']), 403, 'Invalid charity payment link.');
        abort_if((int) $data['expires'] <= now()->timestamp, 410, 'This payment link expired. Start again on the charity website.');

        return $data;
    }

    public static function signature(string $purpose, array $fields): string
    {
        return hash_hmac('sha256', json_encode([$purpose, ...$fields], JSON_THROW_ON_ERROR), config('charity_paylink.secret'));
    }
}
