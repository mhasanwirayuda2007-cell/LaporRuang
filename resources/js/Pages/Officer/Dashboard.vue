<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ReportMap from '@/Components/ReportMap.vue';
import Modal from '@/Components/Modal.vue';
import MotionCard from '@/Components/MotionCard.vue';
import { getCategoryTheme } from '@/utils/categoryTheme';
import {
    AlertTriangle,
    Search,
    Eye,
    MapPin,
    Map as MapIcon,
    Table as TableIcon,
    Download,
    CheckCircle2,
    Trash2,
    FileText,
    Wrench,
} from 'lucide-vue-next';

const props = defineProps({
    reports: Object,
    mapReports: {
        type: Array,
        default: () => [],
    },
    categories: Array,
    wilayahList: Array,
    filters: Object,
    queueStats: Object,
});

const page = usePage();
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

const viewMode = ref('table');
const search = ref(props.filters.q || '');
const selectedStatus = ref(props.filters.status || '');
const selectedCategory = ref(props.filters.category_id || '');
const selectedWilayah = ref(props.filters.wilayah_id || '');
const overdueOnly = ref(Boolean(props.filters.overdue_only));

const applyFilters = () => {
    router.get(route('dashboard'), {
        q: search.value || undefined,
        status: selectedStatus.value || undefined,
        category_id: selectedCategory.value || undefined,
        wilayah_id: selectedWilayah.value || undefined,
        overdue_only: overdueOnly.value ? 1 : undefined,
    }, { preserveState: true, replace: true });
};

const filterByStatusTab = (status) => {
    selectedStatus.value = status;
    overdueOnly.value = false;
    applyFilters();
};

const filterByOverdueTab = () => {
    selectedStatus.value = '';
    overdueOnly.value = true;
    applyFilters();
};

// Modal Update Status
const isStatusModalOpen = ref(false);
const activeReport = ref(null);
const proofFileInput = ref(null);

const statusForm = useForm({
    _method: 'patch',
    status: '',
    note: '',
    rejection_reason: '',
    proof_photos: [],
});

const proofPhotoErrors = computed(() => {
    return Object.entries(statusForm.errors)
        .filter(([key]) => key === 'proof_photos' || key.startsWith('proof_photos.'))
        .map(([, msg]) => msg);
});

const openStatusModal = (report) => {
    activeReport.value = report;
    statusForm.reset();
    statusForm.clearErrors();
    statusForm._method = 'patch';
    // Default next status
    if (report.status === 'diterima') statusForm.status = 'diverifikasi';
    else if (report.status === 'diverifikasi') statusForm.status = 'ditindaklanjuti';
    else if (report.status === 'ditindaklanjuti') statusForm.status = 'selesai';
    else statusForm.status = report.status;

    isStatusModalOpen.value = true;
};

const closeStatusModal = () => {
    isStatusModalOpen.value = false;
    activeReport.value = null;
    if (proofFileInput.value) proofFileInput.value.value = '';
};

const handleProofPhotos = (e) => {
    statusForm.proof_photos = Array.from(e.target.files);
};

const submitStatusUpdate = () => {
    if (!activeReport.value) return;

    statusForm.post(route('officer.reports.status', activeReport.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            closeStatusModal();
        },
    });
};

// Modal Hapus Laporan (hanya status ditindaklanjuti / selesai)
const isDeleteModalOpen = ref(false);
const reportToDelete = ref(null);
const isDeleting = ref(false);

const canDeleteReport = (report) => ['selesai', 'ditindaklanjuti'].includes(report?.status);

const openDeleteModal = (report) => {
    if (!canDeleteReport(report)) return;
    reportToDelete.value = report;
    isDeleteModalOpen.value = true;
};

const closeDeleteModal = () => {
    isDeleteModalOpen.value = false;
    reportToDelete.value = null;
};

const confirmDeleteReport = () => {
    if (!reportToDelete.value) return;
    isDeleting.value = true;

    router.delete(route('officer.reports.destroy', reportToDelete.value.id), {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
        },
        onSuccess: () => {
            closeDeleteModal();
        },
    });
};

const formatDate = (isoString) => {
    if (!isoString) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(isoString));
};

