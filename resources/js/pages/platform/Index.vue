<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowUpRight,
    Building2,
    ChevronDown,
    CirclePlus,
    Network,
    Search,
    Users,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Hospital = {
    id: string;
    name: string;
    slug: string;
    brandName: string | null;
    brandColor: string | null;
    address: string | null;
    capability: 'ER_CAPABLE' | 'CLINIC_ONLY';
    routingMode: 'AUTO' | 'MANUAL';
    acceptingSubmissions: boolean;
    isActive: boolean;
    isLivePartner: boolean;
    staffCount: number;
    submissionCount: number;
};

const props = defineProps<{
    hospitals: Hospital[];
    counts: {
        hospitals: number;
        active: number;
        accepting: number;
        staff: number;
    };
    actor: { name: string };
    detail?: boolean;
    staffAccessNotice?: boolean;
    needsInitialAdmin?: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Platform hospitals', href: '/platform' }],
    },
});

const selected = computed(() => props.detail ? props.hospitals[0] ?? null : null);
const createOpen = ref(false);
const switchingToHospital = ref(false);
const hospitalSearch = ref('');
const advancedDetails = ref<HTMLDetailsElement | null>(null);
const selectedDisplayName = computed(
    () => selected.value?.brandName || selected.value?.name || '',
);
const markerColors = ['#286D62', '#315D78', '#76573D', '#695981', '#5D6D32', '#8A4D5B'];
const filteredHospitals = computed(() => {
    const query = hospitalSearch.value.trim().toLocaleLowerCase();
    if (!query) return props.hospitals;

    return props.hospitals.filter((hospital) =>
        [hospital.name, hospital.brandName, hospital.address, capabilityLabel(hospital.capability)]
            .filter(Boolean)
            .join(' ')
            .toLocaleLowerCase()
            .includes(query),
    );
});

function markerColor(hospital: Hospital): string {
    let hash = 2166136261;
    for (const character of hospital.id) {
        hash ^= character.charCodeAt(0);
        hash = Math.imul(hash, 16777619);
    }

    return markerColors[(hash >>> 0) % markerColors.length];
}

function markerInitials(hospital: Hospital): string {
    return (hospital.brandName || hospital.name)
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word.charAt(0).toUpperCase())
        .join('');
}

