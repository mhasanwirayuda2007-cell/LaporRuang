<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ReportMap from '@/Components/ReportMap.vue';
import Modal from '@/Components/Modal.vue';
import { getCategoryTheme } from '@/utils/categoryTheme';
import {
    ArrowLeft,
    Camera,
    CheckCircle2,
    Clock,
    Copy,
    ExternalLink,
    MapPin,
    Trash2,
    User,
} from 'lucide-vue-next';

const props = defineProps({
    report: Object,
    categories: Array,
    wilayahList: Array,
});

const initialPhotos = computed(() =>
    (props.report.photos || []).filter((photo) => photo.type === 'laporan')
);
const proofPhotos = computed(() =>
    (props.report.photos || []).filter((photo) => photo.type === 'penanganan')
);

const proofFileInput = ref(null);
const statusForm = useForm({
    _method: 'patch',
    status: props.report.status === 'diterima'
        ? 'diverifikasi'
        : props.report.status === 'diverifikasi'
            ? 'ditindaklanjuti'
            : props.report.status === 'ditindaklanjuti'
                ? 'selesai'
                : props.report.status,
    note: '',
    rejection_reason: props.report.rejection_reason || '',
    proof_photos: [],
});

const proofPhotoErrors = computed(() => {
    return Object.entries(statusForm.errors)
        .filter(([key]) => key === 'proof_photos' || key.startsWith('proof_photos.'))
        .map(([, msg]) => msg);
});

const handleProofPhotos = (e) => {
    statusForm.proof_photos = Array.from(e.target.files);
};

const submitStatusUpdate = () => {
    statusForm.post(route('officer.reports.status', props.report.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            statusForm.note = '';
            statusForm.proof_photos = [];
            if (proofFileInput.value) proofFileInput.value.value = '';
        },
    });
};

const duplicateForm = useForm({
    parent_report_no: '',
    note: '',
});

const submitDuplicate = () => {
    duplicateForm.post(route('officer.reports.duplicate', props.report.id), {
        preserveScroll: true,
        onSuccess: () => {
            duplicateForm.reset();
        },
    });
};

const canDelete = computed(() => ['selesai', 'ditindaklanjuti'].includes(props.report.status));
const isDeleteModalOpen = ref(false);
const isDeleting = ref(false);

