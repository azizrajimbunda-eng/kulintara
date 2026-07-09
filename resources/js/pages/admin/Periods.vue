<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CalendarDays, LoaderCircle, Lock, LockOpen } from 'lucide-vue-next';
import { computed } from 'vue';

interface Period {
    id: number;
    year: number;
    month: number;
    status: 'open' | 'closed';
}

const props = defineProps<{
    periods: Period[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: '/admin/periods' },
    { title: 'Accounting Periods', href: '/admin/periods' },
];

const page = usePage();
const flash = computed(() => (page.props as { flash?: { success?: string } }).flash?.success);

const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

const selectClass =
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';

const years = computed(() => {
    const grouped = new Map<number, Map<number, Period>>();

    for (const period of props.periods) {
        if (!grouped.has(period.year)) {
            grouped.set(period.year, new Map());
        }
        grouped.get(period.year)!.set(period.month, period);
    }

    return [...grouped.entries()]
        .sort((a, b) => b[0] - a[0])
        .map(([year, months]) => ({
            year,
            months: monthNames.map((label, index) => ({
                month: index + 1,
                label,
                period: months.get(index + 1) ?? null,
            })),
        }));
});

const toggleForm = useForm({ year: 0, month: 0 });

const toggle = (year: number, month: number) => {
    toggleForm.year = year;
    toggleForm.month = month;
    toggleForm.post('/admin/periods', { preserveScroll: true });
};

const addForm = useForm({
    year: new Date().getFullYear(),
    month: new Date().getMonth() + 1,
});

const addPeriod = () => {
    addForm.post('/admin/periods', { preserveScroll: true });
};
</script>

<template>
    <Head title="Accounting Periods" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div
                v-if="flash"
                class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950/40 dark:text-green-300"
            >
                {{ flash }}
            </div>

            <Card class="max-w-xl">
                <CardHeader>
                    <CardTitle>Open a period</CardTitle>
                    <CardDescription>Add a new month as open, or toggle an existing one below.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="addPeriod" class="flex flex-wrap items-end gap-4">
                        <div class="grid gap-2">
                            <Label for="year">Year</Label>
                            <Input id="year" type="number" min="2000" max="2100" class="w-28" v-model.number="addForm.year" required />
                            <InputError :message="addForm.errors.year" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="month">Month</Label>
                            <select id="month" v-model.number="addForm.month" :class="selectClass + ' w-36'" required>
                                <option v-for="(label, index) in monthNames" :key="index" :value="index + 1">{{ label }}</option>
                            </select>
                            <InputError :message="addForm.errors.month" />
                        </div>
                        <Button type="submit" :disabled="addForm.processing">
                            <LoaderCircle v-if="addForm.processing" class="h-4 w-4 animate-spin" />
                            Add / toggle period
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <div v-if="years.length === 0" class="flex flex-col items-center gap-2 rounded-xl border border-dashed p-12 text-center">
                <CalendarDays class="h-8 w-8 text-muted-foreground" />
                <p class="text-sm font-medium">No accounting periods yet</p>
                <p class="text-sm text-muted-foreground">Use the form above to open the first period.</p>
            </div>

            <Card v-for="row in years" :key="row.year">
                <CardHeader>
                    <CardTitle>{{ row.year }}</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-12">
                        <button
                            v-for="cell in row.months"
                            :key="cell.month"
                            type="button"
                            :disabled="toggleForm.processing"
                            @click="toggle(row.year, cell.month)"
                            class="flex flex-col items-center gap-1 rounded-md border px-2 py-3 text-xs font-medium transition-colors disabled:opacity-50"
                            :class="
                                cell.period === null
                                    ? 'border-dashed text-muted-foreground hover:bg-muted'
                                    : cell.period.status === 'open'
                                      ? 'border-green-300 bg-green-50 text-green-800 hover:bg-green-100 dark:border-green-800 dark:bg-green-950/40 dark:text-green-300 dark:hover:bg-green-950/70'
                                      : 'border-red-300 bg-red-50 text-red-800 hover:bg-red-100 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300 dark:hover:bg-red-950/70'
                            "
                            :title="
                                cell.period === null
                                    ? 'Not yet created — click to open'
                                    : cell.period.status === 'open'
                                      ? 'Open — click to close'
                                      : 'Closed — click to reopen'
                            "
                        >
                            <LockOpen v-if="cell.period?.status === 'open'" class="h-3.5 w-3.5" />
                            <Lock v-else-if="cell.period?.status === 'closed'" class="h-3.5 w-3.5" />
                            <span v-else class="h-3.5 w-3.5" />
                            {{ cell.label }}
                            <span class="text-[10px] uppercase tracking-wide">
                                {{ cell.period === null ? '—' : cell.period.status }}
                            </span>
                        </button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
