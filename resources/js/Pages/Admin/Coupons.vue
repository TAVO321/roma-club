<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import { useMoney } from '../../composables/useMoney.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const { money } = useMoney();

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

const props = defineProps({
    coupons: Object,
    filters: Object,
});

const form = ref({
    code: '',
    type: 'percent',
    value: '',
    min_total: '',
    max_uses: '',
    per_user: '',
    expires_at: '',
    active: true,
});
const editing = ref(null);
const editForm = ref({});

const today = () => new Date().toISOString().slice(0, 10);

function create() {
    router.post(route('admin.coupons.store'), form.value, { preserveScroll: true });
    form.value = { code: '', type: 'percent', value: '', min_total: '', max_uses: '', per_user: '', expires_at: '', active: true };
}

function startEdit(c) {
    editing.value = c.id;
    editForm.value = {
        code: c.code,
        type: c.type,
        value: c.value,
        min_total: c.min_total ?? '',
        max_uses: c.max_uses ?? '',
        per_user: c.per_user ?? '',
        expires_at: c.expires_at ? c.expires_at.slice(0, 10) : '',
        active: c.active,
    };
}

function save() {
    router.patch(route('admin.coupons.update', editing.value), editForm.value, { preserveScroll: true });
    editing.value = null;
}

function toggle(c) {
    router.patch(route('admin.coupons.toggle', c.id), {}, { preserveScroll: true });
}

function remove(c) {
    openConfirm(`¿Eliminar el cupón ${c.code}?`, () => {
        router.delete(route('admin.coupons.destroy', c.id), { preserveScroll: true });
    });
}

function search() {
    router.get(route('admin.coupons'), { search: filters.search }, { preserveState: true });
}

