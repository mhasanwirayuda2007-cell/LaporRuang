<script setup>
import { ref, computed, nextTick, onMounted, onBeforeUnmount } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ReportMap from '@/Components/ReportMap.vue';
import { getCategoryTheme } from '@/utils/categoryTheme';
import {
    Camera,
    Trash2,
    Send,
    AlertCircle,
    Check,
    RefreshCw,
    X,
    Aperture,
    MapPin,
    ShieldAlert,
    CheckCircle2,
    Crosshair,
    FlaskConical,
} from 'lucide-vue-next';

const props = defineProps({
    categories: Array,
    wilayahList: Array,
    defaultWilayahId: {
        type: [Number, String],
        default: '',
    },
});

const page = usePage();
const serverDemoMode = computed(() => Boolean(page.props.demo_mode));
const demoDisabledByUser = ref(false);
const demoMode = computed(() => serverDemoMode.value && !demoDisabledByUser.value);
const region = computed(() => page.props.region || {
    full_name: 'Desa Suak, Kec. Sidomulyo, Kab. Lampung Selatan, Lampung 35353',
    center_lat: -5.628889,
    center_lng: 105.456111,
    radius_km: 3.5,
});

const geofence = computed(() => ({
    lat: Number(region.value.center_lat),
    lng: Number(region.value.center_lng),
    radiusMeters: Number(region.value.radius_km) * 1000,
}));

const form = useForm({
    photos: [],
    category_id: props.categories?.[0]?.id || '',
    lat: Number(region.value.center_lat),
    lng: Number(region.value.center_lng),
    user_lat: null,
    user_lng: null,
    address: '',
    wilayah_id: props.defaultWilayahId || '',
    description: '',
    disable_demo: false,
});

const locationStatus = ref('checking'); // 'checking' | 'allowed' | 'outside' | 'error'
const locationError = ref('');
const userDistanceKm = ref(null);

const haversineDistanceKm = (lat1, lng1, lat2, lng2) => {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const R = 6371;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return 2 * R * Math.asin(Math.min(1, Math.sqrt(a)));
};

const isPinInsideRegion = computed(() => {
    const dist = haversineDistanceKm(
        Number(form.lat),
        Number(form.lng),
        Number(region.value.center_lat),
        Number(region.value.center_lng)
    );
    return dist <= Number(region.value.radius_km);
});

const isUserInsideRegion = computed(() => demoMode.value || locationStatus.value === 'allowed');

const resetPinToRegionCenter = () => {
    form.lat = Number(region.value.center_lat);
    form.lng = Number(region.value.center_lng);
};

const useSimulatedLocation = () => {
    locationError.value = '';
    form.user_lat = Number(region.value.center_lat);
    form.user_lng = Number(region.value.center_lng);
    resetPinToRegionCenter();
    userDistanceKm.value = 0;
    locationStatus.value = 'demo';
};

const disableDemoMode = () => {
    demoDisabledByUser.value = true;
    form.disable_demo = true;
    form.user_lat = null;
    form.user_lng = null;
    userDistanceKm.value = null;
    verifyUserLocation();
};

const enableDemoMode = () => {
    demoDisabledByUser.value = false;
    form.disable_demo = false;
    useSimulatedLocation();
};

const verifyUserLocation = () => {
    locationError.value = '';
    if (!navigator.geolocation) {
        if (demoMode.value) {
            useSimulatedLocation();
            return;
        }
        locationStatus.value = 'error';
        locationError.value = 'Browser Anda tidak mendukung GPS/Geolocation untuk memverifikasi lokasi di Desa Suak.';
        return;
    }

    locationStatus.value = 'checking';
    navigator.geolocation.getCurrentPosition(
        (position) => {
            const uLat = Number(position.coords.latitude.toFixed(7));
            const uLng = Number(position.coords.longitude.toFixed(7));
            form.user_lat = uLat;
            form.user_lng = uLng;

            const dist = haversineDistanceKm(
                uLat,
                uLng,
                Number(region.value.center_lat),
                Number(region.value.center_lng)
            );
            userDistanceKm.value = dist;

            if (dist <= Number(region.value.radius_km)) {
                locationStatus.value = 'allowed';
                form.lat = uLat;
                form.lng = uLng;
            } else if (demoMode.value) {
                locationStatus.value = 'demo';
                resetPinToRegionCenter();
            } else {
                locationStatus.value = 'outside';
            }
        },
        (err) => {
            if (demoMode.value) {
                useSimulatedLocation();
                return;
            }
            locationStatus.value = 'error';
            locationError.value = 'Gagal memverifikasi lokasi GPS (' + err.message + '). Aktifkan izin lokasi browser agar dapat melapor.';
        },
        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
    );
};

