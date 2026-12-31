<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard } from '@/routes';

defineProps<{
    stats: {
        active_drivers: number;
        active_companies: number;
        pending_accounts: number;
        upcoming_trips: number;
        pending_reservations: number;
        total_reservations: number;
    };
}>();

const cards = [
    { key: 'active_drivers', label: 'Conducteurs actifs' },
    { key: 'active_companies', label: 'Entreprises actives' },
    { key: 'pending_accounts', label: 'Comptes à valider' },
    { key: 'upcoming_trips', label: 'Trajets à venir' },
    { key: 'pending_reservations', label: 'Demandes en attente' },
    { key: 'total_reservations', label: 'Réservations au total' },
] as const;

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Administration',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Tableau de bord administrateur" />

    <main class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">
                    Tableau de bord administrateur
                </h1>
                <p class="text-sm text-muted-foreground">
                    Vue d’ensemble de l’activité DOUBI.
                </p>
            </div>
            <Link
                href="/admin/accounts"
                class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
            >
                Examiner les comptes en attente
                <span class="ml-1">({{ stats.pending_accounts }})</span>
            </Link>
            <Link
                href="/admin/trips"
                class="rounded-md border px-4 py-2 text-sm font-medium"
            >
                Modérer les trajets
            </Link>
            <Link
                href="/admin/reservations"
                class="rounded-md border px-4 py-2 text-sm font-medium"
            >
                Consulter les réservations
            </Link>
        </header>

        <section
            aria-label="Indicateurs de la plateforme"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <article
                v-for="card in cards"
                :key="card.key"
                class="grid gap-2 rounded-xl border p-5"
            >
                <h2 class="text-sm text-muted-foreground">
                    {{ card.label }}
                </h2>
                <p class="text-3xl font-semibold" aria-live="polite">
                    {{ stats[card.key] }}
                </p>
            </article>
        </section>
    </main>
</template>
