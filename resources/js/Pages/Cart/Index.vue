<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import { waLink } from '../../composables/useWhatsApp';
import StoreLayout from '../../Layouts/StoreLayout.vue';

const props = defineProps({
    items: Array,
    subtotal: Number,
    discount: Number,
    total: Number,
    coupon: Object,
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const code = ref('');
const notes = ref('');

const { money } = useMoney();

function update(item, qty) {
    router.patch(route('cart.update', item.id), { qty }, { preserveScroll: true });
}

function remove(item) {
    router.delete(route('cart.destroy', item.id), { preserveScroll: true });
}

function applyCoupon() {
    if (!code.value.trim()) return;
    router.post(route('cart.coupon'), { code: code.value }, { preserveScroll: true });
}

function removeCoupon() {
    router.delete(route('cart.coupon.remove'), { preserveScroll: true });
}

function apartar() {
    router.post(route('orders.create'), { notes: notes.value });
}

function pedirWhatsapp() {
    const lines = props.items.map(i => `- ${i.name}${i.size ? ` (Medida ${i.size})` : ''} x${i.qty} — ${money(i.line_total)}`).join('\n');
    let msg = `Hola Roma Club! Quiero pedir estos artículos:\n${lines}`;
    if (props.coupon) {
        msg += `\n\nCupón ${props.coupon.code}: descuento ${money(props.discount)}`;
    }
    msg += `\n\nTotal: ${money(props.total)}`;
    if (notes.value.trim()) msg += `\n\nNota: ${notes.value}`;
    if (user.value?.name) msg += `\nCliente: ${user.value.name}`;
    return waLink(msg);
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-4xl px-4 py-10">
            <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Tu selección</p>
            <h1 class="mb-8 text-4xl font-black tracking-tight">Mi carrito</h1>

            <div v-if="items.length === 0" class="rounded-2xl border border-stone-200 bg-ivory py-20 text-center shadow-sm">
                <p class="text-lg font-bold">Tu carrito está vacío</p>
                <Link :href="route('products.index')" class="mt-4 inline-block rounded-full bg-ink px-6 py-3 font-bold text-ivory transition hover:bg-bordeaux-dark">
                    Ir al catálogo
                </Link>
            </div>

            <template v-else>
                <div class="divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-ivory shadow-sm">
                    <div v-for="item in items" :key="item.id" class="flex items-center gap-4 p-4">
                        <img :src="item.image" :alt="item.name" class="h-20 w-20 rounded-xl bg-stone-100 object-cover" />
                        <div class="flex-1">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">{{ item.brand }}{{ item.size ? ` · Medida ${item.size}` : '' }}</p>
                            <p class="font-bold">{{ item.name }}</p>
                            <p class="text-sm font-black">{{ money(item.line_total) }}</p>
                            <p v-if="item.stock < item.qty" class="text-xs text-bordeaux">Solo quedan {{ item.stock }} en stock</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <select :value="item.qty" @change="update(item, $event.target.value)" class="w-20 rounded-lg border border-stone-300 px-2 py-1.5 font-bold">
                                <option v-for="n in Math.max(1, item.stock)" :key="n" :value="n">{{ n }}</option>
                            </select>
                            <button @click="remove(item)" class="rounded-lg border border-stone-300 p-2 text-stone-500 transition hover:border-bordeaux hover:text-bordeaux" title="Quitar">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.9 12.1A2 2 0 0116.1 21H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-6 rounded-2xl border border-stone-200 bg-ivory p-6 shadow-sm">
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between text-stone-500">
                            <span>Subtotal</span><span>{{ money(subtotal) }}</span>
                        </div>
                        <div v-if="discount > 0" class="flex justify-between font-semibold text-green-600">
                            <span>Descuento ({{ coupon?.code }})</span><span>−{{ money(discount) }}</span>
                        </div>
                        <div class="flex justify-between text-xl font-black">
                            <span>Total</span>
                            <span>{{ money(total) }}</span>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-stone-200 pt-4">
                        <p class="mb-2 text-sm font-bold">Cupón de descuento</p>
                        <div v-if="coupon" class="flex items-center justify-between gap-2 rounded-xl border border-green-300 bg-green-50 px-4 py-2.5 text-sm font-semibold text-green-700">
                            <span>
                                {{ coupon.code }} — {{ coupon.type === 'percent' ? coupon.value + '%' : money(coupon.value) }} de descuento
                            </span>
                            <button @click="removeCoupon" class="text-xs underline hover:text-green-900">Quitar</button>
                        </div>
                        <div v-else class="flex gap-2">
                            <input v-model="code" type="text" placeholder="EJ: BIENVENIDA10"
                                   class="flex-1 rounded-xl border border-stone-300 px-3 font-bold uppercase focus:border-ink focus:ring-black" />
                            <button @click="applyCoupon" class="rounded-xl border border-stone-300 px-4 font-bold transition hover:border-ink">Aplicar</button>
                        </div>
                    </div>

                    <template v-if="user">
                        <div class="mt-4">
                            <label class="mb-1 block text-sm font-bold">Nota para el apartado (opcional)</label>
                            <textarea v-model="notes" rows="2" placeholder="Ej: retiro el sábado a las 11hs, necesito 3 rollos de teflón..."
                                      class="w-full rounded-xl border border-stone-300 px-3 focus:border-ink focus:ring-black"></textarea>
                        </div>
                        <button @click="apartar" class="mt-3 w-full rounded-full bg-ink py-3 font-bold text-ivory transition hover:bg-bordeaux-dark">
                            Apartar artículos (sin pagar)
                        </button>
                        <p class="mt-2 text-center text-xs text-stone-500">Tu apartado dura 48 h. Podés tener hasta 3 activos.</p>
                    </template>
                    <template v-else>
                        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
                            <p class="font-bold text-amber-800">Pedí directo por WhatsApp</p>
                            <p class="mt-1 text-stone-600">Sin cuenta podés pedir estos artículos y coordinamos el pago por WhatsApp. Ingresando accedés a apartados y descuentos.</p>
                        </div>
                        <a :href="pedirWhatsapp()" target="_blank" rel="noopener"
                           class="mt-3 flex items-center justify-center gap-2 rounded-full bg-green-600 py-3 font-bold text-ivory transition hover:bg-green-700">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 2.1.55 4.05 1.6 5.82L2.04 22l4.44-1.63a9.86 9.86 0 0 0 5.56 1.7h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2zm4.52 11.99c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.13-.16.24-.63.8-.77.97-.14.16-.29.18-.54.06-.25-.13-1.05-.39-2-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.13-.56-1.35-.77-1.84-.2-.48-.4-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.22.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.1-.22-.16-.47-.28z"/>
                            </svg>
                            Pedir por WhatsApp
                        </a>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <Link :href="route('login')" class="rounded-full border border-stone-300 py-3 text-center font-bold transition hover:border-ink">Ingresar</Link>
                            <Link :href="route('register')" class="rounded-full bg-ink py-3 text-center font-bold text-ivory transition hover:bg-bordeaux-dark">Crear cuenta</Link>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </StoreLayout>
</template>