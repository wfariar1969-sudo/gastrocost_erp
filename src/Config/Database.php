<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Gestión de conexión Singleton PDO hacia PostgreSQL 16 / Supabase (Pooler o Direct).
 */
final class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    /**
     * Retorna la instancia única de PDO configurada para PostgreSQL en UTF-8 y SSL.
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $databaseUrl = $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL') ?: '';

            if ($databaseUrl !== '') {
                $parts = parse_url($databaseUrl);
                if ($parts === false || empty($parts['host'])) {
                    throw new RuntimeException('DATABASE_URL tiene un formato inválido.');
                }
                $host = $parts['host'];
                $port = (string) ($parts['port'] ?? '5432');
                $db   = ltrim($parts['path'] ?? '/postgres', '/') ?: 'postgres';
                $user = rawurldecode($parts['user'] ?? 'postgres');
                $pass = rawurldecode($parts['pass'] ?? '');
                parse_str($parts['query'] ?? '', $queryParams);
                $sslmode = (string) ($queryParams['sslmode'] ?? ($_ENV['DB_SSLMODE'] ?? getenv('DB_SSLMODE') ?: ''));
            } else {
                $host    = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1';
                $port    = $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '5432';
                $db      = $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: 'postgres';
                $user    = $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'postgres';
                $pass    = $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: '';
                $sslmode = $_ENV['DB_SSLMODE'] ?? getenv('DB_SSLMODE') ?: '';
            }

            // En producción (Vercel) o conexiones hacia Supabase, exigir SSL por defecto
            $isCloudOrProd = self::isProduction() || str_contains(strtolower($host), 'supabase');
            if ($sslmode === '') {
                $sslmode = $isCloudOrProd ? 'require' : 'prefer';
            }

            $dsn = "pgsql:host={$host};port={$port};dbname={$db};sslmode={$sslmode};options='--client_encoding=UTF8'";

            try {
                self::$instance = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Recomendado para PgBouncer / Supabase Transaction Pooler
                    PDO::ATTR_EMULATE_PREPARES   => true,
                ]);
            } catch (PDOException $e) {
                throw new RuntimeException('Error de conexión a PostgreSQL/Supabase: ' . $e->getMessage(), 500, $e);
            }
        }

        return self::$instance;
    }

    /**
     * Detecta si la aplicación se ejecuta en producción o en el entorno serverless de Vercel.
     */
    private static function isProduction(): bool
    {
        $appEnv = strtolower((string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: ''));
        $vercel = (string) ($_ENV['VERCEL'] ?? getenv('VERCEL') ?: '');
        $vercelEnv = (string) ($_ENV['VERCEL_ENV'] ?? getenv('VERCEL_ENV') ?: '');

        return $appEnv === 'production' || $vercel !== '' || $vercelEnv !== '';
    }
}
