<script setup>
import { ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useDebouncedSearch } from '../../composables/useDebouncedSearch';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import ConfirmDialog from '../../Components/ConfirmDialog.vue';
import InputError from '../../Components/InputError.vue';
import Pagination from '../../Components/Pagination.vue';

const props = defineProps({ users: Object, filters: Object });

const { search } = useDebouncedSearch(props.filters?.search ?? '', () => {
    router.get(route('admin.users'), { search: search.value || undefined }, { preserveState: true, replace: true });
});

const editing = ref(null);
const editForm = useForm({
    name: '',
    email: '',
    phone: '',
    role: 'cliente',
    is_approved: false,
    password: '',
});

function startEdit(u) {
    editing.value = u.id;
    editForm.name = u.name;
    editForm.email = u.email ?? '';
    editForm.phone = u.phone ?? '';
    editForm.role = u.role;
    editForm.is_approved = u.is_approved;
    editForm.password = '';
    editForm.clearErrors();
}

function save() {
    editForm.patch(route('admin.users.update', editing.value), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = null;
        },
    });
}

function cancelEdit() {
    editing.value = null;
    editForm.reset();
    editForm.clearErrors();
}

const deletingUser = ref(null);

function destroyUser(u) {
    deletingUser.value = u;
}

function confirmDelete() {
    if (!deletingUser.value) return;
    router.delete(route('admin.users.destroy', deletingUser.value.id), { preserveScroll: true });
    deletingUser.value = null;
}

function cancelDelete() {
    deletingUser.value = null;
}

function roleBadge(role) {
    return role === 'admin'
        ? 'bg-indigo-50 text-indigo-700'
        : 'bg-stone-100 text-stone-600';
}

function approvalBadge(u) {
    return u.is_approved
        ? 'bg-green-50 text-green-700'
        : 'bg-amber-50 text-amber-700';
}

const sendingCode = ref(null);
const generatedCode = ref(null);
const whatsappUrl = ref(null);

