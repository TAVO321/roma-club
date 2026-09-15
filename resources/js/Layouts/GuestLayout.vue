<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-bone pt-6 sm:justify-center sm:pt-0"
    >
        <div>
            <Link href="/">
                <img src="/logo/roma-club.jpg" alt="ROM'A CLUB" class="h-20 w-20 rounded-2xl object-cover" />
            </Link>
        </div>

        <Link href="/" class="mt-3 text-sm font-semibold text-verde hover:text-verde-dark">
            ← Volver a la tienda
        </Link>

        <div
            class="mt-6 w-full overflow-hidden bg-ivory px-6 py-4 shadow-sm sm:max-w-md sm:rounded-2xl sm:shadow-md"
        >
            <slot />
        </div>
    </div>
</template>
