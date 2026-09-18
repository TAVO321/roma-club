<script setup>
import AppIcon from './AppIcon.vue';

defineProps({
    url: { type: String, required: true },
});
</script>

<template>
    <a :href="url" download target="_blank" rel="noopener" :title="`Descargar ${url}`"
       :aria-label="`Descargar ${url}`"
       class="grid h-7 w-7 shrink-0 place-items-center rounded-lg border border-stone-200 bg-ivory text-stone-500 shadow-sm transition hover:border-verde hover:text-verde">
        <AppIcon name="download" size="h-4 w-4" />
    </a>
</template>