<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Printer, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface DepositReceipt {
    id: number;
    or_no: string;
    date: string;
    payer_name: string;
    total_amount: string;
    status: string;
}

interface Deposit {
    id: number;
    deposit_no: string;
    date: string;
    reference: string | null;
    total_amount: string;
    status: string;
    bank_account: {
        id: number;
        name: string;
        bank_name: string;
        account_no: string;
        fund_cluster: { id: number; code: string; name: string } | null;
        account: { id: number; code: string; title: string } | null;
    } | null;
    prepared_by: { id: number; name: string } | null;
    journal_entry_voucher: { id: number; jev_no: string; status: string } | null;
    official_receipts: DepositReceipt[];
}

const props = defineProps<{
    deposit: Deposit;
}>();

const page = usePage();
const errors = computed(() => (page.props.errors ?? {}) as Record<string, string>);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Collections', href: '/collections/ors' },
    { title: 'Deposits', href: '/collections/deposits' },
    { title: props.deposit.deposit_no, href: `/collections/deposits/${props.deposit.id}` },
];

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const isDraft = computed(() => props.deposit.status === 'draft');

const finalize = () => {
    if (confirm(`Finalize deposit ${props.deposit.deposit_no}? This drafts the deposit JEV.`)) {
        router.post(`/collections/deposits/${props.deposit.id}/finalize`);
    }
};

const destroy = () => {
    if (confirm(`Delete draft deposit ${props.deposit.deposit_no}? Attached ORs will be released.`)) {
        router.delete(`/collections/deposits/${props.deposit.id}`);
    }
};

const statusClass = computed(() =>
    props.deposit.status === 'deposited'
        ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'
        : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
);
</script>

<template>
    <Head :title="`Deposit ${deposit.deposit_no}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <h1 class="text-xl font-semibold">Deposit {{ deposit.deposit_no }}</h1>
                    <span :class="['rounded-full px-2 py-0.5 text-xs font-medium capitalize', statusClass]">{{ deposit.status }}</span>
                </div>
                <div class="flex gap-2">
                    <Button v-if="isDraft" @click="finalize">
                        <CheckCircle2 class="h-4 w-4" />
                        Finalize
                    </Button>
                    <a :href="`/collections/deposits/${deposit.id}/print`" target="_blank">
                        <Button variant="outline">
                            <Printer class="h-4 w-4" />
                            Print
                        </Button>
                    </a>
                    <Button v-if="isDraft" variant="destructive" @click="destroy">
                        <Trash2 class="h-4 w-4" />
                        Delete
                    </Button>
                </div>
            </div>

            <div
                v-if="errors.finalize"
                class="rounded-md border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300"
            >
                {{ errors.finalize }}
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 text-sm dark:border-sidebar-border">
                    <h2 class="font-medium">Deposit details</h2>
                    <dl class="grid grid-cols-[140px_1fr] gap-y-2">
                        <dt class="text-muted-foreground">Date</dt>
                        <dd>{{ deposit.date?.slice(0, 10) }}</dd>
                        <dt class="text-muted-foreground">Bank account</dt>
                        <dd>
                            {{ deposit.bank_account?.name }} — {{ deposit.bank_account?.bank_name }}
                            ({{ deposit.bank_account?.account_no }})
                        </dd>
                        <dt class="text-muted-foreground">Fund cluster</dt>
                        <dd>
                            {{
                                deposit.bank_account?.fund_cluster
                                    ? `${deposit.bank_account.fund_cluster.code} — ${deposit.bank_account.fund_cluster.name}`
                                    : '—'
                            }}
                        </dd>
                        <dt class="text-muted-foreground">GL account</dt>
                        <dd>
                            {{
                                deposit.bank_account?.account
                                    ? `${deposit.bank_account.account.code} — ${deposit.bank_account.account.title}`
                                    : '—'
                            }}
                        </dd>
                        <dt class="text-muted-foreground">Deposit slip no.</dt>
                        <dd>{{ deposit.reference || '—' }}</dd>
                        <dt class="text-muted-foreground">Prepared by</dt>
                        <dd>{{ deposit.prepared_by?.name || '—' }}</dd>
                    </dl>
                </div>

                <div class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 text-sm dark:border-sidebar-border">
                    <h2 class="font-medium">Accounting</h2>
                    <dl class="grid grid-cols-[140px_1fr] gap-y-2">
                        <dt class="text-muted-foreground">JEV</dt>
                        <dd>
                            <template v-if="deposit.journal_entry_voucher">
                                <Link :href="`/gl/jevs/${deposit.journal_entry_voucher.id}`" class="text-primary hover:underline">
                                    {{ deposit.journal_entry_voucher.jev_no }}
                                </Link>
                                <span class="ml-2 text-xs text-muted-foreground capitalize">({{ deposit.journal_entry_voucher.status }})</span>
                            </template>
                            <span v-else class="text-muted-foreground">Drafted on finalize</span>
                        </dd>
                        <dt class="text-muted-foreground">Total amount</dt>
                        <dd class="font-semibold tabular-nums">{{ peso(deposit.total_amount) }}</dd>
                    </dl>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full min-w-[560px] text-sm">
                    <thead>
                        <tr class="border-b bg-muted/50 text-left">
                            <th class="px-3 py-2 font-medium">OR No.</th>
                            <th class="px-3 py-2 font-medium">Date</th>
                            <th class="px-3 py-2 font-medium">Payer</th>
                            <th class="px-3 py-2 text-right font-medium">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="deposit.official_receipts.length === 0">
                            <td colspan="4" class="px-3 py-8 text-center text-muted-foreground">No official receipts attached.</td>
                        </tr>
                        <tr v-for="receipt in deposit.official_receipts" :key="receipt.id" class="border-b last:border-b-0 hover:bg-muted/30">
                            <td class="px-3 py-2">
                                <Link :href="`/collections/ors/${receipt.id}`" class="font-medium text-primary hover:underline">
                                    {{ receipt.or_no }}
                                </Link>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ receipt.date?.slice(0, 10) }}</td>
                            <td class="px-3 py-2">{{ receipt.payer_name }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ peso(receipt.total_amount) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="border-t bg-muted/30 font-semibold">
                            <td colspan="3" class="px-3 py-2 text-right">Total</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ peso(deposit.total_amount) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
