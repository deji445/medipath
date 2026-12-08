<script setup lang="ts">
import { computed } from 'vue';
import { externalInjuryLocation } from '@/lib/external-injury-location';

const props = defineProps<{ concern: string; sexAtBirth: string | null }>();
const location = computed(() => externalInjuryLocation(props.concern));
const outline = computed(() => props.sexAtBirth?.toUpperCase() === 'FEMALE' ? 'female' : props.sexAtBirth?.toUpperCase() === 'MALE' ? 'male' : 'unspecified');
</script>

<template>
    <figure v-if="location && outline !== 'unspecified'" class="m-0 border-l border-slate-200 pl-3 text-center">
        <svg viewBox="0 0 120 350" class="mx-auto h-48 w-auto max-w-full" role="img" :aria-label="`Reported body area: ${location.label}${location.side === 'unspecified' ? ', side not specified' : ''}`">
            <image :x="outline === 'female' ? -121 : 0" y="0" width="241" height="350" href="/images/body-outlines-reference.jpg" />
            <g v-for="(point, index) in location.points" :key="index">
                <circle class="injury-pulse" :cx="point.x" :cy="point.y" r="5" fill="#0f766e" fill-opacity="0.25" stroke="#0f766e" stroke-width="1.5" />
                <circle :cx="point.x" :cy="point.y" r="3.5" fill="#0f766e" stroke="white" stroke-width="1.5" />
            </g>
        </svg>
        <figcaption class="mt-2 text-xs font-semibold text-slate-800">Reported area: {{ location.label }}</figcaption>
        <p class="mt-0.5 text-[11px] leading-4 text-slate-600">{{ location.side === 'unspecified' ? 'Side not specified' : 'Patient reported' }}</p>
    </figure>
</template>

<style scoped>
.injury-pulse { transform-box: fill-box; transform-origin: center; animation: injury-pulse 2s ease-out infinite; }
@keyframes injury-pulse { 0% { transform: scale(1); opacity: 1; } 75%, 100% { transform: scale(2.5); opacity: 0; } }
@media (prefers-reduced-motion: reduce) { .injury-pulse { animation: none; } }
</style>
