<script setup>
import { ref } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import { 
    Search, 
    PlusCircle, 
    Map, 
    Shield, 
    CheckCircle, 
    AlertCircle, 
    Menu, 
    X 
} from 'lucide-vue-next';

const page = usePage();
const searchNo = ref('');
const mobileMenuOpen = ref(false);

const handleSearch = () => {
    if (!searchNo.value.trim()) return;
    router.get(route('reports.search'), { report_no: searchNo.value.trim() });
};
</script>

<template>
    <div class="min-h-screen bg-slate-50 flex flex-col text-slate-900 font-sans">
        <!-- Top Navigation Bar -->
        <header class="bg-white border-b border-slate-200 sticky top-0 z-40 shadow-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <!-- Brand Logo -->
                    <div class="flex items-center gap-6">
                        <Link :href="route('home')" class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white font-bold shadow-md shadow-blue-500/20">
                                LR
                            </div>
                            <div>
                                <span class="font-extrabold text-xl tracking-tight text-slate-900">Lapor<span class="text-blue-600">Ruang</span></span>
                                <span class="hidden sm:inline-block ml-2 text-[11px] font-semibold uppercase tracking-wider bg-slate-100 text-slate-600 px-2 py-0.5 rounded">Publik</span>
                            </div>
                        </Link>

                        <nav class="hidden md:flex items-center gap-1">
                            <Link 
                                :href="route('home')" 
                                :class="[
                                    'px-3 py-2 rounded-lg text-sm font-medium transition',
                                    route().current('home') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
                                ]"
                            >
                                Peta & Sebaran
                            </Link>
                            <Link 
                                :href="route('reports.create')" 
                                :class="[
                                    'px-3 py-2 rounded-lg text-sm font-medium transition',
                                    route().current('reports.create') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
                                ]"
                            >
                                Buat Laporan
                            </Link>
                        </nav>
                    </div>

                    <!-- Report Search Quick Bar -->
                    <div class="hidden lg:block w-72">
                        <form @submit.prevent="handleSearch" class="relative">
                            <input
                                v-model="searchNo"
                                type="text"
                                placeholder="Cari nomor LPR-YYYY-..."
                                class="w-full pl-9 pr-3 py-1.5 text-xs bg-slate-100 border-none rounded-lg focus:bg-white focus:ring-2 focus:ring-blue-500 placeholder-slate-400"
                            />
                            <Search class="w-4 h-4 text-slate-400 absolute left-2.5 top-2" />
                        </form>
                    </div>

                    <!-- Action Buttons -->
                    <div class="hidden sm:flex items-center gap-3">
                        <Link 
                            :href="route('reports.create')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-semibold shadow-sm hover:bg-blue-700 transition"
                        >
                            <PlusCircle class="w-4 h-4" />
                            <span>Lapor Sekarang</span>
                        </Link>

                        <Link 
                            v-if="!$page.props.auth?.user"
                            :href="route('login')" 
                            class="inline-flex items-center gap-1.5 px-3 py-2 text-slate-600 hover:text-slate-900 text-sm font-medium rounded-lg hover:bg-slate-100 transition"
                        >
                            <Shield class="w-4 h-4" />
                            <span>Portal Petugas</span>
                        </Link>
                        <Link 
                            v-else
                            :href="route('dashboard')" 
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-900 text-white text-sm font-semibold rounded-xl hover:bg-slate-800 transition"
                        >
                            <span>Dasbor Petugas</span>
                        </Link>
                    </div>

                    <!-- Mobile menu button -->
                    <div class="flex sm:hidden">
                        <button 
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            class="p-2 text-slate-600 hover:text-slate-900 rounded-lg hover:bg-slate-100"
                        >
                            <Menu v-if="!mobileMenuOpen" class="w-6 h-6" />
                            <X v-else class="w-6 h-6" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile menu dropdown -->
            <div v-if="mobileMenuOpen" class="sm:hidden border-t border-slate-200 bg-white px-4 pt-2 pb-4 space-y-2">
                <form @submit.prevent="handleSearch" class="relative mt-2">
                    <input
                        v-model="searchNo"
                        type="text"
                        placeholder="Cari nomor laporan LPR-..."
                        class="w-full pl-9 pr-3 py-2 text-sm bg-slate-100 border border-slate-200 rounded-lg"
                    />
                    <Search class="w-4 h-4 text-slate-400 absolute left-3 top-3" />
                </form>

                <div class="pt-2 space-y-1">
                    <Link :href="route('home')" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 hover:bg-slate-100">
                        Peta Sebaran
                    </Link>
                    <Link :href="route('reports.create')" class="block px-3 py-2 rounded-lg text-base font-semibold text-blue-600 hover:bg-blue-50">
                        + Buat Laporan Baru
                    </Link>
                    <Link v-if="!$page.props.auth?.user" :href="route('login')" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-700 hover:bg-slate-100">
                        Masuk Petugas
                    </Link>
                    <Link v-else :href="route('dashboard')" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-900 hover:bg-slate-100">
                        Dasbor Petugas
                    </Link>
                </div>
            </div>
        </header>

        <!-- Flash Alert Messages -->
        <div v-if="$page.props.flash?.success" class="bg-emerald-50 border-b border-emerald-200 px-4 py-3">
            <div class="max-w-7xl mx-auto flex items-center gap-2 text-emerald-800 text-sm font-medium">
                <CheckCircle class="w-5 h-5 text-emerald-600 shrink-0" />
                <span>{{ $page.props.flash.success }}</span>
            </div>
        </div>

        <div v-if="$page.props.flash?.error" class="bg-rose-50 border-b border-rose-200 px-4 py-3">
            <div class="max-w-7xl mx-auto flex items-center gap-2 text-rose-800 text-sm font-medium">
                <AlertCircle class="w-5 h-5 text-rose-600 shrink-0" />
                <span>{{ $page.props.flash.error }}</span>
            </div>
        </div>

        <!-- Main Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Public Footer -->
        <footer class="bg-white border-t border-slate-200 mt-12 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center sm:text-left flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
                <div>
                    <span class="font-semibold text-slate-700">LaporRuang</span> &mdash; Platform Pelaporan Masalah Lingkungan Berbasis Komunitas.
                    <div class="mt-1 text-slate-400">Sesuai UU No. 25/2009 tentang Pelayanan Publik & Perpres No. 54/2010.</div>
                </div>
                <div class="flex items-center gap-4">
                    <Link :href="route('home')" class="hover:underline">Peta Sebaran</Link>
                    <Link :href="route('reports.create')" class="hover:underline">Lapor Masalah</Link>
                    <Link :href="route('login')" class="hover:underline">Petugas Dinas</Link>
                </div>
            </div>
        </footer>
    </div>
</template>
