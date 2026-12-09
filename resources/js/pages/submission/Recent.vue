<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

defineProps<{
    submissions: {
        reference: string;
        hospital: string;
        receivedAt: string | null;
        status: string;
    }[];
}>();

function dateTime(value: string | null): string {
    if (!value) return 'Date unavailable';

    return new Intl.DateTimeFormat('en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}
</script>

<template>
    <Head title="Your recent intakes" />

    <section class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-semibold text-slate-950">Your recent intakes</h1>
        <p class="mt-2 text-sm text-slate-600">
            Choose an intake to see its latest status and receipt.
        </p>

        <div v-if="submissions.length" class="mt-6 space-y-3">
            <article
                v-for="submission in submissions"
                :key="submission.reference"
                class="rounded-xl border border-slate-200 p-4"
            >
                <h2 class="font-semibold text-slate-950">{{ submission.hospital }}</h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ dateTime(submission.receivedAt) }} · {{ submission.status.replaceAll('_', ' ').toLowerCase() }}
                </p>
                <Form
                    :action="`/intake/submission/recent/${submission.reference}`"
                    method="post"
                    class="mt-3"
                    v-slot="{ processing }"
                >
                    <Button type="submit" :disabled="processing">View status</Button>
                </Form>
            </article>
        </div>
        <p v-else class="mt-6 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
            No intakes were found for this phone number.
        </p>

        <Link href="/intake/submission/track" class="mt-6 inline-block text-sm font-semibold text-teal-800 underline underline-offset-4">
            Back to tracking
        </Link>
    </section>
</template>
