<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { FileText, Plus, Search } from 'lucide-vue-next';
import { ref } from 'vue';

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface OrsRow {
    id: number;
    ors_no: string;
    date: string;
    status: string;
    total_amount: string;
    particulars: string;
    payee: { id: number; name: string } | null;
    fund_cluster: { id: number; code: string; name: string } | null;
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
    fund_cluster_id: string;
    status: string;
    date_from: string;
    date_to: string;
    search: string;
}

const props = defineProps<{
    orsList: Paginated<OrsRow>;
    fundClusters: FundCluster[];
    filters: Filters;
    flash?: { success?: string | null };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Disbursements', href: '/disbursements/ors' },
    { title: 'Obligation Requests', href: '/disbursements/ors' },
];

const filters = ref<Filters>({ ...props.filters });

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const applyFilters = () => {
    router.get('/disbursements/ors', { ...filters.value }, { preserveState: true, replace: true });
};

const resetFilters = () => {
    filters.value = { fund_cluster_id: '', status: '', date_from: '', date_to: '', search: '' };
    applyFilters();
};

const statusClass = (status: string): string => {
    switch (status) {
        case 'draft':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300';
        case 'obligated':
            return 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300';
        case 'cancelled':
            return 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300';
        default:
            return 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300';
    }
};

const formatDate = (value: string) =>
    new Date(value).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
</script>

<template>
    <Head title="Obligation Requests" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div
                v-if="flash?.success"
                class="rounded-md border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-300"
            >
                {{ flash.success }}
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-xl font-semibold">Obligation Requests</h1>
                    <p class="text-sm text-muted-foreground">Obligation Request and Status (ORS) documents</p>
                </div>
                <Link href="/disbursements/ors/create">
                    <Button>
                        <Plus class="h-4 w-4" />
                        New ORS
                    </Button>
                </Link>
            </div>

            <div class="flex flex-wrap items-end gap-2 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <div class="grid gap-1">
                    <label class="text-xs font-medium text-muted-foreground" for="filter-fc">Fund Cluster</label>
                    <select
                        id="filter-fc"
                        v-model="filters.fund_cluster_id"
                        class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                        @change="applyFilters"
                    >
                        <option value="">All</option>
                        <option v-for="fc in fundClusters" :key="fc.id" :value="String(fc.id)">{{ fc.code }} — {{ fc.name }}</option>
                    </select>
                </div>
                <div class="grid gap-1">
                    <label class="text-xs font-medium text-muted-foreground" for="filter-status">Status</label>
                    <select
                        id="filter-status"
                        v-model="filters.status"
                        class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                        @change="applyFilters"
                    >
                        <option value="">All</option>
                        <option value="draft">Draft</option>
                        <option value="obligated">Obligated</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="grid gap-1">
                    <label class="text-xs font-medium text-muted-foreground" for="filter-from">Date From</label>
                    <Input id="filter-from" v-model="filters.date_from" type="date" class="h-9" @change="applyFilters" />
                </div>
                <div class="grid gap-1">
                    <label class="text-xs font-medium text-muted-foreground" for="filter-to">Date To</label>
                    <Input id="filter-to" v-model="filters.date_to" type="date" class="h-9" @change="applyFilters" />
                </div>
                <div class="grid min-w-56 flex-1 gap-1">
                    <label class="text-xs font-medium text-muted-foreground" for="filter-search">Search</label>
                    <Input
                        id="filter-search"
                        v-model="filters.search"
                        type="text"
                        placeholder="ORS no., particulars, payee…"
                        class="h-9"
                        @keyup.enter="applyFilters"
                    />
                </div>
                <Button variant="secondary" class="h-9" @click="applyFilters">
                    <Search class="h-4 w-4" />
                    Filter
                </Button>
                <Button variant="ghost" class="h-9" @click="resetFilters">Reset</Button>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b bg-muted/50 text-left">
                            <th class="px-4 py-3 font-medium">ORS No.</th>
                            <th class="px-4 py-3 font-medium">Date</th>
                            <th class="px-4 py-3 font-medium">Fund Cluster</th>
                            <th class="px-4 py-3 font-medium">Payee</th>
                            <th class="px-4 py-3 font-medium">Particulars</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="orsList.data.length === 0">
                            <td colspan="7" class="px-4 py-12 text-center text-muted-foreground">
                                <FileText class="mx-auto mb-2 h-8 w-8" />
                                No obligation requests found.
                                <div class="mt-2">
                                    <Link href="/disbursements/ors/create" class="text-primary underline-offset-4 hover:underline">
                                        Create the first ORS
                                    </Link>
                                </div>
                            </td>
                        </tr>
                        <tr v-for="ors in orsList.data" :key="ors.id" class="border-b last:border-b-0 hover:bg-muted/30">
                            <td class="px-4 py-3">
                                <Link :href="`/disbursements/ors/${ors.id}`" class="font-medium text-primary underline-offset-4 hover:underline">
                                    {{ ors.ors_no }}
                                </Link>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ formatDate(ors.date) }}</td>
                            <td class="px-4 py-3">{{ ors.fund_cluster?.code ?? '—' }}</td>
                            <td class="px-4 py-3">{{ ors.payee?.name ?? '—' }}</td>
                            <td class="max-w-64 truncate px-4 py-3" :title="ors.particulars">{{ ors.particulars }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium capitalize" :class="statusClass(ors.status)">
                                    {{ ors.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-medium tabular-nums whitespace-nowrap">{{ peso(ors.total_amount) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="orsList.total > 0" class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-muted-foreground">Showing {{ orsList.from }}–{{ orsList.to }} of {{ orsList.total }}</p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, i) in orsList.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-state
                            class="rounded-md border px-3 py-1.5 text-sm"
                            :class="link.active ? 'border-primary bg-primary text-primary-foreground' : 'border-input hover:bg-accent'"
                        >
                            <span v-html="link.label" />
                        </Link>
                        <span v-else class="rounded-md border border-input px-3 py-1.5 text-sm text-muted-foreground opacity-50" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
