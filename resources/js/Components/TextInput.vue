<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="rounded-xl border-slate-200 bg-slate-50/70 text-sm text-slate-800 shadow-sm focus:bg-white focus:border-blue-500 focus:ring-blue-500/20 transition"
        v-model="model"
        ref="input"
    />
</template>
