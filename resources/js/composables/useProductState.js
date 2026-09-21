import { computed, toValue } from 'vue';

export function useProductState(product, state = 'available') {
    const productRef = computed(() => toValue(product));
    const stateRef = computed(() => toValue(state));

    const unavailable = computed(() => stateRef.value !== 'available');
    const isReserved = computed(() => stateRef.value === 'reserved');
    const isSoldOut = computed(() => stateRef.value === 'soldout');
    const stateLabel = computed(() => (isReserved.value ? 'Apartado' : 'Agotado'));

    const hasDiscount = computed(() => {
        const price = Number(productRef.value?.price ?? 0);
        const compare = Number(productRef.value?.compare_at_price ?? 0);

        return compare > price && compare > 0;
    });

    const discountPercent = computed(() => {
        if (!hasDiscount.value) {
            return 0;
        }

        const price = Number(productRef.value.price);
        const compare = Number(productRef.value.compare_at_price);

        return Math.round((1 - price / compare) * 100);
    });

    return {
        unavailable,
        isReserved,
        isSoldOut,
        stateLabel,
        hasDiscount,
        discountPercent,
    };
}
