# Cahier des charges — Application de covoiturage DOUBI

## 1. Objet du document

Ce document définit les besoins fonctionnels et techniques de l'application web de covoiturage DOUBI. Il sert de référence pour la conception, le développement, les tests et la validation.

Ce cahier des charges est élaboré à partir de la maquette Figma **Service transport**, comprenant **11 écrans**. Les libellés et interactions exacts devront être vérifiés sur les écrans avant validation finale.

## 2. Présentation du projet

L'application met en relation des conducteurs proposant des trajets et des passagers recherchant ou réservant une place.

### 2.1 Utilisateurs

- **Visiteur passager** : recherche les trajets, consulte les détails et interagit avec le système sans créer de compte.
- **Conducteur** : possède un compte, publie des trajets, reçoit les demandes, accepte ou refuse les passagers et gère ses annonces.
- **Entreprise de covoiturage** : possède un compte professionnel distinct, invite des conducteurs ayant leur propre compte, gère ses véhicules et consulte les trajets de son équipe.
- **Administrateur** : supervise les utilisateurs, les trajets et les réservations.

## 3. Objectifs

- Faciliter la mise en relation entre conducteurs et passagers.
- Permettre la publication, la recherche et la gestion des trajets.
- Permettre la réservation et le suivi des places disponibles.
- Proposer une interface responsive adaptée au mobile, à la tablette et à l'ordinateur.
- Sécuriser les comptes, les données personnelles et les opérations sensibles.
- Fournir aux administrateurs les outils nécessaires au suivi et à la modération.

## 4. Périmètre fonctionnel

### 4.1 Les 11 écrans attendus

| Référence | Écran | Fonction principale |
|---|---|---|
| E1 | Écran d'accueil ou de lancement | Présentation de DOUBI et accès à l'application |
| E2 | Connexion | Authentification, mot de passe oublié et accès à l'inscription |
| E3 | Recherche ou liste des trajets | Recherche et affichage des trajets disponibles |
| E4 | Détail du trajet | Origine, destination, conducteur, horaire, prix, places et réservation |
| E5 | Publication ou recherche avancée | Saisie des informations permettant de publier ou rechercher un trajet |
| E6 | Tableau de bord utilisateur | Réservations, trajets proposés et actions rapides |
| E7 | Suivi ou localisation | Départ, arrivée, trajet ou position du conducteur |
| E8 | Tableau de bord administrateur | Indicateurs globaux et accès aux modules de gestion |
| E9 | Gestion des utilisateurs | Consultation, recherche, filtrage et modération des comptes |
| E10 | Gestion des trajets | Consultation, recherche, statut et modération des trajets |
| E11 | Gestion des réservations | Consultation, recherche et suivi des réservations |

Cette inventaire est une hypothèse fonctionnelle issue de l'analyse de l'interface. Il sera confirmé ou corrigé lors de la validation des écrans Figma.

## 5. Exigences fonctionnelles détaillées

### 5.1 Inscription et connexion

- Permettre l'inscription aux conducteurs individuels avec les informations suivantes :
  - nom complet ;
  - adresse email ;
  - numéro de téléphone ;
  - photo de profil ;
  - mot de passe ;
  - permis de conduire ;
  - informations du véhicule.
- Permettre l'inscription aux entreprises de covoiturage dans un formulaire distinct avec :
  - raison sociale ;
  - numéro de registre ou identification professionnelle ;
  - email professionnel ;
  - téléphone professionnel ;
  - adresse du siège ;
  - logo ;
  - mot de passe ;
  - licence ou autorisation de transport ;
  - nombre de conducteurs ;
  - nombre de véhicules.
