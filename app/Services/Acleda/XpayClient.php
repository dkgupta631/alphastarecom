<?php

namespace App\Services\Acleda;

use App\Models\AcledaPaymentSession;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * ACLEDA XPAY E-Commerce (KHQR + Card Scheme) — Secure Web Redirect.
 *  Step 1  openSessionV2   (server -> bank)
 *  Step 2  POST form to paymentPage.jsp (browser -> bank)
 *  Step 3  bank pushes callback to merchant (unsigned: always re-verified)
 *  Step 4  getTxnStatus    (server -> bank, authoritative result)
 */
class XpayClient
{
    public function __construct(private Settings $settings) {}

    /** Uppercase HEX HMAC-SHA512 of merchantID + loginId + password + (txid | paymentTokenid). */
    public function hash(string $identifier): string
    {
        $s = $this->settings;

        return strtoupper(hash_hmac('sha512',
            $s->get('merchant_id').$s->get('login_id').$s->get('password').$identifier,
            $s->get('secret')));
    }

    public function baseUrl(): string
    {
        return rtrim($this->settings->get('base_url'), '/').'/'.$this->settings->get('merchant_path');
    }

    public function paymentPageUrl(): string
    {
        return $this->baseUrl().'/'.$this->settings->get('payment_page');
    }

    private function call(string $method, array $payload): array
    {
        $response = Http::acceptJson()->asJson()
            ->connectTimeout((int) $this->settings->get('connect_timeout'))
            ->timeout((int) $this->settings->get('request_timeout'))
            ->withoutRedirecting()
            ->post($this->baseUrl().'/'.$this->settings->get('api_path').'/'.$method, $payload);

        if (! $response->successful() || ! is_array($response->json())) {
            Log::warning('ACLEDA XPAY HTTP error', ['method' => $method, 'status' => $response->status()]);

            throw new RuntimeException('ACLEDA could not be reached (HTTP '.$response->status().'). Check that the server IP is whitelisted by the bank.');
        }

        $json = $response->json();

        return $json['result'] ?? $json;
    }

    /** Step 1: openSessionV2. paymentCard "1" = card (ACLEDA Pay), "0" = KHQR. */
    public function openSession(AcledaPaymentSession $session, string $channel): array
    {
        Settings::useForSession($session); // environment saved when this payment was created
        // VIP pay link: use the reference from the payment form so ACLEDA shows the same one
        $vipReference = (string) ($session->context['vip_reference'] ?? '');
        $txid = preg_match('/^[A-Za-z0-9]{16}$/', $vipReference)
            ? $vipReference
            : strtoupper(Str::random(16)); // bank limit: 16 alphanumeric
        $amount = $session->currency === 'KHR'
            ? (string) (int) round((float) $session->amount)
            : number_format((float) $session->amount, 2, '.', '');

        $transaction = [
            'txid' => $txid,
            'purchaseAmount' => $amount,
            'purchaseCurrency' => $session->currency,
            'purchaseDate' => now('UTC')->format('d-m-Y'),
            'purchaseDesc' => substr($this->settings->get('description'), 0, 16),
            'invoiceid' => $txid,
            'item' => '1',
            'quantity' => '1',
            'expiryTime' => (string) $this->settings->get('expiry_minutes'),
            'paymentCard' => $channel === 'card' ? '1' : '0',
        ];

        $result = $this->call('openSessionV2', [
            'loginId' => $this->settings->get('login_id'),
            'password' => $this->settings->get('password'),
            'merchantID' => $this->settings->get('merchant_id'),
            'hash' => $this->hash($txid),
            'xpayTransaction' => $transaction,
        ]);

        if ((string) ($result['code'] ?? '') !== '0' || empty($result['sessionid']) || empty($result['xTran']['paymentTokenid'])) {
            $code = preg_replace('/[^0-9-]/', '', (string) ($result['code'] ?? ''));
            Log::warning('ACLEDA openSessionV2 rejected', ['code' => $code, 'details' => $result['errorDetails'] ?? null, 'channel' => $channel]);
            $hint = match ($code) {
                '-42' => 'The bank must configure the merchant card fee.',
                '-119' => 'Ask the bank to verify the merchant application.',
                '-5547' => 'Verify the merchant credentials and HMAC secret.',
                default => 'Check merchant credentials and bank IP whitelisting.',
            };

            throw new RuntimeException('ACLEDA rejected session creation (code '.($code ?: 'unknown').'). '.$hint);
        }

        return [
            'txid' => $txid,
            'channel' => $channel,
            'amount' => $amount,
            'sessionid' => $result['sessionid'],
            'paymenttokenid' => $result['xTran']['paymentTokenid'],
        ];
    }

    /** Step 4: getTxnStatus. */
    public function status(AcledaPaymentSession $session): array
    {
        Settings::useForSession($session); // same profile the payment was opened with
        $token = $session->bank_session['paymenttokenid'];

        return $this->call('getTxnStatus', [
            'loginId' => $this->settings->get('login_id'),
            'password' => $this->settings->get('password'),
            'merchantId' => $this->settings->get('merchant_id'),
            'merchantName' => $this->settings->get('merchant_name'),
            'hash' => $this->hash($token),
            'paymentTokenid' => $token,
        ]);
    }
}
