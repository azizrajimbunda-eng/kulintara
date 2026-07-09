<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Landmark, Pencil, Plus } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface BankAccountRow {
    id: number;
    name: string;
    bank_name: string;
    account_no: string;
    is_active: boolean;
    fund_cluster: { id: number; code: string; name: string } | null;
    account: { id: number; code: string; title: string } | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
}

const props = defineProps<{
    bankAccounts: Paginated<BankAccountRow>;
    filters: { search: string; is_active: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin/bank-accounts' },
    { title: 'Bank Accounts', href: '/admin/bank-accounts' },
];

const page = usePage();
const flash = computed(() => (page.props as { flash?: { success?: string } }).flash?.success);

const selectClass =
    'flex h-10 rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';

const search = ref(props.filters.search);
const isActive = ref(props.filters.is_active);

const applyFilters = () => {
    router.get(
        '/admin/bank-accounts',
        { search: search.value || undefined, is_active: isActive.value || undefined },
        { preserveState: true, replace: true },
    );
};

let searchTimeout: ReturnType<typeof setTimeout> | undefined;
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 300);
});
watch(isActive, applyFilters);
</script>

<template>
    <Head title="Bank Accounts" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div
                v-if="flash"
                class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-300"
            >
                {{ flash }}
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-xl font-semibold">Bank Accounts</h1>
                <Button as-child>
                    <Link href="/admin/bank-accounts/create">
                        <Plus class="h-4 w-4" />
                        New bank account
                    </Link>
                </Button>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <Input v-model="search" placeholder="Search name, bank, or account no…" class="max-w-xs" />
                <select v-model="isActive" :class="selectClass">
                    <option value="">All statuses</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                            <th class="px-4 py-3 font-medium">Name</th>
                            <th class="px-4 py-3 font-medium">Bank</th>
                            <th class="px-4 py-3 font-medium">Account no.</th>
                            <th class="px-4 py-3 font-medium">Fund cluster</th>
                            <th class="px-4 py-3 font-medium">GL account</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="bankAccounts.data.length === 0">
                            <td colspan="7" class="px-4 py-12">
                                <div class="flex flex-col items-center gap-2 text-center">
                                    <Landmark class="h-8 w-8 text-muted-foreground" />
                                    <p class="text-sm font-medium">No bank accounts found</p>
                                    <p class="text-sm text-muted-foreground">Adjust the filters or create a new bank account.</p>
                                </div>
                            </td>
                        </tr>
                        <tr v-for="row in bankAccounts.data" :key="row.id" class="border-b last:border-0 hover:bg-muted/30">
                            <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ row.bank_name }}</td>
                            <td class="px-4 py-3 font-mono">{{ row.account_no }}</td>
                            <td class="px-4 py-3">
                                <span v-if="row.fund_cluster">{{ row.fund_cluster.code }} — {{ row.fund_cluster.name }}</span>
                                <span v-else class="text-muted-foreground">—</span>
                            </td>
                            <td class="px-4 py-3">
                                <span v-if="row.account" class="font-mono">{{ row.account.code }}</span>
                                <span v-else class="text-muted-foreground">—</span>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="
                                        row.is_active
                                            ? 'bg-green-100 text-green-800 dark:bg-green-950/60 dark:text-green-300'
                                            : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400'
                                    "
                                >
                                    {{ row.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end">
                                    <Button as-child variant="ghost" size="icon" title="Edit">
                                        <Link :href="`/admin/bank-accounts/${row.id}/edit`">
                                            <Pencil class="h-4 w-4" />
                                        </Link>
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <p class="text-sm text-muted-foreground">
                    Showing {{ bankAccounts.from ?? 0 }}–{{ bankAccounts.to ?? 0 }} of {{ bankAccounts.total }}
                </p>
                <div v-if="bankAccounts.links.length > 3" class="flex flex-wrap items-center gap-1">
                    <template v-for="(link, index) in bankAccounts.links" :key="index">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-state
                            class="rounded-md border px-3 py-1.5 text-sm"
                            :class="link.active ? 'border-primary bg-primary text-primary-foreground' : 'hover:bg-muted'"
                        >
                            <span v-html="link.label" />
                        </Link>
                        <span v-else class="px-3 py-1.5 text-sm text-muted-foreground" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
