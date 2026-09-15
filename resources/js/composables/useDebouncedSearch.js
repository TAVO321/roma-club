import { onBeforeUnmount, ref, watch } from 'vue';

/**
 * Search ref with 350ms debounce + cleanup on unmount.
 * Usage: const { search } = useDebouncedSearch(initial, () => router.get(...));
 */
export function useDebouncedSearch(initial = '', apply, delay = 350) {
    const search = ref(initial);
    let timeout = null;

    watch(search, () => {
        clearTimeout(timeout);
        timeout = setTimeout(apply, delay);
    });

    function cancel() {
        clearTimeout(timeout);
    }

    onBeforeUnmount(() => cancel());

    return { search, cancel };
}
