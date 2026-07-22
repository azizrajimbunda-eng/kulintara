<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { peso } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Download, Printer } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface AccountOption {
    id: number;
    code: string;
    title: string;
    normal_balance: string;
}

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface Entry {
    date: string;
    jev_no: string;
    particulars: string | null;
    debit: string;
    credit: string;
    balance: string;
}

interface Ledger {
    beginning_balance: string;
    entries: Entry[];
    totals: { debit: string; credit: string };
    ending_balance: string;
}

interface Filters {
    account_id: number | null;
    fund_cluster_id: number | null;
    date_from: string;
    date_to: string;
}

const props = defineProps<{
    accounts: AccountOption[];
    fundClusters: FundCluster[];
    filters: Filters;
    account: AccountOption | null;
    ledger: Ledger;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Reports', href: '/reports/general-ledger' },
    { title: 'General Ledger', href: '/reports/general-ledger' },
];

const accountId = ref<number | null>(props.filters.account_id);
const fundClusterId = ref<number | null>(props.filters.fund_cluster_id);
const dateFrom = ref<string>(props.filters.date_from);
const dateTo = ref<string>(props.filters.date_to);
const accountSearch = ref<string>('');

const selectClass =
    'h-10 rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';

const filteredAccounts = computed(() => {
    const term = accountSearch.value.trim().toLowerCase();
    if (term === '') return props.accounts;

    const matches = props.accounts.filter((a) => a.code.includes(term) || a.title.toLowerCase().includes(term));

    // Keep the selected account visible even when it does not match the search.
    const selected = props.accounts.find((a) => a.id === accountId.value);
    if (selected && !matches.some((a) => a.id === selected.id)) {
        return [selected, ...matches];
    }

    return matches;
});

const applyFilters = () => {
    router.get(
        '/reports/general-ledger',
        {
            account_id: accountId.value ?? undefined,
            fund_cluster_id: fundClusterId.value ?? undefined,
            date_from: dateFrom.value,
            date_to: dateTo.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const reportParams = computed(() => {
    const params = new URLSearchParams();
    if (accountId.value) params.set('account_id', String(accountId.value));
    if (fundClusterId.value) params.set('fund_cluster_id', String(fundClusterId.value));
    params.set('date_from', dateFrom.value);
    params.set('date_to', dateTo.value);
    return params.toString();
});

const printUrl = computed(() => `/reports/general-ledger/print?${reportParams.value}`);
const csvUrl = computed(() => `/reports/general-ledger/csv?${reportParams.value}`);
</script>

<template>
    <Head title="General Ledger" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-xl font-semibold">General Ledger</h1>
                    <p class="text-sm text-muted-foreground">Running-balance ledger of posted entries per account.</p>
                </div>
                <div v-if="account" class="flex items-center gap-2">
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
                v-if="fundClusters.length === 0 || accounts.length === 0"
                class="rounded-xl border border-dashed border-sidebar-border/70 p-10 text-center text-sm text-muted-foreground"
            >
                <template v-if="fundClusters.length === 0">
                    No fund clusters are configured yet. Ask an administrator to set up fund clusters before running reports.
                </template>
                <template v-else>No accounts exist in the chart of accounts yet.</template>
            </div>

            <template v-else>
                <div class="flex flex-wrap items-end gap-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <div class="grid gap-2">
                        <Label for="account-search">Search account</Label>
                        <Input id="account-search" v-model="accountSearch" type="text" placeholder="Code or title…" class="w-48" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="account">Account</Label>
                        <select id="account" v-model.number="accountId" :class="selectClass + ' max-w-md'" @change="applyFilters">
                            <option :value="null" disabled>Select an account…</option>
                            <option v-for="a in filteredAccounts" :key="a.id" :value="a.id">{{ a.code }} — {{ a.title }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="fund-cluster">Fund cluster</Label>
                        <select id="fund-cluster" v-model.number="fundClusterId" :class="selectClass" @change="applyFilters">
                            <option v-for="fc in fundClusters" :key="fc.id" :value="fc.id">{{ fc.code }} — {{ fc.name }}</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="date-from">From</Label>
                        <input
                            id="date-from"
                            v-model="dateFrom"
                            type="date"
                            class="h-10 rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            @change="applyFilters"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="date-to">To</Label>
                        <input
                            id="date-to"
                            v-model="dateTo"
                            type="date"
                            class="h-10 rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            @change="applyFilters"
                        />
                    </div>
                </div>

                <div v-if="!account" class="rounded-xl border border-dashed border-sidebar-border/70 p-10 text-center text-sm text-muted-foreground">
                    Select an account to view its ledger.
                </div>

                <template v-else>
                    <div class="flex flex-wrap items-center gap-3 text-sm">
                        <span class="font-mono font-semibold">{{ account.code }}</span>
                        <span class="font-medium">{{ account.title }}</span>
                        <span
                            class="rounded-full border border-sidebar-border/70 px-2 py-0.5 text-xs text-muted-foreground dark:border-sidebar-border"
                        >
                            {{ account.normal_balance }} normal
                        </span>
                        <span class="text-muted-foreground">{{ filters.date_from }} to {{ filters.date_to }}</span>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-sidebar-border/70 bg-muted/50 text-left dark:border-sidebar-border">
                                    <th class="px-4 py-3 font-medium">Date</th>
                                    <th class="px-4 py-3 font-medium">JEV No.</th>
                                    <th class="px-4 py-3 font-medium">Particulars</th>
                                    <th class="px-4 py-3 text-right font-medium">Debit</th>
                                    <th class="px-4 py-3 text-right font-medium">Credit</th>
                                    <th class="px-4 py-3 text-right font-medium">Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-sidebar-border/40 bg-muted/30 dark:border-sidebar-border/40">
                                    <td class="px-4 py-2 text-muted-foreground" colspan="3">Beginning balance</td>
                                    <td class="px-4 py-2"></td>
                                    <td class="px-4 py-2"></td>
                                    <td class="px-4 py-2 text-right font-medium tabular-nums">{{ peso(ledger.beginning_balance) }}</td>
                                </tr>
                                <tr v-if="ledger.entries.length === 0">
                                    <td colspan="6" class="px-4 py-10 text-center text-muted-foreground">
                                        No posted entries for this account within the selected period.
                                    </td>
                                </tr>
                                <tr
                                    v-for="(entry, index) in ledger.entries"
                                    :key="index"
                                    class="border-b border-sidebar-border/40 last:border-b-0 dark:border-sidebar-border/40"
                                >
                                    <td class="whitespace-nowrap px-4 py-2">{{ entry.date }}</td>
                                    <td class="whitespace-nowrap px-4 py-2 font-mono">{{ entry.jev_no }}</td>
                                    <td class="max-w-md truncate px-4 py-2">{{ entry.particulars }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ +entry.debit > 0 ? peso(entry.debit) : '' }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ +entry.credit > 0 ? peso(entry.credit) : '' }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums">{{ peso(entry.balance) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-sidebar-border/70 bg-muted/50 font-semibold dark:border-sidebar-border">
                                    <td class="px-4 py-3" colspan="3">Totals / Ending balance</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ peso(ledger.totals.debit) }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ peso(ledger.totals.credit) }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ peso(ledger.ending_balance) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </template>
            </template>
        </div>
    </AppLayout>
</template>
