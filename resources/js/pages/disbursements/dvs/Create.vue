<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { peso } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface PayeeOption {
    id: number;
    name: string;
    tin: string | null;
}

interface AccountOption {
    id: number;
    code: string;
    title: string;
}

interface OrsOption {
    id: number;
    ors_no: string;
    fund_cluster_id: number;
    payee_id: number;
    particulars: string;
    total_amount: string;
}

const props = defineProps<{
    fundClusters: FundCluster[];
    payees: PayeeOption[];
    accounts: AccountOption[];
    obligationRequests: OrsOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Disbursements', href: '/disbursements/dvs' },
    { title: 'Disbursement Vouchers', href: '/disbursements/dvs' },
    { title: 'New DV', href: '/disbursements/dvs/create' },
];

const form = useForm({
    fund_cluster_id: '',
    date: new Date().toISOString().slice(0, 10),
    payee_id: '',
    obligation_request_id: '',
    particulars: '',
    mode_of_payment: 'check',
    lines: [{ account_id: '', amount: '' }] as { account_id: string | number; amount: string | number }[],
    deductions: [] as { account_id: string | number; description: string; amount: string | number }[],
});

const errors = computed(() => form.errors as Record<string, string>);

const orsOptions = computed(() =>
    props.obligationRequests.filter((ors) => !form.fund_cluster_id || ors.fund_cluster_id === Number(form.fund_cluster_id)),
);

const gross = computed(() => form.lines.reduce((sum, line) => sum + (Number(line.amount) || 0), 0));
const totalDeductions = computed(() => form.deductions.reduce((sum, d) => sum + (Number(d.amount) || 0), 0));
const net = computed(() => gross.value - totalDeductions.value);

const addLine = () => form.lines.push({ account_id: '', amount: '' });
const removeLine = (index: number) => form.lines.splice(index, 1);
const addDeduction = () => form.deductions.push({ account_id: '', description: '', amount: '' });
const removeDeduction = (index: number) => form.deductions.splice(index, 1);

