<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { FileText, Plus, Printer } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface PayeeRef {
    id: number;
    name: string;
}

interface DvRow {
    id: number;
    dv_no: string;
    date: string;
    particulars: string;
    mode_of_payment: string;
    gross_amount: string;
    total_deductions: string;
    net_amount: string;
    status: string;
    fund_cluster: FundCluster | null;
    payee: PayeeRef | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    total: number;
    from: number | null;
    to: number | null;
}

interface Filters {
    fund_cluster_id: string | number | null;
    status: string | null;
    mode_of_payment: string | null;
    date_from: string | null;
    date_to: string | null;
    search: string | null;
}

const props = defineProps<{
    dvs: Paginated<DvRow>;
    fundClusters: FundCluster[];
    filters: Filters;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Disbursements', href: '/disbursements/dvs' },
    { title: 'Disbursement Vouchers', href: '/disbursements/dvs' },
];

const page = usePage();
const role = computed(() => (page.props.auth as { user?: { role?: string } } | undefined)?.user?.role ?? '');
const canManage = computed(() => ['admin', 'accountant'].includes(role.value));

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const fundClusterId = ref(props.filters.fund_cluster_id ? String(props.filters.fund_cluster_id) : '');
const status = ref(props.filters.status ?? '');
const modeOfPayment = ref(props.filters.mode_of_payment ?? '');
const dateFrom = ref(props.filters.date_from ?? '');
const dateTo = ref(props.filters.date_to ?? '');
const search = ref(props.filters.search ?? '');

const apply = () => {
    const params: Record<string, string> = {};
    if (fundClusterId.value) params.fund_cluster_id = fundClusterId.value;
    if (status.value) params.status = status.value;
    if (modeOfPayment.value) params.mode_of_payment = modeOfPayment.value;
    if (dateFrom.value) params.date_from = dateFrom.value;
    if (dateTo.value) params.date_to = dateTo.value;
    if (search.value) params.search = search.value;

    router.get('/disbursements/dvs', params, { preserveState: true, replace: true });
};

let searchTimer: ReturnType<typeof setTimeout> | null = null;

watch(search, () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(apply, 300);
});

watch([fundClusterId, status, modeOfPayment, dateFrom, dateTo], apply);

const statusClasses: Record<string, string> = {
    draft: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    for_approval: 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
    approved: 'bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300',
    paid: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-300',
};

const statusLabel = (s: string) => s.replace(/_/g, ' ');

const modeLabels: Record<string, string> = { check: 'Check', ada: 'ADA', cash: 'Cash' };

const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head title="Disbursement Vouchers" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-xl font-semibold">Disbursement Vouchers</h1>
                <Button v-if="canManage" as-child>
                    <Link href="/disbursements/dvs/create">
                        <Plus class="h-4 w-4" />
                        New DV
                    </Link>
                </Button>
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">Fund cluster</span>
                    <select v-model="fundClusterId" :class="selectClass">
                        <option value="">All fund clusters</option>
                        <option v-for="fc in fundClusters" :key="fc.id" :value="String(fc.id)">{{ fc.code }} — {{ fc.name }}</option>
                    </select>
                </div>
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">Status</span>
                    <select v-model="status" :class="selectClass">
                        <option value="">All statuses</option>
                        <option value="draft">Draft</option>
                        <option value="for_approval">For approval</option>
                        <option value="approved">Approved</option>
                        <option value="paid">Paid</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">Mode</span>
                    <select v-model="modeOfPayment" :class="selectClass">
                        <option value="">All modes</option>
                        <option value="check">Check</option>
                        <option value="ada">ADA</option>
                        <option value="cash">Cash</option>
                    </select>
                </div>
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">From</span>
                    <Input v-model="dateFrom" type="date" class="w-40" />
                </div>
                <div class="grid gap-1">
                    <span class="text-xs text-muted-foreground">To</span>
                    <Input v-model="dateTo" type="date" class="w-40" />
                </div>
                <div class="grid min-w-56 flex-1 gap-1">
                    <span class="text-xs text-muted-foreground">Search</span>
                    <Input v-model="search" type="search" placeholder="DV no., payee or particulars…" />
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                            <th class="px-3 py-2 font-medium">DV No.</th>
                            <th class="px-3 py-2 font-medium">Date</th>
                            <th class="px-3 py-2 font-medium">Payee</th>
                            <th class="px-3 py-2 font-medium">Particulars</th>
                            <th class="px-3 py-2 font-medium">Mode</th>
                            <th class="px-3 py-2 text-right font-medium">Gross</th>
                            <th class="px-3 py-2 text-right font-medium">Net</th>
                            <th class="px-3 py-2 font-medium">Status</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="dvs.data.length === 0">
                            <td colspan="9" class="px-3 py-12 text-center text-muted-foreground">
                                <FileText class="mx-auto mb-2 h-8 w-8 opacity-50" />
                                No disbursement vouchers found.
                                <template v-if="canManage">
                                    <Link href="/disbursements/dvs/create" class="ml-1 underline underline-offset-4">Create one</Link>
                                </template>
                            </td>
                        </tr>
                        <tr v-for="dv in dvs.data" :key="dv.id" class="border-b last:border-0 hover:bg-muted/30">
                            <td class="px-3 py-2 font-medium whitespace-nowrap">
                                <Link :href="`/disbursements/dvs/${dv.id}`" class="hover:underline">{{ dv.dv_no }}</Link>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ dv.date?.slice(0, 10) }}</td>
                            <td class="px-3 py-2">{{ dv.payee?.name }}</td>
                            <td class="max-w-64 truncate px-3 py-2 text-muted-foreground">{{ dv.particulars }}</td>
                            <td class="px-3 py-2">{{ modeLabels[dv.mode_of_payment] ?? dv.mode_of_payment }}</td>
                            <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap">{{ peso(dv.gross_amount) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap">{{ peso(dv.net_amount) }}</td>
                            <td class="px-3 py-2">
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium capitalize"
                                    :class="statusClasses[dv.status] ?? statusClasses.draft"
                                >
                                    {{ statusLabel(dv.status) }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-right">
                                <a
                                    :href="`/disbursements/dvs/${dv.id}/print`"
                                    target="_blank"
                                    class="inline-flex items-center text-muted-foreground hover:text-foreground"
                                    title="Print"
                                >
                                    <Printer class="h-4 w-4" />
                                </a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="dvs.data.length > 0" class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-muted-foreground">Showing {{ dvs.from ?? 0 }}–{{ dvs.to ?? 0 }} of {{ dvs.total }}</p>
                <div class="flex flex-wrap gap-1">
                    <template v-for="(link, i) in dvs.links" :key="i">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-state
                            class="rounded-md border px-3 py-1 text-sm"
                            :class="link.active ? 'border-primary bg-primary text-primary-foreground' : 'border-input hover:bg-muted'"
                        >
                            <span v-html="link.label" />
                        </Link>
                        <span v-else class="rounded-md border border-transparent px-3 py-1 text-sm text-muted-foreground" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
