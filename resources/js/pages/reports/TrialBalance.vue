<script setup lang="ts">
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { peso } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Download, Printer, Scale } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface Row {
    code: string;
    title: string;
    debit: string;
    credit: string;
}

interface Filters {
    fund_cluster_id: number | null;
    year: number;
    month: number;
}

interface Totals {
    debit: string;
    credit: string;
}

const props = defineProps<{
    fundClusters: FundCluster[];
    filters: Filters;
    rows: Row[];
    totals: Totals;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Reports', href: '/reports/trial-balance' },
    { title: 'Trial Balance', href: '/reports/trial-balance' },
];

const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

const fundClusterId = ref<number | null>(props.filters.fund_cluster_id);
const year = ref<number>(props.filters.year);
const month = ref<number>(props.filters.month);

const selectClass =
    'h-10 rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';

const applyFilters = () => {
    router.get(
        '/reports/trial-balance',
        {
            fund_cluster_id: fundClusterId.value ?? undefined,
            year: year.value,
            month: month.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const reportParams = computed(() => {
    const params = new URLSearchParams();
    if (fundClusterId.value) params.set('fund_cluster_id', String(fundClusterId.value));
    params.set('year', String(year.value));
    params.set('month', String(month.value));
    return params.toString();
});

const printUrl = computed(() => `/reports/trial-balance/print?${reportParams.value}`);
const csvUrl = computed(() => `/reports/trial-balance/csv?${reportParams.value}`);

const asOfLabel = computed(() => `${monthNames[props.filters.month - 1]} ${props.filters.year}`);
const balanced = computed(() => props.totals.debit === props.totals.credit);
</script>

<template>
    <Head title="Trial Balance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-xl font-semibold">Trial Balance</h1>
                    <p class="text-sm text-muted-foreground">Posted balances per account as of {{ asOfLabel }}.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a
                        :href="csvUrl"
                        class="shadow-xs inline-flex h-9 items-center gap-2 rounded-md border border-input bg-background px-4 text-sm font-medium hover:bg-accent hover:text-accent-foreground"
                    >
                        <Download class="h-4 w-4" />
                        Export CSV
                    </a>
                    <a
                        :href="printUrl"
                        target="_blank"
                        class="shadow-xs inline-flex h-9 items-center gap-2 rounded-md border border-input bg-background px-4 text-sm font-medium hover:bg-accent hover:text-accent-foreground"
                    >
                        <Printer class="h-4 w-4" />
                        Print
                    </a>
                </div>
            </div>

            <div
                v-if="fundClusters.length === 0"
                class="rounded-xl border border-dashed border-sidebar-border/70 p-10 text-center text-sm text-muted-foreground"
            >
                No fund clusters are configured yet. Ask an administrator to set up fund clusters before running reports.
            </div>

            <template v-else>
                <div class="flex flex-wrap items-end gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <div class="grid gap-2">
                        <Label for="fund-cluster">Fund cluster</Label>
                        <select id="fund-cluster" v-model.number="fundClusterId" :class="selectClass" @change="applyFilters">
                            <option v-for="fc in fundClusters" :key="fc.id" :value="fc.id">{{ fc.code }} — {{ fc.name }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="month">As of month</Label>
                        <select id="month" v-model.number="month" :class="selectClass" @change="applyFilters">
                            <option v-for="(name, index) in monthNames" :key="name" :value="index + 1">{{ name }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="year">Year</Label>
                        <input
                            id="year"
                            v-model.number="year"
                            type="number"
                            min="2000"
                            max="2100"
                            class="h-10 w-28 rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            @change="applyFilters"
                        />
                    </div>
                    <div class="ml-auto flex items-center gap-2 text-sm" :class="balanced ? 'text-green-600' : 'text-red-600'">
                        <Scale class="h-4 w-4" />
                        {{ balanced ? 'Balanced' : 'Out of balance' }}
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-sidebar-border/70 bg-muted/50 text-left dark:border-sidebar-border">
                                <th class="px-4 py-3 font-medium">Account Code</th>
                                <th class="px-4 py-3 font-medium">Account Title</th>
                                <th class="px-4 py-3 text-right font-medium">Debit</th>
                                <th class="px-4 py-3 text-right font-medium">Credit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="rows.length === 0">
                                <td colspan="4" class="px-4 py-10 text-center text-muted-foreground">
                                    No posted transactions for this fund cluster as of {{ asOfLabel }}.
                                </td>
                            </tr>
                            <tr
                                v-for="row in rows"
                                :key="row.code"
                                class="border-b border-sidebar-border/40 last:border-b-0 dark:border-sidebar-border/40"
                            >
                                <td class="px-4 py-2 font-mono">{{ row.code }}</td>
                                <td class="px-4 py-2">{{ row.title }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ +row.debit > 0 ? peso(row.debit) : '' }}</td>
                                <td class="px-4 py-2 text-right tabular-nums">{{ +row.credit > 0 ? peso(row.credit) : '' }}</td>
                            </tr>
                        </tbody>
                        <tfoot v-if="rows.length > 0">
                            <tr class="border-t border-sidebar-border/70 bg-muted/50 font-semibold dark:border-sidebar-border">
                                <td class="px-4 py-3" colspan="2">Totals</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ peso(totals.debit) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ peso(totals.credit) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