- Valider les fichiers téléversés selon leur type, leur taille et leur sécurité.
- Ne permettre l'accès aux fonctionnalités professionnelles qu'après création et autorisation du compte.
- Permettre à une entreprise active d'inviter un conducteur actif ayant vérifié son email.
- N'activer le rattachement à une entreprise qu'après acceptation de l'invitation par le conducteur ; un conducteur ne peut être rattaché qu'à une entreprise à la fois.
- Permettre à l'entreprise d'ajouter et gérer ses véhicules, puis de les affecter à un conducteur ayant accepté son invitation.
- Permettre au conducteur d'utiliser un véhicule appartenant à son entreprise uniquement s'il lui est affecté et que son rattachement est actif.
- Permettre à l'entreprise de consulter les trajets publiés par les conducteurs actifs de son équipe ; le conducteur reste responsable de leur publication et de leur gestion.
- Ne pas créer de compte passager lors de la recherche ou d'une réservation.
- Collecter les informations du passager uniquement au moment de l'interaction nécessitant ses coordonnées.
- Permettre la vérification de l'adresse email ou du numéro de téléphone.
- Permettre la connexion des conducteurs et entreprises par email ou téléphone.
- Permettre la demande de réinitialisation du mot de passe.
- Permettre la consultation et la modification du profil.
- Permettre le téléversement d'une photo de profil.
- Permettre la déconnexion depuis toute session authentifiée.
- Protéger les écrans réservés aux utilisateurs connectés.

### 5.2 Recherche de trajets

- Rechercher par ville de départ.
- Rechercher par ville d'arrivée.
- Filtrer par date.
- Filtrer par nombre de places.
- Afficher le conducteur, le prix, l'heure, les places restantes et les informations essentielles.
- Paginer ou charger progressivement les résultats.
- Afficher un état vide lorsqu'aucun trajet ne correspond.
- Conserver les critères de recherche lors de la navigation.

### 5.3 Publication d'un trajet

- Saisir le lieu de départ et la destination.
- Saisir la date et l'heure.
- Saisir le prix par place.
- Saisir le nombre de places disponibles.
- Ajouter les informations du véhicule.
- Ajouter une note, une préférence ou une règle facultative.
- Permettre l'enregistrement en brouillon si la maquette le prévoit.
- Permettre la modification, l'annulation et la suppression du trajet.
- Empêcher la publication d'une date passée.

### 5.4 Réservation

- Sélectionner le nombre de places réservées.
- Afficher le montant total.
- Demander une confirmation avant la validation.
- Créer une réservation avec un statut initial clairement identifiable.
- Mettre à jour les places disponibles après confirmation.
- Permettre au conducteur d'accepter ou de refuser une demande.
- Permettre au passager d'annuler une demande en attente ou acceptée jusqu'au départ, sans frais dans le périmètre actuel.
- Restituer les places disponibles lorsqu'une réservation acceptée est annulée avant le départ.
- Afficher l'historique des réservations.
- Empêcher une réservation dépassant les places disponibles.

### 5.5 Tableau de bord conducteur

- Afficher les trajets publiés.
- Afficher les trajets à venir.
- Afficher les demandes en attente.
- Afficher les participants.
- Afficher les revenus estimés ou confirmés lorsque cette donnée est retenue.
- Permettre l'accès rapide aux opérations de gestion.

### 5.6 Suivi et localisation

- Afficher l'origine et la destination.
- Afficher les informations utiles du trajet.
- Afficher une carte si le prestataire cartographique est retenu.
- Permettre un suivi de position uniquement avec le consentement des utilisateurs concernés.
- Envoyer une notification en cas d'arrivée imminente si cette fonctionnalité est retenue.

### 5.7 Fin du trajet et évaluation

- Permettre au conducteur de déclarer un trajet terminé après l'heure prévue de départ, une fois les demandes de réservation en attente traitées.
- Passer les réservations confirmées au statut terminé avec le trajet.
- Permettre au passager de noter le conducteur de 1 à 5 et d'ajouter un commentaire facultatif depuis son lien privé, sans créer de compte.
- Autoriser un seul avis par réservation terminée.
- Afficher publiquement la note moyenne et le nombre d'avis du conducteur ; garder les commentaires accessibles uniquement depuis le lien privé de réservation.

### 5.8 Administration

