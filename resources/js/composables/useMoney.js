import { usePage } from '@inertiajs/vue3';

const DEFAULT_CURRENCY = { code: 'BOB', symbol: 'Bs', locale: 'es-BO', decimal_places: 2 };

export function useMoney() {
    const currency = usePage().props.currency ?? DEFAULT_CURRENCY;
    const symbol = currency.symbol || DEFAULT_CURRENCY.symbol;
    const locale = currency.locale || DEFAULT_CURRENCY.locale;

    const money = (value) =>
        `${symbol} ${Number(value).toLocaleString(locale, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })}`;

    const moneyTrim = (value) => {
        const number = Number(value);

        return `${symbol} ${number.toLocaleString(locale, {
            minimumFractionDigits: Number.isInteger(number) ? 0 : 2,
            maximumFractionDigits: 2,
        })}`;
    };

    const moneyK = (value) =>
        `${symbol} ${Number(value).toLocaleString(locale, {
            maximumFractionDigits: 0,
        })}`;

    return { money, moneyTrim, moneyK };
}