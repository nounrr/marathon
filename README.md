# Course des Deux Mers

Application officielle de la Course des Deux Mers (Fondation Marathon Internationale de Tanger) :
semi-marathon, 10 km et courses enfants.

Le projet suit le [cahier des charges](docs/cahier-des-charges.md). Il avance en 9 étapes
(section 14). **État actuel : les 9 étapes de la V1 sont développées** ; restent les points listés dans « Ce qui reste à faire ».

| Dossier | Contenu |
| --- | --- |
| `backend/` | API REST Laravel (`/api/v1`), panneau d'administration Filament (`/admin`), temps réel Reverb |
| `mobile/` | Application iOS et Android (React Native, Expo, Expo Router, TypeScript strict) |
| `docs/` | Cahier des charges, guide de mise en production (`deploiement.md`), captures d'écran |

## Lancer le backend

Deux façons : **sans Docker** (le plus simple pour commencer) ou **avec Docker** (Laravel Sail, plus proche de la production).

### Sans Docker

Prérequis : PHP 8.3 ou plus (extensions `pdo_sqlite`, `mbstring`, `intl`, `gd`, `zip`) et Composer.
La base de données est un simple fichier SQLite : pas besoin d'installer MySQL ni Redis.

```bash
cd backend
```

```bash
composer install
```

```bash
cp .env.example .env
```

Dans `.env`, remplacer ces lignes :

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
QUEUE_CONNECTION=sync
CACHE_STORE=file
SESSION_DRIVER=file
MAIL_MAILER=log
BROADCAST_CONNECTION=log
APP_URL=http://localhost:8000
```

(supprimer `DB_HOST`, `DB_PORT`, `DB_USERNAME` et `DB_PASSWORD`). Puis :

```bash
php artisan key:generate
```

```bash
touch database/database.sqlite
```

```bash
php artisan migrate --seed
```

```bash
php artisan db:seed --class=DemoSeeder
```

```bash
php artisan storage:link
```

```bash
php artisan serve
```

L'API répond sur http://localhost:8000/api/v1 et le panneau sur http://localhost:8000/admin.
Les emails sont écrits dans `storage/logs/laravel.log`. Pour le chat en temps réel, mettre
`BROADCAST_CONNECTION=reverb` et lancer en plus `php artisan reverb:start` (sans Docker non plus).

Dans l'app mobile, mettre `EXPO_PUBLIC_API_URL=http://localhost:8000/api/v1`.

### Avec Docker (Laravel Sail)

Prérequis : Docker. Sail fournit MySQL 8, Redis et Mailpit.

```bash
cd backend
cp .env.example .env
```

Dans `.env`, renseigner `SUPER_ADMIN_EMAIL` et `SUPER_ADMIN_PASSWORD` (compte créé par le seeder),
ainsi que `REVERB_APP_ID`, `REVERB_APP_KEY` et `REVERB_APP_SECRET` (valeurs au choix en local).

```bash
docker run --rm -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php83-composer:latest composer install
```

```bash
./vendor/bin/sail up -d
```

```bash
./vendor/bin/sail artisan key:generate
```

```bash
./vendor/bin/sail artisan migrate --seed
```

Données de démonstration (une édition, 4 courses, 50 coureurs, 30 bénévoles, 4 groupes, salons, 5 publications) :

```bash
./vendor/bin/sail artisan db:seed --class=DemoSeeder
```

Comptes de démonstration (mot de passe `DEMO_PASSWORD`, par défaut `password`), avec des noms marocains réalistes : `admin@demo.test` (super admin),
`coureur1@demo.test` à `coureur50@demo.test` (les 10 premiers ont un enfant inscrit), `benevole1@demo.test` à
`benevole30@demo.test` (`benevole1` à `benevole4` sont responsables de groupe).

Tâches planifiées et files d'attente (réservation de 20 minutes, liste d'attente, rappels, publications programmées,
notifications push, conservation des données) :

```bash
./vendor/bin/sail artisan schedule:work
```

```bash
./vendor/bin/sail artisan queue:work
```

```bash
./vendor/bin/sail artisan reverb:start
```

- API : http://localhost/api/v1/ping
- Panneau d'administration : http://localhost/admin (rôles super admin et admin seulement)
- Documentation OpenAPI (Scramble) : http://localhost/docs/api
- Emails de test (Mailpit) : http://localhost:8025

Tests, analyse statique (Larastan niveau 6) et style :