- Afficher les statistiques globales.
- Rechercher et filtrer les utilisateurs.
- Rechercher et filtrer les trajets.
- Rechercher et filtrer les réservations.
- Suspendre ou réactiver les comptes conducteur et entreprise, et supprimer un compte selon les droits.
- Suspendre ou clôturer un trajet non conforme.
- Consulter les signalements.
- Journaliser les actions administratives sensibles.

## 6. Règles métier

- Une réservation ne peut pas dépasser les places disponibles.
- Un utilisateur ne peut pas réserver sa propre publication.
- Un trajet ne peut pas être publié avec une date passée.
- Une annulation doit mettre à jour les places disponibles.
- Une réservation confirmée ne peut pas être modifiée directement ; elle doit être annulée puis recréée.
- Un avis n'est possible qu'après la fin du trajet et une réservation terminée.
- La note moyenne publique ne révèle pas les commentaires privés ni les coordonnées du passager.
- Les données sensibles ne sont visibles que par les utilisateurs autorisés.
- Tout compte, trajet ou comportement signalé peut être soumis à une modération.
- Un utilisateur suspendu ne peut pas se connecter ni utiliser ses sessions existantes ; celles-ci sont révoquées jusqu'à sa réactivation.

## 7. Gestion des statuts

### 7.1 Statuts de trajet

- Brouillon
- Publié
- Complet
- Annulé
- Terminé

### 7.2 Statuts de réservation

- En attente
- Confirmée
- Refusée
- Annulée
- Terminée

Les statuts exacts peuvent être ajustés après validation du flux complet dans Figma.

## 8. Notifications

Les notifications suivantes sont attendues :

- Inscription réussie.
- Réinitialisation du mot de passe.
- Demande de réservation envoyée.
- Réservation acceptée ou refusée.
- Trajet annulé ou modifié.
- Rappel avant le départ.
- Nouvelle demande pour le conducteur.
- Suspension ou réactivation d'un compte.

Les canaux utilisés seront définis parmi l'email, les notifications internes et les SMS.

## 9. Exigences non fonctionnelles

### 9.1 Sécurité

- Hashage sécurisé des mots de passe.
- Protection contre les attaques CSRF.
- Validation serveur de toutes les données.
- Contrôle des rôles et des autorisations.
- Protection contre les injections SQL et les accès interdits.
- Téléversement limité aux types autorisés.
- Journalisation des actions sensibles.
- Utilisation obligatoire du HTTPS en production.

### 9.2 Performance

- Les écrans publics doivent être utilisables en moins de 3 secondes sur une connexion normale.
- Les listes sont paginées ou chargées progressivement.
- Les images sont optimisées et les fichiers compressés.
- Les recherches sont indexées sur les données fréquemment utilisées.

### 9.3 Compatibilité et ergonomie

- Interface responsive de 320 px minimum jusqu'aux écrans larges.
- Navigation accessible au clavier.
- Contraste suffisant pour les informations principales.
- Messages d'erreur compréhensibles et positionnés près des champs concernés.
- Confirmation avant une action destructive.
- États de chargement, liste vide, erreur et succès clairement affichés.
- Conservation des données saisies en cas d'erreur de validation.

### 9.4 Disponibilité

- Sauvegardes régulières de la base de données.
- Gestion propre des erreurs réseau et serveur.
- Affichage d'un état indisponible compréhensible.

## 10. Parcours principaux

### 10.1 Parcours passager

1. Rechercher un trajet sans créer de compte.
2. Consulter les résultats.
3. Ouvrir le détail du trajet.
4. Choisir le nombre de places.
5. Saisir les coordonnées nécessaires à l'interaction.
6. Confirmer la réservation.
7. Attendre la validation du conducteur.
8. Suivre ou consulter la réservation par le canal communiqué.

### 10.2 Parcours conducteur

1. Se connecter.
2. Ajouter ou vérifier les informations du véhicule.
3. Publier un trajet.
4. Recevoir les demandes de réservation.
5. Accepter ou refuser les passagers.
6. Consulter les participants.
7. Modifier, annuler ou clôturer le trajet.

