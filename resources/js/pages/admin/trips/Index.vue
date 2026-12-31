<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Trip = {
    id: number;
    origin: string;
    destination: string;
    departure_at: string;
    price: number;
    total_seats: number;
    available_seats: number;
    status: string;
    pending_reservations_count: number;
    confirmed_reservations_count: number;
    driver: { id: number; name: string };
};

defineProps<{
    trips: {
        data: Trip[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: { search?: string; status?: string };
    statuses: Array<{ value: string; label: string }>;
}>();

const cancellingTripId = ref<number | null>(null);
const cancelError = ref<string | null>(null);

function cancelTrip(trip: Trip): void {
    if (
        !window.confirm(
            `Annuler le trajet ${trip.origin} → ${trip.destination} et ses réservations en attente ou confirmées ?`,
        )
    ) {
        return;
    }

    cancellingTripId.value = trip.id;
    cancelError.value = null;
    router.post(
        `/admin/trips/${trip.id}/cancel`,
        {},
        {
            onError: (errors) => {
                cancelError.value = errors.trip ?? null;
            },
            onFinish: () => {
                cancellingTripId.value = null;
            },
        },
    );
}

function canCancel(trip: Trip): boolean {
    return (
        ['published', 'full'].includes(trip.status) &&
        new Date(trip.departure_at).getTime() > Date.now()
    );
}

const statusLabels: Record<string, string> = {
    draft: 'Brouillon',
    published: 'Publié',
    full: 'Complet',
    cancelled: 'Annulé',
    completed: 'Terminé',
};
</script>

<template>
    <Head title="Modération des trajets" />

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
                    Modération des trajets
                </h1>
                <p class="text-sm text-muted-foreground">
                    Recherchez les trajets et annulez ceux qui ne sont pas
                    conformes.
                </p>
            </div>
            <span class="text-sm text-muted-foreground">
                {{ trips.data.length }} trajet(s) sur cette page
            </span>
        </header>

        <Form
            action="/admin/trips"
            method="get"
            class="grid gap-4 rounded-xl border p-4 sm:grid-cols-[1fr_auto_auto]"
        >
            <div class="grid gap-2">
                <Label for="search">Recherche</Label>
                <Input
                    id="search"
                    name="search"
                    :default-value="filters.search"
                    placeholder="Ville ou nom du conducteur"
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

        <InputError :message="cancelError ?? undefined" />

        <section class="grid gap-4">
            <article
                v-for="trip in trips.data"
                :key="trip.id"
                class="grid gap-4 rounded-xl border p-5 md:grid-cols-[1fr_auto]"
            >
                <div class="grid gap-2">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="font-medium">
                            {{ trip.origin }} → {{ trip.destination }}
                        </h2>
                        <span class="rounded-full border px-2 py-1 text-xs">
                            {{ statusLabels[trip.status] ?? trip.status }}
                        </span>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Conducteur : {{ trip.driver.name }} ·
                        {{
                            new Date(trip.departure_at).toLocaleString('fr-FR')
                        }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ trip.available_seats }}/{{ trip.total_seats }}
                        place(s) restante(s) · {{ trip.price }} FCFA par place
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ trip.pending_reservations_count }} demande(s) en
                        attente · {{ trip.confirmed_reservations_count }}
                        réservation(s) confirmée(s)
                    </p>
                </div>
                <Button
                    v-if="canCancel(trip)"
                    type="button"
                    variant="destructive"
                    :disabled="cancellingTripId === trip.id"
                    @click="cancelTrip(trip)"
                >
                    {{
                        cancellingTripId === trip.id
                            ? 'Annulation…'
                            : 'Annuler le trajet'
                    }}
                </Button>
            </article>

            <p
                v-if="trips.data.length === 0"
                class="rounded-xl border p-6 text-center text-muted-foreground"
            >
                Aucun trajet ne correspond aux filtres.
            </p>
        </section>

        <nav v-if="trips.links.length > 3" class="flex flex-wrap gap-2">
            <Link
                v-for="link in trips.links"
                :key="link.label"
                :href="link.url || '#'"
                class="rounded-md border px-3 py-1 text-sm"
                :class="{ 'bg-primary text-primary-foreground': link.active }"
                v-html="link.label"
            />
        </nav>
    </main>
</template>
