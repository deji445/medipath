<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';

defineOptions({
    layout: {
        title: 'Log in to your account',
        description: 'Enter your email and password below to log in',
    },
});

defineProps<{
    status?: string;
    portal?: 'hospital' | 'platform';
    canResetPassword?: boolean;
}>();
</script>

<template>
    <Head title="Log in" />

    <div
        v-if="status"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        {{ status }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <input v-if="portal" type="hidden" name="portal" :value="portal" />
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="email"
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div v-if="portal === 'hospital'" class="grid gap-2">
                <Label for="hospital_initials">Hospital initials</Label>
                <Input
                    id="hospital_initials"
                    name="hospital_initials"
                    type="text"
                    required
                    :tabindex="2"
                    autocomplete="off"
                    autocapitalize="characters"
                    maxlength="12"
                    placeholder="e.g. AP"
                    class="uppercase"
                />
                <p class="text-sm text-muted-foreground">
                    Enter the initials of your hospital, such as AP for Adabraka Polyclinic.
                </p>
                <InputError :message="errors.hospital_initials" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Password</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    :tabindex="portal === 'hospital' ? 3 : 2"
                    autocomplete="current-password"
                    placeholder="Password"
                />
                <InputError :message="errors.password" />
            </div>

            <Button
                type="submit"
                class="mt-4 w-full"
                :tabindex="portal === 'hospital' ? 4 : 3"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                Log in
            </Button>

            <a
                v-if="canResetPassword"
                href="/forgot-password"
                class="text-center text-sm font-medium text-primary underline-offset-4 hover:underline"
            >Forgot your password?</a>
        </div>
    </Form>
</template>
