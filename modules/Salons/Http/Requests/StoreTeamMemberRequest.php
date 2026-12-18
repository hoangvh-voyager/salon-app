<?php

namespace Modules\Salons\Http\Requests;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Salons\Support\SalonRoles;

class StoreTeamMemberRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    public function authorize(): bool
    {
        return $this->user()->can('team.create');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            ...$this->roleRules(),
        ];
    }

    /**
     * Only salon roles can be handed out from a salon, never platform ones.
     *
     * @return array<string, array<mixed>>
     */
    protected function roleRules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in(SalonRoles::ALL), Rule::exists('roles', 'name')],
        ];
    }
}
