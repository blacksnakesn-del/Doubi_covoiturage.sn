# DOUBI Transport — Covoiturage

Socle de l'application de covoiturage basé sur Laravel, Vue 3, Inertia.js,
TypeScript et Tailwind CSS. Le starter kit inclut l'authentification et les
pages de compte.

## Prérequis

- PHP 8.3 ou supérieur avec PDO SQLite (`pdo_sqlite`)
- Composer
- Node.js et npm

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
```

Si le fichier SQLite existe déjà, `touch` le conserve sans le vider.

## Développement

Dans deux terminaux à la racine du projet :

```bash
php artisan serve
```

```bash
npm run dev
```

L'application est disponible sur `http://localhost:8000`.

## Spécification

Le périmètre fonctionnel est décrit dans
[CAHIER_DES_CHARGES_COVOITURAGE.md](./CAHIER_DES_CHARGES_COVOITURAGE.md).
Il doit être validé avant toute implémentation détaillée des 11 écrans.

## Provisionner un administrateur

Créer un compte conducteur ou entreprise, vérifier son adresse email, puis le promouvoir
depuis un terminal de confiance :

```bash
php artisan app:make-admin admin@example.com
```

Cette commande active le compte existant et lui attribue le rôle administrateur.
Elle refuse les comptes dont l'adresse email n'est pas vérifiée.
Le tableau de bord administrateur affiche les comptes actifs, les validations en
attente, les trajets à venir et les indicateurs de réservation.
Il donne aussi accès à la modération des trajets : recherche et filtres par statut,
avec annulation des trajets publiés ou complets à venir et de leurs réservations
en attente ou confirmées. La liste admin des réservations permet de rechercher
et filtrer les demandes, sans exposer le lien privé de suivi.

## Gestion d'entreprise

Depuis le tableau de bord d'un compte entreprise actif, l'entreprise peut inviter
un conducteur actif ayant vérifié son email. Le conducteur doit accepter
l'invitation avant d'être rattaché à l'équipe. L'entreprise peut ensuite gérer
ses véhicules, les affecter à ses conducteurs et consulter les trajets de son
équipe. Les conducteurs continuent à publier et gérer leurs propres trajets.

## Annulation d'une réservation passager

Le passager peut annuler une demande en attente ou acceptée depuis son lien privé,
jusqu'au départ du trajet. L'annulation d'une réservation acceptée restitue les
places disponibles ; aucun frais ni paiement n'est actuellement appliqué.

## Notifications de réservation

Les demandes, décisions et annulations sont notifiées par email et SMS. L'email
du passager est facultatif : le SMS est envoyé à son numéro de téléphone. Les
numéros SMS doivent inclure le code pays au format E.164, par exemple
`+221771234567`; les espaces, tirets et parenthèses sont ignorés.

Configurer un transport email actif ainsi que les variables Twilio dans `.env` :

```dotenv
TWILIO_ACCOUNT_SID=
TWILIO_AUTH_TOKEN=
TWILIO_MESSAGING_SERVICE_SID=
# Ou, si aucun Messaging Service n'est utilisé :
TWILIO_FROM_NUMBER=
```

Les notifications sont mises en file d'attente. Avec `QUEUE_CONNECTION=database`,
lancer un worker en développement et en configurer un en production :

```bash
php artisan queue:work
```

Après confirmation d'une réservation, le passager reçoit un rappel 24 heures
avant le départ et un autre une heure avant. Seuls les rappels dont l'heure
n'est pas passée au moment de la confirmation sont programmés. Les rappels en
attente sont ignorés si la réservation ou le trajet est annulé ou si le départ
a déjà eu lieu.

Les erreurs Twilio sont journalisées par le worker et retentées jusqu'à trois
fois. Les numéros qui ne sont pas au format E.164 sont consignés puis ignorés
pour l'envoi SMS.

## Vérifications

```bash
php artisan test
npm run check
npm run types:check
npm run build
```
