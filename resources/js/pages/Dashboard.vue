<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import PlaceholderPattern from '@/components/PlaceholderPattern.vue';
import { dashboard } from '@/routes';

const page = usePage<{ auth: { user: { role: string } } }>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div
        class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
    >
        <Link
            v-if="
                page.props.auth.user.role === 'driver' &&
                page.props.auth.user.status === 'active'
            "
            href="/driver/trips"
            class="w-fit rounded-md border px-4 py-2 text-sm font-medium"
        >
            Mes trajets
        </Link>
        <Link
            v-if="
                page.props.auth.user.role === 'driver' &&
                page.props.auth.user.status === 'active'
            "
            href="/driver/reservations"
            class="w-fit rounded-md border px-4 py-2 text-sm font-medium"
        >
            Demandes de réservation
        </Link>
        <Link
            v-if="
                page.props.auth.user.role === 'admin' &&
                page.props.auth.user.status === 'active'
            "
            href="/admin/accounts"
            class="w-fit rounded-md border px-4 py-2 text-sm font-medium"
        >
            Comptes à valider
        </Link>
        <p
            v-else-if="
                ['driver', 'company'].includes(page.props.auth.user.role) &&
                page.props.auth.user.status === 'pending'
            "
            class="w-fit rounded-md border px-4 py-2 text-sm text-muted-foreground"
        >
            Votre compte professionnel est en attente de validation.
        </p>
        <p
            v-else-if="
                ['driver', 'company'].includes(page.props.auth.user.role) &&
                page.props.auth.user.status === 'rejected'
            "
            class="w-fit rounded-md border px-4 py-2 text-sm text-muted-foreground"
        >
            Votre demande de compte professionnel a été refusée.
        </p>
        <Link
            v-if="
                page.props.auth.user.role === 'company' &&
                page.props.auth.user.status === 'active'
            "
            href="/company/management"
            class="w-fit rounded-md border px-4 py-2 text-sm font-medium"
        >
            Gérer mon entreprise
        </Link>
        <Link
            v-if="
                page.props.auth.user.role === 'driver' &&
                page.props.auth.user.status === 'active' &&
                page.props.auth.user.company_membership_status === 'pending'
            "
            href="/driver/company-invitation"
            class="w-fit rounded-md border px-4 py-2 text-sm font-medium"
        >
            Invitation d’entreprise à consulter
        </Link>
        <div class="grid auto-rows-min gap-4 md:grid-cols-3">
            <div
                class="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
            >
                <PlaceholderPattern />
            </div>
            <div
                class="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
            >
                <PlaceholderPattern />
            </div>
            <div
                class="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
            >
                <PlaceholderPattern />
            </div>
        </div>
        <div
            class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border"
        >
            <PlaceholderPattern />
        </div>
    </div>
</template>
