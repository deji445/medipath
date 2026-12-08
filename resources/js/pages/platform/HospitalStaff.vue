<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, UserPlus, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Role = 'TRIAGE' | 'DOCTOR' | 'HOSPITAL_ADMIN';
type Member = { id: string; firstName: string; lastName: string; email: string; role: Role; isActive: boolean };
const props = defineProps<{ hospital: { id: string; name: string }; staff: Member[] }>();
defineOptions({ layout: { breadcrumbs: [{ title: 'Platform hospitals', href: '/platform' }] } });

const base = computed(() => `/platform/hospitals/${props.hospital.id}/staff`);
const activeCount = computed(() => props.staff.filter((member) => member.isActive).length);
const createOpen = ref(false);
const editingId = ref<string | null>(null);
const deletingId = ref<string | null>(null);
const notice = ref('');
const createForm = useForm({ first_name: '', last_name: '', email: '', role: 'TRIAGE' as Role, password: '', password_confirmation: '' });
const editForm = useForm({ first_name: '', last_name: '', email: '', role: 'TRIAGE' as Role, is_active: true, password: '', password_confirmation: '' });

function createStaff(): void {
    createForm.post(base.value, { preserveScroll: true, onSuccess: () => {
        createForm.reset();
        createOpen.value = false;
        notice.value = 'Staff account added.';
    } });
}
function startEdit(member: Member): void {
    editingId.value = member.id;
    notice.value = '';
    editForm.clearErrors();
    editForm.first_name = member.firstName;
    editForm.last_name = member.lastName;
    editForm.email = member.email;
    editForm.role = member.role;
    editForm.is_active = member.isActive;
    editForm.password = '';
    editForm.password_confirmation = '';
}
function updateStaff(): void {
    if (!editingId.value) return;
    editForm.patch(`${base.value}/${editingId.value}`, { preserveScroll: true, onSuccess: () => {
        editingId.value = null;
        editForm.reset();
        notice.value = 'Staff account saved.';
    } });
}
function deleteStaff(member: Member): void {
    if (!window.confirm(`Delete ${member.firstName} ${member.lastName}'s account? They will lose access to ${props.hospital.name}.`)) return;
    deletingId.value = member.id;
    notice.value = '';
    router.delete(`${base.value}/${member.id}`, {
        preserveScroll: true,
        onSuccess: () => { editingId.value = null; notice.value = 'Staff account deleted.'; },
        onError: (errors) => { notice.value = String(errors.role ?? 'The account could not be deleted.'); },
        onFinish: () => { deletingId.value = null; },
    });
}
</script>

