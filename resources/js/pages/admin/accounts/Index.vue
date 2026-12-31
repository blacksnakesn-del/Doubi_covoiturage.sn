<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

type Account = {
    id: number;
    name: string;
    email: string;
    email_verified: boolean;
    phone: string | null;
    role: 'driver' | 'company';
    created_at: string;
    can_approve: boolean;
    license_url: string | null;
    profile_photo_url: string | null;
    vehicles: Array<{
        brand: string;
        model: string;
        registration: string;
        seats: number;
    }>;
    company: {
        name: string;
        registration_number: string;
        phone: string;
        address: string;
        driver_count: number;
        vehicle_count: number;
        logo_url: string | null;
    } | null;
};

defineProps<{
    accounts: {
        data: Account[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
}>();

const roleLabels = {
    driver: 'Conducteur',
    company: 'Entreprise',
};
</script>

<template>
    <Head title="Validation des comptes professionnels" />

    <main class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-6">
        <header>
            <h1 class="text-2xl font-semibold">
                Comptes professionnels à valider
            </h1>
            <p class="text-sm text-muted-foreground">
                Vérifiez les informations et les justificatifs avant d’autoriser
                l’accès.
            </p>
        </header>

        <section class="grid gap-5">
            <article
                v-for="account in accounts.data"
                :key="account.id"
                class="grid gap-5 rounded-xl border p-5"
            >
                <header
                    class="flex flex-wrap items-start justify-between gap-3"
                >
                    <div>
                        <h2 class="font-medium">
                            {{
                                account.role === 'company'
                                    ? account.company?.name
                                    : account.name
                            }}
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ roleLabels[account.role] }} · {{ account.email }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ account.phone ?? 'Téléphone non renseigné' }}
                        </p>
                    </div>
                    <span class="rounded-full border px-2 py-1 text-xs">
                        {{
                            account.email_verified
                                ? 'Email vérifié'
                                : 'Email non vérifié'
                        }}
                    </span>
                </header>

                <img
                    v-if="
                        account.role === 'driver' && account.profile_photo_url
                    "
                    :src="account.profile_photo_url"
                    alt="Photo de profil du conducteur"
                    class="size-20 rounded-full object-cover"
                />

                <dl
                    v-if="account.company"
                    class="grid gap-3 text-sm sm:grid-cols-2"
                >
                    <div>
                        <dt class="text-muted-foreground">
                            Numéro de registre
                        </dt>
                        <dd>{{ account.company.registration_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Adresse</dt>
                        <dd>{{ account.company.address }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            Conducteurs déclarés
                        </dt>
                        <dd>{{ account.company.driver_count }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            Véhicules déclarés
                        </dt>
                        <dd>{{ account.company.vehicle_count }}</dd>
                    </div>
                </dl>
                <img
                    v-if="account.company?.logo_url"
                    :src="account.company.logo_url"
                    alt="Logo de l’entreprise"
                    class="max-h-20 max-w-40 object-contain"
                />

                <div v-if="account.vehicles.length > 0" class="grid gap-2">
                    <h3 class="text-sm font-medium">Véhicules déclarés</h3>
                    <ul class="grid gap-1 text-sm text-muted-foreground">
                        <li
                            v-for="(vehicle, index) in account.vehicles"
                            :key="index"
                        >
                            {{ vehicle.brand }} {{ vehicle.model }} ·
                            {{ vehicle.registration }} ·
                            {{ vehicle.seats }} places
                        </li>
                    </ul>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <a
                        v-if="account.license_url"
                        :href="account.license_url"
                        target="_blank"
                        rel="noreferrer"
                        class="text-sm font-medium underline"
                    >
                        Consulter le justificatif
                    </a>
                    <span v-else class="text-sm text-destructive">
                        Justificatif manquant
                    </span>

                    <div class="flex flex-wrap gap-2">
                        <Form
                            :action="`/admin/accounts/${account.id}/approve`"
                            method="post"
                            v-slot="{ errors, processing }"
                        >
                            <InputError :message="errors.account" />
                            <Button
                                type="submit"
                                :disabled="processing || !account.can_approve"
                            >
                                Approuver
                            </Button>
                        </Form>
                        <Form
                            :action="`/admin/accounts/${account.id}/reject`"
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
                </div>
            </article>

            <p
                v-if="accounts.data.length === 0"
                class="rounded-xl border p-6 text-center text-muted-foreground"
            >
                Aucun compte professionnel n’attend de validation.
            </p>
        </section>

        <nav v-if="accounts.links.length > 3" class="flex flex-wrap gap-2">
            <Link
                v-for="link in accounts.links"
                :key="link.label"
                :href="link.url || '#'"
                class="rounded-md border px-3 py-1 text-sm"
                :class="{ 'bg-primary text-primary-foreground': link.active }"
                v-html="link.label"
            />
        </nav>
    </main>
</template>
