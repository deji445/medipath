<script setup lang="ts">
import { computed } from 'vue';
import type { Auth } from '@/types/auth';

const props = defineProps<{
    hospital: NonNullable<Auth['hospital']>;
    compact?: boolean;
}>();

const foreground = computed(() => {
    const channels = props.hospital.color.slice(1).match(/.{2}/g)?.map((part) => {
        const value = parseInt(part, 16) / 255;
        return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
    }) ?? [0, 0, 0];
    const luminance = channels[0] * 0.2126 + channels[1] * 0.7152 + channels[2] * 0.0722;
    return luminance > 0.179 ? '#0f172a' : '#ffffff';
});
</script>

<template>
    <div class="flex min-w-0 items-center gap-2.5" :title="hospital.name" :aria-label="`Current hospital: ${hospital.name}`">
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-lg text-[10px] font-bold tracking-wide"
            :style="{ backgroundColor: hospital.color, color: foreground }"
            aria-hidden="true"
        >{{ hospital.initials }}</span>
        <span class="min-w-0 truncate text-sm font-semibold leading-tight text-slate-950" :class="compact ? 'max-w-[72px] min-[375px]:max-w-[125px] sm:max-w-[260px]' : 'group-data-[collapsible=icon]:hidden'">{{ hospital.name }}</span>
    </div>
</template>
