<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Reservation = {
    id: number;
    passenger_name: string;
    passenger_phone: string;
    passenger_email: string | null;
    seats: number;
    total_amount: number;
    status: string;
    created_at: string;
    trip: {
        origin: string;
        destination: string;
        departure_at: string;
        driver: { name: string };
    };
};

defineProps<{
    reservations: {
        data: Reservation[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        total: number;
    };
    filters: { search?: string; status?: string };
    statuses: Array<{ value: string; label: string }>;
}>();
</script>

<template>
    <Head title="Gestion des réservations" />

    <main class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <Link
                    href="/dashboard/admin"
                    class="text-sm text-muted-foreground underline"
                >
                    Retour au tableau de bord
                </Link>
                <h1 class="mt-2 text-2xl font-semibold">
                    Gestion des réservations
                </h1>
                <p class="text-sm text-muted-foreground">
                    Consultez les réservations et filtrez par statut ou par
                    passager, trajet et conducteur.
                </p>
            </div>
            <span class="text-sm text-muted-foreground">
                {{ reservations.total }} réservation(s)
            </span>
        </header>

        <Form
            action="/admin/reservations"
            method="get"
            class="grid gap-4 rounded-xl border p-4 sm:grid-cols-[1fr_auto_auto]"
        >
            <div class="grid gap-2">
                <Label for="search">Recherche</Label>
                <Input
                    id="search"
                    name="search"
                    :default-value="filters.search"
                    placeholder="Passager, téléphone, ville ou conducteur"
                />
            </div>
            <div class="grid gap-2">
                <Label for="status">Statut</Label>
                <select
                    id="status"
                    name="status"
                    :value="filters.status ?? ''"
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">Tous les statuts</option>
                    <option
                        v-for="status in statuses"
                        :key="status.value"
                        :value="status.value"
                    >
                        {{ status.label }}
                    </option>
                </select>
            </div>
            <Button type="submit" class="self-end">Filtrer</Button>
        </Form>

        <section class="grid gap-4">
            <article
                v-for="reservation in reservations.data"
                :key="reservation.id"
                class="grid gap-4 rounded-xl border p-5 md:grid-cols-[1fr_auto]"
            >
                <div class="grid gap-2">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="font-medium">
                            {{ reservation.passenger_name }}
                        </h2>
                        <span class="rounded-full border px-2 py-1 text-xs">
                            {{
                                statuses.find(
                                    (status) =>
                                        status.value === reservation.status,
                                )?.label ?? reservation.status
                            }}
                        </span>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {{ reservation.passenger_phone }}
                        <span v-if="reservation.passenger_email">
                            · {{ reservation.passenger_email }}
                        </span>
                    </p>
                    <p>
                        {{ reservation.trip.origin }} →
                        {{ reservation.trip.destination }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        Conducteur : {{ reservation.trip.driver.name }} · Départ
                        :
                        {{
                            new Date(
                                reservation.trip.departure_at,
                            ).toLocaleString('fr-FR')
                        }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ reservation.seats }} place(s) ·
                        {{ reservation.total_amount }} FCFA
                    </p>
                </div>
            </article>

            <p
                v-if="reservations.data.length === 0"
                class="rounded-xl border p-6 text-center text-muted-foreground"
            >
                Aucune réservation ne correspond à ces filtres.
            </p>
        </section>

        <nav v-if="reservations.links.length > 3" class="flex flex-wrap gap-2">
            <Link
                v-for="link in reservations.links"
                :key="link.label"
                :href="link.url || '#'"
                class="rounded-md border px-3 py-1 text-sm"
                :class="{ 'bg-primary text-primary-foreground': link.active }"
                v-html="link.label"
            />
        </nav>
    </main>
</template>
