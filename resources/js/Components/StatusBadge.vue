<script setup>
import { computed } from 'vue';
import { 
    Clock, 
    CheckCircle2, 
    Wrench, 
    CheckCheck, 
    XCircle, 
    AlertTriangle 
} from 'lucide-vue-next';

const props = defineProps({
    status: {
        type: String,
        required: true,
    },
    isOverdue: {
        type: Boolean,
        default: false,
    },
    size: {
        type: String,
        default: 'md', // sm, md, lg
    }
});

const config = computed(() => {
    switch (props.status) {
        case 'diterima':
            return {
                label: 'Baru Melapor',
                icon: Clock,
                bgClass: 'bg-red-50 text-red-700 border-red-200',
                iconClass: 'text-red-600',
            };
        case 'diverifikasi':
            return {
                label: 'Diverifikasi',
                icon: CheckCircle2,
                bgClass: 'bg-blue-50 text-blue-700 border-blue-200',
                iconClass: 'text-blue-600',
            };
        case 'ditindaklanjuti':
            return {
                label: 'Diproses',
                icon: Wrench,
                bgClass: 'bg-blue-50 text-blue-700 border-blue-200',
                iconClass: 'text-blue-600',
            };
        case 'selesai':
            return {
                label: 'Selesai',
                icon: CheckCheck,
                bgClass: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                iconClass: 'text-emerald-600',
            };
        case 'ditolak':
            return {
                label: 'Ditolak',
                icon: XCircle,
                bgClass: 'bg-slate-100 text-slate-600 border-slate-300',
                iconClass: 'text-slate-500',
            };
        default:
            return {
                label: props.status,
                icon: Clock,
                bgClass: 'bg-slate-100 text-slate-700 border-slate-300',
                iconClass: 'text-slate-500',
            };
    }
});

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'sm':
            return {
                container: 'px-2 py-0.5 text-xs gap-1',
                icon: 'w-3.5 h-3.5',
            };
        case 'lg':
            return {
                container: 'px-3.5 py-1.5 text-base gap-2',
                icon: 'w-5 h-5',
            };
        default:
            return {
                container: 'px-2.5 py-1 text-sm gap-1.5',
                icon: 'w-4 h-4',
            };
    }
});
</script>

<template>
    <div class="inline-flex flex-wrap items-center gap-1.5">
        <span 
            :class="[
                'inline-flex items-center font-semibold rounded-full border',
                config.bgClass,
                sizeClasses.container
            ]"
        >
            <component :is="config.icon" :class="[sizeClasses.icon, config.iconClass]" aria-hidden="true" />
            <span>{{ config.label }}</span>
        </span>

        <span 
            v-if="isOverdue && status !== 'selesai' && status !== 'ditolak'"
            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200"
            title="Laporan melewati batas SLA penanganan"
        >
            <AlertTriangle class="w-3 h-3 text-red-600" />
            <span>Lewat SLA</span>
        </span>
    </div>
</template>
