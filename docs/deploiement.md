# Mise en production

Ce guide décrit ce qu'il faut pour faire tourner la V1 sur un serveur. L'hébergeur et le sous-domaine
(par exemple `api.tangermarathon.com`) restent à choisir par la Fondation (section 14, questions ouvertes).

## Serveur (backend Laravel)

Besoins : un serveur Linux avec PHP 8.3 ou plus, MySQL 8, Redis, Nginx, Supervisor et un certificat HTTPS.
Un VPS avec 2 processeurs et 4 Go de mémoire suffit pour démarrer.

1. Installer le code et les dépendances :

```bash
composer install --no-dev --optimize-autoloader
```

2. Créer `.env` à partir de `.env.example` et renseigner au minimum :
   `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY` (`php artisan key:generate`),
   la base MySQL, Redis (`QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`), le serveur d'emails,
   les clés Reverb, `PAYMENT_GATEWAY=cmi` et les identifiants CMI.

3. Préparer l'application :

```bash
php artisan migrate --force
```

```bash
php artisan db:seed --class=RoleSeeder --force
```

```bash
php artisan storage:link
```

```bash
php artisan optimize
```

```bash
php artisan filament:optimize
```

4. Créer le super admin : renseigner `SUPER_ADMIN_EMAIL` et `SUPER_ADMIN_PASSWORD` dans `.env`, puis :

```bash
php artisan db:seed --force
```

Ne jamais lancer `DemoSeeder` en production (il refuse de tourner quand `APP_ENV=production`).

## Processus à garder actifs (Supervisor)

| Processus | Commande | Rôle |
| --- | --- | --- |
| File d'attente | `php artisan queue:work redis --sleep=1 --tries=3` | Emails, notifications push (lots de 100), diffusion temps réel |
| Temps réel | `php artisan reverb:start --host=0.0.0.0 --port=8080` | Chat, tâches et pointages en direct |
| Tâches planifiées | cron `* * * * * php artisan schedule:run` | Libération des places (20 min), liste d'attente (48 h), rappels, publications programmées, conservation des données |

Nginx sert `public/` en HTTPS et transmet le chemin `/app` en WebSocket vers Reverb (port 8080).
L'app mobile se connecte alors en `wss` : renseigner `REVERB_HOST`, `REVERB_PORT=443` et `REVERB_SCHEME=https`.

## Paiement CMI

- Le callback serveur est `https://<domaine>/api/v1/payments/cmi/callback` et le retour navigateur
  `https://<domaine>/api/v1/payments/cmi/return` : les déclarer auprès de CMI.
- Tester d'abord avec les identifiants de test CMI (`CMI_GATEWAY_URL` de test), puis passer en production.

## Application mobile (EAS)

1. Créer les comptes Apple Developer et Google Play au nom de la Fondation.
2. Remplacer l'identifiant provisoire `ma.tangermarathon.deuxmers` dans `mobile/app.json` si besoin.
3. Dans `mobile/eas.json`, remplacer les adresses `example.com` par la vraie adresse de l'API.
4. Lier le projet (`eas init`), ce qui ajoute le `projectId` utilisé par les notifications push.
5. Construire les versions de test :

```bash
eas build --profile preview --platform all
```

6. Version publique, puis envoi aux stores :

```bash
eas build --profile production --platform all
```

```bash
eas submit --profile production --platform all
```

Les mises à jour du code JavaScript sans passer par les stores se font avec `eas update`.

## Avant le lancement

- Démarches CNDP (loi 09-08) et textes juridiques (conditions générales, politique de confidentialité).
- Sauvegarde quotidienne de la base MySQL et du dossier `storage/app/private` (certificats, reçus).
- Vérifier sur un vrai iPhone et un vrai Android : scan des QR codes, messages vocaux, position GPS,
  notifications push, passage en arabe.
