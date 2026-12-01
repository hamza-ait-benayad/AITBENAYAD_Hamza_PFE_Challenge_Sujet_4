# Réseau de médiathèques

Sujet 4 du PFE Challenge EMC. Le squelette contient une page d’accueil et la configuration Doctrine pour MySQL. Le niveau 1 reste à implémenter.

## Démarrage local

Installez PHP 8.2 ou plus avec `pdo_mysql`, Composer et Docker Desktop. Ouvrez Docker Desktop et attendez que son moteur démarre. Exécutez les commandes suivantes dans PowerShell depuis le dossier `mediatheque`.

```powershell
php --ri pdo_mysql
if (-not (Test-Path .env.local)) { Copy-Item .env.example .env.local }
if (-not (Select-String -Path .env.local -Pattern '^\s*APP_SECRET\s*=' -Quiet)) {
    $secret = php -r 'echo bin2hex(random_bytes(32));'
    if ($LASTEXITCODE -eq 0 -and $secret) { Add-Content -Path .env.local -Value "`nAPP_SECRET=$secret" }
}
composer install
docker compose up -d --wait
php bin/console lint:container
php -S 127.0.0.1:8000 -t public public/index.php
```

Si PHP indique que `pdo_mysql` est absent, lancez `php --ini` pour trouver le fichier `php.ini`, puis activez `extension=pdo_mysql`. Si aucun fichier n’est chargé, copiez `php.ini-development` en `php.ini` dans le dossier de PHP, puis activez l’extension. Sous Windows, vérifiez aussi que `extension_dir = "ext"` est actif.

Ouvrez `http://127.0.0.1:8000`. MySQL crée automatiquement la base `mediatheque` au premier démarrage. Le port 3307 et les identifiants fournis sont réservés au développement local. Avec une installation MySQL existante, adaptez `DATABASE_URL` dans `.env.local`.

Arrêtez MySQL avec `docker compose stop`. Les données restent dans le volume Docker.
