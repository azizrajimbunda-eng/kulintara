<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavGroup from '@/components/NavGroup.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData, type UserRole } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Banknote,
    BookOpen,
    BookText,
    Building2,
    CalendarDays,
    ClipboardList,
    Code2,
    Contact,
    CreditCard,
    FileText,
    Landmark,
    LayoutGrid,
    Library,
    ListTree,
    Receipt,
    Scale,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

interface RoleScopedNavItem extends NavItem {
    /** Roles allowed to see this item, mirroring its route's `role:` middleware. Omit for all roles. */
    roles?: UserRole[];
}

interface NavGroupItem {
    label: string;
    items: RoleScopedNavItem[];
}

const allNavGroups: NavGroupItem[] = [
    {
        label: 'Overview',
        items: [{ title: 'Dashboard', href: '/dashboard', icon: LayoutGrid }],
    },
    {
        label: 'General Ledger',
        items: [{ title: 'Journal Entry Vouchers', href: '/gl/jevs', icon: BookOpen, roles: ['admin', 'accountant'] }],
    },
    {
        label: 'Disbursements',
        items: [
            { title: 'Obligation Requests', href: '/disbursements/ors', icon: FileText, roles: ['admin', 'accountant', 'budget_officer'] },
            { title: 'Disbursement Vouchers', href: '/disbursements/dvs', icon: Banknote, roles: ['admin', 'accountant', 'cashier'] },
        ],
    },
    {
        label: 'Collections',
        items: [
            { title: 'Official Receipts', href: '/collections/ors', icon: Receipt, roles: ['admin', 'cashier', 'accountant'] },
            { title: 'Deposits', href: '/collections/deposits', icon: Landmark, roles: ['admin', 'cashier', 'accountant'] },
            { title: 'Report of Collections', href: '/collections/rcd', icon: ClipboardList, roles: ['admin', 'cashier', 'accountant'] },
        ],
    },
    {
        label: 'Reports',
        items: [
            { title: 'Trial Balance', href: '/reports/trial-balance', icon: Scale },
            { title: 'Journals', href: '/reports/journals', icon: BookText },
            { title: 'General Ledger', href: '/reports/general-ledger', icon: Library },
        ],
    },
    {
        label: 'Administration',
        items: [
            { title: 'Agency Profile', href: '/admin/agency', icon: Building2, roles: ['admin'] },
            { title: 'Users', href: '/admin/users', icon: Users, roles: ['admin'] },
            { title: 'Chart of Accounts', href: '/admin/accounts', icon: ListTree, roles: ['admin'] },
            { title: 'Bank Accounts', href: '/admin/bank-accounts', icon: CreditCard, roles: ['admin'] },
            { title: 'Payees', href: '/admin/payees', icon: Contact, roles: ['admin'] },
            { title: 'Accounting Periods', href: '/admin/periods', icon: CalendarDays, roles: ['admin'] },
        ],
    },
];

const page = usePage<SharedData>();

const navGroups = computed<NavGroupItem[]>(() => {
    const role = page.props.auth.user.role;

    return allNavGroups
        .map((group) => ({
            label: group.label,
            items: group.items.filter((item) => !item.roles || item.roles.includes(role)),
        }))
        .filter((group) => group.items.length > 0);
});

// The source link satisfies AGPL section 13, which requires that users
// interacting with the software over a network be offered its source. It reads
// from config so an operator running a modified build points at their own
// repository rather than upstream.
const footerNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'COA GAM for NGAs',
            href: 'https://www.coa.gov.ph',
            icon: BookOpen,
        },
    ];

    if (page.props.sourceUrl) {
        items.push({
            title: 'Source code (AGPL)',
            href: page.props.sourceUrl,
            icon: Code2,
        });
    }

    return items;
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/dashboard">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavGroup v-for="group in navGroups" :key="group.label" :label="group.label" :items="group.items" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
