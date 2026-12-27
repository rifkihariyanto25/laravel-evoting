<?php

namespace App\Http\Requests;

use App\Models\Election;
use App\Models\Voter;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VoterStoreRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['identity_number' => Voter::normalizeIdentity($this->identity_number)]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $label = Election::current()->identity_label;

        return [
            'name' => 'required|string|max:255',
            'identity_number' => [
                // nomor pemilih yang kosong dibuatkan nomor urut
                $label === Election::GENERIC_LABEL && $this->isMethod('POST') ? 'nullable' : 'required',
                Rule::unique('voters')->ignore($this->route('voter')),
                fn (string $attribute, mixed $value, Closure $fail) => ($error = Voter::identityError($value, $label)) && $fail($error),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['identity_number' => Election::current()->identity_label];
    }
}