function formatExpiry(c) {
    if (!c.expires_at) return 'Sin vencimiento';
    const exp = new Date(c.expires_at);
    return exp < new Date() ? `${c.expires_at.slice(0, 10)} (vencido)` : c.expires_at.slice(0, 10);
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <Link :href="route('admin.dashboard')" class="text-sm text-stone-500 hover:text-ink">← Panel</Link>
                    <h1 class="mt-1 text-2xl font-bold">Cupones de descuento</h1>
                </div>
                <input v-model="filters.search" @keyup.enter="search" placeholder="Buscar código…"
                       class="w-full rounded-xl border-stone-300 bg-ivory px-4 py-2 text-base text-stone-900 sm:w-auto md:text-sm" />
            </div>

            <form @submit.prevent="create" class="mt-6 grid gap-3 rounded-2xl border border-stone-200 bg-ivory p-5 md:grid-cols-4">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">Código</label>
                    <input v-model="form.code" required placeholder="BIENVENIDA10" class="mt-1 w-full rounded-xl border-stone-300 bg-ivory uppercase" />
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">Tipo</label>
                    <select v-model="form.type" class="mt-1 w-full rounded-xl border-stone-300 bg-ivory">
                        <option value="percent">% descuento</option>
                        <option value="fixed">Monto fijo</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">Valor</label>
                    <input v-model="form.value" required type="number" step="0.01" min="0.01" placeholder="10 (o 5.00)"
                           class="mt-1 w-full rounded-xl border-stone-300 bg-ivory" />
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">Mínimo de compra</label>
                    <input v-model="form.min_total" type="number" step="0.01" min="0" placeholder="0 = sin mínimo"
                           class="mt-1 w-full rounded-xl border-stone-300 bg-ivory" />
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">Usos máx. totales</label>
                    <input v-model="form.max_uses" type="number" min="1" placeholder="Sin límite" class="mt-1 w-full rounded-xl border-stone-300 bg-ivory" />
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">Por usuario</label>
                    <input v-model="form.per_user" type="number" min="1" placeholder="Sin límite" class="mt-1 w-full rounded-xl border-stone-300 bg-ivory" />
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">Vence el</label>
                    <input v-model="form.expires_at" type="date" :min="today()" class="mt-1 w-full rounded-xl border-stone-300 bg-ivory" />
                </div>
                <div class="flex flex-col justify-end">
                    <button class="rounded-xl bg-bordeaux py-2.5 font-bold text-ivory hover:bg-bordeaux-dark">Crear cupón</button>
                </div>
            </form>

            <div class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div v-for="c in coupons.data" :key="c.id" class="rounded-2xl border border-stone-200 bg-ivory p-5">
                    <div v-if="editing === c.id" class="space-y-2">
                        <input v-model="editForm.code" placeholder="Código" class="w-full rounded-lg border-stone-300 bg-ivory uppercase" />
                        <div class="flex gap-2">
                            <select v-model="editForm.type" class="rounded-lg border-stone-300 bg-ivory">
                                <option value="percent">% descuento</option>
                                <option value="fixed">Monto fijo</option>
                            </select>
                            <input v-model="editForm.value" type="number" step="0.01" placeholder="Valor" class="w-24 rounded-lg border-stone-300 bg-ivory" />
                        </div>
                        <div class="flex flex-wrap gap-2 text-sm">
                            <input v-model="editForm.min_total" type="number" step="0.01" min="0" placeholder="Mínimo" class="w-24 rounded-lg border-stone-300 bg-ivory" />
                            <input v-model="editForm.max_uses" type="number" min="1" placeholder="Usos" class="w-24 rounded-lg border-stone-300 bg-ivory" />
                            <input v-model="editForm.per_user" type="number" min="1" placeholder="Por user" class="w-24 rounded-lg border-stone-300 bg-ivory" />
                        </div>
                        <div class="flex items-center justify-between">
                            <input v-model="editForm.expires_at" type="date" :min="today()" class="rounded-lg border-stone-300 bg-ivory" />
                            <label class="flex items-center gap-1 text-xs text-stone-500">
                                <input v-model="editForm.active" type="checkbox" /> Activo
                            </label>
                        </div>
                        <div class="flex gap-2 pt-1">
                            <button @click="save" class="flex-1 rounded-lg bg-emerald-600 py-1.5 text-xs font-bold hover:bg-emerald-500">Guardar</button>
                            <button @click="editing = null" class="flex-1 rounded-lg bg-stone-200 py-1.5 text-xs hover:bg-stone-600">Cancelar</button>
                        </div>
                    </div>

                    <div v-else>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-lg font-black tracking-wide">{{ c.code }}</p>
                                <p class="mt-1 text-sm" :class="c.type === 'percent' ? 'text-emerald-600' : 'text-sky-600'">
                                    {{ c.type === 'percent' ? `${c.value}% de descuento` : `${money(c.value)} de descuento` }}
                                </p>
                            </div>
                            <button @click="toggle(c)"
                                    :class="c.active ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-100 text-stone-500'"
                                    class="rounded-full px-3 py-1 text-xs font-bold">
                                {{ c.active ? 'Activo' : 'Pausado' }}
                            </button>
                        </div>

                        <dl class="mt-4 space-y-1 text-xs text-stone-500">
                            <div class="flex justify-between">
                                <dt>Mínimo de compra</dt>
                                <dd>{{ c.min_total ? money(c.min_total) : '—' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>Usos</dt>
                                <dd>{{ c.max_uses ? `${c.used_count}/${c.max_uses}` : `${c.used_count} usados` }}</dd>
                            </div>
                            <div v-if="c.per_user" class="flex justify-between">
                                <dt>Por usuario</dt>
                                <dd>{{ c.per_user }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>Vence</dt>
                                <dd :class="c.expires_at && new Date(c.expires_at) < new Date() ? 'text-bordeaux' : ''">{{ formatExpiry(c) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex gap-2">
                            <button @click="startEdit(c)" class="flex-1 rounded-lg border border-stone-300 py-2 text-xs font-semibold hover:border-stone-400">Editar</button>
                            <button @click="remove(c)" class="flex-1 rounded-lg bg-bordeaux py-2 text-xs font-bold hover:bg-bordeaux-dark">Eliminar</button>
                        </div>
                    </div>
                </div>
            </div>

            <p v-if="!coupons.data.length" class="mt-10 text-center text-sm text-stone-500">No hay cupones todavía. Creá el primero arriba.</p>
        </div>

        <ConfirmDialog :open="confirmState.open" title="Eliminar" :message="confirmState.message"
                       @confirm="runConfirm" @cancel="cancelConfirm" />
    </StoreLayout>
</template>