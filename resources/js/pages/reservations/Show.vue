<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted } from 'vue';

type ReservationStatus =
    | 'pending'
    | 'confirmed'
    | 'refused'
    | 'cancelled'
    | 'completed';

const props = defineProps<{
    reservation: {
        status: ReservationStatus;
        seats: number;
        total_amount: number;
        trip: {
            origin: string;
            destination: string;
            departure_at: string;
        };
    };
}>();

const statusLabels: Record<ReservationStatus, string> = {
    pending: 'En attente de réponse du conducteur',
    confirmed: 'Réservation acceptée',
    refused: 'Demande refusée',
    cancelled: 'Réservation annulée',
    completed: 'Trajet terminé',
};

let refreshInterval: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    refreshInterval = setInterval(() => {
        if (props.reservation.status === 'pending') {
            router.reload({ only: ['reservation'] });
        }
    }, 15000);
});

onUnmounted(() => {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
});
</script>

<template>
    <Head title="Suivi de réservation" />

    <main
        class="mx-auto flex min-h-svh w-full max-w-xl flex-col justify-center gap-6 p-6"
    >
        <header class="text-center">
            <p class="text-sm font-medium text-muted-foreground">
                DOUBI Covoiturage
            </p>
            <h1 class="mt-2 text-2xl font-semibold">Suivi de votre demande</h1>
        </header>

        <section class="grid gap-5 rounded-xl border p-6">
            <div class="rounded-md bg-muted p-4 text-center">
                <p class="font-medium">
                    {{ statusLabels[reservation.status] }}
                </p>
                <p
                    v-if="reservation.status === 'pending'"
                    class="mt-1 text-sm text-muted-foreground"
                >
                    Gardez cette page pour consulter la réponse du conducteur.
                </p>
            </div>

            <dl class="grid gap-4">
                <div>
                    <dt class="text-sm text-muted-foreground">Trajet</dt>
                    <dd>
                        {{ reservation.trip.origin }} →
                        {{ reservation.trip.destination }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Départ</dt>
                    <dd>
                        {{
                            new Date(
                                reservation.trip.departure_at,
                            ).toLocaleString('fr-FR')
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">
                        Places demandées
                    </dt>
                    <dd>{{ reservation.seats }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">
                        Montant estimé
                    </dt>
                    <dd>{{ reservation.total_amount }} FCFA</dd>
                </div>
            </dl>
        </section>

        <p class="text-center text-sm text-muted-foreground">
            Ce lien est personnel. Conservez-le pour retrouver le statut de
            votre demande.
        </p>
        <Link href="/trips" class="text-center text-sm font-medium underline">
            Rechercher un autre trajet
        </Link>
    </main>
</template>
