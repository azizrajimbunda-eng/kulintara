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

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin/payees' },
    { title: 'Payees', href: '/admin/payees' },
    { title: 'New payee', href: '/admin/payees/create' },
];

const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';
const textareaClass =
    'flex min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';

const form = useForm({
    name: '',
    tin: '',
    address: '',
    type: 'supplier',
    is_active: true,
});

const submit = () => {
    form.post('/admin/payees');
};
</script>

<template>
    <Head title="New payee" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <Card class="max-w-xl">
                <CardHeader>
                    <CardTitle>New payee</CardTitle>
                    <CardDescription>Suppliers, employees, and officers paid through disbursement vouchers.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-6">
                        <div class="grid gap-2">
                            <Label for="name">Name</Label>
                            <Input id="name" v-model="form.name" required autofocus placeholder="Company or person name" />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="tin">TIN</Label>
                                <Input id="tin" v-model="form.tin" placeholder="e.g. 000-000-000-000" />
                                <InputError :message="form.errors.tin" />
                            </div>
                            <div class="grid gap-2">
                                <Label for="type">Type</Label>
                                <select id="type" v-model="form.type" :class="selectClass" required>
                                    <option value="supplier">Supplier</option>
                                    <option value="employee">Employee</option>
                                    <option value="officer">Officer</option>
                                    <option value="other">Other</option>
                                </select>
                                <InputError :message="form.errors.type" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="address">Address</Label>
                            <textarea id="address" v-model="form.address" :class="textareaClass" placeholder="Optional address" />
                            <InputError :message="form.errors.address" />
                        </div>

                        <Label class="flex items-center gap-2 text-sm font-normal">
                            <Checkbox v-model:checked="form.is_active" />
                            Active
                        </Label>
                        <InputError :message="form.errors.is_active" />

                        <div class="flex items-center gap-3">
                            <Button type="submit" :disabled="form.processing">
                                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                                Create payee
                            </Button>
                            <Button as-child variant="outline">
                                <Link href="/admin/payees">Cancel</Link>
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
