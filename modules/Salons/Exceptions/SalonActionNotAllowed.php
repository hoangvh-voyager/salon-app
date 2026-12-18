<?php

namespace Modules\Salons\Exceptions;

use RuntimeException;

/**
 * A business rule stopped the action. The message is safe to show the user.
 */
class SalonActionNotAllowed extends RuntimeException
{
    public static function selectInactive(): self
    {
        return new self(__('This salon is switched off. Switch it on before you work in it.'));
    }

    public static function deleteLastBranch(): self
    {
        return new self(__('A salon needs at least one branch, so the last one can\'t be deleted.'));
    }

    public static function removeSelf(): self
    {
        return new self(__('You can\'t remove yourself from the team.'));
    }

    public static function lastOwner(): self
    {
        return new self(__('A salon needs at least one owner. Make someone else the owner first.'));
    }
}
