<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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

interface PayeeOption {
    id: number;
    name: string;
    address: string | null;
}

interface AccountOption {
    id: number;
    code: string;
    title: string;
}

interface OrsLine {
    id: number;
    account_id: number;
    amount: string;
    line_no: number;
}

interface Ors {
    id: number;
    ors_no: string;
    fund_cluster_id: number;
    date: string;
    payee_id: number;
    office: string | null;
    address: string | null;
    particulars: string;
    status: string;
    lines: OrsLine[];
}

const props = defineProps<{
    ors: Ors;
    fundClusters: FundCluster[];
    payees: PayeeOption[];
    accounts: AccountOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Disbursements', href: '/disbursements/ors' },
    { title: 'Obligation Requests', href: '/disbursements/ors' },
    { title: props.ors.ors_no, href: `/disbursements/ors/${props.ors.id}` },
    { title: 'Edit', href: `/disbursements/ors/${props.ors.id}/edit` },
];

const form = useForm({
    fund_cluster_id: String(props.ors.fund_cluster_id),
    date: props.ors.date ? props.ors.date.slice(0, 10) : '',
    payee_id: String(props.ors.payee_id),
    office: props.ors.office ?? '',
    address: props.ors.address ?? '',
    particulars: props.ors.particulars,
    lines: props.ors.lines.map((line) => ({
        account_id: String(line.account_id),
        amount: String(line.amount),
    })) as { account_id: string; amount: string }[],
});

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);

const totalAmount = computed(() =>
    form.lines.reduce((sum, line) => sum + (Number.isFinite(+line.amount) ? +line.amount : 0), 0),
);

const addLine = () => {
    form.lines.push({ account_id: '', amount: '' });
};

const removeLine = (index: number) => {
    if (form.lines.length > 1) {
        form.lines.splice(index, 1);
    }
};

const lineError = (index: number, field: string): string | undefined =>
    (form.errors as Record<string, string>)[`lines.${index}.${field}`];

const submit = () => {
    form.put(`/disbursements/ors/${props.ors.id}`);
};
</script>

<template>
    <Head :title="`Edit ${ors.ors_no}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div>
                <h1 class="text-xl font-semibold">Edit Obligation Request {{ ors.ors_no }}</h1>
                <p class="text-sm text-muted-foreground">Only draft obligation requests can be edited. Lines are replaced on save.</p>
            </div>

            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Header</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="fund_cluster_id">Fund Cluster</Label>
                            <select
                                id="fund_cluster_id"
                                v-model="form.fund_cluster_id"
                                required
                                class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                            >
                                <option value="" disabled>Select fund cluster…</option>
                                <option v-for="fc in fundClusters" :key="fc.id" :value="String(fc.id)">{{ fc.code }} — {{ fc.name }}</option>
                            </select>
                            <p class="text-xs text-muted-foreground">The ORS number keeps its original series even if the fund cluster changes.</p>
                            <InputError :message="form.errors.fund_cluster_id" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="date">Date</Label>
                            <Input id="date" v-model="form.date" type="date" required />
                            <InputError :message="form.errors.date" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="payee_id">Payee</Label>
                            <select
                                id="payee_id"
                                v-model="form.payee_id"
                                required
                                class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                            >
                                <option value="" disabled>Select payee…</option>
                                <option v-for="payee in payees" :key="payee.id" :value="String(payee.id)">{{ payee.name }}</option>
                            </select>
                            <InputError :message="form.errors.payee_id" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="office">Office</Label>
                            <Input id="office" v-model="form.office" type="text" placeholder="Requesting office / unit" />
                            <InputError :message="form.errors.office" />
                        </div>

                        <div class="grid gap-2 md:col-span-2">
                            <Label for="address">Address</Label>
                            <Input id="address" v-model="form.address" type="text" placeholder="Payee address" />
                            <InputError :message="form.errors.address" />
                        </div>

                        <div class="grid gap-2 md:col-span-2">
                            <Label for="particulars">Particulars</Label>
                            <textarea
                                id="particulars"
                                v-model="form.particulars"
                                required
                                rows="3"
                                class="rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm"
                                placeholder="Nature/purpose of the obligation"
                            ></textarea>
                            <InputError :message="form.errors.particulars" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between">
                        <CardTitle class="text-base">Line Items</CardTitle>
                        <Button type="button" variant="secondary" size="sm" @click="addLine">
                            <Plus class="h-4 w-4" />
                            Add Line
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <InputError :message="form.errors.lines" class="mb-2" />
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b text-left">
                                        <th class="w-12 px-2 py-2 font-medium">#</th>
                                        <th class="px-2 py-2 font-medium">Account (UACS Object Code)</th>
                                        <th class="w-48 px-2 py-2 text-right font-medium">Amount</th>
                                        <th class="w-12 px-2 py-2"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(line, index) in form.lines" :key="index" class="border-b align-top last:border-b-0">
                                        <td class="px-2 py-2 text-muted-foreground">{{ index + 1 }}</td>
                                        <td class="px-2 py-2">
                                            <select
                                                v-model="line.account_id"
                                                required
                                                class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm"
                                            >
                                                <option value="" disabled>Select account…</option>
                                                <option v-for="account in accounts" :key="account.id" :value="String(account.id)">
                                                    {{ account.code }} — {{ account.title }}
                                                </option>
                                            </select>
                                            <InputError :message="lineError(index, 'account_id')" />
                                        </td>
                                        <td class="px-2 py-2">
                                            <Input
                                                v-model="line.amount"
                                                type="number"
                                                step="0.01"
                                                min="0.01"
                                                required
                                                class="text-right"
                                                placeholder="0.00"
                                            />
                                            <InputError :message="lineError(index, 'amount')" />
                                        </td>
                                        <td class="px-2 py-2">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                :disabled="form.lines.length === 1"
                                                @click="removeLine(index)"
                                            >
                                                <Trash2 class="h-4 w-4 text-destructive" />
                                            </Button>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td></td>
                                        <td class="px-2 py-3 text-right font-semibold">Total</td>
                                        <td class="px-2 py-3 text-right font-semibold tabular-nums">{{ peso(totalAmount) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </CardContent>
                </Card>

                <div class="flex items-center gap-2">
                    <Button type="submit" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Save Changes
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="router.visit(`/disbursements/ors/${ors.id}`)"
                    >
                        Cancel
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
