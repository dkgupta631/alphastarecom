<?php

namespace App\Http\Controllers;

use App\Models\AcledaApiTransaction;
use App\Models\AcledaPaymentSession;
use App\Services\Acleda\ApiCheckoutService;
use App\Services\Acleda\PaymentService;
use Botble\Ecommerce\Models\Order;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * AlphaStarEcom Payment API (ACLEDA Pay)
 *  GET|POST /api/acleda/v1/checkout       create order + ACLEDA Pay session (GET = redirect, POST = JSON)
 *  GET|POST /api/acleda/v1/status         current status (also re-checks ACLEDA and retries the callback)
 *  GET|POST /api/acleda/v1/callback-test  test receiver on khbiz.org
 */
class AcledaApiController
{
    public function checkout(Request $request, ApiCheckoutService $api, PaymentService $payments)
    {
        if (! config('acleda_api.enabled')) {
            return $this->error('API_DISABLED', 'The payment API is disabled.', 503);
        }
        $api->ensureSchema();

        $v = Validator::make($request->all(), [
            'reference' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:\-\/]+$/'],
            'amount' => ['required', 'numeric', 'min:'.config('acleda_api.min_amount', 0.01), 'max:'.config('acleda_api.max_amount', 10000)],
            'callbackurl' => ['required', 'url', 'max:2000'],
            'platform_code' => ['required', 'string', 'max:50'],
            'customer_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191'],
            'mobile' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 \-]{6,20}$/'],
            'return_url' => ['nullable', 'url', 'max:2000'],
            'signature' => ['nullable', 'string', 'max:128'],
        ]);
        if ($v->fails()) {
            return $this->error('VALIDATION_ERROR', $v->errors()->first(), 422, $v->errors()->toArray());
        }
        $in = $v->validated();

        $platform = $api->platform($in['platform_code']);
        if (! $platform) {
            return $this->error('INVALID_PLATFORM', 'Unknown or inactive platform_code.', 401);
        }

        $currency = $api->currency();
        $scale = $currency === 'KHR' ? 1 : 100;
        $minor = (int) round(((float) $in['amount']) * $scale);
        if (abs($minor / $scale - (float) $in['amount']) > 0.000001) {
            return $this->error('INVALID_AMOUNT', $currency === 'KHR' ? 'KHR amounts must be whole numbers.' : 'Amount can have at most 2 decimals.', 422);
        }
        $amount = $currency === 'KHR' ? (string) $minor : number_format($minor / 100, 2, '.', '');

        $base = ApiCheckoutService::signatureBase($platform['code'], $in['reference'], $amount, $in['callbackurl']);
        if (! $api->verifySignature($platform, $base, $in['signature'] ?? null)) {
            return $this->error('INVALID_SIGNATURE', 'Signature is missing or invalid.', 401);
        }
        if (! $api->urlAllowed($in['callbackurl'], $platform)) {
            return $this->error('INVALID_CALLBACK_URL', 'callbackurl must be a public HTTPS URL on a host allowed for this platform.', 422);
        }
        if (! empty($in['return_url']) && ! $api->urlAllowed($in['return_url'], $platform)) {
            return $this->error('INVALID_RETURN_URL', 'return_url must be a public HTTPS URL on a host allowed for this platform.', 422);
        }

        // Idempotency: same platform + reference returns / reopens the same transaction
        $tx = AcledaApiTransaction::query()->where('platform_code', $platform['code'])->where('reference', $in['reference'])->first();
        if ($tx) {
            if (abs((float) $tx->amount - (float) $amount) > 0.001) {
                return $this->error('REFERENCE_EXISTS', 'This reference was already used with a different amount.', 409);
            }
            if ($tx->status === 'PAID') {
                return $this->respond($request, $tx, null, 'ALREADY_PAID', 409);
            }
            try {
                [$session, $url] = $this->currentOrNewSession($tx, $api, $payments);
            } catch (\Throwable $e) {
                return $this->startFailed($e);
            }

            return $this->respond($request, $tx->fresh(), $url, null, 200, $session);
        }

        try {
            $catalogue = $api->catalogue($currency);
            $combo = $api->pickCombination($catalogue, $minor);
        } catch (\Throwable $e) {
            report($e);

            return $this->error('CATALOGUE_ERROR', 'Products could not be loaded.', 500);
        }
        if (! $combo) {
            return $this->error('AMOUNT_NOT_MATCHABLE', 'No combination of catalogue products matches this amount exactly.', 422);
        }

        try {
            $tx = DB::transaction(function () use ($api, $in, $platform, $combo, $catalogue, $currency, $amount) {
                [$customer, $created] = $api->resolveCustomer(trim($in['customer_name']), $in['email'], $in['mobile']);
                [$orderIds, $token, $items] = $api->createOrders($customer, $combo, $catalogue, $currency, $platform['code'], $in['reference']);
                ksort($combo);

                return AcledaApiTransaction::query()->create([
                    'platform_code' => $platform['code'],
                    'reference' => $in['reference'],
                    'checkout_token' => $token,
                    'customer_id' => $customer->id,
                    'customer_created' => $created,
                    'amount' => $amount,
                    'currency' => $currency,
                    'callback_url' => $in['callbackurl'],
                    'return_url' => $in['return_url'] ?? null,
                    'status' => 'PENDING',
                    'order_ids' => $orderIds,
                    'items' => $items,
                    'combo_hash' => hash('sha256', json_encode($combo)),
                    'customer_payload' => ['name' => $in['customer_name'], 'email' => $in['email'], 'mobile' => $in['mobile']],
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return $this->error('REFERENCE_EXISTS', 'This reference is already being processed.', 409);
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        } catch (\Throwable $e) {
            report($e);

            return $this->error('ORDER_ERROR', 'The order could not be created.', 500);
        }

        try {
            [$session, $url] = $api->openPayment($tx);
        } catch (\Throwable $e) {
            $tx->update(['status' => 'NOT_STARTED']); // same reference can be retried

            return $this->startFailed($e);
        }

        return $this->respond($request, $tx->fresh(), $url, null, 201, $session);
    }

    public function status(Request $request, ApiCheckoutService $api)
    {
        $api->ensureSchema();
        $platform = $api->platform($request->input('platform_code'));
        if (! $platform) {
            return $this->error('INVALID_PLATFORM', 'Unknown or inactive platform_code.', 401);
        }
        $reference = (string) $request->input('reference', '');
        $base = $platform['code'].'|'.$reference;
        if (! $api->verifySignature($platform, $base, $request->input('signature'))) {
            return $this->error('INVALID_SIGNATURE', 'Signature is missing or invalid.', 401);
        }
        $tx = AcledaApiTransaction::query()->where('platform_code', $platform['code'])->where('reference', $reference)->first();
        if (! $tx) {
            return $this->error('NOT_FOUND', 'Transaction not found.', 404);
        }

        $tx = $api->refresh($tx);

        return response()->json(['success' => true] + $api->payload($tx) + [
            'callback' => [
                'status' => $tx->callback_status,
                'delivered_status' => $tx->callback_sent_status,
                'attempts' => $tx->callback_attempts,
                'http_code' => $tx->callback_http_code,
                'last_attempt_at' => $tx->callback_sent_at?->toIso8601String(),
            ],
        ]);
    }

    /** Receiver for testing callbacks on khbiz.org. GET shows the last received (non-personal fields). */
    public function callbackTest(Request $request)
    {
        if ($request->isMethod('post')) {
            $data = $request->json()->all() ?: $request->all();
            Log::info('Payment API callback-test received', ['reference' => $data['reference'] ?? null, 'status' => $data['status'] ?? null]);
            $list = Cache::get('acleda_api_callback_test', []);
            array_unshift($list, [
                'received_at' => now()->toIso8601String(),
                'platform_code' => $data['platform_code'] ?? null,
                'reference' => $data['reference'] ?? null,
                'status' => $data['status'] ?? null,
                'amount' => $data['amount'] ?? null,
                'currency' => $data['currency'] ?? null,
                'order_codes' => $data['order_codes'] ?? null,
                'signature_header' => $request->header('X-KHBiz-Signature') ? 'present' : 'absent',
            ]);
            Cache::put('acleda_api_callback_test', array_slice($list, 0, 20), now()->addDays(7));

            return response()->json(['received' => true]);
        }

        return response()->json(['last_callbacks' => Cache::get('acleda_api_callback_test', [])]);
    }

    /* ---------------------------------------------------------------- helpers */

    private function currentOrNewSession(AcledaApiTransaction $tx, ApiCheckoutService $api, PaymentService $payments): array
    {
        $session = $tx->session_reference
            ? AcledaPaymentSession::query()->where('reference', $tx->session_reference)->first() : null;

        if ($session && $session->status === 'PENDING' && $session->expires_at?->isFuture()) {
            return [$session, $payments->redirectUrl($session)];
        }

        return $api->openPayment($tx); // expired / failed / cancelled attempt: new ACLEDA session, same orders
    }

    private function startFailed(\Throwable $e)
    {
        if ($e instanceof ValidationException) {
            return $this->error('PAYMENT_NOT_STARTED', $e->validator->errors()->first(), 422);
        }
        report($e);

        return $this->error('GATEWAY_ERROR', 'ACLEDA payment could not be started. Please try again later.', 502);
    }

    private function wantsRedirect(Request $request): bool
    {
        if ($request->input('format') === 'json') {
            return false;
        }

        return $request->isMethod('get') || $request->boolean('redirect');
    }

    private function respond(Request $request, AcledaApiTransaction $tx, ?string $url, ?string $code = null, int $http = 200, ?AcledaPaymentSession $session = null)
    {
        if ($url && $this->wantsRedirect($request)) {
            return redirect()->away($url, 302)->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
        }

        $orders = Order::query()->whereIn('id', (array) $tx->order_ids)->get(['id', 'code', 'amount']);

        return response()->json(array_filter([
            'success' => $code === null,
            'error_code' => $code,
            'status' => $tx->status,
            'platform_code' => $tx->platform_code,
            'reference' => $tx->reference,
            'transaction_id' => $tx->session_reference,
            'amount' => number_format((float) $tx->amount, 2, '.', ''),
            'currency' => $tx->currency,
            'customer_id' => $tx->customer_id,
            'customer_created' => (bool) $tx->customer_created,
            'orders' => $orders->map(fn ($o) => ['code' => $o->code, 'amount' => number_format((float) $o->amount, 2, '.', '')])->all(),
            'items' => $tx->items,
            'payment_url' => $url,
            'expires_at' => $session?->expires_at?->toIso8601String(),
        ], fn ($v) => $v !== null), $http)->header('Cache-Control', 'no-store');
    }

    private function error(string $code, string $message, int $http, array $errors = [])
    {
        return response()->json(array_filter([
            'success' => false,
            'error_code' => $code,
            'message' => $message,
            'errors' => $errors ?: null,
        ], fn ($v) => $v !== null), $http);
    }
}
