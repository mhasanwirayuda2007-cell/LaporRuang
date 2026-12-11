<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ReportMap from '@/Components/ReportMap.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import MotionCard from '@/Components/MotionCard.vue';
import { getCategoryTheme } from '@/utils/categoryTheme';
import {
    PlusCircle,
    Filter,
    MapPin,
    Calendar,
    Layers,
    ArrowRight,
    Search,
    AlertCircle,
    FileText,
    Clock,
    Wrench,
    CheckCircle2,
    Camera,
    Navigation,
    RotateCcw,
} from 'lucide-vue-next';

const props = defineProps({
    reports: Array,
    categories: Array,
    wilayahList: Array,
    filters: Object,
    stats: Object,
});

const page = usePage();
const demoMode = computed(() => Boolean(page.props.demo_mode));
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

const mapRef = ref(null);
const selectedCategory = ref(props.filters.category || '');
const selectedStatus = ref(props.filters.status || '');
const selectedWilayah = ref(props.filters.wilayah_id || '');
const searchQuery = ref(props.filters.q || '');

const hasActiveFilters = computed(() =>
    Boolean(selectedCategory.value || selectedStatus.value || selectedWilayah.value || searchQuery.value)
);

const latestReports = computed(() => (props.reports || []).slice(0, 3));

const applyFilters = () => {
    router.get(route('home'), {
        category: selectedCategory.value || undefined,
        status: selectedStatus.value || undefined,
        wilayah_id: selectedWilayah.value || undefined,
        q: searchQuery.value || undefined,
    }, { preserveState: true, replace: true });
};

const selectCategoryChip = (slug) => {
    selectedCategory.value = selectedCategory.value === slug ? '' : slug;
    applyFilters();
};

const resetFilters = () => {
    selectedCategory.value = '';
    selectedStatus.value = '';
    selectedWilayah.value = '';
    searchQuery.value = '';
    applyFilters();
};

