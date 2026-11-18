<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ReportMap from '@/Components/ReportMap.vue';
import { 
    Clock, 
    MapPin, 
    Tag, 
    Share2, 
    Copy, 
    Check, 
    AlertTriangle, 
    CheckCircle2, 
    ChevronRight,
    Camera,
    Info,
    ShieldAlert
} from 'lucide-vue-next';

const props = defineProps({
    report: Object,
    initialPhotos: Array,
    proofPhotos: Array,
});

const copied = ref(false);

const copyTrackingLink = () => {
    navigator.clipboard.writeText(window.location.href);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2500);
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
            <div class="flex items-center justify-between text-xs text-slate-500">
                <div class="flex items-center gap-1.5">
                    <Link :href="route('home')" class="hover:text-blue-600 font-medium">Beranda</Link>
                    <ChevronRight class="w-3.5 h-3.5" />
                    <span>Pelacakan Publik</span>
                    <ChevronRight class="w-3.5 h-3.5" />
                    <span class="font-mono font-bold text-slate-800">{{ report.report_no }}</span>
                </div>

                <button 
                    @click="copyTrackingLink"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-slate-700 font-semibold hover:bg-slate-50 shadow-2xs transition"
                >
                    <component :is="copied ? Check : Copy" :class="['w-3.5 h-3.5', copied ? 'text-emerald-600' : 'text-slate-500']" />
                    <span>{{ copied ? 'Tautan Disalin!' : 'Salin Tautan' }}</span>
                </button>
            </div>

            <!-- Header Card -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-5">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-mono font-bold uppercase tracking-wider text-slate-500">
                                Nomor Laporan
                            </span>
                            <span class="text-base font-mono font-black text-slate-900 bg-slate-100 px-2.5 py-0.5 rounded">
                                {{ report.report_no }}
                            </span>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 mt-2">
                            {{ report.title || report.category?.name }}
                        </h1>
                    </div>

                    <div class="self-start sm:self-center">
                        <StatusBadge :status="report.status" :isOverdue="report.is_overdue" size="lg" />
                    </div>
                </div>

                <!-- Info Badges -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs text-slate-600 pt-1">
                    <div class="flex items-center gap-2">
                        <Tag class="w-4 h-4 text-blue-600 shrink-0" />
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Kategori</span>
                            <span class="font-bold text-slate-800">{{ report.category?.name }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <Clock class="w-4 h-4 text-blue-600 shrink-0" />
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Waktu Dilaporkan</span>
                            <span class="font-semibold text-slate-800">{{ formatDate(report.reported_at) }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <MapPin class="w-4 h-4 text-blue-600 shrink-0" />
                        <div class="truncate">
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Wilayah</span>
                            <span class="font-semibold text-slate-800 truncate">{{ report.wilayah?.nama || report.address || 'Titik Koordinat Peta' }}</span>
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
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-3">
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider text-slate-400">Deskripsi Masalah</h2>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                            {{ report.description }}
                        </p>
                        <div v-if="report.address" class="pt-2 text-xs text-slate-500 flex items-center gap-1.5 border-t border-slate-100">
                            <MapPin class="w-4 h-4 text-slate-400 shrink-0" />
                            <span>{{ report.address }}</span>
                        </div>
                    </div>

                    <!-- Peta Lokasi Tunggal -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-3">
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider text-slate-400">Lokasi pada Peta</h2>
                        <ReportMap 
                            :reports="[report]" 
                            :center="[report.lat, report.lng]" 
                            :zoom="16" 
                            height="260px" 
                        />
                    </div>
                </div>

                <!-- Foto Bukti Laporan & Penanganan -->
                <div class="md:col-span-5 space-y-6">
                    <!-- Foto Bukti Penanganan (Jika Ada / Selesai) -->
                    <div v-if="proofPhotos && proofPhotos.length > 0" class="bg-emerald-50/40 rounded-2xl p-6 border border-emerald-200 shadow-xs space-y-3">
                        <div class="flex items-center gap-2 text-emerald-800">
                            <CheckCircle2 class="w-5 h-5 text-emerald-600" />
                            <h2 class="text-sm font-extrabold uppercase tracking-wider">Foto Bukti Penanganan Petugas</h2>
                        </div>
                        <div class="grid grid-cols-1 gap-3">
                            <div v-for="photo in proofPhotos" :key="photo.id" class="rounded-xl overflow-hidden border border-emerald-200 bg-white shadow-2xs">
                                <img :src="photo.url" alt="Bukti penanganan" class="w-full h-48 object-cover" />
                                <div v-if="photo.caption" class="p-2 text-[11px] text-emerald-900 font-medium">
                                    {{ photo.caption }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Foto Laporan Awal Warga -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-3">
                        <div class="flex items-center gap-2 text-slate-700">
                            <Camera class="w-4 h-4 text-slate-500" />
                            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400">Foto Laporan Awal Warga</h2>
                        </div>
                        <div v-if="initialPhotos.length === 0" class="text-xs text-slate-400 italic">
                            Tidak ada foto laporan yang tersimpan.
                        </div>
                        <div v-else class="grid grid-cols-1 gap-3">
                            <div v-for="photo in initialPhotos" :key="photo.id" class="rounded-xl overflow-hidden border border-slate-200 bg-slate-50">
                                <img :src="photo.url" :alt="report.title" class="w-full h-44 object-cover" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Timeline Perjalanan Laporan (AC-02.2) -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs space-y-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-black text-slate-900">
                        Riwayat Penanganan & Status Laporan
                    </h2>
                    <span class="text-xs font-semibold text-slate-400">Rekam Jejak Permanen</span>
                </div>

                <div class="relative pl-6 sm:pl-8 border-l-2 border-slate-200 space-y-8 ml-3">
                    <div 
                        v-for="(log, idx) in report.status_logs" 
                        :key="log.id || idx" 
                        class="relative group"
                    >
                        <!-- Bullet Icon -->
                        <div class="absolute -left-[31px] sm:-left-[39px] top-0.5 w-6 h-6 rounded-full bg-white border-2 border-blue-600 flex items-center justify-center">
                            <div class="w-2 h-2 rounded-full bg-blue-600"></div>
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
