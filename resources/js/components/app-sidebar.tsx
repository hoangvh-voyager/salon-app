import { Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    Box,
    History,
    LayoutGrid,
    MapPin,
    Scissors,
    ShieldCheck,
    Store,
    UserCog,
    Users,
    UsersRound,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const overviewItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

/**
 * Icons a module can name in its module.json "navigation" entries.
 * Add an icon here when a new module needs one.
 */
const moduleIcons: Record<string, LucideIcon> = {
    box: Box,
    history: History,
    'map-pin': MapPin,
    scissors: Scissors,
    'shield-check': ShieldCheck,
    store: Store,
    'user-cog': UserCog,
    users: Users,
    'users-round': UsersRound,
};

export function AppSidebar() {
    // The server only sends links of enabled modules the user may open.
    const { navigation } = usePage().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={overviewItems} label="Overview" />
                {navigation.map((group) => (
                    <NavMain
                        key={group.label}
                        label={group.label}
                        items={group.items.map((item) => ({
                            title: item.title,
                            href: item.href,
                            icon: moduleIcons[item.icon ?? ''] ?? Box,
                        }))}
                    />
                ))}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
