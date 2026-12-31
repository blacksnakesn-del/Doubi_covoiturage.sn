<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Créer un compte conducteur',
        description: 'Ajoutez vos informations et celles de votre véhicule',
    },
});
</script>

<template>
    <Head title="Inscription conducteur" />

    <Form
        action="/register/driver"
        method="post"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
        enctype="multipart/form-data"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="name">Nom complet</Label>
                <Input id="name" name="name" required v-focus autocomplete="name" />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Adresse email</Label>
                <Input id="email" type="email" name="email" required autocomplete="email" />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="phone">Numéro de téléphone</Label>
                <Input id="phone" type="tel" name="phone" required autocomplete="tel" />
                <InputError :message="errors.phone" />
            </div>

            <div class="grid gap-2">
                <Label for="profile_photo">Photo de profil</Label>
                <Input id="profile_photo" type="file" name="profile_photo" required accept="image/*" />
                <InputError :message="errors.profile_photo" />
            </div>

            <div class="grid gap-2">
                <Label for="driver_license">Permis de conduire</Label>
                <Input id="driver_license" type="file" name="driver_license" required accept=".jpg,.jpeg,.png,.pdf" />
                <InputError :message="errors.driver_license" />
            </div>

            <div class="border-t pt-4">
                <h2 class="mb-4 text-sm font-medium">Informations du véhicule</h2>
                <div class="grid gap-4">
                    <div class="grid gap-2">
                        <Label for="vehicle_brand">Marque</Label>
                        <Input id="vehicle_brand" name="vehicle_brand" required />
                        <InputError :message="errors.vehicle_brand" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="vehicle_model">Modèle</Label>
                        <Input id="vehicle_model" name="vehicle_model" required />
                        <InputError :message="errors.vehicle_model" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="vehicle_registration">Immatriculation</Label>
                        <Input id="vehicle_registration" name="vehicle_registration" required />
                        <InputError :message="errors.vehicle_registration" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="vehicle_color">Couleur</Label>
                        <Input id="vehicle_color" name="vehicle_color" required />
                        <InputError :message="errors.vehicle_color" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="vehicle_seats">Nombre de places</Label>
                        <Input id="vehicle_seats" type="number" name="vehicle_seats" required min="1" max="9" />
                        <InputError :message="errors.vehicle_seats" />
                    </div>
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="password">Mot de passe</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirmer le mot de passe</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button type="submit" class="mt-2 w-full" :disabled="processing">
                <Spinner v-if="processing" />
                Créer mon compte conducteur
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Vous avez déjà un compte ?
            <TextLink :href="login()">Se connecter</TextLink>
        </div>
    </Form>
</template>
