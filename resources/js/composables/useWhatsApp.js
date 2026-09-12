import { usePage } from '@inertiajs/vue3';

export function waLink(message = '', destination = '') {
    const store = usePage().props.whatsapp?.number ?? '';
    const number = destination || store;
    const base = `https://wa.me/${number}`;
    return message ? `${base}?text=${encodeURIComponent(message)}` : base;
}

export function shareLink(message = '') {
    return `https://wa.me/?text=${encodeURIComponent(message)}`;
}