<?php

namespace App\Http\Requests;

use App\Models\Voter;
use Illuminate\Foundation\Http\FormRequest;

class VoterUpdateRequest extends FormRequest
{

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            // email milik akun user, jadi yang dikecualikan id user, bukan id voter
            'email' => 'required|email|unique:users,email,' . Voter::findOrFail($this->route('voter'))->user_id,
            'password' => 'nullable|string|min:8',
            // 'nim' => 'required|string|max:10',
        ];
    }
}
