<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, RotateCcw, Trash2, Users } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: string;
    deactivated: boolean;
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

interface RoleOption {
    value: string;
    label: string;
}

const props = defineProps<{
    users: Paginated<UserRow>;
    filters: { search: string; role: string };
    roles: RoleOption[];
    authUserId: number;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin/users' },
    { title: 'Users', href: '/admin/users' },
];

const page = usePage();
const flash = computed(() => (page.props as { flash?: { success?: string } }).flash?.success);

const selectClass =
    'flex h-10 rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';

const search = ref(props.filters.search);
const role = ref(props.filters.role);

const applyFilters = () => {
    router.get(
        '/admin/users',
        { search: search.value || undefined, role: role.value || undefined },
        { preserveState: true, replace: true },
    );
};

let searchTimeout: ReturnType<typeof setTimeout> | undefined;
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilters, 300);
});
watch(role, applyFilters);

const roleLabel = (value: string) => props.roles.find((r) => r.value === value)?.label ?? value;

const destroy = (user: UserRow) => {
    if (confirm(`Deactivate user "${user.name}"? They will no longer be able to log in.`)) {
        router.delete(`/admin/users/${user.id}`, { preserveScroll: true });
    }
};

const restore = (user: UserRow) => {
    router.post(`/admin/users/${user.id}/restore`, {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Users" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div
                v-if="flash"
                class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-300"
            >
                {{ flash }}
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-xl font-semibold">Users</h1>
                <Button as-child>
                    <Link href="/admin/users/create">
                        <Plus class="h-4 w-4" />
                        New user
                    </Link>
                </Button>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <Input v-model="search" placeholder="Search name or email…" class="max-w-xs" />
                <select v-model="role" :class="selectClass">
                    <option value="">All roles</option>
                    <option v-for="option in roles" :key="option.value" :value="option.value">{{ option.label }}</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b bg-muted/50 text-left text-muted-foreground">
                            <th class="px-4 py-3 font-medium">Name</th>
                            <th class="px-4 py-3 font-medium">Email</th>
                            <th class="px-4 py-3 font-medium">Role</th>
                            <th class="px-4 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="users.data.length === 0">
                            <td colspan="4" class="px-4 py-12">
                                <div class="flex flex-col items-center gap-2 text-center">
                                    <Users class="h-8 w-8 text-muted-foreground" />
                                    <p class="text-sm font-medium">No users found</p>
                                    <p class="text-sm text-muted-foreground">Adjust the filters or create a new user.</p>
                                </div>
                            </td>
                        </tr>
                        <tr
                            v-for="user in users.data"
                            :key="user.id"
                            class="border-b last:border-0 hover:bg-muted/30"
                            :class="{ 'opacity-60': user.deactivated }"
                        >
                            <td class="px-4 py-3 font-medium">{{ user.name }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ user.email }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-muted px-2 py-0.5 text-xs font-medium">{{ roleLabel(user.role) }}</span>
                                <span
                                    v-if="user.deactivated"
                                    class="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700 dark:bg-red-950 dark:text-red-300"
                                >
                                    Deactivated
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <Button v-if="user.deactivated" variant="ghost" size="sm" title="Reactivate" @click="restore(user)">
                                        <RotateCcw class="h-4 w-4" />
                                        Reactivate
                                    </Button>
                                    <template v-else>
                                        <Button as-child variant="ghost" size="icon" title="Edit">
                                            <Link :href="`/admin/users/${user.id}/edit`">
                                                <Pencil class="h-4 w-4" />
                                            </Link>
                                        </Button>
                                        <Button
                                            v-if="user.id !== authUserId"
                                            variant="ghost"
                                            size="icon"
                                            title="Deactivate"
                                            class="text-red-600 hover:text-red-700"
                                            @click="destroy(user)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <p class="text-sm text-muted-foreground">
                    Showing {{ users.from ?? 0 }}–{{ users.to ?? 0 }} of {{ users.total }}
                </p>
                <div v-if="users.links.length > 3" class="flex flex-wrap items-center gap-1">
                    <template v-for="(link, index) in users.links" :key="index">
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
