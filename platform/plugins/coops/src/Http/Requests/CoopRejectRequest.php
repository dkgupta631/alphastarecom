<?php

namespace Botble\Coops\Http\Requests;

use Botble\Support\Http\Requests\Request;

class CoopRejectRequest extends Request
{
    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }
}
