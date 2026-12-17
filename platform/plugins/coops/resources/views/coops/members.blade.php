@extends(\Botble\Base\Facades\BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="row row-cards">
        <div class="col-12">
            <x-core::card>
                <x-core::card.header class="d-flex justify-content-between align-items-center">
                    <x-core::card.title>Associated Members for {{ $coop->name }}</x-core::card.title>
                    <a href="{{ route('coops.index') }}" class="btn btn-secondary">
                        <i class="ti ti-arrow-left"></i> Back to COOPS
                    </a>
                </x-core::card.header>
                <x-core::card.body>
                    @if ($coop->members->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-vcenter card-table">
                                <thead>
                                    <tr>
                                        <th>Photo</th>
                                        <th>Name</th>
                                        <th>Phone</th>
                                        <th>Designation</th>
                                        <th class="w-1">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($coop->members as $member)
                                        <tr>
                                            <td>
                                                <img src="{{ $member->profile_image_url }}" alt="{{ $member->name }}" class="avatar avatar-sm avatar-rounded" style="object-fit: cover;">
                                            </td>
                                            <td>{{ $member->name }}</td>
                                            <td>{{ $member->phone ?: '-' }}</td>
                                            <td>{{ $member->designation ?: '-' }}</td>
                                            <td>
                                                <form action="{{ route('coops.members.delete', [$coop->id, $member->id]) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this member?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="ti ti-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            No members associated with this COOP.
                        </div>
                    @endif
                </x-core::card.body>
            </x-core::card>
        </div>
    </div>
@endsection
