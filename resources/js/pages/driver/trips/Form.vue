<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

type Vehicle = {
    id: number;
    brand: string;
    model: string;
    registration: string;
    seats: number;
};

type Trip = {
    id: number;
    vehicle_id: number | null;
    origin: string;
    destination: string;
    departure_at: string;
    price: number;
    total_seats: number;
    notes: string | null;
};

const props = defineProps<{
    trip: Trip | null;
    vehicles: Vehicle[];
}>();

const action = props.trip ? `/driver/trips/${props.trip.id}` : '/driver/trips';

const method = props.trip ? 'put' : 'post';

function localDateTime(value: string | undefined): string | undefined {
    if (!value) {
        return undefined;
    }

    const date = new Date(value);
    const pad = (part: number) => String(part).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}
</script>

<template>
    <Head :title="trip ? 'Modifier le trajet' : 'Publier un trajet'" />

    <main class="mx-auto w-full max-w-2xl p-6">
        <div class="mb-6">
            <Link href="/driver/trips" class="text-sm text-muted-foreground">
                ← Retour à mes trajets
            </Link>
            <h1 class="mt-3 text-2xl font-semibold">
                {{ trip ? 'Modifier le trajet' : 'Publier un trajet' }}
            </h1>
        </div>

        <div v-if="vehicles.length === 0" class="rounded-xl border p-6">
            <p class="font-medium">Aucun véhicule enregistré</p>
            <p class="mt-2 text-sm text-muted-foreground">
                Ajoutez les informations de votre véhicule avant de publier un
                trajet.
            </p>
        </div>

        <Form
            v-else
            :action="action"
            :method="method"
            v-slot="{ errors, processing }"
            class="grid gap-5 rounded-xl border p-6"
        >
            <div class="grid gap-2">
                <Label for="vehicle_id">Véhicule</Label>
                <select
                    id="vehicle_id"
                    name="vehicle_id"
                    required
                    class="h-10 rounded-md border bg-background px-3 text-sm"
                    :value="trip?.vehicle_id ?? ''"
                >
                    <option disabled value="">Choisir un véhicule</option>
                    <option
                        v-for="vehicle in vehicles"
                        :key="vehicle.id"
                        :value="vehicle.id"
                    >
                        {{ vehicle.brand }} {{ vehicle.model }} ·
                        {{ vehicle.registration }} ({{ vehicle.seats }} places)
                    </option>
                </select>
                <InputError :message="errors.vehicle_id" />
            </div>

            <div class="grid gap-2">
                <Label for="origin">Lieu de départ</Label>
                <Input
                    id="origin"
                    name="origin"
                    required
                    :default-value="trip?.origin"
                />
                <InputError :message="errors.origin" />
            </div>

            <div class="grid gap-2">
                <Label for="destination">Destination</Label>
                <Input
                    id="destination"
                    name="destination"
                    required
                    :default-value="trip?.destination"
                />
                <InputError :message="errors.destination" />
            </div>

            <div class="grid gap-2">
                <Label for="departure_at">Date et heure de départ</Label>
                <Input
                    id="departure_at"
                    type="datetime-local"
                    name="departure_at"
                    required
                    :default-value="localDateTime(trip?.departure_at)"
                />
                <InputError :message="errors.departure_at" />
            </div>

            <div class="grid gap-2">
                <Label for="price">Prix par place (FCFA)</Label>
                <Input
                    id="price"
                    type="number"
                    name="price"
                    required
                    min="1"
                    :default-value="trip?.price"
                />
                <InputError :message="errors.price" />
            </div>

            <div class="grid gap-2">
                <Label for="total_seats">Nombre de places proposées</Label>
                <Input
                    id="total_seats"
                    type="number"
                    name="total_seats"
                    required
                    min="1"
                    max="9"
                    :default-value="trip?.total_seats"
                />
                <InputError :message="errors.total_seats" />
            </div>

            <div class="grid gap-2">
                <Label for="notes"
                    >Informations complémentaires (facultatif)</Label
                >
                <textarea
                    id="notes"
                    name="notes"
                    rows="4"
                    maxlength="2000"
                    class="rounded-md border bg-background px-3 py-2 text-sm"
                    >{{ trip?.notes ?? '' }}</textarea>
                <InputError :message="errors.notes" />
            </div>

            <InputError :message="errors.trip" />

            <div class="flex flex-wrap gap-3">
                <Button type="submit" :disabled="processing">
                    <Spinner v-if="processing" />
                    {{ trip ? 'Enregistrer' : 'Publier le trajet' }}
                </Button>
                <Link
                    href="/driver/trips"
                    class="rounded-md border px-4 py-2 text-sm font-medium"
                >
                    Annuler
                </Link>
            </div>
        </Form>
    </main>
</template>
