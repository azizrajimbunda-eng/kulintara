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
import { computed } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin/accounts' },
    { title: 'Chart of Accounts', href: '/admin/accounts' },
    { title: 'New account', href: '/admin/accounts/create' },
];

const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';
const textareaClass =
    'flex min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';

const groupByDigit: Record<string, string> = {
    '1': 'Asset',
    '2': 'Liability',
    '3': 'Equity',
    '4': 'Income',
    '5': 'Expense',
};

const form = useForm({
    code: '',
    title: '',
    normal_balance: 'debit',
    is_contra: false,
    is_postable: true,
    is_active: true,
    description: '',
});

const derivedGroup = computed(() => groupByDigit[form.code.charAt(0)] ?? '—');

const submit = () => {
    form.post('/admin/accounts');
};
</script>

<template>
    <Head title="New account" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <Card class="max-w-xl">
                <CardHeader>
                    <CardTitle>New account</CardTitle>
                    <CardDescription>8-digit RCA code; the account group is derived from the first digit.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-6">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="code">Code</Label>
                                <Input id="code" v-model="form.code" required maxlength="8" placeholder="e.g. 10101010" class="font-mono" />
                                <InputError :message="form.errors.code" />
                            </div>
                            <div class="grid gap-2">
                                <Label>Account group</Label>
                                <div class="flex h-10 items-center rounded-md border border-dashed px-3 text-sm text-muted-foreground">
                                    {{ derivedGroup }}
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="title">Title</Label>
                            <Input id="title" v-model="form.title" required placeholder="e.g. Cash-Collecting Officers" />
                            <InputError :message="form.errors.title" />
                        </div>

                        <div class="grid gap-2 md:max-w-xs">
                            <Label for="normal_balance">Normal balance</Label>
                            <select id="normal_balance" v-model="form.normal_balance" :class="selectClass" required>
                                <option value="debit">Debit</option>
                                <option value="credit">Credit</option>
                            </select>
                            <InputError :message="form.errors.normal_balance" />
                        </div>

                        <div class="flex flex-wrap gap-6">
                            <Label class="flex items-center gap-2 text-sm font-normal">
                                <Checkbox v-model:checked="form.is_contra" />
                                Contra account
                            </Label>
                            <Label class="flex items-center gap-2 text-sm font-normal">
                                <Checkbox v-model:checked="form.is_postable" />
                                Postable
                            </Label>
                            <Label class="flex items-center gap-2 text-sm font-normal">
                                <Checkbox v-model:checked="form.is_active" />
                                Active
                            </Label>
                        </div>

                        <div class="grid gap-2">
                            <Label for="description">Description</Label>
                            <textarea id="description" v-model="form.description" :class="textareaClass" placeholder="Optional description" />
                            <InputError :message="form.errors.description" />
                        </div>

                        <div class="flex items-center gap-3">
                            <Button type="submit" :disabled="form.processing">
                                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                                Create account
                            </Button>
                            <Button as-child variant="outline">
                                <Link href="/admin/accounts">Cancel</Link>
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
