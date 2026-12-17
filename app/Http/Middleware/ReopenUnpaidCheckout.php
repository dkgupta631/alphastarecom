<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a customer (re)try payment on /checkout/{token} and /checkoutt/{token}.
 *
 * PaymentPageServiceProvider marks an order is_finished = 1 as soon as a payment row exists,
 * so pending orders show in My Orders / admin Orders. The ACLEDA PaymentService refuses any
 * is_finished order ("This order is no longer available for payment."), so once a first
 * attempt existed (expired, failed, cancelled, or just the back button) the customer could
 * never pay that order again.
 *
 * For a checkout POST on an order that is still unpaid, reopen it (is_finished = 0) for this
 * request only, then make it visible again afterwards. Paid / completed / cancelled orders are
 * never touched, and a logged-in customer can only reopen their own orders.
 */
class ReopenUnpaidCheckout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post')
            || ! preg_match('#(?:^|/)checkoutt?/([A-Za-z0-9]{20,64})(?:/|$)#', $request->path(), $m)) {
            return $next($request);
        }

        $reopened = [];

        try {
            $query = DB::table('ec_orders as o')
                ->leftJoin('payments as p', 'p.id', '=', 'o.payment_id')
                ->where('o.token', $m[1])
                ->where('o.is_finished', 1)
                ->whereNotIn('o.status', ['completed', 'canceled', 'returned'])
                ->where(function ($q): void {
                    $q->whereNull('p.id')
                        ->orWhereNotIn('p.status', ['completed', 'refunding', 'refunded']);
                });

            $customerId = auth('customer')->id();
            if ($customerId) {
                $query->where('o.user_id', $customerId);
            }

            $reopened = $query->pluck('o.id')->map(fn ($id) => (int) $id)->all();

            if ($reopened) {
                DB::table('ec_orders')->whereIn('id', $reopened)
                    ->update(['is_finished' => 0, 'updated_at' => now()]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            return $next($request);
        } finally {
            // Keep the order visible as Pending in My Orders whatever happened above.
            if ($reopened) {
                try {
                    DB::table('ec_orders')->whereIn('id', $reopened)->where('is_finished', 0)
                        ->update(['is_finished' => 1]);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }
    }
}
