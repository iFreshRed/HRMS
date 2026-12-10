<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $identityRules = $this->user()?->role === 'employee'
            ? [
                'first_name' => ['required', 'string', 'max:120'],
                'middle_name' => ['nullable', 'string', 'max:120'],
                'last_name' => ['nullable', 'string', 'max:120'],
                'contact_number' => ['nullable', 'string', 'max:40'],
                'address' => ['nullable', 'string', 'max:2000'],
                'gender' => ['nullable', Rule::in(['Female', 'Male', 'Other', 'Prefer not to say'])],
            ]
            : ['name' => ['required', 'string', 'max:255']];
        $secondaryEmailRules = $this->user()?->role === 'employee'
            ? [
                'secondary_email' => [
                    'nullable',
                    'string',
                    'lowercase',
                    'email',
                    'max:255',
                    Rule::notIn([$this->user()->email]),
                    Rule::unique(User::class, 'email')->ignore($this->user()->id),
                    Rule::unique(User::class, 'secondary_email')->ignore($this->user()->id),
                ],
            ]
            : [];

        return $identityRules + $secondaryEmailRules + [
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
                Rule::unique(User::class, 'secondary_email')->ignore($this->user()->id),
                Rule::notIn(array_filter([$this->user()->secondary_email])),
            ],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:'.Carbon::today('Asia/Manila')->toDateString()],
            'profile_photo' => ['nullable', 'image', 'mimes:png', 'extensions:png', 'max:2048'],
        ];
    }
}
