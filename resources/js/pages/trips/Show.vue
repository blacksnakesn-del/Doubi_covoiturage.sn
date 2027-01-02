<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

type Trip = {
    id: number;
    origin: string;
    destination: string;
    departure_at: string;
    price: number;
    available_seats: number;
    notes: string | null;
    driver: {
        name: string;
        trip_reviews_avg_rating: number | null;
        trip_reviews_count: number;
    };
};

defineProps<{
    trip: Trip;
}>();
</script>

<template>
    <Head title="Détail du trajet" />

    <main
        class="mx-auto grid w-full max-w-4xl gap-6 p-6 md:grid-cols-[1fr_320px]"
    >
        <section class="rounded-xl border p-6">
            <h1 class="text-2xl font-semibold">
                {{ trip.origin }} → {{ trip.destination }}
            </h1>
            <dl class="mt-6 grid gap-4">
                <div>
                    <dt class="text-sm text-muted-foreground">Départ</dt>
                    <dd>
                        {{
                            new Date(trip.departure_at).toLocaleString('fr-FR')
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">
                        Prix par place
                    </dt>
                    <dd>{{ trip.price }} FCFA</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">
                        Places disponibles
                    </dt>
                    <dd>{{ trip.available_seats }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Conducteur</dt>
                    <dd>{{ trip.driver.name }}</dd>
                    <dd v-if="trip.driver.trip_reviews_count > 0">
                        Note moyenne :
                        {{
                            Number(trip.driver.trip_reviews_avg_rating).toFixed(
                                1,
                            )
                        }}/5 ({{ trip.driver.trip_reviews_count }} avis)
                    </dd>
                    <dd v-else>Aucun avis pour le moment.</dd>
                </div>
                <div v-if="trip.notes">
                    <dt class="text-sm text-muted-foreground">Informations</dt>
                    <dd>{{ trip.notes }}</dd>
                </div>
            </dl>
        </section>

        <aside class="h-fit rounded-xl border p-6">
            <h2 class="mb-4 font-medium">Demander une réservation</h2>
            <Form
                :action="`/trips/${trip.id}/reserve`"
                method="post"
                v-slot="{ errors, processing }"
                class="grid gap-4"
            >
                <div class="grid gap-2">
                    <Label for="passenger_name">Nom complet</Label>
                    <Input id="passenger_name" name="passenger_name" required />
                    <InputError :message="errors.passenger_name" />
                </div>
                <div class="grid gap-2">
                    <Label for="passenger_phone">Téléphone</Label>
                    <Input
                        id="passenger_phone"
                        type="tel"
                        name="passenger_phone"
                        required
                    />
                    <InputError :message="errors.passenger_phone" />
                </div>
                <div class="grid gap-2">
                    <Label for="passenger_email">Email facultatif</Label>
                    <Input
                        id="passenger_email"
                        type="email"
                        name="passenger_email"
                    />
                    <InputError :message="errors.passenger_email" />
                </div>
                <div class="grid gap-2">
                    <Label for="seats">Nombre de places</Label>
                    <Input
                        id="seats"
                        type="number"
                        name="seats"
                        required
                        min="1"
                        :max="trip.available_seats"
                    />
                    <InputError :message="errors.seats" />
                </div>
                <Button type="submit" :disabled="processing">
                    <Spinner v-if="processing" />
                    Envoyer la demande
                </Button>
            </Form>
        </aside>
    </main>
</template>
