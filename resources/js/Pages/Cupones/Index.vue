<script setup>
import { Link, router } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { useFestivity } from '../../composables/useFestivity.js';

defineProps({ coupons: Array });

const { money } = useMoney();
const { active } = useFestivity();

function expired(c) {
    return c.expires_at && new Date(c.expires_at) < new Date();
}

function usedUp(c) {
    return c.max_uses && c.used_count >= c.max_uses;
}

function usedByMe(c) {
    return c.used_by_me >= (c.per_user ?? 1);
}

function status(c) {
    if (usedByMe(c)) return { label: 'Ya usado', cls: 'bg-stone-200 text-stone-500' };
    if (usedUp(c)) return { label: 'Agotado', cls: 'bg-stone-100 text-stone-500' };
    if (expired(c)) return { label: 'Vencido', cls: 'bg-stone-100 text-stone-500' };
    return { label: 'Vigente', cls: 'bg-emerald-100 text-emerald-700' };
}

function goCart(c) {
    router.post(route('cart.coupon'), { code: c.code }, {
        preserveScroll: true,
        onFinish: () => router.visit(route('cart.index')),
    });
}
</script>

<template>
    <StoreLayout>
        <div class="min-h-screen" :class="{ 'hween-difuso': active }">
        <div class="mx-auto max-w-5xl px-4 py-10">
            <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Tus descuentos</p>
            <h1 class="mb-8 text-4xl font-black tracking-tight" :class="{ 'text-ivory': active }">
                Mis cupones
            </h1>

            <div v-if="coupons.length === 0" class="rounded-2xl border border-stone-200 bg-ivory py-20 text-center shadow-sm">
                <p class="text-lg font-bold">No tenés cupones disponibles</p>
                <p class="mt-1 text-sm text-stone-500">
                    Cuando el club te regale un cupón, lo vas a ver acá y en tus próximas compras.
                </p>
                <Link :href="route('products.index')" class="mt-4 inline-block rounded-full bg-ink px-6 py-3 font-bold text-ivory transition hover:bg-verde-dark">Ver catálogo</Link>
            </div>

            <div v-else class="grid gap-4 sm:grid-cols-2">
                <div v-for="c in coupons" :key="c.id" class="flex flex-col justify-between rounded-2xl border border-stone-200 bg-ivory p-5 shadow-sm transition hover:shadow-md">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div :class="usedByMe(c) ? 'opacity-50' : ''">
                                <p class="text-2xl font-black tracking-widest" :class="usedByMe(c) ? 'line-through decoration-2' : ''">{{ c.code }}</p>
                                <p class="mt-1 text-lg font-bold" :class="[c.type === 'percent' ? 'text-emerald-600' : 'text-sky-600', usedByMe(c) ? 'line-through' : '']">
                                    {{ c.type === 'percent' ? `${c.value}% DTO` : `${money(c.value)} DTO` }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold" :class="status(c).cls">
                                {{ status(c).label }}
                            </span>
                        </div>

                        <dl class="mt-4 space-y-1 text-xs text-stone-500">
                            <div v-if="c.min_total" class="flex justify-between">
                                <dt>Compra mínima</dt>
                                <dd>{{ money(c.min_total) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>Vence</dt>
                                <dd>{{ c.expires_at ? new Date(c.expires_at).toLocaleDateString('es-ES') : 'Sin vencimiento' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>Usos</dt>
                                <dd>{{ c.max_uses ? `${c.used_count}/${c.max_uses}` : 'Sin límite' }}</dd>
                            </div>
                            <div v-if="c.used_by_me" class="flex justify-between">
                                <dt>Ya lo usaste</dt>
                                <dd>{{ c.used_by_me }} {{ c.used_by_me === 1 ? 'vez' : 'veces' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <button
                        v-if="!usedUp(c) && !expired(c) && !usedByMe(c)"
                        @click="goCart(c)"
                        class="mt-4 w-full rounded-xl bg-ink py-3 font-bold text-ivory transition hover:bg-verde-dark"
                    >
                        Usar en mi carrito
                    </button>
                    <p v-else class="mt-4 text-center text-sm font-semibold text-stone-400">
                        {{ usedByMe(c) ? 'Ya usaste este cupón' : 'Ya no se puede usar' }}
                    </p>
                </div>
            </div>
        </div>
        </div>
    </StoreLayout>
</template>