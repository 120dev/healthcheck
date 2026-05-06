<?php

namespace Gao\Healthcheck;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class HealthController
{
    private bool $debug;

    public function __construct()
    {
        $this->debug = (bool) config('app.debug');
    }

    public function check(): JsonResponse
    {
        $checks  = [];
        $enabled = config('healthcheck.checks', []);

        if ($enabled['app'] ?? true) {
            $checks['app'] = $this->checkApp();
        }
        if ($enabled['db'] ?? true) {
            $checks['db'] = $this->checkDatabases();
        }
        if ($enabled['cache'] ?? true) {
            $checks['cache'] = $this->checkCache();
        }
        if ($enabled['storage'] ?? true) {
            $checks['storage'] = $this->checkStorage();
        }

        $allOk    = collect($checks)->every(fn($c) => $c['status'] === 'ok');
        $status   = $allOk ? 'ok' : 'degraded';
        $httpCode = $allOk ? 200 : 503;

        $payload = [
            'status'    => $status,
            'timestamp' => now()->toIso8601String(),
        ];

        // En debug : on expose le détail de chaque check.
        // En production : seul le statut global est retourné pour ne pas
        // divulguer d'informations sensibles sur l'infrastructure.
        if ($this->debug) {
            $payload['checks'] = $checks;
        }

        return response()->json($payload, $httpCode);
    }

    // -------------------------------------------------------------------------

    private function checkApp(): array
    {
        try {
            $info = ['status' => 'ok'];

            if ($this->debug) {
                $info['environment'] = app()->environment();
                $info['php_version'] = PHP_VERSION;
                $info['laravel']     = app()->version();
            }

            return $info;
        } catch (Throwable $e) {
            return $this->errorPayload($e);
        }
    }

    private function checkDatabases(): array
    {
        $connections = config('healthcheck.db_connections', []);

        if (empty($connections)) {
            return ['status' => 'ok', 'note' => 'no connections configured'];
        }

        $results  = [];
        $globalOk = true;

        foreach ($connections as $name) {
            try {
                DB::connection($name)->getPdo();
                $results[$name] = 'ok';
            } catch (Throwable $e) {
                $results[$name] = $this->debug ? 'error: ' . $e->getMessage() : 'error';
                $globalOk       = false;
            }
        }

        $payload = ['status' => $globalOk ? 'ok' : 'error'];

        if ($this->debug) {
            $payload['connections'] = $results;
        }

        return $payload;
    }

    private function checkCache(): array
    {
        $key = 'healthcheck_probe_' . time();

        try {
            Cache::put($key, true, 5);
            $hit = Cache::get($key) === true;
            Cache::forget($key);

            $payload = ['status' => $hit ? 'ok' : 'error'];

            if ($this->debug) {
                $payload['driver'] = config('cache.default');
            }

            return $payload;
        } catch (Throwable $e) {
            return $this->errorPayload($e);
        }
    }

    private function checkStorage(): array
    {
        try {
            $disk  = Storage::disk('local');
            $probe = '.healthcheck';
            $disk->put($probe, 'ok');
            $readable = $disk->get($probe) === 'ok';
            $disk->delete($probe);

            $payload = ['status' => $readable ? 'ok' : 'error'];

            if ($this->debug) {
                $payload['disk'] = 'local';
            }

            return $payload;
        } catch (Throwable $e) {
            return $this->errorPayload($e);
        }
    }

    private function errorPayload(Throwable $e): array
    {
        $payload = ['status' => 'error'];

        if ($this->debug) {
            $payload['message'] = $e->getMessage();
        }

        return $payload;
    }
}

