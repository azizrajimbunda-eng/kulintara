<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, watch } from 'vue';

interface BankAccountOption {
    id: number;
    name: string;
    bank_name: string;
    account_no: string;
    fund_cluster_id: number;
    fund_cluster: { id: number; code: string; name: string } | null;
}

interface AvailableReceipt {
    id: number;
    or_no: string;
    date: string;
    payer_name: string;
    total_amount: string;
    fund_cluster_id: number;
}

const props = defineProps<{
    bankAccounts: BankAccountOption[];
    availableReceipts: AvailableReceipt[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Collections', href: '/collections/ors' },
    { title: 'Deposits', href: '/collections/deposits' },
    { title: 'New', href: '/collections/deposits/create' },
];

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const form = useForm<{
    bank_account_id: string;
    date: string;
    reference: string;
    official_receipt_ids: number[];
}>({
    bank_account_id: '',
    date: new Date().toISOString().slice(0, 10),
    reference: '',
    official_receipt_ids: [],
});

const selectedBankAccount = computed(() => props.bankAccounts.find((b) => String(b.id) === form.bank_account_id) ?? null);

const filteredReceipts = computed(() => {
    if (!selectedBankAccount.value) return [];
    return props.availableReceipts.filter((r) => r.fund_cluster_id === selectedBankAccount.value!.fund_cluster_id);
});

watch(
    () => form.bank_account_id,
    () => {
        form.official_receipt_ids = [];
    },
);

const toggleReceipt = (id: number) => {
    const index = form.official_receipt_ids.indexOf(id);
    if (index === -1) {
        form.official_receipt_ids.push(id);
    } else {
        form.official_receipt_ids.splice(index, 1);
    }
};

const total = computed(() =>
    filteredReceipts.value
        .filter((r) => form.official_receipt_ids.includes(r.id))
        .reduce((sum, r) => sum + Number(r.total_amount), 0),
);

const submit = () => form.post('/collections/deposits');

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30';
</script>

<template>
    <Head title="New Deposit" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <h1 class="text-xl font-semibold">New Deposit</h1>

            <form class="grid max-w-3xl gap-6" @submit.prevent="submit">
                <div class="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-2 dark:border-sidebar-border">
                    <div class="grid gap-2 md:col-span-2">
                        <Label for="bank_account_id">Bank account</Label>
                        <select id="bank_account_id" v-model="form.bank_account_id" required :class="selectClass">
                            <option value="" disabled>Select bank account</option>
                            <option v-for="bank in bankAccounts" :key="bank.id" :value="String(bank.id)">
                                {{ bank.name }} — {{ bank.bank_name }} ({{ bank.account_no }})
                                <template v-if="bank.fund_cluster"> — FC {{ bank.fund_cluster.code }}</template>
                            </option>
                        </select>
                        <InputError :message="form.errors.bank_account_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="date">Deposit date</Label>
                        <Input id="date" v-model="form.date" type="date" required />
                        <InputError :message="form.errors.date" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="reference">Deposit slip no. (optional)</Label>
                        <Input id="reference" v-model="form.reference" placeholder="Reference" />
                        <InputError :message="form.errors.reference" />
                    </div>
                </div>

                <div class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h2 class="font-medium">Official receipts to deposit</h2>
                    <InputError :message="form.errors.official_receipt_ids" />

                    <p v-if="!selectedBankAccount" class="py-6 text-center text-sm text-muted-foreground">
                        Select a bank account to list undeposited receipts in its fund cluster.
                    </p>
                    <p v-else-if="filteredReceipts.length === 0" class="py-6 text-center text-sm text-muted-foreground">
                        No undeposited official receipts for this fund cluster.
                    </p>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full min-w-[560px] text-sm">
                            <thead>
                                <tr class="border-b bg-muted/50 text-left">
                                    <th class="w-10 px-3 py-2"></th>
                                    <th class="px-3 py-2 font-medium">OR No.</th>
                                    <th class="px-3 py-2 font-medium">Date</th>
                                    <th class="px-3 py-2 font-medium">Payer</th>
                                    <th class="px-3 py-2 text-right font-medium">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="receipt in filteredReceipts"
                                    :key="receipt.id"
                                    class="cursor-pointer border-b last:border-b-0 hover:bg-muted/30"
                                    @click="toggleReceipt(receipt.id)"
                                >
                                    <td class="px-3 py-2">
                                        <input
                                            type="checkbox"
                                            class="h-4 w-4 accent-primary"
                                            :checked="form.official_receipt_ids.includes(receipt.id)"
                                            @click.stop="toggleReceipt(receipt.id)"
                                        />
                                    </td>
                                    <td class="px-3 py-2 font-medium">{{ receipt.or_no }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ receipt.date?.slice(0, 10) }}</td>
                                    <td class="px-3 py-2">{{ receipt.payer_name }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ peso(receipt.total_amount) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-between border-t pt-3 text-sm">
                        <span>{{ form.official_receipt_ids.length }} receipt(s) selected</span>
                        <span class="font-semibold">Total: {{ peso(total) }}</span>
                    </div>
                </div>

                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing || form.official_receipt_ids.length === 0">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Create Deposit
                    </Button>
                    <Button type="button" variant="outline" :disabled="form.processing" @click="router.visit('/collections/deposits')">
                        Cancel
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
