<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Modelo de escandallos, sub-recetas recursivas, mermas, CIF, tasas de cambio y precios duales.
 */
final class RecetaModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Obtiene la tasa de cambio activa en el sistema.
     *
     * @return array<string, mixed>
     */
    public function obtenerTasaActiva(): array
    {
        $stmt = $this->db->query("
            SELECT id, fuente, valor_bs, created_at
            FROM tasas_cambio
            WHERE activa = TRUE
            ORDER BY id DESC
            LIMIT 1
        ");
        $tasa = $stmt->fetch();

        if (!$tasa) {
            return ['id' => 0, 'fuente' => 'BCV', 'valor_bs' => 50.0000];
        }

        return $tasa;
    }

    /**
     * Actualiza la tasa de cambio activa dentro de una transacción ACID.
     */
    public function actualizarTasaCambio(float $valorBs, string $fuente = 'BCV'): void
    {
        if ($valorBs <= 0) {
            throw new RuntimeException('La tasa de cambio debe ser mayor a cero.');
        }

        $this->db->beginTransaction();
        try {
            $this->db->exec("UPDATE tasas_cambio SET activa = FALSE WHERE activa = TRUE");

            $stmt = $this->db->prepare("
                INSERT INTO tasas_cambio (fuente, valor_bs, activa)
                VALUES (:fuente, :valor_bs, TRUE)
            ");
            $stmt->execute([
                ':fuente'   => $fuente !== '' ? $fuente : 'BCV',
                ':valor_bs' => $valorBs,
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('Error al actualizar la tasa de cambio: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function obtenerCategorias(): array
    {
        return $this->db->query("
            SELECT id, nombre, linea_negocio, descripcion
            FROM categorias_receta
            ORDER BY linea_negocio ASC, nombre ASC
        ")->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function obtenerUnidadesMedida(): array
    {
        return $this->db->query("
            SELECT id, nombre, abreviatura, tipo, factor_base
            FROM unidades_medida
            ORDER BY id ASC
        ")->fetchAll();
    }

    /**
     * Lista las recetas marcadas como sub-recetas disponibles para anidar.
     *
     * @return array<int, array<string, mixed>>
     */
    public function obtenerSubrecetasDisponibles(): array
    {
        return $this->db->query("
            SELECT id, nombre, peso_neto_final_kg, cantidad_porciones
            FROM recetas
            WHERE activo = TRUE AND es_subreceta = TRUE
            ORDER BY nombre ASC
        ")->fetchAll();
    }

    /**
     * Lista todas las recetas activas con sus costos y precios duales calculados en USD y Bs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarConCostos(): array
    {
        $tasa = (float) ($this->obtenerTasaActiva()['valor_bs'] ?? 1.0);

        $sql = "
            SELECT
                r.*,
                c.nombre AS categoria_nombre,
                c.linea_negocio
            FROM recetas r
            INNER JOIN categorias_receta c ON c.id = r.categoria_id
            WHERE r.activo = TRUE
            ORDER BY r.es_subreceta ASC, c.linea_negocio ASC, r.nombre ASC
        ";
        $recetas = $this->db->query($sql)->fetchAll();

        foreach ($recetas as &$receta) {
            $calculo = $this->calcularCostoReceta((int) $receta['id']);
            $receta['costo_materia_prima_usd'] = $calculo['costo_materia_prima_usd'];
            $receta['costo_cif_usd']           = $calculo['costo_cif_usd'];
            $receta['costo_total_usd']         = $calculo['costo_total_usd'];
            $receta['costo_total_bs']          = round($calculo['costo_total_usd'] * $tasa, 2);
            $receta['costo_kilo_usd']          = $calculo['costo_kilo_usd'];
            $receta['costo_porcion_usd']       = $calculo['costo_porcion_usd'];
            $receta['precio_kilo_usd']         = $calculo['precio_kilo_usd'];
            $receta['precio_porcion_usd']      = $calculo['precio_porcion_usd'];
            $receta['precio_kilo_bs']          = round($calculo['precio_kilo_usd'] * $tasa, 2);
            $receta['precio_porcion_bs']       = round($calculo['precio_porcion_usd'] * $tasa, 2);
        }
        unset($receta);

        return $recetas;
    }

    /**
     * Calcula recursivamente el costo de una receta incluyendo merma de ingredientes,
     * sub-recetas anidadas, Costos Indirectos (CIF) y precios sugeridos por Kilo y Porción.
     *
     * @param array<int, bool> $visited Control anti-ciclos en sub-recetas
     * @return array<string, float>
     */
    public function calcularCostoReceta(int $recetaId, array &$visited = []): array
    {
        if (isset($visited[$recetaId])) {
            throw new RuntimeException('Referencia circular detectada en sub-recetas (ID ' . $recetaId . ').');
        }
        $visited[$recetaId] = true;

        $stmt = $this->db->prepare("
            SELECT id, peso_neto_final_kg, cantidad_porciones, porcentaje_cif,
                   margen_ganancia_kg, margen_ganancia_porcion
            FROM recetas
            WHERE id = :id
        ");
        $stmt->execute([':id' => $recetaId]);
        $receta = $stmt->fetch();

        if (!$receta) {
            unset($visited[$recetaId]);
            throw new RuntimeException('Receta no encontrada (ID ' . $recetaId . ').');
        }

        $detallesStmt = $this->db->prepare("
            SELECT
                rd.ingrediente_id,
                rd.subreceta_id,
                rd.cantidad,
                u.factor_base,
                u.tipo AS unidad_tipo,
                i.costo_promedio_usd,
                i.porcentaje_merma,
                sr.peso_neto_final_kg AS sub_peso_kg
            FROM receta_detalles rd
            INNER JOIN unidades_medida u ON u.id = rd.unidad_medida_id
            LEFT JOIN ingredientes i ON i.id = rd.ingrediente_id
            LEFT JOIN recetas sr ON sr.id = rd.subreceta_id
            WHERE rd.receta_id = :receta_id
        ");
        $detallesStmt->execute([':receta_id' => $recetaId]);
        $detalles = $detallesStmt->fetchAll();

        $costoMateriaPrima = 0.0;

        foreach ($detalles as $d) {
            $cantidadBase = (float) $d['cantidad'] * (float) $d['factor_base'];

            if (!empty($d['ingrediente_id'])) {
                $merma = min(99.99, max(0.0, (float) $d['porcentaje_merma']));
                // Ajuste por rendimiento real tras merma: cantidad_bruta = cantidad_neta / (1 - merma/100)
                $factorRendimiento = 1.0 - ($merma / 100.0);
                $cantidadConMerma  = $cantidadBase / $factorRendimiento;
                $costoMateriaPrima += $cantidadConMerma * (float) $d['costo_promedio_usd'];
            } elseif (!empty($d['subreceta_id'])) {
                $subId     = (int) $d['subreceta_id'];
                $subCosto  = $this->calcularCostoReceta($subId, $visited);
                $subPesoKg = max(0.0001, (float) $d['sub_peso_kg']);
                // Si la unidad es PESO (g/kg), factor_base lleva a gramos; convertimos a kg dividiendo entre 1000
                $cantidadKg = ((string) $d['unidad_tipo'] === 'PESO')
                    ? ($cantidadBase / 1000.0)
                    : (float) $d['cantidad'];

                $proporcion = $cantidadKg / $subPesoKg;
                $costoMateriaPrima += $subCosto['costo_total_usd'] * $proporcion;
            }
        }

        unset($visited[$recetaId]);

        $porcentajeCif = max(0.0, (float) $receta['porcentaje_cif']);
        $costoCif      = $costoMateriaPrima * ($porcentajeCif / 100.0);
        $costoTotal    = $costoMateriaPrima + $costoCif;

        $pesoKg    = max(0.0001, (float) $receta['peso_neto_final_kg']);
        $porciones = max(1, (int) $receta['cantidad_porciones']);

        $costoKilo    = $costoTotal / $pesoKg;
        $costoPorcion = $costoTotal / $porciones;

        $margenKg      = max(0.0, (float) $receta['margen_ganancia_kg']);
        $margenPorcion = max(0.0, (float) $receta['margen_ganancia_porcion']);

        $precioKilo    = $costoKilo * (1.0 + ($margenKg / 100.0));
        $precioPorcion = $costoPorcion * (1.0 + ($margenPorcion / 100.0));

        return [
            'costo_materia_prima_usd' => round($costoMateriaPrima, 4),
            'costo_cif_usd'           => round($costoCif, 4),
            'costo_total_usd'         => round($costoTotal, 4),
            'costo_kilo_usd'          => round($costoKilo, 4),
            'costo_porcion_usd'       => round($costoPorcion, 4),
            'precio_kilo_usd'         => round($precioKilo, 2),
            'precio_porcion_usd'      => round($precioPorcion, 2),
        ];
    }

    /**
     * Explode recursivamente una receta en sus ingredientes base totales (en g, ml o und) aplicando merma.
     *
     * @param array<int, bool> $visited
     * @return array<int, array{ingrediente_id: int, nombre: string, unidad_abrev: string, cantidad_neta: float, cantidad_con_merma: float, costo_promedio_usd: float, stock_actual: float}>
     */
    public function desglosarIngredientesTotales(int $recetaId, float $multiplicador = 1.0, array &$visited = []): array
    {
        if (isset($visited[$recetaId])) {
            throw new RuntimeException('Referencia circular detectada al desglosar sub-recetas.');
        }
        $visited[$recetaId] = true;

        $stmt = $this->db->prepare("
            SELECT
                rd.ingrediente_id,
                rd.subreceta_id,
                rd.cantidad,
                u.factor_base,
                u.tipo AS unidad_tipo,
                i.nombre AS ing_nombre,
                i.porcentaje_merma,
                i.costo_promedio_usd,
                i.stock_actual,
                ub.abreviatura AS base_abrev,
                sr.peso_neto_final_kg AS sub_peso_kg
            FROM receta_detalles rd
            INNER JOIN unidades_medida u ON u.id = rd.unidad_medida_id
            LEFT JOIN ingredientes i ON i.id = rd.ingrediente_id
            LEFT JOIN unidades_medida ub ON ub.id = i.unidad_medida_id
            LEFT JOIN recetas sr ON sr.id = rd.subreceta_id
            WHERE rd.receta_id = :receta_id
        ");
        $stmt->execute([':receta_id' => $recetaId]);
        $detalles = $stmt->fetchAll();

        $acumulado = [];

        foreach ($detalles as $d) {
            $cantidadBase = (float) $d['cantidad'] * (float) $d['factor_base'] * $multiplicador;

            if (!empty($d['ingrediente_id'])) {
                $ingId = (int) $d['ingrediente_id'];
                $merma = min(99.99, max(0.0, (float) $d['porcentaje_merma']));
                $cantConMerma = $cantidadBase / (1.0 - ($merma / 100.0));

                if (!isset($acumulado[$ingId])) {
                    $acumulado[$ingId] = [
                        'ingrediente_id'     => $ingId,
                        'nombre'             => (string) $d['ing_nombre'],
                        'unidad_abrev'       => (string) $d['base_abrev'],
                        'cantidad_neta'      => 0.0,
                        'cantidad_con_merma' => 0.0,
                        'costo_promedio_usd' => (float) $d['costo_promedio_usd'],
                        'stock_actual'       => (float) $d['stock_actual'],
                    ];
                }
                $acumulado[$ingId]['cantidad_neta']      += $cantidadBase;
                $acumulado[$ingId]['cantidad_con_merma'] += $cantConMerma;
            } elseif (!empty($d['subreceta_id'])) {
                $subId      = (int) $d['subreceta_id'];
                $subPesoKg  = max(0.0001, (float) $d['sub_peso_kg']);
                $cantidadKg = ((string) $d['unidad_tipo'] === 'PESO')
                    ? ($cantidadBase / 1000.0)
                    : ((float) $d['cantidad'] * $multiplicador);

                $subMult = $cantidadKg / $subPesoKg;
                $subItems = $this->desglosarIngredientesTotales($subId, $subMult, $visited);

                foreach ($subItems as $ingId => $subItem) {
                    if (!isset($acumulado[$ingId])) {
                        $acumulado[$ingId] = $subItem;
                    } else {
                        $acumulado[$ingId]['cantidad_neta']      += $subItem['cantidad_neta'];
                        $acumulado[$ingId]['cantidad_con_merma'] += $subItem['cantidad_con_merma'];
                    }
                }
            }
        }

        unset($visited[$recetaId]);
        return $acumulado;
    }

    /**
     * Crea una receta completa con sus ingredientes y sub-recetas en una transacción ACID.
     *
     * @param array<string, mixed> $data
     * @param array<int, array<string, mixed>> $items
     * @param array{path: string, driver: string}|null $foto
     */
    public function crearRecetaCompleta(array $data, array $items, ?array $foto = null): int
    {
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $catId  = (int) ($data['categoria_id'] ?? 0);
        $pesoKg = (float) ($data['peso_neto_final_kg'] ?? 0);
        $porc   = (int) ($data['cantidad_porciones'] ?? 1);

        if ($nombre === '' || $catId <= 0 || $pesoKg <= 0 || $porc <= 0) {
            throw new RuntimeException('Completa los campos obligatorios de la receta (nombre, categoría, peso y porciones).');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO recetas (
                    categoria_id, nombre, descripcion, instrucciones, es_subreceta,
                    peso_neto_final_kg, cantidad_porciones, porcentaje_cif,
                    margen_ganancia_kg, margen_ganancia_porcion, imagen_path, storage_driver
                ) VALUES (
                    :cat_id, :nombre, :desc, :inst, :es_sub,
                    :peso_kg, :porciones, :cif,
                    :margen_kg, :margen_porc, :img_path, :driver
                )
                RETURNING id
            ");
            $stmt->execute([
                ':cat_id'      => $catId,
                ':nombre'      => $nombre,
                ':desc'        => trim((string) ($data['descripcion'] ?? '')),
                ':inst'        => trim((string) ($data['instrucciones'] ?? '')),
                ':es_sub'      => !empty($data['es_subreceta']) ? 'true' : 'false',
                ':peso_kg'     => $pesoKg,
                ':porciones'   => $porc,
                ':cif'         => max(0.0, (float) ($data['porcentaje_cif'] ?? 15.0)),
                ':margen_kg'   => max(0.0, (float) ($data['margen_ganancia_kg'] ?? 40.0)),
                ':margen_porc' => max(0.0, (float) ($data['margen_ganancia_porcion'] ?? 50.0)),
                ':img_path'    => $foto['path'] ?? null,
                ':driver'      => $foto['driver'] ?? ($_ENV['STORAGE_DRIVER'] ?? 'supabase'),
            ]);

            $recetaId = (int) $stmt->fetchColumn();

            $detStmt = $this->db->prepare("
                INSERT INTO receta_detalles (
                    receta_id, ingrediente_id, subreceta_id, cantidad, unidad_medida_id, notas
                ) VALUES (
                    :receta_id, :ing_id, :sub_id, :cantidad, :unidad_id, :notas
                )
            ");

            foreach ($items as $item) {
                $refId    = (int) ($item['referencia_id'] ?? 0);
                $cantidad = (float) ($item['cantidad'] ?? 0);
                $unidadId = (int) ($item['unidad_medida_id'] ?? 0);
                $tipo     = strtoupper((string) ($item['tipo'] ?? 'INGREDIENTE'));

                if ($refId <= 0 || $cantidad <= 0 || $unidadId <= 0) {
                    continue;
                }

                $detStmt->execute([
                    ':receta_id' => $recetaId,
                    ':ing_id'    => $tipo === 'INGREDIENTE' ? $refId : null,
                    ':sub_id'    => $tipo === 'SUBRECETA' ? $refId : null,
                    ':cantidad'  => $cantidad,
                    ':unidad_id' => $unidadId,
                    ':notas'     => trim((string) ($item['notas'] ?? '')),
                ]);
            }

            $this->db->commit();
            return $recetaId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('Error al guardar la receta: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Actualiza la ruta y driver de la fotografía de una receta.
     */
    public function actualizarFotoReceta(int $recetaId, string $path, string $driver): void
    {
        $stmt = $this->db->prepare("
            UPDATE recetas
            SET imagen_path = :path, storage_driver = :driver
            WHERE id = :id
        ");
        $stmt->execute([
            ':path'   => $path,
            ':driver' => $driver,
            ':id'     => $recetaId,
        ]);
    }

    /**
     * Obtiene la ficha técnica operativa de cocina (sin precios) con sus ingredientes y sub-recetas.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerFichaTecnica(int $recetaId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, c.nombre AS categoria_nombre, c.linea_negocio
            FROM recetas r
            INNER JOIN categorias_receta c ON c.id = r.categoria_id
            WHERE r.id = :id AND r.activo = TRUE
        ");
        $stmt->execute([':id' => $recetaId]);
        $receta = $stmt->fetch();

        if (!$receta) {
            return null;
        }

        $detStmt = $this->db->prepare("
            SELECT
                rd.cantidad,
                rd.notas,
                u.abreviatura AS unidad_abrev,
                u.nombre AS unidad_nombre,
                i.nombre AS ingrediente_nombre,
                sr.id AS subreceta_id,
                sr.nombre AS subreceta_nombre
            FROM receta_detalles rd
            INNER JOIN unidades_medida u ON u.id = rd.unidad_medida_id
            LEFT JOIN ingredientes i ON i.id = rd.ingrediente_id
            LEFT JOIN recetas sr ON sr.id = rd.subreceta_id
            WHERE rd.receta_id = :id
            ORDER BY (rd.subreceta_id IS NULL) ASC, rd.id ASC
        ");
        $detStmt->execute([':id' => $recetaId]);
        $receta['detalles'] = $detStmt->fetchAll();

        return $receta;
    }
}
