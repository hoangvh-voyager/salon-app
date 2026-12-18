const roles: Record<string, { label: string; hint: string }> = {
    'salon-owner': {
        label: 'Owner',
        hint: 'Everything in the salon, including branches and the team.',
    },
    'salon-manager': {
        label: 'Manager',
        hint: 'Runs services and staff. Sees branches and the team.',
    },
    receptionist: {
        label: 'Receptionist',
        hint: 'Sees services and staff to take bookings.',
    },
    technician: {
        label: 'Technician',
        hint: 'Sees the services menu.',
    },
};

export function salonRoleLabel(role: string | null): string {
    if (role === null) {
        return 'No salon role';
    }

    return roles[role]?.label ?? role;
}

export function salonRoleHint(role: string): string | undefined {
    return roles[role]?.hint;
}