```bash
./vendor/bin/sail pest
```

```bash
./vendor/bin/sail php vendor/bin/phpstan analyse --memory-limit=2G
```

```bash
./vendor/bin/sail pint
```

Les tests tournent sur SQLite en mémoire : ils n'ont pas besoin de MySQL.

## Lancer l'application mobile

Prérequis : Node 22 et l'application Expo Go sur un téléphone (ou un simulateur).

```bash
cd mobile
cp .env.example .env
```

Sur un téléphone, remplacer `localhost` dans `EXPO_PUBLIC_API_URL` par l'adresse IP de l'ordinateur.

```bash
npm install
```

```bash
npm start
```

Vérifications :

```bash
npm run lint && npm run typecheck && npm test
```

## Langues et sens de lecture

Cinq langues : français (par défaut), arabe, darija (en écriture arabe), anglais, espagnol.

- App : un fichier par langue dans `mobile/src/i18n/`. Un test vérifie que les 5 fichiers ont les mêmes clés.
- Backend : `backend/lang/{fr,ar,ary,en,es}/`. Le header `Accept-Language` choisit la langue de la réponse.
- En arabe et en darija, l'app passe de droite à gauche et redémarre pour appliquer le changement.
  Une règle ESLint interdit `marginLeft`, `paddingRight`, etc. : utiliser `marginStart`, `paddingEnd`.
- Aucun texte en dur dans le code : tout passe par les traductions.

## Conventions

- Backend : PSR-12 avec Pint, tests Pest (cas normal, refus de droit, erreur de validation pour chaque endpoint).
- Mobile : ESLint, Prettier, Jest et React Native Testing Library.
- Aucun secret dans le dépôt : tout est dans `.env` (voir les fichiers `.env.example`).
- Les identifiants publics sont des ULID (colonne `ulid`) ; les clés primaires entières restent internes.

## Ce que contient la V1

| Module | Backend (API + panneau `/admin`) | App mobile |
| --- | --- | --- |
| Comptes | Inscription, connexion, code à 6 chiffres, mot de passe oublié, profil, suppression anonymisée | Connexion, création de compte, vérification, mon compte, moi et mes enfants |
| Courses | Éditions, courses, prix par période, codes promo, panier avec réservation de 20 min, liste d'attente (48 h) | Liste des courses, inscription en 5 étapes |
| Paiement | `PaymentGateway` : CMI (hash ver3, callback idempotent) et faux paiement ; espèces et remboursements journalisés ; reçu PDF | Paiement dans le navigateur intégré, retour par lien profond |
| Dossard | Certificat médical (stockage privé, URL signées 10 min), dossards par plages, sas, QR code chiffré, retrait des kits, transfert | Mon dossard (hors ligne), envoi du certificat, transfert, scan au retrait |
| Bénévoles | Candidature, créneaux, groupes, responsables, suggestions, tâches, pointage par lots, alerte, attestations PDF, points | Candidature, mon groupe, tâches, QR code, scan hors ligne, présences, « Besoin d'aide » |
| Chat | Salons par type, droits calculés côté serveur, Reverb, photos, vocaux, sondages, épinglé, urgent, modération | Liste des salons, conversation en direct |
| Publications | Actualités, annonces urgentes, pubs sponsors, ciblage, programmation, push Expo par lots de 100, statistiques CSV | Fil d'accueil, bandeau d'annonce urgente, cartes et bannières sponsors |

## Ce qui reste à faire

- **CMI** : l'implémentation suit la documentation publique de CMI (hash « ver3 »). Elle doit être validée avec
  le contrat commerçant et les identifiants de test de la Fondation. Les remboursements CMI se font dans le
  back-office CMI puis sont marqués comme faits dans le panneau.
- **Builds EAS** : l'identifiant `ma.tangermarathon.deuxmers` est provisoire ; le projet EAS, les comptes Apple
  et Google Play et le `projectId` des notifications push dépendent des comptes de la Fondation.
- **Tests sur téléphone** : l'app a été vérifiée sur sa version web (français et arabe). Le scan par caméra,
  les messages vocaux, la position GPS, les notifications push et le passage en droite à gauche après
  redémarrage doivent être testés sur un vrai iPhone et un vrai Android.
- **Contenus officiels** : conditions générales, politique de confidentialité, logo et visuels.
- **SMS** : canal `SmsChannel` vide, prévu pour plus tard.