const focusOnMap = (report) => {
    const mapSection = document.getElementById('peta-sebaran');
    if (mapSection) {
        mapSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    setTimeout(() => {
        mapRef.value?.focusReport(report);
    }, 250);
};

const formatDate = (isoString) => {
    if (!isoString) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(new Date(isoString));
};
</script>

<template>
    <Head title="Peta Sebaran Laporan Masalah Lingkungan" />

    <PublicLayout>
        <!-- Hero Section -->
        <section class="relative overflow-hidden bg-gradient-to-br from-sky-100/80 via-indigo-50/50 to-teal-100/70 border-b border-sky-200/60 py-10 sm:py-14">
            <!-- Decorative Ambient Color Orbs -->
            <div class="pointer-events-none absolute -top-24 -left-20 w-80 h-80 rounded-full bg-blue-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 right-10 w-80 h-80 rounded-full bg-teal-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute top-10 right-1/3 w-64 h-64 rounded-full bg-amber-300/15 blur-3xl"></div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                    <div class="lg:col-span-7 space-y-5">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-white/90 text-blue-800 border border-cyan-200/90 shadow-sm shadow-cyan-500/10">
                            <Layers class="w-3.5 h-3.5 text-cyan-600" />
                            <span>Khusus Wilayah {{ region.full_name }}</span>
                        </div>

                        <h1 class="text-3xl sm:text-4xl lg:text-[2.85rem] font-extrabold text-slate-900 tracking-tight leading-[1.13]">
                            Laporkan Masalah Lingkungan
                            <span class="bg-gradient-to-r from-blue-600 via-cyan-600 to-teal-500 bg-clip-text text-transparent">Desa Suak.</span>
                        </h1>

                        <p class="text-base text-slate-600 max-w-2xl leading-relaxed">
                            Portal resmi pelaporan warga <strong class="text-slate-900">Desa Suak, Kec. Sidomulyo, Kab. Lampung Selatan 35353</strong>. Jalan rusak, lampu padam, sampah, atau genangan &mdash; laporkan langsung dari lokasi dalam <strong class="text-blue-700 font-bold">&lt; 90 detik</strong>.
                        </p>

                        <div class="pt-1 flex flex-wrap items-center gap-3">
                            <Link
                                :href="route('reports.create')"
                                class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-blue-600 via-indigo-600 to-cyan-600 hover:from-blue-700 hover:via-indigo-700 hover:to-cyan-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-blue-600/25 transition transform active:scale-[0.98]"
                            >
                                <PlusCircle class="w-4 h-4" />
                                <span>Buat Laporan Baru</span>
                            </Link>
                            <a
                                href="#peta-sebaran"
                                class="inline-flex items-center gap-2 px-5 py-3 bg-white/90 hover:bg-white text-cyan-800 text-sm font-bold rounded-xl border border-cyan-200/90 shadow-sm hover:shadow transition"
                            >
                                <MapPin class="w-4 h-4 text-cyan-600" />
                                <span>Jelajahi Peta Sebaran</span>
                            </a>
                        </div>

                        <!-- 3-Step Mini Guide -->
                        <div class="pt-2 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div class="flex items-center gap-3 bg-white/90 backdrop-blur-sm border border-sky-200/80 rounded-2xl px-3.5 py-3 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-500 to-cyan-500 text-white shadow-sm shadow-blue-500/25 flex items-center justify-center shrink-0">
                                    <Camera class="w-4 h-4" />
                                </div>
                                <div>
                                    <div class="font-bold text-slate-800">1. Foto &amp; Pin Peta</div>
                                    <div class="text-[11px] text-slate-500">Titik GPS akurat</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 bg-white/90 backdrop-blur-sm border border-amber-200/80 rounded-2xl px-3.5 py-3 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-sm shadow-amber-500/25 flex items-center justify-center shrink-0">
                                    <Wrench class="w-4 h-4" />
                                </div>
                                <div>
                                    <div class="font-bold text-slate-800">2. Tindak Lanjut</div>
                                    <div class="text-[11px] text-slate-500">Terpantau target SLA</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 bg-white/90 backdrop-blur-sm border border-emerald-200/80 rounded-2xl px-3.5 py-3 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-500 text-white shadow-sm shadow-emerald-500/25 flex items-center justify-center shrink-0">
                                    <CheckCircle2 class="w-4 h-4" />
                                </div>
                                <div>
                                    <div class="font-bold text-slate-800">3. Bukti Transparan</div>
                                    <div class="text-[11px] text-slate-500">Foto hasil penanganan</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="lg:col-span-5 grid grid-cols-2 gap-4">
                        <MotionCard :delay="0" class="rounded-2xl">
                            <div class="relative overflow-hidden bg-gradient-to-br from-white via-indigo-50/45 to-blue-50/75 p-5 rounded-2xl border border-indigo-200/80 shadow-sm hover:shadow-md transition">
                                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-blue-500"></div>
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-700">Total Laporan</span>
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-blue-600 text-white shadow-md shadow-indigo-500/20 flex items-center justify-center">
                                        <FileText class="w-4 h-4" />
                                    </div>
                                </div>
                                <div class="text-3xl font-extrabold text-slate-900 mt-3 tabular-nums">{{ stats?.total || 0 }}</div>
                                <div class="text-xs text-indigo-600/80 font-medium mt-1">Tercatat di sistem</div>
                            </div>
                        </MotionCard>

                        <MotionCard :delay="0.06" class="rounded-2xl">
                            <div class="relative overflow-hidden bg-gradient-to-br from-white via-rose-50/55 to-orange-50/65 p-5 rounded-2xl border border-rose-200/80 shadow-sm hover:shadow-md transition">
                                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-rose-500 to-orange-500"></div>
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Baru Melapor</span>
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-rose-500 to-orange-500 text-white shadow-md shadow-rose-500/20 flex items-center justify-center">
                                        <Clock class="w-4 h-4" />
                                    </div>
                                </div>
                                <div class="text-3xl font-extrabold text-rose-700 mt-3 tabular-nums">{{ stats?.diterima || 0 }}</div>
                                <div class="text-xs text-rose-600/80 font-medium mt-1">Antrean verifikasi</div>
                            </div>
                        </MotionCard>

                        <MotionCard :delay="0.12" class="rounded-2xl">
                            <div class="relative overflow-hidden bg-gradient-to-br from-white via-sky-50/60 to-cyan-50/75 p-5 rounded-2xl border border-cyan-200/80 shadow-sm hover:shadow-md transition">
                                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-500 to-cyan-500"></div>
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-700">Sedang Diproses</span>
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-md shadow-sky-500/20 flex items-center justify-center">
                                        <Wrench class="w-4 h-4" />
                                    </div>
                                </div>
                                <div class="text-3xl font-extrabold text-cyan-700 mt-3 tabular-nums">{{ stats?.proses || 0 }}</div>
                                <div class="text-xs text-cyan-700/80 font-medium mt-1">Penanganan lapangan</div>
                            </div>
                        </MotionCard>

                        <MotionCard :delay="0.18" class="rounded-2xl">
                            <div class="relative overflow-hidden bg-gradient-to-br from-white via-emerald-50/60 to-teal-50/75 p-5 rounded-2xl border border-emerald-200/80 shadow-sm hover:shadow-md transition">
                                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Selesai</span>
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-500/20 flex items-center justify-center">
                                        <CheckCircle2 class="w-4 h-4" />
                                    </div>
                                </div>
                                <div class="flex items-baseline gap-2 mt-3">
                                    <span class="text-3xl font-extrabold text-emerald-700 tabular-nums">{{ stats?.selesai || 0 }}</span>
                                    <span class="text-[11px] font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-500 px-2.5 py-0.5 rounded-full shadow-xs tabular-nums">
                                        {{ stats?.completion_rate ?? 0 }}%
                                    </span>
                                </div>
                                <div class="text-xs text-emerald-700/80 font-medium mt-1">Dengan bukti foto</div>
                            </div>
                        </MotionCard>
                    </div>
                </div>
            </div>
        </section>

        <!-- Map & Feed Section -->
        <section id="peta-sebaran" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
            <!-- Unified Filter & Category Toolbar -->
            <div class="bg-white/95 backdrop-blur-md p-4 sm:p-5 rounded-2xl border border-sky-200/70 shadow-md shadow-sky-900/5 space-y-3.5">
                <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                    <div class="flex items-center gap-2 text-slate-800 font-bold text-sm shrink-0">
                        <span class="w-7 h-7 rounded-lg bg-gradient-to-br from-blue-500 to-cyan-500 text-white flex items-center justify-center shadow-xs">
                            <Filter class="w-3.5 h-3.5" />
                        </span>
                        <span>Filter Sebaran:</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 flex-1">
                        <select
                            v-model="selectedCategory"
                            @change="applyFilters"
                            class="text-xs bg-sky-50/50 border border-sky-200/80 rounded-xl py-2.5 px-3 focus:bg-white focus:border-cyan-500 focus:ring-cyan-500/20 font-semibold text-slate-700"
                        >
                            <option value="">Semua Kategori</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.slug">{{ cat.name }}</option>
                        </select>

                        <select
                            v-model="selectedStatus"
                            @change="applyFilters"
                            class="text-xs bg-sky-50/50 border border-sky-200/80 rounded-xl py-2.5 px-3 focus:bg-white focus:border-cyan-500 focus:ring-cyan-500/20 font-semibold text-slate-700"
                        >
                            <option value="">Semua Status</option>
                            <option value="diterima">Baru Melapor (Merah)</option>
                            <option value="diverifikasi">Diverifikasi (Indigo)</option>
                            <option value="ditindaklanjuti">Ditindaklanjuti (Biru Cyan)</option>
                            <option value="selesai">Sudah Selesai (Hijau)</option>
                            <option value="ditolak">Ditolak (Abu-abu)</option>
                        </select>

                        <div class="text-xs bg-gradient-to-r from-teal-50 to-cyan-50 border border-teal-200/80 rounded-xl py-2.5 px-3 font-semibold text-teal-800 flex items-center gap-1.5 truncate">
                            <MapPin class="w-3.5 h-3.5 text-teal-600 shrink-0" />
                            <span class="truncate">Desa Suak, Sidomulyo 35353</span>
                        </div>

                        <div class="relative flex items-center">
                            <input
                                v-model="searchQuery"
                                @keydown.enter="applyFilters"
                                type="text"
                                placeholder="Cari nomor, jalan, masalah..."
                                class="w-full text-xs bg-sky-50/50 border border-sky-200/80 rounded-xl py-2.5 pl-8 pr-14 focus:bg-white focus:border-cyan-500 focus:ring-cyan-500/20 text-slate-700"
                            />
                            <Search class="w-3.5 h-3.5 text-cyan-600 absolute left-3" />
                            <button
                                type="button"
                                @click="applyFilters"
                                class="absolute right-1.5 px-2.5 py-1 bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-700 hover:to-cyan-700 text-white text-[11px] font-bold rounded-lg shadow-xs transition"
                            >
                                Cari
                            </button>
                        </div>
                    </div>

                    <button
                        v-if="hasActiveFilters"
                        @click="resetFilters"
                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-bold text-rose-700 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl shrink-0 transition"
                    >
                        <RotateCcw class="w-3.5 h-3.5" />
                        <span>Reset</span>
                    </button>
                </div>

                <!-- Category Quick Chips -->
                <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        @click="selectCategoryChip('')"
                        :class="[
                            'px-3.5 py-1.5 rounded-full text-xs font-bold border transition',
                            !selectedCategory
                                ? 'bg-gradient-to-r from-slate-800 to-indigo-900 text-white border-transparent shadow-md shadow-slate-900/15'
                                : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'
                        ]"
                    >
                        Semua ({{ stats?.total || 0 }})
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat.id"
                        type="button"
                        @click="selectCategoryChip(cat.slug)"
                        :class="[
                            'px-3.5 py-1.5 rounded-full text-xs font-bold border transition inline-flex items-center gap-1.5',
                            selectedCategory === cat.slug
                                ? getCategoryTheme(cat.slug).chipActive
                                : getCategoryTheme(cat.slug).chipIdle
                        ]"
                    >
                        <component
                            :is="getCategoryTheme(cat.slug).icon"
                            class="w-3.5 h-3.5 shrink-0"
                        />
                        <span>{{ cat.name }}</span>
                        <span
                            :class="[
                                'px-1.5 py-0.2 rounded-full text-[10px] tabular-nums font-extrabold',
                                selectedCategory === cat.slug ? 'bg-white/25 text-white' : getCategoryTheme(cat.slug).softIconBg
                            ]"
                        >
                            {{ cat.reports_count ?? 0 }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Interactive Leaflet Map Container -->
            <div class="space-y-3">
                <div class="p-1 rounded-[1.15rem] bg-gradient-to-r from-blue-500/20 via-cyan-500/20 to-emerald-500/20 shadow-sm">
                    <ReportMap
                        ref="mapRef"
                        :reports="reports"
                        :center="[region.center_lat, region.center_lng]"
                        :zoom="14"
                        :geofence="geofence"
                        :auto-locate="!demoMode"
                        height="480px"
                    />
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600 bg-white/95 px-4 py-3 rounded-2xl border border-sky-100 shadow-sm">
                    <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                        <span class="font-extrabold text-slate-800">Legenda Peta:</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200/80 font-semibold"><span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span>Baru Melapor</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200/80 font-semibold"><span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>Diverifikasi</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-sky-50 text-cyan-800 border border-cyan-200/80 font-semibold"><span class="w-2.5 h-2.5 rounded-full bg-sky-600"></span>Diproses</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 font-semibold"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>Sudah Selesai</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 border border-slate-200 font-semibold"><span class="w-2.5 h-2.5 rounded-full bg-slate-500"></span>Ditolak</span>
                    </div>
                    <span class="text-[11px] text-slate-400">Klik pin pada peta untuk melihat detail laporan</span>
                </div>
            </div>

            <!-- Report Cards Grid -->
            <div class="pt-4">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Daftar Laporan Terkini</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Menampilkan <span class="font-semibold text-blue-700">{{ latestReports.length }}</span> laporan terbaru (dari <span class="font-semibold text-slate-700">{{ reports.length }}</span> titik pada peta)
                        </p>
                    </div>
                    <Link
                        :href="route('reports.create')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-600 text-white hover:from-blue-700 hover:to-cyan-700 text-xs font-bold shadow-sm shadow-blue-600/20 transition"
                    >
                        <PlusCircle class="w-3.5 h-3.5" />
                        <span>Tambah Laporan</span>
                    </Link>
                </div>

                <div v-if="latestReports.length === 0" class="bg-white rounded-2xl p-12 text-center border border-sky-200/70 shadow-sm">
                    <AlertCircle class="w-12 h-12 text-cyan-300 mx-auto mb-3" />
                    <h3 class="text-base font-bold text-slate-700">Tidak ada laporan yang sesuai</h3>
                    <p class="text-xs text-slate-500 mt-1">Coba ubah kriteria filter atau jadilah yang pertama melaporkan masalah di area ini.</p>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <MotionCard
                        v-for="(rep, index) in latestReports"
                        :key="rep.id"
                        :delay="Math.min(index * 0.06, 0.3)"
                        as="article"
                        class="bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:shadow-xl hover:shadow-sky-900/10 hover:-translate-y-1 hover:border-cyan-300/80 transition-all duration-200 overflow-hidden flex flex-col justify-between group"
                    >
                        <div>
                            <div :class="['h-1.5 w-full bg-gradient-to-r', getCategoryTheme(rep.category?.slug).topBar]"></div>
                            <!-- Uniform Height Media Area -->
                            <div class="h-44 bg-slate-100 overflow-hidden relative border-b border-slate-100">
                                <img
                                    v-if="rep.photos && rep.photos.length > 0"
                                    :src="rep.photos[0].url"
                                    :alt="rep.title"
                                    class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                    loading="lazy"
                                />
                                <div v-else class="w-full h-full bg-gradient-to-br from-sky-50 via-indigo-50/70 to-teal-50 flex flex-col items-center justify-center gap-2 text-slate-400">
                                    <div :class="['w-11 h-11 rounded-2xl flex items-center justify-center', getCategoryTheme(rep.category?.slug).iconBg]">
                                        <MapPin class="w-5 h-5" />
                                    </div>
                                    <span class="text-[11px] font-mono text-slate-500">{{ Number(rep.lat).toFixed(4) }}, {{ Number(rep.lng).toFixed(4) }}</span>
                                </div>

                                <span v-if="rep.category" :class="['absolute top-3 left-3 inline-flex items-center gap-1.5 backdrop-blur-md text-[11px] font-bold px-2.5 py-1 rounded-full shadow-sm border', getCategoryTheme(rep.category?.slug).badge]">
                                    <component :is="getCategoryTheme(rep.category?.slug).icon" class="w-3 h-3 shrink-0" />
                                    <span>{{ rep.category.name }}</span>
                                </span>

                                <span v-if="rep.photos && rep.photos.length > 0" class="absolute bottom-2.5 right-2.5 bg-slate-900/75 backdrop-blur-sm text-white text-[10px] font-semibold px-2.5 py-0.5 rounded-full">
                                    {{ rep.photos.length }} Foto
                                </span>
                            </div>

                            <div class="p-5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md tracking-wide font-mono">
                                        {{ rep.report_no }}
                                    </span>
                                    <StatusBadge :status="rep.status" :isOverdue="rep.is_overdue" size="sm" />
                                </div>

                                <h3 class="text-base font-bold text-slate-900 group-hover:text-blue-700 transition line-clamp-2 leading-snug pt-0.5">
                                    {{ rep.title || rep.description.substring(0, 50) + '...' }}
                                </h3>

                                <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                    {{ rep.description }}
                                </p>
                            </div>
                        </div>

                        <div class="px-5 py-3.5 bg-gradient-to-r from-sky-50/50 via-slate-50/70 to-teal-50/40 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 text-slate-700 font-semibold truncate">
                                    <MapPin class="w-3.5 h-3.5 text-cyan-600 shrink-0" />
                                    <span class="truncate">{{ rep.address || rep.wilayah?.nama || 'Lokasi peta' }}</span>
                                </div>
                                <div class="flex items-center gap-1 text-[11px] text-slate-400 mt-0.5">
                                    <Calendar class="w-3 h-3 text-indigo-400 shrink-0" />
                                    <span>{{ formatDate(rep.reported_at) }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click="focusOnMap(rep)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-white border border-sky-200 font-bold text-cyan-700 hover:bg-sky-50 hover:border-cyan-300 transition"
                                    title="Fokuskan peta ke lokasi laporan ini"
                                >
                                    <Navigation class="w-3 h-3" />
                                    <span>Peta</span>
                                </button>
                                <Link
                                    :href="route('reports.show', rep.report_no)"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-700 hover:to-cyan-700 text-white font-bold shadow-sm shadow-blue-600/20 transition"
                                >
                                    <span>Lacak</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>
                        </div>
                    </MotionCard>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
