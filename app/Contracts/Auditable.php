<?php

namespace App\Contracts;

/**
 * A model whose changes go into the activity log. The Audit module records
 * them while it is switched on; nothing happens when it is off, so other
 * modules can implement this without depending on Audit.
 */
interface Auditable
{
    /**
     * Name shown for this record in the activity log, such as a service's
     * name. It is copied into the log, so it still shows after a delete.
     */
    public function auditName(): string;

    /**
     * The salon this record belongs to. Null for an account, which lives
     * outside the salon tables: its changes go to the log of the salon the
     * user is working in, only when the account is a member of that salon.
     */
    public function auditSalonId(): ?int;
}
