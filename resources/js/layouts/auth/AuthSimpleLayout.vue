<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();

// AGPL section 13 covers everyone interacting with the software over a
// network, not only signed-in staff. The sidebar link reaches authenticated
// users; these pages are the whole of what everyone else can see.
const page = usePage<SharedData>();
</script>

<template>
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link :href="route('home')" class="flex flex-col items-center gap-2 font-medium">
                        <div class="mb-1 flex h-9 w-9 items-center justify-center rounded-md">
                            <AppLogoIcon class="size-9 fill-current text-[var(--foreground)] dark:text-white" />
                        </div>
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-xl font-medium">{{ title }}</h1>
                        <p class="text-center text-sm text-muted-foreground">{{ description }}</p>
                    </div>
                </div>
                <slot />
            </div>

            <p v-if="page.props.sourceUrl" class="mt-8 text-center text-xs text-muted-foreground">
                <a :href="page.props.sourceUrl" target="_blank" rel="noopener noreferrer" class="underline underline-offset-4 hover:text-foreground">
                    Source code (AGPL)
                </a>
            </p>
        </div>
    </div>
</template>
