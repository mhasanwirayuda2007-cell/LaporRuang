<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ReportMap from '@/Components/ReportMap.vue';
import { getCategoryTheme } from '@/utils/categoryTheme';
import { 
    Clock, 
    MapPin, 
    Share2, 
    Copy, 
    Check, 
    AlertTriangle, 
    CheckCircle2, 
    ChevronRight,
    Camera,
    Info,
    ShieldAlert,
    Printer
} from 'lucide-vue-next';

const props = defineProps({
    report: Object,
    initialPhotos: Array,
    proofPhotos: Array,
});

const copied = ref(false);

const shareWhatsappUrl = computed(() => {
    if (typeof window === 'undefined') return '#';
    const text = `Pantau laporan ${props.report.report_no} (${props.report.title || 'LaporRuang'}) di: ${window.location.href}`;
    return `https://wa.me/?text=${encodeURIComponent(text)}`;
});

const printReport = () => {
    window.print();
};

const progressStages = [
    { key: 'diterima', label: 'Diterima' },
    { key: 'diverifikasi', label: 'Diverifikasi' },
    { key: 'ditindaklanjuti', label: 'Ditindaklanjuti' },
    { key: 'selesai', label: 'Selesai' },
];

const currentStageIndex = computed(() => {
    const idx = progressStages.findIndex((s) => s.key === props.report.status);
    return idx === -1 ? 0 : idx;
});

const copyTrackingLink = () => {
    navigator.clipboard.writeText(window.location.href);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2500);
};

const statusAccentBar = (status) => {
    switch (status) {
        case 'diterima':
            return 'from-rose-500 via-orange-500 to-amber-500';
        case 'diverifikasi':
            return 'from-indigo-500 via-violet-500 to-purple-500';
        case 'ditindaklanjuti':
            return 'from-blue-600 via-cyan-500 to-teal-400';
        case 'selesai':
            return 'from-emerald-500 via-teal-500 to-cyan-500';
        case 'ditolak':
            return 'from-slate-400 to-slate-500';
        default:
            return 'from-blue-600 via-cyan-500 to-teal-500';
    }
};

const timelineDotColor = (status) => {
    switch (status) {
        case 'diterima':
            return { ring: 'border-rose-500', dot: 'bg-rose-500' };
        case 'diverifikasi':
            return { ring: 'border-indigo-500', dot: 'bg-indigo-500' };
        case 'ditindaklanjuti':
            return { ring: 'border-cyan-500', dot: 'bg-cyan-500' };
        case 'selesai':
            return { ring: 'border-emerald-500', dot: 'bg-emerald-500' };
        case 'ditolak':
            return { ring: 'border-slate-400', dot: 'bg-slate-400' };
        default:
            return { ring: 'border-blue-600', dot: 'bg-blue-600' };
    }
};

const formatDate = (isoString) => {
    if (!isoString) return '-';
    const date = new Date(isoString);
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};
</script>

