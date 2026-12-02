<script setup>
import { ref } from 'vue';

const props = defineProps({
    size: {
        type: String,
        default: 'md', // 'sm' | 'md' | 'lg'
    },
});

const imageFailed = ref(false);

const boxSizeClass = {
    sm: 'w-9 h-9 rounded-xl',
    md: 'w-11 h-11 rounded-xl',
    lg: 'w-16 h-16 rounded-2xl',
}[props.size] || 'w-11 h-11 rounded-xl';

const titleSizeClass = {
    sm: 'text-base',
    md: 'text-lg',
    lg: 'text-2xl',
}[props.size] || 'text-lg';
</script>

<template>
    <div :class="['inline-flex items-center select-none', size === 'lg' ? 'flex-col gap-2 text-center' : 'gap-2.5']">
        <div :class="[boxSizeClass, 'overflow-hidden bg-white border border-slate-200/80 shadow-sm shrink-0 flex items-center justify-center']">
            <img
                v-if="!imageFailed"
                src="/images/logo-laporruang.jpg"
                alt="Logo LaporRuang"
                class="w-full h-full object-cover object-center scale-[2.35]"
                @error="imageFailed = true"
            />

            <!-- Fallback SVG selaras dengan emblem speech-bubble + rumah -->
            <svg v-else class="w-4/5 h-4/5" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <linearGradient id="lrBubbleGrad" x1="8" y1="56" x2="56" y2="8" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#1D4ED8"/>
                        <stop offset="60%" stop-color="#0EA5E9"/>
                        <stop offset="100%" stop-color="#14B8A6"/>
                    </linearGradient>
                </defs>
                <path d="M32 8C18.7 8 8 18.2 8 30.8C8 36.7 10.4 42.1 14.3 46.1L11.5 55L21 51.8C24.4 53 28.1 53.6 32 53.6C45.3 53.6 56 43.4 56 30.8C56 18.2 45.3 8 32 8Z" stroke="url(#lrBubbleGrad)" stroke-width="4.5" stroke-linejoin="round"/>
                <path d="M21 33L33 23L45 33" stroke="url(#lrBubbleGrad)" stroke-width="3.8" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M25 32V43H41V32" stroke="url(#lrBubbleGrad)" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="30.5" y="35" width="5" height="5" rx="1" fill="url(#lrBubbleGrad)"/>
            </svg>
        </div>

        <div class="flex flex-col leading-none">
            <span :class="[titleSizeClass, 'font-extrabold tracking-tight text-slate-900']">
                Lapor<span class="text-blue-600">Ruang</span>
            </span>
            <span class="text-[10px] font-semibold tracking-wider uppercase text-slate-400 mt-0.5">
                Pelayanan Publik
            </span>
        </div>
    </div>
</template>
