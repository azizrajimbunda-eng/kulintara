<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Banknote, CheckCircle2, LoaderCircle, Pencil, Printer, Send, Trash2, XCircle } from 'lucide-vue-next';
import { computed } from 'vue';

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface PayeeRef {
    id: number;
    name: string;
    tin: string | null;
    address: string | null;
}

interface AccountRef {
    id: number;
    code: string;
    title: string;
}

interface DvLine {
    id: number;
    account_id: number;
    amount: string;
    line_no: number;
    account: AccountRef | null;
}

interface DvDeduction {
    id: number;
    account_id: number;
    description: string;
    amount: string;
    line_no: number;
    account: AccountRef | null;
}

interface UserRef {
    id: number;
    name: string;
}

interface BankAccountRef {
    id: number;
    name: string;
    bank_name: string;
    account_no: string;
}

interface JevRef {
    id: number;
    jev_no: string;
    status: string;
    journal_type: string;
}

interface OrsRef {
    id: number;
    ors_no: string;
}

interface Dv {
    id: number;
    dv_no: string;
    date: string;
    particulars: string;
    mode_of_payment: string;
    gross_amount: string;
    total_deductions: string;
    net_amount: string;
    status: string;
    payment_date: string | null;
    payment_reference: string | null;
    fund_cluster: FundCluster | null;
    payee: PayeeRef | null;
    obligation_request: OrsRef | null;
    lines: DvLine[];
    deductions: DvDeduction[];
    // Loaded relations serialize over the FK attributes of the same name.
    certified_by: UserRef | number | null;
    approved_by: UserRef | number | null;
    bank_account: BankAccountRef | null;
    journal_entry_voucher: JevRef | null;
}

