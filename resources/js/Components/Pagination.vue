<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    lastPage: { type: Number, required: true },
    currentPage: { type: Number, required: true },
    links: { type: Array, default: () => [] },
    activeClass: { type: String, default: 'border-bordeaux bg-bordeaux text-ivory' },
    inactiveClass: { type: String, default: 'border-stone-300 hover:border-stone-400' },
    navigate: { type: Function, default: null },
});
</script>

<template>
    <div v-if="lastPage > 1" class="mt-6 flex justify-center gap-2">
        <component
            :is="navigate ? 'button' : Link"
            v-for="page in lastPage"
            :key="page"
            :href="navigate ? undefined : (links[page]?.url ?? '#')"
            :prefetch="navigate ? undefined : true"
            :disabled="navigate && page === currentPage ? true : undefined"
            @click="navigate && page !== currentPage && navigate(links[page]?.url ?? '#')"
            class="grid h-9 w-9 place-items-center rounded-full border text-sm"
            :class="page === currentPage ? activeClass : inactiveClass"
        >
            {{ page }}
        </component>
    </div>
</template>