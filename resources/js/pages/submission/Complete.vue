<script setup lang="ts">
import { Form, Head, Link, router, usePoll } from '@inertiajs/vue3';
import {
    Ambulance,
    ArrowRight,
    Building2,
    Check,
    Clock3,
    RefreshCw,
    ShieldCheck,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    showJourney: boolean;
    transport?: { status: string; vehicle: string | null } | null;
    submission: {
        reference: string;
        receivedAt?: string | null;
        acknowledgedAt?: string | null;
        status: 'RECEIVED' | 'ACKNOWLEDGED' | 'IN_TRIAGE' | 'CLOSED';
    };
    hospital: {
        name: string;
        fullName: string;
        address?: string | null;
        isLivePartner: boolean;
        isDemoHospital: boolean;
    };
}>();

const statusLabel = computed(() => {
    if (!props.hospital.isLivePartner && !props.hospital.isDemoHospital) {
        return 'Saved in MediPath';
    }

    const actor = props.hospital.isLivePartner ? 'Hospital' : 'Demo team';
    return {
        RECEIVED: `Waiting for ${actor.toLowerCase()} acknowledgement`,
        ACKNOWLEDGED: `${actor} acknowledged your intake`,
        IN_TRIAGE: `${actor} started triage`,
        CLOSED: `${actor} closed this case`,
    }[props.submission.status];
});

const statusDescription = computed(() => {
    if (!props.hospital.isLivePartner && !props.hospital.isDemoHospital) {
        return 'This hospital is a directory listing. Your record has not been sent to it, so its acknowledgement cannot be tracked here.';
    }

    if (props.submission.status === 'RECEIVED') {
        return props.hospital.isLivePartner
            ? 'We will show the acknowledgement here when the hospital confirms receipt.'
            : 'This is a simulation. We will show an update when the demo team acknowledges it.';
    }

    return props.submission.acknowledgedAt
        ? `Acknowledged ${dateTime(props.submission.acknowledgedAt)}.`
        : 'The latest status is shown here.';
});

const canTrackAcknowledgement = computed(
    () => props.hospital.isLivePartner || props.hospital.isDemoHospital,
);
const isWaiting = computed(() => props.submission.status === 'RECEIVED');
const refreshing = ref(false);
const requestingAmbulance = ref(false);
const ambulanceLocationNote = ref('');
function requestAmbulance() {
    if (requestingAmbulance.value) return;
    requestingAmbulance.value = true;
    const submit = (coordinates: { latitude?: number; longitude?: number } = {}) => {
        router.post('/intake/submission/ambulance-request', coordinates, {
            onFinish: () => (requestingAmbulance.value = false),
        });
    };
    if (!navigator.geolocation) {
        ambulanceLocationNote.value = 'Location unavailable. The map will not guess your position.';
        submit();
        return;
    }
    navigator.geolocation.getCurrentPosition(
        (position) => submit({ latitude: position.coords.latitude, longitude: position.coords.longitude }),
        () => {
            ambulanceLocationNote.value = 'Location was not shared. The map will not guess your position.';
            submit();
        },
        { enableHighAccuracy: true, maximumAge: 0, timeout: 12000 },
    );
}
function refreshStatus() {
    router.reload({
        only: ['submission', 'hospital', 'transport'],
        onStart: () => (refreshing.value = true),
        onFinish: () => (refreshing.value = false),
    });
}

const copyFeedback = ref('');
async function copyReference() {
    try {
        await navigator.clipboard.writeText(props.submission.reference);
        copyFeedback.value = 'Reference copied';
    } catch {
        copyFeedback.value = 'Select the reference to copy it.';
    }
}

const referenceGroups = computed(() => props.submission.reference.split('-'));
const { stop } = usePoll(
    30000,
    { only: ['submission', 'hospital', 'transport'] },
    {
        autoStart:
            props.submission.status !== 'CLOSED' &&
            (props.hospital.isLivePartner || props.hospital.isDemoHospital),
    },
);

