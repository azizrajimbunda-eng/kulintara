<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { BookOpenText, Plus, Search, X } from 'lucide-vue-next';
import { reactive } from 'vue';

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface JevRow {
    id: number;
    jev_no: string;
    date: string;
    journal_type: string;
    particulars: string;
    status: string;
    fund_cluster: FundCluster | null;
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
    journal_type?: string | null;
    from?: string | null;
    to?: string | null;
    search?: string | null;
}

const props = defineProps<{
    jevs: Paginated<JevRow>;
    fundClusters: FundCluster[];
    filters: Filters;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'General Ledger', href: '/gl/jevs' },
    { title: 'Journal Entry Vouchers', href: '/gl/jevs' },
];

const filters = reactive({
    fund_cluster_id: String(props.filters.fund_cluster_id ?? ''),
    status: props.filters.status ?? '',
    journal_type: props.filters.journal_type ?? '',
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
    search: props.filters.search ?? '',
});

const applyFilters = () => {
    const params = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== '' && value !== null));
    router.get('/gl/jevs', params, { preserveState: true, replace: true });
};

const resetFilters = () => {
    filters.fund_cluster_id = '';
    filters.status = '';
    filters.journal_type = '';
    filters.from = '';
    filters.to = '';
    filters.search = '';
    applyFilters();
};

const hasFilters = () => Object.values(filters).some((value) => value !== '');

const journalTypes: Record<string, string> = {
    GJ: 'General Journal',
    CRJ: 'Cash Receipts Journal',
    CDJ: 'Cash Disbursements Journal',
    CkDJ: 'Check Disbursements Journal',
};

const statusClass = (status: string): string =>
    ({
        draft: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
        posted: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        void: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
    })[status] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300';

const fmtDate = (value: string) =>
    new Date(value).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });

const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';
</script>

<template>
    <Head title="Journal Entry Vouchers" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold">Journal Entry Vouchers</h1>
                    <p class="text-sm text-muted-foreground">JEV-driven double entry, per fund cluster.</p>
                </div>
                <Link href="/gl/jevs/create">
                    <Button>
                        <Plus class="h-4 w-4" />
                        New JEV
                    </Button>
                </Link>
            </div>

            <div class="grid gap-2 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-6 dark:border-sidebar-border">
                <div>
                    <label class="mb-1 block text-xs font-medium text-muted-foreground">Fund cluster</label>
                    <select v-model="filters.fund_cluster_id" :class="selectClass" @change="applyFilters">
                        <option value="">All</option>
                        <option v-for="fc in fundClusters" :key="fc.id" :value="String(fc.id)">{{ fc.code }} — {{ fc.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-muted-foreground">Status</label>
                    <select v-model="filters.status" :class="selectClass" @change="applyFilters">
                        <option value="">All</option>
                        <option value="draft">Draft</option>
                        <option value="posted">Posted</option>
                        <option value="void">Void</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-muted-foreground">Journal</label>
                    <select v-model="filters.journal_type" :class="selectClass" @change="applyFilters">
                        <option value="">All</option>
                        <option v-for="(label, code) in journalTypes" :key="code" :value="code">{{ code }}</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-muted-foreground">From</label>
                    <Input v-model="filters.from" type="date" @change="applyFilters" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-muted-foreground">To</label>
                    <Input v-model="filters.to" type="date" @change="applyFilters" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-muted-foreground">Search</label>
                    <div class="flex gap-1">
                        <Input v-model="filters.search" placeholder="JEV No. / particulars" @keyup.enter="applyFilters" />
                        <Button variant="outline" size="icon" aria-label="Search" @click="applyFilters">
                            <Search class="h-4 w-4" />
                        </Button>
                        <Button v-if="hasFilters()" variant="ghost" size="icon" aria-label="Clear filters" @click="resetFilters">
                            <X class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-sidebar-border/70 bg-muted/50 text-left dark:border-sidebar-border">
                            <th class="px-4 py-3 font-medium">JEV No.</th>
                            <th class="px-4 py-3 font-medium">Date</th>
                            <th class="px-4 py-3 font-medium">Fund Cluster</th>
                            <th class="px-4 py-3 font-medium">Journal</th>
                            <th class="px-4 py-3 font-medium">Particulars</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="jev in jevs.data"
                            :key="jev.id"
                            class="border-b border-sidebar-border/40 last:border-0 hover:bg-muted/30 dark:border-sidebar-border/40"
                        >
                            <td class="px-4 py-3 font-medium">
                                <Link :href="`/gl/jevs/${jev.id}`" class="text-primary hover:underline">{{ jev.jev_no }}</Link>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ fmtDate(jev.date) }}</td>
                            <td class="px-4 py-3">{{ jev.fund_cluster ? `${jev.fund_cluster.code} — ${jev.fund_cluster.name}` : '—' }}</td>
                            <td class="px-4 py-3" :title="journalTypes[jev.journal_type]">{{ jev.journal_type }}</td>
                            <td class="max-w-[24rem] truncate px-4 py-3" :title="jev.particulars">{{ jev.particulars }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium capitalize"
                                    :class="statusClass(jev.status)"
                                >
                                    {{ jev.status }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="jevs.data.length === 0">
                            <td colspan="6" class="px-4 py-12">
                                <div class="flex flex-col items-center gap-2 text-center text-muted-foreground">
                                    <BookOpenText class="h-8 w-8" />
                                    <p class="font-medium">No journal entry vouchers found</p>
                                    <p class="text-sm">
                                        {{ hasFilters() ? 'Try adjusting the filters.' : 'Create your first JEV to get started.' }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="jevs.total > 0" class="flex items-center justify-between">
                <p class="text-sm text-muted-foreground">Showing {{ jevs.from }}–{{ jevs.to }} of {{ jevs.total }}</p>
                <div class="flex gap-1">
                    <template v-for="(link, i) in jevs.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-state
                            class="rounded-md border border-input px-3 py-1.5 text-sm hover:bg-accent"
                            :class="{ 'bg-primary text-primary-foreground hover:bg-primary/90': link.active }"
                        >
                            <span v-html="link.label" />
                        </Link>
                        <span v-else class="rounded-md px-3 py-1.5 text-sm text-muted-foreground" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
