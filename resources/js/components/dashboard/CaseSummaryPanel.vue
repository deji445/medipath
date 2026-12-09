<script setup lang="ts">
import {
    Activity,
    AlertTriangle,
    CheckCircle2,
    Clock3,
    MapPin,
    ShieldCheck,
    UserRound,
} from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import BodyLocationFigure from '@/components/dashboard/BodyLocationFigure.vue';
import BodyLocationDetail from '@/components/dashboard/BodyLocationDetail.vue';
import SharedPatientMap from '@/components/dashboard/SharedPatientMap.vue';
import { externalInjuryDetail, externalInjuryLocation } from '@/lib/external-injury-location';

export type Admission = {
    id: string;
    patient: {
        name: string;
        age: number | null;
        sexAtBirth: string | null;
        dateOfBirth: string | null;
        phone: string | null;
    };
    severity: 'HIGH' | 'MEDIUM' | 'LOW';
    recommendedAction: string;
    arrivalType: 'PRE_ARRIVAL' | 'WALK_IN_QR';
    status: 'RECEIVED' | 'ACKNOWLEDGED' | 'IN_TRIAGE' | 'CLOSED';
    receivedAt: string;
    acknowledgedAt: string | null;
    closedAt: string | null;
    totalOpenSeconds: number | null;
    mainConcern: string;
    bodyAreaDetailCode?: string | null;
    bodyAreaDetail?: string | null;
    symptomSummary: string;
    redFlags: unknown[];
    conditions: unknown[];
    allergies: unknown[];
    medications: unknown[];
    vitals: { manual: unknown; wearable: unknown };
    location: {
        manual: string | null;
        latitude: string | number | null;
        longitude: string | number | null;
        accuracy?: number | null;
        sharedAt?: string | null;
    };
    respondent: {
        fillingAs: string | null;
        name: string | null;
        relationship: string | null;
    };
    consentRecordedAt: string | null;
};

const props = defineProps<{ admission: Admission; processing?: boolean }>();
defineEmits<{ action: [status: 'ACKNOWLEDGED' | 'IN_TRIAGE' | 'CLOSED'] }>();
const anatomyConcern = computed(() => {
    const detail = props.admission.bodyAreaDetailCode;
    if (!detail || ['UNSURE', 'WIDESPREAD', 'CENTER'].includes(detail)) return props.admission.mainConcern;
    return `${props.admission.mainConcern} ${detail.toLowerCase()}`;
});
const injuryLocation = computed(() =>
    ['MALE', 'FEMALE'].includes(props.admission.patient.sexAtBirth?.toUpperCase() ?? '')
        ? externalInjuryLocation(anatomyConcern.value)
        : null,
);
const headOrFaceDetail = computed(() => {
    const detail = externalInjuryDetail(anatomyConcern.value);
    return detail?.area === 'Head' || detail?.area === 'Face' ? detail : null;
});

const nextAction = computed(() => {
    if (props.admission.status === 'RECEIVED')
        return { label: 'Acknowledge', status: 'ACKNOWLEDGED' as const };
    if (props.admission.status === 'ACKNOWLEDGED')
        return { label: 'Mark triage started', status: 'IN_TRIAGE' as const };
    return null;
});

const reportedCoordinates = computed(() => {
    const latitude = Number(props.admission.location.latitude);
    const longitude = Number(props.admission.location.longitude);

    if (
        props.admission.location.latitude == null ||
        props.admission.location.longitude == null ||
        !Number.isFinite(latitude) ||
        !Number.isFinite(longitude) ||
        Math.abs(latitude) > 90 ||
        Math.abs(longitude) > 180
    ) return null;

    return { latitude, longitude };
});

const locationMapUrl = computed(() => {
    if (!reportedCoordinates.value) return null;
    const { latitude, longitude } = reportedCoordinates.value;
    return `https://www.google.com/maps/search/?api=1&query=${latitude},${longitude}`;
});

function words(value: string): string {
    return value
        .toLowerCase()
        .replaceAll('_', ' ')
        .replace(/^./, (letter) => letter.toUpperCase());
}

