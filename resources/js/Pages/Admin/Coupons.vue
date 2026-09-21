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
    users: Array,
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
const formAudience = ref('all');
const formUserIds = ref([]);
const editing = ref(null);
const editForm = ref({});
const editAudience = ref('all');
const editUserIds = ref([]);
const usersOpen = ref(false);
const searchTerm = ref(props.filters?.search ?? '');

const today = () => new Date().toISOString().slice(0, 10);

const userName = (id) => props.users.find((u) => u.id === id)?.name ?? `#${id}`;

function payload() {
    return {
        ...form.value,
        user_ids: formAudience.value === 'all' ? [] : formUserIds.value,
    };
}

function create() {
    router.post(route('admin.coupons.store'), payload(), { preserveScroll: true });
    form.value = { code: '', type: 'percent', value: '', min_total: '', max_uses: '', per_user: '', expires_at: '', active: true };
    formAudience.value = 'all';
    formUserIds.value = [];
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
    editAudience.value = c.user_ids.length ? 'users' : 'all';
    editUserIds.value = [...c.user_ids];
}

function editPayload() {
    return {
        ...editForm.value,
        user_ids: editAudience.value === 'all' ? [] : editUserIds.value,
    };
}

function save() {
    router.patch(route('admin.coupons.update', editing.value), editPayload(), { preserveScroll: true });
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
    router.get(route('admin.coupons'), { search: searchTerm.value }, { preserveState: true });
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
                <input v-model="searchTerm" @keyup.enter="search" placeholder="Buscar código…"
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
                    <button class="rounded-xl bg-verde py-2.5 font-bold text-ivory hover:bg-verde-dark">Crear cupón</button>
                </div>

                <div class="md:col-span-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">Publicar a</label>
                    <div class="mt-1 flex gap-2">
                        <button type="button" @click="formAudience = 'all'; formUserIds = []"
                                :class="formAudience === 'all' ? 'bg-ink text-ivory' : 'bg-stone-100 text-stone-600'"
                                class="flex-1 rounded-xl px-3 py-2 text-sm font-bold">Todos los clientes</button>
                        <button type="button" @click="formAudience = 'users'"
                                :class="formAudience === 'users' ? 'bg-ink text-ivory' : 'bg-stone-100 text-stone-600'"
                                class="flex-1 rounded-xl px-3 py-2 text-sm font-bold">Solo seleccionados</button>
                    </div>
                </div>
                <div v-if="formAudience === 'users'" class="relative md:col-span-2">
                    <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">
                        Clientes ({{ formUserIds.length }} seleccionados)
                    </label>
                    <button type="button" @click="usersOpen = !usersOpen"
                            class="mt-1 flex w-full items-center justify-between gap-2 rounded-xl border border-stone-300 bg-ivory px-3 py-2 text-left text-stone-900">
                        <span v-if="formUserIds.length" class="flex flex-wrap items-center gap-1.5">
                            <span v-for="id in formUserIds" :key="id" class="inline-flex items-center rounded-full bg-bone px-2 py-0.5 text-xs">{{ userName(id) }}</span>
                        </span>
                        <span v-else class="text-stone-400">Elegí uno o más clientes…</span>
                        <span class="shrink-0 text-xs text-stone-400">{{ usersOpen ? '▲' : '▼' }}</span>
                    </button>
                    <div v-if="usersOpen" class="absolute z-10 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-stone-200 bg-white p-2 shadow-lg">
                        <label v-for="u in users" :key="u.id"
                               class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-bone">
                            <input v-model="formUserIds" type="checkbox" :value="u.id"
                                   class="rounded border-stone-300 text-verde focus:ring-verde" />
                            <span>{{ u.name }}</span>
                            <span class="ml-auto text-xs text-stone-400">{{ u.email }}</span>
                        </label>
                        <p v-if="!users.length" class="px-2 py-1 text-sm text-stone-400">No hay clientes registrados.</p>
                    </div>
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
                        <div class="flex gap-2">
                            <button type="button" @click="editAudience = 'all'; editUserIds = []"
                                    :class="editAudience === 'all' ? 'bg-ink text-ivory' : 'bg-stone-100 text-stone-600'"
                                    class="flex-1 rounded-lg py-1.5 text-xs font-bold">Para todos</button>
                            <button type="button" @click="editAudience = 'users'"
                                    :class="editAudience === 'users' ? 'bg-ink text-ivory' : 'bg-stone-100 text-stone-600'"
                                    class="flex-1 rounded-lg py-1.5 text-xs font-bold">Solo seleccionados</button>
                        </div>
                        <div v-if="editAudience === 'users'" class="relative">
                            <button type="button" @click="usersOpen = !usersOpen"
                                    class="flex w-full items-center justify-between gap-2 rounded-lg border border-stone-300 bg-ivory px-2 py-1.5 text-left text-xs">
                                <span v-if="editUserIds.length" class="flex flex-wrap gap-1">
                                    <span v-for="id in editUserIds" :key="id" class="rounded-full bg-bone px-2 py-0.5">{{ userName(id) }}</span>
                                </span>
                                <span v-else class="text-stone-400">Elegí clientes… ({{ editUserIds.length }})</span>
                                <span class="text-stone-400">{{ usersOpen ? '▲' : '▼' }}</span>
                            </button>
                            <div v-if="usersOpen" class="absolute z-10 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-stone-200 bg-white p-2 shadow-lg">
                                <label v-for="u in users" :key="u.id"
                                       class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1 text-sm hover:bg-bone">
                                    <input v-model="editUserIds" type="checkbox" :value="u.id"
                                           class="rounded border-stone-300 text-verde focus:ring-verde" />
                                    <span>{{ u.name }}</span>
                                </label>
                            </div>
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

                        <p class="mt-2 inline-block rounded-full px-2.5 py-1 text-xs font-bold"
                           :class="c.users_count ? 'bg-violet-100 text-violet-700' : 'bg-stone-100 text-stone-500'">
                            {{ c.users_count ? `Solo ${c.users_count} ${c.users_count === 1 ? 'cliente' : 'clientes'} seleccionado${c.users_count === 1 ? '' : 's'}` : 'Todos los clientes' }}
                        </p>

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
                                <dd :class="c.expires_at && new Date(c.expires_at) < new Date() ? 'text-verde' : ''">{{ formatExpiry(c) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex gap-2">
                            <button @click="startEdit(c)" class="flex-1 rounded-lg border border-stone-300 py-2 text-xs font-semibold hover:border-stone-400">Editar</button>
                            <button @click="remove(c)" class="flex-1 rounded-lg bg-verde py-2 text-xs font-bold hover:bg-verde-dark">Eliminar</button>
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