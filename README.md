# gao/laravel-healthcheck

Package Laravel pour exposer un endpoint `/health` sur toutes les APIs GAO.

## Installation

```bash
composer require gao/laravel-healthcheck
```

Le `HealthServiceProvider` est auto-découvert via le `extra.laravel` de `composer.json`.

## Configuration

```bash
php artisan vendor:publish --tag=healthcheck-config
```

Variables `.env` disponibles :

| Variable | Défaut | Description |
|---|---|---|
| `HEALTHCHECK_PATH` | `/health` | URI de l'endpoint |
| `HEALTHCHECK_DB_CONNECTIONS` | _(vide)_ | Connexions DB à tester, séparées par `,` |

Exemple `.env` :

```dotenv
HEALTHCHECK_PATH=/health
HEALTHCHECK_DB_CONNECTIONS=extranetbase,mysql_nga_1001base,mysql_gao_local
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

