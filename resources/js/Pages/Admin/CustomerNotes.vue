<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const props = defineProps({
    notes: Object,
    filters: Object,
    counts: Object,
});

const form = ref({ item: '', brand: '', quantity: '', contact: '', note: '' });

const STATUSES = [
    { value: 'pendiente', label: 'Pendientes' },
    { value: 'comprado', label: 'Compradas' },
    { value: 'descartado', label: 'Descartadas' },
];

function setStatusFilter(status) {
    router.get(route('admin.customer-notes'), status ? { status } : {}, { preserveState: true });
}

function add() {
    if (!form.value.item.trim()) return;
    router.post(route('admin.customer-notes.store'), { ...form.value }, { preserveScroll: true });
    form.value = { item: '', brand: '', quantity: '', contact: '', note: '' };
}

function updateStatus(n, status) {
    router.patch(route('admin.customer-notes.update', n.id), { status }, { preserveScroll: true });
}

function remove(n) {
    router.delete(route('admin.customer-notes.destroy', n.id), { preserveScroll: true });
}

function fmt(d) {
    if (!d) return '';
    return new Date(d).toLocaleString('es-ES', { dateStyle: 'short', timeStyle: 'short' });
}

function label(status) {
    return STATUSES.find((s) => s.value === status)?.label ?? status;
}

function badge(status) {
    return {
        pendiente: 'bg-amber-100 text-amber-800',
        comprado: 'bg-green-100 text-green-800',
        descartado: 'bg-stone-200 text-stone-600',
    }[status] ?? 'bg-stone-200 text-stone-600';
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-5xl px-4 py-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link :href="route('admin.dashboard')" class="text-sm text-stone-500 hover:text-ink">← Panel</Link>
                    <h1 class="mt-1 text-3xl font-black">Notas de clientes</h1>
                    <p class="mt-1 text-sm text-stone-500">Anotá lo que te piden y no tenés, para saber qué reponer.</p>
                </div>
            </div>
            </div>

            <form class="mt-6 rounded-2xl border border-stone-200 bg-ivory p-5" @submit.prevent="add">
                <p class="mb-3 text-sm font-bold">Registrar pedido de cliente</p>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <input v-model="form.item" required type="text" placeholder="Artículo pedido (ej: Zapatilla impermeable) *"
                           class="rounded-xl border-stone-300 bg-bone" />
                    <input v-model="form.brand" type="text" placeholder="Marca (ej: Hoka)"
                           class="rounded-xl border-stone-300 bg-bone" />
                    <input v-model="form.quantity" type="text" placeholder="Cantidad (ej: 1 par)"
                           class="rounded-xl border-stone-300 bg-bone" />
                    <input v-model="form.contact" type="text" placeholder="Quién (teléfono o nombre)"
                           class="rounded-xl border-stone-300 bg-bone" />
                    <button type="submit" class="rounded-xl bg-verde py-2 font-bold text-ivory transition hover:bg-verde-dark">+ Guardar nota</button>
                </div>
                <textarea v-model="form.note" rows="2" placeholder="Detalle (opcional): quiere que le avisemos, lo encargó a medida, etc."
                          class="mt-3 w-full resize-y rounded-xl border-stone-300 bg-bone"></textarea>
            </form>

            <div class="mt-6 flex flex-wrap gap-2">
                <button @click="setStatusFilter('')"
                        class="rounded-full px-4 py-1.5 text-sm font-bold"
                        :class="!filters.status ? 'bg-ink text-ivory' : 'border border-stone-300 hover:border-ink'">
                    Todas ({{ counts.pendiente + counts.comprado + counts.descartado }})
                </button>
                <button v-for="s in STATUSES" :key="s.value" @click="setStatusFilter(s.value)"
                        class="rounded-full px-4 py-1.5 text-sm font-bold"
                        :class="filters.status === s.value ? 'bg-ink text-ivory' : 'border border-stone-300 hover:border-ink'">
                    {{ s.label }} ({{ counts[s.value] }})
                </button>
            </div>

            <div v-if="notes.data.length" class="mt-4 divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-ivory shadow-sm">
                <div v-for="n in notes.data" :key="n.id" class="flex flex-wrap items-center gap-3 p-4">
                    <div class="flex-1">
                        <p class="font-bold">{{ n.item }} <span v-if="n.brand" class="font-normal text-stone-500">· {{ n.brand }}</span></p>
                        <p class="text-xs text-stone-500">
                            <span v-if="n.quantity">{{ n.quantity }}</span>
                            <span v-if="n.contact" class="ml-1">· {{ n.contact }}</span>
                            <span class="ml-1">· {{ fmt(n.created_at) }}</span>
                        </p>
                        <p v-if="n.note" class="mt-1 text-sm text-stone-600">{{ n.note }}</p>
                    </div>
                    <select :value="n.status" @change="updateStatus(n, $event.target.value)"
                            class="cursor-pointer rounded-full border border-stone-200 px-3 py-1 text-xs font-bold">
                        <option value="pendiente">Pendiente</option>
                        <option value="comprado">Comprado</option>
                        <option value="descartado">Descartado</option>
                    </select>
                    <span class="rounded-full px-2.5 py-1 text-xs font-bold" :class="badge(n.status)">{{ label(n.status) }}</span>
                    <button @click="remove(n)" class="rounded-lg px-2 py-1 text-stone-400 transition hover:bg-red-50 hover:text-red-600">✕</button>
                </div>
            </div>
            <p v-else class="mt-6 rounded-2xl border border-dashed border-stone-300 py-12 text-center text-stone-500">
                Sin notas en esta vista.
            </p>

            <p v-if="notes.total > notes.per_page" class="mt-4 text-xs text-stone-500">
                Mostrando {{ notes.from }}–{{ notes.to }} de {{ notes.total }}.
            </p>
        </div>
    </StoreLayout>
</template>