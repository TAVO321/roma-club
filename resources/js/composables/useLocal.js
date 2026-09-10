import { onMounted, ref, watch } from 'vue';

export function useLocalStorage(key, initial) {
    const value = ref(initial);
    const loaded = ref(false);

    onMounted(() => {
        try {
            const raw = localStorage.getItem(key);
            if (raw) value.value = JSON.parse(raw);
        } catch {
            /* ignore */
        }
        loaded.value = true;
    });

    watch(value, v => {
        if (!loaded.value) return;
        try {
            localStorage.setItem(key, JSON.stringify(v));
        } catch {
            /* ignore */
        }
    }, { deep: true });

    return value;
}

export function useFavorites() {
    const favorites = useLocalStorage('roma_favorites', []);

    function isFav(id) {
        return favorites.value.includes(id);
    }

    function toggleFav(id) {
        const list = favorites.value;
        const idx = list.indexOf(id);
        if (idx >= 0) {
            list.splice(idx, 1);
        } else {
            favorites.value = [...list, id];
        }
    }

    return { favorites, isFav, toggleFav };
}

export function useRecentView() {
    const recent = useLocalStorage('roma_recent', []);

    function addRecentlyViewed(id) {
        if (!id) return;
        recent.value = [id, ...recent.value.filter(i => i !== id)].slice(0, 12);
    }

    return { recent, addRecentlyViewed };
}

export function addRecentlyViewed(id) {
    if (!id) return;
    try {
        const raw = localStorage.getItem('roma_recent');
        const list = raw ? JSON.parse(raw) : [];
        const next = [id, ...list.filter(i => i !== id)].slice(0, 12);
        localStorage.setItem('roma_recent', JSON.stringify(next));
    } catch {
        /* ignore */
    }
}