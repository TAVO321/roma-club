<script setup>
import { computed, onUnmounted, ref, watch, watchEffect } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { waLink } from '../composables/useWhatsApp';
import { usePendingApproval } from '../composables/useApproval';
import AppIcon from '../Components/AppIcon.vue';
import NavbarFestivity from '../Components/NavbarFestivity.vue';
import FestivityDecor from '../Components/FestivityDecor.vue';
import { useFestivity } from '../composables/useFestivity.js';

const page = usePage();
const { theme } = useFestivity();

watchEffect(() => {
    if (typeof document !== 'undefined') {
        document.documentElement.dataset.festivity = theme.value ?? 'none';
    }
});
const user = () => page.props.auth?.user ?? null;
const pendingApproval = usePendingApproval();
const cartCount = computed(() => page.props.cart?.count ?? 0);
const flash = computed(() => page.props.flash ?? {});
const visibleFlash = ref(null);
const menuOpen = ref(false);

const FLASH_DURATION = 4000;
let flashTimer = null;

watch(flash, (value) => {
    if (!value?.success && !value?.error) {
        visibleFlash.value = null;

        return;
    }

    visibleFlash.value = {
        message: value.success || value.error,
        type: value.success ? 'success' : 'error',
    };

    clearTimeout(flashTimer);
    flashTimer = setTimeout(() => {
        visibleFlash.value = null;
    }, FLASH_DURATION);
}, { immediate: true });

