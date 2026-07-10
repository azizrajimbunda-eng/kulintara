<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface AccountOption {
    id: number;
    code: string;
    title: string;
}

interface FundCluster {
    id: number;
    code: string;
    name: string;
}

interface JevLine {
    account_id: number;
    debit: string;
    credit: string;
    particulars: string | null;
}

interface Jev {
    id: number;
    jev_no: string;
    fund_cluster_id: number;
    date: string;
    journal_type: string;
    particulars: string;
    lines: JevLine[];
}

interface LineForm {
    account_id: number | '';
    debit: string;
    credit: string;
    particulars: string;
}

const props = defineProps<{
    jev: Jev;
    accounts: AccountOption[];
    fundClusters: FundCluster[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'General Ledger', href: '/gl/jevs' },
    { title: 'Journal Entry Vouchers', href: '/gl/jevs' },
    { title: props.jev.jev_no, href: `/gl/jevs/${props.jev.id}` },
    { title: 'Edit', href: `/gl/jevs/${props.jev.id}/edit` },
];

const emptyLine = (): LineForm => ({ account_id: '', debit: '', credit: '', particulars: '' });

const asInput = (value: string): string => (+value > 0 ? value : '');

const form = useForm({
    fund_cluster_id: props.jev.fund_cluster_id as number | '',
    date: props.jev.date,
    journal_type: props.jev.journal_type,
    particulars: props.jev.particulars,
    lines: props.jev.lines.map(
        (line): LineForm => ({
            account_id: line.account_id,
            debit: asInput(line.debit),
            credit: asInput(line.credit),
            particulars: line.particulars ?? '',
        }),
    ),
});

const addLine = () => form.lines.push(emptyLine());
const removeLine = (index: number) => {
    if (form.lines.length > 2) form.lines.splice(index, 1);
};

const onDebitInput = (line: LineForm) => {
    if (line.debit !== '' && +line.debit > 0) line.credit = '';
};
const onCreditInput = (line: LineForm) => {
    if (line.credit !== '' && +line.credit > 0) line.debit = '';
};

const totalDebit = computed(() => form.lines.reduce((sum, line) => sum + (parseFloat(line.debit) || 0), 0));
const totalCredit = computed(() => form.lines.reduce((sum, line) => sum + (parseFloat(line.credit) || 0), 0));
const balanced = computed(
    () => totalDebit.value > 0 && Math.round(totalDebit.value * 100) === Math.round(totalCredit.value * 100),
);

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const err = (key: string): string | undefined => (form.errors as Record<string, string>)[key];

const submit = () => form.put(`/gl/jevs/${props.jev.id}`);

const journalTypes: Record<string, string> = {
    GJ: 'GJ — General Journal',
    CRJ: 'CRJ — Cash Receipts Journal',
    CDJ: 'CDJ — Cash Disbursements Journal',
    CkDJ: 'CkDJ — Check Disbursements Journal',
};

const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';
</script>

