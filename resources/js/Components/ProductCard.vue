<script setup>
import { Link } from '@inertiajs/vue3';
import { useMoney } from '../composables/useMoney.js';

const props = defineProps({
    product: { type: Object, required: true },
    showFav: { type: Boolean, default: false },
    isFav: { type: Boolean, default: false },
    badges: { type: String, default: 'none' },
    tone: { type: String, default: 'ivory' },
});

const { money } = useMoney();

const emit = defineEmits(['toggleFav']);
</script>

<template>
    <Link :href="route('products.show', product.slug)"
          class="group relative overflow-hidden rounded-xl border border-stone-200 transition hover:-translate-y-1 hover:shadow-xl"
          :class="tone === 'bone' ? 'bg-bone' : 'bg-ivory'">
        <div class="overflow-hidden" :class="tone === 'bone' ? 'bg-ivory' : 'bg-bone'">
            <img :src="product.image" :alt="product.name" class="aspect-square w-full object-cover transition duration-300 group-hover:scale-105" />
        </div>
        <div class="p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">{{ product.brand }}</p>
            <p class="mt-0.5 truncate font-bold">{{ product.name }}</p>
            <div class="mt-1 flex items-center gap-2">
                <p class="text-sm font-black text-stone-900">{{ money(product.price) }}</p>
                <p v-if="product.compare_at_price" class="text-xs text-stone-400 line-through">{{ money(product.compare_at_price) }}</p>
            </div>
        </div>
        <div class="absolute left-3 top-3 flex flex-col gap-1.5">
            <span v-if="badges !== 'none' && product.compare_at_price" class="w-max rounded-full bg-bordeaux px-2 py-0.5 text-[10px] font-bold text-ivory">Oferta</span>
            <span v-if="badges !== 'none' && product.stock_total > 0 && product.stock_total <= 5" class="w-max rounded-full bg-amber-500 px-2 py-0.5 text-[10px] font-bold text-ink">
                {{ badges === 'detailed' ? `¡Últimas ${product.stock_total}!` : '¡Últimas!' }}
            </span>
            <span v-if="badges === 'detailed' && product.stock_total <= 0" class="w-max rounded-full bg-ink/80 px-2 py-0.5 text-[10px] font-bold text-ivory">Sin stock</span>
            <span v-if="badges !== 'none' && product.gender" class="w-max rounded-full bg-stone-700 px-2 py-0.5 text-[10px] font-bold text-ivory capitalize">{{ product.gender }}</span>
            <span v-if="badges !== 'none' && product.color" class="w-max rounded-full bg-stone-500 px-2 py-0.5 text-[10px] font-bold text-ivory capitalize">{{ product.color }}</span>
        </div>
        <button v-if="showFav" @click.prevent="emit('toggleFav', product.id)"
                :class="isFav ? 'bg-ink text-ivory' : 'bg-ivory/90 text-stone-500 hover:text-ink'"
                class="absolute right-3 top-3 grid h-8 w-8 place-items-center rounded-full shadow"
                :title="isFav ? 'Quitar de favoritos' : 'Agregar a favoritos'">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" :fill="isFav ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.3 12.7l7.1 7.1a1 1 0 001.4 0l7.1-7.1a5 5 0 00-7.1-7.1l-.7.7-.7-.7a5 5 0 00-7.1 7.1z"/>
            </svg>
        </button>
    </Link>
</template>
