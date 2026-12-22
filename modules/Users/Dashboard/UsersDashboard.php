<?php

namespace Modules\Users\Dashboard;

use App\Models\User;
use App\Support\Dashboard\DashboardContext;
use App\Support\Dashboard\DashboardWidgets;
use App\Support\Dashboard\Widget;
use Illuminate\Support\Str;
use Modules\Users\Repositories\Contracts\UserRepository;

/**
 * Accounts on the platform, for the people who manage them.
 */
class UsersDashboard implements DashboardWidgets
{
    public function __construct(private readonly UserRepository $users) {}

    public function widgets(DashboardContext $context): array
    {
        if (! $context->user->can('users.view')) {
            return [];
        }

        $counts = $this->users->dashboardCounts($context->from());
        $index = route('admin.users.index');

        $widgets = [
            Widget::stat(
                key: 'users.total',
                order: 40,
                label: __('Accounts'),
                value: $counts['total'],
                delta: $counts['added'],
                href: $index,
            ),
            Widget::stat(
                key: 'users.unverified',
                order: 50,
                label: __('Email not verified'),
                value: $counts['unverified'],
                href: $index,
            ),
            Widget::breakdown(
                key: 'users.per-role',
                order: 60,
                title: __('Accounts by role'),
                description: __('Every account, by the role it holds.'),
                items: array_map(fn (string $role, int $count) => [
                    'label' => $this->roleLabel($role),
                    'value' => $count,
                ], array_keys($perRole = $this->users->countPerRole()), array_values($perRole)),
                empty: __('No accounts yet.'),
                href: $index,
            ),
            Widget::list(
                key: 'users.newest',
                order: 30,
                title: __('Newest accounts'),
                items: array_map(function (User $user) {
                    $role = $user->roles->pluck('name')->first();

                    return [
                        'id' => $user->id,
                        'title' => $user->name,
                        'subtitle' => $user->email,
                        'badge' => is_string($role) ? ['label' => $this->roleLabel($role), 'tone' => 'neutral'] : null,
                        'at' => $user->created_at?->toIso8601String(),
                    ];
                }, $this->users->newest(5)),
                empty: __('No accounts yet.'),
                href: $index,
            ),
        ];

        if ($context->user->can('users.create')) {
            $widgets[] = Widget::action('users.new', 40, __('New account'), route('admin.users.create'), 'user-plus');
        }

        return $widgets;
    }

    /**
     * "salon-owner" as the role badges show it: "Salon owner", translated.
     */
    private function roleLabel(string $role): string
    {
        return (string) __(Str::ucfirst(str_replace('-', ' ', $role)));
    }
}
