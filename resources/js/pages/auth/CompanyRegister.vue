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
        title: 'Créer un compte entreprise',
        description: 'Ajoutez les informations professionnelles de votre société',
    },
});
</script>

<template>
    <Head title="Inscription entreprise" />

    <Form
        action="/register/company"
        method="post"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
        enctype="multipart/form-data"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="company_name">Raison sociale</Label>
                <Input id="company_name" name="company_name" required v-focus />
                <InputError :message="errors.company_name" />
            </div>

            <div class="grid gap-2">
                <Label for="registration_number">Numéro de registre</Label>
                <Input id="registration_number" name="registration_number" required />
                <InputError :message="errors.registration_number" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email professionnel</Label>
                <Input id="email" type="email" name="email" required autocomplete="email" />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="phone">Téléphone professionnel</Label>
                <Input id="phone" type="tel" name="phone" required autocomplete="tel" />
                <InputError :message="errors.phone" />
            </div>

            <div class="grid gap-2">
                <Label for="address">Adresse du siège</Label>
                <Input id="address" name="address" required autocomplete="street-address" />
                <InputError :message="errors.address" />
            </div>

            <div class="grid gap-2">
                <Label for="logo">Logo</Label>
                <Input id="logo" type="file" name="logo" required accept="image/*" />
                <InputError :message="errors.logo" />
            </div>

            <div class="grid gap-2">
                <Label for="license">Licence ou autorisation de transport</Label>
                <Input id="license" type="file" name="license" required accept=".jpg,.jpeg,.png,.pdf" />
                <InputError :message="errors.license" />
            </div>

            <div class="grid gap-2">
                <Label for="driver_count">Nombre de conducteurs</Label>
                <Input id="driver_count" type="number" name="driver_count" required min="1" />
                <InputError :message="errors.driver_count" />
            </div>

            <div class="grid gap-2">
                <Label for="vehicle_count">Nombre de véhicules</Label>
                <Input id="vehicle_count" type="number" name="vehicle_count" required min="1" />
                <InputError :message="errors.vehicle_count" />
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
                Créer mon compte entreprise
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Vous avez déjà un compte ?
            <TextLink :href="login()">Se connecter</TextLink>
        </div>
    </Form>
</template>
