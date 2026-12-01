# Réseau de médiathèques

Sujet 4 du PFE Challenge EMC. Le squelette contient une page d’accueil et la configuration Doctrine pour MySQL. Le niveau 1 reste à implémenter.

## Démarrage local

Prérequis `PHP 8.2+` avec `pdo_mysql`, Composer et MySQL 8. Depuis ce dossier, lancez les commandes suivantes dans PowerShell.

```powershell
Copy-Item .env.example .env.local
composer install
```

Renseignez dans `.env.local` les identifiants d’un compte MySQL local autorisé à utiliser la base `mediatheque`. Encodez les caractères réservés des identifiants pour les utiliser dans l’URL.

```powershell
php bin/console doctrine:database:create --if-not-exists
php -S 127.0.0.1:8000 -t public public/index.php
```

Ouvrez `http://127.0.0.1:8000`. Le serveur PHP intégré est destiné au développement local.
