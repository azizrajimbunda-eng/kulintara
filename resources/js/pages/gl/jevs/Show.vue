<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, LoaderCircle, Pencil, Printer, Send, Trash2, Undo2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface JevLine {
    id: number;
    line_no: number;
    account_code: string | null;
    account_title: string | null;
    particulars: string | null;
    debit: string;
    credit: string;
}

interface Jev {
    id: number;
    jev_no: string;
    date: string;
    journal_type: string;
    particulars: string;
    status: string;
    fund_cluster: { id: number; code: string; name: string } | null;
    prepared_by: string | null;
    posted_by: string | null;
    posted_at: string | null;
    reversal_of: { id: number; jev_no: string } | null;
    reversal: { id: number; jev_no: string } | null;
    lines: JevLine[];
}

const props = defineProps<{
    jev: Jev;
    totals: { debit: string; credit: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'General Ledger', href: '/gl/jevs' },
    { title: 'Journal Entry Vouchers', href: '/gl/jevs' },
    { title: props.jev.jev_no, href: `/gl/jevs/${props.jev.id}` },
];

const page = usePage();

const pageErrors = computed(() => {
    const errors = (page.props.errors ?? {}) as Record<string, string>;
    return ['post', 'reverse'].map((key) => errors[key]).filter(Boolean) as string[];
});

const flashSuccess = computed(() => {
    const flash = (page.props as Record<string, unknown>).flash as { success?: string } | undefined;
    return flash?.success;
});

const peso = (v: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);
const amount = (v: string) => (+v > 0 ? peso(v) : '');

const journalTypes: Record<string, string> = {
    GJ: 'General Journal',
    CRJ: 'Cash Receipts Journal',
    CDJ: 'Cash Disbursements Journal',
    CkDJ: 'Check Disbursements Journal',
};

const statusClass = (status: string): string =>
    ({
        draft: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
        posted: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        void: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
    })[status] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300';

const fmtDate = (value: string) =>
    new Date(value).toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric' });

const posting = ref(false);
const postJev = () => {
    if (!confirm(`Post ${props.jev.jev_no}? Posted entries can only be undone by reversal.`)) return;
    posting.value = true;
    router.post(`/gl/jevs/${props.jev.id}/post`, {}, { preserveScroll: true, onFinish: () => (posting.value = false) });
};

const deleteJev = () => {
    if (!confirm(`Delete draft ${props.jev.jev_no}? This cannot be undone.`)) return;
    router.delete(`/gl/jevs/${props.jev.id}`);
};

const reverseOpen = ref(false);
const reverseForm = useForm({ reason: '' });
const submitReverse = () => {
    reverseForm.post(`/gl/jevs/${props.jev.id}/reverse`, {
        preserveScroll: true,
        onSuccess: () => {
            reverseOpen.value = false;
            reverseForm.reset();
        },
    });
};
</script>

