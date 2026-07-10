<script setup lang="ts">
import { peso } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Ban, CheckCircle2, Pencil, Printer, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface OrsLine {
    id: number;
    line_no: number;
    amount: string;
    account: { id: number; code: string; title: string } | null;
}

interface Ors {
    id: number;
    ors_no: string;
    date: string;
    office: string | null;
    address: string | null;
    particulars: string;
    status: string;
    total_amount: string;
    payee: { id: number; name: string } | null;
    fund_cluster: { id: number; code: string; name: string } | null;
    // The serialized `requestedBy` relation overrides the FK column of the same name.
    requested_by: { id: number; name: string } | number | null;
    lines: OrsLine[];
}

const props = defineProps<{
    ors: Ors;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Disbursements', href: '/disbursements/ors' },
    { title: 'Obligation Requests', href: '/disbursements/ors' },
    { title: props.ors.ors_no, href: `/disbursements/ors/${props.ors.id}` },
];

const page = usePage();
const actionError = computed(() => {
    const errors = (page.props.errors ?? {}) as Record<string, string>;
    return errors.cancel;
});

const flashSuccess = computed(() => {
    const flash = (page.props as Record<string, unknown>).flash as { success?: string } | undefined;
    return flash?.success;
});

const formatDate = (value: string) =>
    new Date(value).toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric' });

const requestedByName = (): string => {
    const requestedBy = props.ors.requested_by;
    return typeof requestedBy === 'object' && requestedBy !== null ? requestedBy.name : '—';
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

const obligate = () => {
    if (confirm('Obligate this ORS? This certifies that the allotment is available.')) {
        router.post(`/disbursements/ors/${props.ors.id}/obligate`);
    }
};

const cancelOrs = () => {
    if (confirm('Cancel this ORS? This cannot be undone.')) {
        router.post(`/disbursements/ors/${props.ors.id}/cancel`);
    }
};

const destroyOrs = () => {
    if (confirm('Delete this draft ORS? This cannot be undone.')) {
        router.delete(`/disbursements/ors/${props.ors.id}`);
    }
};
</script>

<template>
    <Head :title="ors.ors_no" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div
                v-if="flashSuccess"
                class="rounded-md border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-300"
            >
                {{ flashSuccess }}
            </div>

            <div
                v-if="actionError"
                class="rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-300"
            >
                {{ actionError }}
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <h1 class="text-xl font-semibold">Obligation Request {{ ors.ors_no }}</h1>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize" :class="statusClass(ors.status)">
                        {{ ors.status }}
                    </span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button v-if="ors.status === 'draft'" @click="obligate">
                        <CheckCircle2 class="h-4 w-4" />
                        Obligate
                    </Button>
                    <Link v-if="ors.status === 'draft'" :href="`/disbursements/ors/${ors.id}/edit`">
                        <Button variant="outline">
                            <Pencil class="h-4 w-4" />
                            Edit
                        </Button>
                    </Link>
                    <a :href="`/disbursements/ors/${ors.id}/print`" target="_blank">
                        <Button variant="outline">
                            <Printer class="h-4 w-4" />
                            Print
                        </Button>
                    </a>
                    <Button v-if="ors.status === 'draft' || ors.status === 'obligated'" variant="outline" @click="cancelOrs">
                        <Ban class="h-4 w-4" />
                        Cancel ORS
                    </Button>
                    <Button v-if="ors.status === 'draft'" variant="destructive" @click="destroyOrs">
                        <Trash2 class="h-4 w-4" />
                        Delete
                    </Button>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-3">
                <Card class="lg:col-span-2">
                    <CardHeader>
                        <CardTitle class="text-base">Details</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-muted-foreground">Fund Cluster</dt>
                                <dd class="font-medium">
                                    {{ ors.fund_cluster ? `${ors.fund_cluster.code} — ${ors.fund_cluster.name}` : '—' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Date</dt>
                                <dd class="font-medium">{{ formatDate(ors.date) }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Payee</dt>
                                <dd class="font-medium">{{ ors.payee?.name ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Office</dt>
                                <dd class="font-medium">{{ ors.office || '—' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-muted-foreground">Address</dt>
                                <dd class="font-medium">{{ ors.address || '—' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-muted-foreground">Particulars</dt>
                                <dd class="font-medium whitespace-pre-line">{{ ors.particulars }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Requested By</dt>
                                <dd class="font-medium">{{ requestedByName() }}</dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Total Obligation</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p class="text-3xl font-semibold tabular-nums">{{ peso(ors.total_amount) }}</p>
                        <p class="mt-1 text-sm text-muted-foreground">{{ ors.lines.length }} line item(s)</p>
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Line Items</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b text-left">
                                    <th class="w-12 px-2 py-2 font-medium">#</th>
                                    <th class="px-2 py-2 font-medium">Account Code</th>
                                    <th class="px-2 py-2 font-medium">Account Title</th>
                                    <th class="px-2 py-2 text-right font-medium">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="line in ors.lines" :key="line.id" class="border-b last:border-b-0">
                                    <td class="px-2 py-2 text-muted-foreground">{{ line.line_no }}</td>
                                    <td class="px-2 py-2 font-mono">{{ line.account?.code ?? '—' }}</td>
                                    <td class="px-2 py-2">{{ line.account?.title ?? '—' }}</td>
                                    <td class="px-2 py-2 text-right tabular-nums">{{ peso(line.amount) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="px-2 py-3 text-right font-semibold">Total</td>
                                    <td class="px-2 py-3 text-right font-semibold tabular-nums">{{ peso(ors.total_amount) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
