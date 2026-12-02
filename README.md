# Réseau de médiathèques

Sujet 4 du PFE Challenge EMC. Le niveau 1 comprend le modèle Doctrine, les migrations MySQL, des données de démonstration et un back-office de gestion.

## Démarrage local

Pour lancer PHP et MySQL ensemble avec Docker Compose, suivez [le guide d’installation](INSTALL.md). Les commandes ci-dessous utilisent PHP installé sur votre machine et démarrent uniquement MySQL dans Docker.

Installez PHP 8.4.1 ou plus avec `pdo_mysql`, Composer et Docker Desktop. La version verrouillée de Symfony VarExporter nécessite PHP 8.4.1 au minimum. Ouvrez Docker Desktop et attendez que son moteur démarre. Exécutez les commandes suivantes dans PowerShell depuis le dossier `mediatheque`.

```powershell
php --ri pdo_mysql
if (-not (Test-Path .env.local)) { Copy-Item .env.example .env.local }
if (-not (Select-String -Path .env.local -Pattern '^\s*APP_SECRET\s*=' -Quiet)) {
    $secret = php -r 'echo bin2hex(random_bytes(32));'
    if ($LASTEXITCODE -eq 0 -and $secret) { Add-Content -Path .env.local -Value "`nAPP_SECRET=$secret" }
}
composer install
docker compose up -d --wait database
php bin/console lint:container
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:load-demo
php -S 127.0.0.1:8000 -t public public/index.php
```

Si PHP indique que `pdo_mysql` est absent, lancez `php --ini` pour trouver le fichier `php.ini`, puis activez `extension=pdo_mysql`. Si aucun fichier n’est chargé, copiez `php.ini-development` en `php.ini` dans le dossier de PHP, puis activez l’extension. Sous Windows, vérifiez aussi que `extension_dir = "ext"` est actif.

Ouvrez `http://127.0.0.1:8000`. MySQL crée automatiquement la base `mediatheque` au premier démarrage. Le port 3307 et les identifiants fournis sont réservés au développement local. Avec une installation MySQL existante, adaptez `DATABASE_URL` dans `.env.local`.

Arrêtez MySQL avec `docker compose stop database`. Les données restent dans le volume Docker.

## Essayer le niveau 1

Ouvrez le back-office à l’adresse `http://127.0.0.1:8000/admin` après avoir créé un compte bibliothécaire ou administrateur. Le jeu de démonstration charge 240 œuvres, 280 éditions et 360 exemplaires pour deux sites, ainsi que 60 adhérents et 90 prêts, dont 30 en cours. La commande de chargement laisse les données en place si la base est déjà peuplée.

Dans **Prêts**, utilisez **Ajouter** pour choisir un exemplaire, un adhérent et la date d’emprunt. L’application calcule l’échéance d’après la formule de l’adhérent et refuse l’emprunt si son quota est atteint ou si l’exemplaire est indisponible. Pour clôturer un prêt actif, cliquez sur **Enregistrer le retour** et renseignez la date. Un prêt clôturé propose l’action **Consulter**.

L’administration utilise un contrôleur par ressource dans `src/Controller/Admin/` et un formulaire Symfony par ressource dans `src/Form/Admin/`. Chaque ressource conserve les adresses `/admin/{ressource}`, `/admin/{ressource}/nouveau` et `/admin/{ressource}/{id}`. Les listes affichent 25 lignes par page. Les formulaires utilisent `EnumType` pour les valeurs fixes, `EntityType` pour les relations, Symfony Validator pour les saisies et une protection CSRF liée à la session. Après un enregistrement, l’application revient à la liste et affiche une confirmation.

Le [modèle de données](docs/MODELE.md) présente les tables, leurs relations et les énumérations. Le [journal des décisions](docs/DECISIONS.md) reprend les réponses aux questions de l’énoncé.

Dans **Réservations**, ajoutez une demande avec le statut **En attente**. Au retour d’un exemplaire en bon état au site de retrait, la première demande de l’œuvre passe à **À retirer**. Le prêt au premier adhérent de la file clôture sa réservation. La liste des réservations affiche la date limite de retrait.

Sur la fiche d’un prêt actif, **Prolonger le prêt** ajoute la durée de la formule d’abonnement à l’échéance. Une réservation active de l’œuvre bloque la prolongation.

À la clôture d’un prêt, indiquez la date du retour ou du constat de perte et, si nécessaire, l’état de l’exemplaire. La fiche du prêt clôturé affiche la pénalité de retard calculée à 1 MAD par jour calendaire après l’échéance.

Exécutez `php tests/LoanCreationTest.php` sur une base MySQL locale migrée pour vérifier les droits d’accès, les formulaires, les prêts concurrents, les retours, la file d’attente, les prolongations et les pénalités. Le test crée et nettoie ses propres données.

## Comptes et rôles

Après la migration, créez vos comptes depuis le terminal. La commande demande le mot de passe et sa confirmation sans les afficher.

```powershell
php bin/console app:create-account admin@example.test admin
php bin/console app:create-account bibliothecaire@example.test librarian
# Remplacez 42 par l’identifiant d’un adhérent existant.
php bin/console app:create-account adherent@example.test member --member-id=42
```

La connexion se fait via `/connexion`. Le catalogue reste public. Les bibliothécaires gèrent le catalogue, les adhérents, les prêts, les retours, les prolongations, les réservations, les transferts et les pénalités. Les administrateurs disposent en plus de la gestion des comptes et des rôles, des sites, des formules et des statistiques. Les adhérents peuvent se connecter avec leur compte lié à leur fiche.

Dans **Comptes et rôles**, un administrateur peut créer un compte, modifier son rôle ou remplacer son mot de passe. Un compte adhérent doit être lié à une fiche adhérent. Les écrans de gestion des sites, des formules et des statistiques sont réservés aux administrateurs.

Dans `/catalogue`, recherchez une œuvre par titre, nom de contributeur ou ISBN. Le filtre par support et la recherche peuvent être combinés. Les résultats sont affichés par pages de 25 œuvres.

Après connexion avec un compte adhérent, ouvrez **Mon espace adhérent** depuis l’accueil. Vous y trouverez vos prêts en cours et leurs échéances, vos réservations avec leur site de retrait et votre historique de prêts.

Dans le back-office, **Statistiques** affiche le nombre de prêts commencés sur l’année sélectionnée par exemplaire actuellement enregistré, ainsi que les dix œuvres les plus empruntées sur cette période. La liste des œuvres jamais empruntées couvre tout l’historique.

## Importer des notices Open Library

Dans le back-office, ouvrez **Importer par ISBN**. Saisissez de 1 à 20 ISBN-10 ou ISBN-13, un par ligne. Après la recherche, vérifiez les notices, complétez les données manquantes et confirmez les lignes à enregistrer.

Pour ajouter une édition à une œuvre déjà au catalogue, indiquez son identifiant. Un ISBN déjà enregistré est signalé dans l’aperçu et son édition peut être consultée depuis le lien proposé. Les notices peuvent inclure une couverture affichée sur la fiche publique.
