<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Building2, ClipboardList, Network, ShieldCheck, Users } from '@lucide/vue';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import CareRibbon from '@/components/CareRibbon.vue';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import { home } from '@/routes';

const page = usePage();
const isPlatform = computed(() => page.props.portal === 'platform');
const isHospital = computed(() => page.props.portal === 'hospital');

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="care-shell patient-shell grid min-h-svh text-slate-950 lg:grid-cols-[1.05fr_0.95fr]"
        :class="isPlatform ? 'bg-[#eef3f7]' : 'bg-slate-50'"
        :style="isPlatform
            ? { '--background': '#eef3f7', '--border': '#cbd9e5', '--foreground': '#142b42', '--input': '#b8cbdc', '--muted-foreground': '#50677b', '--primary-foreground': '#ffffff', '--primary': '#174d75', '--ring': '#174d75' }
            : { '--background': '#f4f8f6', '--border': '#d2e2dc', '--foreground': '#16352f', '--input': '#c6d8d1', '--muted-foreground': '#60766f', '--primary-foreground': '#ffffff', '--primary': '#197f6d' }"
    >
        <aside
            class="relative isolate hidden overflow-hidden border-r p-12 lg:flex lg:flex-col xl:p-16"
            :class="isPlatform ? 'border-[#17344b] bg-[#091d31] text-white' : 'border-teal-200 bg-teal-50 text-slate-950'"
        >
            <CareRibbon
                v-if="!isPlatform"
                :interactive="false"
                :scroll-responsive="false"
                class="absolute inset-0 -z-10 opacity-65 dark:opacity-20"
            />
            <Link
                :href="home()"
                class="flex w-fit items-center gap-3 rounded-md text-xl font-semibold outline-none focus-visible:ring-3 focus-visible:ring-[#197f6d]/30"
                :class="isPlatform ? 'text-white focus-visible:ring-blue-300' : 'text-slate-950'"
            >
                <AppLogoIcon class="size-11" />
                MediPath
            </Link>

            <div v-if="isPlatform" class="my-auto max-w-xl py-16">
                <h2 class="text-4xl leading-tight font-semibold tracking-[-0.03em] text-white xl:text-5xl">
                    One view across the hospital network.
                </h2>
                <p class="mt-6 max-w-lg text-lg leading-8 text-[#c1d2df]">
                    Manage hospital access and oversee platform operations from the MediPath administration workspace.
                </p>
                <div class="mt-10 space-y-6 border-t border-[#36536a] pt-8">
                    <div class="flex items-start gap-4">
                        <Building2 class="mt-0.5 size-5 shrink-0 text-[#8acbde]" aria-hidden="true" />
                        <div>
                            <p class="font-semibold text-white">Hospital network</p>
                            <p class="mt-1 text-sm leading-6 text-[#b2c7d6]">Set up tenants and their access.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <ShieldCheck class="mt-0.5 size-5 shrink-0 text-[#8acbde]" aria-hidden="true" />
                        <div>
                            <p class="font-semibold text-white">Platform oversight</p>
                            <p class="mt-1 text-sm leading-6 text-[#b2c7d6]">Review the demo operations across hospitals.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="my-auto max-w-xl py-16">
                <h2
                    class="text-4xl leading-tight font-semibold tracking-[-0.03em] text-slate-950 xl:text-5xl"
                >
                    The patient story, ready before they arrive.
                </h2>
                <p class="mt-6 text-lg leading-8 text-slate-700">
                    Open the hospital workspace to review incoming cases,
                    understand urgency, and move patients through admissions.
                </p>

                <div class="mt-10 space-y-6 border-t border-teal-200 pt-8">
                    <div class="flex items-start gap-4">
                        <ClipboardList
                            class="mt-0.5 size-5 shrink-0 text-teal-700"
                            aria-hidden="true"
                        />
                        <div>
                            <p class="font-semibold text-slate-950">
                                Structured admissions queue
                            </p>
                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Priority, history, and concern stay together.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <Users
                            class="mt-0.5 size-5 shrink-0 text-teal-700"
                            aria-hidden="true"
                        />
                        <div>
                            <p class="font-semibold text-slate-950">
                                Hospital-specific access
                            </p>
                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Each team works inside its own tenant workspace.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <p class="text-sm" :class="isPlatform ? 'text-[#a8bfd0]' : 'text-slate-500'">
                {{ isPlatform ? 'MediPath internal administration. Authorised admins only.' : 'Demonstration environment. Authorised staff only.' }}
            </p>
        </aside>

        <main
            class="relative isolate flex min-h-svh items-center justify-center overflow-hidden p-6 sm:p-10"
            :class="isPlatform ? 'bg-[#eef3f7]' : ''"
        >
            <LanguageSwitch
                class="absolute top-5 right-5 z-20 sm:top-7 sm:right-7"
            />
            <CareRibbon
                v-if="!isPlatform"
                :interactive="false"
                :scroll-responsive="false"
                class="absolute inset-0 z-0 opacity-55 lg:hidden dark:opacity-20"
            />
            <div class="relative z-10 w-full max-w-md">
                <Link
                    :href="home()"
                    class="mb-10 flex w-fit items-center gap-3 rounded-md text-lg font-semibold outline-none focus-visible:ring-3 lg:hidden"
                    :class="isPlatform ? 'text-[#123b5e] focus-visible:ring-[#174d75]/30' : 'focus-visible:ring-[#197f6d]/30'"
                >
                    <AppLogoIcon class="size-9" />
                    MediPath
                </Link>

                <div
                    class="rounded-2xl border bg-white p-7 sm:p-9"
                    :class="isPlatform ? 'border-[#cbd9e5] shadow-[0_24px_70px_-40px_rgba(18,59,94,0.35)]' : 'border-slate-200 shadow-[0_24px_70px_-40px_rgba(25,85,71,0.4)]'"
                >
                    <div class="mb-8">
                        <div :class="isPlatform || isHospital ? 'flex items-center gap-3' : ''">
                            <div
                                class="flex size-11 shrink-0 items-center justify-center rounded-xl"
                                :class="isPlatform ? 'bg-[#e7f0f7] text-[#174d75]' : isHospital ? 'bg-teal-50 text-teal-700' : 'mb-5 bg-teal-50 text-teal-700'"
                            >
                                <Network v-if="isPlatform" class="size-5" aria-hidden="true" />
                                <ShieldCheck v-else class="size-5" aria-hidden="true" />
                            </div>
                            <h1
                                class="leading-tight font-semibold tracking-tight text-slate-950"
                                :class="isPlatform || isHospital ? 'text-lg sm:text-2xl' : 'text-3xl'"
                            >
                                {{ title }}
                            </h1>
                        </div>
                        <p class="mt-3 text-sm leading-6 text-slate-500">
                            {{ description }}
                        </p>
                    </div>
                    <slot />
                </div>
            </div>
        </main>
    </div>
</template>