function dateTime(value: string | null): string {
    if (!value) return 'Not recorded';
    return new Intl.DateTimeFormat('en-GB', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
}

function duration(seconds: number): string {
    const minutes = Math.floor(seconds / 60);
    const hours = Math.floor(minutes / 60);
    const days = Math.floor(hours / 24);
    if (days) return `${days}d ${hours % 24}h`;
    if (hours) return `${hours}h ${minutes % 60}m`;
    if (minutes) return `${minutes}m`;
    return `${seconds}s`;
}

function itemText(item: unknown): string {
    if (typeof item === 'string') return item;
    if (item && typeof item === 'object') {
        const entry = item as Record<string, unknown>;
        return [entry.name, entry.dose, entry.frequency]
            .filter(Boolean)
            .join(' · ');
    }
    return String(item);
}

function vitalEntries(value: unknown): Array<[string, string]> {
    if (!value || typeof value !== 'object') return [];
    return Object.entries(value as Record<string, unknown>)
        .filter(([, reading]) => reading !== null && reading !== '')
        .map(([label, reading]) => [words(label), String(reading)]);
}
</script>

<template>
    <article class="flex h-full min-h-0 flex-col bg-white text-slate-950">
        <header class="shrink-0 border-b border-slate-200 bg-white px-5 py-4">
            <div class="flex items-start justify-between gap-3 pr-8">
                <div class="min-w-0">
                    <h2 class="truncate text-base font-semibold tracking-tight">
                        {{ admission.patient.name }}
                    </h2>
                    <p class="mt-0.5 text-sm text-slate-600">
                        {{ admission.patient.age ?? 'Age unknown' }}
                        <span v-if="admission.patient.sexAtBirth"> · {{ words(admission.patient.sexAtBirth) }}</span>
                        <span v-if="admission.patient.phone"> · {{ admission.patient.phone }}</span>
                    </p>
                </div>
                <span
                    class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold"
                    :class="{
                        'bg-red-100 text-red-700':
                            admission.severity === 'HIGH',
                        'bg-amber-100 text-amber-800':
                            admission.severity === 'MEDIUM',
                        'bg-teal-50 text-teal-800':
                            admission.severity === 'LOW',
                    }"
                >
                    {{ words(admission.severity) }} priority
                </span>
            </div>
            <div class="mt-4 border-t border-slate-200 pt-4">
                <p class="text-xs font-medium text-slate-600">Main concern</p>
                <p class="mt-1 break-words text-xl leading-snug font-semibold tracking-tight text-slate-950">{{ admission.mainConcern }}</p>
                <p v-if="admission.bodyAreaDetail" class="mt-2 text-xs font-medium text-slate-700">Reported location: {{ admission.bodyAreaDetail }}</p>
            </div>
            <div class="mt-2 text-xs text-slate-600">
                <span>Received {{ dateTime(admission.receivedAt) }}</span>
            </div>
            <div v-if="admission.status !== 'CLOSED'" class="mt-4">
                <Button
                    v-if="nextAction"
                    class="w-full bg-teal-700 text-white hover:bg-teal-800"
                    :disabled="processing"
                    @click="$emit('action', nextAction.status)"
                ><Clock3 v-if="processing" class="animate-spin" />{{ processing ? 'Updating…' : nextAction.label }}</Button>
                <Button
                    v-else-if="admission.status === 'IN_TRIAGE'"
                    variant="outline"
                    class="w-full border-slate-300 text-slate-700"
                    :disabled="processing"
                    @click="$emit('action', 'CLOSED')"
                ><CheckCircle2 /> Close case</Button>
                <p v-if="admission.status === 'ACKNOWLEDGED'" class="mt-2 text-xs text-slate-600">
                    This marks the case as in triage. It does not record a clinical assessment.
                </p>
            </div>
        </header>

        <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-5 py-5">
            <div class="grid gap-4" :class="headOrFaceDetail ? 'grid-cols-[minmax(0,1fr)_150px]' : injuryLocation ? 'grid-cols-[minmax(0,1fr)_118px]' : ''">
            <section>
                <h3 class="text-xs font-semibold tracking-wide text-slate-600 uppercase">Patient summary</h3>
                <p class="mt-2 text-sm leading-6 text-slate-700">
                    {{ admission.symptomSummary }}
                </p>
                <p class="mt-2 text-xs text-slate-600">Suggested action: {{ words(admission.recommendedAction) }}</p>
            </section>
            <BodyLocationFigure
                v-if="injuryLocation && !headOrFaceDetail"
                :concern="anatomyConcern"
                :sex-at-birth="admission.patient.sexAtBirth"
                class="self-start"
            />
            <BodyLocationDetail v-if="headOrFaceDetail" :concern="anatomyConcern" inline />
            </div>

            <BodyLocationDetail v-if="injuryLocation && !headOrFaceDetail" :concern="anatomyConcern" />

            <section
                v-if="admission.redFlags.length"
                class="min-w-0 border-l border-red-500 pl-4"
            >
                <div class="flex items-center gap-2 text-red-700">
                    <AlertTriangle class="size-4" aria-hidden="true" />
                    <h3 class="text-xs font-semibold tracking-wide uppercase">
                        Deterministic red flags
                    </h3>
                </div>
                <ul class="mt-2 min-w-0 space-y-1.5 text-sm text-slate-700">
                    <li
                        v-for="flag in admission.redFlags"
                        :key="itemText(flag)"
                        class="break-words [overflow-wrap:anywhere]"
                    >
                        {{ itemText(flag) }}
                    </li>
                </ul>
            </section>

            <section
                class="grid gap-5 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2"
            >
                <div>
                    <div class="flex items-center gap-2 text-slate-500">
                        <UserRound class="size-4" aria-hidden="true" />
                        <h3
                            class="text-xs font-semibold tracking-wide uppercase"
                        >
                            Clinical history
                        </h3>
                    </div>
                    <dl class="mt-3 space-y-3 text-sm">
                        <div>
                            <dt class="text-slate-500">Conditions</dt>
                            <dd class="mt-0.5 text-slate-800">
                                {{
                                    admission.conditions.length
                                        ? admission.conditions
                                              .map(itemText)
                                              .join(', ')
                                        : 'None recorded'
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Allergies</dt>
                            <dd class="mt-0.5 text-slate-800">
                                {{
                                    admission.allergies.length
                                        ? admission.allergies
                                              .map(itemText)
                                              .join(', ')
                                        : 'None recorded'
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Medications</dt>
                            <dd class="mt-0.5 text-slate-800">
                                {{
                                    admission.medications.length
                                        ? admission.medications
                                              .map(itemText)
                                              .join(', ')
                                        : 'None recorded'
                                }}
                            </dd>
                        </div>
                    </dl>
                </div>
                <div>
                    <div class="flex items-center gap-2 text-slate-500">
                        <Activity class="size-4" aria-hidden="true" />
                        <h3
                            class="text-xs font-semibold tracking-wide uppercase"
                        >
                            Vitals
                        </h3>
                    </div>
                    <div class="mt-3 space-y-3 text-sm">
                        <div
                            v-if="vitalEntries(admission.vitals.manual).length"
                        >
                            <p class="text-xs font-medium text-slate-500">
                                Manual
                            </p>
                            <p
                                v-for="[label, reading] in vitalEntries(
                                    admission.vitals.manual,
                                )"
                                :key="label"
                                class="mt-1 flex justify-between gap-3 border-b border-slate-100 pb-1"
                            >
                                <span>{{ label }}</span
                                ><span class="font-medium">{{ reading }}</span>
                            </p>
                        </div>
                        <div
                            v-if="
                                vitalEntries(admission.vitals.wearable).length
                            "
                        >
                            <p class="text-xs font-medium text-slate-500">
                                Wearable
                            </p>
                            <p
                                v-for="[label, reading] in vitalEntries(
                                    admission.vitals.wearable,
                                )"
                                :key="label"
                                class="mt-1 flex justify-between gap-3 border-b border-slate-100 pb-1"
                            >
                                <span>{{ label }}</span
                                ><span class="font-medium">{{ reading }}</span>
                            </p>
                        </div>
                        <p
                            v-if="
                                !vitalEntries(admission.vitals.manual).length &&
                                !vitalEntries(admission.vitals.wearable).length
                            "
                            class="text-slate-600"
                        >
                            No vitals recorded.
                        </p>
                    </div>
                </div>
            </section>

            <section
                v-if="
                    admission.location.manual ||
                    reportedCoordinates ||
                    admission.respondent.fillingAs !== 'SELF'
                "
                class="grid gap-5 border-t border-slate-200 pt-5 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2"
            >
                <div v-if="admission.location.manual || reportedCoordinates">
                    <p
                        class="text-xs font-semibold tracking-wide text-slate-500 uppercase"
                    >
                        Latest shared patient location
                    </p>
                    <p v-if="admission.location.manual" class="mt-2 text-sm text-slate-800">
                        {{ admission.location.manual }}
                    </p>
                    <div v-if="reportedCoordinates" class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                        <span class="text-slate-600">{{ admission.location.manual ? 'Approximate map pin' : 'Shared location pin' }}</span>
                        <a
                            :href="locationMapUrl ?? undefined"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 font-semibold text-teal-800 underline-offset-2 hover:underline focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-teal-700"
                        ><MapPin class="size-4" aria-hidden="true" />View on map</a>
                    </div>
                    <SharedPatientMap
                        v-if="reportedCoordinates"
                        :key="admission.id"
                        class="mt-3"
                        :latitude="reportedCoordinates.latitude"
                        :longitude="reportedCoordinates.longitude"
                    />
                    <p v-if="reportedCoordinates" class="mt-2 text-xs text-slate-600">
                        <template v-if="admission.location.sharedAt">Updated {{ dateTime(admission.location.sharedAt) }}<template v-if="admission.location.accuracy"> · ±{{ Math.round(admission.location.accuracy) }} m</template>. Live updates require the patient to keep their tracking page open and location sharing on.</template>
                        <template v-else>Location shared during intake. The patient may have moved; live sharing is off.</template>
                    </p>
                </div>
                <div v-if="admission.respondent.fillingAs !== 'SELF'">
                    <p
                        class="text-xs font-semibold tracking-wide text-slate-500 uppercase"
                    >
                        Completed by
                    </p>
                    <p class="mt-2 text-sm text-slate-800">
                        {{
                            admission.respondent.name ??
                            'Companion or caregiver'
                        }}
                        <span v-if="admission.respondent.relationship">
                            · {{ admission.respondent.relationship }}</span
                        >
                    </p>
                </div>
            </section>

            <section class="border-t border-slate-200 pt-4">
                <h3 class="text-xs font-semibold tracking-wide text-slate-600 uppercase">Case timeline</h3>
                <dl class="mt-3 grid gap-2 text-xs text-slate-700">
                    <div class="flex justify-between gap-3"><dt>Received</dt><dd>{{ dateTime(admission.receivedAt) }}</dd></div>
                    <div v-if="admission.acknowledgedAt" class="flex justify-between gap-3"><dt>Acknowledged</dt><dd>{{ dateTime(admission.acknowledgedAt) }}</dd></div>
                    <div v-if="admission.closedAt" class="flex justify-between gap-3"><dt>Closed</dt><dd>{{ dateTime(admission.closedAt) }}</dd></div>
                    <div v-if="admission.totalOpenSeconds !== null" class="flex justify-between gap-3 border-t border-slate-200 pt-2 font-semibold text-slate-900"><dt>Total time open</dt><dd>{{ duration(admission.totalOpenSeconds) }}</dd></div>
                </dl>
            </section>

            <section class="border-t border-slate-200 pt-4">
                <div class="flex items-start gap-3">
                    <ShieldCheck
                        class="mt-0.5 size-4 shrink-0 text-teal-700"
                        aria-hidden="true"
                    />
                    <div>
                        <h3 class="text-sm font-medium">
                            Patient sharing consent
                        </h3>
                        <p class="mt-1 text-xs text-slate-500">
                            Recorded {{ dateTime(admission.consentRecordedAt) }}
                        </p>
                    </div>
                </div>
            </section>
        </div>

    </article>
</template>
