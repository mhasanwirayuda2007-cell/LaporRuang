<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, LockKeyhole, Mail, ShieldCheck, Sparkles } from 'lucide-vue-next';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const fillDemoAccount = (email) => {
    form.email = email;
    form.password = 'password';
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk Portal Petugas - LaporRuang" />

        <div class="mb-7">
            <div class="mb-4 inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-indigo-50 to-cyan-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-[0.16em] text-indigo-700 ring-1 ring-inset ring-indigo-200/80">
                <Sparkles class="h-3.5 w-3.5 text-cyan-600" />
                Portal Petugas &amp; Admin
            </div>
            <h1 class="text-3xl font-extrabold tracking-tight bg-gradient-to-r from-slate-900 via-indigo-900 to-blue-700 bg-clip-text text-transparent sm:text-[2rem]">Selamat datang kembali</h1>
            <p class="mt-2 text-sm leading-6 text-slate-500">Masuk untuk mengelola verifikasi dan tindak lanjut laporan warga.</p>
        </div>

        <div v-if="status" role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <InputLabel for="email" value="Alamat email" class="text-xs font-bold tracking-wide text-slate-700" />

                <div class="relative mt-2">
                    <Mail class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <TextInput
                        id="email"
                        type="email"
                        class="block h-12 w-full rounded-xl border-slate-200 bg-slate-50/70 pl-10 pr-4 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="nama@laporruang.id"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Kata sandi" class="text-xs font-bold tracking-wide text-slate-700" />

                <div class="relative mt-2">
                    <LockKeyhole class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <TextInput
                        id="password"
                        type="password"
                        class="block h-12 w-full rounded-xl border-slate-200 bg-slate-50/70 pl-10 pr-4 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between gap-3">
                <label class="flex cursor-pointer items-center">
                    <Checkbox name="remember" v-model:checked="form.remember" />
                    <span class="ms-2 text-xs font-medium text-slate-600">Ingat saya</span>
                </label>

                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="rounded-md text-xs font-semibold text-blue-700 transition hover:text-blue-900 hover:underline focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                >
                    Lupa kata sandi?
                </Link>
            </div>

            <div class="pt-1">
                <PrimaryButton
                    class="group w-full justify-center gap-2 rounded-xl bg-blue-700 py-3 text-sm shadow-lg shadow-blue-700/20 hover:bg-blue-800 hover:shadow-xl hover:shadow-blue-700/25 focus:bg-blue-800 active:bg-blue-900"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Sedang masuk...' : 'Masuk ke dasbor' }}
                    <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-7 border-t border-slate-100 pt-5">
            <div class="mb-3 flex items-center justify-between gap-3">
                <div class="text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400">
                    Akses cepat akun demo
                </div>
                <div class="flex items-center gap-1 text-[10px] font-medium text-slate-400">
                    <ShieldCheck class="h-3.5 w-3.5 text-emerald-500" />
                    Untuk presentasi
                </div>
            </div>
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <button
                    type="button"
                    @click="fillDemoAccount('admin@laporruang.id')"
                    class="group rounded-xl border border-indigo-200/80 bg-gradient-to-br from-indigo-50/70 to-white px-3.5 py-3 text-left transition duration-200 hover:-translate-y-0.5 hover:border-indigo-300 hover:from-indigo-100/70 hover:shadow-md hover:shadow-indigo-900/5 focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                >
                    <div class="text-xs font-bold text-indigo-900">Super Admin</div>
                    <div class="mt-0.5 truncate text-[10px] text-indigo-600/80">admin@laporruang.id</div>
                </button>
                <button
                    type="button"
                    @click="fillDemoAccount('petugas@laporruang.id')"
                    class="group rounded-xl border border-cyan-200/80 bg-gradient-to-br from-cyan-50/70 to-white px-3.5 py-3 text-left transition duration-200 hover:-translate-y-0.5 hover:border-cyan-300 hover:from-cyan-100/70 hover:shadow-md hover:shadow-cyan-900/5 focus:outline-none focus:ring-2 focus:ring-cyan-500/30"
                >
                    <div class="text-xs font-bold text-cyan-900">Petugas Desa Suak</div>
                    <div class="mt-0.5 truncate text-[10px] text-cyan-700/80">petugas@laporruang.id</div>
                </button>
            </div>
        </div>

        <Link
            :href="route('home')"
            class="mt-6 inline-flex items-center gap-2 text-xs font-semibold text-slate-500 transition hover:text-blue-700"
        >
            <ArrowLeft class="h-3.5 w-3.5" />
            Kembali ke peta publik
        </Link>
    </GuestLayout>
</template>
