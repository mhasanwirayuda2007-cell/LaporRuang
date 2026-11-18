<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ReportMap from '@/Components/ReportMap.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { 
    PlusCircle, 
    Filter, 
    MapPin, 
    Calendar, 
    Layers, 
    ArrowRight,
    Search,
    AlertCircle
} from 'lucide-vue-next';

const props = defineProps({
    reports: Array,
    categories: Array,
    wilayahList: Array,
    filters: Object,
    stats: Object,
});

const selectedCategory = ref(props.filters.category || '');
const selectedStatus = ref(props.filters.status || '');
const selectedWilayah = ref(props.filters.wilayah_id || '');
const searchQuery = ref(props.filters.q || '');

const applyFilters = () => {
    router.get(route('home'), {
        category: selectedCategory.value || undefined,
        status: selectedStatus.value || undefined,
        wilayah_id: selectedWilayah.value || undefined,
        q: searchQuery.value || undefined,
    }, { preserveState: true, replace: true });
};

const resetFilters = () => {
    selectedCategory.value = '';
    selectedStatus.value = '';
    selectedWilayah.value = '';
    searchQuery.value = '';
    applyFilters();
};

const formatDate = (isoString) => {
    if (!isoString) return '-';
    const date = new Date(isoString);
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};
</script>

