# 120dev/healthcheck

Package Laravel pour exposer un endpoint `/health` sur toutes vos APIs.

## Installation

```bash
composer config repositories.healthcheck vcs https://github.com/120dev/healthcheck.git
composer require 120dev/healthcheck:^1.0
```

Le `HealthServiceProvider` est auto-découvert via le `extra.laravel` de `composer.json`.

## Configuration

```bash
php artisan vendor:publish --tag=healthcheck-config
```

Variables `.env` disponibles :

| Variable | Défaut | Description |
|---|---|---|
| `HEALTHCHECK_PATH` | `/health` | URI de l'endpoint (sans préfixe `api`) |
| `HEALTHCHECK_DB_CONNECTIONS` | _(vide)_ | Connexions DB à tester, séparées par `,` |

Exemple `.env` :

```dotenv
HEALTHCHECK_PATH=/health
HEALTHCHECK_DB_CONNECTIONS=default,secondary,analytics
```

## Comportement

- **`APP_DEBUG=false`** (production) → réponse minimale : `{ status, timestamp }`
- **`APP_DEBUG=true`** (dev/staging) → réponse complète avec le détail de chaque check

| HTTP | Signification |
|---|---|
| `200` | Tous les checks sont `ok` |
| `503` | Au moins un check est en erreur |

## Checks inclus

| Check | Ce qui est testé |
|---|---|
| `app` | PHP version, Laravel version, environnement |
| `db` | `getPdo()` sur chaque connexion listée dans `HEALTHCHECK_DB_CONNECTIONS` |
| `cache` | Écriture + lecture + suppression d'une clé temporaire |
| `storage` | Écriture + lecture + suppression d'un fichier probe sur le disque `local` |

Chaque check peut être désactivé individuellement dans `config/healthcheck.php` :

```php
'checks' => [
    'storage' => false, // désactive le check storage
],
```

## Exemple de réponse (APP_DEBUG=true)

```json
{
  "status": "ok",
  "timestamp": "2026-01-01T12:00:00+00:00",
  "checks": {
    "app":     { "status": "ok", "environment": "production", "php_version": "8.3.0", "laravel": "12.0.0" },
    "db":      { "status": "ok", "connections": { "default": "ok", "secondary": "ok" } },
    "cache":   { "status": "ok", "driver": "redis" },
    "storage": { "status": "ok", "disk": "local" }
  }
}
```
