<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ReportMap from '@/Components/ReportMap.vue';
import { 
    Camera, 
    Trash2, 
    MapPin, 
    Tag, 
    FileText, 
    User, 
    Send, 
    AlertCircle, 
    Check, 
    HelpCircle
} from 'lucide-vue-next';

const props = defineProps({
    categories: Array,
    wilayahList: Array,
});

const form = useForm({
    photos: [],
    category_id: props.categories?.[0]?.id || '',
    lat: -6.175392,
    lng: 106.827153,
    address: '',
    wilayah_id: '',
    title: '',
    description: '',
    reporter_name: '',
    reporter_contact: '',
});

const filePreviews = ref([]);
const fileInput = ref(null);

const handlePhotoSelection = (e) => {
    const files = Array.from(e.target.files);
    if (!files.length) return;

    if (form.photos.length + files.length > 5) {
        alert('Maksimal 5 foto per laporan.');
        return;
    }

    files.forEach((file) => {
        if (file.size > 5 * 1024 * 1024) {
            alert(`File "${file.name}" melebihi ukuran maksimal 5 MB.`);
            return;
        }

        form.photos.push(file);

        const reader = new FileReader();
        reader.onload = (loadEvent) => {
            filePreviews.value.push({
                name: file.name,
                url: loadEvent.target.result,
            });
        };
        reader.readAsDataURL(file);
    });

    // Reset input
    if (fileInput.value) fileInput.value.value = '';
};

const removePhoto = (index) => {
    form.photos.splice(index, 1);
    filePreviews.value.splice(index, 1);
};

const mapCoordinates = computed({
    get: () => ({ lat: form.lat, lng: form.lng }),
    set: (coords) => {
        form.lat = coords.lat;
        form.lng = coords.lng;
    }
});

