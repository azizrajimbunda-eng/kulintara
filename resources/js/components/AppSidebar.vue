<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavGroup from '@/components/NavGroup.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import {
    Banknote,
    BookOpen,
    BookText,
    Building2,
    CalendarDays,
    ClipboardList,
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
import AppLogo from './AppLogo.vue';

interface NavGroupItem {
    label: string;
    items: NavItem[];
}

const navGroups: NavGroupItem[] = [
    {
        label: 'Overview',
        items: [{ title: 'Dashboard', href: '/dashboard', icon: LayoutGrid }],
    },
    {
        label: 'General Ledger',
        items: [{ title: 'Journal Entry Vouchers', href: '/gl/jevs', icon: BookOpen }],
    },
    {
        label: 'Disbursements',
        items: [
            { title: 'Obligation Requests', href: '/disbursements/ors', icon: FileText },
            { title: 'Disbursement Vouchers', href: '/disbursements/dvs', icon: Banknote },
        ],
    },
    {
        label: 'Collections',
        items: [
            { title: 'Official Receipts', href: '/collections/ors', icon: Receipt },
            { title: 'Deposits', href: '/collections/deposits', icon: Landmark },
            { title: 'Report of Collections', href: '/collections/rcd', icon: ClipboardList },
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
            { title: 'Agency Profile', href: '/admin/agency', icon: Building2 },
            { title: 'Users', href: '/admin/users', icon: Users },
            { title: 'Chart of Accounts', href: '/admin/accounts', icon: ListTree },
            { title: 'Bank Accounts', href: '/admin/bank-accounts', icon: CreditCard },
            { title: 'Payees', href: '/admin/payees', icon: Contact },
            { title: 'Accounting Periods', href: '/admin/periods', icon: CalendarDays },
        ],
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'COA GAM for NGAs',
        href: 'https://www.coa.gov.ph',
        icon: BookOpen,
    },
];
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
