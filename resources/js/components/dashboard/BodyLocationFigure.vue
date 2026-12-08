<script setup lang="ts">
import { computed } from 'vue';
import { externalInjuryLocation } from '@/lib/external-injury-location';

const props = defineProps<{ concern: string; sexAtBirth: string | null }>();
const location = computed(() => externalInjuryLocation(props.concern));
const outline = computed(() => props.sexAtBirth?.toUpperCase() === 'FEMALE' ? 'female' : props.sexAtBirth?.toUpperCase() === 'MALE' ? 'male' : 'unspecified');
</script>

<template>
    <figure v-if="location" class="m-0 border-l border-slate-200 pl-4 text-center">
        <svg viewBox="0 0 120 270" class="mx-auto h-48 w-auto max-w-full text-slate-500" fill="none" role="img" :aria-label="`Reported injury area: ${location.label}${location.side === 'unspecified' ? ', side not specified' : ''}`">
            <ellipse cx="60" cy="27" rx="17" ry="22" stroke="currentColor" stroke-width="1.8" />
            <path v-if="outline === 'female'" d="M48 47 L46 54 Q31 57 27 67 L19 104 L10 146 Q8 155 14 158 Q18 159 19 153 L30 111 L36 80 L39 101 Q42 118 37 141 Q32 153 34 165 L41 194 L43 226 L39 254 Q38 261 43 263 Q49 265 51 259 L56 224 L60 179 L64 224 L69 259 Q71 265 77 263 Q82 261 81 254 L77 226 L79 194 L86 165 Q88 153 83 141 Q78 118 81 101 L84 80 L90 111 L101 153 Q102 159 106 158 Q112 155 110 146 L101 104 L93 67 Q89 57 74 54 L72 47" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            <path v-else d="M48 47 L46 54 Q25 57 23 71 L18 106 L10 146 Q8 155 14 158 Q18 159 19 153 L30 110 L34 78 L37 102 L39 154 L44 192 L44 224 L39 254 Q38 261 43 263 Q50 265 52 258 L57 224 L60 177 L63 224 L68 258 Q70 265 77 263 Q82 261 81 254 L76 224 L76 192 L81 154 L83 102 L86 78 L90 110 L101 153 Q102 159 106 158 Q112 155 110 146 L102 106 L97 71 Q95 57 74 54 L72 47" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            <g v-for="(point, index) in location.points" :key="index">
                <circle class="injury-pulse" :cx="point.x" :cy="point.y" r="5" fill="#0f766e" fill-opacity="0.25" stroke="#0f766e" stroke-width="1.5" />
                <circle :cx="point.x" :cy="point.y" r="3.5" fill="#0f766e" stroke="white" stroke-width="1.5" />
            </g>
        </svg>
        <figcaption class="mt-2 text-xs font-semibold text-slate-800">{{ location.label }}</figcaption>
        <p class="mt-0.5 text-[11px] leading-4 text-slate-600">{{ location.side === 'unspecified' ? 'Side not specified' : 'Patient reported' }}</p>
    </figure>
</template>

<style scoped>
.injury-pulse { transform-box: fill-box; transform-origin: center; animation: injury-pulse 2s ease-out infinite; }
@keyframes injury-pulse { 0% { transform: scale(1); opacity: 1; } 75%, 100% { transform: scale(2.5); opacity: 0; } }
@media (prefers-reduced-motion: reduce) { .injury-pulse { animation: none; } }
</style>
