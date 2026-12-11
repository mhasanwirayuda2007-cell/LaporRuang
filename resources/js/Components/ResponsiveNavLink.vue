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
        ? 'block w-full ps-3 pe-4 py-2.5 border-l-4 border-cyan-500 text-start text-sm font-bold text-blue-800 bg-gradient-to-r from-blue-50 to-cyan-50/60 focus:outline-none transition duration-150 ease-in-out'
        : 'block w-full ps-3 pe-4 py-2.5 border-l-4 border-transparent text-start text-sm font-medium text-slate-600 hover:text-blue-700 hover:bg-sky-50/60 hover:border-sky-300 focus:outline-none transition duration-150 ease-in-out',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
