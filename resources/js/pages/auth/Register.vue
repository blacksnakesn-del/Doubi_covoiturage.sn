<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineOptions({
    layout: {
        title: 'Inscription',
        description: 'Choisissez le type de compte professionnel',
    },
});
</script>

<template>
    <Head title="Inscription" />
    <div class="grid gap-3">
        <Link
            href="/register/driver"
            class="rounded-md border px-4 py-3 text-center text-sm font-medium"
        >
            Conducteur individuel
        </Link>
        <Link
            href="/register/company"
            class="rounded-md border px-4 py-3 text-center text-sm font-medium"
        >
            Entreprise de covoiturage
        </Link>
    </div>
</template>
