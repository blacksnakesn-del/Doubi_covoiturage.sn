<script setup lang="ts">
import { Form, Head, Link, router, useForm } from '@inertiajs/vue3';
import { onMounted, onUnmounted } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

type ReservationStatus =
    | 'pending'
    | 'confirmed'
    | 'refused'
    | 'cancelled'
    | 'completed';

const props = defineProps<{
    reservation: {
        status: ReservationStatus;
        can_cancel: boolean;
        cancel_url: string | null;
        can_review: boolean;
        review_url: string | null;
        review: { rating: number; comment: string | null } | null;
        seats: number;
        total_amount: number;
        trip: {
            origin: string;
            destination: string;
            departure_at: string;
        };
    };
}>();

const cancellationForm = useForm<Record<string, string>>({});

function confirmCancellation(): boolean {
    return window.confirm('Confirmer l’annulation de cette réservation ?');
}

function cancelReservation(): void {
    if (props.reservation.cancel_url === null) {
        return;
    }

    cancellationForm.post(props.reservation.cancel_url, {
        onBefore: confirmCancellation,
    });
}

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

        <div
            v-if="reservation.can_cancel && reservation.cancel_url"
            class="grid gap-2"
        >
            <InputError :message="cancellationForm.errors.reservation" />
            <Button
                type="button"
                variant="outline"
                :disabled="cancellationForm.processing"
                @click="cancelReservation"
            >
                Annuler ma réservation
            </Button>
        </div>

        <section
            v-if="reservation.can_review && reservation.review_url"
            class="grid gap-3 rounded-xl border p-5"
        >
            <h2 class="font-medium">Évaluer le conducteur</h2>
            <p class="text-sm text-muted-foreground">
                Votre note participera à sa moyenne publique. Votre commentaire
                restera privé sur ce lien.
            </p>
            <Form
                :action="reservation.review_url"
                method="post"
                v-slot="{ errors, processing }"
                class="grid gap-4"
            >
                <div class="grid gap-2">
                    <label for="rating" class="text-sm font-medium">
                        Votre note (de 1 à 5)
                    </label>
                    <select
                        id="rating"
                        name="rating"
                        required
                        class="h-10 rounded-md border bg-background px-3"
                    >
                        <option value="">Choisir une note</option>
                        <option
                            v-for="rating in 5"
                            :key="rating"
                            :value="rating"
                        >
                            {{ rating }} / 5
                        </option>
                    </select>
                    <InputError :message="errors.rating" />
                </div>
                <div class="grid gap-2">
                    <label for="comment" class="text-sm font-medium">
                        Commentaire facultatif
                    </label>
                    <textarea
                        id="comment"
                        name="comment"
                        maxlength="1000"
                        rows="3"
                        class="rounded-md border bg-background p-3"
                    />
                    <InputError :message="errors.comment" />
                </div>
                <InputError :message="errors.review" />
                <Button type="submit" :disabled="processing">
                    Envoyer mon avis
                </Button>
            </Form>
        </section>
        <section
            v-else-if="reservation.review"
            class="grid gap-2 rounded-xl border p-5"
        >
            <h2 class="font-medium">Votre avis a été enregistré</h2>
            <p>{{ reservation.review.rating }} / 5</p>
            <p v-if="reservation.review.comment" class="text-sm">
                {{ reservation.review.comment }}
            </p>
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
