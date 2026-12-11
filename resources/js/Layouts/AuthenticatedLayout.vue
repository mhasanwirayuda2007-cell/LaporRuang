<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { CheckCircle, AlertCircle } from 'lucide-vue-next';

const page = usePage();
const showingNavigationDropdown = ref(false);
</script>

<template>
    <div>
        <div class="min-h-screen bg-gradient-to-br from-sky-50/75 via-slate-50 to-indigo-50/50 font-sans">
            <nav class="border-b border-sky-100/90 bg-white/90 backdrop-blur-xl shadow-sm shadow-sky-900/5 sticky top-0 z-30">
                <div class="h-1 w-full bg-gradient-to-r from-indigo-600 via-blue-500 to-teal-400"></div>
                <!-- Primary Navigation Menu -->
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 justify-between items-center">
                        <div class="flex items-center gap-8">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')">
                                    <ApplicationLogo />
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div class="hidden space-x-1.5 sm:flex items-center">
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard') || route().current('officer.reports.show')"
                                >
                                    Antrean Kerja
                                </NavLink>
                                <NavLink
                                    :href="route('home')"
                                    :active="route().current('home')"
                                >
                                    Peta Publik
                                </NavLink>
                                <NavLink
                                    :href="route('reports.create')"
                                    :active="route().current('reports.create')"
                                >
                                    + Form Lapor
                                </NavLink>
                            </div>
                        </div>

                        <div class="hidden sm:flex sm:items-center sm:gap-2">
                            <!-- Wilayah Scope Badge -->
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-teal-50 text-teal-800 border border-teal-200/80">
                                {{ $page.props.auth.user.wilayah?.nama || 'Semua Wilayah' }}
                            </span>
                            <!-- User Role Badge -->
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-gradient-to-r from-indigo-600 to-blue-600 text-white shadow-sm shadow-indigo-500/20">
                                {{ $page.props.auth.user.role || 'Petugas' }}
                            </span>

                            <!-- Settings Dropdown -->
                            <div class="relative ms-2">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none"
                                            >
                                                {{ $page.props.auth.user.name }}

                                                <svg
                                                    class="-me-0.5 ms-2 h-3.5 w-3.5 text-slate-400"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink :href="route('profile.edit')">
                                            Profil Saya
                                        </DropdownLink>
                                        <DropdownLink :href="route('home')">
                                            Tampilan Warga
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            Keluar (Log Out)
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <!-- Hamburger -->
                        <div class="-me-2 flex items-center sm:hidden">
                            <button
                                @click="showingNavigationDropdown = !showingNavigationDropdown"
                                class="inline-flex items-center justify-center rounded-md p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-500 focus:outline-none"
                            >
                                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path
                                        :class="{ hidden: showingNavigationDropdown, 'inline-flex': !showingNavigationDropdown }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        :class="{ hidden: !showingNavigationDropdown, 'inline-flex': showingNavigationDropdown }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Responsive Navigation Menu -->
                <div :class="{ block: showingNavigationDropdown, hidden: !showingNavigationDropdown }" class="sm:hidden border-t border-slate-200 bg-white">
                    <div class="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink :href="route('dashboard')" :active="route().current('dashboard')">
                            Antrean Kerja Petugas
                        </ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('home')" :active="route().current('home')">
                            Peta Sebaran Publik
                        </ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('reports.create')" :active="route().current('reports.create')">
                            Buat Laporan Baru
                        </ResponsiveNavLink>
                    </div>

                    <!-- Responsive Settings Options -->
                    <div class="border-t border-slate-200 pb-3 pt-4 px-4">
                        <div class="font-bold text-sm text-slate-800">{{ $page.props.auth.user.name }}</div>
                        <div class="text-xs text-slate-500">{{ $page.props.auth.user.email }} ({{ $page.props.auth.user.role }})</div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.edit')">
                                Profil Saya
                            </ResponsiveNavLink>
                            <ResponsiveNavLink :href="route('logout')" method="post" as="button">
                                Keluar
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Flash Alert Messages -->
            <div v-if="$page.props.flash?.success" class="bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-emerald-200 px-4 py-3">
                <div class="max-w-7xl mx-auto flex items-center gap-2 text-emerald-800 text-xs font-semibold">
                    <CheckCircle class="w-4 h-4 text-emerald-600 shrink-0" />
                    <span>{{ $page.props.flash.success }}</span>
                </div>
            </div>

            <div v-if="$page.props.flash?.error" class="bg-gradient-to-r from-rose-50 to-red-50 border-b border-rose-200 px-4 py-3">
                <div class="max-w-7xl mx-auto flex items-center gap-2 text-rose-800 text-xs font-semibold">
                    <AlertCircle class="w-4 h-4 text-rose-600 shrink-0" />
                    <span>{{ $page.props.flash.error }}</span>
                </div>
            </div>

            <!-- Page Heading -->
            <header class="bg-gradient-to-r from-white via-sky-50/50 to-teal-50/40 shadow-sm border-b border-sky-100" v-if="$slots.header">
                <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
