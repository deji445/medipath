<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

defineOptions({
    layout: {
        title: 'Choose a new password',
        description: 'Set a new password for your existing staff account.',
    },
});

defineProps<{ email: string; token: string; passwordRules?: string }>();
</script>

<template>
    <Head title="Choose a new password" />
    <Form action="/reset-password" method="post" v-slot="{ errors, processing }" class="grid gap-5">
        <input type="hidden" name="token" :value="token" />
        <input type="hidden" name="email" :value="email" />
        <p class="text-sm text-muted-foreground">Resetting access for {{ email }}</p>
        <div class="grid gap-2">
            <Label for="password">New password</Label>
            <PasswordInput id="password" name="password" required autocomplete="new-password" />
            <InputError :message="errors.password" />
        </div>
        <div class="grid gap-2">
            <Label for="password_confirmation">Confirm new password</Label>
            <PasswordInput id="password_confirmation" name="password_confirmation" required autocomplete="new-password" />
        </div>
        <Button type="submit" :disabled="processing" class="w-full">
            <Spinner v-if="processing" />
            Reset password
        </Button>
    </Form>
</template>