const createForm = useForm({
    name: '',
    slug: '',
    brand_name: '',
    brand_color: '#0F766E',
    address: '',
    capability: 'ER_CAPABLE' as Hospital['capability'],
    routing_mode: 'AUTO' as Hospital['routingMode'],
    admin_first_name: '',
    admin_last_name: '',
    admin_email: '',
    admin_password: '',
    admin_password_confirmation: '',
});
const initialAdminForm = useForm({
    first_name: '',
    last_name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const editForm = useForm({
    name: '',
    slug: '',
    brand_name: '',
    brand_color: '',
    address: '',
    capability: 'ER_CAPABLE' as Hospital['capability'],
    routing_mode: 'AUTO' as Hospital['routingMode'],
    accepting_submissions: true,
    is_active: true,
});
const brandColorPreview = computed(() =>
    /^#[0-9a-f]{6}$/i.test(editForm.brand_color)
        ? editForm.brand_color
        : '#0F766E',
);

function loadSelected(hospital: Hospital | null): void {
    if (!hospital) return;
    editForm.defaults({
        name: hospital.name,
        slug: hospital.slug,
        brand_name: hospital.brandName ?? '',
        brand_color: hospital.brandColor ?? '#0F766E',
        address: hospital.address ?? '',
        capability: hospital.capability,
        routing_mode: hospital.routingMode,
        accepting_submissions: hospital.acceptingSubmissions,
        is_active: hospital.isActive,
    });
    editForm.reset();
    editForm.clearErrors();
}

watch(selected, loadSelected, { immediate: true });

function createHospital(): void {
    createForm.post('/platform/hospitals', {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            createOpen.value = false;
        },
    });
}

function createInitialAdmin(): void {
    if (!selected.value) return;
    initialAdminForm.post(`/platform/hospitals/${selected.value.id}/initial-admin`, {
        preserveScroll: true,
        onSuccess: () => initialAdminForm.reset(),
    });
}

function updateHospital(): void {
    if (!selected.value) return;
    editForm.patch(`/platform/hospitals/${selected.value.id}`, {
        preserveScroll: true,
        onError: (errors) => {
            if (errors.slug || errors.brand_color) {
                advancedDetails.value?.setAttribute('open', '');
            }
        },
    });
}

function discardChanges(): void {
    editForm.reset();
    editForm.clearErrors();
}

function switchToHospital(): void {
    if (!selected.value || switchingToHospital.value) return;
    if (editForm.isDirty && !window.confirm('You have unsaved changes. Leave this page and open the hospital staff login?')) return;

    switchingToHospital.value = true;
    router.post(`/logout?portal=hospital&hospital=${encodeURIComponent(selected.value.slug)}`, {}, {
        onFinish: () => { switchingToHospital.value = false; },
    });
}

function capabilityLabel(value: Hospital['capability']): string {
    return value === 'ER_CAPABLE' ? 'Emergency capable' : 'Clinic only';
}
</script>

<template>
    <Head :title="detail ? selectedDisplayName : 'Platform hospitals'" />
    <main class="min-h-full bg-slate-50 px-5 py-7 text-slate-950 sm:px-8">
        <div class="mx-auto max-w-[1320px]">
            <Link
                v-if="detail"
                href="/platform"
                class="mb-6 inline-flex items-center gap-2 text-sm font-semibold text-teal-800 underline-offset-4 hover:underline focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-teal-700"
            ><ArrowLeft class="size-4" aria-hidden="true" /> All hospitals</Link>
            <header
                class="flex flex-col gap-4 border-b border-slate-200 pb-7 sm:flex-row sm:items-end sm:justify-between"
            >
                <div>
                    <h1 class="text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">
                        {{ detail ? selectedDisplayName : 'Hospital network' }}
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ detail ? 'Hospital settings and operating status' : `Manage hospital tenants and access · ${actor.name}` }}
                    </p>
                </div>
                <Link
                    v-if="detail && selected"
                    :href="`/platform/hospitals/${selected.id}/staff`"
                    class="inline-flex h-10 w-fit items-center justify-center gap-2 rounded-lg bg-teal-700 px-4 text-sm font-semibold text-white hover:bg-teal-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                ><Users class="size-4" aria-hidden="true" /> Manage staff</Link>
                <Button
                    v-if="!detail"
                    class="w-full bg-teal-700 text-white hover:bg-teal-800 sm:w-auto"
                    @click="createOpen = !createOpen"
                >
                    <CirclePlus />
                    {{
                        createOpen ? 'Close new hospital form' : 'Add hospital'
                    }}
                </Button>
            </header>

            <section v-if="detail && selected && staffAccessNotice" class="mt-7 rounded-xl border border-sky-200 bg-sky-50 p-5 text-sm leading-6 text-slate-800" role="status">
                <h2 class="font-semibold text-slate-950">Hospital staff use a separate sign-in</h2>
                <p class="mt-1">You are signed in as a MediPath platform admin. {{ needsInitialAdmin ? 'Create this hospital’s first demo administrator below.' : 'Use a hospital staff account.' }} The staff login link below signs you out of this workspace and opens this hospital’s sign-in.</p>
            </section>

            <section
                v-if="!detail"
                aria-label="Platform summary"
                class="mt-8 grid overflow-hidden rounded-2xl bg-[#173e35] text-white shadow-[0_12px_28px_-18px_rgba(19,57,49,0.65)] sm:grid-cols-2 lg:grid-cols-4"
            >
                <p class="flex flex-col gap-2 border-b border-white/15 px-6 py-5 sm:border-r lg:border-b-0">
                    <span class="text-sm font-medium text-[#cbe5da]">Hospitals</span>
                    <strong class="text-3xl font-semibold tracking-tight tabular-nums">{{
                        counts.hospitals
                    }}</strong>
                </p>
                <p class="flex flex-col gap-2 border-b border-white/15 px-6 py-5 sm:border-b lg:border-r lg:border-b-0">
                    <span class="text-sm font-medium text-[#cbe5da]">Active tenants</span>
                    <strong class="text-3xl font-semibold tracking-tight tabular-nums">{{
                        counts.active
                    }}</strong>
                </p>
                <p class="flex flex-col gap-2 border-b border-white/15 px-6 py-5 sm:border-r sm:border-b-0 lg:border-r">
                    <span class="text-sm font-medium text-[#cbe5da]">Accepting intake</span>
                    <strong class="text-3xl font-semibold tracking-tight tabular-nums">{{
                        counts.accepting
                    }}</strong>
                </p>
                <p class="flex flex-col gap-2 px-6 py-5">
                    <span class="text-sm font-medium text-[#cbe5da]">Staff accounts</span>
                    <strong class="text-3xl font-semibold tracking-tight tabular-nums">{{
                        counts.staff
                    }}</strong>
                </p>
            </section>

            <form
                v-if="createOpen && !detail"
                class="mt-6 border border-teal-200 bg-white"
                @submit.prevent="createHospital"
            >
                <div
                    class="flex items-start gap-3 border-b border-slate-200 p-5 sm:p-6"
                >
                    <Building2
                        class="mt-0.5 size-5 text-teal-700"
                        aria-hidden="true"
                    />
                    <div>
                        <h2 class="font-semibold">Create a hospital tenant</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">
                            The hospital and its first administrator are created
                            together so the tenant is never left unmanaged.
                        </p>
                    </div>
                </div>
                <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-2">
                    <fieldset class="grid gap-4">
                        <legend class="mb-1 font-semibold">
                            Hospital details
                        </legend>
                        <div>
                            <Label for="new-name">Registered name</Label
                            ><Input
                                id="new-name"
                                v-model="createForm.name"
                                class="mt-2"
                            /><InputError
                                class="mt-1"
                                :message="createForm.errors.name"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <Label for="new-brand">Display name</Label
                                ><Input
                                    id="new-brand"
                                    v-model="createForm.brand_name"
                                    class="mt-2"
                                /><InputError
                                    class="mt-1"
                                    :message="createForm.errors.brand_name"
                                />
                            </div>
                            <div>
                                <Label for="new-slug">URL slug</Label
                                ><Input
                                    id="new-slug"
                                    v-model="createForm.slug"
                                    class="mt-2"
                                    placeholder="hospital-name"
                                /><InputError
                                    class="mt-1"
                                    :message="createForm.errors.slug"
                                />
                            </div>
                        </div>
                        <div>
                            <Label for="new-address">Address</Label
                            ><Input
                                id="new-address"
                                v-model="createForm.address"
                                class="mt-2"
                            /><InputError
                                class="mt-1"
                                :message="createForm.errors.address"
                            />
                        </div>
                        <div>
                            <Label for="new-colour">Brand colour</Label
                            ><Input
                                id="new-colour"
                                v-model="createForm.brand_color"
                                class="mt-2 font-mono uppercase"
                            /><InputError
                                class="mt-1"
                                :message="createForm.errors.brand_color"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <Label for="new-capability">Capability</Label
                                ><select
                                    id="new-capability"
                                    v-model="createForm.capability"
                                    class="mt-2 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm"
                                >
                                    <option value="ER_CAPABLE">
                                        Emergency capable
                                    </option>
                                    <option value="CLINIC_ONLY">
                                        Clinic only
                                    </option>
                                </select>
                                <InputError
                                    class="mt-1"
                                    :message="createForm.errors.capability"
                                />
                            </div>
                            <div>
                                <Label for="new-routing">Routing</Label
                                ><select
                                    id="new-routing"
                                    v-model="createForm.routing_mode"
                                    class="mt-2 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm"
                                >
                                    <option value="AUTO">Automatic</option>
                                    <option value="MANUAL">Manual</option>
                                </select>
                                <InputError
                                    class="mt-1"
                                    :message="createForm.errors.routing_mode"
                                />
                            </div>
                        </div>
                    </fieldset>
                    <fieldset
                        class="grid gap-4 border-t border-slate-200 pt-6 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-6"
                    >
                        <legend class="mb-1 font-semibold">
                            Initial hospital administrator
                        </legend>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <Label for="admin-first">First name</Label
                                ><Input
                                    id="admin-first"
                                    v-model="createForm.admin_first_name"
                                    class="mt-2"
                                /><InputError
                                    class="mt-1"
                                    :message="
                                        createForm.errors.admin_first_name
                                    "
                                />
                            </div>
                            <div>
                                <Label for="admin-last">Last name</Label
                                ><Input
                                    id="admin-last"
                                    v-model="createForm.admin_last_name"
                                    class="mt-2"
                                /><InputError
                                    class="mt-1"
                                    :message="createForm.errors.admin_last_name"
                                />
                            </div>
                        </div>
                        <div>
                            <Label for="admin-email">Email</Label
                            ><Input
                                id="admin-email"
                                v-model="createForm.admin_email"
                                type="email"
                                class="mt-2"
                            /><InputError
                                class="mt-1"
                                :message="createForm.errors.admin_email"
                            />
                        </div>
                        <div>
                            <Label for="admin-password"
                                >Temporary password</Label
                            ><Input
                                id="admin-password"
                                v-model="createForm.admin_password"
                                type="password"
                                class="mt-2"
                            /><InputError
                                class="mt-1"
                                :message="createForm.errors.admin_password"
                            />
                        </div>
                        <div>
                            <Label for="admin-password-confirmation"
                                >Confirm password</Label
                            ><Input
                                id="admin-password-confirmation"
                                v-model="createForm.admin_password_confirmation"
                                type="password"
                                class="mt-2"
                            />
                        </div>
                    </fieldset>
                </div>
                <div
                    class="flex justify-end border-t border-slate-200 bg-slate-50 px-5 py-4 sm:px-6"
                >
                    <Button
                        class="bg-teal-700 text-white hover:bg-teal-800"
                        :disabled="createForm.processing"
                        >{{
                            createForm.processing
                                ? 'Creating…'
                                : 'Create hospital and administrator'
                        }}</Button
                    >
                </div>
            </form>

            <section v-if="detail && selected && needsInitialAdmin" class="mt-8 rounded-2xl border border-teal-200 bg-white p-5 sm:p-7">
                <div class="flex items-start gap-3">
                    <Users class="mt-0.5 size-5 shrink-0 text-teal-800" aria-hidden="true" />
                    <div>
                        <h2 class="text-lg font-semibold text-slate-950">{{ selected.isLivePartner ? 'Give this hospital access' : 'Set up a demo hospital workspace' }}</h2>
                        <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">Create its first administrator. They can sign in to a separate admissions dashboard and add their own staff. {{ selected.isLivePartner ? '' : 'This prototype does not connect to the real hospital.' }}</p>
                    </div>
                </div>
                <form class="mt-6 grid gap-4 sm:grid-cols-2" @submit.prevent="createInitialAdmin">
                    <div><Label for="initial-admin-first">First name</Label><Input id="initial-admin-first" v-model="initialAdminForm.first_name" class="mt-2" autocomplete="given-name" required /><InputError class="mt-1" :message="initialAdminForm.errors.first_name" /></div>
                    <div><Label for="initial-admin-last">Last name</Label><Input id="initial-admin-last" v-model="initialAdminForm.last_name" class="mt-2" autocomplete="family-name" required /><InputError class="mt-1" :message="initialAdminForm.errors.last_name" /></div>
                    <div class="sm:col-span-2"><Label for="initial-admin-email">Work email</Label><Input id="initial-admin-email" v-model="initialAdminForm.email" class="mt-2" type="email" autocomplete="off" required /><InputError class="mt-1" :message="initialAdminForm.errors.email" /></div>
                    <div><Label for="initial-admin-password">Password</Label><Input id="initial-admin-password" v-model="initialAdminForm.password" class="mt-2" type="password" autocomplete="new-password" minlength="12" required /><InputError class="mt-1" :message="initialAdminForm.errors.password" /></div>
                    <div><Label for="initial-admin-confirm">Confirm password</Label><Input id="initial-admin-confirm" v-model="initialAdminForm.password_confirmation" class="mt-2" type="password" autocomplete="new-password" minlength="12" required /></div>
                    <div class="sm:col-span-2"><Button type="submit" class="bg-teal-700 text-white hover:bg-teal-800" :disabled="initialAdminForm.processing">{{ initialAdminForm.processing ? 'Creating…' : 'Create hospital admin' }}</Button></div>
                </form>
            </section>

            <div
                class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_10px_28px_-24px_rgba(15,23,42,0.45)]"
            >
                <section
                    v-if="!detail"
                >
                    <div
                        class="flex flex-col gap-4 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-center gap-3">
                            <Network class="size-5 shrink-0 text-teal-700" aria-hidden="true" />
                            <div>
                                <h2 class="font-semibold">Registered hospitals</h2>
                                <p class="text-sm text-slate-600">Open a hospital to review its settings and activity.</p>
                            </div>
                        </div>
                        <p v-if="hospitals.length" class="text-sm tabular-nums text-slate-600" aria-live="polite">
                            {{ filteredHospitals.length }} of {{ hospitals.length }} shown
                        </p>
                    </div>
                    <div v-if="hospitals.length" class="border-b border-slate-200 bg-slate-50/70 px-5 py-4">
                        <div class="relative max-w-md">
                            <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                            <label for="hospital-search" class="sr-only">Search hospitals</label>
                            <input
                                id="hospital-search"
                                v-model="hospitalSearch"
                                type="text"
                                role="searchbox"
                                autocomplete="off"
                                placeholder="Search hospitals or locations"
                                class="h-11 w-full rounded-lg border border-slate-300 bg-white pr-11 pl-10 text-sm text-slate-950 placeholder:text-slate-500 focus-visible:border-teal-700 focus-visible:ring-3 focus-visible:ring-teal-700/20 focus-visible:outline-none"
                            />
                            <button
                                v-if="hospitalSearch"
                                type="button"
                                aria-label="Clear hospital search"
                                class="absolute top-1/2 right-2 flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-slate-600 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-teal-700"
                                @click="hospitalSearch = ''"
                            ><X class="size-4" aria-hidden="true" /></button>
                        </div>
                    </div>
                    <div
                        v-if="filteredHospitals.length"
                        class="divide-y divide-slate-200"
                    >
                        <Link
                            v-for="hospital in filteredHospitals"
                            :key="hospital.id"
                            :href="`/platform/hospitals/${hospital.id}`"
                            class="group flex w-full items-start gap-4 px-5 py-5 text-left transition hover:bg-teal-50/60 focus-visible:bg-teal-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-teal-700 sm:items-center"
                        >
                            <span
                                class="flex size-12 shrink-0 items-center justify-center rounded-xl text-sm font-bold tracking-wide text-white"
                                :style="{ backgroundColor: markerColor(hospital) }"
                                aria-hidden="true"
                            >{{ markerInitials(hospital) }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <span class="font-semibold text-slate-950">{{ hospital.brandName || hospital.name }}</span>
                                    <span v-if="!hospital.isActive" class="text-xs font-semibold text-red-700">Inactive</span>
                                    <span v-else-if="!hospital.acceptingSubmissions" class="text-xs font-semibold text-amber-700">Paused</span>
                                </span>
                                <span class="mt-1 block text-sm text-slate-600">{{ capabilityLabel(hospital.capability) }} · {{ hospital.routingMode === 'AUTO' ? 'Automatic routing' : 'Manual routing' }}</span>
                                <span v-if="hospital.address" class="mt-1 block truncate text-xs text-slate-500">{{ hospital.address }}</span>
                            </span>
                            <span class="hidden shrink-0 text-right text-xs leading-5 text-slate-600 sm:block">
                                <span class="block">{{ hospital.staffCount }} staff</span>
                                <span class="block">{{ hospital.submissionCount }} submissions</span>
                            </span>
                            <ArrowUpRight class="mt-1 size-4 shrink-0 text-teal-700 transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5 sm:mt-0" aria-hidden="true" />
                        </Link>
                    </div>
                    <div v-else-if="hospitals.length" class="p-10 text-center">
                        <p class="font-semibold text-slate-950">No matching hospitals</p>
                        <p class="mt-1 text-sm text-slate-600">Try another name or location.</p>
                        <button type="button" class="mt-4 text-sm font-semibold text-teal-800 underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-teal-700" @click="hospitalSearch = ''">Clear search</button>
                    </div>
                    <div v-else class="p-10 text-center text-sm text-slate-600">
                        No hospitals have been registered.
                    </div>
                </section>

                <form
                    v-if="detail && selected"
                    id="selected-hospital-editor"
                    class="flex min-w-0 flex-col"
                    @submit.prevent="updateHospital"
                >
                    <div class="flex flex-col gap-5 border-b border-slate-200 bg-[#f4faf7] p-5 sm:p-7">
                        <div class="flex items-start gap-3">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl text-sm font-bold text-white" :style="{ backgroundColor: markerColor(selected) }" aria-hidden="true">
                                {{ markerInitials(selected) }}
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-xl font-semibold text-slate-950">{{ selectedDisplayName }}</h2>
                                <p class="mt-1 text-sm text-slate-600">{{ selected.name }} · /{{ selected.slug }}</p>
                            </div>
                        </div>
                        <div class="grid gap-3 text-sm sm:grid-cols-3">
                            <p><strong class="block text-xl tabular-nums text-slate-950">{{ selected.staffCount }}</strong><span class="text-slate-600">Staff accounts</span></p>
                            <p><strong class="block text-xl tabular-nums text-slate-950">{{ selected.submissionCount }}</strong><span class="text-slate-600">Intake records</span></p>
                            <p><strong class="block text-sm font-semibold text-slate-950">{{ selected.isActive ? 'Active' : 'Inactive' }}</strong><span class="text-slate-600">Tenant status</span></p>
                        </div>
                        <div class="text-sm leading-6 text-slate-700">
                            <p class="font-medium text-slate-950">Hospital staff login</p>
                            <a
                                :href="`https://medipath-production-gmjanf.laravel.cloud/hospitals/${selected.slug}`"
                                class="inline-flex max-w-full items-center gap-1 font-semibold text-teal-800 underline underline-offset-4 hover:text-teal-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                                @click.prevent="switchToHospital"
                            >
                                <span class="min-w-0 break-all">{{ `https://medipath-production-gmjanf.laravel.cloud/hospitals/${selected.slug}` }}</span>
                                <ArrowUpRight class="size-4 shrink-0" aria-hidden="true" />
                            </a>
                            <p class="mt-1 text-slate-600">Selecting this link signs you out of platform admin and opens this hospital’s staff login.</p>
                        </div>
                    </div>
                    <div class="flex-1">
                        <fieldset
                            class="grid gap-5 border-b border-slate-200 p-5 sm:grid-cols-2 sm:p-6"
                        >
                            <legend class="sr-only">Hospital identity</legend>
                            <div class="sm:col-span-2">
                                <h3 class="font-semibold text-slate-950">
                                    Hospital identity
                                </h3>
                                <p
                                    class="mt-1 text-sm leading-6 text-slate-600"
                                >
                                    The details staff and patients use to
                                    recognise this hospital.
                                </p>
                            </div>
                            <div>
                                <Label for="edit-name">Registered name</Label
                                ><Input
                                    id="edit-name"
                                    v-model="editForm.name"
                                    class="mt-2"
                                /><InputError
                                    class="mt-1"
                                    :message="editForm.errors.name"
                                />
                            </div>
                            <div>
                                <Label for="edit-brand">Display name</Label
                                ><Input
                                    id="edit-brand"
                                    v-model="editForm.brand_name"
                                    class="mt-2"
                                /><InputError
                                    class="mt-1"
                                    :message="editForm.errors.brand_name"
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <Label for="edit-address">Address</Label
                                ><Input
                                    id="edit-address"
                                    v-model="editForm.address"
                                    class="mt-2"
                                /><InputError
                                    class="mt-1"
                                    :message="editForm.errors.address"
                                />
                            </div>

                            <details
                                ref="advancedDetails"
                                class="group sm:col-span-2"
                            >
                                <summary
                                    class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 rounded-md border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-800 outline-none hover:bg-slate-50 focus-visible:ring-3 focus-visible:ring-teal-700/20 [&::-webkit-details-marker]:hidden"
                                >
                                    Brand and URL
                                    <ChevronDown
                                        class="size-4 transition-transform group-open:rotate-180"
                                        aria-hidden="true"
                                    />
                                </summary>
                                <div
                                    class="mt-4 grid gap-5 border-b border-slate-200 pb-1 sm:grid-cols-2"
                                >
                                    <div>
                                        <Label for="edit-slug">URL slug</Label
                                        ><Input
                                            id="edit-slug"
                                            v-model="editForm.slug"
                                            class="mt-2"
                                        /><InputError
                                            class="mt-1"
                                            :message="editForm.errors.slug"
                                        />
                                    </div>
                                    <div>
                                        <Label for="edit-colour"
                                            >Brand colour</Label
                                        >
                                        <div
                                            class="mt-2 flex items-center gap-3"
                                        >
                                            <span
                                                class="size-9 shrink-0 rounded-md border border-slate-300"
                                                :style="{
                                                    backgroundColor:
                                                        brandColorPreview,
                                                }"
                                                aria-hidden="true"
                                            />
                                            <Input
                                                id="edit-colour"
                                                v-model="editForm.brand_color"
                                                class="uppercase"
                                            />
                                        </div>
                                        <InputError
                                            class="mt-1"
                                            :message="
                                                editForm.errors.brand_color
                                            "
                                        />
                                    </div>
                                </div>
                            </details>
                        </fieldset>

                        <fieldset class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                            <legend class="sr-only">Care and access</legend>
                            <div class="sm:col-span-2">
                                <h3 class="font-semibold text-slate-950">
                                    Care and access
                                </h3>
                                <p
                                    class="mt-1 text-sm leading-6 text-slate-600"
                                >
                                    Control patient routing and whether the
                                    hospital workspace can be used.
                                </p>
                            </div>
                            <div>
                                <Label for="edit-capability">Capability</Label
                                ><select
                                    id="edit-capability"
                                    v-model="editForm.capability"
                                    class="mt-2 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm"
                                >
                                    <option value="ER_CAPABLE">
                                        Emergency capable
                                    </option>
                                    <option value="CLINIC_ONLY">
                                        Clinic only
                                    </option>
                                </select>
                                <InputError
                                    class="mt-1"
                                    :message="editForm.errors.capability"
                                />
                            </div>
                            <div>
                                <Label for="edit-routing">Routing mode</Label
                                ><select
                                    id="edit-routing"
                                    v-model="editForm.routing_mode"
                                    class="mt-2 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm"
                                >
                                    <option value="AUTO">Automatic</option>
                                    <option value="MANUAL">Manual</option>
                                </select>
                                <InputError
                                    class="mt-1"
                                    :message="editForm.errors.routing_mode"
                                />
                            </div>
                            <div>
                                <label
                                    class="flex min-h-24 items-start gap-3 rounded-md border border-slate-200 bg-slate-50 p-4"
                                    ><input
                                        v-model="editForm.accepting_submissions"
                                        type="checkbox"
                                        class="mt-0.5 size-5 accent-teal-700"
                                    /><span
                                        ><span
                                            class="block text-sm font-semibold"
                                            >Accepting submissions</span
                                        ><span
                                            class="mt-1 block text-xs leading-5 text-slate-600"
                                            >Available to eligible
                                            patients.</span
                                        ></span
                                    ></label
                                ><InputError
                                    class="mt-1"
                                    :message="
                                        editForm.errors.accepting_submissions
                                    "
                                />
                            </div>
                            <div>
                                <label
                                    class="flex min-h-24 items-start gap-3 rounded-md border border-slate-200 bg-slate-50 p-4"
                                    ><input
                                        v-model="editForm.is_active"
                                        type="checkbox"
                                        class="mt-0.5 size-5 accent-teal-700"
                                    /><span
                                        ><span
                                            class="block text-sm font-semibold"
                                            >Tenant active</span
                                        ><span
                                            class="mt-1 block text-xs leading-5 text-slate-600"
                                            >Allows staff access and
                                            routing.</span
                                        ></span
                                    ></label
                                ><InputError
                                    class="mt-1"
                                    :message="editForm.errors.is_active"
                                />
                            </div>
                        </fieldset>
                    </div>

                    <footer
                        class="sticky bottom-0 z-10 flex flex-col gap-3 border-t border-slate-200 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
                    >
                        <div class="min-w-0 text-sm" aria-live="polite">
                            <p class="truncate font-semibold text-slate-900">
                                {{ selectedDisplayName }}
                            </p>
                            <p
                                :class="
                                    editForm.recentlySuccessful
                                        ? 'text-emerald-700'
                                        : editForm.isDirty
                                          ? 'text-amber-800'
                                          : 'text-slate-500'
                                "
                            >
                                {{
                                    editForm.recentlySuccessful
                                        ? 'Changes saved.'
                                        : editForm.isDirty
                                          ? 'Unsaved changes'
                                          : 'No unsaved changes'
                                }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2 sm:justify-end">
                            <Button
                                v-if="editForm.isDirty"
                                type="button"
                                variant="outline"
                                @click="discardChanges"
                            >
                                Discard
                            </Button>
                            <Button
                                class="bg-teal-700 text-white hover:bg-teal-800"
                                :disabled="
                                    editForm.processing || !editForm.isDirty
                                "
                                >{{
                                    editForm.processing
                                        ? 'Saving…'
                                        : 'Save changes'
                                }}</Button
                            >
                        </div>
                    </footer>
                </form>
                <div
                    v-else-if="detail"
                    class="flex items-center justify-center p-10 text-center text-sm text-slate-600"
                >
                    <div>
                        <Users class="mx-auto size-6 text-teal-700" />
                        <p class="mt-3">
                            Create a hospital to begin platform governance.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </main>
</template>