<template>
    <Head :title="jev.jev_no" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div
                v-if="flashSuccess"
                class="flex items-center gap-2 rounded-md border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-950/40 dark:text-green-300"
            >
                <CheckCircle2 class="h-4 w-4 shrink-0" />
                {{ flashSuccess }}
            </div>
            <div
                v-for="(error, i) in pageErrors"
                :key="i"
                class="rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300"
            >
                {{ error }}
            </div>

            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="text-xl font-semibold">{{ jev.jev_no }}</h1>
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium capitalize" :class="statusClass(jev.status)">
                            {{ jev.status }}
                        </span>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ journalTypes[jev.journal_type] ?? jev.journal_type }} · {{ fmtDate(jev.date) }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <template v-if="jev.status === 'draft'">
                        <Button :disabled="posting" @click="postJev">
                            <Send class="h-4 w-4" />
                            Post
                        </Button>
                        <Link :href="`/gl/jevs/${jev.id}/edit`">
                            <Button variant="outline">
                                <Pencil class="h-4 w-4" />
                                Edit
                            </Button>
                        </Link>
                        <Button variant="destructive" @click="deleteJev">
                            <Trash2 class="h-4 w-4" />
                            Delete
                        </Button>
                    </template>
                    <Button v-if="jev.status === 'posted'" variant="destructive" @click="reverseOpen = true">
                        <Undo2 class="h-4 w-4" />
                        Reverse
                    </Button>
                    <a :href="`/gl/jevs/${jev.id}/print`" target="_blank" rel="noopener">
                        <Button variant="outline">
                            <Printer class="h-4 w-4" />
                            Print
                        </Button>
                    </a>
                </div>
            </div>

            <div class="grid gap-4 rounded-xl border border-sidebar-border/70 p-4 text-sm md:grid-cols-3 dark:border-sidebar-border">
                <div>
                    <p class="text-xs font-medium text-muted-foreground uppercase">Fund cluster</p>
                    <p>{{ jev.fund_cluster ? `${jev.fund_cluster.code} — ${jev.fund_cluster.name}` : '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground uppercase">Prepared by</p>
                    <p>{{ jev.prepared_by ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted-foreground uppercase">Posted</p>
                    <p>{{ jev.posted_by ? `${jev.posted_by} · ${jev.posted_at}` : '—' }}</p>
                </div>
                <div class="md:col-span-3">
                    <p class="text-xs font-medium text-muted-foreground uppercase">Particulars</p>
                    <p class="whitespace-pre-wrap">{{ jev.particulars }}</p>
                </div>
                <div v-if="jev.reversal_of" class="md:col-span-3">
                    <p class="text-xs font-medium text-muted-foreground uppercase">Reverses</p>
                    <Link :href="`/gl/jevs/${jev.reversal_of.id}`" class="text-primary hover:underline">{{ jev.reversal_of.jev_no }}</Link>
                </div>
                <div v-if="jev.reversal" class="md:col-span-3">
                    <p class="text-xs font-medium text-muted-foreground uppercase">Reversed by</p>
                    <Link :href="`/gl/jevs/${jev.reversal.id}`" class="text-primary hover:underline">{{ jev.reversal.jev_no }}</Link>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-sidebar-border/70 bg-muted/50 text-left dark:border-sidebar-border">
                            <th class="w-10 px-4 py-3 font-medium">#</th>
                            <th class="px-4 py-3 font-medium">Account</th>
                            <th class="px-4 py-3 font-medium">Line particulars</th>
                            <th class="px-4 py-3 text-right font-medium">Debit</th>
                            <th class="px-4 py-3 text-right font-medium">Credit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="line in jev.lines"
                            :key="line.id"
                            class="border-b border-sidebar-border/40 last:border-0 dark:border-sidebar-border/40"
                        >
                            <td class="px-4 py-3 text-muted-foreground">{{ line.line_no }}</td>
                            <td class="px-4 py-3">
                                <span class="font-mono text-xs text-muted-foreground">{{ line.account_code }}</span>
                                <span class="ml-2">{{ line.account_title }}</span>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">{{ line.particulars ?? '' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ amount(line.debit) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ amount(line.credit) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-sidebar-border/70 bg-muted/50 font-semibold dark:border-sidebar-border">
                            <td class="px-4 py-3" colspan="3">Totals</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ peso(totals.debit) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ peso(totals.credit) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <Dialog v-model:open="reverseOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Reverse {{ jev.jev_no }}</DialogTitle>
                    <DialogDescription>
                        A mirror-image JEV dated today will be created and posted, and this JEV will be marked void. State the reason for the
                        reversal.
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <textarea
                        v-model="reverseForm.reason"
                        rows="3"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        placeholder="e.g. Encoding error — wrong account charged"
                    ></textarea>
                    <InputError :message="reverseForm.errors.reason" />
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="reverseOpen = false">Cancel</Button>
                    <Button variant="destructive" :disabled="reverseForm.processing" @click="submitReverse">
                        <LoaderCircle v-if="reverseForm.processing" class="h-4 w-4 animate-spin" />
                        Reverse JEV
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
