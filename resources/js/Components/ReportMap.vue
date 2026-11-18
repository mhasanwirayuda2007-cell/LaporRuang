<script setup>
import { onMounted, ref, watch, onBeforeUnmount } from 'vue';
import L from 'leaflet';
import { Crosshair, MapPin } from 'lucide-vue-next';

// Fix Leaflet's default marker icon paths in bundlers like Vite
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
    iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
    shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
});

const props = defineProps({
    reports: {
        type: Array,
        default: () => [],
    },
    // Mode pemilihan titik lokasi (Create Report)
    selectable: {
        type: Boolean,
        default: false,
    },
    modelValue: {
        type: Object, // { lat, lng }
        default: () => ({ lat: -6.175392, lng: 106.827153 }),
    },
    height: {
        type: String,
        default: '450px',
    },
    center: {
        type: Array,
        default: () => [-6.175392, 106.827153], // Jakarta Pusat default
    },
    zoom: {
        type: Number,
        default: 13,
    },
});

const emit = defineEmits(['update:modelValue', 'markerClick']);

const mapContainer = ref(null);
let map = null;
let singleMarker = null;
let markersLayer = null;
const isLocating = ref(false);

const initMap = () => {
    if (!mapContainer.value) return;

    map = L.map(mapContainer.value).setView(props.center, props.zoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> kontributor',
        maxZoom: 19,
    }).addTo(map);

    markersLayer = L.layerGroup().addTo(map);

    if (props.selectable) {
        initSelectableMarker();
    } else {
        renderReportsMarkers();
    }
};

const initSelectableMarker = () => {
    const lat = props.modelValue.lat || props.center[0];
    const lng = props.modelValue.lng || props.center[1];

    singleMarker = L.marker([lat, lng], {
        draggable: true,
    }).addTo(map);

    singleMarker.on('dragend', () => {
        const pos = singleMarker.getLatLng();
        emit('update:modelValue', { lat: Number(pos.lat.toFixed(7)), lng: Number(pos.lng.toFixed(7)) });
    });

    map.on('click', (e) => {
        singleMarker.setLatLng(e.latlng);
        emit('update:modelValue', { lat: Number(e.latlng.lat.toFixed(7)), lng: Number(e.latlng.lng.toFixed(7)) });
    });
};

const renderReportsMarkers = () => {
    if (!markersLayer) return;
    markersLayer.clearLayers();

    if (!props.reports || props.reports.length === 0) return;

    const bounds = [];

    props.reports.forEach((report) => {
        if (!report.lat || !report.lng) return;

        // Color badge by status
        let statusBadgeColor = '#2563eb'; // blue
        if (report.status === 'diverifikasi') statusBadgeColor = '#d97706'; // amber
        if (report.status === 'ditindaklanjuti') statusBadgeColor = '#4f46e5'; // indigo
        if (report.status === 'selesai') statusBadgeColor = '#059669'; // green
        if (report.status === 'ditolak') statusBadgeColor = '#e11d48'; // red

        const customHtmlIcon = L.divIcon({
            className: 'custom-map-pin',
            html: `
                <div style="background-color: ${statusBadgeColor}; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.3); border: 2px solid #ffffff;">
                    <svg style="width: 15px; height: 15px; color: white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke-width="2"></circle>
                    </svg>
                </div>
            `,
            iconSize: [28, 28],
            iconAnchor: [14, 14],
        });

        const marker = L.marker([report.lat, report.lng], { icon: customHtmlIcon }).addTo(markersLayer);

        bounds.push([report.lat, report.lng]);

        const popupContent = `
            <div style="max-width: 240px; font-family: inherit;">
                <div style="font-size: 11px; font-weight: 700; color: #4b5563; text-transform: uppercase;">${report.report_no}</div>
                <div style="font-size: 14px; font-weight: 600; color: #111827; margin: 2px 0 6px 0;">${report.title || 'Laporan Masalah'}</div>
                <div style="font-size: 12px; color: #4b5563; margin-bottom: 8px;">${report.address || 'Tanpa alamat'}</div>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 600; padding: 2px 6px; border-radius: 9999px; background: ${statusBadgeColor}20; color: ${statusBadgeColor};">${report.status.toUpperCase()}</span>
                    <a href="/laporan/${report.report_no}" style="font-size: 12px; color: #2563eb; font-weight: 600; text-decoration: underline;">Detail &rarr;</a>
                </div>
            </div>
        `;

        marker.bindPopup(popupContent);
        marker.on('click', () => {
            emit('markerClick', report);
        });
    });

    if (bounds.length > 0 && map) {
        map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
    }
};

const getCurrentLocation = () => {
    if (!navigator.geolocation) {
        alert('Geolocation tidak didukung oleh browser Anda.');
        return;
    }

    isLocating.value = true;
    navigator.geolocation.getCurrentPosition(
        (position) => {
            const { latitude, longitude } = position.coords;
            const lat = Number(latitude.toFixed(7));
            const lng = Number(longitude.toFixed(7));

            if (map && singleMarker) {
                map.setView([lat, lng], 16);
                singleMarker.setLatLng([lat, lng]);
            }

            emit('update:modelValue', { lat, lng });
            isLocating.value = false;
        },
        (error) => {
            isLocating.value = false;
            alert('Gagal mengambil lokasi GPS: ' + error.message);
        },
        { enableHighAccuracy: true, timeout: 10000 }
    );
};

watch(() => props.reports, () => {
    if (!props.selectable) {
        renderReportsMarkers();
    }
}, { deep: true });

watch(() => props.modelValue, (newVal) => {
    if (props.selectable && singleMarker && newVal.lat && newVal.lng) {
        singleMarker.setLatLng([newVal.lat, newVal.lng]);
    }
}, { deep: true });

onMounted(() => {
    initMap();
});

onBeforeUnmount(() => {
    if (map) {
        map.remove();
        map = null;
    }
});
</script>

<template>
    <div class="relative rounded-2xl overflow-hidden border border-slate-200 shadow-sm">
        <div ref="mapContainer" :style="{ height: height, width: '100%' }"></div>

        <!-- Tombol GPS Geolocation jika mode selectable -->
        <div v-if="selectable" class="absolute top-3 right-3 z-20">
            <button
                type="button"
                @click="getCurrentLocation"
                :disabled="isLocating"
                class="inline-flex items-center gap-1.5 px-3 py-2 bg-white text-slate-700 text-xs font-semibold rounded-lg shadow-md border border-slate-200 hover:bg-slate-50 transition"
            >
                <Crosshair :class="['w-4 h-4 text-blue-600', isLocating ? 'animate-spin' : '']" />
                <span>{{ isLocating ? 'Mendeteksi GPS...' : 'Gunakan GPS Saya' }}</span>
            </button>
        </div>

        <div v-if="selectable" class="absolute bottom-3 left-3 z-20 bg-white/90 backdrop-blur-xs px-3 py-1.5 rounded-lg text-xs text-slate-600 shadow-sm border border-slate-200">
            <span class="font-medium text-slate-800">Petunjuk:</span> Klik peta atau geser penanda merah untuk koreksi titik.
        </div>
    </div>
</template>

<style>
.custom-map-pin {
    background: transparent;
    border: none;
}
</style>
