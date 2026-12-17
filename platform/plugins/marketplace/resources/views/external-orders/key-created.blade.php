@extends($isAdmin ? BaseHelper::getAdminMasterLayoutTemplate() : MarketplaceHelper::viewPath('vendor-dashboard.layouts.master'))
@section('content')
<div class="card"><div class="card-header"><h3 class="card-title">API key created</h3></div><div class="card-body">
    <p>Copy this key now. It will not be shown again. Store it on the vendor's server, outside browser JavaScript.</p>
    <label class="form-label" for="new-api-key">{{ $key->name }}</label>
    <input id="new-api-key" class="form-control font-monospace" value="{{ $plain }}" readonly autocomplete="off">
    <a class="btn btn-primary mt-3" href="{{ route($prefix . 'keys') }}">Back to API keys</a>
</div></div>
@endsection
