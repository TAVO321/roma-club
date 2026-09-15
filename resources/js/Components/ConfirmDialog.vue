<script setup>
defineProps({
    open: Boolean,
    title: String,
    message: String,
    confirmText: { type: String, default: 'Eliminar' },
});

const emit = defineEmits(['confirm', 'cancel']);
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4" @click.self="emit('cancel')">
        <div class="w-full max-w-sm rounded-2xl border border-stone-200 bg-ivory p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-4">
                <h2 class="text-lg font-black">{{ title }}</h2>
                <button class="rounded-full px-2 py-0.5 text-stone-400 hover:bg-stone-100 hover:text-ink" aria-label="Cerrar"
                        @click="emit('cancel')">✕</button>
            </div>
            <p class="mt-2 text-sm text-stone-600">{{ message }}</p>
            <div class="mt-5 flex flex-wrap justify-end gap-2">
                <button type="button" class="rounded-full border border-stone-300 px-4 py-2.5 text-sm font-semibold hover:bg-stone-100"
                        @click="emit('cancel')">Cancelar</button>
                <button type="button" class="rounded-full bg-bordeaux px-4 py-2.5 text-sm font-semibold text-ivory hover:bg-bordeaux-dark"
                        @click="emit('confirm')">{{ confirmText }}</button>
            </div>
        </div>
    </div>
</template>