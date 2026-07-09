<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface AccountOption {
    id: number;
    code: string;
    title: string;
}

defineProps<{
    fundClusters: FundCluster[];
    accounts: AccountOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Collections', href: '/collections/ors' },
    { title: 'Official Receipts', href: '/collections/ors' },
    { title: 'Issue', href: '/collections/ors/create' },
];

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

interface LineInput {
    account_id: string;
    amount: string;
}

const form = useForm<{
    or_no: string;
    fund_cluster_id: string;
    date: string;
    payer_name: string;
    payer_address: string;
    mode: 'cash' | 'check';
    check_details: string;
    lines: LineInput[];
}>({
    or_no: '',
    fund_cluster_id: '',
    date: new Date().toISOString().slice(0, 10),
    payer_name: '',
    payer_address: '',
    mode: 'cash',
    check_details: '',
    lines: [{ account_id: '', amount: '' }],
});

const addLine = () => form.lines.push({ account_id: '', amount: '' });
const removeLine = (index: number) => {
    if (form.lines.length > 1) form.lines.splice(index, 1);
};

const total = computed(() => form.lines.reduce((sum, line) => sum + (Number(line.amount) || 0), 0));

const lineError = (index: number, field: string): string | undefined =>
    (form.errors as Record<string, string>)[`lines.${index}.${field}`];

const submit = () => form.post('/collections/ors');

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30';
</script>

<template>
    <Head title="Issue Official Receipt" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <h1 class="text-xl font-semibold">Issue Official Receipt</h1>

            <form class="grid max-w-3xl gap-6" @submit.prevent="submit">
                <div class="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-2 dark:border-sidebar-border">
                    <div class="grid gap-2">
                        <Label for="or_no">OR No. (pre-printed form)</Label>
                        <Input id="or_no" v-model="form.or_no" required placeholder="e.g. 0001234" />
                        <InputError :message="form.errors.or_no" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="fund_cluster_id">Fund cluster</Label>
                        <select id="fund_cluster_id" v-model="form.fund_cluster_id" required :class="selectClass">
                            <option value="" disabled>Select fund cluster</option>
                            <option v-for="fc in fundClusters" :key="fc.id" :value="String(fc.id)">{{ fc.code }} — {{ fc.name }}</option>
                        </select>
                        <InputError :message="form.errors.fund_cluster_id" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="date">Date</Label>
                        <Input id="date" v-model="form.date" type="date" required />
                        <InputError :message="form.errors.date" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="mode">Mode of collection</Label>
                        <select id="mode" v-model="form.mode" :class="selectClass">
                            <option value="cash">Cash</option>
                            <option value="check">Check</option>
                        </select>
                        <InputError :message="form.errors.mode" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="payer_name">Payer</Label>
                        <Input id="payer_name" v-model="form.payer_name" required placeholder="Name of payer" />
                        <InputError :message="form.errors.payer_name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="payer_address">Payer address (optional)</Label>
                        <Input id="payer_address" v-model="form.payer_address" placeholder="Address" />
                        <InputError :message="form.errors.payer_address" />
                    </div>
                    <div v-if="form.mode === 'check'" class="grid gap-2 md:col-span-2">
                        <Label for="check_details">Check details</Label>
                        <Input id="check_details" v-model="form.check_details" placeholder="Bank, check no., date" />
                        <InputError :message="form.errors.check_details" />
                    </div>
                </div>

                <div class="grid gap-3 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <div class="flex items-center justify-between">
                        <h2 class="font-medium">Nature of collection</h2>
                        <Button type="button" variant="outline" size="sm" @click="addLine">
                            <Plus class="h-4 w-4" />
                            Add line
                        </Button>
                    </div>
                    <InputError :message="form.errors.lines" />

                    <div v-for="(line, index) in form.lines" :key="index" class="grid gap-2 md:grid-cols-[1fr_180px_40px]">
                        <div class="grid gap-1">
                            <select v-model="line.account_id" required :class="selectClass">
                                <option value="" disabled>Select account</option>
                                <option v-for="account in accounts" :key="account.id" :value="String(account.id)">
                                    {{ account.code }} — {{ account.title }}
                                </option>
                            </select>
                            <InputError :message="lineError(index, 'account_id')" />
                        </div>
                        <div class="grid gap-1">
                            <Input v-model="line.amount" type="number" step="0.01" min="0.01" required placeholder="0.00" class="text-right" />
                            <InputError :message="lineError(index, 'amount')" />
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="h-9 w-9 text-destructive"
                            :disabled="form.lines.length === 1"
                            @click="removeLine(index)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>

                    <div class="flex justify-end border-t pt-3 text-sm font-semibold">Total: {{ peso(total) }}</div>
                </div>

                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Issue Receipt
                    </Button>
                    <Button type="button" variant="outline" :disabled="form.processing" @click="router.visit('/collections/ors')"> Cancel </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
