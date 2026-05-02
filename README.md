# Symfony API Starter

API Symfony 8 + API Platform + JWT (Lexik) + Doctrine + Messenger, orientée permissions/roles via `UserProxyInterface` et `Profile`.

## Prérequis

- PHP >= 8.4 + Composer
- Symfony CLI (optionnel)
- Une base PostgreSQL (docker-compose fourni) ou une DB locale

## Installation

```bash
composer install
```

Démarrer Postgres (optionnel, recommandé) :

```bash
docker compose up -d
```

Configurer tes variables locales dans `.env.local` si besoin (ex: `DATABASE_URL`).

Appliquer les migrations :

```bash
php bin/console doctrine:migrations:migrate
```

## Lancer l’API

```bash
symfony server:start
```

L’API est préfixée en `/api` (voir [api_platform.yaml](file:///Users/fenx/Documents/projet/symfony-api-starter/config/routes/api_platform.yaml)).

Docs API Platform :

- `GET /api/docs`

## Auth (JWT)

Login :

- `POST /api/authentication_token`
  - Body JSON : `{ "username": "<email_ou_phone>", "password": "<password>" }`
  - Retour : `{ "token": "<jwt>" }`

Le user provider autorise email *ou* téléphone : [MultiFieldUserProvider.php](file:///Users/fenx/Documents/projet/symfony-api-starter/src/User/Provider/MultiFieldUserProvider.php).

Le `UserChecker` bloque les comptes `locked`, `deleted`, `!isConfirmed` : [UserChecker.php](file:///Users/fenx/Documents/projet/symfony-api-starter/src/Security/UserChecker.php).

## Démos (presets)

Créer rapidement 3 comptes (super admin plateforme, admin organisation, user simple) :

```bash
php bin/console app:seed-demo-users
```

Options utiles :

- `--update` : met à jour les comptes existants (sinon skip)
- `--super-admin-email=... --super-admin-password=...`
- `--org-admin-email=... --org-admin-password=...`
- `--user-email=... --user-password=...`

La liste des permissions “globales” est définie dans [app.php](file:///Users/fenx/Documents/projet/symfony-api-starter/config/app.php#L17-L34).

## Endpoints principaux

- Users :
  - `GET /api/users/about`
  - `GET /api/users`
  - `POST /api/users`
  - `GET /api/users/{id}`
  - `PATCH /api/users/{id}`
  - `PATCH /api/users/{id}/credentials`
  - `POST /api/users/{id}/lock_toggle`
  - `DELETE /api/users/{id}`
- Profiles :
  - `GET /api/profiles`
  - `POST /api/profiles`
  - `GET /api/profiles/{id}`
  - `PATCH /api/profiles/{id}`
- Activity :
  - `GET /api/activities`
  - `GET /api/activities/{id}`

Les restrictions d’accès sont déclarées par opération API Platform (ex: `security: is_granted("ROLE_USER_CREATE")`) dans [User.php](file:///Users/fenx/Documents/projet/symfony-api-starter/src/User/Entity/User.php#L50-L88) et [Profile.php](file:///Users/fenx/Documents/projet/symfony-api-starter/src/Profile/Entity/Profile.php#L29-L50).

## Tests

Lancer les tests :

```bash
php bin/phpunit
```

Tests fonctionnels API :

- [ApiUserWorkflowTest.php](file:///Users/fenx/Documents/projet/symfony-api-starter/tests/Functional/ApiUserWorkflowTest.php)
  - auth OK
  - create + read user
  - auth refusée pour locked/deleted/unconfirmed

