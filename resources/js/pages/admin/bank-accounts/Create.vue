<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

interface FundClusterOption {
    id: number;
    code: string;
    name: string;
}

interface GlAccountOption {
    id: number;
    code: string;
    title: string;
}

defineProps<{
    fundClusters: FundClusterOption[];
    glAccounts: GlAccountOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin/bank-accounts' },
    { title: 'Bank Accounts', href: '/admin/bank-accounts' },
    { title: 'New bank account', href: '/admin/bank-accounts/create' },
];

const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';

const form = useForm({
    name: '',
    bank_name: '',
    account_no: '',
    fund_cluster_id: null as number | null,
    account_id: null as number | null,
    is_active: true,
});

const submit = () => {
    form.post('/admin/bank-accounts');
};
</script>

<template>
    <Head title="New bank account" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <Card class="max-w-xl">
                <CardHeader>
                    <CardTitle>New bank account</CardTitle>
                    <CardDescription>Maps a real bank account to a GL cash-in-bank account and fund cluster.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-6">
                        <div class="grid gap-2">
                            <Label for="name">Name</Label>
                            <Input id="name" v-model="form.name" required autofocus placeholder="e.g. LBP Current Account — Payroll" />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="bank_name">Bank name</Label>
                                <Input id="bank_name" v-model="form.bank_name" required placeholder="e.g. Land Bank of the Philippines" />
                                <InputError :message="form.errors.bank_name" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="account_no">Account number</Label>
                                <Input id="account_no" v-model="form.account_no" required placeholder="e.g. 0000-0000-00" />
                                <InputError :message="form.errors.account_no" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="fund_cluster_id">Fund cluster</Label>
                            <select id="fund_cluster_id" v-model="form.fund_cluster_id" :class="selectClass" required>
                                <option :value="null" disabled>Select a fund cluster…</option>
                                <option v-for="fc in fundClusters" :key="fc.id" :value="fc.id">{{ fc.code }} — {{ fc.name }}</option>
                            </select>
                            <InputError :message="form.errors.fund_cluster_id" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="account_id">GL account (cash in bank)</Label>
                            <select id="account_id" v-model="form.account_id" :class="selectClass" required>
                                <option :value="null" disabled>Select a GL account…</option>
                                <option v-for="account in glAccounts" :key="account.id" :value="account.id">
                                    {{ account.code }} — {{ account.title }}
                                </option>
                            </select>
                            <InputError :message="form.errors.account_id" />
                        </div>

                        <Label class="flex items-center gap-2 text-sm font-normal">
                            <Checkbox v-model:checked="form.is_active" />
                            Active
                        </Label>
                        <InputError :message="form.errors.is_active" />

                        <div class="flex items-center gap-3">
                            <Button type="submit" :disabled="form.processing">
                                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                                Create bank account
                            </Button>
                            <Button as-child variant="outline">
                                <Link href="/admin/bank-accounts">Cancel</Link>
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
