<script setup lang="ts">
import type { Map, Marker } from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{ latitude: number; longitude: number }>();
const canvas = ref<HTMLElement | null>(null);
let map: Map | null = null;
let marker: Marker | null = null;

onMounted(async () => {
    if (!canvas.value) return;
    const L = await import('leaflet');
    if (!canvas.value) return;
    map = L.map(canvas.value, { scrollWheelZoom: false }).setView([props.latitude, props.longitude], 15);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);
    marker = L.marker([props.latitude, props.longitude], {
        icon: L.divIcon({
            className: '',
            html: '<span style="display:block;width:18px;height:18px;border:3px solid white;border-radius:50%;background:#0f766e;box-shadow:0 1px 8px #172c35"></span>',
            iconSize: [18, 18],
            iconAnchor: [9, 9],
        }),
    }).addTo(map);
    requestAnimationFrame(() => map?.invalidateSize());
});

watch(() => [props.latitude, props.longitude], ([latitude, longitude]) => {
    if (latitude === undefined || longitude === undefined) return;
    marker?.setLatLng([latitude, longitude]);
    map?.setView([latitude, longitude], 15);
});

onBeforeUnmount(() => {
    map?.remove();
    map = null;
    marker = null;
});
</script>

<template>
    <div ref="canvas" class="h-56 w-full overflow-hidden rounded-lg border border-slate-200 bg-slate-100" role="img" aria-label="Map of the latest location shared by the patient" />
</template>
