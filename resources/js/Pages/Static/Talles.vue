<script setup>
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { waLink } from '../../composables/useWhatsApp';

const tabla = {
    calzado: [
        { eu: 35, us: 3, cm: 22.0 },
        { eu: 35.5, us: 3.5, cm: 22.5 },
        { eu: 36, us: 4, cm: 22.9 },
        { eu: 36.5, us: 4.5, cm: 23.3 },
        { eu: 37, us: 5, cm: 23.7 },
        { eu: 37.5, us: 5.5, cm: 24.1 },
        { eu: 38, us: 6, cm: 24.5 },
        { eu: 38.5, us: 6.5, cm: 24.9 },
        { eu: 39, us: 7, cm: 25.3 },
        { eu: 39.5, us: 7.5, cm: 25.7 },
        { eu: 40, us: 8, cm: 26.0 },
        { eu: 40.5, us: 8.5, cm: 26.4 },
        { eu: 41, us: 9, cm: 26.7 },
        { eu: 41.5, us: 9.5, cm: 27.1 },
        { eu: 42, us: 10, cm: 27.5 },
        { eu: 42.5, us: 10.5, cm: 27.9 },
        { eu: 43, us: 11, cm: 28.3 },
        { eu: 43.5, us: 11.5, cm: 28.7 },
        { eu: 44, us: 12, cm: 29.1 },
        { eu: 44.5, us: 12.5, cm: 29.5 },
        { eu: 45, us: 13, cm: 29.9 },
        { eu: 45.5, us: 13.5, cm: 30.3 },
        { eu: 46, us: 14, cm: 30.7 },
    ],
};

function consultar() {
    return waLink(`Hola! Necesito ayuda para elegir mi talla en ROM'A CLUB.`);
}
</script>

<template>
    <StoreLayout>
        <div class="mx-auto max-w-4xl px-4 py-10">
            <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Antes de comprar</p>
            <h1 class="text-4xl font-black tracking-tight">Guía de tallas</h1>
            <p class="mt-2 text-stone-500">Así elegís bien tu talla antes de apartar o encargar.</p>

            <ol class="mt-6 space-y-2 rounded-2xl border border-stone-200 bg-ivory p-6 text-sm font-medium text-stone-600 shadow-sm">
                <li><b class="text-ink">1.</b> Apoyá tu pie descalzo contra una pared.</li>
                <li><b class="text-ink">2.</b> Marcá el punto más alejado (la punta del dedo mayor).</li>
                <li><b class="text-ink">3.</b> Medí esa distancia en centímetros con una regla.</li>
                <li><b class="text-ink">4.</b> Compará el resultado con la tabla de abajo.</li>
                <li><b class="text-ink">5.</b> Si tu medida cae entre dos tallas, elegí el más grande.</li>
            </ol>

            <h2 class="mt-8 text-xl font-black">Calzados — tallas EU / USA</h2>
            <div class="mt-3 overflow-hidden rounded-2xl border border-stone-200 bg-ivory shadow-sm">
                <table class="w-full text-sm">
                    <thead class="bg-bone text-left text-xs uppercase tracking-wide text-stone-400">
                        <tr>
                            <th class="px-4 py-3 text-center">Talla EU</th>
                            <th class="px-4 py-3 text-center">Talla USA (hombre)</th>
                            <th class="px-4 py-3 text-center">Largo del pie (cm)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in tabla.calzado" :key="r.eu" class="border-t border-stone-200 hover:bg-bone">
                            <td class="px-4 py-2.5 text-center font-bold">{{ r.eu }}</td>
                            <td class="px-4 py-2.5 text-center">{{ r.us }}</td>
                            <td class="px-4 py-2.5 text-center text-stone-600">{{ r.cm }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-8 rounded-2xl border border-stone-200 bg-ivory p-6 text-sm shadow-sm">
                <p class="font-medium text-stone-600">¿Todavía no estás seguro? Mandanos la medida de tu pie o tu talla habitual y te lo confirmamos.</p>
                <a :href="consultar()" target="_blank" rel="noopener" class="mt-3 inline-block rounded-full bg-ink px-6 py-2.5 font-bold text-ivory transition hover:bg-verde-dark">
                    Consultar por WhatsApp
                </a>
            </div>
        </div>
    </StoreLayout>
</template>