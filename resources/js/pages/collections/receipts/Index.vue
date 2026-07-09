<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, ReceiptText, Search } from 'lucide-vue-next';
import { ref } from 'vue';

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface ReceiptRow {
    id: number;
    or_no: string;
    date: string;
    payer_name: string;
    mode: string;
    total_amount: string;
    status: string;
    deposit_id: number | null;
    fund_cluster: FundCluster | null;
    collecting_officer: { id: number; name: string } | null;
    deposit: { id: number; deposit_no: string } | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
}

interface Filters {
    fund_cluster_id?: string | number | null;
    status?: string | null;
    deposited?: string | null;
    date_from?: string | null;
    date_to?: string | null;
    search?: string | null;
}

const props = defineProps<{
    receipts: Paginated<ReceiptRow>;
    fundClusters: FundCluster[];
    filters: Filters;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Collections', href: '/collections/ors' },
    { title: 'Official Receipts', href: '/collections/ors' },
];

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const fundClusterId = ref(props.filters.fund_cluster_id ? String(props.filters.fund_cluster_id) : '');
const status = ref(props.filters.status ?? '');
const deposited = ref(props.filters.deposited ?? '');
const dateFrom = ref(props.filters.date_from ?? '');
const dateTo = ref(props.filters.date_to ?? '');
const search = ref(props.filters.search ?? '');

const applyFilters = () => {
    router.get(
        '/collections/ors',
        {
            fund_cluster_id: fundClusterId.value || undefined,
            status: status.value || undefined,
            deposited: deposited.value || undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const statusClass = (value: string) =>
    value === 'issued'
        ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'
        : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300';

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30';
</script>

<template>
    <Head title="Official Receipts" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-xl font-semibold">Official Receipts</h1>
                <Link href="/collections/ors/create">
                    <Button>
                        <Plus class="h-4 w-4" />
                        Issue Official Receipt
                    </Button>
                </Link>
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">Fund cluster</span>
                    <select v-model="fundClusterId" :class="selectClass" @change="applyFilters">
                        <option value="">All</option>
                        <option v-for="fc in fundClusters" :key="fc.id" :value="String(fc.id)">{{ fc.code }} — {{ fc.name }}</option>
                    </select>
                </div>
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">Status</span>
                    <select v-model="status" :class="selectClass" @change="applyFilters">
                        <option value="">All</option>
                        <option value="issued">Issued</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">Deposit</span>
                    <select v-model="deposited" :class="selectClass" @change="applyFilters">
                        <option value="">All</option>
                        <option value="deposited">Deposited</option>
                        <option value="undeposited">Undeposited</option>
                    </select>
                </div>
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">From</span>
                    <Input v-model="dateFrom" type="date" class="h-9" @change="applyFilters" />
                </div>
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">To</span>
                    <Input v-model="dateTo" type="date" class="h-9" @change="applyFilters" />
                </div>
                <div class="grid flex-1 gap-1 md:max-w-xs">
                    <span class="text-xs text-muted-foreground">Search</span>
                    <div class="flex gap-2">
                        <Input v-model="search" type="search" placeholder="OR no. or payer" class="h-9" @keyup.enter="applyFilters" />
                        <Button variant="outline" size="icon" class="h-9 w-9 shrink-0" @click="applyFilters">
                            <Search class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full min-w-[720px] text-sm">
                    <thead>
                        <tr class="border-b bg-muted/50 text-left">
                            <th class="px-3 py-2 font-medium">OR No.</th>
                            <th class="px-3 py-2 font-medium">Date</th>
                            <th class="px-3 py-2 font-medium">Payer</th>
                            <th class="px-3 py-2 font-medium">Fund</th>
                            <th class="px-3 py-2 font-medium">Mode</th>
                            <th class="px-3 py-2 text-right font-medium">Amount</th>
                            <th class="px-3 py-2 font-medium">Status</th>
                            <th class="px-3 py-2 font-medium">Deposit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="receipts.data.length === 0">
                            <td colspan="8" class="px-3 py-12 text-center text-muted-foreground">
                                <ReceiptText class="mx-auto mb-2 h-8 w-8" />
                                No official receipts found.
                            </td>
                        </tr>
                        <tr v-for="receipt in receipts.data" :key="receipt.id" class="border-b last:border-b-0 hover:bg-muted/30">
                            <td class="px-3 py-2">
                                <Link :href="`/collections/ors/${receipt.id}`" class="font-medium text-primary hover:underline">
                                    {{ receipt.or_no }}
                                </Link>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ receipt.date?.slice(0, 10) }}</td>
                            <td class="px-3 py-2">{{ receipt.payer_name }}</td>
                            <td class="px-3 py-2">{{ receipt.fund_cluster?.code }}</td>
                            <td class="px-3 py-2 capitalize">{{ receipt.mode }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ peso(receipt.total_amount) }}</td>
                            <td class="px-3 py-2">
                                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium capitalize', statusClass(receipt.status)]">
                                    {{ receipt.status }}
                                </span>
                            </td>
                            <td class="px-3 py-2">
                                <span v-if="receipt.deposit" class="text-xs">{{ receipt.deposit.deposit_no }}</span>
                                <span v-else class="text-xs text-muted-foreground">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="receipts.data.length > 0" class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground">
                <span>Showing {{ receipts.from }}–{{ receipts.to }} of {{ receipts.total }}</span>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, i) in receipts.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-state
                            :class="[
                                'rounded-md border px-3 py-1',
                                link.active ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-muted',
                            ]"
                        >
                            <span v-html="link.label" />
                        </Link>
                        <span v-else class="rounded-md border px-3 py-1 opacity-50" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
