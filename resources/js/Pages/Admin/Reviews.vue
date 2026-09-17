<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const props = defineProps({
    reviews: Object,
});

const confirmState = ref({ open: false, message: '', action: null });

function openConfirm(message, action) {
    confirmState.value = { open: true, message, action };
}

function runConfirm() {
    confirmState.value.action?.();
    confirmState.value = { open: false, message: '', action: null };
}

function cancelConfirm() {
    confirmState.value = { open: false, message: '', action: null };
}

function toggle(r) {
    router.patch(route('admin.reviews.toggle', r.id), {}, { preserveScroll: true });
}

function remove(r) {
    openConfirm(`¿Eliminar la reseña de ${r.user?.name ?? 'este usuario'}?`, () => {
        router.delete(route('admin.reviews.destroy', r.id), { preserveScroll: true });
    });
}

function stars(n) {
    return '★'.repeat(Math.round(n)) + '☆'.repeat(5 - Math.round(n));
}

function fmt(d) {
    return d ? new Date(d).toLocaleString('es-ES', { dateStyle: 'short', timeStyle: 'short' }) : '';
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8">
        <div>
            <Link :href="route('admin.dashboard')" class="text-sm text-stone-500 hover:text-ink">← Panel</Link>
            <h1 class="mt-1 text-2xl font-bold">Reseñas</h1>
        </div>
        <p class="mt-1 text-sm text-stone-500">Moderá los comentarios de los clientes antes de que se publiquen en la ficha del producto.</p>

        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <div v-for="r in reviews.data" :key="r.id" class="rounded-2xl border border-stone-200 bg-ivory p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="flex items-center gap-2 font-semibold">
                            {{ r.user?.name ?? 'Usuario' }}
                            <span v-if="r.verified" class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700">Compra verificada</span>
                        </p>
                        <a :href="route('products.show', r.product?.slug)" target="_blank" class="text-xs text-stone-500 hover:text-verde">{{ r.product?.name }}</a>
                        <p class="mt-1 text-amber-400">{{ stars(r.rating) }}</p>
                    </div>
                    <span :class="r.approved ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-600/20 text-amber-400'"
                          class="rounded-full px-3 py-1 text-xs font-bold whitespace-nowrap">
                        {{ r.approved ? 'Publicada' : 'Pendiente' }}
                    </span>
                </div>
                <p v-if="r.comment" class="mt-3 break-words text-sm text-stone-600">{{ r.comment }}</p>
                <div class="mt-4 flex items-center justify-between">
                    <p class="text-xs text-stone-600">{{ fmt(r.created_at) }}</p>
                    <div class="flex gap-2">
                        <button @click="toggle(r)"
                                :class="r.approved ? 'border-stone-300 text-stone-500 hover:border-stone-400' : 'bg-emerald-600 text-ivory hover:bg-emerald-500'"
                                class="rounded-lg border px-3 py-1.5 text-xs font-bold">
                            {{ r.approved ? 'Ocultar' : 'Publicar' }}
                        </button>
                        <button @click="remove(r)" class="rounded-lg bg-verde px-3 py-1.5 text-xs font-bold hover:bg-verde-dark">Eliminar</button>
                    </div>
                </div>
            </div>
        </div>

        <p v-if="!reviews.data.length" class="mt-10 text-center text-sm text-stone-500">No hay reseñas todavía.</p>

        <ConfirmDialog :open="confirmState.open" title="Eliminar" :message="confirmState.message"
                       @confirm="runConfirm" @cancel="cancelConfirm" />
        </div>
    </StoreLayout>
</template>