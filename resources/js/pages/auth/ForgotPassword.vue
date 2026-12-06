<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

defineOptions({
    layout: {
        title: 'Reset staff password',
        description: 'Enter the email address used for your staff account.',
    },
});

defineProps<{ status?: string }>();
</script>

<template>
    <Head title="Reset staff password" />
    <div v-if="status" role="status" class="mb-4 text-sm text-green-700 dark:text-green-300">
        {{ status }}
    </div>
    <Form action="/forgot-password" method="post" v-slot="{ errors, processing }" class="grid gap-5">
        <div class="grid gap-2">
            <Label for="email">Staff email address</Label>
            <Input id="email" name="email" type="email" required autocomplete="email" autofocus />
            <InputError :message="errors.email" />
        </div>
        <Button type="submit" :disabled="processing" class="w-full">
            <Spinner v-if="processing" />
            Send reset link
        </Button>
        <a href="/platform/login" class="text-center text-sm text-primary hover:underline">Back to platform login</a>
    </Form>
</template>
