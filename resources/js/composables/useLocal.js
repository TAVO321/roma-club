import { onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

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
    const page = usePage();
    const isUser = () => Boolean(page.props.auth?.user);

    const favorites = isUser()
        ? ref(Array.isArray(page.props.favorites) ? page.props.favorites : [])
        : useLocalStorage('roma_favorites', []);

    function isFav(id) {
        return favorites.value.includes(id);
    }

    async function toggleFav(id) {
        if (!isUser()) {
            const list = favorites.value;
            const idx = list.indexOf(id);
            if (idx >= 0) {
                list.splice(idx, 1);
            } else {
                favorites.value = [...list, id];
            }
            return;
        }

        const idx = favorites.value.indexOf(id);
        const next = idx >= 0
            ? favorites.value.filter(i => i !== id)
            : [...favorites.value, id];
        const before = favorites.value;
        favorites.value = next;

        try {
            const res = await fetch(route('favorites.toggle', id), { method: 'POST' });
            if (!res.ok) favorites.value = before;
        } catch {
            favorites.value = before;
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