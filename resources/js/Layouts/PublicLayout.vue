<script setup>
import { ref } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import {
    Search,
    PlusCircle,
    Shield,
    CheckCircle,
    AlertCircle,
    Menu,
    X,
    FlaskConical,
} from 'lucide-vue-next';

const page = usePage();
const searchNo = ref('');
const mobileMenuOpen = ref(false);
const isOfficer = (user) => ['petugas', 'admin_wilayah', 'super_admin'].includes(user?.role);

const handleSearch = () => {
    if (!searchNo.value.trim()) return;
    router.get(route('reports.search'), { report_no: searchNo.value.trim() });
};
</script>

<template>
    <div class="min-h-screen bg-slate-50 flex flex-col text-slate-900 font-sans">
        <!-- Top Navigation Bar -->
        <header class="bg-white/95 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-40 print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16 gap-4">
                    <!-- Brand & Nav Links -->
                    <div class="flex items-center gap-7">
                        <Link :href="route('home')" class="shrink-0">
                            <ApplicationLogo />
                        </Link>

                        <nav class="hidden md:flex items-center gap-1">
                            <Link
                                :href="route('home')"
                                :class="[
                                    'px-3.5 py-2 rounded-xl text-sm transition',
                                    route().current('home')
                                        ? 'bg-blue-50 text-blue-700 font-bold'
                                        : 'text-slate-600 font-medium hover:text-slate-900 hover:bg-slate-100'
                                ]"
                            >
                                Peta &amp; Sebaran
                            </Link>
                            <Link
                                :href="route('reports.create')"
                                :class="[
                                    'px-3.5 py-2 rounded-xl text-sm transition',
                                    route().current('reports.create')
                                        ? 'bg-blue-50 text-blue-700 font-bold'
                                        : 'text-slate-600 font-medium hover:text-slate-900 hover:bg-slate-100'
                                ]"
                            >
                                Buat Laporan
                            </Link>
                        </nav>
                    </div>

                    <!-- Report Search Quick Bar -->
                    <div class="hidden lg:block flex-1 max-w-xs">
                        <form @submit.prevent="handleSearch" class="relative flex items-center">
                            <input
                                v-model="searchNo"
                                type="text"
                                placeholder="Lacak nomor LPR-2026-..."
                                class="w-full pl-9 pr-14 py-2 text-xs bg-slate-100/80 border border-slate-200/80 rounded-xl focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/15 placeholder-slate-400 transition"
                            />
                            <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3" />
                            <button
                                type="submit"
                                class="absolute right-1.5 px-2.5 py-1 text-[11px] font-bold text-blue-600 hover:bg-blue-50 rounded-lg transition"
                            >
                                Lacak
                            </button>
                        </form>
                    </div>

                    <!-- Action Buttons -->
                    <div class="hidden sm:flex items-center gap-2.5 shrink-0">
                        <Link
                            :href="route('reports.create')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-sm shadow-blue-600/20 transition"
                        >
                            <PlusCircle class="w-4 h-4" />
                            <span>Lapor Sekarang</span>
                        </Link>

                        <Link
                            v-if="!$page.props.auth?.user"
                            :href="route('login')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 text-slate-700 hover:text-slate-900 bg-slate-100/80 hover:bg-slate-200/80 text-xs font-semibold rounded-xl transition"
                        >
                            <Shield class="w-3.5 h-3.5 text-slate-500" />
                            <span>Portal Petugas</span>
                        </Link>
                        <Link
                            v-else-if="isOfficer($page.props.auth.user)"
                            :href="route('dashboard')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-900 text-white text-xs font-bold rounded-xl hover:bg-slate-800 transition"
                        >
                            <Shield class="w-3.5 h-3.5" />
                            <span>Dasbor Petugas</span>
                        </Link>
                        <Link
                            v-else
                            :href="route('profile.edit')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 text-slate-800 text-xs font-semibold rounded-xl hover:bg-slate-200 transition"
                        >
                            <span>{{ $page.props.auth.user.name }}</span>
                        </Link>
                    </div>

                    <!-- Mobile menu button -->
                    <div class="flex sm:hidden">
                        <button
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            class="p-2 text-slate-600 hover:text-slate-900 rounded-xl hover:bg-slate-100"
                        >
                            <Menu v-if="!mobileMenuOpen" class="w-6 h-6" />
                            <X v-else class="w-6 h-6" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile menu dropdown -->
            <div v-if="mobileMenuOpen" class="sm:hidden border-t border-slate-200 bg-white px-4 pt-3 pb-4 space-y-2">
                <form @submit.prevent="handleSearch" class="relative flex items-center">
                    <input
                        v-model="searchNo"
                        type="text"
                        placeholder="Lacak nomor LPR-..."
                        class="w-full pl-9 pr-14 py-2 text-sm bg-slate-100 border border-slate-200 rounded-xl"
                    />
                    <Search class="w-4 h-4 text-slate-400 absolute left-3" />
                    <button type="submit" class="absolute right-2 px-2 py-1 text-xs font-bold text-blue-600">
                        Lacak
                    </button>
                </form>

                <div class="pt-2 space-y-1">
                    <Link :href="route('home')" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Peta Sebaran
                    </Link>
                    <Link :href="route('reports.create')" class="block px-3 py-2 rounded-xl text-sm font-bold text-blue-600 hover:bg-blue-50">
                        + Buat Laporan Baru
                    </Link>
                    <Link v-if="!$page.props.auth?.user" :href="route('login')" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Masuk Petugas
                    </Link>
                    <Link v-else-if="isOfficer($page.props.auth.user)" :href="route('dashboard')" class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-900 hover:bg-slate-100">
                        Dasbor Petugas
                    </Link>
                    <Link v-else :href="route('profile.edit')" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-900 hover:bg-slate-100">
                        Profil Saya ({{ $page.props.auth.user.name }})
                    </Link>
                </div>
            </div>
        </header>

        <!-- Demo Mode Banner -->
        <div v-if="$page.props.demo_mode" class="bg-amber-50 border-b border-amber-200 px-4 py-2 print:hidden">
            <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2 text-amber-900 text-xs">
                <div class="flex items-center gap-2 font-medium">
                    <FlaskConical class="w-4 h-4 text-amber-600 shrink-0" />
                    <span>
                        <strong class="font-bold">Mode Demo Aktif:</strong>
                        Pengunjung dari luar Desa Suak dapat mencoba mengirim laporan (GPS disimulasikan di Desa Suak).
                    </span>
                </div>
                <Link
                    :href="route('reports.create')"
                    class="font-bold text-amber-900 underline hover:text-amber-700 shrink-0"
                >
                    Coba Buat Laporan &rarr;
                </Link>
            </div>
        </div>

        <!-- Flash Alert Messages -->
        <div v-if="$page.props.flash?.success" class="bg-emerald-50 border-b border-emerald-200 px-4 py-3">
            <div class="max-w-7xl mx-auto flex items-center gap-2 text-emerald-800 text-xs sm:text-sm font-semibold">
                <CheckCircle class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ $page.props.flash.success }}</span>
            </div>
        </div>

        <div v-if="$page.props.flash?.error" class="bg-rose-50 border-b border-rose-200 px-4 py-3">
            <div class="max-w-7xl mx-auto flex items-center gap-2 text-rose-800 text-xs sm:text-sm font-semibold">
                <AlertCircle class="w-4 h-4 text-rose-600 shrink-0" />
                <span>{{ $page.props.flash.error }}</span>
            </div>
        </div>

        <!-- Main Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Public Footer -->
        <footer class="bg-white border-t border-slate-200 mt-16 py-10 print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-3 gap-8 text-xs text-slate-500">
                <div class="space-y-3">
                    <ApplicationLogo />
                    <p class="leading-relaxed text-slate-500 max-w-xs">
                        Platform pelaporan masalah lingkungan berbasis peta geospasial khusus wilayah <strong>Desa Suak, Kec. Sidomulyo, Kab. Lampung Selatan, Lampung 35353</strong>.
                    </p>
                </div>

                <div class="space-y-2.5">
                    <div class="font-bold text-slate-800 uppercase tracking-wider text-[11px]">Navigasi Publik</div>
                    <div class="flex flex-col gap-2">
                        <Link :href="route('home')" class="hover:text-blue-600 transition">Peta Sebaran Masalah</Link>
                        <Link :href="route('reports.create')" class="hover:text-blue-600 transition">Buat Laporan Baru</Link>
                        <Link :href="route('login')" class="hover:text-blue-600 transition">Portal Petugas Dinas</Link>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="font-bold text-slate-800 uppercase tracking-wider text-[11px]">Standar Pelayanan</div>
                    <p class="leading-relaxed">
                        Pelaporan warga terbuka tanpa login, rekam jejak audit status permanen, serta verifikasi foto penyelesaian di lapangan.
                    </p>
                    <div class="text-[11px] text-slate-400">Sesuai UU No. 25/2009 tentang Pelayanan Publik.</div>
                </div>
            </div>
        </footer>
    </div>
</template>
