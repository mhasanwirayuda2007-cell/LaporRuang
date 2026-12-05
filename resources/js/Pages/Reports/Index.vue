<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ReportMap from '@/Components/ReportMap.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import MotionCard from '@/Components/MotionCard.vue';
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
        <section class="bg-gradient-to-b from-blue-50/70 via-white to-slate-50 border-b border-slate-200/80 py-10 sm:py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                    <div class="lg:col-span-7 space-y-5">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-blue-100/80 text-blue-800 border border-blue-200/80">
                            <Layers class="w-3.5 h-3.5 text-blue-600" />
                            <span>Khusus Wilayah {{ region.full_name }}</span>
                        </div>

                        <h1 class="text-3xl sm:text-4xl lg:text-[2.75rem] font-extrabold text-slate-900 tracking-tight leading-[1.15]">
                            Laporkan Masalah Lingkungan <span class="text-blue-600">Desa Suak.</span>
                        </h1>

                        <p class="text-base text-slate-600 max-w-2xl leading-relaxed">
                            Portal resmi pelaporan warga <strong class="text-slate-900">Desa Suak, Kec. Sidomulyo, Kab. Lampung Selatan 35353</strong>. Jalan rusak, lampu padam, sampah, atau genangan &mdash; laporkan langsung dari lokasi dalam <strong class="text-slate-900 font-bold">&lt; 90 detik</strong>.
                        </p>

                        <div class="pt-1 flex flex-wrap items-center gap-3">
                            <Link
                                :href="route('reports.create')"
                                class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-md shadow-blue-600/20 transition transform active:scale-[0.98]"
                            >
                                <PlusCircle class="w-4 h-4" />
                                <span>Buat Laporan Baru</span>
                            </Link>
                            <a
                                href="#peta-sebaran"
                                class="inline-flex items-center gap-2 px-5 py-3 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl border border-slate-300/90 shadow-sm transition"
                            >
                                <MapPin class="w-4 h-4 text-blue-600" />
                                <span>Jelajahi Peta Sebaran</span>
                            </a>
                        </div>

                        <!-- 3-Step Mini Guide -->
                        <div class="pt-2 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div class="flex items-center gap-3 bg-white border border-slate-200/80 rounded-xl px-3.5 py-2.5 shadow-sm">
                                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                    <Camera class="w-4 h-4" />
                                </div>
                                <div>
                                    <div class="font-bold text-slate-800">1. Foto &amp; Pin Peta</div>
                                    <div class="text-[11px] text-slate-500">Titik GPS akurat</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 bg-white border border-slate-200/80 rounded-xl px-3.5 py-2.5 shadow-sm">
                                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                                    <Wrench class="w-4 h-4" />
                                </div>
                                <div>
                                    <div class="font-bold text-slate-800">2. Tindak Lanjut</div>
                                    <div class="text-[11px] text-slate-500">Terpantau target SLA</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 bg-white border border-slate-200/80 rounded-xl px-3.5 py-2.5 shadow-sm">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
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
                            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Laporan</span>
                                    <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center">
                                        <FileText class="w-4 h-4" />
                                    </div>
                                </div>
                                <div class="text-3xl font-extrabold text-slate-900 mt-3 tabular-nums">{{ stats?.total || 0 }}</div>
                                <div class="text-xs text-slate-400 mt-1">Tercatat di sistem</div>
                            </div>
                        </MotionCard>

                        <MotionCard :delay="0.06" class="rounded-2xl">
                            <div class="bg-white p-5 rounded-2xl border border-red-200/80 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-red-700">Baru Melapor</span>
                                    <div class="w-8 h-8 rounded-lg bg-red-50 text-red-600 flex items-center justify-center">
                                        <Clock class="w-4 h-4" />
                                    </div>
                                </div>
                                <div class="text-3xl font-extrabold text-red-700 mt-3 tabular-nums">{{ stats?.diterima || 0 }}</div>
                                <div class="text-xs text-red-600/80 mt-1">Antrean verifikasi</div>
                            </div>
                        </MotionCard>

                        <MotionCard :delay="0.12" class="rounded-2xl">
                            <div class="bg-white p-5 rounded-2xl border border-blue-200/80 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Sedang Diproses</span>
                                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                                        <Wrench class="w-4 h-4" />
                                    </div>
                                </div>
                                <div class="text-3xl font-extrabold text-blue-700 mt-3 tabular-nums">{{ stats?.proses || 0 }}</div>
                                <div class="text-xs text-blue-600/80 mt-1">Penanganan lapangan</div>
                            </div>
                        </MotionCard>

                        <MotionCard :delay="0.18" class="rounded-2xl">
                            <div class="bg-white p-5 rounded-2xl border border-emerald-200/80 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Selesai</span>
                                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                        <CheckCircle2 class="w-4 h-4" />
                                    </div>
                                </div>
                                <div class="flex items-baseline gap-2 mt-3">
                                    <span class="text-3xl font-extrabold text-emerald-700 tabular-nums">{{ stats?.selesai || 0 }}</span>
                                    <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full tabular-nums">
                                        {{ stats?.completion_rate ?? 0 }}%
                                    </span>
                                </div>
                                <div class="text-xs text-emerald-600/80 mt-1">Dengan bukti foto</div>
                            </div>
                        </MotionCard>
                    </div>
                </div>
            </div>
        </section>

        <!-- Map & Feed Section -->
        <section id="peta-sebaran" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
            <!-- Unified Filter & Category Toolbar -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-sm space-y-3.5">
                <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                    <div class="flex items-center gap-2 text-slate-800 font-bold text-sm shrink-0">
                        <Filter class="w-4 h-4 text-blue-600" />
                        <span>Filter Sebaran:</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 flex-1">
                        <select
                            v-model="selectedCategory"
                            @change="applyFilters"
                            class="text-xs bg-slate-50/80 border border-slate-200 rounded-xl py-2.5 px-3 focus:bg-white focus:border-blue-500 focus:ring-blue-500/20 font-medium text-slate-700"
                        >
                            <option value="">Semua Kategori</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.slug">{{ cat.name }}</option>
                        </select>

                        <select
                            v-model="selectedStatus"
                            @change="applyFilters"
                            class="text-xs bg-slate-50/80 border border-slate-200 rounded-xl py-2.5 px-3 focus:bg-white focus:border-blue-500 focus:ring-blue-500/20 font-medium text-slate-700"
                        >
                            <option value="">Semua Status</option>
                            <option value="diterima">Baru Melapor (Merah)</option>
                            <option value="diverifikasi">Diverifikasi / Diproses (Biru)</option>
                            <option value="ditindaklanjuti">Ditindaklanjuti / Diproses (Biru)</option>
                            <option value="selesai">Sudah Selesai (Hijau)</option>
                            <option value="ditolak">Ditolak (Abu-abu)</option>
                        </select>

                        <div class="text-xs bg-slate-100 border border-slate-200 rounded-xl py-2.5 px-3 font-semibold text-slate-700 flex items-center gap-1.5 truncate">
                            <MapPin class="w-3.5 h-3.5 text-blue-600 shrink-0" />
                            <span class="truncate">Desa Suak, Sidomulyo 35353</span>
                        </div>

                        <div class="relative flex items-center">
                            <input
                                v-model="searchQuery"
                                @keydown.enter="applyFilters"
                                type="text"
                                placeholder="Cari nomor, jalan, masalah..."
                                class="w-full text-xs bg-slate-50/80 border border-slate-200 rounded-xl py-2.5 pl-8 pr-14 focus:bg-white focus:border-blue-500 focus:ring-blue-500/20 text-slate-700"
                            />
                            <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3" />
                            <button
                                type="button"
                                @click="applyFilters"
                                class="absolute right-1.5 px-2.5 py-1 bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold rounded-lg transition"
                            >
                                Cari
                            </button>
                        </div>
                    </div>

                    <button
                        v-if="hasActiveFilters"
                        @click="resetFilters"
                        class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl shrink-0 transition"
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
                            'px-3 py-1 rounded-full text-xs font-semibold border transition',
                            !selectedCategory
                                ? 'bg-slate-900 text-white border-slate-900'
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
                            'px-3 py-1 rounded-full text-xs font-semibold border transition inline-flex items-center gap-1.5',
                            selectedCategory === cat.slug
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-white text-slate-700 border-slate-200 hover:border-blue-300 hover:bg-blue-50/40'
                        ]"
                    >
                        <span>{{ cat.name }}</span>
                        <span
                            :class="[
                                'px-1.5 py-0.2 rounded-full text-[10px] tabular-nums',
                                selectedCategory === cat.slug ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'
                            ]"
                        >
                            {{ cat.reports_count ?? 0 }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Interactive Leaflet Map Container -->
            <div class="space-y-3">
                <ReportMap
                    ref="mapRef"
                    :reports="reports"
                    :center="[region.center_lat, region.center_lng]"
                    :zoom="14"
                    :geofence="geofence"
                    :auto-locate="!demoMode"
                    height="480px"
                />
                <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600 bg-white px-4 py-3 rounded-2xl border border-slate-200/90 shadow-sm">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="font-bold text-slate-800">Legenda Peta:</span>
                        <span class="inline-flex items-center gap-1.5 font-medium"><span class="w-3 h-3 rounded-full bg-red-600"></span>Baru Melapor</span>
                        <span class="inline-flex items-center gap-1.5 font-medium"><span class="w-3 h-3 rounded-full bg-blue-600"></span>Sedang Diproses</span>
                        <span class="inline-flex items-center gap-1.5 font-medium"><span class="w-3 h-3 rounded-full bg-emerald-600"></span>Sudah Selesai</span>
                        <span class="inline-flex items-center gap-1.5 font-medium"><span class="w-3 h-3 rounded-full bg-slate-500"></span>Ditolak</span>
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
                            Menampilkan <span class="font-semibold text-slate-700">{{ latestReports.length }}</span> laporan terbaru (dari <span class="font-semibold text-slate-700">{{ reports.length }}</span> titik pada peta)
                        </p>
                    </div>
                    <Link
                        :href="route('reports.create')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-bold transition"
                    >
                        <PlusCircle class="w-3.5 h-3.5" />
                        <span>Tambah Laporan</span>
                    </Link>
                </div>

                <div v-if="latestReports.length === 0" class="bg-white rounded-2xl p-12 text-center border border-slate-200 shadow-sm">
                    <AlertCircle class="w-12 h-12 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-base font-bold text-slate-700">Tidak ada laporan yang sesuai</h3>
                    <p class="text-xs text-slate-500 mt-1">Coba ubah kriteria filter atau jadilah yang pertama melaporkan masalah di area ini.</p>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <MotionCard
                        v-for="(rep, index) in latestReports"
                        :key="rep.id"
                        :delay="Math.min(index * 0.06, 0.3)"
                        as="article"
                        class="bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:shadow-md hover:border-slate-300 transition overflow-hidden flex flex-col justify-between group"
                    >
                        <div>
                            <!-- Uniform Height Media Area -->
                            <div class="h-44 bg-slate-100 overflow-hidden relative border-b border-slate-100">
                                <img
                                    v-if="rep.photos && rep.photos.length > 0"
                                    :src="rep.photos[0].url"
                                    :alt="rep.title"
                                    class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                    loading="lazy"
                                />
                                <div v-else class="w-full h-full bg-gradient-to-br from-slate-100 via-blue-50/70 to-slate-100 flex flex-col items-center justify-center gap-2 text-slate-400">
                                    <div class="w-11 h-11 rounded-2xl bg-white border border-slate-200 shadow-sm flex items-center justify-center text-blue-600">
                                        <MapPin class="w-5 h-5" />
                                    </div>
                                    <span class="text-[11px] font-mono text-slate-500">{{ Number(rep.lat).toFixed(4) }}, {{ Number(rep.lng).toFixed(4) }}</span>
                                </div>

                                <span v-if="rep.category" class="absolute top-3 left-3 bg-white/95 backdrop-blur-sm text-slate-800 text-[11px] font-bold px-2.5 py-1 rounded-lg shadow-sm border border-slate-200/60">
                                    {{ rep.category.name }}
                                </span>

                                <span v-if="rep.photos && rep.photos.length > 0" class="absolute bottom-2.5 right-2.5 bg-slate-900/75 backdrop-blur-sm text-white text-[10px] font-semibold px-2 py-0.5 rounded-md">
                                    {{ rep.photos.length }} Foto
                                </span>
                            </div>

                            <div class="p-5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold text-slate-500 tracking-wide font-mono">
                                        {{ rep.report_no }}
                                    </span>
                                    <StatusBadge :status="rep.status" :isOverdue="rep.is_overdue" size="sm" />
                                </div>

                                <h3 class="text-base font-bold text-slate-900 line-clamp-2 leading-snug pt-0.5">
                                    {{ rep.title || rep.description.substring(0, 50) + '...' }}
                                </h3>

                                <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                    {{ rep.description }}
                                </p>
                            </div>
                        </div>

                        <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 text-slate-700 font-medium truncate">
                                    <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                    <span class="truncate">{{ rep.address || rep.wilayah?.nama || 'Lokasi peta' }}</span>
                                </div>
                                <div class="flex items-center gap-1 text-[11px] text-slate-400 mt-0.5">
                                    <Calendar class="w-3 h-3 shrink-0" />
                                    <span>{{ formatDate(rep.reported_at) }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 shrink-0">
                                <button
                                    type="button"
                                    @click="focusOnMap(rep)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 font-semibold text-slate-600 hover:text-blue-600 hover:border-blue-200 transition"
                                    title="Fokuskan peta ke lokasi laporan ini"
                                >
                                    <Navigation class="w-3 h-3" />
                                    <span>Peta</span>
                                </button>
                                <Link
                                    :href="route('reports.show', rep.report_no)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold transition"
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
