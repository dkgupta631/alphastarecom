@extends(\Botble\Base\Facades\BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="row row-cards">
        <div class="col-12">
            <x-core::card>
                <x-core::card.header class="d-flex justify-content-between align-items-center">
                    <x-core::card.title>Associated Stores for {{ $coop->name }}</x-core::card.title>
                    <a href="{{ route('coops.index') }}" class="btn btn-secondary">
                        <i class="ti ti-arrow-left"></i> Back to COOPS
                    </a>
                </x-core::card.header>
                <x-core::card.body>
                    @if ($coop->stores->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-vcenter card-table">
                                <thead>
                                    <tr>
                                        <th>Logo</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Status</th>
                                        <th class="w-1">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($coop->stores as $store)
                                        <tr>
                                            <td>
                                                <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" class="avatar avatar-sm avatar-rounded" style="object-fit: contain; background: #fff;">
                                            </td>
                                            <td>{{ $store->name }}</td>
                                            <td>{{ $store->email ?: '-' }}</td>
                                            <td>{{ $store->phone ?: '-' }}</td>
                                            <td>
                                                {{ $store->status->label() }}
                                            </td>
                                            <td>
                                                <a href="{{ route('marketplace.store.edit', $store->id) }}" class="btn btn-sm btn-primary" target="_blank">
                                                    <i class="ti ti-edit"></i> Edit Store
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            No stores associated with this COOP.
                        </div>
                    @endif
                </x-core::card.body>
            </x-core::card>
        </div>
    </div>
@endsection
