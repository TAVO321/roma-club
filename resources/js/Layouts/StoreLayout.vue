<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { waLink } from '../composables/useWhatsApp';
import AppIcon from '../Components/AppIcon.vue';

const page = usePage();
const user = () => page.props.auth?.user ?? null;
const cartCount = computed(() => page.props.cart?.count ?? 0);
const flash = computed(() => page.props.flash ?? {});
const menuOpen = ref(false);

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <div class="min-h-screen bg-bone text-ink">
        <nav class="sticky top-0 z-40 border-b border-stone-200 bg-ivory md:bg-ivory/85 md:backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
                <div class="flex items-center gap-6">
                    <Link :href="route('home')" class="flex items-center gap-2 text-xl font-black tracking-tight font-display">
                        <svg viewBox="0 0 64 64" class="h-8 w-8 shrink-0" aria-hidden="true">
                            <rect width="64" height="64" rx="14" fill="#1c1917" />
                            <text x="32" y="43" font-family="Arial, Helvetica, sans-serif" font-size="28" font-weight="900" text-anchor="middle">
                                <tspan fill="#fffefc">R</tspan><tspan fill="#8a3441">C</tspan>
                            </text>
                        </svg>
                        <span class="whitespace-nowrap text-xl font-black tracking-tight font-display">ROMA <span class="text-bordeaux">CLUB</span></span>
                    </Link>
                    <div class="hidden items-center gap-6 text-sm font-medium uppercase tracking-wide md:flex">
                        <Link :href="route('products.index')" prefetch class="text-stone-500 transition hover:text-ink">Catálogo</Link>
                        <Link :href="route('talles')" prefetch class="text-stone-500 transition hover:text-ink">Guía de tallas</Link>
                        <Link :href="route('ayuda')" prefetch class="text-stone-500 transition hover:text-ink">Ayuda</Link>
                        <Link v-if="user()?.role === 'admin'" :href="route('admin.dashboard')" class="rounded-full bg-ink px-4 py-1.5 font-bold text-ivory hover:bg-stone-800">Panel Admin</Link>
                        <Link v-else-if="user()" :href="route('orders.mine')" class="text-stone-500 transition hover:text-ink">Mis apartados</Link>
                    </div>
                </div>

                <div class="flex items-center gap-1 sm:gap-2">
                    <button
                        class="grid h-10 w-10 place-items-center rounded-full text-stone-500 transition hover:bg-stone-100 hover:text-ink md:hidden"
                        :aria-label="menuOpen ? 'Cerrar menú' : 'Abrir menú'"
                        @click="menuOpen = !menuOpen"
                    >
                        <AppIcon v-if="!menuOpen" name="menu" size="h-5 w-5" />
                        <AppIcon v-else name="x" size="h-5 w-5" />
                    </button>
                    <Link :href="route('favorites')" class="grid h-10 w-10 place-items-center rounded-full text-stone-500 transition hover:bg-stone-100 hover:text-ink" title="Favoritos" aria-label="Mis favoritos">
                        <AppIcon name="heart" />
                    </Link>
                    <Link :href="route('cart.index')" class="relative grid h-10 w-10 place-items-center rounded-full text-stone-500 transition hover:bg-stone-100 hover:text-ink" title="Carrito" aria-label="Mi carrito">
                        <AppIcon name="cart" />
                        <span v-if="cartCount > 0" class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-ink px-1 text-xs font-bold text-ivory">{{ cartCount }}</span>
                    </Link>

                    <template v-if="!user()">
                        <Link :href="route('login')" class="hidden text-sm font-medium text-stone-600 hover:text-ink md:block">Ingresar</Link>
                        <Link :href="route('register')" class="hidden rounded-full bg-ink px-4 py-2 text-sm font-semibold text-ivory transition hover:bg-bordeaux-dark md:inline-block">Crear cuenta</Link>
                    </template>
                    <template v-else>
                        <span class="hidden text-sm font-medium text-stone-600 md:block">{{ user().name }}</span>
                        <button @click="logout" aria-label="Cerrar sesión" class="hidden text-sm font-medium text-stone-500 transition hover:text-bordeaux md:block">Salir</button>
                    </template>
                </div>
            </div>

            <div v-if="menuOpen" class="border-t border-stone-200 bg-ivory px-4 pb-5 pt-2 md:hidden">
                <div class="flex flex-col gap-1">
                    <Link :href="route('products.index')" @click="menuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wide text-stone-600 hover:bg-stone-100 hover:text-ink">Catálogo</Link>
                    <Link :href="route('talles')" @click="menuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wide text-stone-600 hover:bg-stone-100 hover:text-ink">Guía de tallas</Link>
                    <Link :href="route('ayuda')" @click="menuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wide text-stone-600 hover:bg-stone-100 hover:text-ink">Ayuda</Link>
                </div>

                <div v-if="user()" class="mt-3 border-t border-stone-200 pt-3">
                    <p class="px-3 pb-1 text-sm font-semibold text-ink">{{ user().name }}</p>
                    <Link v-if="user().role === 'admin'" :href="route('admin.dashboard')" @click="menuOpen = false" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-bordeaux-dark hover:bg-bordeaux/10">Panel Admin</Link>
                    <Link v-else :href="route('orders.mine')" @click="menuOpen = false" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-stone-600 hover:bg-stone-100 hover:text-ink">Mis apartados</Link>
                    <Link :href="route('favorites')" @click="menuOpen = false" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-stone-600 hover:bg-stone-100 hover:text-ink">Mis favoritos</Link>
                    <button @click="logout" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-stone-500 hover:bg-stone-100 hover:text-bordeaux">Salir</button>
                </div>

                <div v-else class="mt-3 flex flex-col gap-2 border-t border-stone-200 pt-3">
                    <Link :href="route('login')" @click="menuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wide text-stone-600 hover:bg-stone-100 hover:text-ink">Ingresar</Link>
                    <Link :href="route('register')" @click="menuOpen = false" class="rounded-full bg-ink px-4 py-2 text-center text-sm font-semibold text-ivory transition hover:bg-bordeaux-dark">Crear cuenta</Link>
                </div>
            </div>
        </nav>

        <main>
            <div v-if="flash.success || flash.error" class="sticky top-16 z-30 mx-auto max-w-7xl px-4">
                <div class="mt-3 flex items-center justify-between rounded-xl border px-4 py-3 text-sm font-medium"
                     :class="flash.success ? 'border-green-300 bg-green-50 text-green-800' : 'border-bordeaux/50 bg-bordeaux/5 text-bordeaux-dark'">
                    <span>{{ flash.success || flash.error }}</span>
                    <button @click="page.props.flash = {}" aria-label="Cerrar aviso" class="ml-4 text-xs opacity-70 hover:opacity-100">✕</button>
                </div>
            </div>
            <slot />
        </main>

        <footer class="border-t border-stone-200 bg-ivory py-10">
            <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 text-sm text-stone-500">
                <div class="flex flex-wrap justify-center gap-6 font-medium uppercase tracking-wide">
                    <Link :href="route('ayuda')" class="transition hover:text-ink">Ayuda y FAQ</Link>
                    <Link :href="route('talles')" class="transition hover:text-ink">Guía de tallas</Link>
                    <Link :href="route('favorites')" class="transition hover:text-ink">Mis favoritos</Link>
                    <Link :href="route('products.index')" class="transition hover:text-ink">Catálogo</Link>
                </div>
                <p class="flex items-center gap-2">
                    <svg viewBox="0 0 64 64" class="h-6 w-6 shrink-0" aria-hidden="true">
                            <rect width="64" height="64" rx="14" fill="#1c1917" />
                            <text x="32" y="43" font-family="Arial, Helvetica, sans-serif" font-size="28" font-weight="900" text-anchor="middle">
                                <tspan fill="#fffefc">R</tspan><tspan fill="#8a3441">C</tspan>
                            </text>
                        </svg>
                    Roma Club · Zapatillas y calzados
                </p>
            </div>
        </footer>

        <a :href="waLink('Hola Roma Club! Quiero hacer una consulta.')"
           target="_blank" rel="noopener"
           class="fixed bottom-5 right-5 z-50 grid h-14 w-14 place-items-center rounded-full bg-emerald-500 text-ivory shadow-lg shadow-emerald-500/30 transition hover:scale-105 hover:bg-emerald-400 bottom-[calc(env(safe-area-inset-bottom)+1.25rem)]"
           :aria-label="'Escríbenos por WhatsApp'" title="Escríbenos por WhatsApp">
            <AppIcon name="whatsapp" filled />
        </a>
    </div>
</template>