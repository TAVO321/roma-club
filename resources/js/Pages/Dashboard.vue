<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Inicio" />

    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-xl font-semibold leading-tight text-gray-800"
            >
                Inicio
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div
                    class="overflow-hidden bg-ivory shadow-sm sm:rounded-lg"
                >
                    <div class="p-6 text-gray-900">
                        ¡Has iniciado sesión!
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>