<?php

namespace Botble\Coops\Http\Requests;

use Botble\Coops\Enums\CoopStatusEnum;
use Botble\Coops\Models\Coop;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class CoopRequest extends Request
{
    public function rules(): array
    {
        $coopId = $this->route('coop')?->getKey();

        return [
            'name' => ['required', 'string', 'min:3', 'max:250'],
            'govt_registration_id' => ['required', 'string', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-\/\s]*$/', Rule::unique(Coop::class, 'govt_registration_id')->ignore($coopId)],
            'country_registered' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'min:10'],
            'telephone_number' => ['required', 'string', 'min:8', 'max:60'],
            'whatsapp_number' => ['nullable', 'string', 'min:8', 'max:60'],
            'telegram_number' => ['nullable', 'string', 'max:120'],
            'principal_contact_name' => ['required', 'string', 'regex:/^[A-Za-z\s]+$/', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique(Coop::class, 'email')->ignore($coopId)],
            'organization_type' => ['required', Rule::in(array_keys(Coop::organizationTypes()))],
            'other_organization_type' => ['nullable', 'required_if:organization_type,other', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:20'],
            'sector' => ['required', 'string', 'max:150'],
            'sector_description' => ['nullable', 'string'],
            'stores' => ['nullable', 'array'],
            'stores.*' => ['integer', 'exists:mp_stores,id'],
            'logo' => ['nullable', 'string', 'max:255'],
            'banner' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(CoopStatusEnum::values())],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
