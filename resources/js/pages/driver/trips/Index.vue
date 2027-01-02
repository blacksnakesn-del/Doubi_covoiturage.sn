<script setup lang="ts">
import { Form, Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

type Trip = {
    id: number;
    origin: string;
    destination: string;
    departure_at: string;
    price: number;
    total_seats: number;
    available_seats: number;
    status: string;
    vehicle: {
        brand: string;
        model: string;
        registration: string;
    } | null;
};

defineProps<{
    trips: {
        data: Trip[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
}>();

const statusLabels: Record<string, string> = {
    draft: 'Brouillon',
    published: 'Publié',
    full: 'Complet',
    cancelled: 'Annulé',
    completed: 'Terminé',
};

const completionForm = useForm<{ trip?: string }>({});
const completingTripId = ref<number | null>(null);

function canCompleteTrip(trip: Trip): boolean {
    return (
        ['published', 'full'].includes(trip.status) &&
        new Date(trip.departure_at).getTime() <= Date.now()
    );
}

function confirmTripCompletion(): boolean {
    return window.confirm(
        'Confirmer que le trajet est terminé et que les passagers peuvent laisser un avis ?',
    );
}

function completeTrip(tripId: number): void {
    if (!confirmTripCompletion()) {
        return;
    }

    completingTripId.value = tripId;
    completionForm.post(`/driver/trips/${tripId}/complete`, {
        preserveScroll: true,
        onFinish: () => {
            if (!completionForm.hasErrors) {
                completingTripId.value = null;
            }
        },
    });
}
</script>

<template>
    <Head title="Mes trajets" />

    <main class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold">Mes trajets</h1>
                <p class="text-sm text-muted-foreground">
                    Publiez et gérez vos trajets de covoiturage.
                </p>
            </div>
            <Link
                href="/driver/trips/create"
                class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
            >
                Publier un trajet
            </Link>
        </header>

        <section class="grid gap-4">
            <article
                v-for="trip in trips.data"
                :key="trip.id"
                class="rounded-xl border p-5"
            >
                <div
                    class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between"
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
                            {{
                                new Date(trip.departure_at).toLocaleString(
                                    'fr-FR',
                                )
                            }}
                            · {{ trip.available_seats }}/{{ trip.total_seats }}
                            place(s) restante(s)
                        </p>
                        <p
                            v-if="trip.vehicle"
                            class="text-sm text-muted-foreground"
                        >
                            {{ trip.vehicle.brand }} {{ trip.vehicle.model }} ·
                            {{ trip.vehicle.registration }}
                        </p>
                        <strong>{{ trip.price }} FCFA par place</strong>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Link
                            v-if="['published', 'draft'].includes(trip.status)"
                            :href="`/driver/trips/${trip.id}/edit`"
                            class="rounded-md border px-3 py-2 text-sm"
                        >
                            Modifier
                        </Link>
                        <Form
                            v-if="['published', 'full'].includes(trip.status)"
                            :action="`/driver/trips/${trip.id}/cancel`"
                            method="post"
                            :options="{ preserveScroll: true }"
                        >
                            <Button type="submit" variant="outline">
                                Annuler
                            </Button>
                        </Form>
                        <form
                            v-if="canCompleteTrip(trip)"
                            class="grid gap-2"
                            @submit.prevent="completeTrip(trip.id)"
                        >
                            <InputError
                                v-if="completingTripId === trip.id"
                                :message="completionForm.errors.trip"
                            />
                            <Button
                                type="submit"
                                :disabled="completionForm.processing"
                            >
                                Terminer le trajet
                            </Button>
                        </form>
                    </div>
                </div>
            </article>

            <p
                v-if="trips.data.length === 0"
                class="rounded-xl border p-6 text-center text-muted-foreground"
            >
                Vous n’avez pas encore publié de trajet.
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
