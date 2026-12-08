<script setup>
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { waLink } from '../../composables/useWhatsApp';
import { useFestivity } from '../../composables/useFestivity.js';

const { active } = useFestivity();

const faq = [
    {
        q: '¿Cómo funciona el apartado?',
        a: 'Elegís tus artículos, los agregás al carrito y al apartar reservamos el stock a tu nombre. En 48 horas podés retirarlos o coordinar el pago. Podés tener hasta 3 apartados activos.',
    },
    {
        q: '¿Pago al apartar?',
        a: 'No. No hay pasarela de pago: el apartado es solo una reserva. El pago se coordina por WhatsApp, por transferencia o al retirar en el local.',
    },
    {
        q: '¿Y si busco una medida o artículo que no tienen?',
        a: 'Llegamos con stock en las medidas más comunes. Si no tenemos el artículo o la medida que buscás, dejá tu WhatsApp en la ficha y te avisamos apenas llegue (avisos de stock), o escribinos directo.',
    },
    {
        q: '¿Puedo cancelar mi apartado?',
        a: 'Sí, desde "Mis apartados" podés cancelarlo y liberamos el stock al instante.',
    },
    {
        q: '¿Qué pasa si mi apartado vence?',
        a: 'Si no se confirma en 48 horas, el apartado se expira automáticamente y el stock vuelve a estar disponible. Podés volver a apartar cuando quieras.',
    },
    {
        q: '¿Para qué sirven los cupones?',
        a: 'Si tenés un código de descuento (ej: BIENVENIDA10), escribilo en el carrito y se aplica sobre el total antes de apartar.',
    },
    {
        q: '¿Cómo dejo una reseña?',
        a: 'Ingresá con tu cuenta, abrí la ficha del artículo y puntuá del 1 al 5 con tu comentario. La publicamos después de revisarla.',
    },
    {
        q: '¿Atienden por WhatsApp?',
        a: 'Sí, es nuestra vía principal de contacto: consultas, medidas, coordinación de pagos y cambios.',
    },
];

function contact() {
    return waLink(`Hola! Tengo una consulta sobre ROM'A CLUB.`);
}
</script>

<template>
    <StoreLayout>
        <div class="min-h-screen" :class="{ 'hween-difuso': active }">
        <div class="mx-auto max-w-3xl px-4 py-10">
            <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Soporte</p>
            <h1 class="text-4xl font-black tracking-tight" :class="{ 'text-ivory': active }">
                Ayuda y preguntas frecuentes
            </h1>
            <p class="mt-2" :class="active ? 'text-stone-300' : 'text-stone-500'">Resolvemos las dudas más comunes. Si no encontrás la tuya, escribinos.</p>

            <div class="mt-8 divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-ivory shadow-sm">
                <details v-for="(f, i) in faq" :key="i" class="group p-5">
                    <summary class="flex cursor-pointer items-center justify-between font-bold">
                        <span>{{ f.q }}</span>
                        <span class="text-stone-400 transition group-open:rotate-45">＋</span>
                    </summary>
                    <p class="mt-3 pl-6 text-sm leading-relaxed text-stone-600">{{ f.a }}</p>
                </details>
            </div>

            <div class="mt-8 rounded-2xl border border-stone-200 bg-ivory p-6 text-center shadow-sm">
                <p class="font-semibold text-stone-700">¿Necesitás ayuda con tu pedido?</p>
                <a :href="contact()" target="_blank" rel="noopener" class="mt-3 inline-block rounded-full bg-ink px-6 py-2.5 font-bold text-ivory transition hover:bg-verde-dark">
                    Escribinos por WhatsApp
                </a>
            </div>
        </div>
        </div>
    </StoreLayout>
</template>