async function sendCode(u) {
    sendingCode.value = u.id;
    generatedCode.value = null;
    whatsappUrl.value = null;

    try {
        const res = await fetch(route('admin.users.send-code', u.id), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': usePage().props.csrf_token ?? '',
            },
        });

        const data = await res.json();

        if (!res.ok) {
            alert(data.message || 'No se pudo generar el código.');
            return;
        }

        generatedCode.value = data.code;
        whatsappUrl.value = data.whatsapp_url;
    } catch (e) {
        alert('Error al generar el código.');
    } finally {
        sendingCode.value = null;
    }
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-5xl px-4 py-8">
            <Link :href="route('admin.dashboard')" class="text-sm text-stone-500 hover:text-ink">← Panel</Link>
            <h1 class="mt-1 text-3xl font-black">Usuarios</h1>

            <input v-model="search" type="text" placeholder="Buscar por nombre o email..."
                   class="mt-6 w-full max-w-sm rounded-xl border-stone-300 bg-ivory text-stone-900" />

            <div class="mt-6 overflow-x-auto rounded-2xl border border-stone-200">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-100 text-stone-500">
                        <tr>
                            <th class="p-3">Usuario</th>
                            <th class="p-3">Email</th>
                            <th class="p-3">Teléfono</th>
                            <th class="p-3">Rol</th>
                            <th class="p-3">Estado</th>
                            <th class="p-3">Apartados</th>
                            <th class="p-3">Contraseña</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        <tr v-for="u in users.data" :key="u.id">
                            <template v-if="editing === u.id">
                                <td class="p-3">
                                    <input v-model="editForm.name" type="text" class="w-full rounded-lg border-stone-300 bg-white text-stone-900" />
                                    <InputError class="mt-1" :message="editForm.errors.name" />
                                </td>
                                <td class="p-3">
                                    <input v-model="editForm.email" type="email" placeholder="Opcional"
                                           class="w-full rounded-lg border-stone-300 bg-white text-stone-900" />
                                    <InputError class="mt-1" :message="editForm.errors.email" />
                                </td>
                                <td class="p-3">
                                    <input v-model="editForm.phone" type="tel" placeholder="Teléfono"
                                           class="w-full rounded-lg border-stone-300 bg-white text-stone-900" />
                                    <InputError class="mt-1" :message="editForm.errors.phone" />
                                </td>
                                <td class="p-3">
                                    <select v-model="editForm.role" class="rounded-lg border-stone-300 bg-white text-stone-900">
                                        <option value="cliente">cliente</option>
                                        <option value="admin">admin</option>
                                    </select>
                                </td>
                                <td class="p-3">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input v-model="editForm.is_approved" type="checkbox" class="rounded border-stone-300 text-verde focus:ring-verde" />
                                        Aprobado
                                    </label>
                                </td>
                                <td class="p-3 text-stone-500">{{ u.orders_count }}</td>
                                <td class="p-3">
                                    <input v-model="editForm.password" type="password" placeholder="Nueva contraseña (min. 6)"
                                           class="w-44 rounded-lg border-stone-300 bg-white text-stone-900" />
                                    <InputError class="mt-1" :message="editForm.errors.password" />
                                </td>
                                <td class="p-3">
                                    <div class="flex gap-2">
                                        <button @click="save" :disabled="editForm.processing"
                                                class="rounded-lg bg-verde px-3 py-1 font-semibold text-white hover:bg-verde-dark disabled:opacity-50">
                                            {{ editForm.processing ? 'Guardando…' : 'OK' }}
                                        </button>
                                        <button @click="cancelEdit" class="rounded-lg border border-stone-300 px-3 py-1 hover:border-stone-400">Cancelar</button>
                                    </div>
                                </td>
                            </template>
                            <template v-else>
                                <td class="p-3 font-semibold">{{ u.name }}</td>
                                <td class="p-3 text-stone-500">{{ u.email }}</td>
                                <td class="p-3 text-stone-500">{{ u.phone || '—' }}</td>
                                <td class="p-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs" :class="roleBadge(u.role)">{{ u.role }}</span>
                                </td>
                                <td class="p-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs" :class="approvalBadge(u)">{{ u.is_approved ? 'Aprobado' : 'Pendiente' }}</span>
                                </td>
                                <td class="p-3 text-stone-500">{{ u.orders_count }}</td>
                                <td class="p-3 text-stone-400">••••</td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-2">
                                        <button @click="startEdit(u)" class="rounded-lg border border-stone-300 px-3 py-1 text-xs font-bold hover:border-stone-400">Editar</button>
                                        <button v-if="u.role !== 'admin' && !u.is_approved" @click="sendCode(u)" :disabled="sendingCode === u.id" class="rounded-lg bg-verde px-3 py-1 text-xs font-bold text-ivory hover:bg-verde-dark disabled:opacity-50">
                                            {{ sendingCode === u.id ? 'Generando…' : 'Enviar código' }}
                                        </button>
                                        <button v-if="u.role !== 'admin'" @click="destroyUser(u)" class="rounded-lg border border-red-300 bg-red-50 px-3 py-1 text-xs font-bold text-red-700 hover:bg-red-100">Eliminar</button>
                                    </div>
                                </td>
                            </template>
                        </tr>
                        <tr v-if="!users.data.length"><td colspan="8" class="p-6 text-center text-stone-500">Sin usuarios.</td></tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                v-if="users.last_page > 1"
                :last-page="users.last_page"
                :current-page="users.current_page"
                :links="users.links"
            />
        </div>

        <div v-if="generatedCode" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-sm rounded-2xl bg-ivory p-6 shadow-xl">
                <h3 class="text-lg font-bold text-ink">Código generado</h3>
                <p class="mt-2 text-3xl font-black tracking-widest text-verde-dark">{{ generatedCode }}</p>
                <p class="mt-2 text-sm text-stone-600">Copialo y envialo por WhatsApp al usuario.</p>
                <div class="mt-4 flex flex-col gap-2">
                    <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener"
                       class="rounded-lg bg-verde px-4 py-2 text-center font-bold text-ivory hover:bg-verde-dark">
                        Abrir WhatsApp
                    </a>
                    <button @click="generatedCode = null; whatsappUrl = null;"
                            class="rounded-lg border border-stone-300 px-4 py-2 font-semibold text-stone-700 hover:border-stone-400">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>

        <ConfirmDialog :open="!!deletingUser"
                       :title="`Eliminar a «${deletingUser?.name ?? ''}»`"
                       message="Se borran sus apartados y reseñas."
                       confirm-text="Eliminar"
                       @confirm="confirmDelete"
                       @cancel="cancelDelete" />
    </StoreLayout>
</template>