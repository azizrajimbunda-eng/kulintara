<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { FileText, Printer } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface RcdRow {
    id: number;
    or_no: string;
    date: string;
    payer_name: string;
    nature: string | null;
    amount: string;
    status: string;
    deposit_no: string | null;
    fund_cluster: string | null;
}

interface Totals {
    collections: string;
    deposited: string;
    undeposited: string;
}

interface Filters {
    date_from: string;
    date_to: string;
    fund_cluster_id: number | null;
}

const props = defineProps<{
    rows: RcdRow[];
    totals: Totals;
    filters: Filters;
    fundClusters: FundCluster[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Collections', href: '/collections/ors' },
    { title: 'Report of Collections and Deposits', href: '/collections/rcd' },
];

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);
const fundClusterId = ref(props.filters.fund_cluster_id ? String(props.filters.fund_cluster_id) : '');

const applyFilters = () => {
    router.get(
        '/collections/rcd',
        {
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
            fund_cluster_id: fundClusterId.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const printUrl = computed(() => {
    const params = new URLSearchParams();
    if (dateFrom.value) params.set('date_from', dateFrom.value);
    if (dateTo.value) params.set('date_to', dateTo.value);
    if (fundClusterId.value) params.set('fund_cluster_id', fundClusterId.value);
    return `/collections/rcd/print?${params.toString()}`;
});

const statusClass = (value: string) =>
    value === 'issued'
        ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'
        : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300';

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30';
</script>

<template>
    <Head title="Report of Collections and Deposits" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-xl font-semibold">Report of Collections and Deposits</h1>
                <a :href="printUrl" target="_blank">
                    <Button variant="outline">
                        <Printer class="h-4 w-4" />
                        Print
                    </Button>
                </a>
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">From</span>
                    <Input v-model="dateFrom" type="date" class="h-9" @change="applyFilters" />
                </div>
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">To</span>
                    <Input v-model="dateTo" type="date" class="h-9" @change="applyFilters" />
                </div>
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">Fund cluster</span>
                    <select v-model="fundClusterId" :class="selectClass" @change="applyFilters">
                        <option value="">All</option>
                        <option v-for="fc in fundClusters" :key="fc.id" :value="String(fc.id)">{{ fc.code }} — {{ fc.name }}</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <div class="text-sm text-muted-foreground">Total collections</div>
                    <div class="mt-1 text-2xl font-semibold tabular-nums">{{ peso(totals.collections) }}</div>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <div class="text-sm text-muted-foreground">Total deposited</div>
                    <div class="mt-1 text-2xl font-semibold tabular-nums">{{ peso(totals.deposited) }}</div>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <div class="text-sm text-muted-foreground">Undeposited balance</div>
                    <div class="mt-1 text-2xl font-semibold tabular-nums">{{ peso(totals.undeposited) }}</div>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full min-w-[760px] text-sm">
                    <thead>
                        <tr class="border-b bg-muted/50 text-left">
                            <th class="px-3 py-2 font-medium">OR No.</th>
                            <th class="px-3 py-2 font-medium">Date</th>
                            <th class="px-3 py-2 font-medium">Payer</th>
                            <th class="px-3 py-2 font-medium">Nature of collection</th>
                            <th class="px-3 py-2 text-right font-medium">Amount</th>
                            <th class="px-3 py-2 font-medium">Status</th>
                            <th class="px-3 py-2 font-medium">Deposit No.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="rows.length === 0">
                            <td colspan="7" class="px-3 py-12 text-center text-muted-foreground">
                                <FileText class="mx-auto mb-2 h-8 w-8" />
                                No collections in the selected range.
                            </td>
                        </tr>
                        <tr v-for="row in rows" :key="row.id" class="border-b last:border-b-0 hover:bg-muted/30">
                            <td class="px-3 py-2 font-medium">{{ row.or_no }}</td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ row.date }}</td>
                            <td class="px-3 py-2">{{ row.payer_name }}</td>
                            <td class="px-3 py-2">{{ row.nature || '—' }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ peso(row.amount) }}</td>
                            <td class="px-3 py-2">
                                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium capitalize', statusClass(row.status)]">
                                    {{ row.status }}
                                </span>
                            </td>
                            <td class="px-3 py-2">
                                <span v-if="row.deposit_no" class="text-xs">{{ row.deposit_no }}</span>
                                <span v-else class="text-xs text-muted-foreground">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