<template>
    <Head :title="`Staff · ${hospital.name}`" />
    <main class="min-h-full bg-slate-50 px-5 py-7 text-slate-950 sm:px-8">
        <div class="mx-auto max-w-5xl">
            <Link :href="`/platform/hospitals/${hospital.id}`" class="inline-flex items-center gap-2 text-sm font-semibold text-teal-800 hover:underline focus-visible:outline-2 focus-visible:outline-teal-700"><ArrowLeft class="size-4" aria-hidden="true" /> {{ hospital.name }}</Link>
            <header class="mt-6 flex flex-col gap-4 border-b border-slate-200 pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div><h1 class="text-3xl font-semibold tracking-tight">Staff accounts</h1><p class="mt-1 text-sm text-slate-600">{{ hospital.name }} · {{ activeCount }} active</p></div>
                <Button class="w-fit bg-teal-700 text-white hover:bg-teal-800" @click="createOpen = !createOpen"><UserPlus class="size-4" aria-hidden="true" /> {{ createOpen ? 'Close form' : 'Add staff' }}</Button>
            </header>
            <p v-if="notice" class="mt-5 rounded-lg bg-teal-50 px-4 py-3 text-sm text-teal-950" role="status">{{ notice }}</p>

            <form v-if="createOpen" class="mt-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-6" @submit.prevent="createStaff">
                <h2 class="font-semibold">Add a staff account</h2>
                <p class="mt-1 text-sm text-slate-600">This account will access only {{ hospital.name }}. Share its temporary password privately.</p>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><Label for="new-first">First name</Label><Input id="new-first" v-model="createForm.first_name" class="mt-2" required /><InputError :message="createForm.errors.first_name" /></div>
                    <div><Label for="new-last">Last name</Label><Input id="new-last" v-model="createForm.last_name" class="mt-2" required /><InputError :message="createForm.errors.last_name" /></div>
                    <div class="sm:col-span-2"><Label for="new-email">Work email</Label><Input id="new-email" v-model="createForm.email" type="email" class="mt-2" required /><InputError :message="createForm.errors.email" /></div>
                    <div><Label for="new-role">Role</Label><select id="new-role" v-model="createForm.role" class="mt-2 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm focus-visible:outline-2 focus-visible:outline-teal-700"><option value="TRIAGE">Triage</option><option value="DOCTOR">Doctor</option><option value="HOSPITAL_ADMIN">Hospital admin</option></select><InputError :message="createForm.errors.role" /></div>
                    <div></div>
                    <div><Label for="new-password">Temporary password</Label><Input id="new-password" v-model="createForm.password" type="password" autocomplete="new-password" minlength="12" class="mt-2" required /><InputError :message="createForm.errors.password" /></div>
                    <div><Label for="new-confirm">Confirm password</Label><Input id="new-confirm" v-model="createForm.password_confirmation" type="password" autocomplete="new-password" minlength="12" class="mt-2" required /></div>
                </div>
                <Button type="submit" class="mt-5 bg-teal-700 text-white hover:bg-teal-800" :disabled="createForm.processing">{{ createForm.processing ? 'Adding…' : 'Add staff' }}</Button>
            </form>

            <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="flex items-center gap-3 border-b border-slate-200 px-5 py-4"><Users class="size-5 text-teal-700" aria-hidden="true" /><h2 class="font-semibold">Hospital team</h2></div>
                <div v-if="staff.length" class="divide-y divide-slate-200">
                    <article v-for="member in staff" :key="member.id" class="px-5 py-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div><h3 class="font-semibold">{{ member.firstName }} {{ member.lastName }} <span v-if="!member.isActive" class="ml-2 text-xs font-medium text-amber-800">Inactive</span></h3><p class="mt-1 text-sm text-slate-600">{{ member.email }} · {{ member.role === 'HOSPITAL_ADMIN' ? 'Hospital admin' : member.role === 'DOCTOR' ? 'Doctor' : 'Triage' }}</p></div>
                            <Button variant="outline" size="sm" :aria-expanded="editingId === member.id" @click="editingId === member.id ? editingId = null : startEdit(member)">{{ editingId === member.id ? 'Close' : 'Edit' }}</Button>
                        </div>
                        <form v-if="editingId === member.id" class="mt-5 border-t border-slate-200 pt-5" @submit.prevent="updateStaff">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div><Label for="edit-first">First name</Label><Input id="edit-first" v-model="editForm.first_name" class="mt-2" required /><InputError :message="editForm.errors.first_name" /></div>
                                <div><Label for="edit-last">Last name</Label><Input id="edit-last" v-model="editForm.last_name" class="mt-2" required /><InputError :message="editForm.errors.last_name" /></div>
                                <div class="sm:col-span-2"><Label for="edit-email">Work email</Label><Input id="edit-email" v-model="editForm.email" type="email" class="mt-2" required /><InputError :message="editForm.errors.email" /></div>
                                <div><Label for="edit-role">Role</Label><select id="edit-role" v-model="editForm.role" class="mt-2 h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm focus-visible:outline-2 focus-visible:outline-teal-700"><option value="TRIAGE">Triage</option><option value="DOCTOR">Doctor</option><option value="HOSPITAL_ADMIN">Hospital admin</option></select><InputError :message="editForm.errors.role" /></div>
                                <label class="flex items-center gap-2 text-sm font-medium text-slate-800"><input v-model="editForm.is_active" type="checkbox" class="size-4 accent-teal-700" /> Active access</label>
                                <div><Label for="edit-password">New password (optional)</Label><Input id="edit-password" v-model="editForm.password" type="password" autocomplete="new-password" class="mt-2" /><InputError :message="editForm.errors.password" /></div>
                                <div><Label for="edit-confirm">Confirm new password</Label><Input id="edit-confirm" v-model="editForm.password_confirmation" type="password" autocomplete="new-password" class="mt-2" /></div>
                            </div>
                            <InputError :message="editForm.errors.is_active" />
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3"><Button type="button" variant="outline" class="border-red-200 text-red-800 hover:bg-red-50" :disabled="deletingId === member.id" @click="deleteStaff(member)">{{ deletingId === member.id ? 'Deleting…' : 'Delete account' }}</Button><Button type="submit" class="bg-teal-700 text-white hover:bg-teal-800" :disabled="editForm.processing">{{ editForm.processing ? 'Saving…' : 'Save changes' }}</Button></div>
                        </form>
                    </article>
                </div>
                <p v-else class="px-5 py-10 text-center text-sm text-slate-600">No staff accounts yet. Add the first hospital administrator to open this workspace.</p>
            </section>
        </div>
    </main>
</template>