### 10.3 Parcours administrateur

1. Se connecter à l'administration.
2. Consulter les indicateurs.
3. Consulter les utilisateurs, trajets ou réservations signalés.
4. Appliquer une action de modération.
5. Vérifier le résultat et consulter l'historique.

## 11. Modèle de données

- **Utilisateur authentifié** : identité, email, téléphone, mot de passe, rôle conducteur ou entreprise, statut.
- **Passager visiteur** : nom, téléphone, éventuel email et données nécessaires à une réservation, sans mot de passe ni compte.
- **Conducteur** : informations utilisateur, véhicule, documents éventuels.
- **Véhicule** : marque, modèle, couleur, immatriculation, nombre de places.
- **Trajet** : origine, destination, date, heure, prix, places, conducteur, statut.
- **Réservation** : passager, trajet, places réservées, montant, statut.
- **Paiement** : réservation, montant, méthode, statut, date.
- **Évaluation** : auteur, destinataire, trajet, note, commentaire.
- **Signalement** : auteur, cible, motif, statut.

## 12. Architecture technique retenue

- Backend : Laravel.
- Frontend : Vue 3 avec Inertia.js.
- Langage frontend : TypeScript.
- Styles : Tailwind CSS.
- Base de données initiale : SQLite pour le développement.
- Base de données cible : PostgreSQL ou MySQL.
- Cartographie : à choisir entre OpenStreetMap, Mapbox ou Google Maps.
- Notifications : Laravel Notifications pour l'email et les notifications internes.

## 13. Critères d'acceptation

Le projet est considéré comme fonctionnel lorsqu'il respecte les conditions suivantes :

- Un conducteur peut créer un compte avec son nom, son email, son téléphone, sa photo, son mot de passe, son permis et les informations de son véhicule.
- Une entreprise peut créer un compte avec sa raison sociale, son registre, son email, son téléphone, son adresse, son logo, son mot de passe, sa licence et les effectifs déclarés.
- Un passager peut rechercher, consulter ou réserver un trajet sans créer de compte.
- Les inscriptions conducteur et entreprise utilisent des formulaires distincts.
- Les documents requis sont validés avant l'accès aux fonctionnalités professionnelles si l'approbation manuelle est retenue.
- Les écrans validés sont accessibles depuis la navigation prévue.
- Les trois rôles utilisent uniquement les fonctionnalités autorisées.
- Un conducteur peut publier, modifier et annuler un trajet.
- Un passager peut rechercher, consulter et réserver un trajet.
- Les places disponibles ne peuvent pas devenir négatives.
- Les actions sensibles exigent une confirmation ou une autorisation.
- Les formulaires affichent les erreurs de validation sans perte des données saisies.
- Les écrans sont utilisables sur mobile.
- Les parcours principaux sont couverts par des tests automatisés.

## 14. Livrables

- Cahier des charges validé.
- Maquettes haute fidélité validées.
- Application web responsive.
- Base de données et migrations.
- Interface passager et conducteur.
- Interface d'administration.
- Jeux de données de démonstration.
- Documentation utilisateur.
- Documentation technique.
- Tests fonctionnels et techniques.
- Guide de déploiement.

## 15. Points à arbitrer avant développement détaillé

- Paiement intégré ou réservation gratuite.
- Vérification obligatoire des conducteurs.
- Vérification des documents du véhicule.
- Modalités de remboursement si un paiement est intégré.
- Fonctionnalité de notation.
- Messagerie interne.
- Suivi GPS en temps réel.
- Niveau de détail des rôles administrateurs.
- Langues prises en charge.
- Zones géographiques couvertes.

## 16. Validation

Ce document constitue la spécification initiale. Il n'autorise pas encore le développement des écrans fonctionnels. Après lecture et validation par le client, les écrans Figma seront détaillés un par un puis transformés en composants Vue selon l'approche de développement agentique.
