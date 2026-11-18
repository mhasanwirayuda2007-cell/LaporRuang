<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Modal from '@/Components/Modal.vue';
import { 
    Inbox, 
    CheckCircle2, 
    Wrench, 
    CheckCheck, 
    XCircle, 
    AlertTriangle, 
    Filter, 
    Search, 
    Eye, 
    Upload, 
    Layers, 
    FileText,
    Copy,
    ChevronRight,
    MapPin,
    Clock
} from 'lucide-vue-next';

const props = defineProps({
    reports: Object,
    categories: Array,
    wilayahList: Array,
    filters: Object,
    queueStats: Object,
});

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
    status: '',
    note: '',
    rejection_reason: '',
    proof_photos: [],
});

const openStatusModal = (report) => {
    activeReport.value = report;
    statusForm.reset();
    statusForm.clearErrors();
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
};

const handleProofPhotos = (e) => {
    statusForm.proof_photos = Array.from(e.target.files);
};

const submitStatusUpdate = () => {
    if (!activeReport.value) return;

    statusForm.patch(route('officer.reports.status', activeReport.value.id), {
        forceFormData: true,
        onSuccess: () => {
            closeStatusModal();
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

                <div class="flex items-center gap-2">
                    <Link :href="route('home')" target="_blank" class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Lihat Peta Publik &rarr;
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Queue Metrics Tabs -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <button 
                    @click="filterByStatusTab('')"
                    :class="[
                        'p-3.5 rounded-xl border text-left transition',
                        !selectedStatus && !overdueOnly ? 'bg-blue-600 text-white border-blue-600 shadow-md' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                    ]"
                >
                    <div class="text-[10px] font-bold uppercase tracking-wider opacity-80">Semua</div>
                    <div class="text-2xl font-black mt-1">{{ queueStats.total }}</div>
                </button>

                <button 
                    @click="filterByStatusTab('diterima')"
                    :class="[
                        'p-3.5 rounded-xl border text-left transition',
                        selectedStatus === 'diterima' ? 'bg-blue-600 text-white border-blue-600 shadow-md' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                    ]"
                >
                    <div class="text-[10px] font-bold uppercase tracking-wider opacity-80">Diterima</div>
                    <div class="text-2xl font-black mt-1">{{ queueStats.diterima }}</div>
                </button>

                <button 
                    @click="filterByStatusTab('diverifikasi')"
                    :class="[
                        'p-3.5 rounded-xl border text-left transition',
                        selectedStatus === 'diverifikasi' ? 'bg-amber-600 text-white border-amber-600 shadow-md' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                    ]"
                >
                    <div class="text-[10px] font-bold uppercase tracking-wider opacity-80">Diverifikasi</div>
                    <div class="text-2xl font-black mt-1">{{ queueStats.diverifikasi }}</div>
                </button>

                <button 
                    @click="filterByStatusTab('ditindaklanjuti')"
                    :class="[
                        'p-3.5 rounded-xl border text-left transition',
                        selectedStatus === 'ditindaklanjuti' ? 'bg-indigo-600 text-white border-indigo-600 shadow-md' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                    ]"
                >
                    <div class="text-[10px] font-bold uppercase tracking-wider opacity-80">Ditindak</div>
                    <div class="text-2xl font-black mt-1">{{ queueStats.ditindaklanjuti }}</div>
                </button>

                <button 
                    @click="filterByStatusTab('selesai')"
                    :class="[
                        'p-3.5 rounded-xl border text-left transition',
                        selectedStatus === 'selesai' ? 'bg-emerald-600 text-white border-emerald-600 shadow-md' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                    ]"
                >
                    <div class="text-[10px] font-bold uppercase tracking-wider opacity-80">Selesai</div>
                    <div class="text-2xl font-black mt-1">{{ queueStats.selesai }}</div>
                </button>

                <button 
                    @click="filterByOverdueTab"
                    :class="[
                        'p-3.5 rounded-xl border text-left transition',
                        overdueOnly ? 'bg-red-600 text-white border-red-600 shadow-md' : 'bg-white text-red-700 border-red-200 hover:bg-red-50/50'
                    ]"
                >
                    <div class="text-[10px] font-bold uppercase tracking-wider opacity-80 flex items-center gap-1">
                        <AlertTriangle class="w-3 h-3" />
                        <span>Terlambat SLA</span>
                    </div>
                    <div class="text-2xl font-black mt-1">{{ queueStats.terlambat }}</div>
                </button>
            </div>

            <!-- Filter Controls -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
                <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="relative">
                        <input 
                            v-model="search" 
                            @keydown.enter="applyFilters"
                            type="text" 
                            placeholder="Cari nomor, judul, atau isi..." 
                            class="w-full text-xs pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:ring-blue-500"
                        />
                        <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" />
                    </div>

                    <select 
                        v-model="selectedCategory" 
                        @change="applyFilters"
                        class="text-xs bg-slate-50 border border-slate-200 rounded-lg py-2 px-3 text-slate-700"
                    >
                        <option value="">Semua Kategori</option>
                        <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                    </select>

                    <select 
                        v-model="selectedWilayah" 
                        @change="applyFilters"
                        class="text-xs bg-slate-50 border border-slate-200 rounded-lg py-2 px-3 text-slate-700"
                    >
                        <option value="">Semua Wilayah</option>
                        <option v-for="w in wilayahList" :key="w.id" :value="w.id">{{ w.nama }}</option>
                    </select>
                </div>

                <button 
                    @click="applyFilters"
                    class="px-4 py-2 bg-slate-900 text-white rounded-lg text-xs font-bold hover:bg-slate-800 transition"
                >
                    Terapkan Filter
                </button>
            </div>

            <!-- Table Antrean Laporan -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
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
                                class="hover:bg-slate-50/80 transition"
                            >
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-mono font-bold text-slate-900">{{ rep.report_no }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ formatDate(rep.reported_at) }}</div>
                                </td>

                                <td class="px-4 py-4 max-w-xs">
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 mb-1">
                                        {{ rep.category?.name }}
                                    </span>
                                    <div class="font-bold text-slate-900 truncate">{{ rep.title || rep.description }}</div>
                                    <div class="text-slate-500 line-clamp-1 text-[11px] mt-0.5">{{ rep.description }}</div>
                                </td>

                                <td class="px-4 py-4 whitespace-nowrap text-slate-700">
                                    <div class="flex items-center gap-1">
                                        <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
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
                                        class="p-2 text-slate-500 hover:text-slate-800 rounded-lg hover:bg-slate-100 inline-flex items-center"
                                        title="Lihat Halaman Publik"
                                    >
                                        <Eye class="w-4 h-4" />
                                    </Link>

                                    <button 
                                        @click="openStatusModal(rep)"
                                        class="px-3 py-1.5 bg-blue-600 text-white rounded-lg font-bold text-xs hover:bg-blue-700 transition"
                                    >
                                        Proses Status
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
                        <Link 
                            v-for="(link, i) in reports.links" 
                            :key="i"
                            :href="link.url || '#'"
                            :class="[
                                'px-2.5 py-1 rounded text-xs',
                                link.active ? 'bg-blue-600 text-white font-bold' : 'text-slate-700 hover:bg-slate-100',
                                !link.url ? 'opacity-40 cursor-not-allowed' : ''
                            ]"
                            v-html="link.label"
                        />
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
                    </div>

                    <!-- Jika Selesai: Foto Bukti Wajib (AC-03.3) -->
                    <div v-if="statusForm.status === 'selesai'" class="space-y-2 bg-emerald-50/50 p-3 rounded-xl border border-emerald-200">
                        <label class="block text-xs font-bold text-emerald-800">Foto Bukti Penanganan Petugas <span class="text-red-500">*</span></label>
                        <input 
                            ref="proofFileInput"
                            type="file" 
                            accept="image/*" 
                            multiple 
                            @change="handleProofPhotos" 
                            class="text-xs text-slate-600"
                        />
                        <p class="text-[11px] text-emerald-700">Wajib mengunggah minimal 1 foto hasil penanganan di lapangan.</p>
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
    </AuthenticatedLayout>
</template>