onUnmounted(() => clearTimeout(flashTimer));

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <Head>
        <title>ROM'A CLUB · Zapatillas y botines para outdoor</title>
        <meta name="description" content="ROM'A CLUB: zapatillas, botines y calzado outdoor para hombre, mujer y niños. Apartá el que te guste y retiralo en 48 h sin pago online.">
        <meta name="keywords" content="ROM'A CLUB, zapatillas, botines, calzado outdoor, zapatillas outdoor, botines outdoor, calzados, apartados sin pago online">
        <meta name="robots" content="index, follow">
        <meta property="og:title" content="ROM'A CLUB · Zapatillas y botines para outdoor">
        <meta property="og:description" content="Zapatillas, botines y calzado outdoor. Apartá el que te guste y retiralo en 48 h sin pago online.">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="ROM'A CLUB">
    </Head>

    <div class="min-h-screen bg-bone text-ink">
        <nav class="relative sticky top-0 z-40 border-b border-ink-soft bg-ink text-ivory md:bg-ink/95 md:backdrop-blur">
            <NavbarFestivity v-if="theme && theme !== 'none'" :theme="theme" />
            <div class="relative z-10 mx-auto flex max-w-7xl items-center justify-between px-4 py-3">
                <div class="flex items-center gap-6">
                    <Link :href="route('home')" class="flex items-center gap-2 sm:gap-3">
                        <img src="/logo/roma-club.jpg" alt="ROM'A CLUB" class="h-9 w-9 shrink-0 rounded-xl object-cover sm:h-11 sm:w-11" />
                        <span class="whitespace-nowrap font-display text-lg font-black tracking-tight text-ivory sm:text-2xl">
                            ROM'A <span class="text-verde">CLUB</span>
                        </span>
                    </Link>
                    <div class="hidden items-center gap-6 text-sm font-medium uppercase tracking-wide md:flex">
                        <Link :href="route('products.index')" prefetch class="text-ivory/70 transition hover:text-ivory">Catálogo</Link>
                        <Link :href="route('talles')" prefetch class="text-ivory/70 transition hover:text-ivory">Guía de tallas</Link>
                        <Link :href="route('ayuda')" prefetch class="text-ivory/70 transition hover:text-ivory">Ayuda</Link>
                        <Link v-if="user()?.role === 'admin'" :href="route('admin.dashboard')" class="relative rounded-full bg-verde px-4 py-1.5 font-bold text-ink hover:bg-verde-dark">
                            Panel Admin
                            <span v-if="page.props.pending_users_count > 0" class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                                {{ page.props.pending_users_count > 9 ? '9+' : page.props.pending_users_count }}
                            </span>
                        </Link>
                        <template v-else-if="user() && !pendingApproval">
                            <Link :href="route('orders.mine')" class="text-ivory/70 transition hover:text-ivory">Mis apartados</Link>
                            <Link :href="route('my-coupons.index')" class="text-ivory/70 transition hover:text-ivory">Mis cupones</Link>
                        </template>
                    </div>
                </div>

                <div class="flex items-center gap-1 sm:gap-2">
                    <button
                        class="grid h-10 w-10 place-items-center rounded-full text-ivory/70 transition hover:bg-ivory/10 hover:text-ivory md:hidden"
                        :aria-label="menuOpen ? 'Cerrar menú' : 'Abrir menú'"
                        @click="menuOpen = !menuOpen"
                    >
                        <AppIcon v-if="!menuOpen" name="menu" size="h-5 w-5" />
                        <AppIcon v-else name="x" size="h-5 w-5" />
                    </button>
                    <Link :href="route('favorites')" class="grid h-10 w-10 place-items-center rounded-full text-ivory/70 transition hover:bg-ivory/10 hover:text-ivory" title="Favoritos" aria-label="Mis favoritos">
                        <AppIcon name="heart" />
                    </Link>
                    <Link :href="route('cart.index')" class="relative grid h-10 w-10 place-items-center rounded-full text-ivory/70 transition hover:bg-ivory/10 hover:text-ivory" title="Carrito" aria-label="Mi carrito">
                        <AppIcon name="cart" />
                        <span v-if="cartCount > 0" class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-verde px-1 text-xs font-bold text-ink">{{ cartCount }}</span>
                    </Link>

                    <template v-if="!user()">
                        <Link :href="route('login')" prefetch class="hidden text-sm font-medium text-ivory/70 hover:text-ivory md:block">Ingresar</Link>
                        <Link :href="route('register')" prefetch class="hidden rounded-full bg-verde px-4 py-2 text-sm font-semibold text-ink transition hover:bg-verde-dark md:inline-block">Crear cuenta</Link>
                    </template>
                    <template v-else>
                        <span class="hidden text-sm font-medium text-ivory/80 md:block">{{ user().name }}</span>
                        <button @click="logout" aria-label="Cerrar sesión" class="hidden text-sm font-medium text-ivory/70 transition hover:text-verde md:block">Salir</button>
                    </template>
                </div>
            </div>

            <div v-if="menuOpen" class="relative z-10 border-t border-ink-soft bg-ink px-4 pb-5 pt-2 md:hidden">
                <div class="flex flex-col gap-1">
                    <Link :href="route('products.index')" prefetch @click="menuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wide text-ivory/80 hover:bg-ivory/10 hover:text-ivory">Catálogo</Link>
                    <Link :href="route('talles')" prefetch @click="menuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wide text-ivory/80 hover:bg-ivory/10 hover:text-ivory">Guía de tallas</Link>
                    <Link :href="route('ayuda')" prefetch @click="menuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wide text-ivory/80 hover:bg-ivory/10 hover:text-ivory">Ayuda</Link>
                </div>

                <div v-if="user()" class="mt-3 border-t border-ink-soft pt-3">
                    <p class="px-3 pb-1 text-sm font-semibold text-ivory">{{ user().name }}</p>
                    <Link v-if="user().role === 'admin'" :href="route('admin.dashboard')" prefetch @click="menuOpen = false" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-verde hover:bg-verde/10">
                        Panel Admin
                        <span v-if="page.props.pending_users_count > 0" class="flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                            {{ page.props.pending_users_count > 9 ? '9+' : page.props.pending_users_count }}
                        </span>
                    </Link>
                    <Link v-else-if="!pendingApproval" :href="route('orders.mine')" prefetch @click="menuOpen = false" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-ivory/80 hover:bg-ivory/10 hover:text-ivory">Mis apartados</Link>
                    <Link v-if="user().role !== 'admin' && !pendingApproval" :href="route('my-coupons.index')" prefetch @click="menuOpen = false" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-ivory/80 hover:bg-ivory/10 hover:text-ivory">Mis cupones</Link>
                    <Link :href="route('favorites')" prefetch @click="menuOpen = false" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-ivory/80 hover:bg-ivory/10 hover:text-ivory">Mis favoritos</Link>
                    <button @click="logout" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-ivory/70 hover:bg-ivory/10 hover:text-verde">Salir</button>
                </div>

                <div v-else class="mt-3 flex flex-col gap-2 border-t border-ink-soft pt-3">
                    <Link :href="route('login')" prefetch @click="menuOpen = false" class="rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wide text-ivory/80 hover:bg-ivory/10 hover:text-ivory">Ingresar</Link>
                    <Link :href="route('register')" prefetch @click="menuOpen = false" class="rounded-full bg-verde px-4 py-2 text-center text-sm font-semibold text-ink transition hover:bg-verde-dark">Crear cuenta</Link>
                </div>
            </div>
            <span class="festivity-nav-accent" aria-hidden="true"></span>
        </nav>

        <FestivityDecor />

        <main>
            <div v-if="visibleFlash" role="status"
                 class="fixed right-4 top-20 z-[70] max-w-[calc(100vw-2rem)] rounded-xl border-2 border-white/20 px-4 py-3 text-sm font-semibold text-ivory shadow-2xl sm:max-w-xs"
                 :class="visibleFlash.type === 'success' ? 'bg-verde' : 'bg-verde-dark'">
                <span class="line-clamp-2">{{ visibleFlash.message }}</span>
            </div>
            <slot />
        </main>

        <footer class="border-t border-ink-soft bg-ink py-10 text-ivory">
            <div class="mx-auto flex max-w-7xl flex-col items-center gap-4 px-4 text-sm text-ivory/70">
                <div class="flex flex-wrap justify-center gap-6 font-medium uppercase tracking-wide">
                    <Link :href="route('ayuda')" prefetch class="transition hover:text-verde">Ayuda y FAQ</Link>
                    <Link :href="route('talles')" prefetch class="transition hover:text-verde">Guía de tallas</Link>
                    <Link :href="route('favorites')" prefetch class="transition hover:text-verde">Mis favoritos</Link>
                    <Link :href="route('products.index')" prefetch class="transition hover:text-verde">Catálogo</Link>
                </div>
                <p class="flex items-center gap-2">
                    <img src="/logo/roma-club.jpg" alt="ROM'A CLUB" class="h-8 w-8 shrink-0 rounded-lg object-cover" />
                    ROM'A CLUB · Zapatillas y calzados
                </p>
            </div>
        </footer>

        <a :href="waLink(`Hola ROM'A CLUB! Quiero hacer una consulta.`)"
           target="_blank" rel="noopener"
           class="fixed bottom-5 right-5 z-50 grid h-14 w-14 place-items-center rounded-full bg-verde text-ink shadow-lg shadow-verde/40 transition hover:scale-105 hover:bg-verde-dark bottom-[calc(env(safe-area-inset-bottom)+1.25rem)]"
           :aria-label="'Escríbenos por WhatsApp'" title="Escríbenos por WhatsApp">
            <AppIcon name="whatsapp" filled />
        </a>
    </div>
</template>