const confirmDelete = () => {
    if (!canDelete.value) return;
    isDeleting.value = true;
    router.delete(route('officer.reports.destroy', props.report.id), {
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

const formatDate = (isoString) => {
    if (!isoString) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(isoString));
};
</script>

<template>
    <Head :title="`Kelola ${report.report_no} - Petugas LaporRuang`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <Link
                        :href="route('dashboard')"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:underline"
                    >
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>Kembali ke Antrean Kerja</span>
                    </Link>
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="font-black text-xl text-slate-900 font-mono">
                            {{ report.report_no }}
                        </h2>
                        <StatusBadge :status="report.status" :isOverdue="report.is_overdue" size="md" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                    <Link
                        :href="route('reports.show', report.report_no)"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        <span>Lihat Halaman Publik</span>
                        <ExternalLink class="w-3.5 h-3.5" />
                    </Link>

                    <button
                        v-if="canDelete"
                        type="button"
                        @click="isDeleteModalOpen = true"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold shadow-sm transition"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                        <span>Hapus Laporan</span>
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Kolom Kiri: Detail Laporan & Peta -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="relative overflow-hidden bg-white rounded-2xl p-6 border border-sky-200/80 shadow-md shadow-sky-900/5 space-y-4">
                        <div :class="['absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r', getCategoryTheme(report.category?.slug).topBar]"></div>
                        <h1 class="text-lg sm:text-xl font-black text-slate-900 pt-1">
                            {{ report.title || report.category?.name }}
                        </h1>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs text-slate-600 border-y border-slate-100 py-3">
                            <div class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-50/80">
                                <div :class="['w-8 h-8 rounded-lg flex items-center justify-center shrink-0', getCategoryTheme(report.category?.slug).iconBg]">
                                    <component :is="getCategoryTheme(report.category?.slug).icon" class="w-4 h-4" />
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[10px] uppercase font-bold">Kategori &amp; SLA</span>
                                    <span class="font-bold text-slate-800">
                                        {{ report.category?.name }} ({{ report.category?.sla_hours || 24 }}j)
                                    </span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5 p-2.5 rounded-xl bg-sky-50/60">
                                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-cyan-600 text-white flex items-center justify-center shrink-0">
                                    <Clock class="w-4 h-4" />
                                </div>
                                <div>
                                    <span class="text-sky-700/70 block text-[10px] uppercase font-bold">Dilaporkan</span>
                                    <span class="font-semibold text-slate-800">{{ formatDate(report.reported_at) }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5 p-2.5 rounded-xl bg-emerald-50/60">
                                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shrink-0">
                                    <MapPin class="w-4 h-4" />
                                </div>
                                <div class="truncate">
                                    <span class="text-emerald-700/70 block text-[10px] uppercase font-bold">Wilayah</span>
                                    <span class="font-semibold text-slate-800 truncate">{{ report.wilayah?.nama || '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Deskripsi Masalah</h3>
                            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ report.description }}</p>
                        </div>

                        <div v-if="report.address" class="text-xs text-slate-600 flex items-center gap-1.5 pt-2 border-t border-slate-100">
                            <MapPin class="w-4 h-4 text-slate-400 shrink-0" />
                            <span>{{ report.address }} ({{ report.lat }}, {{ report.lng }})</span>
                        </div>

                        <!-- Info Pelapor Internal (khusus petugas) -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs">
                            <div class="flex items-center gap-1.5 font-bold text-slate-700 mb-2">
                                <User class="w-4 h-4 text-slate-500" />
                                <span>Info Pelapor (Internal Petugas)</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-slate-600">
                                <div><span class="text-slate-400">Nama:</span> <strong class="text-slate-800">{{ report.reporter_name || 'Anonim' }}</strong></div>
                                <div><span class="text-slate-400">Kontak:</span> <strong class="text-slate-800">{{ report.reporter_contact || '-' }}</strong></div>
                            </div>
                        </div>
                    </div>

                    <!-- Peta -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Titik Lokasi Laporan</h3>
                        <ReportMap :reports="[report]" :center="[report.lat, report.lng]" :zoom="16" :auto-locate="false" height="280px" />
                    </div>

                    <!-- Foto Bukti Awal & Penanganan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm space-y-3">
                            <div class="flex items-center gap-2 text-slate-700">
                                <Camera class="w-4 h-4 text-slate-500" />
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Foto Laporan Warga</h3>
                            </div>
                            <div v-if="initialPhotos.length === 0" class="text-xs text-slate-400 italic">Tidak ada foto awal.</div>
                            <div v-else class="space-y-2.5">
                                <a v-for="photo in initialPhotos" :key="photo.id" :href="photo.url" target="_blank" rel="noopener noreferrer" class="block rounded-xl overflow-hidden border border-slate-200">
                                    <img :src="photo.url" :alt="report.title" class="w-full h-40 object-cover" />
                                </a>
                            </div>
                        </div>

                        <div class="bg-emerald-50/40 rounded-2xl p-5 border border-emerald-200 shadow-sm space-y-3">
                            <div class="flex items-center gap-2 text-emerald-800">
                                <CheckCircle2 class="w-4 h-4 text-emerald-600" />
                                <h3 class="text-xs font-bold uppercase tracking-wider">Bukti Penanganan</h3>
                            </div>
                            <div v-if="proofPhotos.length === 0" class="text-xs text-emerald-700/70 italic">Belum ada foto bukti penanganan.</div>
                            <div v-else class="space-y-2.5">
                                <a v-for="photo in proofPhotos" :key="photo.id" :href="photo.url" target="_blank" rel="noopener noreferrer" class="block rounded-xl overflow-hidden border border-emerald-200 bg-white">
                                    <img :src="photo.url" alt="Bukti penanganan" class="w-full h-40 object-cover" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Aksi Petugas & Riwayat -->
                <div class="lg:col-span-5 space-y-6">
                    <!-- Form Perbarui Status -->
                    <div class="relative overflow-hidden bg-white rounded-2xl p-6 border border-blue-200/80 shadow-md shadow-blue-900/5 space-y-4">
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-600 via-cyan-500 to-teal-400"></div>
                        <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">
                            Perbarui Status Laporan
                        </h3>

                        <form @submit.prevent="submitStatusUpdate" class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Status Baru <span class="text-red-500">*</span></label>
                                <select
                                    v-model="statusForm.status"
                                    class="w-full text-xs border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500 font-semibold"
                                >
                                    <option value="diterima">Diterima</option>
                                    <option value="diverifikasi">Diverifikasi</option>
                                    <option value="ditindaklanjuti">Ditindaklanjuti</option>
                                    <option value="selesai">Selesai</option>
                                    <option value="ditolak">Ditolak</option>
                                </select>
                                <p v-if="statusForm.errors.status" class="text-xs font-semibold text-red-600 mt-1">{{ statusForm.errors.status }}</p>
                            </div>

                            <div v-if="statusForm.status === 'ditolak'" class="space-y-1">
                                <label class="block text-xs font-bold text-red-700">Alasan Penolakan Publik <span class="text-red-500">*</span></label>
                                <textarea
                                    v-model="statusForm.rejection_reason"
                                    rows="2"
                                    placeholder="Minimal 10 karakter..."
                                    class="w-full text-xs border border-red-200 rounded-lg p-2.5 bg-red-50/30 text-red-900"
                                ></textarea>
                                <p v-if="statusForm.errors.rejection_reason" class="text-xs font-semibold text-red-600">{{ statusForm.errors.rejection_reason }}</p>
                            </div>

                            <div v-if="statusForm.status === 'selesai'" class="space-y-2 bg-emerald-50/50 p-3 rounded-xl border border-emerald-200">
                                <label class="block text-xs font-bold text-emerald-800">Foto Bukti Penanganan <span class="text-red-500">*</span></label>
                                <input
                                    ref="proofFileInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    @change="handleProofPhotos"
                                    class="text-xs text-slate-600 w-full"
                                />
                                <p class="text-[11px] text-emerald-700">Minimal 1 foto hasil penanganan (maks. 5 MB/foto).</p>
                                <p v-for="(err, idx) in proofPhotoErrors" :key="idx" class="text-xs font-semibold text-red-600">{{ err }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Petugas (Audit Log) <span class="text-red-500">*</span></label>
                                <textarea
                                    v-model="statusForm.note"
                                    rows="3"
                                    placeholder="Catat langkah penanganan atau verifikasi (min. 5 karakter)..."
                                    class="w-full text-xs border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500"
                                ></textarea>
                                <p v-if="statusForm.errors.note" class="text-xs font-semibold text-red-600 mt-1">{{ statusForm.errors.note }}</p>
                            </div>

                            <button
                                type="submit"
                                :disabled="statusForm.processing"
                                class="w-full py-2.5 px-4 bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-700 hover:to-cyan-700 disabled:opacity-50 text-white font-bold text-xs rounded-xl shadow-md shadow-blue-600/20 transition"
                            >
                                {{ statusForm.processing ? 'Menyimpan...' : 'Simpan Pembaruan Status' }}
                            </button>
                        </form>
                    </div>

                    <!-- Form Tandai Duplikat -->
                    <div class="relative overflow-hidden bg-white rounded-2xl p-6 border border-amber-200/80 shadow-md shadow-amber-900/5 space-y-4">
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 to-orange-500"></div>
                        <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                            <Copy class="w-4 h-4 text-amber-600" />
                            <h3 class="text-base font-bold text-slate-900">Tandai sebagai Duplikat</h3>
                        </div>

                        <div v-if="report.is_duplicate && report.parent_report" class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-xs text-amber-900">
                            Sudah ditandai sebagai duplikat dari laporan
                            <Link :href="route('officer.reports.show', report.parent_report.id)" class="font-bold underline">
                                #{{ report.parent_report.report_no }}
                            </Link>.
                        </div>

                        <form @submit.prevent="submitDuplicate" class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Laporan Induk <span class="text-red-500">*</span></label>
                                <input
                                    v-model="duplicateForm.parent_report_no"
                                    type="text"
                                    placeholder="Cth: LPR-2026-000001"
                                    class="w-full text-xs font-mono border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500"
                                />
                                <p v-if="duplicateForm.errors.parent_report_no" class="text-xs font-semibold text-red-600 mt-1">
                                    {{ duplicateForm.errors.parent_report_no }}
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
                                <input
                                    v-model="duplicateForm.note"
                                    type="text"
                                    placeholder="Lokasi sama dengan laporan induk"
                                    class="w-full text-xs border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500"
                                />
                            </div>

                            <button
                                type="submit"
                                :disabled="duplicateForm.processing"
                                class="w-full py-2.5 px-4 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 disabled:opacity-50 text-white font-bold text-xs rounded-xl shadow-md shadow-amber-500/20 transition"
                            >
                                {{ duplicateForm.processing ? 'Memproses...' : 'Tandai Duplikat & Tutup Laporan' }}
                            </button>
                        </form>
                    </div>

                    <!-- Timeline Audit Status -->
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
                        <h3 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3">
                            Riwayat Audit Status
                        </h3>
                        <div class="space-y-4">
                            <div v-for="(log, idx) in report.status_logs" :key="log.id || idx" class="border-l-2 border-blue-200 pl-3 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <StatusBadge :status="log.to_status" size="sm" />
                                    <span class="text-[11px] text-slate-500">{{ formatDate(log.created_at) }}</span>
                                </div>
                                <p class="text-xs text-slate-700">{{ log.note }}</p>
                                <p v-if="log.actor" class="text-[11px] text-slate-400">Oleh: {{ log.actor.name }} ({{ log.actor.role }})</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Laporan -->
        <Modal :show="isDeleteModalOpen" @close="isDeleteModalOpen = false" max-width="sm">
            <div class="p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <Trash2 class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Hapus Laporan?</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Laporan <strong class="font-mono text-slate-800">{{ report.report_no }}</strong> beserta foto dan riwayat statusnya akan dihapus permanen.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        @click="isDeleteModalOpen = false"
                        :disabled="isDeleting"
                        class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="confirmDelete"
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
