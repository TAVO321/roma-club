<script setup>
import StoreLayout from '../../Layouts/StoreLayout.vue';
import { waLink } from '../../composables/useWhatsApp';
import { useFestivity } from '../../composables/useFestivity.js';

const { active } = useFestivity();

const tabla = {
    calzado: [
        { cm: 21.5, us: '3½', eu: '35½' },
        { cm: 22.0, us: '4', eu: '36' },
        { cm: 22.5, us: '4½', eu: '36½' },
        { cm: 23.0, us: '5', eu: '37½' },
        { cm: 23.5, us: '5½', eu: '38' },
        { cm: 24.0, us: '6', eu: '38½' },
        { cm: 24.5, us: '6½', eu: '39' },
        { cm: 25.0, us: '7', eu: '40' },
        { cm: 25.5, us: '7½', eu: '40½' },
        { cm: 26.0, us: '8', eu: '41' },
        { cm: 26.5, us: '8½', eu: '42' },
        { cm: 27.0, us: '9', eu: '42½' },
        { cm: 27.5, us: '9½', eu: '43' },
        { cm: 28.0, us: '10', eu: '44' },
        { cm: 28.5, us: '10½', eu: '44½' },
        { cm: 29.0, us: '11', eu: '45' },
        { cm: 29.5, us: '11½', eu: '45½' },
        { cm: 30.0, us: '12', eu: '46' },
        { cm: 30.5, us: '12½', eu: '47' },
        { cm: 31.0, us: '13', eu: '47½' },
        { cm: 31.5, us: '13½', eu: '48' },
        { cm: 32.0, us: '14', eu: '48½' },
        { cm: 32.5, us: '14½', eu: '49' },
        { cm: 33.0, us: '15', eu: '49½' },
        { cm: 33.5, us: '15½', eu: '50' },
        { cm: 34.0, us: '16', eu: '50½' },
    ],
};

function consultar() {
    return waLink(`Hola! Necesito ayuda para elegir mi talla en ROM'A CLUB.`);
}
</script>

<template>
    <StoreLayout>
        <div class="min-h-screen" :class="{ 'hween-difuso': active }">
        <div class="mx-auto max-w-4xl px-4 py-10">
            <p class="text-xs font-bold uppercase tracking-widest text-stone-400">Antes de comprar</p>
            <h1 class="text-4xl font-black tracking-tight" :class="{ 'text-ivory': active }">
                Guía de tallas
            </h1>
            <p class="mt-2" :class="active ? 'text-stone-300' : 'text-stone-500'">Así elegís bien tu talla antes de apartar o encargar.</p>

            <ol class="mt-6 space-y-2 rounded-2xl border border-stone-200 bg-ivory p-6 text-sm font-medium text-stone-600 shadow-sm">
                <li><b class="text-ink">1.</b> Apoyá tu pie descalzo contra una pared.</li>
                <li><b class="text-ink">2.</b> Marcá el punto más alejado (la punta del dedo mayor).</li>
                <li><b class="text-ink">3.</b> Medí esa distancia en centímetros con una regla.</li>
                <li><b class="text-ink">4.</b> Compará el resultado con la tabla de abajo.</li>
                <li><b class="text-ink">5.</b> Si tu medida cae entre dos tallas, elegí el más grande.</li>
            </ol>

            <h2 class="mt-8 text-xl font-black">Calzados — equivalencias</h2>
            <div class="mt-3 overflow-x-auto rounded-2xl border border-stone-200 bg-ivory shadow-sm">
                <table class="w-full text-sm">
                    <thead class="bg-bone text-left text-xs uppercase tracking-wide text-stone-400">
                        <tr>
                            <th class="px-4 py-3 text-center">Largo del pie (cm)</th>
                            <th class="px-4 py-3 text-center">Talla USA</th>
                            <th class="px-4 py-3 text-center">Talla EU</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(r, idx) in tabla.calzado" :key="idx" class="border-t border-stone-200 hover:bg-bone">
                            <td class="px-4 py-2.5 text-center text-stone-600">{{ r.cm }}</td>
                            <td class="px-4 py-2.5 text-center">{{ r.us }}</td>
                            <td class="px-4 py-2.5 text-center font-bold">{{ r.eu }}</td>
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
        </div>
    </StoreLayout>
</template>