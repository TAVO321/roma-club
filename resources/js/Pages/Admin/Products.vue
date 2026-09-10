<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const props = defineProps({ products: Object, filters: Object });

const { money } = useMoney();

const search = ref(props.filters?.search ?? '');
let timeout = null;
watch(search, () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(route('admin.products'), { search: search.value || undefined }, { preserveState: true, replace: true });
    }, 350);
});

function totalStock(p) { return Object.values(p.sizes ?? {}).reduce((a, b) => a + Number(b), 0); }
function destroy(p) {
    if (confirm('¿Eliminar «' + p.name + '»?')) {
        router.delete(route('admin.products.destroy', p.id));
    }
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link :href="route('admin.dashboard')" class="text-sm text-stone-500 hover:text-ink">← Panel</Link>
                    <h1 class="mt-1 text-3xl font-black">Productos</h1>
                </div>
                                <div class="flex items-center gap-3">
                    <a :href="route('admin.export.products')" class="rounded-full border border-emerald-600/50 px-4 py-2.5 text-sm font-semibold text-emerald-600 hover:bg-emerald-600/10">Exportar CSV</a>
                    <Link :href="route('admin.products.create')" class="rounded-full bg-bordeaux px-5 py-2.5 font-semibold hover:bg-bordeaux-dark">+ Nuevo producto</Link>
                </div>
            </div>

            <input v-model="search" type="text" placeholder="Buscar por nombre o marca..."
                   class="mt-6 w-full max-w-sm rounded-xl border-stone-300 bg-ivory text-stone-900" />

            <div class="mt-6 overflow-x-auto rounded-2xl border border-stone-200">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-100 text-stone-500">
                        <tr>
                            <th class="p-3">Producto</th>
                            <th class="p-3">Marca</th>
                            <th class="p-3">Categoría</th>
                            <th class="p-3">Precio</th>
                            <th class="p-3">Stock</th>
                            <th class="p-3">Estado</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        <tr v-for="p in products.data" :key="p.id">
                            <td class="p-3">
                                <div class="flex items-center gap-3">
                                    <img :src="p.image" :alt="p.name" class="h-10 w-10 rounded-lg object-cover" />
                                    <span class="font-semibold">{{ p.name }}</span>
                                </div>
                            </td>
                            <td class="p-3 text-stone-500">{{ p.brand }}</td>
                            <td class="p-3 text-stone-500">{{ p.category }}</td>
                            <td class="p-3 font-bold">{{ money(p.price) }}</td>
                            <td class="p-3">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="totalStock(p) > 0 ? 'bg-green-600/20 text-green-300' : 'bg-bordeaux/10 text-bordeaux-dark'">
                                    {{ totalStock(p) }}
                                </span>
                            </td>
                            <td class="p-3">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="p.active ? 'bg-green-600/20 text-green-300' : 'bg-stone-600/20 text-stone-500'">
                                    {{ p.active ? 'Activo' : 'Oculto' }}
                                </span>
                            </td>
                            <td class="p-3">
                                <div class="flex gap-2">
                                    <Link :href="route('admin.products.edit', p.id)" class="rounded-lg border border-stone-300 px-3 py-1 hover:border-stone-400">Editar</Link>
                                    <button @click="destroy(p)" class="rounded-lg border border-bordeaux/50 px-3 py-1 text-bordeaux hover:bg-bordeaux-dark/10">Eliminar</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!products.data.length"><td colspan="7" class="p-6 text-center text-stone-500">Sin productos.</td></tr>
                    </tbody>
                </table>
            </div>

            <div v-if="products.last_page > 1" class="mt-6 flex justify-center gap-2">
                <Link v-for="page in products.last_page" :key="page" :href="products.links[page]?.url ?? '#'"
                      class="grid h-9 w-9 place-items-center rounded-full border text-sm"
                      :class="page === products.current_page ? 'border-bordeaux bg-bordeaux text-ivory' : 'border-stone-300 hover:border-stone-400'">
                    {{ page }}
                </Link>
            </div>
        </div>
    </StoreLayout>
</template>