<?php

declare(strict_types=1);

// Ajustar el directorio de trabajo a /public para mantener compatibilidad con rutas relativas
$publicDir = dirname(__DIR__) . '/public';
if (is_dir($publicDir)) {
    chdir($publicDir);
}

// Normalizar SCRIPT_NAME y PHP_SELF para que el Front Controller resuelva la raíz '/' en Vercel
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF']   = '/index.php';

// Puente serverless de Vercel hacia el Front Controller en /public/index.php
require $publicDir . '/index.php';
