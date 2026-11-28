<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| QuizDigo – configurare comună (fără dependențe)
|--------------------------------------------------------------------------
| Citește fișierul .env din rădăcina proiectului o singură dată și oferă:
|   qd_env('CHEIE', 'implicit')   – valoare din mediu / .env
|   qd_db_credentials()           – datele de conectare MySQL
|   qd_pdo()                      – conexiune PDO partajată (aruncă excepție la eșec)
|   qd_feature('payments')        – comutatoare de funcționalități
|
| Parolele și cheile NU se mai scriu în cod. Se pun doar în .env (vezi .env.example).
*/

if (!function_exists('qd_env')) {

    function qd_env_load(): array
    {
        static $loaded = null;
        if ($loaded !== null) {
            return $loaded;
        }

        $loaded = [];
        $file = dirname(__DIR__) . '/.env';
        if (is_readable($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$key, $value] = array_map('trim', explode('=', $line, 2));
                if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
                    $value = substr($value, 1, -1);
                }
                $loaded[$key] = $value;
            }
        }

        return $loaded;
    }

    function qd_env(string $key, $default = null)
    {
        $value = getenv($key);
        if ($value !== false && $value !== '') {
            return $value;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }
        $file = qd_env_load();
        if (isset($file[$key]) && $file[$key] !== '') {
            return $file[$key];
        }
        return $default;
    }

    function qd_env_bool(string $key, bool $default = false): bool
    {
        $value = qd_env($key);
        if ($value === null) {
            return $default;
        }
        return in_array(strtolower((string)$value), ['1', 'true', 'yes', 'on', 'da'], true);
    }

    function qd_db_credentials(): array
    {
        return [
            'host' => (string)qd_env('DB_HOST', 'localhost'),
            'name' => (string)qd_env('DB_NAME', ''),
            'user' => (string)qd_env('DB_USER', ''),
            'pass' => (string)qd_env('DB_PASS', ''),
        ];
    }

    function qd_dsn(): string
    {
        $c = qd_db_credentials();
        return "mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4";
    }

    function qd_pdo(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }
        $c = qd_db_credentials();
        $pdo = new PDO(qd_dsn(), $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 5,
        ]);
        return $pdo;
    }

    /**
     * Comutatoare de funcționalități.
     *  payments  – plăți, Free/Premium, abonamente. Implicit OPRIT până există firmă
     *              înregistrată (FEATURE_PAYMENTS=true în .env pentru a le reactiva).
     */
    function qd_feature(string $name): bool
    {
        switch ($name) {
            case 'payments':
                return qd_env_bool('FEATURE_PAYMENTS', false);
            default:
                return qd_env_bool('FEATURE_' . strtoupper($name), false);
        }
    }

    /** Rute ascunse cât timp plățile sunt oprite. */
    function qd_payment_paths(): array
    {
        return [
            '/public/abonament',
            '/public/addabonament',
            '/public/profileabonament',
            '/public/mybank',
            '/public/addmybank',
            '/public/profilemybank',
        ];
    }

    /** Date de transparență afișate în paginile legale (din .env, nu inventate). */
    function qd_legal_info(): array
    {
        return [
            'site_name'        => (string)qd_env('LEGAL_SITE_NAME', 'QuizDigo'),
            'operator'         => (string)qd_env('LEGAL_OPERATOR', ''),
            'contact_email'    => (string)qd_env('LEGAL_CONTACT_EMAIL', ''),
            'hosting_provider' => (string)qd_env('LEGAL_HOSTING_PROVIDER', ''),
            'hosting_address'  => (string)qd_env('LEGAL_HOSTING_ADDRESS', ''),
            'data_location'    => (string)qd_env('LEGAL_DATA_LOCATION', ''),
            'cdn_provider'     => (string)qd_env('LEGAL_CDN_PROVIDER', 'Cloudflare, Inc. (protecție și livrare conținut)'),
            'retention_days'   => (int)qd_env('LEGAL_RETENTION_DAYS_AFTER_DELETE', '30'),
            'backup_days'      => (int)qd_env('LEGAL_BACKUP_RETENTION_DAYS', '30'),
            'log_days'         => (int)qd_env('LEGAL_LOG_RETENTION_DAYS', '90'),
            'updated_at'       => (string)qd_env('LEGAL_UPDATED_AT', '2026-11-28'),
        ];
    }
}
