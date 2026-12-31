<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Driver = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
};

type Vehicle = {
    id: number;
    brand: string;
    model: string;
    registration: string;
    color: string;
    seats: number;
    assigned_driver_id: number | null;
    assigned_driver: { id: number; name: string } | null;
};

type Trip = {
    id: number;
    origin: string;
    destination: string;
    departure_at: string;
    status: string;
    driver: { id: number; name: string };
    vehicle: { brand: string; model: string; registration: string } | null;
};

defineProps<{
    drivers: Driver[];
    invitations: Driver[];
    vehicles: Vehicle[];
    trips: Trip[];
}>();
</script>

<template>
    <Head title="Gestion de l’entreprise" />

    <main class="mx-auto flex w-full max-w-5xl flex-col gap-8 p-6">
        <header>
            <h1 class="text-2xl font-semibold">Gestion de l’entreprise</h1>
            <p class="text-sm text-muted-foreground">
                Invitez vos conducteurs, gérez votre flotte et consultez leurs
                trajets.
            </p>
        </header>

        <section class="grid gap-4 rounded-xl border p-5">
            <div>
                <h2 class="text-lg font-medium">Inviter un conducteur</h2>
                <p class="text-sm text-muted-foreground">
                    Seuls les conducteurs actifs et ayant vérifié leur email
                    peuvent être invités.
                </p>
            </div>
            <Form
                action="/company/drivers/invite"
                method="post"
                v-slot="{ errors, processing }"
                class="flex flex-wrap items-end gap-3"
            >
                <div class="grid min-w-64 flex-1 gap-2">
                    <Label for="driver_email">Email du conducteur</Label>
                    <Input
                        id="driver_email"
                        type="email"
                        name="email"
                        required
                        autocomplete="email"
                    />
                    <InputError :message="errors.email" />
                </div>
                <Button type="submit" :disabled="processing">
                    Envoyer l’invitation
                </Button>
            </Form>
        </section>

        <section class="grid gap-4">
            <h2 class="text-lg font-medium">Conducteurs de l’équipe</h2>
            <article
                v-for="driver in drivers"
                :key="driver.id"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4"
            >
                <div>
                    <h3 class="font-medium">{{ driver.name }}</h3>
                    <p class="text-sm text-muted-foreground">
                        {{ driver.email }} ·
                        {{ driver.phone ?? 'Téléphone non renseigné' }}
                    </p>
                </div>
                <Form
                    :action="`/company/drivers/${driver.id}`"
                    method="delete"
                    v-slot="{ processing }"
                >
                    <Button
                        type="submit"
                        variant="outline"
                        :disabled="processing"
                    >
                        Retirer de l’équipe
                    </Button>
                </Form>
            </article>
            <p
                v-if="drivers.length === 0"
                class="rounded-xl border p-5 text-sm text-muted-foreground"
            >
                Aucun conducteur n’a encore rejoint votre équipe.
            </p>
        </section>

        <section v-if="invitations.length > 0" class="grid gap-3">
            <h2 class="text-lg font-medium">Invitations en attente</h2>
            <p
                v-for="invitation in invitations"
                :key="invitation.id"
                class="rounded-xl border p-4 text-sm"
            >
                {{ invitation.name }} · {{ invitation.email }} — en attente de
                réponse
            </p>
        </section>

        <section class="grid gap-4">
            <div>
                <h2 class="text-lg font-medium">Ajouter un véhicule</h2>
                <p class="text-sm text-muted-foreground">
                    Un véhicule peut être affecté à un conducteur de l’équipe.
                </p>
            </div>
            <Form
                action="/company/vehicles"
                method="post"
                v-slot="{ errors, processing }"
                class="grid gap-4 rounded-xl border p-5 sm:grid-cols-2"
            >
                <div class="grid gap-2">
                    <Label for="brand">Marque</Label>
                    <Input id="brand" name="brand" required maxlength="100" />
                    <InputError :message="errors.brand" />
                </div>
                <div class="grid gap-2">
                    <Label for="model">Modèle</Label>
                    <Input id="model" name="model" required maxlength="100" />
                    <InputError :message="errors.model" />
                </div>
                <div class="grid gap-2">
                    <Label for="registration">Immatriculation</Label>
                    <Input
                        id="registration"
                        name="registration"
                        required
                        maxlength="50"
                    />
                    <InputError :message="errors.registration" />
                </div>
                <div class="grid gap-2">
                    <Label for="color">Couleur</Label>
                    <Input id="color" name="color" required maxlength="50" />
                    <InputError :message="errors.color" />
                </div>
                <div class="grid gap-2">
                    <Label for="seats">Places disponibles</Label>
                    <Input
                        id="seats"
                        name="seats"
                        type="number"
                        min="1"
                        max="9"
                        required
                    />
                    <InputError :message="errors.seats" />
                </div>
                <div class="grid gap-2">
                    <Label for="assigned_driver_id">Conducteur affecté</Label>
                    <select
                        id="assigned_driver_id"
                        name="assigned_driver_id"
                        class="h-10 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">Aucun pour le moment</option>
                        <option
                            v-for="driver in drivers"
                            :key="driver.id"
                            :value="driver.id"
                        >
                            {{ driver.name }}
                        </option>
                    </select>
                    <InputError :message="errors.assigned_driver_id" />
                </div>
                <div class="sm:col-span-2">
                    <Button type="submit" :disabled="processing">
                        Ajouter le véhicule
                    </Button>
                </div>
            </Form>
        </section>

        <section class="grid gap-4">
            <h2 class="text-lg font-medium">Parc de véhicules</h2>
            <article
                v-for="vehicle in vehicles"
                :key="vehicle.id"
                class="grid gap-3 rounded-xl border p-4 md:grid-cols-[1fr_auto]"
            >
                <div>
                    <h3 class="font-medium">
                        {{ vehicle.brand }} {{ vehicle.model }}
                    </h3>
                    <p class="text-sm text-muted-foreground">
                        {{ vehicle.registration }} · {{ vehicle.color }} ·
                        {{ vehicle.seats }} places
                    </p>
                    <p class="text-sm text-muted-foreground">
                        Affecté à :
                        {{ vehicle.assigned_driver?.name ?? 'Personne' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Form
                        :action="`/company/vehicles/${vehicle.id}`"
                        method="put"
                        v-slot="{ errors, processing }"
                        class="grid flex-1 gap-3 sm:grid-cols-2"
                    >
                        <Input
                            :id="`brand-${vehicle.id}`"
                            name="brand"
                            :default-value="vehicle.brand"
                            aria-label="Marque"
                            required
                            maxlength="100"
                        />
                        <Input
                            :id="`model-${vehicle.id}`"
                            name="model"
                            :default-value="vehicle.model"
                            aria-label="Modèle"
                            required
                            maxlength="100"
                        />
                        <Input
                            :id="`registration-${vehicle.id}`"
                            name="registration"
                            :default-value="vehicle.registration"
                            aria-label="Immatriculation"
                            required
                            maxlength="50"
                        />
                        <Input
                            :id="`color-${vehicle.id}`"
                            name="color"
                            :default-value="vehicle.color"
                            aria-label="Couleur"
                            required
                            maxlength="50"
                        />
                        <Input
                            :id="`seats-${vehicle.id}`"
                            name="seats"
                            type="number"
                            :default-value="vehicle.seats"
                            aria-label="Nombre de places"
                            min="1"
                            max="9"
                            required
                        />
                        <select
                            name="assigned_driver_id"
                            :value="vehicle.assigned_driver_id ?? ''"
                            class="h-10 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">Aucun conducteur</option>
                            <option
                                v-for="driver in drivers"
                                :key="driver.id"
                                :value="driver.id"
                            >
                                {{ driver.name }}
                            </option>
                        </select>
                        <InputError
                            :message="
                                errors.brand ||
                                errors.model ||
                                errors.registration ||
                                errors.color ||
                                errors.seats ||
                                errors.assigned_driver_id
                            "
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            :disabled="processing"
                        >
                            Enregistrer les modifications
                        </Button>
                    </Form>
                    <Form
                        :action="`/company/vehicles/${vehicle.id}`"
                        method="delete"
                        v-slot="{ processing }"
                    >
                        <Button
                            type="submit"
                            variant="outline"
                            :disabled="processing"
                        >
                            Supprimer
                        </Button>
                    </Form>
                </div>
            </article>
            <p
                v-if="vehicles.length === 0"
                class="rounded-xl border p-5 text-sm text-muted-foreground"
            >
                Votre parc ne contient aucun véhicule.
            </p>
        </section>

        <section class="grid gap-4">
            <h2 class="text-lg font-medium">Trajets récents de l’équipe</h2>
            <article
                v-for="trip in trips"
                :key="trip.id"
                class="rounded-xl border p-4"
            >
                <h3 class="font-medium">
                    {{ trip.origin }} → {{ trip.destination }}
                </h3>
                <p class="text-sm text-muted-foreground">
                    {{ trip.driver.name }} ·
                    {{ new Date(trip.departure_at).toLocaleString('fr-FR') }}
                    · {{ trip.status }}
                </p>
                <p v-if="trip.vehicle" class="text-sm text-muted-foreground">
                    {{ trip.vehicle.brand }} {{ trip.vehicle.model }} ·
                    {{ trip.vehicle.registration }}
                </p>
            </article>
            <p
                v-if="trips.length === 0"
                class="rounded-xl border p-5 text-sm text-muted-foreground"
            >
                Aucun trajet récent pour votre équipe.
            </p>
        </section>
    </main>
</template>
