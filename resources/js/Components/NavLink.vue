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
        ? 'inline-flex items-center px-3 py-2 rounded-lg bg-blue-50 text-sm font-bold leading-5 text-blue-700 focus:outline-none transition duration-150 ease-in-out'
        : 'inline-flex items-center px-3 py-2 rounded-lg text-sm font-medium leading-5 text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none transition duration-150 ease-in-out',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
