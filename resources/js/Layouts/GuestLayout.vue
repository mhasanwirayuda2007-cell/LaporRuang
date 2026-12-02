<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-gradient-to-br from-slate-50 via-blue-50/40 to-slate-100 px-4 py-10">
        <div class="mb-5">
            <Link href="/">
                <ApplicationLogo size="lg" />
            </Link>
        </div>

        <div class="w-full overflow-hidden rounded-2xl border border-slate-200/80 bg-white px-6 py-7 shadow-xl shadow-slate-200/60 sm:max-w-md sm:px-8">
            <slot />
        </div>
    </div>
</template>