<template>
    <Head :title="`Laporan ${report.report_no} - ${report.title || 'Pelacakan Status'}`" />

    <PublicLayout>
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
            <!-- Breadcrumb Navigation -->
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500 print:hidden">
                <div class="flex items-center gap-1.5">
                    <Link :href="route('home')" class="hover:text-blue-600 font-medium">Beranda</Link>
                    <ChevronRight class="w-3.5 h-3.5" />
                    <span>Pelacakan Publik</span>
                    <ChevronRight class="w-3.5 h-3.5" />
                    <span class="font-mono font-bold text-slate-800">{{ report.report_no }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="copyTrackingLink"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-slate-700 font-semibold hover:bg-slate-50 shadow-sm transition"
                    >
                        <component :is="copied ? Check : Copy" :class="['w-3.5 h-3.5', copied ? 'text-emerald-600' : 'text-slate-500']" />
                        <span>{{ copied ? 'Tautan Disalin!' : 'Salin Tautan' }}</span>
                    </button>

                    <a
                        :href="shareWhatsappUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gradient-to-r from-emerald-500 to-teal-600 text-white rounded-lg font-bold hover:from-emerald-600 hover:to-teal-700 shadow-sm shadow-emerald-500/20 transition"
                    >
                        <Share2 class="w-3.5 h-3.5" />
                        <span>Bagikan</span>
                    </a>

                    <button
                        type="button"
                        @click="printReport"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gradient-to-r from-slate-800 to-indigo-900 text-white rounded-lg font-bold hover:from-slate-900 hover:to-indigo-950 shadow-sm transition"
                    >
                        <Printer class="w-3.5 h-3.5 text-cyan-300" />
                        <span>Cetak Bukti</span>
                    </button>
                </div>
            </div>

            <!-- Header Card -->
            <div class="relative overflow-hidden bg-white rounded-3xl p-6 sm:p-8 border border-sky-200/80 shadow-md shadow-sky-900/5 space-y-5">
                <div :class="['absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r', statusAccentBar(report.status)]"></div>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-5">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-mono font-bold uppercase tracking-wider text-slate-500">
                                Nomor Laporan
                            </span>
                            <span class="text-base font-mono font-black text-indigo-800 bg-gradient-to-r from-indigo-50 to-sky-50 border border-indigo-200/80 px-3 py-0.5 rounded-lg">
                                {{ report.report_no }}
                            </span>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 mt-2.5">
                            {{ report.title || report.category?.name }}
                        </h1>
                    </div>

                    <div class="self-start sm:self-center">
                        <StatusBadge :status="report.status" :isOverdue="report.is_overdue" size="lg" />
                    </div>
                </div>

                <!-- Info Badges -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs text-slate-600 pt-1">
                    <div class="flex items-center gap-3 p-3 rounded-2xl bg-gradient-to-br from-slate-50 to-white border border-slate-200/80">
                        <div :class="['w-9 h-9 rounded-xl flex items-center justify-center shrink-0', getCategoryTheme(report.category?.slug).iconBg]">
                            <component :is="getCategoryTheme(report.category?.slug).icon" class="w-4 h-4" />
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Kategori &amp; Target SLA</span>
                            <span class="font-bold text-slate-800">
                                {{ report.category?.name }}
                                <span v-if="report.category?.sla_hours" class="text-slate-500 font-medium">({{ report.category.sla_hours }} jam)</span>
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-3 rounded-2xl bg-gradient-to-br from-sky-50/70 to-white border border-sky-200/70">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-sm shadow-sky-500/20 flex items-center justify-center shrink-0">
                            <Clock class="w-4 h-4" />
                        </div>
                        <div>
                            <span class="text-sky-700/70 block text-[10px] uppercase font-bold">Waktu Dilaporkan</span>
                            <span class="font-bold text-slate-800">{{ formatDate(report.reported_at) }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-3 rounded-2xl bg-gradient-to-br from-emerald-50/70 to-white border border-emerald-200/70">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shadow-emerald-500/20 flex items-center justify-center shrink-0">
                            <MapPin class="w-4 h-4" />
                        </div>
                        <div class="truncate">
                            <span class="text-emerald-700/70 block text-[10px] uppercase font-bold">Wilayah</span>
                            <span class="font-bold text-slate-800 truncate">{{ report.wilayah?.nama || report.address || 'Titik Koordinat Peta' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Visual Progress Stepper -->
                <div v-if="report.status !== 'ditolak'" class="pt-5 border-t border-slate-100">
                    <div class="grid grid-cols-4 gap-2 sm:gap-4">
                        <div
                            v-for="(stage, idx) in progressStages"
                            :key="stage.key"
                            class="space-y-2"
                        >
                            <div class="flex items-center gap-2">
                                <div
                                    :class="[
                                        'w-6 h-6 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 transition-all',
                                        idx <= currentStageIndex
                                            ? (report.status === 'selesai' ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-sm shadow-emerald-500/30' : 'bg-gradient-to-br from-blue-600 to-cyan-500 text-white shadow-sm shadow-blue-500/30')
                                            : 'bg-slate-100 text-slate-400 border border-slate-200'
                                    ]"
                                >
                                    <Check v-if="idx < currentStageIndex || report.status === 'selesai'" class="w-3.5 h-3.5 stroke-[3]" />
                                    <span v-else>{{ idx + 1 }}</span>
                                </div>
                                <div
                                    :class="[
                                        'h-2 flex-1 rounded-full transition-all',
                                        idx <= currentStageIndex
                                            ? (report.status === 'selesai' ? 'bg-gradient-to-r from-emerald-500 to-teal-400' : 'bg-gradient-to-r from-blue-600 to-cyan-400')
                                            : 'bg-slate-200'
                                    ]"
                                ></div>
                            </div>
                            <div class="text-[11px] font-bold truncate" :class="idx <= currentStageIndex ? 'text-slate-800' : 'text-slate-400'">
                                {{ stage.label }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alert jika ditolak -->
                <div v-if="report.status === 'ditolak'" class="bg-rose-50 border border-rose-200 rounded-xl p-4 text-xs text-rose-800">
                    <div class="flex items-start gap-2">
                        <ShieldAlert class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
                        <div>
                            <strong class="font-bold block text-sm text-rose-900">Laporan Ditolak / Tidak Dapat Ditindaklanjuti</strong>
                            <p class="mt-1 leading-relaxed">{{ report.rejection_reason || 'Laporan tidak memenuhi kriteria verifikasi atau merupakan duplikat.' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Alert jika duplikat -->
                <div v-if="report.is_duplicate && report.parent_report" class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-xs text-amber-800">
                    <div class="flex items-start gap-2">
                        <Info class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
                        <div>
                            <strong class="font-bold block text-sm text-amber-900">Ditandai sebagai Duplikat</strong>
                            <p class="mt-1">
                                Laporan ini merujuk pada laporan utama:
                                <Link :href="route('reports.show', report.parent_report.report_no)" class="font-bold underline text-blue-700 ml-1">
                                    #{{ report.parent_report.report_no }} ({{ report.parent_report.title }})
                                </Link>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Side-by-side or stacked: Keterangan & Foto -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                <!-- Deskripsi & Peta -->
                <div class="md:col-span-7 space-y-6">
                    <!-- Deskripsi Masalah -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-3">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Deskripsi Masalah</h2>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                            {{ report.description }}
                        </p>
                        <div v-if="report.address" class="pt-2 text-xs text-slate-500 flex items-center gap-1.5 border-t border-slate-100">
                            <MapPin class="w-4 h-4 text-slate-400 shrink-0" />
                            <span>{{ report.address }}</span>
                        </div>
                    </div>

                    <!-- Peta Lokasi Tunggal -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-3">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Lokasi pada Peta</h2>
                        <ReportMap 
                            :reports="[report]" 
                            :center="[report.lat, report.lng]" 
                            :zoom="16" 
                            :auto-locate="false"
                            height="260px" 
                        />
                    </div>
                </div>

                <!-- Foto Bukti Laporan & Penanganan -->
                <div class="md:col-span-5 space-y-6">
                    <div v-if="proofPhotos && proofPhotos.length > 0 && initialPhotos.length > 0" class="bg-gradient-to-r from-blue-50 to-emerald-50 border border-emerald-200 rounded-2xl p-4 text-xs">
                        <div class="font-extrabold text-emerald-900">Transparansi Sebelum &amp; Sesudah</div>
                        <p class="text-emerald-800/80 mt-0.5">Bandingkan kondisi awal laporan warga dan bukti penyelesaian oleh petugas di bawah ini.</p>
                    </div>

                    <!-- Foto Bukti Penanganan (Jika Ada / Selesai) -->
                    <div v-if="proofPhotos && proofPhotos.length > 0" class="bg-emerald-50/40 rounded-2xl p-6 border border-emerald-200 shadow-sm space-y-3">
                        <div class="flex items-center gap-2 text-emerald-800">
                            <CheckCircle2 class="w-5 h-5 text-emerald-600" />
                            <h2 class="text-sm font-extrabold uppercase tracking-wider">Foto Bukti Penanganan Petugas</h2>
                        </div>
                        <div class="grid grid-cols-1 gap-3">
                            <a v-for="photo in proofPhotos" :key="photo.id" :href="photo.url" target="_blank" rel="noopener noreferrer" class="block rounded-xl overflow-hidden border border-emerald-200 bg-white shadow-sm hover:opacity-95 transition">
                                <img :src="photo.url" alt="Bukti penanganan" class="w-full h-48 object-cover" />
                                <div v-if="photo.caption" class="p-2 text-[11px] text-emerald-900 font-medium">
                                    {{ photo.caption }}
                                </div>
                            </a>
                        </div>
                    </div>

                    <!-- Foto Laporan Awal Warga -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-3">
                        <div class="flex items-center gap-2 text-slate-700">
                            <Camera class="w-4 h-4 text-slate-500" />
                            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Foto Laporan Awal Warga</h2>
                        </div>
                        <div v-if="initialPhotos.length === 0" class="text-xs text-slate-400 italic">
                            Tidak ada foto laporan yang tersimpan.
                        </div>
                        <div v-else class="grid grid-cols-1 gap-3">
                            <a v-for="photo in initialPhotos" :key="photo.id" :href="photo.url" target="_blank" rel="noopener noreferrer" class="block rounded-xl overflow-hidden border border-slate-200 bg-slate-50 hover:opacity-95 transition">
                                <img :src="photo.url" :alt="report.title" class="w-full h-44 object-cover" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Timeline Perjalanan Laporan (AC-02.2) -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-sky-200/80 shadow-md shadow-sky-900/5 space-y-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-black text-slate-900">
                        Riwayat Penanganan &amp; Status Laporan
                    </h2>
                    <span class="text-xs font-bold px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200/80">Rekam Jejak Permanen</span>
                </div>

                <div class="relative pl-6 sm:pl-8 border-l-2 border-sky-200 space-y-8 ml-3">
                    <div 
                        v-for="(log, idx) in report.status_logs" 
                        :key="log.id || idx" 
                        class="relative group"
                    >
                        <!-- Bullet Icon -->
                        <div :class="['absolute -left-[31px] sm:-left-[39px] top-0.5 w-6 h-6 rounded-full bg-white border-2 flex items-center justify-center shadow-xs', timelineDotColor(log.to_status).ring]">
                            <div :class="['w-2.5 h-2.5 rounded-full', timelineDotColor(log.to_status).dot]"></div>
                        </div>

                        <!-- Content -->
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge :status="log.to_status" size="sm" />
                                <span class="text-xs font-semibold text-slate-500">
                                    {{ formatDate(log.created_at) }}
                                </span>
                                <span v-if="log.actor" class="text-xs font-medium text-slate-400">
                                    oleh {{ log.actor.name }} ({{ log.actor.role }})
                                </span>
                            </div>

                            <p class="text-xs sm:text-sm text-slate-700 leading-relaxed bg-slate-50 p-3.5 rounded-xl border border-slate-100 mt-2">
                                {{ log.note || 'Pembaruan status laporan.' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
