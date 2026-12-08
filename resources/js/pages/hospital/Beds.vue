<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { ArrowLeft, BedDouble } from "@lucide/vue";

defineOptions({
    layout: { breadcrumbs: [{ title: "Beds", href: "/hospital/beds" }] },
});
</script>

<template>
    <Head title="Beds" />
    <main class="min-h-full bg-slate-50 px-5 py-7 text-slate-950 sm:px-8">
        <div class="mx-auto max-w-6xl">
            <header
                class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6"
            >
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Beds</h1>
                    <p class="mt-1 max-w-xl text-sm leading-6 text-slate-600">
                        View bed availability and assign a bed to an admitted patient.
                    </p>
                </div>
                <span
                    class="inline-flex items-center border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-900"
                >
                    Under construction
                </span>
            </header>

            <section
                class="mt-7 overflow-hidden border border-slate-200 bg-white"
                aria-labelledby="beds-board-title"
            >
                <div
                    class="flex items-center justify-between gap-4 border-b border-slate-200 px-5 py-4"
                >
                    <div class="flex items-center gap-3">
                        <BedDouble class="size-5 text-teal-700" aria-hidden="true" />
                        <h2 id="beds-board-title" class="font-semibold">Bed board</h2>
                    </div>
                    <button
                        type="button"
                        disabled
                        class="min-h-10 cursor-not-allowed bg-slate-100 px-4 text-sm font-semibold text-slate-500"
                    >
                        Select bed
                    </button>
                </div>
                <div
                    class="hidden grid-cols-4 gap-4 border-b border-slate-100 bg-slate-50 px-5 py-3 text-xs font-semibold text-slate-600 sm:grid"
                >
                    <span>Ward</span><span>Bed</span><span>Availability</span><span>Patient</span>
                </div>
                <div class="px-5 py-14 text-center">
                    <p class="font-semibold">No bed inventory connected</p>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                        Bed availability and assignment will appear here when this hospital's
                        inventory is set up.
                    </p>
                </div>
            </section>

            <Link
                href="/dashboard"
                class="mt-6 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-teal-800 underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-teal-700"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />Back to admissions
            </Link>
        </div>
    </main>
</template>
