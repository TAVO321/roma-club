<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useMoney } from '../../composables/useMoney.js';
import { formatCartLines, waLink } from '../../composables/useWhatsApp';
import { usePendingApproval } from '../../composables/useApproval';
import StoreLayout from '../../Layouts/StoreLayout.vue';
import AppIcon from '../../Components/AppIcon.vue';

const props = defineProps({
    items: Array,
    subtotal: Number,
    discount: Number,
    total: Number,
    coupon: Object,
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const pendingApproval = usePendingApproval();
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
    if (pendingApproval.value || !code.value.trim()) return;
    router.post(route('cart.coupon'), { code: code.value }, { preserveScroll: true });
}

function removeCoupon() {
    router.delete(route('cart.coupon.remove'), { preserveScroll: true });
}

function apartar() {
    if (pendingApproval.value) return;
    router.post(route('orders.create'), { notes: notes.value });
}

function pedirWhatsapp() {
    const lines = formatCartLines(props.items, (i) => money(i.line_total));
    let msg = `Hola ROM'A CLUB! Quiero pedir estos artículos:\n${lines}`;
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
                <Link :href="route('products.index')" class="mt-4 inline-block rounded-full bg-ink px-6 py-3 font-bold text-ivory transition hover:bg-verde-dark">
                    Ir al catálogo
                </Link>
            </div>

            <template v-else>
                <div class="divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-ivory shadow-sm">
                    <div v-for="item in items" :key="item.id" class="flex flex-wrap items-center gap-4 p-4">
                        <img :src="item.image" :alt="item.name" loading="lazy" decoding="async" class="h-20 w-20 shrink-0 rounded-xl bg-stone-100 object-cover" />
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">{{ item.brand }}{{ item.size ? ` · Medida ${item.size}` : '' }}</p>
                            <p class="font-bold">{{ item.name }}</p>
                            <p class="text-sm font-black">{{ money(item.line_total) }}</p>
                            <p v-if="item.stock < item.qty" class="text-xs text-verde">Solo quedan {{ item.stock }} en stock</p>
                        </div>
                        <div class="ml-auto flex shrink-0 items-center gap-2">
                            <select :value="item.qty" @change="update(item, $event.target.value)" class="h-10 w-20 rounded-lg border border-stone-300 px-2 text-base font-bold">
                                <option v-for="n in Math.max(1, item.stock)" :key="n" :value="n">{{ n }}</option>
                            </select>
                            <button type="button" @click="remove(item)" class="grid h-10 w-10 place-items-center rounded-lg border border-stone-300 text-stone-500 transition hover:border-verde hover:text-verde" title="Quitar" aria-label="Quitar del carrito">
                                <AppIcon name="trash" size="h-5 w-5" />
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

                    <template v-if="user && !pendingApproval">
                        <div class="mt-5 border-t border-stone-200 pt-4">
                            <p class="mb-2 text-sm font-bold">Cupón de descuento</p>
                            <div v-if="coupon" class="flex items-center justify-between gap-2 rounded-xl border border-green-300 bg-green-50 px-4 py-2.5 text-sm font-semibold text-green-700">
                                <span>
                                    {{ coupon.code }} — {{ coupon.type === 'percent' ? coupon.value + '%' : money(coupon.value) }} de descuento
                                </span>
                                <button type="button" @click="removeCoupon" class="text-xs underline hover:text-green-900">Quitar</button>
                            </div>
                            <div v-else class="flex flex-wrap gap-2">
                                <input v-model="code" type="text" placeholder="EJ: BIENVENIDA10"
                                       class="min-w-0 flex-1 rounded-xl border border-stone-300 px-3 font-bold uppercase focus:border-ink focus:ring-black" />
                                <button type="button" @click="applyCoupon" class="shrink-0 rounded-xl border border-stone-300 px-4 font-bold transition hover:border-ink">Aplicar</button>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="mb-1 block text-sm font-bold">Nota para el apartado (opcional)</label>
                            <textarea v-model="notes" rows="2" placeholder="Ej: retiro el sábado a las 11hs, necesito el 38 de la Hoka Clifton..."
                                      class="w-full resize-y rounded-xl border border-stone-300 px-3 focus:border-ink focus:ring-black"></textarea>
                        </div>
                        <button type="button" @click="apartar" class="mt-3 w-full rounded-full bg-ink py-3 font-bold text-ivory transition hover:bg-verde-dark">
                            Apartar artículos (sin pagar)
                        </button>
                        <p class="mt-2 text-center text-xs text-stone-500">Tu apartado dura 48 h. Podés tener hasta 3 activos.</p>
                    </template>
                    <template v-else-if="pendingApproval">
                        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
                            <p class="font-bold text-amber-800">Tu cuenta está pendiente de aprobación</p>
                            <p class="mt-1 text-stone-600">Por ahora no podés hacer apartados ni usar cupones. Apenas un admin active tu cuenta, se habilitan solos.</p>
                        </div>
                        <a :href="pedirWhatsapp()" target="_blank" rel="noopener"
                           class="mt-3 flex items-center justify-center gap-2 rounded-full bg-green-600 py-3 font-bold text-ivory transition hover:bg-green-700">
                            <AppIcon name="whatsapp" filled />
                            Pedir por WhatsApp mientras tanto
                        </a>
                    </template>
                    <template v-else>
                        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
                            <p class="font-bold text-amber-800">Pedí directo por WhatsApp</p>
                            <p class="mt-1 text-stone-600">Sin cuenta podés pedir estos artículos y coordinamos el pago por WhatsApp. Ingresando accedés a apartados y descuentos.</p>
                        </div>
                        <a :href="pedirWhatsapp()" target="_blank" rel="noopener"
                           class="mt-3 flex items-center justify-center gap-2 rounded-full bg-green-600 py-3 font-bold text-ivory transition hover:bg-green-700">
                            <AppIcon name="whatsapp" filled />
                            Pedir por WhatsApp
                        </a>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <Link :href="route('login')" class="rounded-full border border-stone-300 py-3 text-center font-bold transition hover:border-ink">Ingresar</Link>
                            <Link :href="route('register')" class="rounded-full bg-ink py-3 text-center font-bold text-ivory transition hover:bg-verde-dark">Crear cuenta</Link>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </StoreLayout>
</template>