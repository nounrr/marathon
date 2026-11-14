# Course des Deux Mers

Application officielle de la Course des Deux Mers (Fondation Marathon Internationale de Tanger) :
semi-marathon, 10 km et courses enfants.

Le projet suit le [cahier des charges](docs/cahier-des-charges.md). Il avance en 9 étapes
(section 14). **État actuel : étape 1 (Socle) terminée.**

| Dossier | Contenu |
| --- | --- |
| `backend/` | API REST Laravel (`/api/v1`), panneau d'administration Filament (`/admin`), temps réel Reverb |
| `mobile/` | Application iOS et Android (React Native, Expo, Expo Router, TypeScript strict) |
| `docs/` | Cahier des charges |

## Lancer le backend

Prérequis : Docker. L'environnement local utilise Laravel Sail (MySQL 8, Redis, Mailpit).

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

```bash
./vendor/bin/sail artisan reverb:start
```

- API : http://localhost/api/v1/ping
- Panneau d'administration : http://localhost/admin (rôles super admin et admin seulement)
- Documentation OpenAPI (Scramble) : http://localhost/docs/api
- Emails de test (Mailpit) : http://localhost:8025

Tests et style :

```bash
./vendor/bin/sail pest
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

## Points en attente

- **Larastan** (analyse statique, niveau 6) n'est pas encore installé : son téléchargement était bloqué
  dans l'environnement où le socle a été créé. À ajouter avec
  `composer require --dev larastan/larastan`, puis une étape `phpstan` dans la CI.
- **Builds EAS** : l'identifiant d'application (`ios.bundleIdentifier`, `android.package`) et le projet
  EAS dépendent des comptes développeur de la Fondation (étape 9).
