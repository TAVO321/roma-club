<script setup>
import { onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import StoreLayout from '../Layouts/StoreLayout.vue';
import ProductCard from '../Components/ProductCard.vue';

const props = defineProps({
    featured: Array,
    latest: Array,
    unavailable: Array,
    stats: Object,
});

const recentProducts = ref([]);

onMounted(async () => {
    try {
        const raw = localStorage.getItem('roma_recent');
        const ids = (raw ? JSON.parse(raw) : []).filter(Number).slice(0, 4);
        if (ids.length) {
            const res = await fetch('/api/recientes?ids=' + encodeURIComponent(ids.join(',')));
            const data = await res.json();
            recentProducts.value = data.products ?? [];
        }
    } catch {
        /* ignore */
    }
});
</script>

<template>
    <StoreLayout>
        <section class="relative overflow-hidden bg-ink text-ivory">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(65%_45%_at_80%_5%,rgba(8,122,70,0.35),transparent_70%)]"></div>
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(50%_40%_at_8%_110%,rgba(16,201,112,0.22),transparent_70%)]"></div>
            <div class="mx-auto max-w-7xl px-4 py-20 md:py-28">
                <p class="text-sm font-bold uppercase tracking-[0.3em] text-verde-light">Zapatillas y calzados</p>
                <h1 class="mt-4 max-w-3xl text-5xl font-black leading-[1.05] tracking-tight md:text-7xl">
                    Tu estilo, tu talla,
                    <span class="block text-verde">en un solo lugar.</span>
                </h1>
                <p class="mt-6 max-w-xl text-lg text-stone-300">
                    Zapatillas, botas y sandalias para hombre, mujer y niños. Apartá lo que te guste y retiralo en 48 h sin pago online.
                </p>
                <div class="mt-10 flex flex-wrap gap-3">
                    <Link :href="route('products.index')" class="rounded-full bg-verde px-7 py-3 font-bold text-ivory transition hover:bg-verde-dark">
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
                <ProductCard v-for="p in featured" :key="p.id" :product="p" badges="minimal" />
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
                    <ProductCard v-for="p in latest" :key="p.id" :product="p" tone="bone" badges="minimal" />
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
                <ProductCard v-for="p in recentProducts" :key="p.id" :product="p" />
            </div>
        </section>

        <section v-if="unavailable.length" class="bg-ivory py-14">
            <div class="mx-auto max-w-7xl px-4">
                <div class="mb-6">
                    <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Sin stock</p>
                    <h2 class="text-3xl font-black tracking-tight">Agotados y apartados</h2>
                    <p class="mt-1 text-sm text-stone-500">Estos artículos ya no tienen unidades disponibles. Escribinos y te avisamos si vuelven.</p>
                </div>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <ProductCard v-for="p in unavailable" :key="p.id" :product="p" :state="p.state" badges="minimal" />
                </div>
            </div>
        </section>
    </StoreLayout>
</template>