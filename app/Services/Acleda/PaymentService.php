<?php

namespace App\Services\Acleda;

use App\Models\AcledaPaymentSession;
use Botble\Ecommerce\Facades\OrderHelper;
use Botble\Ecommerce\Models\Customer;
use Botble\Ecommerce\Models\Order;
use Botble\Payment\Enums\PaymentStatusEnum;
use Botble\Payment\Models\Payment;
use Botble\Payment\Supports\PaymentHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PaymentService
{
    public const MODE = 'xpay';

    /** Currencies ACLEDA can charge in. */
    public const CURRENCIES = ['USD', 'KHR'];

    public function __construct(private Settings $settings, private XpayClient $bank) {}

    /** Creates a local attempt and opens the bank session (Step 1). */
    public function create(array $data, string $channel, ?array $partnerCallback = null): AcledaPaymentSession
    {
        $acledaEnv = ($partnerCallback || ! empty($data['external_checkout']))
            ? Settings::payLinkProfile()
            : Settings::profileForCustomer($data['customer_id'] ?? null);
        if ($acledaEnv === null) {
            throw ValidationException::withMessages(['payment_method' => 'The ACLEDA environment for payment links is not configured.']);
        }

        Settings::useProfile($acledaEnv);
        $this->settings->assertAvailable();
        $channel = Settings::channel($channel);

        $amount = (float) ($data['amount'] ?? 0);
        $currency = strtoupper((string) ($data['currency'] ?? ''));
        if (! is_finite($amount) || $amount <= 0 || ! in_array($currency, self::CURRENCIES, true)) {
            throw ValidationException::withMessages(['payment_method' => 'ACLEDA accepts USD or KHR amounts only.']);
        }

        $orderIds = array_unique(array_map('intval', (array) ($data['order_id'] ?? [])));
        $orders = Order::query()->whereIn('id', $orderIds)->get();
        if ($orders->isEmpty() || $orders->count() !== count($orderIds)) {
            throw ValidationException::withMessages(['payment_method' => 'The checkout orders could not be verified.']);
        }
        foreach ($orders as $order) {
            if ($order->is_finished || (int) $order->user_id !== (int) ($data['customer_id'] ?? 0)) {
                throw ValidationException::withMessages(['payment_method' => 'This order is no longer available for payment.']);
            }
        }

        if ($partnerCallback && ($orders->contains(fn ($order) => $order->token !== $data['checkout_token'])
            || abs((float) $orders->sum('amount') - $amount) > 0.00001)) {
            throw ValidationException::withMessages(['payment_method' => 'The payment amount does not match the partner orders.']);
        }

        // A retry (or a switch KHQR <-> card) must first make sure an earlier attempt was not paid.
        $pending = AcledaPaymentSession::query()->where('checkout_token', $data['checkout_token'])
            ->where('mode', self::MODE)->where('status', 'PENDING')->get();
        foreach ($pending as $attempt) {
            try {
                $attempt = $this->reconcile($attempt);
            } catch (\Throwable $e) {
                report($e);
            }
            if ($attempt->status === 'PAID') {
                throw ValidationException::withMessages(['payment_method' => 'ACLEDA has already confirmed a payment for this checkout.']);
            }
        }

        Settings::useProfile($acledaEnv);

        // VIP pay-link checkout: the reference from the payment form is sent to ACLEDA as the txid
        $vipReference = $partnerCallback ? null : $this->vipReference($data['checkout_token'] ?? null);

        $session = DB::transaction(function () use ($data, $amount, $currency, $orders, $channel, $acledaEnv, $partnerCallback, $vipReference) {
            // Older unpaid attempts are replaced. A late verified PAID on them is still accepted
            // (see settle) as long as the orders are still unpaid.
            $superseded = AcledaPaymentSession::query()->where('checkout_token', $data['checkout_token'])
                ->where('status', 'PENDING')->lockForUpdate()->get();
            foreach ($superseded as $old) {
                $old->update(['status' => 'SUPERSEDED']);
                $this->syncLocalPayments($old, PaymentStatusEnum::CANCELED, 'SUPERSEDED');
            }

            return AcledaPaymentSession::query()->create([
                'reference' => (string) Str::uuid(),
                'checkout_token' => $data['checkout_token'],
                'mode' => self::MODE,
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => $currency,
                'status' => 'PENDING',
                'expires_at' => now()->addMinutes(max(1, (int) $this->settings->get('expiry_minutes'))),
                'context' => [
                    'channel' => $channel,
                    'acleda_env' => $acledaEnv,
                    ...($vipReference ? ['vip_reference' => $vipReference] : []),
                    ...($partnerCallback ? ['partner_callback' => $partnerCallback] : []),
                    'order_ids' => $orders->modelKeys(),
                    'customer_id' => $data['customer_id'] ?? null,
                    'order_amounts' => $orders->mapWithKeys(fn ($o) => [$o->id => (string) $o->amount])->all(),
                ],
            ]);
        });

        try {
            try {
                $bank = $this->bank->openSession($session, $channel);
            } catch (\Throwable $refError) {
                if (empty($session->context['vip_reference'])) {
                    throw $refError;
                }
                // Bank refused the VIP reference (e.g. already used): retry once with a random txid
                Log::warning('ACLEDA refused VIP reference as txid, using a random txid', ['reference' => $session->context['vip_reference'], 'error' => $refError->getMessage()]);
                $ctx = $session->context;
                unset($ctx['vip_reference']);
                $session->update(['context' => $ctx]);
                $bank = $this->bank->openSession($session, $channel);
            }
            $session->update([
                'bank_session' => $bank,
                'bank_token_hash' => hash('sha256', $bank['paymenttokenid']),
                // ACLEDA txid (reference shown to the customer / sent to the bank) is kept on the session
                'payment_reference_id' => $bank['txid'] ?? null,
            ]);
        } catch (\Throwable $e) {
            if (! $partnerCallback) {
                $session->update(['status' => 'FAILED']);
                throw $e;
            }

            // The bank session could not be opened. Return a recorded cancellation to the partner.
            report($e);

            return $this->settle($session, ['status' => 'FAILED']);
        }

        // Save the attempt in the payments table straight away (status: pending).
        try {
            $this->syncLocalPayments($session->fresh(), PaymentStatusEnum::PENDING, 'PENDING');
        } catch (\Throwable $e) {
            report($e); // never block the customer because the local record failed
        }

        return $session;
    }

    /** Signed link that auto-posts the customer to ACLEDA paymentPage.jsp (Step 2). */
    public function redirectUrl(AcledaPaymentSession $session): string
    {
        return URL::temporarySignedRoute('acleda.redirect', $session->expires_at, ['reference' => $session->reference]);
    }

    public function returnUrl(AcledaPaymentSession $session): string
    {
        return route('acleda.return', ['reference' => $session->reference]);
    }

    public function resultUrl(AcledaPaymentSession $session): string
    {
        return URL::temporarySignedRoute('acleda.result', now()->addDays(2), ['reference' => $session->reference]);
    }

    public function findByToken(string $paymentTokenId): ?AcledaPaymentSession
    {
        if ($paymentTokenId === '') {
            return null;
        }

        return AcledaPaymentSession::query()->where('mode', self::MODE)
            ->where('bank_token_hash', hash('sha256', $paymentTokenId))->first();
    }

    /**
     * Asks the bank (getTxnStatus) for the authoritative result and stores it.
     * Codes from ACLEDA: 0 success, -21 cancelled, -22 expired, -30 refused.
     */
    public function reconcile(AcledaPaymentSession $session): AcledaPaymentSession
    {
        if ($session->mode !== self::MODE || empty($session->bank_session['paymenttokenid'])) {
            return $session;
        }
        if (! in_array($session->status, ['PENDING', 'SUPERSEDED', 'EXPIRED'], true)) {
            return $session;
        }

        $result = $this->bank->status($session);
        $tx = $result['xTran'] ?? [];
        $code = (string) ($result['code'] ?? '');

        $sameTxn = ($tx['paymentTokenid'] ?? '') === $session->bank_session['paymenttokenid']
            && (($tx['txid'] ?? '') === '' || ($tx['txid'] ?? '') === $session->bank_session['txid']);
        if (! $sameTxn) {
            Log::warning('ACLEDA getTxnStatus returned another transaction', ['reference' => $session->reference, 'code' => $code]);

            return $session->fresh();
        }

        $terminal = ['-21' => 'CANCELLED', '-22' => 'EXPIRED', '-30' => 'FAILED'];
        if (isset($terminal[$code])) {
            return $this->settle($session, ['status' => $terminal[$code], 'amount' => $session->amount, 'currency' => $session->currency]);
        }

        $confirmed = $code === '0' && (! empty($result['coreRefNum']) || (int) ($tx['confirmDate'] ?? 0) > 0);
        if (! $confirmed) {
            return $session->fresh(); // still waiting for the customer / bank
        }

        try {
            return $this->settle($session, [
                'status' => 'PAID',
                'amount' => $tx['purchaseAmount'] ?? null,
                'currency' => $tx['purchaseCurrency'] ?? null,
                'bank_reference' => $result['coreRefNum'] ?? null,
                'payment_method' => $result['paymentMethod'] ?? null,
                'payer_account' => $result['payerAccountNo'] ?? null,
                'transaction_date' => $result['transactionDate'] ?? null,
            ]);
        } catch (HttpException $e) {
            if ($e->getStatusCode() !== 409) {
                throw $e;
            }
            // Paid at the bank but the orders were already paid/changed: needs a manual refund check.
            $this->flagReconciliation($session, $result['coreRefNum'] ?? null);

            return $session->fresh();
        }
    }

    public function settle(AcledaPaymentSession $session, array $verified): AcledaPaymentSession
    {
        return DB::transaction(function () use ($session, $verified) {
            $session = AcledaPaymentSession::query()->lockForUpdate()->findOrFail($session->id);
            $outcome = $verified['status'] ?? '';

            abort_unless(in_array($outcome, ['PAID', 'FAILED', 'CANCELLED', 'EXPIRED'], true), 422);

            if ($outcome === 'PAID') {
                abort_unless(is_numeric($verified['amount'] ?? null)
                    && abs((float) $verified['amount'] - (float) $session->amount) < 0.005
                    && strtoupper((string) ($verified['currency'] ?? '')) === $session->currency, 422);
                // A replaced/expired attempt can still be paid late; anything else is final.
                if (! in_array($session->status, ['PENDING', 'SUPERSEDED', 'EXPIRED'], true)) {
                    return $session;
                }
            } elseif ($session->status !== 'PENDING') {
                return $session;
            }

            if ($outcome === 'PAID') {
                $orderIds = $session->context['order_ids'];
                $orders = Order::query()->whereIn('id', $orderIds)->lockForUpdate()->get();
                abort_unless($orders->count() === count($orderIds), 409);
                foreach ($orders as $order) {
                    abort_if($order->is_finished
                        || (int) $order->user_id !== (int) $session->context['customer_id']
                        || abs((float) $order->amount - (float) $session->context['order_amounts'][$order->id]) > 0.00001, 409);
                }

                $chargeId = 'acleda-'.$session->reference;
                $processable = [];
                foreach ($orders as $order) {
                    PaymentHelper::storeLocalPayment([
                        'amount' => $order->amount,
                        'currency' => $session->currency,
                        'charge_id' => $chargeId,
                        'payment_channel' => 'acleda',
                        'status' => PaymentStatusEnum::COMPLETED,
                        'order_id' => $order->id,
                        'customer_id' => $session->context['customer_id'],
                        'customer_type' => Customer::class,
                    ]);
                    $payment = Payment::query()->where('charge_id', $chargeId)->where('order_id', $order->id)->firstOrFail();
                    $canceled = (string) $order->status === 'canceled';
                    $payment->metadata = array_replace($payment->metadata ?? [], [
                        'acleda_reference' => $session->reference,
                        'acleda_channel' => $session->context['channel'] ?? null,
                        'acleda_status' => 'PAID',
                        'bank_txid' => $session->bank_session['txid'] ?? null,
                        'bank_reference' => $verified['bank_reference'] ?? null,
                        'bank_payment_method' => $verified['payment_method'] ?? null,
                        'payer_account' => $verified['payer_account'] ?? null,
                        'transaction_date' => $verified['transaction_date'] ?? null,
                        'reconciliation_required' => $canceled,
                    ]);
                    $payment->save();
                    $order->payment_id = $payment->id;
                    $order->save();
                    if (! $canceled) {
                        $processable[] = $order->id;
                    }
                }
                if ($processable) {
                    OrderHelper::processOrder($processable, $chargeId, ! empty($session->context['partner_callback']));
                }
            }

            if ($outcome !== 'PAID') {
                $this->syncLocalPayments($session, $outcome === 'FAILED' ? PaymentStatusEnum::FAILED : PaymentStatusEnum::CANCELED, $outcome);
            }

            $session->update([
                'status' => $outcome,
                'settled_at' => now(),
                ...(! empty($session->context['partner_callback']) ? [
                    'partner_callback_attempts' => 0,
                    'partner_callback_due_at' => now(),
                ] : []),
            ]);
            PaymentHelper::log('acleda', ['reference' => $session->reference, 'channel' => $session->context['channel'] ?? null],
                ['status' => $outcome, 'amount' => $session->amount, 'currency' => $session->currency, 'bank_reference' => $verified['bank_reference'] ?? null]);

            return $session->fresh();
        });
    }

    /**
     * Keeps one row per order in the payments table for this ACLEDA attempt, so pending,
     * expired, cancelled and refused attempts are saved too, not only completed ones.
     * Same charge_id as a completed payment, so a later PAID updates the same row.
     * A completed row is never downgraded.
     */
    private function syncLocalPayments(AcledaPaymentSession $session, string $status, string $acledaStatus): void
    {
        $orderIds = array_map('intval', (array) ($session->context['order_ids'] ?? []));
        if (! $orderIds) {
            return;
        }

        $chargeId = 'acleda-'.$session->reference;

        foreach (Order::query()->whereIn('id', $orderIds)->get() as $order) {
            $existing = Payment::query()->where('charge_id', $chargeId)->where('order_id', $order->id)->first();
            if ($existing && (string) $existing->status === PaymentStatusEnum::COMPLETED) {
                continue;
            }

            PaymentHelper::storeLocalPayment([
                'amount' => $order->amount,
                'currency' => $session->currency,
                'charge_id' => $chargeId,
                'payment_channel' => 'acleda',
                'status' => $status,
                'order_id' => $order->id,
                'customer_id' => $session->context['customer_id'] ?? null,
                'customer_type' => Customer::class,
            ]);

            $payment = Payment::query()->where('charge_id', $chargeId)->where('order_id', $order->id)->first();
            if (! $payment) {
                continue;
            }

            $payment->metadata = array_replace($payment->metadata ?? [], [
                'acleda_reference' => $session->reference,
                'acleda_channel' => $session->context['channel'] ?? null,
                'acleda_status' => $acledaStatus,
                'bank_txid' => $session->bank_session['txid'] ?? null,
            ]);
            $payment->save();

            if ($status === PaymentStatusEnum::PENDING && ! $order->is_finished) {
                $order->payment_id = $payment->id;
                $order->save();
            }
        }
    }

    /** Reference typed on the VIP payment form (/payment/page, /payment/go) for this checkout, if valid for ACLEDA. */
    private function vipReference(?string $checkoutToken): ?string
    {
        try {
            $ctx = session('payment_page');
        } catch (\Throwable $e) {
            return null;
        }
        if (! $checkoutToken || ! is_array($ctx) || ($ctx['token'] ?? null) !== $checkoutToken) {
            return null;
        }
        $reference = (string) ($ctx['reference'] ?? '');

        return preg_match('/^[A-Za-z0-9]{16}$/', $reference) ? $reference : null;
    }

    /** Stores the raw (unverified) bank callback for audit. */
    public function recordCallback(AcledaPaymentSession $session, array $input): void
    {
        DB::transaction(function () use ($session, $input) {
            $fresh = AcledaPaymentSession::query()->lockForUpdate()->findOrFail($session->id);
            $bank = (array) ($fresh->bank_session ?? []);
            $log = array_slice((array) ($bank['callbacks'] ?? []), -9);
            $log[] = [
                'received_at' => now()->toIso8601String(),
                'result' => substr((string) ($input['_paymentresult'] ?? ''), 0, 30),
                'code' => substr((string) ($input['_resultCode'] ?? ''), 0, 10),
                'type' => substr((string) ($input['_paymenttype'] ?? ''), 0, 20),
                'amount' => substr((string) ($input['_amount'] ?? ''), 0, 30),
                'transaction_id' => substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string) ($input['_transactionid'] ?? '')), 0, 64),
            ];
            $bank['callbacks'] = $log;
            $fresh->update(['bank_session' => $bank]);
        });
    }

    private function flagReconciliation(AcledaPaymentSession $session, ?string $bankRef): void
    {
        DB::transaction(function () use ($session, $bankRef) {
            $fresh = AcledaPaymentSession::query()->lockForUpdate()->findOrFail($session->id);
            $bank = (array) ($fresh->bank_session ?? []);
            $bank['reconciliation_required'] = true;
            $bank['late_bank_reference'] = $bankRef;
            $fresh->update(['bank_session' => $bank]);
        });
        Log::warning('ACLEDA payment needs manual reconciliation', ['reference' => $session->reference, 'bank_reference' => $bankRef]);
    }
}
