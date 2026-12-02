# Installer Médiathèque avec Docker

Installez Docker Desktop ou Docker Engine avec Docker Compose. Lancez le moteur Docker, puis ouvrez un terminal dans le dossier `mediatheque`.

## Démarrer l’application

```powershell
docker compose up --build -d --wait
```

Le premier démarrage construit l’image PHP, démarre MySQL et applique les migrations. Ouvrez [l’application](http://127.0.0.1:8000) ou [le catalogue](http://127.0.0.1:8000/catalogue).

## Charger la démonstration et créer un compte

Pour essayer le catalogue avec des données de démonstration, lancez le chargement sur une base vide avant de créer votre premier compte.

```powershell
docker compose exec -u www-data app php bin/console app:load-demo
docker compose exec -u www-data app php bin/console app:create-account admin@example.test admin
```

Remplacez `admin@example.test` par votre adresse. La commande demande un mot de passe et sa confirmation. Connectez-vous sur [le back-office](http://127.0.0.1:8000/admin).

## Vérifier et arrêter

```powershell
docker compose ps
docker compose exec -u www-data app php bin/console doctrine:schema:validate
docker compose exec -u www-data app php tests/LoanCreationTest.php
docker compose down
```

`docker compose down` arrête les conteneurs. Les volumes nommés conservent les données MySQL et la clé Symfony générée au premier démarrage. Pour voir les journaux, utilisez `docker compose logs app database`.

Les ports 8000 (application) et 3307 (MySQL) sont publiés sur la boucle locale. Si l’un est déjà occupé, définissez `MEDIATHEQUE_HTTP_PORT` ou `MEDIATHEQUE_MYSQL_PORT` dans votre terminal avant le démarrage. Par exemple, dans PowerShell, `$env:MEDIATHEQUE_HTTP_PORT = '8080'` déplace l’application sur le port 8080.
