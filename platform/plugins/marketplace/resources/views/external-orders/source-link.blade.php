@if(\Botble\Marketplace\Services\VendorUrl::parts($external->source_url))
    <a href="{{ $external->source_url }}" target="_blank" rel="noopener noreferrer">{{ $external->source_url }}</a>
    <div class="small text-muted">{{ $external->source }} / {{ $external->external_order_id }}</div>
@else
    {{ $external->source }} / {{ $external->external_order_id }}
@endif
