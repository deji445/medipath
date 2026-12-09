<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    recentReceiptAvailable: boolean;
    phoneRecoveryAvailable: boolean;
}>();
</script>
<template>
    <Head title="Track an intake" />
    <section
        class="mx-auto max-w-lg rounded-xl border border-slate-200 bg-white p-6"
    >
        <h1 class="text-2xl font-semibold">Track an intake</h1>
        <div
            v-if="recentReceiptAvailable"
            class="mt-5 rounded-xl border border-teal-200 bg-teal-50 p-4"
        >
            <p class="font-semibold text-slate-950">Forgot your reference?</p>
            <p class="mt-1 text-sm text-slate-700">
                Your most recent intake is still available on this device.
            </p>
            <Button as-child class="mt-3">
                <Link href="/intake/submission/complete">View recent intake</Link>
            </Button>
        </div>
        <p class="mt-5 text-sm text-slate-600">
            Enter your receipt reference and the phone number used for this
            intake.
        </p>
        <Form
            action="/intake/lookup"
            method="post"
            class="mt-6 grid gap-3"
            v-slot="{ processing, errors }"
        >
            <Label for="tracking_reference">Submission reference</Label>
            <Input
                id="tracking_reference"
                name="tracking_reference"
                maxlength="36"
                required
            />
            <InputError
                :message="
                    errors.tracking_reference ||
                    $page.props.errors.tracking_reference
                "
            />
            <Label for="tracking_phone">Mobile number</Label>
            <Input
                id="tracking_phone"
                type="tel"
                name="phone_number"
                autocomplete="tel"
                required
            />
            <InputError :message="errors.phone_number" />
            <Button :disabled="processing">Continue</Button>
        </Form>
        <div v-if="phoneRecoveryAvailable" class="mt-6 border-t border-slate-200 pt-6">
            <h2 class="text-lg font-semibold text-slate-950">No reference?</h2>
            <p class="mt-1 text-sm text-slate-600">
                Verify your phone privately by SMS to find your recent intakes.
            </p>
            <Form
                action="/intake/lookup"
                method="post"
                class="mt-4 grid gap-3"
                v-slot="{ processing, errors }"
            >
                <input type="hidden" name="recover_submissions" value="1" />
                <Label for="recovery_phone">Mobile number</Label>
                <Input
                    id="recovery_phone"
                    name="phone_number"
                    type="tel"
                    autocomplete="tel"
                    required
                />
                <InputError :message="errors.phone_number" />
                <Button type="submit" variant="outline" :disabled="processing">
                    Find my intakes
                </Button>
            </Form>
        </div>
        <p v-else-if="!recentReceiptAvailable" class="mt-5 text-sm text-slate-600">
            If you lost the reference, try the browser you used to submit the intake.
        </p>
    </section>
</template>
