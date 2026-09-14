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

/**
 * Formatea líneas de pedido para WhatsApp: `- Zapatilla (Medida 40) x2 — 360 Bs`
 * `amountFn` recibe cada ítem y devuelve el monto de la línea ya formateado (opcional).
 */
export function formatCartLines(items, amountFn = null) {
    return (items || [])
        .map((i) => {
            const line = `- ${i.name || i.product_name}${i.size ? ` (Medida ${i.size})` : ''} x${i.qty}`;
            return amountFn ? `${line} — ${amountFn(i)}` : line;
        })
        .join('\n');
}