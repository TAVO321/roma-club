<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppIcon from './AppIcon.vue';

const props = defineProps({
    icon: { type: String, default: null },
    size: { type: String, default: 'h-4 w-4' },
    iconSize: { type: String, default: 'h-4 w-4' },
});

const FALLBACK_ICONS = new Set(['mountain', 'trail', 'run', 'sneaker', 'boot', 'street']);

const page = usePage();
const allowedIcons = computed(() => {
    const icons = page.props.catalog_icons;
    if (Array.isArray(icons) && icons.length > 0) {
        return new Set(icons);
    }

    return FALLBACK_ICONS;
});

const isUrl = computed(() => !!props.icon && (props.icon.startsWith('/storage') || props.icon.startsWith('http')));
</script>

<template>
    <img v-if="isUrl" :src="icon" :alt="''" aria-hidden="true" class="rounded object-cover" :class="size" />
    <AppIcon v-else-if="props.icon && allowedIcons.has(props.icon)" :name="icon" :size="iconSize" />
</template>