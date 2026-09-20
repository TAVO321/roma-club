import { ref, watch } from 'vue';

export function useCountrySelector(props) {
    const COUNTRIES = Array.isArray(props.countries) ? props.countries : [];
    const storageCode = typeof window !== 'undefined' ? localStorage.getItem('roma_country_code') : null;
    const initialCode = storageCode
        ?? COUNTRIES.find((c) => c.code === props.defaultCountryCode)?.code
        ?? COUNTRIES[0]?.code
        ?? '';
    const country = ref(initialCode);

    function rememberCountry(code) {
        if (typeof window !== 'undefined' && code) {
            localStorage.setItem('roma_country_code', code);
        }
    }

    function parseRememberedPhone(fullNumber) {
        const normalized = (fullNumber ?? '').toString().trim();
        if (!normalized) {
            return { countryCode: '', phoneNumber: '' };
        }

        for (const c of COUNTRIES) {
            if (normalized.startsWith(c.code)) {
                return { countryCode: c.code, phoneNumber: normalized.slice(c.code.length) };
            }
        }

        return { countryCode: '', phoneNumber: normalized };
    }

    watch(country, (value) => rememberCountry(value));

    return {
        COUNTRIES,
        country,
        initialCode,
        rememberCountry,
        parseRememberedPhone,
    };
}
