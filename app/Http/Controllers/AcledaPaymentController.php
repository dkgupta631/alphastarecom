<?php

namespace App\Http\Controllers;

use App\Models\AcledaPaymentSession;
use App\Services\Acleda\DirectPaymentRelay;
use App\Services\Acleda\PartnerPaymentCallback;
use App\Services\Acleda\PaymentService;
use App\Services\Acleda\Settings;
use App\Services\Acleda\XpayClient;
use Botble\Marketplace\Models\ExternalOrder;
use Botble\Marketplace\Services\ExternalOrderPayment;
use Botble\Payment\Supports\PaymentHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AcledaPaymentController
{
    /** Step 2: auto-submit the hosted form to ACLEDA paymentPage.jsp. */
    public function redirect(string $reference, PaymentService $service, XpayClient $bank, Settings $settings)
    {
        $session = AcledaPaymentSession::query()->where('reference', $reference)
            ->where('mode', PaymentService::MODE)->firstOrFail();

        if ($session->status !== 'PENDING' || empty($session->bank_session['sessionid'])) {
            return redirect()->to($service->resultUrl($session));
        }

        Settings::useForSession($session); // live or sandbox, same as when the payment was opened

        $b = $session->bank_session;
        $returnUrl = $service->returnUrl($session);
        $fields = [
            'merchantID' => $settings->get('merchant_id'),
            'sessionid' => $b['sessionid'],
            'paymenttokenid' => $b['paymenttokenid'],
            'description' => substr($settings->get('description'), 0, 16),
            'expirytime' => (string) $settings->get('expiry_minutes'),
            'amount' => $b['amount'] ?? $session->amount,
            'quantity' => '1',
            'item' => '1',
            'invoiceid' => $b['txid'],
            'currencytype' => $session->currency,
            'transactionID' => $b['txid'],
            'successUrlToReturn' => $returnUrl,
            'errorUrl' => $returnUrl,
        ];

        return response()->view('acleda::redirect', [
            'action' => $bank->paymentPageUrl(),
            'fields' => $fields,
            'session' => $session,
        ])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    /**
     * successUrlToReturn / errorUrl. The bank appends _paymentresult, _resultCode … — these are
     * only hints: the result is always taken from getTxnStatus. Runs outside the session stack, so a
     * cross-site return never replaces the customer's session cookie; it then 303s to a signed GET.
     */
    public function returned(string $reference, PaymentService $service)
    {
        $session = AcledaPaymentSession::query()->where('reference', $reference)
            ->where('mode', PaymentService::MODE)->firstOrFail();

        try {
            $session = $service->reconcile($session);
        } catch (\Throwable $e) {
            report($e); // connection problem: stays pending, customer can check again
        }

        return (new RedirectResponse($service->resultUrl($session), 303))
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    /** Step 3: bank server push notification. Unsigned → identify by token, verify with getTxnStatus. */
    public function callback(Request $request, PaymentService $service)
    {
        $input = $request->only(['_paymenttokenid', '_resultCode', '_paymentresult', '_paymenttype', '_amount', '_transactionid']);
        $direct = app(DirectPaymentRelay::class);
        if ($reference = $direct->referenceForToken((string) ($input['_paymenttokenid'] ?? ''))) {
            try {
                $state = $direct->reconcile($reference);
                $delivered = $direct->deliver($reference);

                return response()->json(['received' => true, 'status' => $state['status']], $delivered ? 200 : 503);
            } catch (\Throwable) {
                return response()->json(['received' => true, 'status' => 'PENDING'], 503);
            }
        }
        $session = $service->findByToken((string) ($input['_paymenttokenid'] ?? ''));

        if (! $session) {
            Log::warning('ACLEDA callback for unknown token', ['transaction_id' => $input['_transactionid'] ?? null]);

            return response()->json(['received' => false, 'message' => 'Unknown payment token'], 404);
        }

        $service->recordCallback($session, $input);

        try {
            $session = $service->reconcile($session);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['received' => true, 'status' => 'PENDING'], 503); // bank retries
        }

        return response()->json(['received' => true, 'status' => $session->status]);
    }

    /** Signed GET in the normal web stack: success page or a retry/pending page. */
    public function result(string $reference, PaymentService $service)
    {
        $session = AcledaPaymentSession::query()->where('reference', $reference)
            ->where('mode', PaymentService::MODE)->firstOrFail();

        if (! empty($session->context['partner_callback'])) {
            $delivery = app(PartnerPaymentCallback::class);
            $url = $delivery->browserReturn($session);
            abort_unless($url, 503, 'The payment result destination is unavailable.');

            $delivery->deliver($session);

            return redirect()->away($url)->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
        }

        if ($externalReference = ($session->context['external_reference'] ?? null)) {
            $external = ExternalOrder::query()
                ->where('reference', $externalReference)
                ->whereHas('order', fn ($query) => $query->where('token', $session->checkout_token))
                ->firstOrFail();

            return redirect()->away(app(ExternalOrderPayment::class)->returnUrl($external))
                ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
        }

        if ($session->status === 'PAID') {
            return redirect()->to(PaymentHelper::getRedirectURL($session->checkout_token));
        }

        return response()->view('acleda::result', [
            'session' => $session,
            'retryUrl' => PaymentHelper::getCancelURL($session->checkout_token),
            'checkUrl' => $service->returnUrl($session),
        ])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }
}
