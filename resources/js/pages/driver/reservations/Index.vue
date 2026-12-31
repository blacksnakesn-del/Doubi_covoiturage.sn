<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

type Reservation = {
    id: number;
    passenger_name: string;
    passenger_phone: string;
    passenger_email: string | null;
    seats: number;
    total_amount: number;
    status: string;
    trip: {
        origin: string;
        destination: string;
        departure_at: string;
        price: number;
    };
};

defineProps<{
    reservations: {
        data: Reservation[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
}>();

const statusLabels: Record<string, string> = {
    pending: 'En attente',
    confirmed: 'Acceptée',
    refused: 'Refusée',
    cancelled: 'Annulée',
    completed: 'Terminée',
};
</script>

<template>
    <Head title="Demandes de réservation" />

    <main class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-6">
        <header>
            <h1 class="text-2xl font-semibold">Demandes de réservation</h1>
            <p class="text-sm text-muted-foreground">
                Consultez les demandes reçues pour vos trajets et choisissez d’y
                répondre.
            </p>
        </header>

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
                                statusLabels[reservation.status] ??
                                reservation.status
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
                        {{ reservation.trip.destination }} ·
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

                <div
                    v-if="reservation.status === 'pending'"
                    class="flex flex-wrap items-start gap-2"
                >
                    <Form
                        :action="`/driver/reservations/${reservation.id}/accept`"
                        method="post"
                        v-slot="{ errors, processing }"
                    >
                        <InputError :message="errors.seats" />
                        <Button type="submit" :disabled="processing"
                            >Accepter</Button
                        >
                    </Form>
                    <Form
                        :action="`/driver/reservations/${reservation.id}/refuse`"
                        method="post"
                        v-slot="{ processing }"
                    >
                        <Button
                            type="submit"
                            variant="outline"
                            :disabled="processing"
                        >
                            Refuser
                        </Button>
                    </Form>
                </div>
            </article>

            <p
                v-if="reservations.data.length === 0"
                class="rounded-xl border p-6 text-center text-muted-foreground"
            >
                Vous n’avez reçu aucune demande de réservation.
            </p>
        </section>

        <nav v-if="reservations.links.length > 3" class="flex flex-wrap gap-2">
            <a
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
