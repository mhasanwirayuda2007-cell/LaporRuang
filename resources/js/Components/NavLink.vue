<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
    },
});

const classes = computed(() =>
    props.active
        ? 'inline-flex items-center px-3.5 py-2 rounded-xl bg-gradient-to-r from-blue-50 to-cyan-50 border border-blue-200/70 text-sm font-bold leading-5 text-blue-700 shadow-sm shadow-blue-500/5 focus:outline-none transition duration-150 ease-in-out'
        : 'inline-flex items-center px-3.5 py-2 rounded-xl text-sm font-semibold leading-5 text-slate-600 hover:text-blue-700 hover:bg-sky-50/80 focus:outline-none transition duration-150 ease-in-out',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
