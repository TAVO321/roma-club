<script setup>
import InputError from './InputError.vue';
import InputLabel from './InputLabel.vue';

const props = defineProps({
    countries: {
        type: Array,
        default: () => [],
    },
    countryCode: {
        type: String,
        default: '',
    },
    phoneNumber: {
        type: String,
        default: '',
    },
    countryCodeError: {
        type: String,
        default: '',
    },
    phoneNumberError: {
        type: String,
        default: '',
    },
    required: {
        type: Boolean,
        default: false,
    },
    autofocus: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:countryCode', 'update:phoneNumber']);

const COUNTRIES = Array.isArray(props.countries) ? props.countries : [];
</script>

<template>
    <div class="flex flex-col gap-3 sm:flex-row sm:gap-3">
        <label class="w-full sm:w-48">
            <InputLabel for="country_code" value="País" />
            <select
                id="country_code"
                :value="countryCode"
                :required="required"
                class="mt-1 block w-full rounded-xl border-stone-300 bg-ivory text-stone-900 focus:border-verde focus:ring-verde"
                @change="$emit('update:countryCode', $event.target.value)"
            >
                <option v-for="c in COUNTRIES" :key="c.code" :value="c.code">
                    {{ c.name }} ({{ c.code }})
                </option>
            </select>
            <InputError class="mt-2" :message="countryCodeError" />
        </label>
        <label class="flex-1">
            <InputLabel for="phone_number" value="Número" />
            <input
                id="phone_number"
                type="tel"
                inputmode="tel"
                :value="phoneNumber"
                :required="required"
                :autofocus="autofocus"
                autocomplete="tel"
                placeholder="Sin código de país"
                class="mt-1 block w-full rounded-xl border-stone-300 bg-ivory text-stone-900 focus:border-verde focus:ring-verde"
                @input="$emit('update:phoneNumber', $event.target.value)"
            />
            <InputError class="mt-2" :message="phoneNumberError" />
        </label>
    </div>
</template>