const exportCsv = () => {
    const rows = props.mapReports || [];
    if (!rows.length) return;

    const escapeCsv = (val) => `"${String(val ?? '').replace(/"/g, '""')}"`;
    const headers = ['Nomor', 'Judul', 'Kategori', 'Status', 'Terlambat SLA', 'Wilayah', 'Alamat', 'Lat', 'Lng', 'Waktu Lapor'];
    const lines = [
        headers.map(escapeCsv).join(','),
        ...rows.map((r) =>
            [
                r.report_no,
                r.title,
                r.category?.name || '',
                r.status,
                r.is_overdue ? 'Ya' : 'Tidak',
                r.wilayah?.nama || '',
                r.address || '',
                r.lat,
                r.lng,
                r.reported_at,
            ].map(escapeCsv).join(',')
        ),
    ];

    const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `laporan-laporruang-${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
    URL.revokeObjectURL(url);
};
</script>

<template>
    <Head title="Antrean Kerja Petugas - LaporRuang" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="font-black text-xl text-slate-800 leading-tight">
                        Antrean Kerja Petugas & Pemrosesan Laporan
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Kelola verifikasi, penugasan unit lapangan, dan konfirmasi penyelesaian berbasis SLA.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gradient-to-r from-emerald-500 to-teal-600 rounded-xl text-xs font-bold text-white shadow-sm shadow-emerald-500/20">
                        <CheckCircle2 class="w-3.5 h-3.5" />
                        <span>Penyelesaian: {{ queueStats.completion_rate ?? 0 }}%</span>
                    </span>

                    <button
                        type="button"
                        @click="exportCsv"
                        :disabled="!mapReports.length"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-sky-200 rounded-xl text-xs font-bold text-slate-700 hover:bg-sky-50 hover:text-blue-700 disabled:opacity-50 transition"
                    >
                        <Download class="w-3.5 h-3.5 text-cyan-600" />
                        <span>Export CSV</span>
                    </button>

                    <Link :href="route('home')" target="_blank" class="px-3.5 py-1.5 bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-700 hover:to-cyan-700 rounded-xl text-xs font-bold text-white shadow-sm shadow-blue-600/20 transition">
                        Lihat Peta Publik &rarr;
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Executive KPI Row -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <MotionCard :delay="0" class="rounded-2xl">
                    <div class="relative overflow-hidden bg-gradient-to-br from-white via-indigo-50/45 to-blue-50/75 p-5 rounded-2xl border border-indigo-200/80 shadow-sm hover:shadow-md transition">
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-500 to-blue-500"></div>
                        <div class="flex items-center justify-between">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-700">Total Laporan</div>
                            <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-blue-600 text-white shadow-sm shadow-indigo-500/25 flex items-center justify-center">
                                <FileText class="w-4 h-4" />
                            </div>
                        </div>
                        <div class="text-3xl font-extrabold text-slate-900 mt-2 tabular-nums">{{ queueStats.total }}</div>
                        <div class="text-xs text-indigo-600/80 font-medium mt-1">Dalam wilayah tugas</div>
                    </div>
                </MotionCard>

                <MotionCard :delay="0.06" class="rounded-2xl">
                    <div class="relative overflow-hidden bg-gradient-to-br from-white via-sky-50/60 to-cyan-50/75 p-5 rounded-2xl border border-cyan-200/80 shadow-sm hover:shadow-md transition">
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-500 to-cyan-500"></div>
                        <div class="flex items-center justify-between">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-cyan-700">Antrean Aktif</div>
                            <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-sm shadow-sky-500/25 flex items-center justify-center">
                                <Wrench class="w-4 h-4" />
                            </div>
                        </div>
                        <div class="text-3xl font-extrabold text-cyan-700 mt-2 tabular-nums">
                            {{ (queueStats.diterima || 0) + (queueStats.diverifikasi || 0) + (queueStats.ditindaklanjuti || 0) }}
                        </div>
                        <div class="text-xs text-cyan-700/80 font-medium mt-1">
                            {{ queueStats.diterima }} baru &bull; {{ queueStats.ditindaklanjuti }} ditindak
                        </div>
                    </div>
                </MotionCard>

                <MotionCard :delay="0.12" class="rounded-2xl">
                    <div class="relative overflow-hidden bg-gradient-to-br from-white via-emerald-50/60 to-teal-50/75 p-5 rounded-2xl border border-emerald-200/80 shadow-sm hover:shadow-md transition">
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
                        <div class="flex items-center justify-between">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Selesai Ditangani</div>
                            <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shadow-emerald-500/25 flex items-center justify-center">
                                <CheckCircle2 class="w-4 h-4" />
                            </div>
                        </div>
                        <div class="flex items-baseline gap-2 mt-2">
                            <span class="text-3xl font-extrabold text-emerald-700 tabular-nums">{{ queueStats.selesai }}</span>
                            <span class="text-[11px] font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-500 px-2 py-0.5 rounded-full tabular-nums">
                                {{ queueStats.completion_rate ?? 0 }}%
                            </span>
                        </div>
                        <div class="text-xs text-emerald-700/80 font-medium mt-1">Terverifikasi bukti foto</div>
                    </div>
                </MotionCard>

                <MotionCard :delay="0.18" class="rounded-2xl">
                    <button
                        type="button"
                        @click="filterByOverdueTab"
                        :class="[
                            'relative overflow-hidden w-full p-5 rounded-2xl border text-left shadow-sm hover:shadow-md transition',
                            overdueOnly
                                ? 'bg-gradient-to-br from-rose-600 to-red-600 text-white border-transparent shadow-lg shadow-rose-500/25'
                                : 'bg-gradient-to-br from-white via-rose-50/55 to-orange-50/65 text-rose-700 border-rose-200/90 hover:border-rose-300'
                        ]"
                    >
                        <div v-if="!overdueOnly" class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-rose-500 to-orange-500"></div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider opacity-90">
                                <AlertTriangle class="w-3.5 h-3.5" />
                                <span>Terlambat SLA</span>
                            </div>
                            <div :class="['w-8 h-8 rounded-xl flex items-center justify-center', overdueOnly ? 'bg-white/20 text-white' : 'bg-gradient-to-br from-rose-500 to-orange-500 text-white shadow-sm shadow-rose-500/25']">
                                <AlertTriangle class="w-4 h-4" />
                            </div>
                        </div>
                        <div class="text-3xl font-extrabold mt-2 tabular-nums">{{ queueStats.terlambat }}</div>
                        <div class="text-xs mt-1 opacity-85 font-medium">Klik untuk filter prioritas</div>
                    </button>
                </MotionCard>
            </div>

            <!-- Unified Filter & View Switcher Toolbar -->
            <div class="bg-white/95 p-4 sm:p-5 rounded-2xl border border-sky-200/70 shadow-md shadow-sky-900/5 space-y-4">
                <!-- Status Pill Tabs -->
                <div class="flex flex-wrap items-center gap-2 pb-3.5 border-b border-slate-100">
                    <button
                        type="button"
                        @click="filterByStatusTab('')"
                        :class="[
                            'px-3.5 py-1.5 rounded-full text-xs font-bold border transition tabular-nums',
                            !selectedStatus && !overdueOnly
                                ? 'bg-gradient-to-r from-slate-800 to-indigo-900 text-white border-transparent shadow-sm'
                                : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'
                        ]"
                    >
                        Semua ({{ queueStats.total }})
                    </button>
                    <button
                        type="button"
                        @click="filterByStatusTab('diterima')"
                        :class="[
                            'px-3.5 py-1.5 rounded-full text-xs font-bold border transition tabular-nums',
                            selectedStatus === 'diterima'
                                ? 'bg-gradient-to-r from-rose-500 to-orange-500 text-white border-transparent shadow-sm shadow-rose-500/25'
                                : 'bg-white text-rose-700 border-rose-200/80 hover:bg-rose-50/70'
                        ]"
                    >
                        Baru Melapor ({{ queueStats.diterima }})
                    </button>
                    <button
                        type="button"
                        @click="filterByStatusTab('diverifikasi')"
                        :class="[
                            'px-3.5 py-1.5 rounded-full text-xs font-bold border transition tabular-nums',
                            selectedStatus === 'diverifikasi'
                                ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white border-transparent shadow-sm shadow-indigo-500/25'
                                : 'bg-white text-indigo-700 border-indigo-200/80 hover:bg-indigo-50/70'
                        ]"
                    >
                        Diverifikasi ({{ queueStats.diverifikasi }})
                    </button>
                    <button
                        type="button"
                        @click="filterByStatusTab('ditindaklanjuti')"
                        :class="[
                            'px-3.5 py-1.5 rounded-full text-xs font-bold border transition tabular-nums',
                            selectedStatus === 'ditindaklanjuti'
                                ? 'bg-gradient-to-r from-sky-500 to-cyan-600 text-white border-transparent shadow-sm shadow-cyan-500/25'
                                : 'bg-white text-cyan-800 border-cyan-200/80 hover:bg-cyan-50/70'
                        ]"
                    >
                        Ditindaklanjuti ({{ queueStats.ditindaklanjuti }})
                    </button>
                    <button
                        type="button"
                        @click="filterByStatusTab('selesai')"
                        :class="[
                            'px-3.5 py-1.5 rounded-full text-xs font-bold border transition tabular-nums',
                            selectedStatus === 'selesai'
                                ? 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white border-transparent shadow-sm shadow-emerald-500/25'
                                : 'bg-white text-emerald-700 border-emerald-200/80 hover:bg-emerald-50/70'
                        ]"
                    >
                        Selesai ({{ queueStats.selesai }})
                    </button>
                    <button
                        type="button"
                        @click="filterByStatusTab('ditolak')"
                        :class="[
                            'px-3.5 py-1.5 rounded-full text-xs font-bold border transition tabular-nums',
                            selectedStatus === 'ditolak'
                                ? 'bg-slate-600 text-white border-slate-600 shadow-sm'
                                : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'
                        ]"
                    >
                        Ditolak ({{ queueStats.ditolak }})
                    </button>
                </div>

                <!-- Search, Select Filters & Table/Map Toggle -->
                <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div class="relative flex items-center">
                            <input
                                v-model="search"
                                @keydown.enter="applyFilters"
                                type="text"
                                placeholder="Cari nomor, judul, atau isi..."
                                class="w-full text-xs pl-8 pr-3 py-2.5 bg-slate-50/80 border border-slate-200 rounded-xl text-slate-700 focus:bg-white focus:border-blue-500 focus:ring-blue-500/20"
                            />
                            <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3" />
                        </div>

                        <select
                            v-model="selectedCategory"
                            @change="applyFilters"
                            class="text-xs bg-slate-50/80 border border-slate-200 rounded-xl py-2.5 px-3 text-slate-700 focus:bg-white focus:border-blue-500 focus:ring-blue-500/20"
                        >
                            <option value="">Semua Kategori</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                        </select>

                        <select
                            v-model="selectedWilayah"
                            @change="applyFilters"
                            class="text-xs bg-slate-50/80 border border-slate-200 rounded-xl py-2.5 px-3 text-slate-700 focus:bg-white focus:border-blue-500 focus:ring-blue-500/20"
                        >
                            <option value="">Semua Wilayah</option>
                            <option v-for="w in wilayahList" :key="w.id" :value="w.id">{{ w.nama }}</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                            <button
                                type="button"
                                @click="viewMode = 'table'"
                                :class="[
                                    'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition',
                                    viewMode === 'table' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'
                                ]"
                            >
                                <TableIcon class="w-3.5 h-3.5" />
                                <span>Tabel</span>
                            </button>
                            <button
                                type="button"
                                @click="viewMode = 'map'"
                                :class="[
                                    'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition',
                                    viewMode === 'map' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'
                                ]"
                            >
                                <MapIcon class="w-3.5 h-3.5" />
                                <span>Peta Leaflet</span>
                            </button>
                        </div>

                        <button
                            @click="applyFilters"
                            class="px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-blue-600 text-white rounded-xl text-xs font-bold hover:from-indigo-700 hover:to-blue-700 shadow-sm shadow-indigo-500/20 transition"
                        >
                            Terapkan
                        </button>
                    </div>
                </div>
            </div>

            <!-- Peta Sebaran Petugas (Leaflet.js) -->
            <div v-if="viewMode === 'map'" class="space-y-3">
                <ReportMap
                    :reports="mapReports"
                    :center="[region.center_lat, region.center_lng]"
                    :zoom="14"
                    :geofence="geofence"
                    height="520px"
                />
                <div class="bg-white px-4 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-2">
                    <span>Menampilkan <strong>{{ mapReports.length }}</strong> titik laporan sesuai filter wilayah &amp; status aktif.</span>
                    <span class="text-slate-400">Klik marker untuk melihat ringkasan atau membuka detail laporan.</span>
                </div>
            </div>

            <!-- Table Antrean Laporan -->
            <div v-else class="bg-white rounded-2xl border border-sky-200/80 shadow-md shadow-sky-900/5 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gradient-to-r from-sky-50/90 via-indigo-50/60 to-teal-50/70 border-b border-sky-200/70 text-slate-700 font-bold uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="px-5 py-3.5">Nomor & Waktu</th>
                                <th class="px-4 py-3.5">Kategori & Masalah</th>
                                <th class="px-4 py-3.5">Wilayah</th>
                                <th class="px-4 py-3.5">Status & SLA</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="reports.data.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                    Tidak ada laporan dalam antrean sesuai filter aktif.
                                </td>
                            </tr>
                            <tr 
                                v-for="rep in reports.data" 
                                :key="rep.id"
                                class="hover:bg-sky-50/40 transition"
                            >
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-mono font-bold text-indigo-800">{{ rep.report_no }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ formatDate(rep.reported_at) }}</div>
                                </td>

                                <td class="px-4 py-4 max-w-xs">
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                        <span :class="['inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border', getCategoryTheme(rep.category?.slug).badge]">
                                            <component :is="getCategoryTheme(rep.category?.slug).icon" class="w-3 h-3 shrink-0" />
                                            <span>{{ rep.category?.name }}</span>
                                        </span>
                                        <span v-if="rep.duplicates_count > 0" class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            {{ rep.duplicates_count }} Duplikat
                                        </span>
                                    </div>
                                    <div class="font-bold text-slate-900 truncate">{{ rep.title || rep.description }}</div>
                                    <div class="text-slate-500 line-clamp-1 text-[11px] mt-0.5">{{ rep.description }}</div>
                                </td>

                                <td class="px-4 py-4 whitespace-nowrap text-slate-700">
                                    <div class="flex items-center gap-1">
                                        <MapPin class="w-3.5 h-3.5 text-cyan-600 shrink-0" />
                                        <span>{{ rep.wilayah?.nama || rep.address || '-' }}</span>
                                    </div>
                                </td>

                                <td class="px-4 py-4 whitespace-nowrap">
                                    <StatusBadge :status="rep.status" :isOverdue="rep.is_overdue" size="sm" />
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap text-right space-x-2">
                                    <Link 
                                        :href="route('reports.show', rep.report_no)" 
                                        target="_blank"
                                        class="p-2 text-slate-500 hover:text-cyan-700 rounded-lg hover:bg-sky-50 inline-flex items-center transition"
                                        title="Lihat Halaman Publik"
                                    >
                                        <Eye class="w-4 h-4" />
                                    </Link>

                                    <Link
                                        :href="route('officer.reports.show', rep.id)"
                                        class="px-3 py-1.5 bg-indigo-50 text-indigo-700 border border-indigo-200/80 rounded-lg font-bold text-xs hover:bg-indigo-100 transition inline-flex items-center"
                                    >
                                        Detail
                                    </Link>

                                    <button 
                                        @click="openStatusModal(rep)"
                                        class="px-3 py-1.5 bg-gradient-to-r from-blue-600 to-cyan-600 text-white rounded-lg font-bold text-xs hover:from-blue-700 hover:to-cyan-700 shadow-xs transition"
                                    >
                                        Proses Status
                                    </button>

                                    <button
                                        v-if="canDeleteReport(rep)"
                                        type="button"
                                        @click="openDeleteModal(rep)"
                                        class="p-2 text-rose-600 hover:text-rose-800 hover:bg-rose-50 rounded-lg inline-flex items-center transition"
                                        title="Hapus laporan yang sudah selesai atau ditangani"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination if exists -->
                <div v-if="reports.links && reports.links.length > 3" class="px-5 py-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <div>
                        Menampilkan {{ reports.from }} sampai {{ reports.to }} dari total {{ reports.total }} laporan
                    </div>
                    <div class="flex items-center gap-1">
                        <template v-for="(link, i) in reports.links" :key="i">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                :class="[
                                    'px-2.5 py-1 rounded text-xs',
                                    link.active ? 'bg-blue-600 text-white font-bold' : 'text-slate-700 hover:bg-slate-100'
                                ]"
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="px-2.5 py-1 rounded text-xs text-slate-400 opacity-50 cursor-not-allowed"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Proses & Transisi Status (AC-03.2, AC-03.3, AC-03.4) -->
        <Modal :show="isStatusModalOpen" @close="closeStatusModal" max-width="md">
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Perbarui Status Laporan</h3>
                        <span class="text-xs font-mono font-bold text-blue-600">{{ activeReport?.report_no }}</span>
                    </div>
                    <button @click="closeStatusModal" class="text-slate-400 hover:text-slate-700 text-xl font-bold">&times;</button>
                </div>

                <form @submit.prevent="submitStatusUpdate" class="space-y-4">
                    <!-- Pilihan Status Baru -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Baru <span class="text-red-500">*</span></label>
                        <select 
                            v-model="statusForm.status" 
                            class="w-full text-xs border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500 font-semibold"
                        >
                            <option value="diterima">Diterima</option>
                            <option value="diverifikasi">Diverifikasi (Titik & kategori terkonfirmasi)</option>
                            <option value="ditindaklanjuti">Ditindaklanjuti (Unit lapangan ditugaskan)</option>
                            <option value="selesai">Selesai (Penanganan tuntas)</option>
                            <option value="ditolak">Ditolak (Tidak memenuhi syarat / spam)</option>
                        </select>
                        <p v-if="statusForm.errors.status" class="text-xs font-semibold text-red-600 mt-1">
                            {{ statusForm.errors.status }}
                        </p>
                    </div>

                    <!-- Jika Ditolak: Alasan Wajib (AC-03.4) -->
                    <div v-if="statusForm.status === 'ditolak'" class="space-y-1">
                        <label class="block text-xs font-bold text-red-700">Alasan Penolakan Publik <span class="text-red-500">*</span></label>
                        <textarea 
                            v-model="statusForm.rejection_reason" 
                            rows="2" 
                            placeholder="Alasan penolakan akan ditampilkan di halaman publik pelapor..."
                            class="w-full text-xs border border-red-200 rounded-lg p-2.5 bg-red-50/30 text-red-900"
                        ></textarea>
                        <p v-if="statusForm.errors.rejection_reason" class="text-xs font-semibold text-red-600">
                            {{ statusForm.errors.rejection_reason }}
                        </p>
                    </div>

                    <!-- Jika Selesai: Foto Bukti Wajib (AC-03.3) -->
                    <div v-if="statusForm.status === 'selesai'" class="space-y-2 bg-emerald-50/50 p-3 rounded-xl border border-emerald-200">
                        <label class="block text-xs font-bold text-emerald-800">Foto Bukti Penanganan Petugas <span class="text-red-500">*</span></label>
                        <input 
                            ref="proofFileInput"
                            type="file" 
                            accept="image/jpeg,image/png,image/webp" 
                            multiple 
                            @change="handleProofPhotos" 
                            class="text-xs text-slate-600"
                        />
                        <p class="text-[11px] text-emerald-700">Wajib mengunggah minimal 1 foto hasil penanganan di lapangan (maks. 5 MB/foto).</p>
                        <p v-for="(err, idx) in proofPhotoErrors" :key="idx" class="text-xs font-semibold text-red-600">
                            {{ err }}
                        </p>
                    </div>

                    <!-- Catatan Petugas Wajib (AC-03.2) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Petugas (Audit Log) <span class="text-red-500">*</span></label>
                        <textarea 
                            v-model="statusForm.note" 
                            rows="3" 
                            placeholder="Tuliskan tindakan yang dilakukan, nama petugas pelaksana, atau jadwal penanganan..."
                            class="w-full text-xs border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500"
                        ></textarea>
                        <p v-if="statusForm.errors.note" class="text-xs font-semibold text-red-600 mt-1">
                            {{ statusForm.errors.note }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button 
                            type="button" 
                            @click="closeStatusModal"
                            class="px-4 py-2 border border-slate-200 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            :disabled="statusForm.processing"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg text-xs font-bold hover:bg-blue-700 shadow-sm disabled:opacity-50"
                        >
                            {{ statusForm.processing ? 'Menyimpan...' : 'Simpan Status & Rekam Log' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Modal Konfirmasi Hapus Laporan -->
        <Modal :show="isDeleteModalOpen" @close="closeDeleteModal" max-width="sm">
            <div class="p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <Trash2 class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Hapus Laporan?</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Anda akan menghapus laporan <strong class="font-mono text-slate-800">{{ reportToDelete?.report_no }}</strong>
                            ({{ reportToDelete?.title || 'Laporan' }}) beserta foto dan riwayat statusnya secara permanen.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        @click="closeDeleteModal"
                        :disabled="isDeleting"
                        class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="confirmDeleteReport"
                        :disabled="isDeleting"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-sm disabled:opacity-50"
                    >
                        {{ isDeleting ? 'Menghapus...' : 'Ya, Hapus Laporan' }}
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
