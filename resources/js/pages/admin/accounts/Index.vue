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
    status: 'pending' | 'active' | 'rejected' | 'suspended';
    created_at: string;
    can_approve: boolean;
    can_suspend: boolean;
    can_reactivate: boolean;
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
    filters: {
        search: string;
        role: string;
        status: string;
    };
    statuses: Array<{ value: Account['status']; label: string }>;
}>();

const roleLabels = {
    driver: 'Conducteur',
    company: 'Entreprise',
};

const statusLabels: Record<Account['status'], string> = {
    pending: 'En attente',
    active: 'Actif',
    rejected: 'Refusé',
    suspended: 'Suspendu',
};
</script>

<template>
    <Head title="Gestion des comptes professionnels" />

    <main class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-6">
        <header>
            <h1 class="text-2xl font-semibold">
                Gestion des comptes professionnels
            </h1>
            <p class="text-sm text-muted-foreground">
                Recherchez les comptes, examinez les demandes et gérez les
                suspensions.
            </p>
        </header>

        <form
            method="get"
            action="/admin/accounts"
            class="grid gap-4 rounded-xl border p-4 sm:grid-cols-2 lg:grid-cols-4"
        >
            <label class="grid gap-2 text-sm">
                <span>Recherche</span>
                <input
                    type="search"
                    name="search"
                    :value="filters.search"
                    placeholder="Nom, email, téléphone, entreprise"
                    class="h-10 rounded-md border bg-background px-3"
                />
            </label>
            <label class="grid gap-2 text-sm">
                <span>Statut</span>
                <select
                    name="status"
                    :value="filters.status"
                    class="h-10 rounded-md border bg-background px-3"
                >
                    <option value="all">Tous les statuts</option>
                    <option
                        v-for="status in statuses"
                        :key="status.value"
                        :value="status.value"
                    >
                        {{ status.label }}
                    </option>
                </select>
            </label>
            <label class="grid gap-2 text-sm">
                <span>Type de compte</span>
                <select
                    name="role"
                    :value="filters.role"
                    class="h-10 rounded-md border bg-background px-3"
                >
                    <option value="">Tous les types</option>
                    <option value="driver">Conducteur</option>
                    <option value="company">Entreprise</option>
                </select>
            </label>
            <div class="flex items-end gap-2">
                <Button type="submit">Filtrer</Button>
                <Link
                    href="/admin/accounts"
                    class="rounded-md border px-3 py-2 text-sm"
                >
                    Réinitialiser
                </Link>
            </div>
        </form>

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
                        {{ statusLabels[account.status] }}
                    </span>
                </header>
                <p class="text-sm text-muted-foreground">
                    {{
                        account.email_verified
                            ? 'Email vérifié'
                            : 'Email non vérifié'
                    }}
                </p>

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
                        v-if="
                            account.status === 'pending' && account.license_url
                        "
                        :href="account.license_url"
                        target="_blank"
                        rel="noreferrer"
                        class="text-sm font-medium underline"
                    >
                        Consulter le justificatif
                    </a>
                    <span
                        v-else-if="account.status === 'pending'"
                        class="text-sm text-destructive"
                    >
                        Justificatif manquant
                    </span>

                    <div class="flex flex-wrap gap-2">
                        <Form
                            v-if="account.status === 'pending'"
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
                            v-if="account.status === 'pending'"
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
                        <Form
                            v-if="account.can_suspend"
                            :action="`/admin/accounts/${account.id}/suspend`"
                            method="post"
                            v-slot="{ processing }"
                        >
                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="processing"
                            >
                                Suspendre
                            </Button>
                        </Form>
                        <Form
                            v-if="account.can_reactivate"
                            :action="`/admin/accounts/${account.id}/reactivate`"
                            method="post"
                            v-slot="{ processing }"
                        >
                            <Button type="submit" :disabled="processing">
                                Réactiver
                            </Button>
                        </Form>
                    </div>
                </div>
            </article>

            <p
                v-if="accounts.data.length === 0"
                class="rounded-xl border p-6 text-center text-muted-foreground"
            >
                Aucun compte professionnel ne correspond aux filtres.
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
