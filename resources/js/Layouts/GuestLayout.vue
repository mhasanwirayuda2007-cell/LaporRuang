<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
import { Motion, MotionConfig } from 'motion-v';
</script>

<template>
    <MotionConfig reduced-motion="user">
        <main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-gradient-to-br from-sky-100/80 via-indigo-50/60 to-teal-100/70 px-4 py-8 sm:px-6">
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute -left-32 -top-32 h-96 w-96 rounded-full bg-cyan-300/35 blur-3xl"></div>
                <div class="absolute -bottom-40 -right-24 h-[30rem] w-[30rem] rounded-full bg-indigo-300/30 blur-3xl"></div>
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 h-96 w-96 rounded-full bg-teal-200/25 blur-3xl"></div>
            </div>

            <Motion
                :initial="{ opacity: 0, y: 20, scale: 0.985 }"
                :animate="{ opacity: 1, y: 0, scale: 1, transition: { duration: 0.55, ease: [0.22, 1, 0.36, 1] } }"
                class="relative z-10 grid w-full max-w-5xl overflow-hidden rounded-[2rem] border border-white/80 bg-white/95 backdrop-blur-xl shadow-2xl shadow-indigo-900/10 lg:min-h-[620px] lg:grid-cols-[0.92fr_1.08fr]"
            >
                <section class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-indigo-950 via-blue-900 to-teal-800 p-10 text-white lg:flex xl:p-12">
                    <div class="pointer-events-none absolute inset-0 opacity-25" aria-hidden="true">
                        <div class="absolute -right-24 -top-20 h-80 w-80 rounded-full border border-white/50"></div>
                        <div class="absolute -right-10 top-[-4.5rem] h-80 w-80 rounded-full border border-white/30"></div>
                        <div class="absolute -bottom-32 -left-24 h-80 w-80 rounded-full bg-cyan-400/35 blur-3xl"></div>
                    </div>

                    <div class="relative">
                        <Link href="/" class="inline-flex rounded-2xl bg-white px-4 py-3 shadow-lg shadow-slate-950/15">
                            <ApplicationLogo size="md" />
                        </Link>
                    </div>

                    <div class="relative my-12">
                        <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-cyan-100 backdrop-blur">
                            <span class="h-2 w-2 rounded-full bg-emerald-400 ring-4 ring-emerald-400/20"></span>
                            Portal layanan masyarakat
                        </div>
                        <h1 class="max-w-md text-4xl font-extrabold leading-tight tracking-tight xl:text-5xl">
                            Bersama, wujudkan ruang yang lebih baik.
                        </h1>
                        <p class="mt-5 max-w-md text-sm leading-6 text-sky-100/85">
                            Sampaikan laporan dengan mudah, pantau tindak lanjutnya, dan bangun lingkungan yang lebih nyaman untuk semua.
                        </p>

                        <div class="mt-9 space-y-4 text-sm text-sky-50/90">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-white/15 text-emerald-300">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path d="m5 12 4 4L19 6" />
                                    </svg>
                                </span>
                                Pelaporan yang transparan dan terukur
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-white/15 text-cyan-200">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="M12 21s7-4.5 7-11a7 7 0 1 0-14 0c0 6.5 7 11 7 11Z" />
                                        <circle cx="12" cy="10" r="2.5" />
                                    </svg>
                                </span>
                                Informasi laporan terpusat di satu tempat
                            </div>
                        </div>
                    </div>

                    <p class="relative text-xs text-cyan-100/70">LaporRuang · Pelayanan publik yang lebih dekat</p>
                </section>

                <section class="relative flex min-w-0 flex-col justify-center px-6 py-9 sm:px-10 lg:px-12 xl:px-16">
                    <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-blue-600 via-cyan-500 to-emerald-500 lg:hidden"></div>
                    <div class="mb-7 flex items-center justify-between lg:hidden">
                        <Link href="/" class="inline-flex">
                            <ApplicationLogo size="md" />
                        </Link>
                        <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-emerald-700 border border-emerald-200/80">
                            Portal resmi
                        </span>
                    </div>

                    <div class="w-full">
                        <slot />
                    </div>

                    <p class="mt-8 flex items-center justify-center gap-2 text-center text-[11px] text-slate-400">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="4" y="10" width="16" height="11" rx="2" />
                            <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                        </svg>
                        Data Anda dilindungi dan hanya digunakan untuk layanan publik.
                    </p>
                </section>
            </Motion>
        </main>
    </MotionConfig>
</template>
