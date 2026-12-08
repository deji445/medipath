<script setup lang="ts">
import InputError from '@/components/InputError.vue';

defineProps<{
    question: {
        question: string;
        options: Array<{ value: string; label: string }>;
    };
    error?: string;
}>();
</script>

<template>
    <div class="mb-7 rounded-xl border border-teal-200 bg-teal-50/70 p-4 sm:p-5">
        <label for="body_area_detail" class="block text-base font-semibold text-teal-950">
            {{ question.question }}
        </label>
        <p class="mt-1 text-sm leading-6 text-teal-900">
            This helps the hospital understand the location. Choose “Not sure” if you cannot tell.
        </p>
        <select
            id="body_area_detail"
            name="body_area_detail"
            required
            class="mt-3 h-12 w-full rounded-lg border border-teal-300 bg-white px-3 text-base text-slate-950 outline-none focus-visible:border-teal-700 focus-visible:ring-3 focus-visible:ring-teal-700/20"
        >
            <option value="" disabled selected>Select the closest location</option>
            <option v-for="option in question.options" :key="option.value" :value="option.value">
                {{ option.label }}
            </option>
        </select>
        <InputError class="mt-2" :message="error" />
    </div>
</template>
