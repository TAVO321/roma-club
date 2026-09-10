<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useMoney } from '../composables/useMoney.js';
import StoreLayout from '../Layouts/StoreLayout.vue';

const props = defineProps({
    featured: Array,
    latest: Array,
    stats: Object,
    recent: Array,
});

const { money } = useMoney();

const recentProducts = ref(props.recent ?? []);
const recentLoaded = ref(false);

onMounted(async () => {
    try {
        const raw = localStorage.getItem('roma_recent');
        const ids = (raw ? JSON.parse(raw) : []).filter(Number).slice(0, 8);
        if (ids.length) {
            await router.reload({
                only: ['recent'],
                data: { recent: ids.join(',') },
                preserveState: true,
                preserveScroll: true,
            });
            recentProducts.value = props.recent ?? [];
        }
    } catch {
        /* ignore */
    }
    recentLoaded.value = true;
});
</script>

<template>
    <StoreLayout>
        <section class="relative overflow-hidden bg-ink text-ivory">
            <div class="pointer-events-none absolute -right-20 -top-32 h-[30rem] w-[30rem] rounded-full bg-bordeaux/25 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-24 h-80 w-80 rounded-full bg-bordeaux/15 blur-3xl"></div>
            <div class="mx-auto max-w-7xl px-4 py-20 md:py-28">
                <p class="text-sm font-bold uppercase tracking-[0.3em] text-bordeaux-light">Colección 2026</p>
                <h1 class="mt-4 max-w-3xl text-5xl font-black leading-[1.05] tracking-tight md:text-7xl">
                    Calzados que rinden
                    <span class="block text-bordeaux">en la cancha y la calle.</span>
                </h1>
                <p class="mt-6 max-w-xl text-lg text-stone-300">
                    Tenis, zapatillas y botas para todos. Apartá los tuyos y retiralos cuando quieras, sin pago online.
                </p>
                <div class="mt-10 flex flex-wrap gap-3">
                    <Link :href="route('products.index')" class="rounded-full bg-bordeaux px-7 py-3 font-bold text-ivory transition hover:bg-bordeaux-dark">
                        Ver catálogo
                    </Link>
                    <Link :href="route('cart.index')" class="rounded-full border border-ivory/25 px-7 py-3 font-bold transition hover:border-ivory hover:bg-ivory/10">
                        Mi carrito
                    </Link>
                </div>
                <div class="mt-14 flex flex-wrap gap-10 text-sm text-stone-400">
                    <span><b class="text-xl text-ivory">{{ stats.products }}</b> productos</span>
                    <span><b class="text-xl text-ivory">{{ stats.brands }}</b> marcas</span>
                    <span><b class="text-xl text-ivory">Apartados</b> sin pago online</span>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 pb-16 pt-14">
            <div class="mb-6 flex items-end justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Lo más pedido</p>
                    <h2 class="text-3xl font-black tracking-tight">Destacados</h2>
                </div>
                <Link :href="route('products.index')" class="text-sm font-semibold text-ink underline-offset-4 hover:underline">Ver todos →</Link>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <Link v-for="p in featured" :key="p.id" :href="route('products.show', p.slug)"
                      class="group relative overflow-hidden rounded-xl border border-stone-200 bg-ivory transition hover:-translate-y-1 hover:shadow-xl">
                    <div class="overflow-hidden bg-bone">
                        <img :src="p.image" :alt="p.name" class="aspect-square w-full object-cover transition duration-300 group-hover:scale-105" />
                    </div>
                    <div class="absolute left-3 top-3 flex flex-col gap-1.5">
                        <span v-if="p.compare_at_price" class="w-max rounded-full bg-bordeaux px-2 py-0.5 text-[10px] font-bold text-ivory">Oferta</span>
                        <span v-if="p.stock_total > 0 && p.stock_total <= 5" class="w-max rounded-full bg-amber-500 px-2 py-0.5 text-[10px] font-bold text-ink">¡Últimas!</span>
                    </div>
                    <div class="p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">{{ p.brand }}</p>
                        <p class="mt-0.5 truncate font-bold">{{ p.name }}</p>
                        <div class="mt-1 flex items-center gap-2">
                            <p class="text-sm font-black text-stone-900">{{ money(p.price) }}</p>
                            <p v-if="p.compare_at_price" class="text-xs text-stone-400 line-through">{{ money(p.compare_at_price) }}</p>
                        </div>
                    </div>
                </Link>
            </div>
        </section>

        <section class="bg-ivory py-14">
            <div class="mx-auto max-w-7xl px-4">
                <div class="mb-6 flex items-end justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Recién llegados</p>
                        <h2 class="text-3xl font-black tracking-tight">Novedades</h2>
                    </div>
                    <Link :href="route('products.index')" class="text-sm font-semibold text-ink underline-offset-4 hover:underline">Ver todos →</Link>
                </div>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <Link v-for="p in latest" :key="p.id" :href="route('products.show', p.slug)"
                          class="group relative overflow-hidden rounded-xl border border-stone-200 bg-bone transition hover:-translate-y-1 hover:shadow-xl">
                        <div class="overflow-hidden bg-ivory">
                            <img :src="p.image" :alt="p.name" class="aspect-square w-full object-cover transition duration-300 group-hover:scale-105" />
                        </div>
                        <div class="absolute left-3 top-3 flex flex-col gap-1.5">
                            <span v-if="p.compare_at_price" class="w-max rounded-full bg-bordeaux px-2 py-0.5 text-[10px] font-bold text-ivory">Oferta</span>
                            <span v-if="p.stock_total > 0 && p.stock_total <= 5" class="w-max rounded-full bg-amber-500 px-2 py-0.5 text-[10px] font-bold text-ink">¡Últimas!</span>
                        </div>
                        <div class="p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">{{ p.brand }}</p>
                            <p class="mt-0.5 truncate font-bold">{{ p.name }}</p>
                            <div class="mt-1 flex items-center gap-2">
                                <p class="text-sm font-black">{{ money(p.price) }}</p>
                                <p v-if="p.compare_at_price" class="text-xs text-stone-400 line-through">{{ money(p.compare_at_price) }}</p>
                            </div>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <section v-if="recentProducts.length" class="mx-auto max-w-7xl px-4 pb-16 pt-14">
            <div class="mb-6 flex items-end justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Los últimos que viste</p>
                    <h2 class="text-3xl font-black tracking-tight">Recientemente vistos</h2>
                </div>
                <Link :href="route('products.index')" class="text-sm font-semibold text-ink underline-offset-4 hover:underline">Ver todos →</Link>
            </div>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <Link v-for="p in recentProducts" :key="p.id" :href="route('products.show', p.slug)"
                      class="group relative overflow-hidden rounded-xl border border-stone-200 bg-ivory transition hover:-translate-y-1 hover:shadow-xl">
                    <div class="overflow-hidden bg-bone">
                        <img :src="p.image" :alt="p.name" class="aspect-square w-full object-cover transition duration-300 group-hover:scale-105" />
                    </div>
                    <div class="p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">{{ p.brand }}</p>
                        <p class="mt-0.5 truncate font-bold">{{ p.name }}</p>
                        <div class="mt-1 flex items-center gap-2">
                            <p class="text-sm font-black">{{ money(p.price) }}</p>
                            <p v-if="p.compare_at_price" class="text-xs text-stone-400 line-through">{{ money(p.compare_at_price) }}</p>
                        </div>
                    </div>
                </Link>
            </div>
        </section>
    </StoreLayout>
</template>