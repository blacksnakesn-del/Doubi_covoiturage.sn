<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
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
    available_seats: number;
    driver: {
        name: string;
        trip_reviews_avg_rating: number | null;
        trip_reviews_count: number;
    };
};

defineProps<{
    trips: {
        data: Trip[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: {
        origin?: string;
        destination?: string;
        date?: string;
        seats?: number;
    };
}>();
</script>

<template>
    <Head title="Rechercher un trajet" />

    <main class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-6">
        <header>
            <h1 class="text-2xl font-semibold">Trouver un covoiturage</h1>
            <p class="text-sm text-muted-foreground">
                Recherchez un trajet sans créer de compte.
            </p>
        </header>

        <Form
            action="/trips"
            method="get"
            v-slot="{ errors, processing }"
            class="grid gap-4 rounded-xl border p-4 md:grid-cols-4"
        >
            <div class="grid gap-2">
                <Label for="origin">Départ</Label>
                <Input
                    id="origin"
                    name="origin"
                    :default-value="filters.origin"
                />
                <InputError :message="errors.origin" />
            </div>
            <div class="grid gap-2">
                <Label for="destination">Destination</Label>
                <Input
                    id="destination"
                    name="destination"
                    :default-value="filters.destination"
                />
                <InputError :message="errors.destination" />
            </div>
            <div class="grid gap-2">
                <Label for="date">Date</Label>
                <Input
                    id="date"
                    type="date"
                    name="date"
                    :default-value="filters.date"
                />
                <InputError :message="errors.date" />
            </div>
            <div class="grid gap-2">
                <Label for="seats">Places</Label>
                <Input
                    id="seats"
                    type="number"
                    name="seats"
                    min="1"
                    max="9"
                    :default-value="filters.seats"
                />
                <InputError :message="errors.seats" />
            </div>
            <Button type="submit" class="md:col-span-4" :disabled="processing">
                Rechercher
            </Button>
        </Form>

        <section class="grid gap-4">
            <article
                v-for="trip in trips.data"
                :key="trip.id"
                class="rounded-xl border p-5"
            >
                <div
                    class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
                >
                    <div>
                        <h2 class="font-medium">
                            {{ trip.origin }} → {{ trip.destination }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{
                                new Date(trip.departure_at).toLocaleString(
                                    'fr-FR',
                                )
                            }}
                            · {{ trip.available_seats }} place(s) disponible(s)
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ trip.driver.name }} ·
                            <template v-if="trip.driver.trip_reviews_count > 0">
                                {{
                                    Number(
                                        trip.driver.trip_reviews_avg_rating,
                                    ).toFixed(1)
                                }}/5 ({{ trip.driver.trip_reviews_count }} avis)
                            </template>
                            <template v-else>Aucun avis</template>
                        </p>
                    </div>
                    <div class="flex items-center gap-4">
                        <strong>{{ trip.price }} FCFA</strong>
                        <Link
                            :href="`/trips/${trip.id}`"
                            class="rounded-md border px-4 py-2 text-sm font-medium"
                        >
                            Voir le trajet
                        </Link>
                    </div>
                </div>
            </article>

            <p
                v-if="trips.data.length === 0"
                class="rounded-xl border p-6 text-center text-muted-foreground"
            >
                Aucun trajet ne correspond à votre recherche.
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
