<script setup lang="ts">
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { peso } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Download, Printer } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface JevLine {
    account_code: string;
    account_title: string;
    particulars: string | null;
    debit: string;
    credit: string;
}

interface Jev {
    id: number;
    jev_no: string;
    date: string;
    particulars: string;
    lines: JevLine[];
    total_debit: string;
    total_credit: string;
}

interface Filters {
    journal_type: string;
    fund_cluster_id: number | null;
    year: number;
    month: number;
}

interface Totals {
    debit: string;
    credit: string;
}

const props = defineProps<{
    journalTypes: Record<string, string>;
    fundClusters: FundCluster[];
    filters: Filters;
    jevs: Jev[];
    totals: Totals;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Reports', href: '/reports/journals' },
    { title: 'Journals', href: '/reports/journals' },
];

const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

const journalType = ref<string>(props.filters.journal_type);
const fundClusterId = ref<number | null>(props.filters.fund_cluster_id);
const year = ref<number>(props.filters.year);
const month = ref<number>(props.filters.month);

const selectClass =
    'h-10 rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';

const applyFilters = () => {
    router.get(
        '/reports/journals',
        {
            journal_type: journalType.value,
            fund_cluster_id: fundClusterId.value ?? undefined,
            year: year.value,
            month: month.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const reportParams = computed(() => {
    const params = new URLSearchParams();
    params.set('journal_type', journalType.value);
    if (fundClusterId.value) params.set('fund_cluster_id', String(fundClusterId.value));
    params.set('year', String(year.value));
    params.set('month', String(month.value));
    return params.toString();
});

const printUrl = computed(() => `/reports/journals/print?${reportParams.value}`);
const csvUrl = computed(() => `/reports/journals/csv?${reportParams.value}`);

const periodLabel = computed(() => `${monthNames[props.filters.month - 1]} ${props.filters.year}`);
const journalTitle = computed(() => props.journalTypes[props.filters.journal_type] ?? 'Journal');
</script>

<template>
    <Head title="Journals" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-xl font-semibold">{{ journalTitle }}</h1>
                    <p class="text-sm text-muted-foreground">Posted journal entry vouchers for {{ periodLabel }}.</p>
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
                        <Label for="journal-type">Journal</Label>
                        <select id="journal-type" v-model="journalType" :class="selectClass" @change="applyFilters">
                            <option v-for="(label, code) in journalTypes" :key="code" :value="code">{{ code }} — {{ label }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="fund-cluster">Fund cluster</Label>
                        <select id="fund-cluster" v-model.number="fundClusterId" :class="selectClass" @change="applyFilters">
                            <option v-for="fc in fundClusters" :key="fc.id" :value="fc.id">{{ fc.code }} — {{ fc.name }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="month">Month</Label>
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
                </div>

                <div
                    v-if="jevs.length === 0"
                    class="rounded-xl border border-dashed border-sidebar-border/70 p-10 text-center text-sm text-muted-foreground"
                >
                    No posted {{ journalTitle }} entries for {{ periodLabel }}.
                </div>

                <div v-for="jev in jevs" :key="jev.id" class="overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-sidebar-border/70 bg-muted/50 px-4 py-3 dark:border-sidebar-border"
                    >
                        <div class="flex flex-wrap items-center gap-3 text-sm">
                            <span class="font-mono font-semibold">{{ jev.jev_no }}</span>
                            <span class="text-muted-foreground">{{ jev.date }}</span>
                        </div>
                        <span class="max-w-xl truncate text-sm text-muted-foreground">{{ jev.particulars }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-sidebar-border/40 text-left dark:border-sidebar-border/40">
                                    <th class="px-4 py-2 font-medium">Account Code</th>
                                    <th class="px-4 py-2 font-medium">Account Title</th>
                                    <th class="px-4 py-2 text-right font-medium">Debit</th>
                                    <th class="px-4 py-2 text-right font-medium">Credit</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="(line, index) in jev.lines"
                                    :key="index"
                                    class="border-b border-sidebar-border/40 last:border-b-0 dark:border-sidebar-border/40"
                                >
                                    <td class="px-4 py-2 font-mono">{{ line.account_code }}</td>
                                    <td class="px-4 py-2">{{ line.account_title }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ +line.debit > 0 ? peso(line.debit) : '' }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ +line.credit > 0 ? peso(line.credit) : '' }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-sidebar-border/70 font-medium dark:border-sidebar-border">
                                    <td class="px-4 py-2" colspan="2">JEV total</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ peso(jev.total_debit) }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ peso(jev.total_credit) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div
                    v-if="jevs.length > 0"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sidebar-border/70 bg-muted/50 px-4 py-3 text-sm font-semibold dark:border-sidebar-border"
                >
                    <span>Grand total ({{ jevs.length }} JEV{{ jevs.length === 1 ? '' : 's' }})</span>
                    <span class="flex gap-8 tabular-nums">
                        <span>Debit: {{ peso(totals.debit) }}</span>
                        <span>Credit: {{ peso(totals.credit) }}</span>
                    </span>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
