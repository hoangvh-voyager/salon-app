<?php

namespace Modules\Salons\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Password;
use Modules\Salons\Services\TeamService;

class UpdateTeamMemberRequest extends StoreTeamMemberRequest
{
    public function authorize(): bool
    {
        return app(TeamService::class)->canManage($this->user(), $this->member(), 'team.update');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->member()->id),
            // Leave the password empty to keep the current one.
            'password' => ['nullable', 'string', Password::default(), 'confirmed'],
            ...$this->roleRules(),
        ];
    }

    private function member(): User
    {
        /** @var User $member */
        $member = $this->route('member');

        return $member;
    }
}