const submit = () => {
    form.transform((data) => ({
        ...data,
        obligation_request_id: data.obligation_request_id || null,
    })).post('/disbursements/dvs');
};

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head title="New Disbursement Voucher" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <form class="flex h-full flex-1 flex-col gap-4 p-4" @submit.prevent="submit">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">New Disbursement Voucher</h1>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Voucher details</CardTitle>
                </CardHeader>
                <CardContent class="grid gap-4 md:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="fund_cluster_id">Fund cluster</Label>
                        <select id="fund_cluster_id" v-model="form.fund_cluster_id" :class="selectClass" required>
                            <option value="" disabled>Select fund cluster</option>
                            <option v-for="fc in fundClusters" :key="fc.id" :value="fc.id">{{ fc.code }} — {{ fc.name }}</option>
                        </select>
                        <InputError :message="errors.fund_cluster_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="date">Date</Label>
                        <Input id="date" v-model="form.date" type="date" required />
                        <InputError :message="errors.date" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="mode_of_payment">Mode of payment</Label>
                        <select id="mode_of_payment" v-model="form.mode_of_payment" :class="selectClass" required>
                            <option value="check">Check</option>
                            <option value="ada">ADA</option>
                            <option value="cash">Cash</option>
                        </select>
                        <InputError :message="errors.mode_of_payment" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="payee_id">Payee</Label>
                        <select id="payee_id" v-model="form.payee_id" :class="selectClass" required>
                            <option value="" disabled>Select payee</option>
                            <option v-for="payee in payees" :key="payee.id" :value="payee.id">{{ payee.name }}</option>
                        </select>
                        <InputError :message="errors.payee_id" />
                    </div>

                    <div class="grid gap-2 md:col-span-2">
                        <Label for="obligation_request_id">Obligation request (optional)</Label>
                        <select id="obligation_request_id" v-model="form.obligation_request_id" :class="selectClass">
                            <option value="">None</option>
                            <option v-for="ors in orsOptions" :key="ors.id" :value="ors.id">
                                {{ ors.ors_no }} — {{ ors.particulars.slice(0, 60) }} ({{ peso(ors.total_amount) }})
                            </option>
                        </select>
                        <p v-if="form.fund_cluster_id && orsOptions.length === 0" class="text-xs text-muted-foreground">
                            No obligated ORS for this fund cluster.
                        </p>
                        <InputError :message="errors.obligation_request_id" />
                    </div>

                    <div class="grid gap-2 md:col-span-3">
                        <Label for="particulars">Particulars</Label>
                        <textarea
                            id="particulars"
                            v-model="form.particulars"
                            rows="3"
                            required
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            placeholder="Nature of the disbursement…"
                        ></textarea>
                        <InputError :message="errors.particulars" />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex-row items-center justify-between space-y-0">
                    <CardTitle class="text-base">Charge lines (Dr)</CardTitle>
                    <Button type="button" variant="outline" size="sm" @click="addLine">
                        <Plus class="h-4 w-4" />
                        Add line
                    </Button>
                </CardHeader>
                <CardContent class="grid gap-3">
                    <InputError :message="errors.lines" />
                    <div v-for="(line, i) in form.lines" :key="i" class="grid items-start gap-2 md:grid-cols-[1fr_12rem_auto]">
                        <div class="grid gap-1">
                            <select v-model="line.account_id" :class="selectClass" required>
                                <option value="" disabled>Select account</option>
                                <option v-for="account in accounts" :key="account.id" :value="account.id">
                                    {{ account.code }} — {{ account.title }}
                                </option>
                            </select>
                            <InputError :message="errors[`lines.${i}.account_id`]" />
                        </div>
                        <div class="grid gap-1">
                            <Input v-model="line.amount" type="number" step="0.01" min="0.01" placeholder="0.00" class="text-right" required />
                            <InputError :message="errors[`lines.${i}.amount`]" />
                        </div>
                        <Button type="button" variant="ghost" size="icon" :disabled="form.lines.length === 1" @click="removeLine(i)">
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex-row items-center justify-between space-y-0">
                    <CardTitle class="text-base">Deductions (Cr) — optional</CardTitle>
                    <Button type="button" variant="outline" size="sm" @click="addDeduction">
                        <Plus class="h-4 w-4" />
                        Add deduction
                    </Button>
                </CardHeader>
                <CardContent class="grid gap-3">
                    <InputError :message="errors.deductions" />
                    <p v-if="form.deductions.length === 0" class="text-sm text-muted-foreground">
                        No deductions. Add withholding taxes or other deductions if applicable.
                    </p>
                    <div v-for="(deduction, i) in form.deductions" :key="i" class="grid items-start gap-2 md:grid-cols-[1fr_1fr_12rem_auto]">
                        <div class="grid gap-1">
                            <select v-model="deduction.account_id" :class="selectClass" required>
                                <option value="" disabled>Select account (e.g. Due to BIR)</option>
                                <option v-for="account in accounts" :key="account.id" :value="account.id">
                                    {{ account.code }} — {{ account.title }}
                                </option>
                            </select>
                            <InputError :message="errors[`deductions.${i}.account_id`]" />
                        </div>
                        <div class="grid gap-1">
                            <Input v-model="deduction.description" type="text" placeholder="Description (e.g. EWT 1%)" required />
                            <InputError :message="errors[`deductions.${i}.description`]" />
                        </div>
                        <div class="grid gap-1">
                            <Input v-model="deduction.amount" type="number" step="0.01" min="0.01" placeholder="0.00" class="text-right" required />
                            <InputError :message="errors[`deductions.${i}.amount`]" />
                        </div>
                        <Button type="button" variant="ghost" size="icon" @click="removeDeduction(i)">
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="grid gap-1 pt-6 text-sm md:ml-auto md:w-80">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Gross amount</span><span class="tabular-nums">{{ peso(gross) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Total deductions</span><span class="tabular-nums">({{ peso(totalDeductions) }})</span>
                    </div>
                    <div class="flex justify-between border-t pt-1 font-semibold">
                        <span>Net amount</span><span class="tabular-nums">{{ peso(net) }}</span>
                    </div>
                    <p v-if="net <= 0" class="text-xs text-destructive">Net amount must be greater than zero.</p>
                </CardContent>
            </Card>

            <div class="flex items-center gap-2">
                <Button type="submit" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Save draft DV
                </Button>
                <Button type="button" variant="outline" as-child>
                    <Link href="/disbursements/dvs">Cancel</Link>
                </Button>
            </div>
        </form>
    </AppLayout>
</template>
