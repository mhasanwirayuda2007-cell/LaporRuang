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
    <div class="min-h-screen bg-gradient-to-br from-sky-50/75 via-slate-50 to-teal-50/55 flex flex-col text-slate-900 font-sans">
        <!-- Top Navigation Bar -->
        <header class="bg-white/90 backdrop-blur-xl border-b border-sky-100/90 shadow-sm shadow-sky-900/5 sticky top-0 z-40 print:hidden">
            <div class="h-1 w-full bg-gradient-to-r from-blue-600 via-cyan-500 to-emerald-500"></div>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16 gap-4">
                    <!-- Brand & Nav Links -->
                    <div class="flex items-center gap-7">
                        <Link :href="route('home')" class="shrink-0">
                            <ApplicationLogo />
                        </Link>

                        <nav class="hidden md:flex items-center gap-1.5">
                            <Link
                                :href="route('home')"
                                :class="[
                                    'px-3.5 py-2 rounded-xl text-sm transition',
                                    route().current('home')
                                        ? 'bg-gradient-to-r from-blue-50 to-cyan-50 text-blue-700 border border-blue-200/70 font-bold shadow-sm shadow-blue-500/5'
                                        : 'text-slate-600 font-semibold hover:text-blue-700 hover:bg-sky-50/80'
                                ]"
                            >
                                Peta &amp; Sebaran
                            </Link>
                            <Link
                                :href="route('reports.create')"
                                :class="[
                                    'px-3.5 py-2 rounded-xl text-sm transition',
                                    route().current('reports.create')
                                        ? 'bg-gradient-to-r from-blue-50 to-cyan-50 text-blue-700 border border-blue-200/70 font-bold shadow-sm shadow-blue-500/5'
                                        : 'text-slate-600 font-semibold hover:text-blue-700 hover:bg-sky-50/80'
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
                                class="w-full pl-9 pr-16 py-2 text-xs bg-sky-50/60 border border-sky-200/80 rounded-xl focus:bg-white focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/15 placeholder-slate-400 transition"
                            />
                            <Search class="w-3.5 h-3.5 text-cyan-600 absolute left-3" />
                            <button
                                type="submit"
                                class="absolute right-1.5 px-2.5 py-1 text-[11px] font-bold bg-gradient-to-r from-blue-600 to-cyan-600 text-white hover:from-blue-700 hover:to-cyan-700 rounded-lg shadow-sm transition"
                            >
                                Lacak
                            </button>
                        </form>
                    </div>

                    <!-- Action Buttons -->
                    <div class="hidden sm:flex items-center gap-2.5 shrink-0">
                        <Link
                            :href="route('reports.create')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-blue-600 via-indigo-600 to-cyan-600 hover:from-blue-700 hover:via-indigo-700 hover:to-cyan-700 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-600/25 transition active:scale-[0.98]"
                        >
                            <PlusCircle class="w-4 h-4" />
                            <span>Lapor Sekarang</span>
                        </Link>

                        <Link
                            v-if="!$page.props.auth?.user"
                            :href="route('login')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 text-indigo-700 hover:text-indigo-900 bg-indigo-50/90 hover:bg-indigo-100 border border-indigo-200/80 text-xs font-bold rounded-xl transition"
                        >
                            <Shield class="w-3.5 h-3.5 text-indigo-600" />
                            <span>Portal Petugas</span>
                        </Link>
                        <Link
                            v-else-if="isOfficer($page.props.auth.user)"
                            :href="route('dashboard')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-gradient-to-r from-slate-800 to-indigo-900 text-white text-xs font-bold rounded-xl hover:from-slate-900 hover:to-indigo-950 shadow-sm transition"
                        >
                            <Shield class="w-3.5 h-3.5 text-cyan-300" />
                            <span>Dasbor Petugas</span>
                        </Link>
                        <Link
                            v-else
                            :href="route('profile.edit')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-teal-50 text-teal-800 border border-teal-200 text-xs font-semibold rounded-xl hover:bg-teal-100 transition"
                        >
                            <span>{{ $page.props.auth.user.name }}</span>
                        </Link>
                    </div>

                    <!-- Mobile menu button -->
                    <div class="flex sm:hidden">
                        <button
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            class="p-2 text-slate-600 hover:text-blue-700 rounded-xl hover:bg-sky-50"
                        >
                            <Menu v-if="!mobileMenuOpen" class="w-6 h-6" />
                            <X v-else class="w-6 h-6" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile menu dropdown -->
            <div v-if="mobileMenuOpen" class="sm:hidden border-t border-sky-100 bg-white/95 px-4 pt-3 pb-4 space-y-2">
                <form @submit.prevent="handleSearch" class="relative flex items-center">
                    <input
                        v-model="searchNo"
                        type="text"
                        placeholder="Lacak nomor LPR-..."
                        class="w-full pl-9 pr-16 py-2 text-sm bg-sky-50/70 border border-sky-200 rounded-xl"
                    />
                    <Search class="w-4 h-4 text-cyan-600 absolute left-3" />
                    <button type="submit" class="absolute right-1.5 px-2.5 py-1 text-xs font-bold bg-blue-600 text-white rounded-lg">
                        Lacak
                    </button>
                </form>

                <div class="pt-2 space-y-1">
                    <Link :href="route('home')" class="block px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:bg-sky-50 hover:text-blue-700">
                        Peta Sebaran
                    </Link>
                    <Link :href="route('reports.create')" class="block px-3 py-2 rounded-xl text-sm font-bold text-blue-700 bg-blue-50/80 hover:bg-blue-100">
                        + Buat Laporan Baru
                    </Link>
                    <Link v-if="!$page.props.auth?.user" :href="route('login')" class="block px-3 py-2 rounded-xl text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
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
        <div v-if="$page.props.demo_mode" class="bg-gradient-to-r from-amber-50 via-orange-50/90 to-yellow-50 border-b border-amber-200/90 px-4 py-2.5 print:hidden">
            <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2 text-amber-900 text-xs">
                <div class="flex items-center gap-2 font-medium">
                    <span class="w-6 h-6 rounded-lg bg-amber-500/15 text-amber-700 flex items-center justify-center shrink-0">
                        <FlaskConical class="w-3.5 h-3.5" />
                    </span>
                    <span>
                        <strong class="font-bold">Mode Demo Aktif:</strong>
                        Pengunjung dari luar Desa Suak dapat mencoba mengirim laporan (GPS disimulasikan di Desa Suak).
                    </span>
                </div>
                <Link
                    :href="route('reports.create')"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-500/15 hover:bg-amber-500/25 font-bold text-amber-900 transition shrink-0"
                >
                    Coba Buat Laporan &rarr;
                </Link>
            </div>
        </div>

        <!-- Flash Alert Messages -->
        <div v-if="$page.props.flash?.success" class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-200 px-4 py-3">
            <div class="max-w-7xl mx-auto flex items-center gap-2 text-emerald-800 text-xs sm:text-sm font-semibold">
                <CheckCircle class="w-4 h-4 text-emerald-600 shrink-0" />
                <span>{{ $page.props.flash.success }}</span>
            </div>
        </div>

        <div v-if="$page.props.flash?.error" class="bg-gradient-to-r from-rose-50 to-red-50 border-b border-rose-200 px-4 py-3">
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
        <footer class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-slate-300 mt-16 print:hidden">
            <div class="h-1 w-full bg-gradient-to-r from-blue-500 via-cyan-400 to-emerald-400"></div>
            <div class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-cyan-500/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-indigo-500/15 blur-3xl"></div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-3 gap-8 text-xs">
                <div class="space-y-3.5">
                    <ApplicationLogo dark />
                    <p class="leading-relaxed text-slate-300/90 max-w-xs">
                        Platform pelaporan masalah lingkungan berbasis peta geospasial khusus wilayah <strong class="text-white">Desa Suak, Kec. Sidomulyo, Kab. Lampung Selatan, Lampung 35353</strong>.
                    </p>
                </div>

                <div class="space-y-3">
                    <div class="font-bold text-cyan-300 uppercase tracking-wider text-[11px]">Navigasi Publik</div>
                    <div class="flex flex-col gap-2.5 text-slate-300">
                        <Link :href="route('home')" class="hover:text-cyan-300 transition w-fit">Peta Sebaran Masalah</Link>
                        <Link :href="route('reports.create')" class="hover:text-cyan-300 transition w-fit">Buat Laporan Baru</Link>
                        <Link :href="route('login')" class="hover:text-cyan-300 transition w-fit">Portal Petugas Dinas</Link>
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="font-bold text-emerald-300 uppercase tracking-wider text-[11px]">Standar Pelayanan</div>
                    <p class="leading-relaxed text-slate-300/90">
                        Pelaporan warga terbuka tanpa login, rekam jejak audit status permanen, serta verifikasi foto penyelesaian di lapangan.
                    </p>
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10 text-[11px] text-slate-300">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span>Sesuai UU No. 25/2009 tentang Pelayanan Publik</span>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>
