@extends(\Botble\Base\Facades\BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="row row-cards">
        <div class="col-md-4">
            <x-core::card>
                <x-core::card.header>
                    <x-core::card.title>{{ trans('plugins/coops::coops.menu_name') }}</x-core::card.title>
                </x-core::card.header>
                <x-core::card.body>
                    <div class="text-center mb-3">
                        <img
                            src="{{ $coop->logo_url }}"
                            alt="{{ $coop->name }}"
                            class="avatar avatar-rounded avatar-xl"
                        />
                    </div>

                    <x-core::datagrid>
                        <x-core::datagrid.item>
                            <x-slot:title>{{ trans('plugins/coops::coops.fields.coop_id') }}</x-slot:title>
                            {{ $coop->coop_id ?: 'Pending generation' }}
                        </x-core::datagrid.item>
                        <x-core::datagrid.item>
                            <x-slot:title>{{ trans('plugins/coops::coops.fields.status') }}</x-slot:title>
                            {{ $coop->status->label() }}
                        </x-core::datagrid.item>
                        <x-core::datagrid.item>
                            <x-slot:title>{{ trans('plugins/coops::coops.fields.submitted_at') }}</x-slot:title>
                            {{ \Botble\Base\Facades\BaseHelper::formatDateTime($coop->created_at) }}
                        </x-core::datagrid.item>
                    </x-core::datagrid>
                </x-core::card.body>
            </x-core::card>
        </div>

        <div class="col-md-8">
            <x-core::card>
                <x-core::card.header>{{ $coop->name }}</x-core::card.header>
                <x-core::card.body>
                    <x-core::datagrid>
                        <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.govt_registration_id') }}</x-slot:title>{{ $coop->govt_registration_id }}</x-core::datagrid.item>
                        <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.country_registered') }}</x-slot:title>{{ $coop->country_registered }}</x-core::datagrid.item>
                        <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.address') }}</x-slot:title>{{ $coop->address }}</x-core::datagrid.item>
                        <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.telephone_number') }}</x-slot:title>{{ $coop->telephone_number }}</x-core::datagrid.item>
                        @if ($coop->whatsapp_number)
                            <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.whatsapp_number') }}</x-slot:title>{{ $coop->whatsapp_number }}</x-core::datagrid.item>
                        @endif
                        @if ($coop->telegram_number)
                            <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.telegram_number') }}</x-slot:title>{{ $coop->telegram_number }}</x-core::datagrid.item>
                        @endif
                        <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.principal_contact_name') }}</x-slot:title>{{ $coop->principal_contact_name }}</x-core::datagrid.item>
                        <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.email') }}</x-slot:title>{{ $coop->email }}</x-core::datagrid.item>
                        <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.organization_type') }}</x-slot:title>{{ $coop->organization_type_label }}</x-core::datagrid.item>
                        <x-core::datagrid.item>
                            <x-slot:title>{{ trans('plugins/coops::coops.fields.stores') }}</x-slot:title>
                            @if ($coop->stores->isNotEmpty())
                                {{ $coop->stores->pluck('name')->join(', ') }}
                            @else
                                -
                            @endif
                        </x-core::datagrid.item>
                        @if ($coop->other_organization_type)
                            <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.other_organization_type') }}</x-slot:title>{{ $coop->other_organization_type }}</x-core::datagrid.item>
                        @endif
                        <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.description') }}</x-slot:title>{{ $coop->description }}</x-core::datagrid.item>
                        <x-core::datagrid.item>
                            <x-slot:title>{{ trans('plugins/coops::coops.wizard.member_details') }}</x-slot:title>
                            @if ($coop->members->isNotEmpty())
                                <div class="accordion" id="coop-members-accordion">
                                    @foreach ($coop->members as $member)
                                        <div class="accordion-item">
                                            <h2 class="accordion-header" id="heading-member-{{ $member->id }}">
                                                <button
                                                    class="accordion-button @if (! $loop->first) collapsed @endif"
                                                    type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#collapse-member-{{ $member->id }}"
                                                    aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                                                    aria-controls="collapse-member-{{ $member->id }}"
                                                >
                                                    {{ $member->name }}
                                                </button>
                                            </h2>
                                            <div
                                                id="collapse-member-{{ $member->id }}"
                                                class="accordion-collapse collapse @if ($loop->first) show @endif"
                                                aria-labelledby="heading-member-{{ $member->id }}"
                                                data-bs-parent="#coop-members-accordion"
                                            >
                                                <div class="accordion-body">
                                                    <div class="d-flex align-items-start gap-3">
                                                        <img src="{{ $member->profile_image_url }}" alt="{{ $member->name }}" class="avatar avatar-lg avatar-rounded" />
                                                        <div>
                                                            <div><strong>{{ trans('plugins/coops::coops.member.phone') }}:</strong> {{ $member->phone }}</div>
                                                            <div><strong>{{ trans('plugins/coops::coops.member.designation') }}:</strong> {{ $member->designation }}</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                -
                            @endif
                        </x-core::datagrid.item>
                        <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.sector') }}</x-slot:title>{{ $coop->sector }}</x-core::datagrid.item>
                        @if ($coop->sector_description)
                            <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.sector_description') }}</x-slot:title>{{ $coop->sector_description }}</x-core::datagrid.item>
                        @endif
                        @if ($coop->rejection_reason)
                            <x-core::datagrid.item><x-slot:title>{{ trans('plugins/coops::coops.fields.rejection_reason') }}</x-slot:title>{{ $coop->rejection_reason }}</x-core::datagrid.item>
                        @endif
                    </x-core::datagrid>
                </x-core::card.body>
                <x-core::card.footer class="text-end d-flex justify-content-end gap-2">
                    <form action="{{ route('coops.reject', $coop) }}" method="POST" class="d-inline-block">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="rejection_reason" value="Application rejected by admin review.">
                        <x-core::button type="submit" icon="ti ti-x">{{ trans('plugins/coops::coops.actions.reject') }}</x-core::button>
                    </form>
                    <form action="{{ route('coops.approve', $coop) }}" method="POST" class="d-inline-block">
                        @csrf
                        @method('PUT')
                        <x-core::button type="submit" color="primary" icon="ti ti-check">{{ trans('plugins/coops::coops.actions.approve') }}</x-core::button>
                    </form>
                </x-core::card.footer>
            </x-core::card>
        </div>
    </div>
@endsection