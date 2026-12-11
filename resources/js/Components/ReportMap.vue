<script setup>
import { onMounted, ref, watch, onBeforeUnmount } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { Crosshair, Maximize2, Layers } from 'lucide-vue-next';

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
        default: () => ({ lat: -5.628889, lng: 105.456111 }),
    },
    height: {
        type: String,
        default: '450px',
    },
    center: {
        type: Array,
        default: () => [-5.628889, 105.456111], // Desa Suak, Kec. Sidomulyo
    },
    zoom: {
        type: Number,
        default: 14,
    },
    geofence: {
        type: Object, // { lat, lng, radiusMeters }
        default: null,
    },
    autoLocate: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['update:modelValue', 'markerClick']);

const mapContainer = ref(null);
let map = null;
let singleMarker = null;
let markersLayer = null;
let userMarker = null;
let userAccuracyCircle = null;
let hasLocatedUser = false;
let resizeObserver = null;
const markerByReportId = new Map();
let lastBounds = null;

const isLocating = ref(false);
const geoError = ref('');
const activeZoom = ref(props.zoom);

const STATUS_META = {
    diterima: { color: '#e11d48', label: 'Baru Melapor' },
    diverifikasi: { color: '#4f46e5', label: 'Diverifikasi' },
    ditindaklanjuti: { color: '#0284c7', label: 'Sedang Diproses' },
    selesai: { color: '#059669', label: 'Sudah Selesai' },
    ditolak: { color: '#64748b', label: 'Ditolak' },
};

const escapeHtml = (value) => {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
};

const createSelectablePinIcon = () => {
    return L.divIcon({
        className: 'custom-map-pin',
        html: `
            <div style="position: relative; width: 38px; height: 46px; display: flex; align-items: center; justify-content: center;">
                <div style="position: absolute; bottom: 2px; width: 16px; height: 6px; background: rgba(15,23,42,0.28); border-radius: 9999px; filter: blur(1px);"></div>
                <svg width="36" height="44" viewBox="0 0 36 44" fill="none" xmlns="http://www.w3.org/2000/svg" style="filter: drop-shadow(0 4px 6px rgba(37,99,235,0.35));">
                    <path d="M18 0C8.059 0 0 8.059 0 18C0 30.25 18 44 18 44C18 44 36 30.25 36 18C36 8.059 27.941 0 18 0Z" fill="#2563EB"/>
                    <circle cx="18" cy="17" r="7" fill="#FFFFFF"/>
                    <circle cx="18" cy="17" r="3" fill="#2563EB"/>
                </svg>
            </div>
        `,
        iconSize: [38, 46],
        iconAnchor: [19, 44],
    });
};

const createReportPinIcon = (color) => {
    return L.divIcon({
        className: 'custom-map-pin',
        html: `
            <div style="background-color: ${color}; width: 30px; height: 30px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 8px rgba(15,23,42,0.32); border: 2.5px solid #ffffff;">
                <div style="width: 10px; height: 10px; border-radius: 50%; background: #ffffff; transform: rotate(45deg);"></div>
            </div>
        `,
        iconSize: [30, 30],
        iconAnchor: [15, 30],
        popupAnchor: [0, -28],
    });
};

const initMap = () => {
    if (!mapContainer.value) return;

    map = L.map(mapContainer.value, {
        zoomControl: true,
        scrollWheelZoom: true,
    }).setView(props.center, props.zoom);

    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
        maxZoom: 19,
    });

    const voyagerLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; OpenStreetMap &copy; CARTO',
        maxZoom: 19,
    });

    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri',
        maxZoom: 19,
    });

    osmLayer.addTo(map);

    L.control.layers(
        {
            'Peta Jalan (OSM)': osmLayer,
            'Peta Bersih': voyagerLayer,
            'Citra Satelit': satelliteLayer,
        },
        {},
        { position: 'topleft' }
    ).addTo(map);

    L.control.scale({ imperial: false, position: 'bottomright' }).addTo(map);

    map.on('zoomend', () => {
        if (map) activeZoom.value = map.getZoom();
    });

    markersLayer = L.layerGroup().addTo(map);

    if (props.geofence?.lat && props.geofence?.lng && props.geofence?.radiusMeters) {
        L.circle([props.geofence.lat, props.geofence.lng], {
            radius: props.geofence.radiusMeters,
            color: '#2563eb',
            weight: 2,
            dashArray: '6, 6',
            fillColor: '#3b82f6',
            fillOpacity: 0.06,
        }).addTo(map);
    }

    if (props.selectable) {
        initSelectableMarker();
    } else {
        renderReportsMarkers(!props.autoLocate);
    }

    if (props.autoLocate) {
        getCurrentLocation(true);
    }

    // Pastikan ukuran peta terkalibrasi setelah render layout/Inertia transition
    setTimeout(() => {
        map?.invalidateSize();
    }, 150);

    if (typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver(() => {
            map?.invalidateSize();
        });
        resizeObserver.observe(mapContainer.value);
    }
};

