<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Servicio híbrido de almacenamiento de fotografías de recetas (Local o Supabase Storage API).
 */
final class StorageService
{
    private string $driver;
    private string $localUploadDir;
    private string $baseUrl;

    /** @var array<string, string> */
    private array $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(string $baseUrl = '')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $configuredDriver = strtolower((string) ($_ENV['STORAGE_DRIVER'] ?? getenv('STORAGE_DRIVER') ?: ''));

        if ($this->isProduction()) {
            // En Vercel el sistema de archivos es efímero: solo se admite Supabase Storage
            if ($configuredDriver !== '' && $configuredDriver !== 'supabase') {
                throw new RuntimeException('En producción (Vercel) STORAGE_DRIVER debe ser exclusivamente "supabase".');
            }
            $this->driver = 'supabase';
        } else {
            $this->driver = $configuredDriver !== '' ? $configuredDriver : 'local';
        }

        $this->localUploadDir = dirname(__DIR__, 2) . '/public/uploads/recetas';
    }

    /**
     * Valida y almacena una imagen subida vía formulario según el driver configurado.
     *
     * @param array<string, mixed> $file Elemento de $_FILES
     * @return array{path: string, driver: string}
     */
    public function uploadRecipeImage(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al recibir el archivo de imagen.');
        }

        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new RuntimeException('La imagen excede el tamaño máximo permitido (5 MB).');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file((string) $file['tmp_name']);

        if ($mimeType === false || !isset($this->allowedMimes[$mimeType])) {
            throw new RuntimeException('Formato no permitido. Solo se aceptan JPG, PNG o WEBP.');
        }

        $extension = $this->allowedMimes[$mimeType];
        $fileName  = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;

        if ($this->driver === 'supabase') {
            $path = $this->uploadToSupabase((string) $file['tmp_name'], $fileName, $mimeType);
            return ['path' => $path, 'driver' => 'supabase'];
        }

        $path = $this->uploadToLocal((string) $file['tmp_name'], $fileName);
        return ['path' => $path, 'driver' => 'local'];
    }

    /**
     * Devuelve la URL pública de la fotografía o el placeholder por defecto.
     */
    public function getPublicUrl(?string $path, ?string $driver = null): string
    {
        if (empty($path)) {
            return $this->getPlaceholderUrl();
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $activeDriver = $driver ?: $this->driver;

        if ($activeDriver === 'supabase') {
            $supabaseUrl = rtrim($_ENV['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?: '', '/');
            $bucket      = $_ENV['SUPABASE_BUCKET'] ?? getenv('SUPABASE_BUCKET') ?: 'recetas-fotos';
            if ($supabaseUrl === '') {
                return $this->getPlaceholderUrl();
            }
            return "{$supabaseUrl}/storage/v1/object/public/{$bucket}/" . ltrim($path, '/');
        }

        return $this->baseUrl . '/uploads/recetas/' . ltrim($path, '/');
    }

    /**
     * Devuelve la URL pública de la imagen de respaldo (placeholder).
     */
    public function getPlaceholderUrl(): string
    {
        return $this->baseUrl . '/assets/img/placeholder-receta.png';
    }

    /**
     * Guarda la imagen en el disco local (desarrollo).
     */
    private function uploadToLocal(string $tmpPath, string $fileName): string
    {
        if ($this->isProduction()) {
            throw new RuntimeException('No se permite almacenamiento local en producción (Vercel).');
        }

        if (!is_dir($this->localUploadDir) && !mkdir($this->localUploadDir, 0755, true)) {
            throw new RuntimeException('No se pudo crear el directorio local de imágenes.');
        }

        $destination = $this->localUploadDir . '/' . $fileName;
        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException('No se pudo guardar la imagen en el servidor local.');
        }

        return $fileName;
    }

    /**
     * Sube la imagen al bucket público de Supabase Storage mediante su API REST.
     */
    private function uploadToSupabase(string $tmpPath, string $fileName, string $mimeType): string
    {
        $supabaseUrl = rtrim($_ENV['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?: '', '/');
        $serviceKey  = $_ENV['SUPABASE_SERVICE_KEY'] ?? getenv('SUPABASE_SERVICE_KEY') ?: '';
        $bucket      = $_ENV['SUPABASE_BUCKET'] ?? getenv('SUPABASE_BUCKET') ?: 'recetas-fotos';

        if (empty($supabaseUrl) || empty($serviceKey)) {
            throw new RuntimeException('Faltan credenciales de Supabase en variables de entorno.');
        }

        $endpoint = "{$supabaseUrl}/storage/v1/object/{$bucket}/{$fileName}";
        $binary   = file_get_contents($tmpPath);
        if ($binary === false) {
            throw new RuntimeException('No se pudo leer el archivo temporal de la imagen.');
        }

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => $binary,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$serviceKey}",
                "apikey: {$serviceKey}",
                "Content-Type: {$mimeType}",
                'x-upsert: true',
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        // En PHP 8.0+ CurlHandle se libera automáticamente; curl_close() está obsoleta desde PHP 8.5
        unset($ch);

        if ($curlErr !== '' || $httpCode >= 400) {
            throw new RuntimeException("Error subiendo a Supabase ({$httpCode}): {$response} {$curlErr}");
        }

        return $fileName;
    }

    /**
     * Detecta si la aplicación corre en producción o en Vercel (sistema de archivos efímero).
     */
    private function isProduction(): bool
    {
        $appEnv = strtolower((string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: ''));
        $vercel = (string) ($_ENV['VERCEL'] ?? getenv('VERCEL') ?: '');
        $vercelEnv = (string) ($_ENV['VERCEL_ENV'] ?? getenv('VERCEL_ENV') ?: '');

        return $appEnv === 'production' || $vercel !== '' || $vercelEnv !== '';
    }
}