<template>
    <Head :title="`Edit ${jev.jev_no}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <form class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4" @submit.prevent="submit">
            <div>
                <h1 class="text-xl font-semibold">Edit {{ jev.jev_no }}</h1>
                <p class="text-sm text-muted-foreground">Draft JEV — the JEV number never changes.</p>
            </div>

            <div class="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 md:grid-cols-4 dark:border-sidebar-border">
                <div class="grid gap-2">
                    <Label for="fund_cluster_id">Fund cluster</Label>
                    <select id="fund_cluster_id" v-model="form.fund_cluster_id" :class="selectClass" disabled>
                        <option value="" disabled>Select fund cluster</option>
                        <option v-for="fc in fundClusters" :key="fc.id" :value="fc.id">{{ fc.code }} — {{ fc.name }}</option>
                    </select>
                    <p class="text-xs text-muted-foreground">Fixed after numbering.</p>
                    <InputError :message="err('fund_cluster_id')" />
                </div>
                <div class="grid gap-2">
                    <Label for="date">Date</Label>
                    <Input id="date" v-model="form.date" type="date" required />
                    <InputError :message="err('date')" />
                </div>
                <div class="grid gap-2">
                    <Label for="journal_type">Journal</Label>
                    <select id="journal_type" v-model="form.journal_type" :class="selectClass" required>
                        <option v-for="(label, code) in journalTypes" :key="code" :value="code">{{ label }}</option>
                    </select>
                    <InputError :message="err('journal_type')" />
                </div>
                <div class="grid gap-2 md:col-span-4">
                    <Label for="particulars">Particulars</Label>
                    <textarea
                        id="particulars"
                        v-model="form.particulars"
                        rows="2"
                        required
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        placeholder="Brief explanation of the journal entry"
                    ></textarea>
                    <InputError :message="err('particulars')" />
                </div>
            </div>

            <div class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <div class="flex items-center justify-between border-b border-sidebar-border/70 px-4 py-3 dark:border-sidebar-border">
                    <h2 class="font-medium">Accounting entries</h2>
                    <Button type="button" variant="outline" size="sm" @click="addLine">
                        <Plus class="h-4 w-4" />
                        Add line
                    </Button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-sidebar-border/70 bg-muted/50 text-left dark:border-sidebar-border">
                                <th class="w-10 px-4 py-2 font-medium">#</th>
                                <th class="min-w-[18rem] px-2 py-2 font-medium">Account</th>
                                <th class="min-w-[8rem] px-2 py-2 font-medium">Debit</th>
                                <th class="min-w-[8rem] px-2 py-2 font-medium">Credit</th>
                                <th class="min-w-[12rem] px-2 py-2 font-medium">Line particulars</th>
                                <th class="w-12 px-2 py-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(line, index) in form.lines"
                                :key="index"
                                class="border-b border-sidebar-border/40 align-top last:border-0 dark:border-sidebar-border/40"
                            >
                                <td class="px-4 py-2 pt-4 text-muted-foreground">{{ index + 1 }}</td>
                                <td class="px-2 py-2">
                                    <select v-model="line.account_id" :class="selectClass" required>
                                        <option value="" disabled>Select account</option>
                                        <option v-for="account in accounts" :key="account.id" :value="account.id">
                                            {{ account.code }} — {{ account.title }}
                                        </option>
                                    </select>
                                    <InputError :message="err(`lines.${index}.account_id`)" />
                                </td>
                                <td class="px-2 py-2">
                                    <Input
                                        v-model="line.debit"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        placeholder="0.00"
                                        class="text-right"
                                        @input="onDebitInput(line)"
                                    />
                                    <InputError :message="err(`lines.${index}.debit`)" />
                                </td>
                                <td class="px-2 py-2">
                                    <Input
                                        v-model="line.credit"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        placeholder="0.00"
                                        class="text-right"
                                        @input="onCreditInput(line)"
                                    />
                                    <InputError :message="err(`lines.${index}.credit`)" />
                                </td>
                                <td class="px-2 py-2">
                                    <Input v-model="line.particulars" placeholder="Optional" />
                                    <InputError :message="err(`lines.${index}.particulars`)" />
                                </td>
                                <td class="px-2 py-2">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        :disabled="form.lines.length <= 2"
                                        aria-label="Remove line"
                                        @click="removeLine(index)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-sidebar-border/70 bg-muted/50 font-medium dark:border-sidebar-border">
                                <td class="px-4 py-3" colspan="2">Totals</td>
                                <td class="px-2 py-3 text-right">{{ peso(totalDebit) }}</td>
                                <td class="px-2 py-3 text-right">{{ peso(totalCredit) }}</td>
                                <td class="px-2 py-3" colspan="2">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                        :class="
                                            balanced
                                                ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'
                                                : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'
                                        "
                                    >
                                        {{ balanced ? 'Balanced' : 'Not balanced' }}
                                    </span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div v-if="err('lines')" class="border-t border-sidebar-border/70 px-4 py-2 dark:border-sidebar-border">
                    <InputError :message="err('lines')" />
                </div>
                <template v-for="(_, index) in form.lines" :key="`line-error-${index}`">
                    <div v-if="err(`lines.${index}`)" class="px-4 py-1">
                        <InputError :message="`Line ${index + 1}: ${err(`lines.${index}`)}`" />
                    </div>
                </template>
            </div>

            <div class="flex items-center gap-2">
                <Button type="submit" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Save changes
                </Button>
                <Link :href="`/gl/jevs/${jev.id}`">
                    <Button type="button" variant="outline">Cancel</Button>
                </Link>
            </div>
        </form>
    </AppLayout>
</template>
