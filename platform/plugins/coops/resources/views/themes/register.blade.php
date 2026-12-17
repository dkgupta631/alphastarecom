@php
    \Botble\Theme\Facades\Theme::breadcrumb()->add(trans('plugins/coops::coops.menu_name'), route('coops.register'));
    $memberRows = old('members', [['name' => '', 'phone' => '', 'designation' => '']]);
    if (empty($memberRows)) {
        $memberRows = [['name' => '', 'phone' => '', 'designation' => '']];
    }
@endphp

<div class="ps-page--single" style="padding: 40px 0;">
    <div class="ps-container">
        {!! \Botble\Theme\Facades\Theme::breadcrumb()->render() !!}
        <div class="ps-form--customer-login">
            <div class="ps-form__content">
                <h4>{{ trans('plugins/coops::coops.menu_name') }}</h4>

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert" style="margin-bottom: 16px;">
                        <ul style="margin: 0; padding-left: 18px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="coops-wizard-progress" style="display: flex; gap: 12px; margin-bottom: 16px;">
                    <div class="wizard-step wizard-step-1 is-active" style="padding: 6px 12px; border-radius: 20px; background: var(--as-gold); color: #000; font-weight: 600;">1. {{ trans('plugins/coops::coops.wizard.organization_details') }}</div>
                    <div class="wizard-step wizard-step-2" style="padding: 6px 12px; border-radius: 20px; background: #f2f2f2; color: #333; font-weight: 600;">2. {{ trans('plugins/coops::coops.wizard.member_details') }}</div>
                </div>

                <form class="coops-registration-form" action="{{ route('coops.register.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <section data-step="1">
                        <div class="form-group mb-3">
                            <label for="name">{{ trans('plugins/coops::coops.fields.name') }}</label>
                            <input id="name" type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                        </div>

                        <div class="form-group mb-3">
                            <label for="govt_registration_id">{{ trans('plugins/coops::coops.fields.govt_registration_id') }}</label>
                            <input id="govt_registration_id" type="text" name="govt_registration_id" class="form-control" value="{{ old('govt_registration_id') }}" required>
                        </div>

                        <div class="form-group mb-3">
                            <label for="country_registered">{{ trans('plugins/coops::coops.fields.country_registered') }}</label>
                            <input id="country_registered" type="text" name="country_registered" class="form-control" value="{{ old('country_registered') }}" required>
                        </div>

                        <div class="form-group mb-3">
                            <label for="address">{{ trans('plugins/coops::coops.fields.address') }}</label>
                            <textarea id="address" name="address" class="form-control" rows="3" required>{{ old('address') }}</textarea>
                        </div>

                        <div class="form-group mb-3">
                            <label for="telephone_number">{{ trans('plugins/coops::coops.fields.telephone_number') }}</label>
                            <input id="telephone_number" type="text" name="telephone_number" class="form-control" value="{{ old('telephone_number') }}" required>
                        </div>

                        <div class="form-group mb-3">
                            <label for="whatsapp_number">{{ trans('plugins/coops::coops.fields.whatsapp_number') }}</label>
                            <input id="whatsapp_number" type="text" name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number') }}">
                        </div>

                        <div class="form-group mb-3">
                            <label for="telegram_number">{{ trans('plugins/coops::coops.fields.telegram_number') }}</label>
                            <input id="telegram_number" type="text" name="telegram_number" class="form-control" value="{{ old('telegram_number') }}">
                        </div>

                        <div class="form-group mb-3">
                            <label for="principal_contact_name">{{ trans('plugins/coops::coops.fields.principal_contact_name') }}</label>
                            <input id="principal_contact_name" type="text" name="principal_contact_name" class="form-control" value="{{ old('principal_contact_name') }}" required>
                        </div>

                        <div class="form-group mb-3">
                            <label for="email">{{ trans('plugins/coops::coops.fields.email') }}</label>
                            <input id="email" type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                        </div>

                        <div class="form-group mb-3">
                            <label for="organization_type">{{ trans('plugins/coops::coops.fields.organization_type') }}</label>
                            <select id="organization_type" name="organization_type" class="form-control" required>
                                <option value="">{{ __('Select') }}</option>
                                @foreach (\Botble\Coops\Models\Coop::organizationTypes() as $typeValue => $typeLabel)
                                    <option value="{{ $typeValue }}" @selected(old('organization_type') === $typeValue)>{{ $typeLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-3" id="other_organization_type_wrap" style="display: {{ old('organization_type') === 'other' ? 'block' : 'none' }};">
                            <label for="other_organization_type">{{ trans('plugins/coops::coops.fields.other_organization_type') }}</label>
                            <input id="other_organization_type" type="text" name="other_organization_type" class="form-control" value="{{ old('other_organization_type') }}">
                        </div>

                        <div class="form-group mb-3">
                            <label for="description">{{ trans('plugins/coops::coops.fields.description') }}</label>
                            <textarea id="description" name="description" class="form-control" rows="4" required>{{ old('description') }}</textarea>
                        </div>

                        <div class="form-group mb-3">
                            <label for="sector">{{ trans('plugins/coops::coops.fields.sector') }}</label>
                            <input id="sector" type="text" name="sector" class="form-control" value="{{ old('sector') }}" required>
                        </div>

                        <div class="form-group mb-3">
                            <label for="sector_description">{{ trans('plugins/coops::coops.fields.sector_description') }}</label>
                            <textarea id="sector_description" name="sector_description" class="form-control" rows="3">{{ old('sector_description') }}</textarea>
                        </div>

                        <div class="form-group mb-3">
                            <label for="logo">{{ trans('plugins/coops::coops.fields.logo') }}</label>
                            <input id="logo" type="file" name="logo" class="form-control" accept="image/*">
                        </div>

                        <div class="form-group mb-3">
                            <label style="display: block; margin-bottom: 8px;">{{ trans('plugins/coops::coops.fields.stores') }}</label>
                            <div style="display: grid; gap: 8px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                                @foreach ($stores as $storeId => $storeName)
                                    <label style="display: flex; align-items: center; gap: 8px;">
                                        <input type="checkbox" name="stores[]" value="{{ $storeId }}" @checked(in_array((string) $storeId, old('stores', []), true))>
                                        <span>{{ $storeName }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <button type="button" class="ps-btn" id="coops-next-step">{{ trans('plugins/coops::coops.wizard.next_step') }}</button>
                    </section>

                    <section data-step="2" style="display: none;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <h5 style="margin: 0;">{{ trans('plugins/coops::coops.wizard.member_details') }}</h5>
                            <button type="button" class="ps-btn ps-btn--sm" id="add-member-row">+</button>
                        </div>

                        <div id="member-rows" style="display: grid; gap: 12px; margin-bottom: 14px;">
                            @foreach ($memberRows as $memberIndex => $member)
                                <div class="member-row" data-index="{{ $memberIndex }}" style="border: 1px solid #eee; border-radius: 8px; padding: 12px; background: #fff;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                        <strong>{{ trans('plugins/coops::coops.member.row_title') }} <span class="member-row-number">{{ $memberIndex + 1 }}</span></strong>
                                        <button type="button" class="ps-btn ps-btn--sm ps-btn--gray remove-member-row">-</button>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label>{{ trans('plugins/coops::coops.member.name') }}</label>
                                        <input type="text" name="members[{{ $memberIndex }}][name]" class="form-control" value="{{ $member['name'] ?? '' }}" required>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label>{{ trans('plugins/coops::coops.member.phone') }}</label>
                                        <input type="text" name="members[{{ $memberIndex }}][phone]" class="form-control" value="{{ $member['phone'] ?? '' }}" required>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label>{{ trans('plugins/coops::coops.member.designation') }}</label>
                                        <input type="text" name="members[{{ $memberIndex }}][designation]" class="form-control" value="{{ $member['designation'] ?? '' }}" required>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label>{{ trans('plugins/coops::coops.member.profile_image') }}</label>
                                        <input type="file" name="members[{{ $memberIndex }}][profile_image]" class="form-control" accept="image/*">
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div style="display: flex; gap: 10px;">
                            <button type="button" class="ps-btn ps-btn--gray" id="coops-prev-step">{{ trans('plugins/coops::coops.wizard.previous_step') }}</button>
                            <button type="submit" class="ps-btn">{{ trans('plugins/coops::coops.actions.submit') }}</button>
                        </div>
                    </section>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var step1 = document.querySelector('section[data-step="1"]');
        var step2 = document.querySelector('section[data-step="2"]');
        var stepPill1 = document.querySelector('.wizard-step-1');
        var stepPill2 = document.querySelector('.wizard-step-2');
        var organizationType = document.getElementById('organization_type');
        var otherOrganizationWrap = document.getElementById('other_organization_type_wrap');
        var nextButton = document.getElementById('coops-next-step');
        var prevButton = document.getElementById('coops-prev-step');
        var rowsContainer = document.getElementById('member-rows');
        var addMemberButton = document.getElementById('add-member-row');

        function setStep(step) {
            var isStep1 = step === 1;
            step1.style.display = isStep1 ? 'block' : 'none';
            step2.style.display = isStep1 ? 'none' : 'block';
            stepPill1.classList.toggle('is-active', isStep1);
            stepPill2.classList.toggle('is-active', !isStep1);
            stepPill1.style.background = isStep1 ? '#fcb800' : '#f2f2f2';
            stepPill2.style.background = isStep1 ? '#f2f2f2' : '#fcb800';
            stepPill1.style.color = '#000';
            stepPill2.style.color = '#000';
        }

        function updateOtherOrganizationVisibility() {
            var isOther = organizationType && organizationType.value === 'other';
            otherOrganizationWrap.style.display = isOther ? 'block' : 'none';
        }

        function updateMemberRowNumbers() {
            rowsContainer.querySelectorAll('.member-row').forEach(function (row, idx) {
                row.dataset.index = String(idx);
                var rowNumber = row.querySelector('.member-row-number');
                if (rowNumber) {
                    rowNumber.textContent = String(idx + 1);
                }

                row.querySelectorAll('input').forEach(function (input) {
                    var memberFieldMatch = input.name.match(/members\[\d+\]\[(\w+)\]/);
                    if (memberFieldMatch) {
                        input.name = 'members[' + idx + '][' + memberFieldMatch[1] + ']';
                    }
                });
            });
        }

        function createMemberRow() {
            var newIndex = rowsContainer.querySelectorAll('.member-row').length;
            var wrapper = document.createElement('div');
            wrapper.className = 'member-row';
            wrapper.dataset.index = String(newIndex);
            wrapper.style.border = '1px solid #eee';
            wrapper.style.borderRadius = '8px';
            wrapper.style.padding = '12px';
            wrapper.style.background = '#fff';
            wrapper.innerHTML = '' +
                '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">' +
                    '<strong>{{ trans('plugins/coops::coops.member.row_title') }} <span class="member-row-number">' + (newIndex + 1) + '</span></strong>' +
                    '<button type="button" class="ps-btn ps-btn--sm ps-btn--gray remove-member-row">-</button>' +
                '</div>' +
                '<div class="form-group mb-2">' +
                    '<label>{{ trans('plugins/coops::coops.member.name') }}</label>' +
                    '<input type="text" name="members[' + newIndex + '][name]" class="form-control" required>' +
                '</div>' +
                '<div class="form-group mb-2">' +
                    '<label>{{ trans('plugins/coops::coops.member.phone') }}</label>' +
                    '<input type="text" name="members[' + newIndex + '][phone]" class="form-control" required>' +
                '</div>' +
                '<div class="form-group mb-2">' +
                    '<label>{{ trans('plugins/coops::coops.member.designation') }}</label>' +
                    '<input type="text" name="members[' + newIndex + '][designation]" class="form-control" required>' +
                '</div>' +
                '<div class="form-group mb-0">' +
                    '<label>{{ trans('plugins/coops::coops.member.profile_image') }}</label>' +
                    '<input type="file" name="members[' + newIndex + '][profile_image]" class="form-control" accept="image/*">' +
                '</div>';

            rowsContainer.appendChild(wrapper);
            updateMemberRowNumbers();
        }

        nextButton.addEventListener('click', function () {
            setStep(2);
        });

        prevButton.addEventListener('click', function () {
            setStep(1);
        });

        addMemberButton.addEventListener('click', function () {
            createMemberRow();
        });

        rowsContainer.addEventListener('click', function (event) {
            var removeButton = event.target.closest('.remove-member-row');
            if (!removeButton) {
                return;
            }

            var rows = rowsContainer.querySelectorAll('.member-row');
            if (rows.length <= 1) {
                return;
            }

            removeButton.closest('.member-row').remove();
            updateMemberRowNumbers();
        });

        organizationType.addEventListener('change', updateOtherOrganizationVisibility);
        updateOtherOrganizationVisibility();

        @if ($errors->has('members') || $errors->has('members.*.name') || $errors->has('members.*.phone') || $errors->has('members.*.designation') || $errors->has('members.*.profile_image'))
            setStep(2);
        @else
            setStep(1);
        @endif
    });
</script>