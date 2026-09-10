<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { waLink, WA_ICON } from '../composables/useWhatsApp';

const page = usePage();
const user = () => page.props.auth?.user ?? null;
const cartCount = computed(() => page.props.cart?.count ?? 0);
const flash = computed(() => page.props.flash ?? {});

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <div class="min-h-screen bg-bone text-ink">
        <nav class="sticky top-0 z-40 border-b border-stone-200 bg-ivory/85 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
                <div class="flex items-center gap-6">
                    <Link :href="route('home')" class="flex items-center gap-2 text-xl font-black tracking-tight font-display">
                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-ink text-ivory">RC</span>
                        <span>ROMA <span class="text-bordeaux">CLUB</span></span>
                    </Link>
                    <div class="hidden items-center gap-6 text-sm font-medium uppercase tracking-wide md:flex">
                        <Link :href="route('products.index')" class="text-stone-500 transition hover:text-ink">Catálogo</Link>
                        <Link :href="route('talles')" class="text-stone-500 transition hover:text-ink">Guía de tallas</Link>
                        <Link :href="route('ayuda')" class="text-stone-500 transition hover:text-ink">Ayuda</Link>
                        <Link v-if="user()?.role === 'admin'" :href="route('admin.dashboard')" class="rounded-full bg-ink px-4 py-1.5 font-bold text-ivory hover:bg-stone-800">Panel Admin</Link>
                        <Link v-else-if="user()" :href="route('orders.mine')" class="text-stone-500 transition hover:text-ink">Mis apartados</Link>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Link :href="route('favorites')" class="rounded-full p-2 text-stone-500 transition hover:bg-stone-100 hover:text-ink" title="Favoritos">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.3 12.7l7.1 7.1a1 1 0 001.4 0l7.1-7.1a5 5 0 00-7.1-7.1l-.7.7-.7-.7a5 5 0 00-7.1 7.1z"/>
                        </svg>
                    </Link>
                    <Link :href="route('cart.index')" class="relative rounded-full p-2 text-stone-500 transition hover:bg-stone-100 hover:text-ink" title="Carrito">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 4.6a1 1 0 00.9 1.4H20"/>
                            <circle cx="9" cy="21" r="1"/><circle cx="17" cy="21" r="1"/>
                        </svg>
                        <span v-if="cartCount > 0" class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-ink px-1 text-xs font-bold text-ivory">{{ cartCount }}</span>
                    </Link>

                    <template v-if="!user()">
                        <Link :href="route('login')" class="text-sm font-medium text-stone-600 hover:text-ink">Ingresar</Link>
                        <Link :href="route('register')" class="rounded-full bg-ink px-4 py-2 text-sm font-semibold text-ivory transition hover:bg-bordeaux-dark">Crear cuenta</Link>
                    </template>
                    <template v-else>
                        <span class="hidden text-sm font-medium text-stone-600 sm:block">{{ user().name }}</span>
                        <button @click="logout" class="text-sm font-medium text-stone-500 transition hover:text-bordeaux">Salir</button>
                    </template>
                </div>
            </div>
        </nav>

        <main>
            <div v-if="flash.success || flash.error" class="sticky top-16 z-30 mx-auto max-w-7xl px-4">
                <div class="mt-3 flex items-center justify-between rounded-xl border px-4 py-3 text-sm font-medium"
                     :class="flash.success ? 'border-green-300 bg-green-50 text-green-800' : 'border-bordeaux/50 bg-bordeaux/5 text-bordeaux-dark'">
                    <span>{{ flash.success || flash.error }}</span>
                    <button @click="page.props.flash = {}" class="ml-4 text-xs opacity-70 hover:opacity-100">✕</button>
                </div>
            </div>
            <slot />
        </main>

        <footer class="border-t border-stone-200 bg-ivory py-10">
            <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 text-sm text-stone-500">
                <div class="flex flex-wrap justify-center gap-6 font-medium uppercase tracking-wide">
                    <Link :href="route('talles')" class="transition hover:text-ink">Guía de tallas</Link>
                    <Link :href="route('ayuda')" class="transition hover:text-ink">Ayuda y FAQ</Link>
                    <Link :href="route('favorites')" class="transition hover:text-ink">Mis favoritos</Link>
                    <Link :href="route('products.index')" class="transition hover:text-ink">Catálogo</Link>
                </div>
                <p class="flex items-center gap-2">
                    <span class="grid h-6 w-6 place-items-center rounded-md bg-ink text-xs font-black text-ivory">RC</span>
                    Roma Club · Calzados deportivos y urbanos
                </p>
            </div>
        </footer>

        <a v-html="WA_ICON" :href="waLink('Hola Roma Club! Quiero hacer una consulta.')"
           target="_blank" rel="noopener"
           class="fixed bottom-5 right-5 z-50 grid h-14 w-14 place-items-center rounded-full bg-emerald-500 text-ivory shadow-lg shadow-emerald-500/30 transition hover:scale-105 hover:bg-emerald-400"
           title="Escríbenos por WhatsApp"></a>
    </div>
</template>