watch(
    () => props.submission.status,
    (status) => {
        if (status === 'CLOSED') stop();
    },
);

function dateTime(value?: string | null): string {
    if (!value) return 'Just now';

    return new Intl.DateTimeFormat('en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}
</script>

<template>
    <Head title="Intake status" />

    <section
        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
    >
        <div class="bg-teal-700 px-6 py-7 text-white sm:px-8">
            <div
                class="flex size-12 items-center justify-center rounded-xl bg-white/15"
                aria-hidden="true"
            >
                <Check class="size-6" />
            </div>
            <h1 class="mt-5 text-2xl font-semibold text-balance">
                <template v-if="hospital.isLivePartner">Intake sent to {{ hospital.name }}</template>
                <template v-else-if="hospital.isDemoHospital">Intake saved for {{ hospital.name }}</template>
                <template v-else>Intake saved in MediPath</template>
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-teal-50">
                <template v-if="hospital.isLivePartner">
                    The hospital admissions team can now review the patient’s
                    submitted information before arrival.
                </template>
                <template v-else-if="hospital.isDemoHospital">
                    Your intake is in the demo admissions queue. Its status will
                    update here when the demo team acknowledges it.
                </template>
                <template v-else>
                    This record is stored in MediPath for demonstration. It has
                    not been sent to the facility and does not reserve care.
                </template>
            </p>
        </div>

        <div class="p-6 sm:p-8">
            <div
                role="status"
                aria-live="polite"
                class="rounded-xl border p-5 sm:p-6"
                :class="
                    canTrackAcknowledgement && !isWaiting
                        ? 'border-teal-200 bg-teal-50'
                        : 'border-slate-200 bg-slate-50'
                "
            >
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-full"
                            :class="
                                canTrackAcknowledgement && !isWaiting
                                    ? 'bg-teal-100 text-teal-800'
                                    : 'bg-white text-slate-700'
                            "
                        >
                            <Clock3 v-if="isWaiting" class="size-5" aria-hidden="true" />
                            <Check v-else class="size-5" aria-hidden="true" />
                        </span>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Current status
                            </p>
                            <h2 class="mt-1 text-lg font-semibold leading-snug text-slate-950">
                                {{ statusLabel }}
                            </h2>
                            <p class="mt-1 max-w-xl text-sm leading-6 text-slate-700">
                                {{ statusDescription }}
                            </p>
                        </div>
                    </div>
                    <Button
                        v-if="canTrackAcknowledgement"
                        type="button"
                        variant="outline"
                        class="shrink-0 self-start"
                        :disabled="refreshing"
                        @click="refreshStatus"
                    >
                        <RefreshCw class="size-4" :class="{ 'animate-spin': refreshing }" aria-hidden="true" />
                        {{ refreshing ? 'Checking…' : 'Check status' }}
                    </Button>
                </div>
                <p v-if="canTrackAcknowledgement && isWaiting" class="mt-3 text-xs text-slate-600 sm:ml-[3.25rem]">
                    Updates automatically every 30 seconds.
                </p>
            </div>

            <div class="mt-7 grid gap-5 sm:grid-cols-2">
                <div class="flex gap-3">
                    <Building2
                        class="mt-0.5 size-5 shrink-0 text-teal-700"
                        aria-hidden="true"
                    />
                    <div>
                        <p class="text-xs font-medium text-slate-500">
                            Destination
                        </p>
                        <p class="mt-1 font-semibold text-slate-950">
                            {{ hospital.fullName }}
                        </p>
                        <p
                            v-if="hospital.address"
                            class="mt-1 text-sm text-slate-600"
                        >
                            {{ hospital.address }}
                        </p>
                    </div>
                </div>
                <div class="flex gap-3">
                    <Clock3
                        class="mt-0.5 size-5 shrink-0 text-teal-700"
                        aria-hidden="true"
                    />
                    <div>
                        <p class="text-xs font-medium text-slate-500">
                            Received
                        </p>
                        <p class="mt-1 font-semibold text-slate-950">
                            {{ dateTime(submission.receivedAt) }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="mt-7 rounded-xl bg-slate-50 p-5">
                <p class="text-xs font-medium text-slate-500">
                    Submission reference
                </p>
                <p
                    class="mt-2 flex flex-wrap font-mono text-xs font-semibold tabular-nums sm:text-sm"
                >
                    <span
                        v-for="(group, index) in referenceGroups"
                        :key="`${group}-${index}`"
                        class="whitespace-nowrap"
                    >
                        {{ group
                        }}{{ index < referenceGroups.length - 1 ? '-' : '' }}
                    </span>
                </p>
                <p class="mt-2 text-xs leading-5 text-slate-500">
                    To check later, choose “Track an intake” on the home page and enter this reference with your verified phone number.
                </p>
                <button
                    type="button"
                    class="mt-2 min-h-11 rounded-md px-2 text-sm font-semibold text-teal-800 underline underline-offset-4"
                    @click="copyReference"
                >
                    Copy reference
                </button>
                <span role="status" class="ml-2 text-xs text-slate-600">{{
                    copyFeedback
                }}</span>
            </div>

            <div
                class="mt-7 flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-950"
            >
                <ShieldCheck
                    class="mt-0.5 size-5 shrink-0"
                    aria-hidden="true"
                />
                <p class="text-sm leading-6">
                    <template v-if="hospital.isLivePartner">
                        Sending this intake does not confirm an appointment or
                        replace emergency care.
                    </template>
                    <template v-else>
                        This directory selection does not contact the facility
                        or confirm an appointment.
                    </template>
                    If symptoms become severe, seek urgent professional help
                    immediately.
                </p>
            </div>

            <section
                v-if="showJourney"
                class="mt-7 border-t border-slate-200 pt-7"
            >
                <div class="flex items-start gap-4">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-800"
                    >
                        <Ambulance class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold text-slate-950">
                                Request an ambulance
                            </h2>
                            <span
                                class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600"
                                >Simulation</span
                            >
                        </div>
                        <p
                            class="mt-2 max-w-2xl text-sm leading-6 text-slate-600"
                        >
                            Create a prototype request and follow its simulated
                            journey from {{ hospital.name }}. No real ambulance
                            is contacted.
                        </p>
                    </div>
                </div>
            </section>

            <nav
                aria-label="Next actions"
                class="mt-7 flex flex-col gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:flex-wrap"
            >
                  <div
                    v-if="showJourney && !transport"
                    class="w-full sm:w-auto"
                >
                    <Button
                          type="button"
                        size="lg"
                        class="w-full sm:w-auto"
                          :disabled="requestingAmbulance"
                          @click="requestAmbulance"
                    >
                        <Ambulance class="size-4" aria-hidden="true" />
                        {{ requestingAmbulance ? 'Checking location…' : 'Request ambulance' }}
                        <ArrowRight
                              v-if="!requestingAmbulance"
                            class="size-4"
                            aria-hidden="true"
                        />
                    </Button>
                      <p v-if="ambulanceLocationNote" class="mt-2 text-sm text-slate-600" role="status">{{ ambulanceLocationNote }}</p>
                  </div>
                <Button v-if="showJourney && transport" as-child size="lg"
                    ><Link href="/intake/submission/ambulance-demo"
                        >Track ambulance</Link
                    ></Button
                >
                <Button
                    as-child
                    variant="outline"
                    size="lg"
                    class="w-full sm:w-auto"
                >
                    <Link href="/intake?restart=1">Start another intake</Link>
                </Button>
                <Button
                    as-child
                    variant="outline"
                    size="lg"
                    class="w-full sm:w-auto"
                >
                    <Link href="/">Return to MediPath home</Link>
                </Button>
            </nav>
        </div>
    </section>
</template>