<template>
    <Head title="Peta Sebaran Laporan Masalah Lingkungan" />

    <PublicLayout>
        <!-- Hero Section -->
        <section class="bg-gradient-to-b from-blue-50/60 to-white border-b border-slate-200 py-10 sm:py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-7 space-y-4">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                            <Layers class="w-3.5 h-3.5" />
                            <span>Platform Pelaporan Terbuka & Transparan</span>
                        </div>
                        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-slate-900 tracking-tight leading-tight">
                            Laporkan Masalah Lingkungan di Sekitar Anda.
                        </h1>
                        <p class="text-base sm:text-lg text-slate-600 max-w-2xl leading-relaxed">
                            Jalan rusak, lampu jalan padam, tumpukan sampah, atau genangan banjir &mdash; laporkan dalam waktu <strong class="text-slate-900">&lt; 90 detik</strong>. Pantau proses penanganannya secara publik tanpa perlu login.
                        </p>
                        <div class="pt-2 flex flex-wrap items-center gap-3">
                            <Link 
                                :href="route('reports.create')" 
                                class="inline-flex items-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-lg shadow-blue-600/20 transition transform active:scale-95"
                            >
                                <PlusCircle class="w-5 h-5" />
                                <span>Buat Laporan Baru</span>
                            </Link>
                            <a 
                                href="#peta-sebaran" 
                                class="inline-flex items-center gap-2 px-5 py-3 bg-white hover:bg-slate-50 text-slate-700 font-semibold rounded-xl border border-slate-300 shadow-xs transition"
                            >
                                <span>Lihat Peta Sebaran</span>
                                <ArrowRight class="w-4 h-4" />
                            </a>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="lg:col-span-5 grid grid-cols-2 gap-4">
                        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Laporan</div>
                            <div class="text-3xl font-extrabold text-slate-900 mt-2">{{ stats?.total || 0 }}</div>
                            <div class="text-xs text-slate-400 mt-1">Sejak sistem aktif</div>
                        </div>
                        <div class="bg-white p-5 rounded-2xl border border-blue-100 bg-blue-50/20 shadow-xs">
                            <div class="text-xs font-bold uppercase tracking-wider text-blue-700">Laporan Masuk</div>
                            <div class="text-3xl font-extrabold text-blue-700 mt-2">{{ stats?.diterima || 0 }}</div>
                            <div class="text-xs text-blue-600 mt-1">Antrean verifikasi</div>
                        </div>
                        <div class="bg-white p-5 rounded-2xl border border-amber-100 bg-amber-50/20 shadow-xs">
                            <div class="text-xs font-bold uppercase tracking-wider text-amber-700">Sedang Ditangani</div>
                            <div class="text-3xl font-extrabold text-amber-700 mt-2">{{ stats?.proses || 0 }}</div>
                            <div class="text-xs text-amber-600 mt-1">Proses di lapangan</div>
                        </div>
                        <div class="bg-white p-5 rounded-2xl border border-emerald-100 bg-emerald-50/20 shadow-xs">
                            <div class="text-xs font-bold uppercase tracking-wider text-emerald-700">Telah Selesai</div>
                            <div class="text-3xl font-extrabold text-emerald-700 mt-2">{{ stats?.selesai || 0 }}</div>
                            <div class="text-xs text-emerald-600 mt-1">Dengan bukti foto</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Map & Feed Section -->
        <section id="peta-sebaran" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
            <!-- Filter Bar -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
                    <div class="flex items-center gap-2 text-slate-800 font-bold text-sm shrink-0">
                        <Filter class="w-4 h-4 text-blue-600" />
                        <span>Filter Titik Laporan:</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 flex-1">
                        <!-- Category Filter -->
                        <select 
                            v-model="selectedCategory" 
                            @change="applyFilters"
                            class="text-xs bg-slate-50 border border-slate-200 rounded-lg py-2 px-3 focus:ring-blue-500 font-medium text-slate-700"
                        >
                            <option value="">Semua Kategori</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.slug">{{ cat.name }}</option>
                        </select>

                        <!-- Status Filter -->
                        <select 
                            v-model="selectedStatus" 
                            @change="applyFilters"
                            class="text-xs bg-slate-50 border border-slate-200 rounded-lg py-2 px-3 focus:ring-blue-500 font-medium text-slate-700"
                        >
                            <option value="">Semua Status</option>
                            <option value="diterima">Diterima</option>
                            <option value="diverifikasi">Diverifikasi</option>
                            <option value="ditindaklanjuti">Ditindaklanjuti</option>
                            <option value="selesai">Selesai</option>
                            <option value="ditolak">Ditolak</option>
                        </select>

                        <!-- Wilayah Filter -->
                        <select 
                            v-model="selectedWilayah" 
                            @change="applyFilters"
                            class="text-xs bg-slate-50 border border-slate-200 rounded-lg py-2 px-3 focus:ring-blue-500 font-medium text-slate-700"
                        >
                            <option value="">Semua Wilayah</option>
                            <option v-for="w in wilayahList" :key="w.id" :value="w.id">{{ w.nama }}</option>
                        </select>

                        <!-- Search Input -->
                        <div class="relative">
                            <input 
                                v-model="searchQuery" 
                                @keydown.enter="applyFilters"
                                type="text" 
                                placeholder="Cari kata kunci..." 
                                class="w-full text-xs bg-slate-50 border border-slate-200 rounded-lg py-2 pl-8 pr-3 focus:ring-blue-500 text-slate-700"
                            />
                            <Search class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" />
                        </div>
                    </div>

                    <button 
                        @click="resetFilters" 
                        class="text-xs font-semibold text-slate-500 hover:text-slate-800 underline self-center lg:self-auto shrink-0"
                    >
                        Reset Filter
                    </button>
                </div>
            </div>

            <!-- Map View Container -->
            <div>
                <ReportMap :reports="reports" height="480px" />
            </div>

            <!-- Report Cards Grid -->
            <div class="pt-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">Daftar Laporan Terkini</h2>
                        <p class="text-xs text-slate-500">Menampilkan {{ reports.length }} laporan sesuai filter</p>
                    </div>
                    <Link :href="route('reports.create')" class="text-xs font-bold text-blue-600 hover:underline">
                        + Tambah Laporan
                    </Link>
                </div>

                <div v-if="reports.length === 0" class="bg-white rounded-2xl p-12 text-center border border-slate-200">
                    <AlertCircle class="w-12 h-12 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-base font-bold text-slate-700">Tidak ada laporan yang sesuai</h3>
                    <p class="text-xs text-slate-500 mt-1">Coba ubah kriteria filter atau jadilah yang pertama melaporkan.</p>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <article 
                        v-for="rep in reports" 
                        :key="rep.id"
                        class="bg-white rounded-2xl border border-slate-200 shadow-xs hover:shadow-md transition overflow-hidden flex flex-col justify-between"
                    >
                        <div>
                            <!-- Photo Thumbnail if available -->
                            <div v-if="rep.photos && rep.photos.length > 0" class="h-44 bg-slate-100 overflow-hidden relative">
                                <img 
                                    :src="rep.photos[0].url" 
                                    :alt="rep.title" 
                                    class="w-full h-full object-cover"
                                    loading="lazy"
                                />
                                <span class="absolute bottom-2 right-2 bg-black/70 text-white text-[10px] font-semibold px-2 py-0.5 rounded">
                                    {{ rep.photos.length }} Foto
                                </span>
                            </div>

                            <div class="p-5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-500 tracking-wider font-mono">
                                        {{ rep.report_no }}
                                    </span>
                                    <StatusBadge :status="rep.status" :isOverdue="rep.is_overdue" size="sm" />
                                </div>

                                <h3 class="text-base font-bold text-slate-900 line-clamp-2 leading-snug">
                                    {{ rep.title || rep.description.substring(0, 50) + '...' }}
                                </h3>

                                <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                    {{ rep.description }}
                                </p>
                            </div>
                        </div>

                        <div class="px-5 pb-5 pt-2 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between">
                            <div class="flex items-center gap-1 truncate max-w-[65%]">
                                <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                <span class="truncate">{{ rep.address || rep.wilayah?.nama || 'Lokasi peta' }}</span>
                            </div>
                            <Link 
                                :href="route('reports.show', rep.report_no)" 
                                class="inline-flex items-center gap-1 font-bold text-blue-600 hover:text-blue-800"
                            >
                                <span>Lacak</span>
                                <ArrowRight class="w-3.5 h-3.5" />
                            </Link>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
