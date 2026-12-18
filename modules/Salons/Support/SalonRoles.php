<?php

namespace Modules\Salons\Support;

/**
 * The roles a salon hands to its own people. Each module gives these roles
 * their permissions in its module.json, so a new module can extend them
 * without touching this class.
 *
 * Accounts with these roles only ever see the salon they belong to. The
 * platform roles (super admin, admin) stay outside salons.
 */
final class SalonRoles
{
    public const OWNER = 'salon-owner';

    public const MANAGER = 'salon-manager';

    public const RECEPTIONIST = 'receptionist';

    public const TECHNICIAN = 'technician';

    /**
     * Highest first, the order the team page lists them in.
     *
     * @var list<string>
     */
    public const ALL = [self::OWNER, self::MANAGER, self::RECEPTIONIST, self::TECHNICIAN];

    /**
     * The salon role of an account that holds several roles, highest first.
     *
     * @param  array<array-key, string>  $roles
     */
    public static function highest(array $roles): ?string
    {
        foreach (self::ALL as $role) {
            if (in_array($role, $roles, true)) {
                return $role;
            }
        }

        return null;
    }
}
