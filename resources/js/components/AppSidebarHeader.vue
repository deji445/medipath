<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import HospitalWorkspaceIdentity from '@/components/HospitalWorkspaceIdentity.vue';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

const page = usePage();
const hospital = computed(() => page.props.auth.hospital);

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center gap-2 border-t-2 border-b border-t-teal-700 border-b-slate-200 bg-white px-3 text-slate-900 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 sm:px-6 md:px-4 dark:bg-white dark:text-slate-900"
        :style="hospital ? { borderTopColor: hospital.color } : undefined"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" class="hidden lg:flex" />
            </template>
        </div>
        <HospitalWorkspaceIdentity v-if="hospital" :hospital="hospital" compact class="ml-auto" />
        <LanguageSwitch :class="hospital ? 'shrink-0' : 'ml-auto'" />
    </header>
</template>
