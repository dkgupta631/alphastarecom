@extends($isAdmin ? BaseHelper::getAdminMasterLayoutTemplate() : MarketplaceHelper::viewPath('vendor-dashboard.layouts.master'))
@section('content')
<div class="card"><div class="card-header"><h3 class="card-title">Vendor API keys</h3></div><div class="card-body">
    <p><a href="{{ route($prefix . 'index') }}">External orders</a></p>
    <p>Use a key on the vendor's server to submit orders. The secret is displayed only once; it cannot be retrieved later.</p>
    <form method="post" action="{{ route($prefix . 'keys.issue') }}">@csrf
        @if($isAdmin)<label class="form-label" for="store_id">Vendor</label><select id="store_id" name="store_id" class="form-select mb-3" required>
            @foreach($stores as $store)<option value="{{ $store->id }}">{{ $store->name }} — {{ $store->customer?->vendor_website_url ?: 'Website URL required in Vendors' }}</option>@endforeach
        </select>@endif
        <p>Register the vendor website in the admin Vendors module first. Missing/invalid URLs prevent key creation.</p>
        @if(!$isAdmin)<p>Registered website: {{ $vendorWebsite ?: 'Not configured — contact your administrator.' }}</p>@endif
        <label class="form-label" for="key-name">Key name</label><input id="key-name" name="name" class="form-control mb-3" maxlength="80" required placeholder="Website integration">
        <label class="form-label" for="expires_at">Expiry (optional)</label><input id="expires_at" name="expires_at" type="date" class="form-control mb-3">
        <label class="form-label" for="return_url">Payment return URL</label><input id="return_url" name="return_url" type="url" class="form-control mb-3" maxlength="2048" required value="{{ old('return_url') }}" placeholder="https://vendor.example/payment/result">
        <p class="text-muted">Must match the registered website scheme, exact hostname and port.</p>
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <button class="btn btn-primary" type="submit">Generate API key</button>
    </form>
    <hr><p>Endpoint: <code>{{ url('api/v1/marketplace/external-orders') }}</code></p>
    <p>Send <code>Authorization: Bearer &lt;key&gt;</code>, <code>Idempotency-Key</code> and JSON including <code>vendor_url</code>. Scope is fixed to the key's vendor and registered hostname.</p>
    <table class="table"><thead><tr><th>Vendor</th><th>Name</th><th>Prefix</th><th>Expiry</th><th>Last used</th><th>Status</th></tr></thead><tbody>
        @forelse($keys as $key)<tr><td>{{ $key->store?->name }}</td><td>{{ $key->name }}</td><td>{{ $key->key_prefix }}…</td>
            <td>{{ $key->expires_at ?? 'No expiry' }}</td><td>{{ $key->last_used_at ?? 'Never' }}</td><td>
            @if(!$key->vendor_url || !$key->return_url)<span class="text-warning">Reissue: URL binding required.</span>@endif
            <div class="small">Website: {{ $key->vendor_url }}<br>Return: {{ $key->return_url }}</div>
            @if($key->revoked_at)Revoked
            @else<form method="post" action="{{ route($prefix . 'keys.revoke', $key->id) }}">@csrf<button class="btn btn-outline-danger btn-sm" type="submit">Revoke</button></form>@endif
            </td></tr>@empty<tr><td colspan="6">No keys yet.</td></tr>@endforelse
    </tbody></table>{{ $keys->links() }}
</div></div>
@endsection
