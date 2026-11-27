import {
    ChartNoAxesCombined,
    LayoutGrid,
    Package,
    Settings,
    ShoppingBag,
    Users,
} from '@lucide/vue';
import type { NavItem } from '@/types';

export type NavGroup = {
    label: string;
    items: NavItem[];
};

export const navGroups: NavGroup[] = [
    {
        label: 'Overview',
        items: [
            {
                title: 'Dashboard',
                href: '/dashboard',
                icon: LayoutGrid,
            },
            {
                title: 'Analytics',
                href: '/analytics',
                icon: ChartNoAxesCombined,
                badge: 'New',
            },
        ],
    },
    {
        label: 'Store',
        items: [
            {
                title: 'Orders',
                href: '/orders',
                icon: ShoppingBag,
            },
            {
                title: 'Products',
                href: '/products',
                icon: Package,
            },
            {
                title: 'Customers',
                href: '/customers',
                icon: Users,
            },
        ],
    },
    {
        label: 'Workspace',
        items: [
            {
                title: 'Settings',
                href: '/settings/profile',
                icon: Settings,
            },
        ],
    },
];