const props = defineProps<{
    dv: Dv;
    bankAccounts: BankAccountRef[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Disbursements', href: '/disbursements/dvs' },
    { title: 'Disbursement Vouchers', href: '/disbursements/dvs' },
    { title: props.dv.dv_no, href: `/disbursements/dvs/${props.dv.id}` },
];

const page = usePage();
const role = computed(() => (page.props.auth as { user?: { role?: string } } | undefined)?.user?.role ?? '');
const canManage = computed(() => ['admin', 'accountant'].includes(role.value));
const canPay = computed(() => ['admin', 'accountant', 'cashier'].includes(role.value));
const actionError = computed(() => {
    const errors = (page.props.errors ?? {}) as Record<string, string>;
    return errors.cancel;
});

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const statusClasses: Record<string, string> = {
    draft: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    for_approval: 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
    approved: 'bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300',
    paid: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-300',
};

const modeLabels: Record<string, string> = { check: 'Check', ada: 'ADA', cash: 'Cash' };

const certifiedByName = computed(() => {
    const value = props.dv.certified_by;
    return value && typeof value === 'object' ? value.name : null;
});

const approvedByName = computed(() => {
    const value = props.dv.approved_by;
    return value && typeof value === 'object' ? value.name : null;
});

const submitDv = () => {
    if (confirm('Submit this DV for approval? This certifies that cash is available.')) {
        router.post(`/disbursements/dvs/${props.dv.id}/submit`);
    }
};

const approveDv = () => {
    if (confirm('Approve this DV for payment?')) {
        router.post(`/disbursements/dvs/${props.dv.id}/approve`);
    }
};

const cancelDv = () => {
    if (confirm('Cancel this DV? This cannot be undone.')) {
        router.post(`/disbursements/dvs/${props.dv.id}/cancel`);
    }
};

const deleteDv = () => {
    if (confirm('Delete this draft DV? This cannot be undone.')) {
        router.delete(`/disbursements/dvs/${props.dv.id}`);
    }
};

const payForm = useForm({
    payment_date: new Date().toISOString().slice(0, 10),
    payment_reference: '',
    bank_account_id: '',
});

const payErrors = computed(() => payForm.errors as Record<string, string>);

const submitPayment = () => {
    payForm
        .transform((data) => ({
            ...data,
            bank_account_id: props.dv.mode_of_payment === 'cash' ? null : data.bank_account_id,
        }))
        .post(`/disbursements/dvs/${props.dv.id}/pay`);
};

const paymentReferenceLabel = computed(() => {
    switch (props.dv.mode_of_payment) {
        case 'check':
            return 'Check no.';
        case 'ada':
            return 'ADA no.';
        default:
            return 'OR / reference no.';
    }
});

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head :title="dv.dv_no" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div
                v-if="actionError"
                class="rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-300"
            >
                {{ actionError }}
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <h1 class="text-xl font-semibold">{{ dv.dv_no }}</h1>
                    <span
                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                        :class="statusClasses[dv.status] ?? statusClasses.draft"
                    >
                        {{ dv.status.replace(/_/g, ' ') }}
                    </span>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button variant="outline" as-child>
                        <a :href="`/disbursements/dvs/${dv.id}/print`" target="_blank">
                            <Printer class="h-4 w-4" />
                            Print
                        </a>
                    </Button>

                    <template v-if="dv.status === 'draft' && canManage">
                        <Button variant="outline" as-child>
                            <Link :href="`/disbursements/dvs/${dv.id}/edit`">
                                <Pencil class="h-4 w-4" />
                                Edit
                            </Link>
                        </Button>
                        <Button @click="submitDv">
                            <Send class="h-4 w-4" />
                            Submit for approval
                        </Button>
                        <Button variant="destructive" @click="deleteDv">
                            <Trash2 class="h-4 w-4" />
                            Delete
                        </Button>
                    </template>

                    <Button v-if="dv.status === 'for_approval' && canManage" @click="approveDv">
                        <CheckCircle2 class="h-4 w-4" />
                        Approve for payment
                    </Button>

                    <Button v-if="dv.status !== 'paid' && dv.status !== 'cancelled' && canManage" variant="outline" @click="cancelDv">
                        <XCircle class="h-4 w-4" />
                        Cancel DV
                    </Button>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-3">
                <Card class="lg:col-span-2">
                    <CardHeader>
                        <CardTitle class="text-base">Voucher details</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-4 text-sm md:grid-cols-2">
                        <div>
                            <p class="text-xs uppercase text-muted-foreground">Fund cluster</p>
                            <p class="font-medium">{{ dv.fund_cluster?.code }} — {{ dv.fund_cluster?.name }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase text-muted-foreground">Date</p>
                            <p class="font-medium">{{ dv.date?.slice(0, 10) }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase text-muted-foreground">Payee</p>
                            <p class="font-medium">{{ dv.payee?.name }}</p>
                            <p v-if="dv.payee?.tin" class="text-muted-foreground">TIN: {{ dv.payee.tin }}</p>
                            <p v-if="dv.payee?.address" class="text-muted-foreground">{{ dv.payee.address }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase text-muted-foreground">Mode of payment</p>
                            <p class="font-medium">{{ modeLabels[dv.mode_of_payment] ?? dv.mode_of_payment }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase text-muted-foreground">Obligation request</p>
                            <p class="font-medium">
                                <Link
                                    v-if="dv.obligation_request && canManage"
                                    :href="`/disbursements/ors/${dv.obligation_request.id}`"
                                    class="underline underline-offset-4"
                                >
                                    {{ dv.obligation_request.ors_no }}
                                </Link>
                                <template v-else>{{ dv.obligation_request?.ors_no ?? '—' }}</template>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs uppercase text-muted-foreground">Journal entry voucher</p>
                            <p class="font-medium">
                                <Link
                                    v-if="dv.journal_entry_voucher && canManage"
                                    :href="`/gl/jevs/${dv.journal_entry_voucher.id}`"
                                    class="underline underline-offset-4"
                                >
                                    {{ dv.journal_entry_voucher.jev_no }}
                                </Link>
                                <template v-else>{{ dv.journal_entry_voucher?.jev_no ?? '—' }}</template>
                                <span v-if="dv.journal_entry_voucher" class="ml-1 text-xs text-muted-foreground">
                                    ({{ dv.journal_entry_voucher.journal_type }}, {{ dv.journal_entry_voucher.status }})
                                </span>
                            </p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-xs uppercase text-muted-foreground">Particulars</p>
                            <p class="whitespace-pre-line font-medium">{{ dv.particulars }}</p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Certification &amp; payment</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-4 text-sm">
                        <div>
                            <p class="text-xs uppercase text-muted-foreground">Certified (cash available) by</p>
                            <p class="font-medium">{{ certifiedByName ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase text-muted-foreground">Approved for payment by</p>
                            <p class="font-medium">{{ approvedByName ?? '—' }}</p>
                        </div>
                        <template v-if="dv.status === 'paid'">
                            <div>
                                <p class="text-xs uppercase text-muted-foreground">Payment date</p>
                                <p class="font-medium">{{ dv.payment_date?.slice(0, 10) }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase text-muted-foreground">{{ paymentReferenceLabel }}</p>
                                <p class="font-medium">{{ dv.payment_reference }}</p>
                            </div>
                            <div v-if="dv.bank_account">
                                <p class="text-xs uppercase text-muted-foreground">Bank account</p>
                                <p class="font-medium">{{ dv.bank_account.name }}</p>
                                <p class="text-muted-foreground">{{ dv.bank_account.bank_name }} · {{ dv.bank_account.account_no }}</p>
                            </div>
                        </template>
                    </CardContent>
                </Card>
            </div>

            <Card v-if="dv.status === 'approved' && canPay">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Banknote class="h-4 w-4" />
                        Record payment
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <form class="grid items-end gap-4 md:grid-cols-4" @submit.prevent="submitPayment">
                        <div class="grid gap-2">
                            <Label for="payment_date">Payment date</Label>
                            <Input id="payment_date" v-model="payForm.payment_date" type="date" required />
                            <InputError :message="payErrors.payment_date" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="payment_reference">{{ paymentReferenceLabel }}</Label>
                            <Input id="payment_reference" v-model="payForm.payment_reference" type="text" required />
                            <InputError :message="payErrors.payment_reference" />
                        </div>
                        <div v-if="dv.mode_of_payment !== 'cash'" class="grid gap-2">
                            <Label for="bank_account_id">Bank account</Label>
                            <select id="bank_account_id" v-model="payForm.bank_account_id" :class="selectClass" required>
                                <option value="" disabled>Select bank account</option>
                                <option v-for="bank in bankAccounts" :key="bank.id" :value="bank.id">
                                    {{ bank.name }} ({{ bank.account_no }})
                                </option>
                            </select>
                            <InputError :message="payErrors.bank_account_id" />
                        </div>
                        <div class="grid gap-2">
                            <Button type="submit" :disabled="payForm.processing">
                                <LoaderCircle v-if="payForm.processing" class="h-4 w-4 animate-spin" />
                                Pay {{ peso(dv.net_amount) }}
                            </Button>
                        </div>
                        <p v-if="payErrors.payment" class="text-sm text-destructive md:col-span-4">{{ payErrors.payment }}</p>
                        <p v-if="dv.mode_of_payment !== 'cash' && bankAccounts.length === 0" class="text-sm text-destructive md:col-span-4">
                            No active bank accounts for this fund cluster. Ask an administrator to add one.
                        </p>
                    </form>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Charges &amp; deductions</CardTitle>
                </CardHeader>
                <CardContent class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-xs uppercase text-muted-foreground">
                                <th class="px-3 py-2 font-medium">#</th>
                                <th class="px-3 py-2 font-medium">Account</th>
                                <th class="px-3 py-2 font-medium">Description</th>
                                <th class="px-3 py-2 text-right font-medium">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="line in dv.lines" :key="`line-${line.id}`" class="border-b">
                                <td class="px-3 py-2 text-muted-foreground">{{ line.line_no }}</td>
                                <td class="px-3 py-2">{{ line.account?.code }} — {{ line.account?.title }}</td>
                                <td class="px-3 py-2 text-muted-foreground">Charge</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ peso(line.amount) }}</td>
                            </tr>
                            <tr class="border-b font-medium">
                                <td colspan="3" class="px-3 py-2 text-right">Gross amount</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ peso(dv.gross_amount) }}</td>
                            </tr>
                            <tr v-for="deduction in dv.deductions" :key="`ded-${deduction.id}`" class="border-b">
                                <td class="px-3 py-2 text-muted-foreground">{{ deduction.line_no }}</td>
                                <td class="px-3 py-2">{{ deduction.account?.code }} — {{ deduction.account?.title }}</td>
                                <td class="px-3 py-2 text-muted-foreground">{{ deduction.description }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">({{ peso(deduction.amount) }})</td>
                            </tr>
                            <tr class="border-b font-medium">
                                <td colspan="3" class="px-3 py-2 text-right">Total deductions</td>
                                <td class="px-3 py-2 text-right tabular-nums">({{ peso(dv.total_deductions) }})</td>
                            </tr>
                            <tr class="text-base font-semibold">
                                <td colspan="3" class="px-3 py-2 text-right">Net amount due</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ peso(dv.net_amount) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
