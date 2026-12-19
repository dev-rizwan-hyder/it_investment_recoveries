<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

class LinkSquareTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return ['square_team_member_id' => ['required', 'string', 'max:191', 'regex:/^[A-Za-z0-9_-]+$/']];
    }

    public function messages(): array
    {
        return [
            'square_team_member_id.required' => 'Choose a Square team member.',
            'square_team_member_id.*' => 'That is not a valid Square team member.',
        ];
    }
}
