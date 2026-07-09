<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed } from 'vue';

interface Agency {
    id: number;
    agency_name: string;
    agency_code: string | null;
    address: string | null;
    head_of_agency: string | null;
    head_position: string | null;
    chief_accountant: string | null;
}

const props = defineProps<{
    agency: Agency;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin/agency' },
    { title: 'Agency Profile', href: '/admin/agency' },
];

const page = usePage();
const flash = computed(() => (page.props as { flash?: { success?: string } }).flash?.success);

const textareaClass =
    'flex min-h-20 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';

const form = useForm({
    agency_name: props.agency.agency_name ?? '',
    agency_code: props.agency.agency_code ?? '',
    address: props.agency.address ?? '',
    head_of_agency: props.agency.head_of_agency ?? '',
    head_position: props.agency.head_position ?? '',
    chief_accountant: props.agency.chief_accountant ?? '',
});

const submit = () => {
    form.put('/admin/agency', { preserveScroll: true });
};
</script>

<template>
    <Head title="Agency Profile" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div
                v-if="flash"
                class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-300"
            >
                {{ flash }}
            </div>

            <Card class="max-w-3xl">
                <CardHeader>
                    <CardTitle>Agency Profile</CardTitle>
                    <CardDescription>
                        Identity of the deploying agency. Appears on printed documents and reports.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-6">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="agency_name">Agency name</Label>
                                <Input id="agency_name" v-model="form.agency_name" required placeholder="Ministry of ..." />
                                <InputError :message="form.errors.agency_name" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="agency_code">Agency code</Label>
                                <Input id="agency_code" v-model="form.agency_code" placeholder="e.g. MOFA" />
                                <InputError :message="form.errors.agency_code" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="address">Address</Label>
                            <textarea id="address" v-model="form.address" :class="textareaClass" placeholder="Office address" />
                            <InputError :message="form.errors.address" />
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="head_of_agency">Head of agency</Label>
                                <Input id="head_of_agency" v-model="form.head_of_agency" placeholder="Full name" />
                                <InputError :message="form.errors.head_of_agency" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="head_position">Head position</Label>
                                <Input id="head_position" v-model="form.head_position" placeholder="e.g. Minister" />
                                <InputError :message="form.errors.head_position" />
                            </div>
                        </div>

                        <div class="grid gap-2 md:max-w-sm">
                            <Label for="chief_accountant">Chief accountant</Label>
                            <Input id="chief_accountant" v-model="form.chief_accountant" placeholder="Full name" />
                            <InputError :message="form.errors.chief_accountant" />
                        </div>

                        <div class="flex items-center gap-4">
                            <Button type="submit" :disabled="form.processing">
                                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                                Save changes
                            </Button>
                            <p v-if="form.recentlySuccessful" class="text-sm text-muted-foreground">Saved.</p>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
