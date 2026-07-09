<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { BookOpen, Pencil, Plus } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface AccountRow {
    id: number;
    code: string;
    title: string;
    account_group: string;
    normal_balance: string;
    is_contra: boolean;
    is_postable: boolean;
    is_active: boolean;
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
    accounts: Paginated<AccountRow>;
    filters: { search: string; account_group: string; is_active: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin/accounts' },
    { title: 'Chart of Accounts', href: '/admin/accounts' },
];

const page = usePage();
const flash = computed(() => (page.props as { flash?: { success?: string } }).flash?.success);

const selectClass =
    'flex h-10 rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';

const groups = ['asset', 'liability', 'equity', 'income', 'expense'];

const search = ref(props.filters.search);
const accountGroup = ref(props.filters.account_group);
const isActive = ref(props.filters.is_active);

const applyFilters = () => {
    router.get(
        '/admin/accounts',
        {
            search: search.value || undefined,
            account_group: accountGroup.value || undefined,
            is_active: isActive.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

let searchTimeout: ReturnType<typeof setTimeout> | undefined;
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 300);
});
watch([accountGroup, isActive], applyFilters);
</script>

<template>
    <Head title="Chart of Accounts" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div
                v-if="flash"
                class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-300"
            >
                {{ flash }}
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-xl font-semibold">Chart of Accounts</h1>
                <Button as-child>
                    <Link href="/admin/accounts/create">
                        <Plus class="h-4 w-4" />
                        New account
                    </Link>
                </Button>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <Input v-model="search" placeholder="Search code or title…" class="max-w-xs" />
                <select v-model="accountGroup" :class="selectClass">
                    <option value="">All groups</option>
                    <option v-for="group in groups" :key="group" :value="group" class="capitalize">
                        {{ group.charAt(0).toUpperCase() + group.slice(1) }}
                    </option>
                </select>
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
                            <th class="px-4 py-3 font-medium">Code</th>
                            <th class="px-4 py-3 font-medium">Title</th>
                            <th class="px-4 py-3 font-medium">Group</th>
                            <th class="px-4 py-3 font-medium">Normal balance</th>
                            <th class="px-4 py-3 font-medium">Flags</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="accounts.data.length === 0">
                            <td colspan="7" class="px-4 py-12">
                                <div class="flex flex-col items-center gap-2 text-center">
                                    <BookOpen class="h-8 w-8 text-muted-foreground" />
                                    <p class="text-sm font-medium">No accounts found</p>
                                    <p class="text-sm text-muted-foreground">Adjust the filters or create a new account.</p>
                                </div>
                            </td>
                        </tr>
                        <tr v-for="account in accounts.data" :key="account.id" class="border-b last:border-0 hover:bg-muted/30">
                            <td class="px-4 py-3 font-mono">{{ account.code }}</td>
                            <td class="px-4 py-3 font-medium">{{ account.title }}</td>
                            <td class="px-4 py-3 capitalize">{{ account.account_group }}</td>
                            <td class="px-4 py-3 capitalize">{{ account.normal_balance }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span v-if="account.is_contra" class="rounded-full bg-muted px-2 py-0.5 text-xs">Contra</span>
                                    <span v-if="!account.is_postable" class="rounded-full bg-muted px-2 py-0.5 text-xs">Non-postable</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="
                                        account.is_active
                                            ? 'bg-green-100 text-green-800 dark:bg-green-950/60 dark:text-green-300'
                                            : 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400'
                                    "
                                >
                                    {{ account.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end">
                                    <Button as-child variant="ghost" size="icon" title="Edit">
                                        <Link :href="`/admin/accounts/${account.id}/edit`">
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
                    Showing {{ accounts.from ?? 0 }}–{{ accounts.to ?? 0 }} of {{ accounts.total }}
                </p>
                <div v-if="accounts.links.length > 3" class="flex flex-wrap items-center gap-1">
                    <template v-for="(link, index) in accounts.links" :key="index">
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
