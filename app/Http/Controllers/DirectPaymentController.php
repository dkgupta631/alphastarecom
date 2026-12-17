<?php

namespace App\Http\Controllers;

use App\Services\Acleda\DirectPaymentRelay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DirectPaymentController
{
    public function start(Request $request, DirectPaymentRelay $relay)
    {
        // Browsers may preload/prerender a typed link; do not open an ACLEDA session for that.
        $purpose = strtolower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose') ?? ''));
        if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender')) {
            return response('', 204)->header('Cache-Control', 'no-store');
        }

        $data = validator($request->query(), [
            'reference' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,64}$/D'],
            'amount' => ['required', 'numeric', 'min:0.01', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D'],
            'callbackurl' => ['required', 'string', 'url:https', 'max:2000'],
            'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255'],
            'mobile' => ['required', 'string', 'regex:/^\d{5,20}$/D'],
            'language' => ['nullable', 'string', 'max:20'], 'channel' => ['nullable', 'in:card,khqr'],
        ])->validate();
        // Existing customer email only: store base64_encode(callback URL) in vendor_secret_key.
        DB::table('ec_customers')->where('email', $data['email'])
            ->update(['vendor_secret_key' => base64_encode($data['callbackurl']), 'updated_at' => now()]);
        $state = $relay->open($data);
        if ($state['status'] !== 'PENDING') {
            return $this->finish($state['reference'], $relay);
        }

        return response()->view('acleda::redirect', $relay->hosted($state))
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function returned(Request $request, string $reference, DirectPaymentRelay $relay)
    {
        // ACLEDA may append fields to this signed URL; authenticate only our original route fields.
        // ACLEDA's appended field set varies (_resultmsg, _resultCode, ...), so ignore every bank '_' field.
        // The real result is always re-checked with the bank in finish() (getTxnStatus), as in the form flow.
        $bankFields = array_values(array_filter(array_keys($request->query()), fn ($k) => is_string($k) && str_starts_with($k, '_')));
        abort_unless($request->hasValidSignatureWhileIgnoring($bankFields), 403);

        return $this->finish($reference, $relay);
    }

    private function finish(string $reference, DirectPaymentRelay $relay)
    {
        $state = $relay->load($reference);
        try {
            $state = $relay->reconcile($reference);
        } catch (\Throwable) {
            // An unavailable bank is pending, never a browser-declared success.
        }
        $relay->deliver($reference); // POST first, then GET even when delivery needs a scheduled retry.

        // Show the success / failure / thank-you page; it returns to the callback URL after 20 seconds.
        return response()->view('payment.direct-result', [
            'state' => $state,
            'returnUrl' => $relay->browserReturn($state),
        ])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }
}
