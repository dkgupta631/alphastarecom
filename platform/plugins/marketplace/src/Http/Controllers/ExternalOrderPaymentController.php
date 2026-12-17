<?php

namespace Botble\Marketplace\Http\Controllers;

use Botble\Marketplace\Models\ExternalOrder;
use Botble\Marketplace\Services\ExternalOrderPayment;
use Illuminate\Http\Request;

class ExternalOrderPaymentController
{
    private function find(string $reference, ExternalOrderPayment $payments): ExternalOrder
    {
        $external = ExternalOrder::query()->where('reference', $reference)->firstOrFail();
        $payments->authorize($external);
        return $external;
    }

    private function page(ExternalOrder $external, ExternalOrderPayment $payments, Request $request, bool $statusOnly = false)
    {
        // Forms preserve the original payment link's expiry rather than extending it at every visit.
        $expires = \Carbon\CarbonImmutable::createFromTimestamp((int) $request->query('expires'));
        $statusDeadline = $request->routeIs('marketplace.external-payment.status') ? $expires->timestamp : $request->query('status_expires');
        $statusParameters = $statusDeadline === null ? [] : ['status_expires' => min((int) $statusDeadline, $expires->timestamp)];
        $startUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('marketplace.external-payment.start', $expires, ['reference' => $external->reference]);
        $refreshUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('marketplace.external-payment.refresh', $expires, ['reference' => $external->reference] + $statusParameters);
        return response()->view('plugins/marketplace::external-orders.payment', ['external' => $external,
            'paymentStatus' => $payments->status($external), 'startUrl' => $startUrl, 'refreshUrl' => $refreshUrl,
            'statusOnly' => $statusOnly, 'returnUrl' => \Illuminate\Support\Facades\URL::temporarySignedRoute('marketplace.external-payment.return', $expires, ['reference' => $external->reference] + $statusParameters)])
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function show(string $reference, ExternalOrderPayment $payments, Request $request)
    {
        return $this->customer($reference, $payments, $request);
    }

    public function customer(string $reference, ExternalOrderPayment $payments, Request $request)
    {
        $external = $this->find($reference, $payments);
        $payments->refresh($external);
        if ($external->order->is_finished || $payments->status($external) === 'completed' || (string) $external->order->status === 'canceled') {
            return redirect()->away($payments->returnUrl($external))
                ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
        }
        $startUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('marketplace.external-payment.start',
            \Carbon\CarbonImmutable::createFromTimestamp((int) $request->query('expires')), ['reference' => $reference]);
        // Keep the state-changing start CSRF-protected, but do not stop the payer
        // on a login or review screen after the vendor's Pay now action.
        return response()->view('plugins/marketplace::external-orders.forward', compact('startUrl'))
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function status(string $reference, ExternalOrderPayment $payments, Request $request)
    {
        return $this->page($this->find($reference, $payments), $payments, $request, true);
    }

    public function refresh(string $reference, ExternalOrderPayment $payments, Request $request)
    {
        $external = $this->find($reference, $payments);
        $payments->refresh($external);
        return $this->page($external, $payments, $request, true);
    }

    public function start(string $reference, ExternalOrderPayment $payments, Request $request)
    {
        $external = $this->find($reference, $payments);
        try {
            $session = $payments->start($external, (int) $request->query('expires'));
        } catch (\RuntimeException $exception) {
            // Keep authorization and order-state HTTP errors intact.
            if ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                throw $exception;
            }
            report($exception);

            // Third-party customers handle incomplete payments on the vendor
            // website; do not stop them at a AlphaStarEcom retry/confirmation page.
            return redirect()->away($payments->returnUrl($external))
                ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
        }
        return redirect()->to(app(\App\Services\Acleda\PaymentService::class)->redirectUrl($session))
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function returned(string $reference, ExternalOrderPayment $payments, Request $request)
    {
        $external = $this->find($reference, $payments);
        $payments->refresh($external);
        // A status-page return retains its existing deadline. Only the original,
        // short-lived payment return can grant a new day; status links cannot renew it.
        $statusExpires = $request->query('status_expires');
        $deadline = $statusExpires === null ? now()->addDay()->timestamp
            : min((int) $statusExpires, (int) $request->query('expires'));
        return redirect()->away($payments->returnUrl($external, $deadline))->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }
}
