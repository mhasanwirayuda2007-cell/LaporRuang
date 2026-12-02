<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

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

        <div class="mb-5 text-center">
            <h1 class="text-lg font-extrabold text-slate-900">Portal Petugas & Admin</h1>
            <p class="text-xs text-slate-500 mt-1">Masuk untuk mengelola verifikasi dan tindak lanjut laporan warga.</p>
        </div>

        <div v-if="status" class="mb-4 text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="petugas@laporruang.id"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div class="mt-4">
                <InputLabel for="password" value="Kata Sandi" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-1 block w-full"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="mt-4 flex items-center justify-between">
                <label class="flex items-center">
                    <Checkbox name="remember" v-model:checked="form.remember" />
                    <span class="ms-2 text-sm text-gray-600">Ingat saya</span>
                </label>

                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="rounded-md text-xs text-blue-600 hover:text-blue-800 underline focus:outline-none"
                >
                    Lupa kata sandi?
                </Link>
            </div>

            <div class="mt-6 flex items-center justify-between gap-3">
                <Link
                    :href="route('home')"
                    class="text-xs font-semibold text-slate-500 hover:text-slate-800"
                >
                    &larr; Peta Publik
                </Link>

                <PrimaryButton
                    class="bg-blue-600 hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-800"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Masuk Dasbor
                </PrimaryButton>
            </div>
        </form>

        <!-- Akun Demo Cepat untuk Presentasi -->
        <div class="mt-6 pt-5 border-t border-slate-200">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 text-center mb-2.5">
                Akses Cepat Akun Demo
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button
                    type="button"
                    @click="fillDemoAccount('admin@laporruang.id')"
                    class="px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-blue-200 text-left transition"
                >
                    <div class="text-xs font-bold text-slate-800">Super Admin</div>
                    <div class="text-[10px] text-slate-500 truncate">admin@laporruang.id</div>
                </button>
                <button
                    type="button"
                    @click="fillDemoAccount('petugas@laporruang.id')"
                    class="px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-blue-200 text-left transition"
                >
                    <div class="text-xs font-bold text-slate-800">Petugas Desa Suak</div>
                    <div class="text-[10px] text-slate-500 truncate">petugas@laporruang.id</div>
                </button>
            </div>
        </div>
    </GuestLayout>
</template>
