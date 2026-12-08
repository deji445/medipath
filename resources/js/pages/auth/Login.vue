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
    hospitals?: { id: string; name: string; initials: string }[];
    selectedHospitalId?: string | null;
}>();
</script>

<template>
    <Head :title="portal === 'platform' ? 'Platform admin login' : portal === 'hospital' ? 'Hospital staff login' : 'Log in'" />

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
                <Label for="hospital_id">Hospital</Label>
                <select
                    id="hospital_id"
                    name="hospital_id"
                    required
                    :tabindex="2"
                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground shadow-sm outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="" disabled :selected="!selectedHospitalId">Select your hospital</option>
                    <option v-for="hospital in hospitals" :key="hospital.id" :value="hospital.id" :selected="hospital.id === selectedHospitalId">
                        {{ hospital.name }} ({{ hospital.initials }})
                    </option>
                </select>
                <InputError :message="errors.hospital_id" />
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
                :class="portal === 'platform' ? 'platform-login-button' : ''"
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

<style scoped>
.platform-login-button {
    background-color: #174d75;
}

.platform-login-button:hover {
    background-color: #103b5b;
}

.platform-login-button:active {
    background-color: #0b2c45;
}

.platform-login-button:focus-visible {
    border-color: #174d75;
    --tw-ring-color: rgb(23 77 117 / 0.3);
}
</style>
