<?php

namespace Botble\Coops\Http\Requests\Fronts;

use Botble\Coops\Models\Coop;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class CoopRegistrationRequest extends Request
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:250'],
            'govt_registration_id' => ['required', 'string', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-\/\s]*$/', Rule::unique(Coop::class, 'govt_registration_id')],
            'country_registered' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'min:10'],
            'telephone_number' => ['required', 'string', 'regex:/^[0-9\-\+\s\(\)]+$/', 'min:8', 'max:60'],
            'whatsapp_number' => ['nullable', 'string', 'regex:/^[0-9\-\+\s\(\)]+$/', 'min:8', 'max:60'],
            'telegram_number' => ['nullable', 'string', 'max:120'],
            'principal_contact_name' => ['required', 'string', 'regex:/^[A-Za-z\s]+$/', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique(Coop::class, 'email')],
            'organization_type' => ['required', Rule::in(array_keys(Coop::organizationTypes()))],
            'other_organization_type' => ['nullable', 'required_if:organization_type,other', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:20'],
            'sector' => ['required', 'string', 'max:150'],
            'sector_description' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'stores' => ['nullable', 'array'],
            'stores.*' => ['nullable', 'integer', 'exists:mp_stores,id'],
            'members' => ['required', 'array', 'min:1'],
            'members.*.name' => ['required', 'string', 'min:2', 'max:150'],
            'members.*.phone' => ['required', 'string', 'regex:/^[0-9\-\+\s\(\)]+$/', 'min:8', 'max:60'],
            'members.*.designation' => ['required', 'string', 'min:2', 'max:150'],
            'members.*.profile_image' => ['nullable', 'image', 'max:2048'],
        ];
    }
}
