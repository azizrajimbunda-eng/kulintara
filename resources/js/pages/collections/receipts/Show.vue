<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Ban, Printer } from 'lucide-vue-next';
import { computed } from 'vue';

interface AccountOption {
    id: number;
    code: string;
    title: string;
}

interface ReceiptLine {
    id: number;
    account_id: number;
    amount: string;
    line_no: number;
    account: AccountOption | null;
}

interface Receipt {
    id: number;
    or_no: string;
    date: string;
    payer_name: string;
    payer_address: string | null;
    mode: string;
    check_details: string | null;
    total_amount: string;
    status: string;
    deposit_id: number | null;
    journal_entry_voucher_id: number | null;
    fund_cluster: { id: number; code: string; name: string } | null;
    collecting_officer: { id: number; name: string } | null;
    deposit: { id: number; deposit_no: string; status: string } | null;
    journal_entry_voucher: { id: number; jev_no: string; status: string } | null;
    lines: ReceiptLine[];
}

const props = defineProps<{
    receipt: Receipt;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Collections', href: '/collections/ors' },
    { title: 'Official Receipts', href: '/collections/ors' },
    { title: props.receipt.or_no, href: `/collections/ors/${props.receipt.id}` },
];

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const canCancel = computed(() => props.receipt.status === 'issued' && props.receipt.deposit_id === null);

const cancelReceipt = () => {
    if (confirm(`Cancel OR ${props.receipt.or_no}? This cannot be undone.`)) {
        router.post(`/collections/ors/${props.receipt.id}/cancel`);
    }
};

const statusClass = computed(() =>
    props.receipt.status === 'issued'
        ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'
        : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
);
</script>

<template>
    <Head :title="`OR ${receipt.or_no}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <h1 class="text-xl font-semibold">Official Receipt {{ receipt.or_no }}</h1>
                    <span :class="['rounded-full px-2 py-0.5 text-xs font-medium capitalize', statusClass]">{{ receipt.status }}</span>
                </div>
                <div class="flex gap-2">
                    <a :href="`/collections/ors/${receipt.id}/print`" target="_blank">
                        <Button variant="outline">
                            <Printer class="h-4 w-4" />
                            Print
                        </Button>
                    </a>
                    <Button v-if="canCancel" variant="destructive" @click="cancelReceipt">
                        <Ban class="h-4 w-4" />
                        Cancel OR
                    </Button>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 text-sm dark:border-sidebar-border">
                    <h2 class="font-medium">Receipt details</h2>
                    <dl class="grid grid-cols-[140px_1fr] gap-y-2">
                        <dt class="text-muted-foreground">Date</dt>
                        <dd>{{ receipt.date?.slice(0, 10) }}</dd>
                        <dt class="text-muted-foreground">Fund cluster</dt>
                        <dd>{{ receipt.fund_cluster ? `${receipt.fund_cluster.code} — ${receipt.fund_cluster.name}` : '—' }}</dd>
                        <dt class="text-muted-foreground">Payer</dt>
                        <dd>{{ receipt.payer_name }}</dd>
                        <dt class="text-muted-foreground">Payer address</dt>
                        <dd>{{ receipt.payer_address || '—' }}</dd>
                        <dt class="text-muted-foreground">Mode</dt>
                        <dd class="capitalize">{{ receipt.mode }}</dd>
                        <dt v-if="receipt.mode === 'check'" class="text-muted-foreground">Check details</dt>
                        <dd v-if="receipt.mode === 'check'">{{ receipt.check_details || '—' }}</dd>
                        <dt class="text-muted-foreground">Collecting officer</dt>
                        <dd>{{ receipt.collecting_officer?.name || '—' }}</dd>
                    </dl>
                </div>

                <div class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 text-sm dark:border-sidebar-border">
                    <h2 class="font-medium">Accounting</h2>
                    <dl class="grid grid-cols-[140px_1fr] gap-y-2">
                        <dt class="text-muted-foreground">JEV</dt>
                        <dd>
                            <template v-if="receipt.journal_entry_voucher">
                                <Link :href="`/gl/jevs/${receipt.journal_entry_voucher.id}`" class="text-primary hover:underline">
                                    {{ receipt.journal_entry_voucher.jev_no }}
                                </Link>
                                <span class="ml-2 text-xs text-muted-foreground capitalize">({{ receipt.journal_entry_voucher.status }})</span>
                            </template>
                            <span v-else>—</span>
                        </dd>
                        <dt class="text-muted-foreground">Deposit</dt>
                        <dd>
                            <template v-if="receipt.deposit">
                                <Link :href="`/collections/deposits/${receipt.deposit.id}`" class="text-primary hover:underline">
                                    {{ receipt.deposit.deposit_no }}
                                </Link>
                                <span class="ml-2 text-xs text-muted-foreground capitalize">({{ receipt.deposit.status }})</span>
                            </template>
                            <span v-else class="text-muted-foreground">Undeposited</span>
                        </dd>
                    </dl>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full min-w-[480px] text-sm">
                    <thead>
                        <tr class="border-b bg-muted/50 text-left">
                            <th class="w-16 px-3 py-2 font-medium">#</th>
                            <th class="px-3 py-2 font-medium">Nature of collection</th>
                            <th class="px-3 py-2 text-right font-medium">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="line in receipt.lines" :key="line.id" class="border-b last:border-b-0">
                            <td class="px-3 py-2">{{ line.line_no }}</td>
                            <td class="px-3 py-2">
                                <span v-if="line.account">{{ line.account.code }} — {{ line.account.title }}</span>
                                <span v-else>—</span>
                            </td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ peso(line.amount) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="border-t bg-muted/30 font-semibold">
                            <td colspan="2" class="px-3 py-2 text-right">Total</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ peso(receipt.total_amount) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
