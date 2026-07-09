<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Banknote, BookPlus, FileClock, FilePlus2, HandCoins, ReceiptText, Wallet } from 'lucide-vue-next';

interface DashboardStats {
    collections_this_month: string;
    disbursements_this_month: string;
    cash_position: string;
    pending_dvs: number;
}

interface RecentDv {
    id: number;
    dv_no: string;
    date: string;
    payee: string | null;
    net_amount: string;
    status: string;
}

interface RecentOr {
    id: number;
    or_no: string;
    date: string;
    payer_name: string;
    total_amount: string;
    status: string;
}

defineProps<{
    stats: DashboardStats;
    recent_dvs: RecentDv[];
    recent_ors: RecentOr[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const statusLabels: Record<string, string> = {
    draft: 'Draft',
    for_approval: 'For Approval',
    approved: 'Approved',
    paid: 'Paid',
    cancelled: 'Cancelled',
    issued: 'Issued',
};

const statusClasses: Record<string, string> = {
    draft: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    for_approval: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    approved: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
    paid: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
    issued: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
};

const statusLabel = (status: string) => statusLabels[status] ?? status;
const statusClass = (status: string) => statusClasses[status] ?? statusClasses.draft;
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <!-- Stat tiles -->
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium">Collections This Month</CardTitle>
                        <HandCoins class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums">{{ peso(stats.collections_this_month) }}</div>
                        <p class="text-xs text-muted-foreground">Issued official receipts</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium">Disbursements This Month</CardTitle>
                        <Banknote class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums">{{ peso(stats.disbursements_this_month) }}</div>
                        <p class="text-xs text-muted-foreground">Paid disbursement vouchers</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium">Cash Position</CardTitle>
                        <Wallet class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums">{{ peso(stats.cash_position) }}</div>
                        <p class="text-xs text-muted-foreground">Posted balances of cash accounts (101*)</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium">Pending DVs</CardTitle>
                        <FileClock class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums">{{ stats.pending_dvs }}</div>
                        <p class="text-xs text-muted-foreground">Draft, for approval or approved</p>
                    </CardContent>
                </Card>
            </div>

            <!-- Quick links -->
            <div class="flex flex-wrap gap-2">
                <Button as-child>
                    <Link href="/gl/jevs/create">
                        <BookPlus class="h-4 w-4" />
                        New JEV
                    </Link>
                </Button>
                <Button as-child variant="outline">
                    <Link href="/disbursements/dvs/create">
                        <FilePlus2 class="h-4 w-4" />
                        New DV
                    </Link>
                </Button>
                <Button as-child variant="outline">
                    <Link href="/collections/ors/create">
                        <ReceiptText class="h-4 w-4" />
                        New OR
                    </Link>
                </Button>
            </div>

            <!-- Recent documents -->
            <div class="grid gap-4 lg:grid-cols-2">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle class="text-base font-semibold">Recent Disbursement Vouchers</CardTitle>
                        <Link href="/disbursements/dvs" class="text-sm text-muted-foreground hover:text-foreground hover:underline">View all</Link>
                    </CardHeader>
                    <CardContent>
                        <div v-if="recent_dvs.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                            No disbursement vouchers yet.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b text-left text-xs uppercase text-muted-foreground">
                                        <th class="pb-2 pr-2 font-medium">DV No.</th>
                                        <th class="pb-2 pr-2 font-medium">Date</th>
                                        <th class="pb-2 pr-2 font-medium">Payee</th>
                                        <th class="pb-2 pr-2 text-right font-medium">Net Amount</th>
                                        <th class="pb-2 font-medium">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="dv in recent_dvs" :key="dv.id" class="border-b last:border-0">
                                        <td class="py-2 pr-2 font-medium whitespace-nowrap">
                                            <Link :href="`/disbursements/dvs/${dv.id}`" class="hover:underline">{{ dv.dv_no }}</Link>
                                        </td>
                                        <td class="py-2 pr-2 whitespace-nowrap">{{ dv.date }}</td>
                                        <td class="py-2 pr-2">{{ dv.payee ?? '—' }}</td>
                                        <td class="py-2 pr-2 text-right whitespace-nowrap tabular-nums">{{ peso(dv.net_amount) }}</td>
                                        <td class="py-2">
                                            <span
                                                class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap"
                                                :class="statusClass(dv.status)"
                                            >
                                                {{ statusLabel(dv.status) }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-3">
                        <CardTitle class="text-base font-semibold">Recent Collections</CardTitle>
                        <Link href="/collections/ors" class="text-sm text-muted-foreground hover:text-foreground hover:underline">View all</Link>
                    </CardHeader>
                    <CardContent>
                        <div v-if="recent_ors.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                            No official receipts yet.
                        </div>
                        <div v-else class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b text-left text-xs uppercase text-muted-foreground">
                                        <th class="pb-2 pr-2 font-medium">OR No.</th>
                                        <th class="pb-2 pr-2 font-medium">Date</th>
                                        <th class="pb-2 pr-2 font-medium">Payer</th>
                                        <th class="pb-2 pr-2 text-right font-medium">Amount</th>
                                        <th class="pb-2 font-medium">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="or in recent_ors" :key="or.id" class="border-b last:border-0">
                                        <td class="py-2 pr-2 font-medium whitespace-nowrap">
                                            <Link :href="`/collections/ors/${or.id}`" class="hover:underline">{{ or.or_no }}</Link>
                                        </td>
                                        <td class="py-2 pr-2 whitespace-nowrap">{{ or.date }}</td>
                                        <td class="py-2 pr-2">{{ or.payer_name }}</td>
                                        <td class="py-2 pr-2 text-right whitespace-nowrap tabular-nums">{{ peso(or.total_amount) }}</td>
                                        <td class="py-2">
                                            <span
                                                class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap"
                                                :class="statusClass(or.status)"
                                            >
                                                {{ statusLabel(or.status) }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