const descriptionLength = computed(() => (form.description || '').length);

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
                <Link :href="route('home')" class="text-xs font-semibold text-blue-600 hover:underline">
                    &larr; Kembali ke Peta Sebaran
                </Link>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mt-2">
                    Form Pelaporan Masalah Lingkungan
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Isi 4 bagian wajib di bawah ini. Laporan Anda langsung memperoleh nomor pelacakan unik.
                </p>
            </div>

            <form @submit.prevent="submitReport" class="space-y-6">
                <!-- Bagian 1: Foto Bukti (Wajib 1 - 5 foto) -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center">1</span>
                            <h2 class="text-base font-bold text-slate-900">Unggah Foto Bukti Masalah <span class="text-red-500">*</span></h2>
                        </div>
                        <span class="text-xs font-semibold" :class="form.photos.length >= 1 ? 'text-emerald-600' : 'text-slate-400'">
                            {{ form.photos.length }} / 5 Foto
                        </span>
                    </div>

                    <p class="text-xs text-slate-500">
                        Ambil atau pilih foto langsung dari kamera/galeri Anda (maks. 5 MB per foto, format JPG/PNG/WebP).
                    </p>

                    <!-- Preview Grid -->
                    <div v-if="filePreviews.length > 0" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div 
                            v-for="(preview, idx) in filePreviews" 
                            :key="idx" 
                            class="relative aspect-video rounded-xl overflow-hidden border border-slate-200 bg-slate-100 group"
                        >
                            <img :src="preview.url" :alt="preview.name" class="w-full h-full object-cover" />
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

                    <!-- Upload Input -->
                    <div v-if="form.photos.length < 5">
                        <input 
                            ref="fileInput"
                            type="file" 
                            accept="image/jpeg,image/png,image/webp" 
                            multiple 
                            @change="handlePhotoSelection" 
                            class="hidden" 
                            id="photo-upload"
                        />
                        <label 
                            for="photo-upload" 
                            class="flex flex-col items-center justify-center p-6 border-2 border-dashed border-slate-300 rounded-xl hover:border-blue-500 hover:bg-blue-50/30 cursor-pointer transition"
                        >
                            <Camera class="w-8 h-8 text-blue-600 mb-2" />
                            <span class="text-xs font-bold text-slate-700">Ketuk untuk Ambil Foto / Pilih Berkas</span>
                            <span class="text-[11px] text-slate-400 mt-0.5">Dapat memilih hingga 5 foto sekaligus</span>
                        </label>
                    </div>

                    <div v-if="form.errors.photos" class="text-xs font-semibold text-red-600 flex items-center gap-1">
                        <AlertCircle class="w-3.5 h-3.5" />
                        <span>{{ form.errors.photos }}</span>
                    </div>
                </div>

                <!-- Bagian 2: Kategori Masalah -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center">2</span>
                        <h2 class="text-base font-bold text-slate-900">Pilih Kategori Masalah <span class="text-red-500">*</span></h2>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <button 
                            type="button" 
                            v-for="cat in categories" 
                            :key="cat.id"
                            @click="form.category_id = cat.id"
                            :class="[
                                'p-3.5 rounded-xl border text-left transition flex flex-col justify-between h-24',
                                form.category_id === cat.id 
                                    ? 'border-blue-600 bg-blue-50/50 ring-2 ring-blue-500/30 shadow-xs' 
                                    : 'border-slate-200 hover:border-slate-300 bg-white'
                            ]"
                        >
                            <div class="flex items-center justify-between w-full">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">SLA: {{ cat.sla_hours }}j</span>
                                <div v-if="form.category_id === cat.id" class="w-4 h-4 rounded-full bg-blue-600 text-white flex items-center justify-center">
                                    <Check class="w-3 h-3 stroke-[3]" />
                                </div>
                            </div>
                            <span class="text-sm font-bold text-slate-800">{{ cat.name }}</span>
                        </button>
                    </div>

                    <div v-if="form.errors.category_id" class="text-xs font-semibold text-red-600">
                        {{ form.errors.category_id }}
                    </div>
                </div>

                <!-- Bagian 3: Titik Lokasi Peta (Wajib) -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center">3</span>
                            <h2 class="text-base font-bold text-slate-900">Tentukan Lokasi Kejadian <span class="text-red-500">*</span></h2>
                        </div>
                        <span class="text-xs font-mono text-slate-500">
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
                        height="320px" 
                    />

                    <!-- Detail Alamat & Wilayah (Opsional pelengkap) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Patokan Alamat / Nama Jalan</label>
                            <input 
                                v-model="form.address" 
                                type="text" 
                                placeholder="Cth: Depan SDN 01, Jl. Melati Raya" 
                                class="w-full text-xs border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Wilayah Administratif</label>
                            <select 
                                v-model="form.wilayah_id" 
                                class="w-full text-xs border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500"
                            >
                                <option value="">Pilih Wilayah (opsional)</option>
                                <option v-for="w in wilayahList" :key="w.id" :value="w.id">{{ w.nama }} ({{ w.tingkat }})</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Bagian 4: Keterangan Masalah (Wajib 20-1000 karakter) -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center">4</span>
                            <h2 class="text-base font-bold text-slate-900">Keterangan Detail Masalah <span class="text-red-500">*</span></h2>
                        </div>
                        <span 
                            class="text-xs font-semibold"
                            :class="descriptionLength >= 20 && descriptionLength <= 1000 ? 'text-emerald-600' : 'text-slate-400'"
                        >
                            {{ descriptionLength }} / 1.000 Karakter (Min. 20)
                        </span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Judul Singkat (Opsional)</label>
                        <input 
                            v-model="form.title" 
                            type="text" 
                            placeholder="Cth: Aspal amblas sedalam 15 cm" 
                            class="w-full text-xs border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500 mb-3"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Lengkap <span class="text-red-500">*</span></label>
                        <textarea 
                            v-model="form.description" 
                            rows="4" 
                            placeholder="Jelaskan kondisi masalah, dampak terhadap lalu lintas/warga sekitar, dan perkiraan waktu kejadian..."
                            class="w-full text-xs border border-slate-200 rounded-lg p-3 focus:ring-blue-500"
                        ></textarea>
                        <div v-if="form.errors.description" class="text-xs font-semibold text-red-600 mt-1">
                            {{ form.errors.description }}
                        </div>
                    </div>
                </div>

                <!-- Bagian Opsional: Identitas & Kontak Pelapor -->
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <User class="w-5 h-5 text-slate-500" />
                            <h2 class="text-base font-bold text-slate-900">Kontak Pelapor (Opsional)</h2>
                        </div>
                        <span class="text-xs font-semibold text-slate-400">Mode Anonim Didukung</span>
                    </div>

                    <p class="text-xs text-slate-500">
                        Data kontak hanya digunakan oleh petugas untuk konfirmasi tindak lanjut dan tidak akan pernah ditampilkan ke publik.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap / Panggilan</label>
                            <input 
                                v-model="form.reporter_name" 
                                type="text" 
                                placeholder="Boleh dikosongkan jika anonim" 
                                class="w-full text-xs border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp / Email</label>
                            <input 
                                v-model="form.reporter_contact" 
                                type="text" 
                                placeholder="08xxxxxxxxxx atau email@domain.com" 
                                class="w-full text-xs border border-slate-200 rounded-lg p-2.5 focus:ring-blue-500"
                            />
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button 
                        type="submit" 
                        :disabled="form.processing || form.photos.length === 0 || descriptionLength < 20"
                        class="w-full py-4 px-6 rounded-2xl bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 text-white font-extrabold text-base shadow-lg shadow-blue-600/20 transition flex items-center justify-center gap-2 cursor-pointer disabled:cursor-not-allowed"
                    >
                        <Send class="w-5 h-5" />
                        <span>{{ form.processing ? 'Sedang Mengirim Laporan...' : 'Kirim Laporan Sekarang' }}</span>
                    </button>
                    <p class="text-center text-[11px] text-slate-400 mt-2">
                        Dengan mengirimkan laporan, Anda menyetujui pemrosesan data publik sesuai ketentuan perlindungan privasi.
                    </p>
                </div>
            </form>
        </div>
    </PublicLayout>
</template>