onMounted(() => {
    if (demoMode.value) {
        useSimulatedLocation();
    } else {
        verifyUserLocation();
    }
});

const filePreviews = ref([]);
const photoError = ref('');
const isPermissionDenied = ref(false);
const videoEl = ref(null);
const canvasEl = ref(null);
const isCameraOpen = ref(false);
const isStartingCamera = ref(false);
const facingMode = ref('environment');
let mediaStream = null;

const photoValidationErrors = computed(() => {
    return Object.entries(form.errors)
        .filter(([key]) => key === 'photos' || key.startsWith('photos.'))
        .map(([, message]) => message);
});

const formatFileSize = (bytes) => {
    if (!bytes) return '';
    return bytes < 1024 * 1024
        ? `${Math.round(bytes / 1024)} KB`
        : `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const stopCamera = () => {
    if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop());
        mediaStream = null;
    }
    if (videoEl.value) {
        videoEl.value.srcObject = null;
    }
    isCameraOpen.value = false;
};

const startCamera = async () => {
    photoError.value = '';
    isPermissionDenied.value = false;
    if (form.photos.length >= 5) {
        photoError.value = 'Maksimal 5 foto per laporan.';
        return;
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        photoError.value = 'Browser atau koneksi ini tidak mendukung akses kamera langsung. Pastikan mengakses melalui localhost atau HTTPS.';
        return;
    }

    stopCamera();
    isStartingCamera.value = true;

    try {
        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: { ideal: facingMode.value },
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                },
                audio: false,
            });
        } catch (firstErr) {
            if (firstErr?.name === 'NotAllowedError' || firstErr?.name === 'PermissionDeniedError') {
                throw firstErr;
            }
            // Fallback bila kamera dengan facingMode tertentu tidak tersedia
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: true,
                audio: false,
            });
        }

        isCameraOpen.value = true;
        await nextTick();

        if (videoEl.value) {
            videoEl.value.srcObject = mediaStream;
            await videoEl.value.play();
        }
    } catch (err) {
        if (err?.name === 'NotAllowedError' || err?.name === 'PermissionDeniedError') {
            isPermissionDenied.value = true;
            photoError.value = 'Izin kamera ditolak oleh browser atau sistem perangkat.';
        } else if (err?.name === 'NotFoundError' || err?.name === 'DevicesNotFoundError') {
            photoError.value = 'Kamera tidak ditemukan pada perangkat ini.';
        } else if (err?.name === 'NotReadableError' || err?.name === 'TrackStartError') {
            photoError.value = 'Kamera sedang digunakan oleh aplikasi lain. Tutup aplikasi lain lalu coba lagi.';
        } else {
            photoError.value = 'Gagal membuka kamera: ' + (err?.message || 'Izin kamera ditolak atau kamera tidak ditemukan.');
        }
        stopCamera();
    } finally {
        isStartingCamera.value = false;
    }
};

const switchCamera = async () => {
    facingMode.value = facingMode.value === 'environment' ? 'user' : 'environment';
    await startCamera();
};

const capturePhoto = () => {
    photoError.value = '';
    if (!videoEl.value || !canvasEl.value) return;

    if (form.photos.length >= 5) {
        photoError.value = 'Maksimal 5 foto per laporan.';
        stopCamera();
        return;
    }

    const video = videoEl.value;
    const width = video.videoWidth || 1280;
    const height = video.videoHeight || 720;

    if (!width || !height) {
        photoError.value = 'Kamera belum siap. Tunggu sejenak lalu coba ambil foto lagi.';
        return;
    }

    const canvas = canvasEl.value;
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, width, height);

    canvas.toBlob(
        (blob) => {
            if (!blob) {
                photoError.value = 'Gagal mengambil gambar dari kamera.';
                return;
            }
            if (blob.size > 5 * 1024 * 1024) {
                photoError.value = 'Ukuran foto hasil tangkapan melebihi batas maksimal 5 MB.';
                return;
            }

            const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
            const file = new File([blob], `laporruang-${timestamp}.jpg`, { type: 'image/jpeg' });

            form.photos.push(file);
            filePreviews.value.push({
                name: file.name,
                size: formatFileSize(file.size),
                url: URL.createObjectURL(blob),
            });

            if (form.photos.length >= 5) {
                stopCamera();
            }
        },
        'image/jpeg',
        0.9
    );
};

const removePhoto = (index) => {
    const removed = filePreviews.value[index];
    if (removed?.url?.startsWith('blob:')) {
        URL.revokeObjectURL(removed.url);
    }
    form.photos.splice(index, 1);
    filePreviews.value.splice(index, 1);
};

onBeforeUnmount(() => {
    stopCamera();
    filePreviews.value.forEach((item) => {
        if (item?.url?.startsWith('blob:')) {
            URL.revokeObjectURL(item.url);
        }
    });
});

const mapCoordinates = computed({
    get: () => ({ lat: form.lat, lng: form.lng }),
    set: (coords) => {
        form.lat = coords.lat;
        form.lng = coords.lng;
    }
});

const descriptionLength = computed(() => (form.description || '').length);

const completionSteps = computed(() => [
    { label: 'Foto Bukti', done: form.photos.length >= 1 },
    { label: 'Kategori', done: Boolean(form.category_id) },
    { label: 'Titik Peta', done: isUserInsideRegion.value && isPinInsideRegion.value },
    { label: 'Deskripsi', done: descriptionLength.value >= 20 && descriptionLength.value <= 1000 },
]);

const submitReport = () => {
    form.post(route('reports.store'), {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Buat Laporan Masalah Lingkungan" />

    <PublicLayout>
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="mb-6">
                <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-blue-600 via-indigo-600 to-teal-500 p-6 sm:p-7 text-white shadow-xl shadow-blue-600/20">
                    <div class="pointer-events-none absolute -top-12 -right-12 w-48 h-48 rounded-full bg-white/15 blur-2xl"></div>
                    <div class="pointer-events-none absolute -bottom-12 left-10 w-44 h-44 rounded-full bg-cyan-300/20 blur-2xl"></div>
                    <div class="relative">
                        <Link :href="route('home')" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 hover:bg-white/25 text-xs font-bold text-white backdrop-blur-sm transition">
                            &larr; Kembali ke Peta Sebaran
                        </Link>
                        <h1 class="text-2xl sm:text-3xl font-black tracking-tight mt-3">
                            Form Pelaporan Masalah Lingkungan
                        </h1>
                        <p class="text-sm text-sky-100 mt-1.5 leading-relaxed">
                            Khusus wilayah <strong class="text-white">{{ region.full_name }}</strong>. Verifikasi lokasi GPS diperlukan untuk mengirim laporan.
                        </p>
                    </div>
                </div>

                <!-- Verifikasi Lokasi Wilayah Desa Suak -->
                <div class="mt-4 space-y-2.5">
                    <div
                        v-if="demoMode"
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900"
                    >
                        <div class="flex items-start gap-2.5">
                            <FlaskConical class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                            <span>
                                <strong>Mode Demo Aktif:</strong> Lokasi perangkat disimulasikan di pusat Desa Suak agar dapat diuji dari mana saja. Untuk membuat <strong>laporan asli</strong> dengan verifikasi GPS perangkat, nonaktifkan mode demo.
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="resetPinToRegionCenter"
                                class="px-3 py-1.5 rounded-lg border border-amber-300 bg-white hover:bg-amber-100/60 font-bold text-amber-900 transition"
                            >
                                Pusatkan Pin
                            </button>
                            <button
                                type="button"
                                @click="disableDemoMode"
                                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 font-bold text-white transition"
                            >
                                Nonaktifkan Mode Demo
                            </button>
                        </div>
                    </div>

                    <div
                        v-else-if="serverDemoMode && demoDisabledByUser"
                        class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-700"
                    >
                        <span>
                            <strong>Mode Laporan Asli Aktif:</strong> Menggunakan verifikasi GPS nyata wilayah Desa Suak.
                        </span>
                        <button
                            type="button"
                            @click="enableDemoMode"
                            class="font-bold text-blue-600 hover:underline shrink-0"
                        >
                            Aktifkan Mode Demo Lagi
                        </button>
                    </div>

                    <template v-if="!demoMode">
                    <div
                        v-if="locationStatus === 'checking'"
                        class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-blue-50 border border-blue-200 text-xs text-blue-800"
                    >
                        <div class="flex items-center gap-2.5 font-semibold">
                            <Crosshair class="w-4 h-4 text-blue-600 animate-spin shrink-0" />
                            <span>Sedang memverifikasi apakah Anda berada di wilayah {{ region.full_name }}...</span>
                        </div>
                    </div>

                    <div
                        v-else-if="locationStatus === 'allowed'"
                        class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800"
                    >
                        <div class="flex items-center gap-2.5">
                            <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0" />
                            <span>
                                <strong>Lokasi Terverifikasi:</strong> Anda berada di dalam wilayah Desa Suak
                                <span v-if="userDistanceKm !== null" class="text-emerald-700">({{ userDistanceKm.toFixed(2) }} km dari pusat desa)</span>.
                            </span>
                        </div>
                        <button type="button" @click="verifyUserLocation" class="font-bold underline hover:text-emerald-950">
                            Perbarui GPS
                        </button>
                    </div>

                    <div
                        v-else-if="locationStatus === 'outside'"
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl bg-red-50 border border-red-200 text-xs text-red-800"
                    >
                        <div class="flex items-start gap-2.5">
                            <ShieldAlert class="w-5 h-5 text-red-600 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-bold text-sm text-red-900">Anda Berada di Luar Wilayah Layanan</div>
                                <p class="mt-0.5 leading-relaxed">
                                    Posisi Anda terdeteksi sekitar <strong>{{ userDistanceKm?.toFixed(2) }} km</strong> dari pusat {{ region.full_name }}.
                                    Website ini hanya menerima laporan dari warga yang berada di wilayah <strong>Desa Suak, Kec. Sidomulyo</strong>.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="verifyUserLocation"
                            class="px-3.5 py-2 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl shrink-0 transition"
                        >
                            Periksa Ulang
                        </button>
                    </div>

                    <div
                        v-else
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900"
                    >
                        <div class="flex items-start gap-2.5">
                            <AlertCircle class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-bold text-sm">Verifikasi GPS Diperlukan</div>
                                <p class="mt-0.5">{{ locationError }}</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="verifyUserLocation"
                            class="px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl shrink-0 transition"
                        >
                            Aktifkan / Coba Lagi
                        </button>
                    </div>
                    </template>

                    <div v-if="form.errors.user_location || form.errors.user_lat" class="mt-2 text-xs font-bold text-red-600 flex items-center gap-1.5">
                        <AlertCircle class="w-4 h-4 shrink-0" />
                        <span>{{ form.errors.user_location || form.errors.user_lat }}</span>
                    </div>
                </div>

                <!-- 4-Step Live Checklist -->
                <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div
                        v-for="(step, i) in completionSteps"
                        :key="step.label"
                        :class="[
                            'px-3.5 py-2.5 rounded-xl border text-xs font-bold flex items-center gap-2 transition shadow-xs',
                            step.done
                                ? 'bg-gradient-to-r from-emerald-50 to-teal-50 border-emerald-300 text-emerald-800 shadow-emerald-500/10'
                                : 'bg-white/90 border-sky-200/80 text-slate-600'
                        ]"
                    >
                        <span
                            :class="[
                                'w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0',
                                step.done ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-xs' : 'bg-sky-100 text-blue-700'
                            ]"
                        >
                            <Check v-if="step.done" class="w-3 h-3 stroke-[3]" />
                            <span v-else>{{ i + 1 }}</span>
                        </span>
                        <span class="truncate">{{ step.label }}</span>
                    </div>
                </div>
            </div>

            <form @submit.prevent="submitReport" class="space-y-6">
                <!-- Bagian 1: Foto Bukti (Wajib 1 - 5 foto) -->
                <div class="relative overflow-hidden bg-white rounded-2xl p-6 border border-sky-200/80 shadow-md shadow-sky-900/5 space-y-4">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-500 via-cyan-500 to-sky-400"></div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-xl bg-gradient-to-br from-blue-600 to-cyan-500 text-white font-bold text-xs flex items-center justify-center shadow-sm shadow-blue-500/25">1</span>
                            <h2 class="text-base font-bold text-slate-900">Ambil Foto Bukti Langsung <span class="text-red-500">*</span></h2>
                        </div>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full" :class="form.photos.length >= 1 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500'">
                            {{ form.photos.length }} / 5 Foto
                        </span>
                    </div>

                    <p class="text-xs text-slate-500">
                        Ambil foto kejadian secara langsung melalui kamera perangkat Anda (maks. 5 foto). Unggah berkas dari galeri/file dinonaktifkan demi keaslian bukti.
                    </p>

                    <!-- Live Camera Viewfinder -->
                    <div v-if="isCameraOpen" class="relative rounded-2xl overflow-hidden bg-slate-950 border border-slate-800 shadow-md">
                        <video
                            ref="videoEl"
                            autoplay
                            playsinline
                            muted
                            class="w-full max-h-80 object-cover"
                        ></video>
                        <canvas ref="canvasEl" class="hidden"></canvas>

                        <div class="absolute top-3 left-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-red-600/90 text-white text-[11px] font-bold">
                            <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                            <span>Kamera Langsung</span>
                        </div>

                        <div class="absolute top-3 right-3 flex items-center gap-2">
                            <button
                                type="button"
                                @click="switchCamera"
                                class="p-2 rounded-xl bg-slate-900/75 hover:bg-slate-900 text-white border border-white/15 transition"
                                title="Ganti Kamera (Depan / Belakang)"
                            >
                                <RefreshCw class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="stopCamera"
                                class="p-2 rounded-xl bg-slate-900/75 hover:bg-slate-900 text-white border border-white/15 transition"
                                title="Tutup Kamera"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <div class="p-3 bg-slate-900/95 flex items-center justify-between gap-3">
                            <span class="text-[11px] text-slate-300">
                                Foto diambil: <strong class="text-white">{{ form.photos.length }} / 5</strong>
                            </span>
                            <button
                                type="button"
                                @click="capturePhoto"
                                class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold rounded-xl shadow-md transition active:scale-95"
                            >
                                <Aperture class="w-4 h-4" />
                                <span>Ambil Foto</span>
                            </button>
                        </div>
                    </div>

                    <!-- Preview Grid -->
                    <div v-if="filePreviews.length > 0" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div 
                            v-for="(preview, idx) in filePreviews" 
                            :key="idx" 
                            class="relative aspect-video rounded-xl overflow-hidden border border-slate-200 bg-slate-100 group"
                        >
                            <img :src="preview.url" :alt="preview.name" class="w-full h-full object-cover" />
                            <span v-if="preview.size" class="absolute bottom-1.5 left-1.5 px-2 py-0.5 bg-slate-900/75 text-white text-[10px] font-semibold rounded">
                                {{ preview.size }}
                            </span>
                            <button 
                                type="button" 
                                @click="removePhoto(idx)"
                                class="absolute top-1.5 right-1.5 p-1.5 bg-red-600 text-white rounded-lg opacity-90 hover:opacity-100 transition shadow-sm"
                                title="Hapus foto ini"
                            >
                                <Trash2 class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <!-- Open Camera Button (No File Picker / No Drag & Drop) -->
                    <div v-if="!isCameraOpen && form.photos.length < 5">
                        <button
                            type="button"
                            @click="startCamera"
                            :disabled="isStartingCamera"
                            class="w-full flex flex-col items-center justify-center p-7 border-2 border-dashed border-sky-300 bg-gradient-to-br from-sky-50/60 via-white to-cyan-50/50 hover:border-cyan-500 hover:from-sky-50 hover:to-cyan-50 rounded-2xl cursor-pointer transition disabled:opacity-60 group"
                        >
                            <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-600 to-cyan-500 text-white shadow-md shadow-blue-500/25 flex items-center justify-center mb-3 group-hover:scale-105 transition">
                                <Camera class="w-7 h-7" />
                            </div>
                            <span class="text-sm font-bold text-slate-800">
                                {{ isStartingCamera ? 'Mengaktifkan Kamera...' : 'Ketuk untuk Buka Kamera Langsung' }}
                            </span>
                            <span class="text-[11px] text-slate-500 mt-1">
                                Hanya foto langsung dari kamera yang diizinkan (maks. 5 foto)
                            </span>
                        </button>
                    </div>

                    <div v-if="photoError" class="rounded-xl bg-red-50 border border-red-200 p-3.5 text-xs text-red-700 space-y-1.5">
                        <div class="font-bold flex items-center gap-1.5">
                            <AlertCircle class="w-4 h-4 shrink-0 text-red-600" />
                            <span>{{ photoError }}</span>
                        </div>
                        <ul v-if="isPermissionDenied" class="list-disc pl-5 space-y-0.5 text-[11px] text-red-600">
                            <li>Klik ikon <strong>pengaturan situs / gembok</strong> di sebelah kiri alamat URL browser, lalu ubah <strong>Kamera (Camera)</strong> menjadi <strong>Izinkan (Allow)</strong> dan muat ulang halaman.</li>
                            <li>Jika di laptop Windows: buka <strong>Settings &rarr; Privacy &amp; security &rarr; Camera</strong> dan pastikan akses kamera aktif, serta pastikan kamera tidak tertutup/dimatikan tombol privasi laptop.</li>
                            <li>Jika di HP membuka link dari WhatsApp/Instagram, buka link menggunakan browser <strong>Chrome</strong> atau <strong>Safari</strong> langsung.</li>
                        </ul>
                    </div>

                    <div v-for="(err, idx) in photoValidationErrors" :key="idx" class="text-xs font-semibold text-red-600 flex items-center gap-1">
                        <AlertCircle class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ err }}</span>
                    </div>
                </div>

                <!-- Bagian 2: Kategori Masalah -->
                <div class="relative overflow-hidden bg-white rounded-2xl p-6 border border-indigo-200/80 shadow-md shadow-indigo-900/5 space-y-4">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500"></div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-xl bg-gradient-to-br from-indigo-600 to-purple-500 text-white font-bold text-xs flex items-center justify-center shadow-sm shadow-indigo-500/25">2</span>
                        <h2 class="text-base font-bold text-slate-900">Pilih Kategori Masalah <span class="text-red-500">*</span></h2>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <button 
                            type="button" 
                            v-for="cat in categories" 
                            :key="cat.id"
                            @click="form.category_id = cat.id"
                            :class="[
                                'p-3.5 rounded-2xl border text-left transition flex flex-col justify-between h-28 group',
                                form.category_id === cat.id 
                                    ? getCategoryTheme(cat.slug).cardSelected
                                    : 'border-slate-200 hover:border-indigo-300 bg-white hover:shadow-sm'
                            ]"
                        >
                            <div class="flex items-center justify-between w-full">
                                <div :class="['w-8 h-8 rounded-xl flex items-center justify-center transition', form.category_id === cat.id ? getCategoryTheme(cat.slug).iconBg : getCategoryTheme(cat.slug).softIconBg]">
                                    <component :is="getCategoryTheme(cat.slug).icon" class="w-4 h-4" />
                                </div>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                    SLA {{ cat.sla_hours }}j
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="text-sm font-bold text-slate-800 leading-tight">{{ cat.name }}</span>
                                <div v-if="form.category_id === cat.id" :class="['w-5 h-5 rounded-full flex items-center justify-center shrink-0', getCategoryTheme(cat.slug).iconBg]">
                                    <Check class="w-3 h-3 stroke-[3]" />
                                </div>
                            </div>
                        </button>
                    </div>

                    <div v-if="form.errors.category_id" class="text-xs font-semibold text-red-600">
                        {{ form.errors.category_id }}
                    </div>
                </div>

                <!-- Bagian 3: Titik Lokasi Peta (Wajib) -->
                <div class="relative overflow-hidden bg-white rounded-2xl p-6 border border-teal-200/80 shadow-md shadow-teal-900/5 space-y-4">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-teal-500 via-emerald-500 to-cyan-500"></div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-xl bg-gradient-to-br from-teal-500 to-emerald-600 text-white font-bold text-xs flex items-center justify-center shadow-sm shadow-teal-500/25">3</span>
                            <h2 class="text-base font-bold text-slate-900">Tentukan Lokasi Kejadian <span class="text-red-500">*</span></h2>
                        </div>
                        <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-teal-50 text-teal-800 border border-teal-200">
                            {{ form.lat.toFixed(4) }}, {{ form.lng.toFixed(4) }}
                        </span>
                    </div>

                    <p class="text-xs text-slate-500">
                        Gunakan tombol "Gunakan GPS Saya" atau ketuk peta dan geser penanda untuk menentukan titik yang tepat.
                    </p>

                    <!-- Interactive Selectable Map -->
                    <ReportMap 
                        selectable 
                        v-model="mapCoordinates" 
                        :center="[region.center_lat, region.center_lng]"
                        :zoom="14"
                        :geofence="geofence"
                        :auto-locate="!demoMode"
                        height="320px" 
                    />

                    <div v-if="!isPinInsideRegion" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <AlertCircle class="w-4 h-4 shrink-0 text-red-600" />
                            <span>Titik pin di peta berada di luar batas wilayah Desa Suak. Geser pin kembali ke dalam lingkaran biru.</span>
                        </div>
                        <button
                            type="button"
                            @click="resetPinToRegionCenter"
                            class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-[11px] font-bold rounded-lg transition shrink-0"
                        >
                            Pusatkan ke Desa Suak
                        </button>
                    </div>

                    <div v-if="form.errors.lat || form.errors.lng" class="text-xs font-semibold text-red-600 flex items-center gap-1">
                        <AlertCircle class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ form.errors.lat || form.errors.lng }}</span>
                    </div>

                    <!-- Detail Alamat & Wilayah Tetap -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Patokan Alamat / Dusun</label>
                            <input 
                                v-model="form.address" 
                                type="text" 
                                placeholder="Cth: Dusun II, Jl. Poros Desa Suak" 
                                class="w-full text-xs bg-slate-50/70 border border-slate-200 rounded-xl p-2.5 focus:bg-white focus:border-blue-500 focus:ring-blue-500/20"
                            />
                            <div v-if="form.errors.address" class="text-xs font-semibold text-red-600 mt-1">{{ form.errors.address }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Wilayah Layanan</label>
                            <div class="w-full text-xs bg-slate-100 border border-slate-200 rounded-xl p-2.5 text-slate-700 font-semibold flex items-center gap-1.5">
                                <MapPin class="w-3.5 h-3.5 text-blue-600 shrink-0" />
                                <span class="truncate">{{ region.full_name }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bagian 4: Keterangan Masalah (Wajib 20-1000 karakter) -->
                <div class="relative overflow-hidden bg-white rounded-2xl p-6 border border-amber-200/80 shadow-md shadow-amber-900/5 space-y-4">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500"></div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white font-bold text-xs flex items-center justify-center shadow-sm shadow-amber-500/25">4</span>
                            <h2 class="text-base font-bold text-slate-900">Keterangan Detail Masalah <span class="text-red-500">*</span></h2>
                        </div>
                        <span 
                            class="text-xs font-bold px-2.5 py-1 rounded-full"
                            :class="descriptionLength >= 20 && descriptionLength <= 1000 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500'"
                        >
                            {{ descriptionLength }} / 1.000 Karakter (Min. 20)
                        </span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Deskripsi Lengkap <span class="text-red-500">*</span></label>
                        <textarea 
                            v-model="form.description" 
                            rows="4" 
                            placeholder="Jelaskan kondisi masalah, dampak terhadap lalu lintas/warga sekitar, dan perkiraan waktu kejadian..."
                            class="w-full text-xs bg-slate-50/70 border border-slate-200 rounded-xl p-3 focus:bg-white focus:border-blue-500 focus:ring-blue-500/20"
                        ></textarea>
                        <div v-if="form.errors.description" class="text-xs font-semibold text-red-600 mt-1">
                            {{ form.errors.description }}
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button 
                        type="submit" 
                        :disabled="form.processing || !isUserInsideRegion || !isPinInsideRegion || form.photos.length === 0 || descriptionLength < 20"
                        class="w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-blue-600 via-indigo-600 to-teal-500 hover:from-blue-700 hover:via-indigo-700 hover:to-teal-600 disabled:from-slate-300 disabled:via-slate-300 disabled:to-slate-300 text-white font-extrabold text-base shadow-xl shadow-blue-600/25 disabled:shadow-none transition flex items-center justify-center gap-2 cursor-pointer disabled:cursor-not-allowed active:scale-[0.99]"
                    >
                        <Send class="w-5 h-5" />
                        <span>
                            {{
                                form.processing
                                    ? 'Sedang Mengirim Laporan...'
                                    : !isUserInsideRegion
                                        ? 'Pelaporan Hanya untuk Wilayah Desa Suak'
                                        : !isPinInsideRegion
                                            ? 'Titik Peta Harus di Wilayah Desa Suak'
                                            : 'Kirim Laporan Sekarang'
                            }}
                        </span>
                    </button>
                    <p class="text-center text-[11px] text-slate-400 mt-2">
                        Dengan mengirimkan laporan, Anda menyetujui pemrosesan data publik sesuai ketentuan perlindungan privasi.
                    </p>
                </div>
            </form>
        </div>
    </PublicLayout>
</template>
