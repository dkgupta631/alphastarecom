@extends(EcommerceHelper::viewPath('customers.master'))

@section('title', trans('plugins/ecommerce::customer-dashboard.orders'))

@section('content')
    {!! apply_filters('ecommerce_customer_orders_before_content', '') !!}

    <div class="kbz-orders">
        <div class="kbz-orders__head">
            <div>
                <h1 class="kbz-orders__title">{{ trans('plugins/ecommerce::customer-dashboard.orders') }}</h1>
                @if ($orders->total())
                    <p class="kbz-orders__sub">
                        {{ __('Showing :from–:to of :total orders', ['from' => $orders->firstItem(), 'to' => $orders->lastItem(), 'total' => $orders->total()]) }}
                    </p>
                @endif
            </div>
            <a class="kbz-orders__shop" href="{{ url('/') }}">
                <svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span>{{ __('Continue shopping') }}</span>
            </a>
        </div>

        @if ($orders->isNotEmpty())
            <div class="kbz-orders__card">
                <table class="kbz-otable">
                    <thead>
                        <tr>
                            <th>{{ __('Order') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="text-center">{{ trans('plugins/ecommerce::customer-dashboard.items') }}</th>
                            <th>{{ trans('plugins/ecommerce::customer-dashboard.payment') }}</th>
                            <th class="text-end">{{ trans('plugins/ecommerce::customer-dashboard.total_amount') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php
                                $kbzPay = (is_plugin_active('payment') && $order->payment && $order->payment->id && $order->payment->payment_channel)
                                    ? $order->payment->payment_channel->displayName()
                                    : trans('plugins/ecommerce::customer-dashboard.n_a');
                                $kbzStatus = strtolower((string) $order->status->getValue());
                                $kbzUrl = route('customer.orders.view', $order->id);
                            @endphp
                            <tr onclick="if(!event.target.closest('a')){window.location='{{ $kbzUrl }}'}">
                                <td data-label="{{ __('Order') }}" class="kbz-otable__code">
                                    <a href="{{ $kbzUrl }}">{{ $order->code }}</a>
                                </td>
                                <td data-label="{{ __('Date') }}" class="kbz-otable__muted kbz-td-date">
                                    {{ $order->created_at->translatedFormat('M d, Y') }}
                                    <small>{{ $order->created_at->format('H:i') }}</small>
                                </td>
                                <td data-label="{{ __('Status') }}" class="kbz-td-status">
                                    <span class="kbz-ostatus kbz-ostatus--{{ $kbzStatus }}">{{ $order->status->label() }}</span>
                                </td>
                                <td data-label="{{ trans('plugins/ecommerce::customer-dashboard.items') }}" class="text-center kbz-td-items">{{ $order->products_count }}</td>
                                <td data-label="{{ trans('plugins/ecommerce::customer-dashboard.payment') }}" class="kbz-otable__muted kbz-td-pay">{{ $kbzPay }}</td>
                                <td data-label="{{ trans('plugins/ecommerce::customer-dashboard.total_amount') }}" class="text-end kbz-otable__amt">{{ $order->amount_format }}</td>
                                <td class="text-end kbz-otable__act">
                                    <a class="kbz-obtn" href="{{ $kbzUrl }}">
                                        {{ trans('plugins/ecommerce::customer-dashboard.view_details') }}
                                        <svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <nav class="kbz-pager" aria-label="{{ __('Pagination') }}">
                    <a class="kbz-pager__btn {{ $orders->onFirstPage() ? 'is-disabled' : '' }}" href="{{ $orders->onFirstPage() ? '#' : $orders->previousPageUrl() }}">
                        <svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg><span>{{ __('Previous') }}</span>
                    </a>
                    <div class="kbz-pager__pages">
                        @php
                            $kbzLast = $orders->lastPage();
                            $kbzCur = $orders->currentPage();
                            $kbzPages = collect([1, $kbzLast, $kbzCur - 1, $kbzCur, $kbzCur + 1])
                                ->filter(fn ($p) => $p >= 1 && $p <= $kbzLast)->unique()->sort()->values();
                        @endphp
                        @foreach ($kbzPages as $i => $p)
                            @if ($i > 0 && $p - $kbzPages[$i - 1] > 1)
                                <span class="kbz-pager__gap">…</span>
                            @endif
                            <a class="kbz-pager__num {{ $p == $kbzCur ? 'is-active' : '' }}" href="{{ $orders->url($p) }}">{{ $p }}</a>
                        @endforeach
                    </div>
                    <a class="kbz-pager__btn {{ $orders->hasMorePages() ? '' : 'is-disabled' }}" href="{{ $orders->hasMorePages() ? $orders->nextPageUrl() : '#' }}">
                        <span>{{ __('Next') }}</span><svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                </nav>
            @endif
        @else
            <div class="kbz-orders__card kbz-oempty">
                <div class="kbz-oempty__icon">
                    <svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </div>
                <h3>{{ trans('plugins/ecommerce::customer-dashboard.no_orders_yet') }}</h3>
                <p>{{ __('When you place an order, it will appear here.') }}</p>
                <a class="kbz-obtn kbz-obtn--solid" href="{{ url('/') }}">{{ __('Start shopping') }}</a>
            </div>
        @endif
    </div>

    <style>
    .kbz-orders{--o-navy:var(--as-chrome);--o-line:#e8ecf2;--o-muted:#6b7280;--o-text:var(--as-heading)}
    .kbz-orders__head{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap}
    .kbz-orders__title{font-size:24px;font-weight:800;color:var(--o-text);margin:0}
    .kbz-orders__sub{margin:4px 0 0;color:var(--o-muted);font-size:13.5px}
    .kbz-orders svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;flex:0 0 auto}
    .kbz-orders__shop{display:inline-flex;align-items:center;gap:8px;height:40px;padding:0 14px;border-radius:10px;border:1px solid #ecdfb3;background:#fff;color:var(--o-navy)!important;font-weight:600;font-size:13.5px;text-decoration:none!important}
    .kbz-orders__shop:hover{background:#f3f6fb}
    .kbz-orders__card{background:#fff;border:1px solid #e4e8ef;border-radius:16px;box-shadow:0 1px 2px rgba(14, 14, 14, 0.05),0 4px 16px rgba(14, 14, 14, 0.06);overflow:hidden}
    .kbz-otable{width:100%;border-collapse:collapse;font-size:14px}
    .kbz-otable thead th{background:#f8fafc;color:var(--o-muted);font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;padding:13px 16px;border-bottom:1px solid var(--o-line);white-space:nowrap}
    .kbz-otable tbody td{padding:15px 16px;border-bottom:1px solid var(--o-line);vertical-align:middle;color:var(--o-text)}
    .kbz-otable tbody tr{cursor:pointer;transition:background .12s}
    .kbz-otable tbody tr:hover{background:#f8fbff}
    .kbz-otable tbody tr:last-child td{border-bottom:0}
    .kbz-otable__code a{font-weight:700;color:var(--o-navy)!important;text-decoration:none!important}
    .kbz-otable__muted{color:#4b5563!important}
    .kbz-otable__muted small{display:block;color:#9ca3af;font-size:12px}
    .kbz-otable__amt{font-weight:800;white-space:nowrap}
    .kbz-ostatus{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700;background:#f1f5f9;color:var(--as-gold-text);white-space:nowrap}
    .kbz-ostatus::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
    .kbz-ostatus--pending{background:var(--as-cream);color:#b45309}
    .kbz-ostatus--processing{background:var(--as-cream);color:var(--as-gold-text)}
    .kbz-ostatus--completed{background:#e9f9ef;color:#15803d}
    .kbz-ostatus--canceled,.kbz-ostatus--cancelled{background:#fef2f2;color:var(--as-gold-text)}
    .kbz-ostatus--returned,.kbz-ostatus--partial_returned{background:#f5f3ff;color:#6d28d9}
    .kbz-obtn{display:inline-flex;align-items:center;gap:4px;height:34px;padding:0 12px;border-radius:9px;border:1px solid #ecdfb3;background:#fff;color:var(--o-navy)!important;font-size:13px;font-weight:600;text-decoration:none!important;white-space:nowrap;transition:background .15s,border-color .15s}
    .kbz-obtn:hover{background:var(--o-navy);border-color:var(--o-navy);color:#fff!important}
    .kbz-obtn--solid{background:var(--o-navy);border-color:var(--o-navy);color:#fff!important;height:44px;padding:0 20px;font-size:14px}
    .kbz-pager{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:16px}
    .kbz-pager__pages{display:flex;align-items:center;gap:6px}
    .kbz-pager__btn,.kbz-pager__num{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:38px;min-width:38px;padding:0 12px;border-radius:10px;border:1px solid #ecdfb3;background:#fff;color:var(--o-navy)!important;font-weight:600;font-size:13.5px;text-decoration:none!important}
    .kbz-pager__btn:hover,.kbz-pager__num:hover{background:#f3f6fb}
    .kbz-pager__num.is-active{background:var(--o-navy);border-color:var(--o-navy);color:#fff!important}
    .kbz-pager__btn.is-disabled{opacity:.45;pointer-events:none}
    .kbz-pager__gap{color:var(--o-muted);padding:0 2px}
    .kbz-oempty{text-align:center;padding:48px 20px}
    .kbz-oempty__icon{width:64px;height:64px;border-radius:50%;background:#eef3fb;color:var(--o-navy);display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px}
    .kbz-oempty__icon svg{width:28px;height:28px}
    .kbz-oempty h3{font-size:18px;font-weight:700;margin:0 0 6px}
    .kbz-oempty p{color:var(--o-muted);margin:0 0 18px}
    @media (max-width:991.98px){
        .kbz-orders__head{align-items:center;margin-bottom:12px}
        .kbz-orders__title{font-size:20px}
        .kbz-orders__sub{font-size:12.5px}
        .kbz-orders__shop{height:36px;padding:0 10px}
        .kbz-orders__shop span{display:none}
        .kbz-orders__card{background:transparent;border:0;box-shadow:none;overflow:visible}
        .kbz-otable thead{display:none}
        .kbz-otable,.kbz-otable tbody{display:block;width:100%}
        .kbz-otable tbody tr{display:grid;grid-template-columns:1fr auto;grid-template-areas:"code status" "date date" "items total" "pay total" "act act";column-gap:10px;row-gap:2px;background:#fff;border:1px solid #e4e8ef;border-radius:14px;box-shadow:0 1px 2px rgba(14, 14, 14, 0.05),0 2px 10px rgba(14, 14, 14, 0.05);margin-bottom:10px;padding:12px 14px}
        .kbz-otable tbody td{display:block;border:0!important;padding:0!important;text-align:left!important;min-width:0}
        .kbz-otable tbody td[data-label]::before{display:none}
        .kbz-otable__code{grid-area:code;font-size:15px;align-self:center}
        .kbz-td-status{grid-area:status;justify-self:end;align-self:center}
        .kbz-td-date{grid-area:date;font-size:12.5px;margin-bottom:8px!important;padding-bottom:10px!important;border-bottom:1px dashed var(--o-line)!important}
        .kbz-td-date small{display:inline!important;margin-left:4px}
        .kbz-td-items{grid-area:items;font-size:13px;color:var(--o-muted)!important}
        .kbz-td-items::after{content:" " attr(data-label);text-transform:lowercase}
        .kbz-td-pay{grid-area:pay;font-size:12.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .kbz-otable__amt{grid-area:total;justify-self:end;align-self:center;font-size:17px!important;text-align:right!important}
        .kbz-otable__act{grid-area:act;margin-top:10px!important}
        .kbz-otable__act .kbz-obtn{width:100%;justify-content:center;height:40px;background:#f3f6fb;border-color:#e4e8ef}
        .kbz-pager{gap:6px}
        .kbz-pager__btn span{display:none}
        .kbz-pager__btn,.kbz-pager__num{height:36px;min-width:36px;padding:0 10px}
    }
    </style>
@endsection