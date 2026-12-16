<script setup>
defineProps({
    delay: {
        type: Number,
        default: 0,
    },
});
</script>

<template>
    <div
        class="transition-all duration-300"
        :style="delay ? { transitionDelay: `${Math.round(delay * 1000)}ms` } : undefined"
    >
        <slot />
    </div>
</template>
