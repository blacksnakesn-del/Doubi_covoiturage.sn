<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

defineProps<{
    company: {
        name: string;
        logo_url: string | null;
        address: string;
    };
}>();
</script>

<template>
    <Head title="Invitation d’entreprise" />

    <main class="mx-auto grid w-full max-w-xl gap-6 p-6">
        <Link href="/dashboard/driver" class="text-sm text-muted-foreground">
            ← Retour au tableau de bord
        </Link>
        <section class="grid gap-4 rounded-xl border p-6">
            <img
                v-if="company.logo_url"
                :src="company.logo_url"
                :alt="`Logo de ${company.name}`"
                class="max-h-20 max-w-40 object-contain"
            />
            <div>
                <h1 class="text-2xl font-semibold">
                    Invitation à rejoindre {{ company.name }}
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    {{ company.address }}
                </p>
            </div>
            <p>
                Si vous acceptez, cette entreprise pourra vous affecter ses
                véhicules et consulter les trajets que vous publierez pendant
                votre rattachement.
            </p>
            <div class="flex flex-wrap gap-3">
                <Form action="/driver/company-invitation/accept" method="post">
                    <Button type="submit">Accepter l’invitation</Button>
                </Form>
                <Form action="/driver/company-invitation/decline" method="post">
                    <Button type="submit" variant="outline"> Refuser </Button>
                </Form>
            </div>
        </section>
    </main>
</template>