const initSelectableMarker = () => {
    const lat = props.modelValue.lat || props.center[0];
    const lng = props.modelValue.lng || props.center[1];

    singleMarker = L.marker([lat, lng], {
        draggable: true,
        icon: createSelectablePinIcon(),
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

const isInsideGeofence = (lat, lng) => {
    if (!props.geofence?.lat || !props.geofence?.lng || !props.geofence?.radiusMeters) {
        return true;
    }
    const toRad = (deg) => (deg * Math.PI) / 180;
    const R = 6371000;
    const dLat = toRad(Number(lat) - Number(props.geofence.lat));
    const dLng = toRad(Number(lng) - Number(props.geofence.lng));
    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(Number(props.geofence.lat))) *
            Math.cos(toRad(Number(lat))) *
            Math.sin(dLng / 2) ** 2;
    const distanceMeters = 2 * R * Math.asin(Math.min(1, Math.sqrt(a)));
    return distanceMeters <= Number(props.geofence.radiusMeters) * 1.25;
};

const renderReportsMarkers = (shouldFitBounds = true) => {
    if (!markersLayer) return;
    markersLayer.clearLayers();
    markerByReportId.clear();
    lastBounds = null;

    if (!props.reports || props.reports.length === 0) return;

    const bounds = [];

    props.reports.forEach((report) => {
        if (!report.lat || !report.lng) return;
        if (!isInsideGeofence(report.lat, report.lng)) return;

        const meta = STATUS_META[report.status] || { color: '#2563eb', label: report.status || 'Status' };
        const marker = L.marker([report.lat, report.lng], {
            icon: createReportPinIcon(meta.color),
        }).addTo(markersLayer);

        bounds.push([report.lat, report.lng]);
        markerByReportId.set(report.id, marker);

        const safeReportNo = escapeHtml(report.report_no);
        const safeTitle = escapeHtml(report.title || 'Laporan Masalah');
        const safeAddress = escapeHtml(report.address || report.wilayah?.nama || 'Titik koordinat peta');
        const safeCategory = escapeHtml(report.category?.name || '');
        const safeStatusLabel = escapeHtml(meta.label.toUpperCase());
        const thumbUrl = report.photos?.[0]?.url ? escapeHtml(report.photos[0].url) : '';

        const photoSection = thumbUrl
            ? `<img src="${thumbUrl}" alt="${safeTitle}" style="width: 100%; height: 104px; object-fit: cover; border-radius: 8px; margin-bottom: 8px; border: 1px solid #e2e8f0;" />`
            : '';

        const categoryBadge = safeCategory
            ? `<span style="font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 9999px; background: #e0f2fe; color: #0369a1;">${safeCategory}</span>`
            : '';

        const popupContent = `
            <div style="width: 235px; font-family: inherit;">
                ${photoSection}
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 5px;">
                    <span style="font-size: 10px; font-weight: 700; color: #64748b; font-family: monospace;">${safeReportNo}</span>
                    ${categoryBadge}
                </div>
                <div style="font-size: 13px; font-weight: 800; color: #0f172a; margin-bottom: 4px; line-height: 1.35;">${safeTitle}</div>
                <div style="font-size: 11px; color: #475569; margin-bottom: 10px;">${safeAddress}</div>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding-top: 8px; border-top: 1px solid #f1f5f9;">
                    <span style="font-size: 10px; font-weight: 700; padding: 3px 9px; border-radius: 9999px; background: ${meta.color}1a; color: ${meta.color};">${safeStatusLabel}</span>
                    <a href="/laporan/${encodeURIComponent(report.report_no)}" style="font-size: 11px; background: linear-gradient(to right, #2563eb, #0891b2); color: #ffffff; padding: 4px 10px; border-radius: 8px; font-weight: 700; text-decoration: none;">Lacak &rarr;</a>
                </div>
            </div>
        `;

        marker.bindPopup(popupContent, { maxWidth: 260 });
        marker.on('click', () => {
            emit('markerClick', report);
        });
    });

    if (bounds.length > 0 && map) {
        lastBounds = bounds;
        if (shouldFitBounds && !hasLocatedUser) {
            if (bounds.length === 1) {
                map.setView(bounds[0], Math.max(props.zoom, 15));
            } else {
                map.fitBounds(bounds, { padding: [45, 45], maxZoom: 15 });
            }
        }
    }
};

const resetMapBounds = () => {
    if (!map) return;
    if (lastBounds && lastBounds.length > 1) {
        map.fitBounds(lastBounds, { padding: [45, 45], maxZoom: 15 });
    } else if (lastBounds && lastBounds.length === 1) {
        map.flyTo(lastBounds[0], 15, { duration: 0.6 });
    } else if (props.geofence?.lat && props.geofence?.lng) {
        map.flyTo([props.geofence.lat, props.geofence.lng], props.zoom, { duration: 0.6 });
    } else {
        map.flyTo(props.center, props.zoom, { duration: 0.6 });
    }
};

const focusReport = (report) => {
    if (!map || !report?.lat || !report?.lng) return;
    map.flyTo([report.lat, report.lng], 16, { duration: 0.6 });
    const marker = markerByReportId.get(report.id);
    if (marker) {
        setTimeout(() => {
            marker.openPopup();
        }, 350);
    }
};

defineExpose({ focusReport, resetMapBounds });

const updateUserLocationMarker = (lat, lng, accuracy) => {
    if (!map) return;

    if (userAccuracyCircle) {
        userAccuracyCircle.setLatLng([lat, lng]);
        if (accuracy) userAccuracyCircle.setRadius(Math.min(accuracy, 200));
    } else if (accuracy) {
        userAccuracyCircle = L.circle([lat, lng], {
            radius: Math.min(accuracy, 200),
            color: '#2563eb',
            weight: 1,
            fillColor: '#3b82f6',
            fillOpacity: 0.12,
        }).addTo(map);
    }

    if (userMarker) {
        userMarker.setLatLng([lat, lng]);
    } else {
        const userDotIcon = L.divIcon({
            className: 'custom-map-pin',
            html: `
                <div style="position: relative; width: 22px; height: 22px; display: flex; align-items: center; justify-content: center;">
                    <span style="position: absolute; width: 22px; height: 22px; border-radius: 50%; background: rgba(37, 99, 235, 0.25);"></span>
                    <span style="width: 12px; height: 12px; border-radius: 50%; background: #2563eb; border: 2.5px solid #ffffff; box-shadow: 0 2px 6px rgba(15,23,42,0.4);"></span>
                </div>
            `,
            iconSize: [22, 22],
            iconAnchor: [11, 11],
        });
        userMarker = L.marker([lat, lng], { icon: userDotIcon })
            .addTo(map)
            .bindPopup('<div style="font-size:12px;font-weight:700;color:#0f172a;">Lokasi Anda Sekarang</div>');
    }
};

const getCurrentLocation = (silent = false) => {
    geoError.value = '';
    if (!navigator.geolocation) {
        if (!silent) {
            geoError.value = 'Geolocation tidak didukung oleh browser Anda.';
        } else if (lastBounds && lastBounds.length > 0) {
            resetMapBounds();
        }
        return;
    }

    isLocating.value = true;
    navigator.geolocation.getCurrentPosition(
        (position) => {
            const { latitude, longitude, accuracy } = position.coords;
            const lat = Number(latitude.toFixed(7));
            const lng = Number(longitude.toFixed(7));
            hasLocatedUser = true;

            if (map) {
                if (silent) {
                    map.setView([lat, lng], 15);
                } else {
                    map.flyTo([lat, lng], 16, { duration: 0.6 });
                }

                if (singleMarker) {
                    singleMarker.setLatLng([lat, lng]);
                } else {
                    updateUserLocationMarker(lat, lng, accuracy);
                }
            }

            if (props.selectable) {
                emit('update:modelValue', { lat, lng });
            }
            isLocating.value = false;
        },
        (error) => {
            isLocating.value = false;
            if (!silent) {
                geoError.value = 'Gagal mengambil lokasi GPS: ' + error.message;
            } else if (lastBounds && lastBounds.length > 0) {
                resetMapBounds();
            }
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
};

watch(() => props.reports, () => {
    if (!props.selectable) {
        renderReportsMarkers(!hasLocatedUser && !props.autoLocate);
    }
}, { deep: true });

watch(() => props.modelValue, (newVal) => {
    if (props.selectable && singleMarker && newVal.lat && newVal.lng) {
        singleMarker.setLatLng([newVal.lat, newVal.lng]);
        if (map) {
            map.setView([newVal.lat, newVal.lng], Math.max(map.getZoom(), 15));
        }
    }
}, { deep: true });

onMounted(() => {
    initMap();
});

onBeforeUnmount(() => {
    if (resizeObserver) {
        resizeObserver.disconnect();
        resizeObserver = null;
    }
    if (map) {
        map.remove();
        map = null;
    }
});
</script>

<template>
    <div class="relative rounded-2xl overflow-hidden border-2 border-sky-200/80 shadow-lg shadow-sky-900/5 bg-sky-50">
        <div ref="mapContainer" :style="{ height: height, width: '100%' }"></div>

        <!-- Kontrol Mengambang Peta (GPS & Reset Tampilan) -->
        <div class="absolute top-3 right-3 z-20 flex flex-wrap items-center gap-2">
            <button
                v-if="!selectable && (reports.length > 0 || geofence)"
                type="button"
                @click="resetMapBounds"
                class="inline-flex items-center gap-1.5 px-3 py-2 bg-white/95 backdrop-blur-md text-slate-700 text-xs font-bold rounded-xl shadow-md border border-sky-200/80 hover:bg-sky-50 hover:text-blue-700 transition"
                title="Tampilkan seluruh titik laporan"
            >
                <Maximize2 class="w-3.5 h-3.5 text-cyan-600" />
                <span class="hidden sm:inline">Semua Titik</span>
            </button>

            <button
                type="button"
                @click="getCurrentLocation(false)"
                :disabled="isLocating"
                class="inline-flex items-center gap-1.5 px-3 py-2 bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-700 hover:to-cyan-700 text-white text-xs font-bold rounded-xl shadow-md shadow-blue-600/25 transition"
            >
                <Crosshair :class="['w-4 h-4 text-white', isLocating ? 'animate-spin' : '']" />
                <span>{{ isLocating ? 'Mendeteksi...' : (selectable ? 'Gunakan GPS Saya' : 'Lokasi Saya') }}</span>
            </button>
        </div>

        <!-- Badge Informasi Jumlah Titik / Leaflet Active -->
        <div v-if="!selectable" class="hidden sm:flex items-center gap-2 absolute bottom-3 left-3 z-20 bg-white/95 backdrop-blur-md px-3.5 py-1.5 rounded-xl text-xs text-slate-600 shadow-md border border-sky-200/80">
            <Layers class="w-3.5 h-3.5 text-cyan-600" />
            <span><strong class="text-slate-900">{{ reports.length }}</strong> titik laporan &bull; Zoom {{ activeZoom }}x</span>
        </div>

        <div v-if="geoError" class="absolute top-14 right-3 z-20 max-w-xs bg-rose-50 border border-rose-200 text-rose-800 px-3 py-2 rounded-xl text-xs shadow-md flex items-start justify-between gap-2">
            <span>{{ geoError }}</span>
            <button type="button" @click="geoError = ''" class="font-bold text-rose-600 hover:text-rose-800">&times;</button>
        </div>

        <div v-if="selectable" class="absolute bottom-3 left-3 z-20 bg-white/95 backdrop-blur-md px-3.5 py-1.5 rounded-xl text-xs text-slate-600 shadow-md border border-sky-200/80">
            <span class="font-bold text-blue-700">Petunjuk:</span> Klik peta atau geser pin biru untuk menentukan titik tepat.
        </div>
    </div>
</template>

<style>
.custom-map-pin {
    background: transparent;
    border: none;
}
</style>
