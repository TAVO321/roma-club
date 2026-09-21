<script setup>
import { Head, Link } from '@inertiajs/vue3';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import ProductCard from '../../Components/ProductCard.vue';
import Pagination from '../../Components/Pagination.vue';

const props = defineProps({
    products: Object,
});
</script>

<template>
    <StoreLayout>
        <Head title="Ofertas" />

        <section class="relative overflow-hidden bg-ink py-16 text-ivory">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60%_40%_at_20%_10%,rgba(8,122,70,0.35),transparent_70%)]"></div>
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(50%_35%_at_90%_90%,rgba(220,20,20,0.20),transparent_70%)]"></div>
            <div class="relative mx-auto max-w-7xl px-4 text-center">
                <p class="flex items-center justify-center gap-2 text-sm font-bold uppercase tracking-[0.3em] text-verde-light">
                    <span class="inline-block h-2 w-2 rounded-full bg-verde"></span>
                    Precios especiales
                </p>
                <h1 class="mt-3 text-4xl font-black tracking-tight md:text-6xl">Ofertas</h1>
                <p class="mx-auto mt-4 max-w-2xl text-lg text-stone-300">
                    Aprovechá estos descuentos por tiempo limitado. Apartá el que te guste y retiralo en 48 h sin pago online.
                </p>
                <Link :href="route('home')" class="mt-6 inline-block rounded-full bg-verde px-7 py-3 font-bold text-ink transition hover:bg-verde-dark">
                    Volver al inicio
                </Link>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-14">
            <div v-if="products.data.length" class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <ProductCard v-for="p in products.data" :key="p.id" :product="p" :state="p.state" badges="detailed" />
            </div>

            <div v-else class="rounded-2xl border border-dashed border-stone-300 bg-ivory px-6 py-16 text-center">
                <p class="text-2xl font-black tracking-tight text-stone-600">Por ahora no hay ofertas</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-stone-500">Volvé pronto o mirá el catálogo completo.</p>
                <Link :href="route('products.index')" class="mt-5 inline-block rounded-full bg-ink px-6 py-3 font-bold text-ivory transition hover:bg-verde-dark">
                    Ver catálogo
                </Link>
            </div>

            <Pagination
                v-if="products.last_page > 1"
                :last-page="products.last_page"
                :current-page="products.current_page"
                :links="products.links"
                active-class="border-ink bg-ink text-ivory"
                inactive-class="border-stone-300 hover:border-ink"
            />
        </section>
    </StoreLayout>
</template>
