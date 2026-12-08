<script setup lang="ts">
import { computed } from 'vue';
import { externalInjuryDetail } from '@/lib/external-injury-location';

const props = defineProps<{ concern: string; inline?: boolean }>();
const detail = computed(() => externalInjuryDetail(props.concern));
</script>

<template>
    <component
        :is="inline ? 'div' : 'details'"
        v-if="detail"
        :key="concern"
        :open="inline ? undefined : detail.points.length > 0"
        :class="inline ? 'min-w-0 self-start border-l border-slate-200 pl-3' : 'border-t border-slate-200 pt-4'"
    >
        <summary v-if="!inline" class="cursor-pointer text-sm font-semibold text-teal-800 underline-offset-2 hover:underline focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-teal-700">
            Closer view of {{ detail.area.toLowerCase() }}
        </summary>
        <figure class="flex flex-col items-center gap-2 text-center" :class="inline ? '' : 'mt-3'">
            <svg :viewBox="detail.viewBox" class="w-auto max-w-full" :class="inline ? 'h-40' : 'h-48'" role="img" :aria-label="detail.part ? `Reference close-up of ${detail.part.toLowerCase()}` : `Reference close-up of ${detail.area.toLowerCase()}`">
                <image x="0" y="0" :width="detail.width" :height="detail.height" :href="detail.image" />
                <g v-for="(point, index) in detail.points" :key="index">
                    <circle class="detail-pulse" :cx="point.x" :cy="point.y" r="7" fill="#0f766e" fill-opacity="0.25" stroke="#0f766e" stroke-width="2" />
                    <circle :cx="point.x" :cy="point.y" r="5" fill="#0f766e" stroke="white" stroke-width="2" />
                </g>
            </svg>
            <figcaption class="text-xs text-slate-700">
                {{ detail.part ? `Reported area: ${detail.part}` : 'Exact spot not reported' }}
            </figcaption>
        </figure>
    </component>
</template>

<style scoped>
.detail-pulse { transform-box: fill-box; transform-origin: center; animation: detail-pulse 2s ease-out infinite; }
@keyframes detail-pulse { 0% { transform: scale(1); opacity: 1; } 75%, 100% { transform: scale(2.5); opacity: 0; } }
@media (prefers-reduced-motion: reduce) { .detail-pulse { animation: none; } }
</style>
