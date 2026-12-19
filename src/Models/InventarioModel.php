<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Modelo de gestión de inventario, costo promedio ponderado USD y registro de insumos.
 */
final class InventarioModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Lista todos los ingredientes activos con su unidad base y estado de stock.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarIngredientes(): array
    {
        $sql = "
            SELECT
                i.*,
                u.nombre AS unidad_nombre,
                u.abreviatura AS unidad_abrev,
                u.tipo AS unidad_tipo,
                (i.stock_actual <= i.stock_minimo) AS alerta_stock_bajo
            FROM ingredientes i
            INNER JOIN unidades_medida u ON u.id = i.unidad_medida_id
            WHERE i.activo = TRUE
            ORDER BY (i.stock_actual <= i.stock_minimo) DESC, i.nombre ASC
        ";

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Registra un nuevo ingrediente convirtiendo opcionalmente su costo de presentación (Kg/L) a unidad base (g/ml/und).
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $tasaActiva
     */
    public function crearIngrediente(array $data, array $tasaActiva): int
    {
        $nombre          = trim((string) ($data['nombre'] ?? ''));
        $codigo          = trim((string) ($data['codigo'] ?? ''));
        $unidadId        = (int) ($data['unidad_medida_id'] ?? 0);
        $factorPresent   = max(1.0, (float) ($data['factor_presentacion'] ?? 1));
        $stockInicial    = max(0.0, (float) ($data['stock_inicial'] ?? 0)) * $factorPresent;
        $stockMinimo     = max(0.0, (float) ($data['stock_minimo'] ?? 0)) * $factorPresent;
        $costoPresUsd    = max(0.0, (float) ($data['costo_presentacion_usd'] ?? 0));
        $porcentajeMerma = min(99.99, max(0.0, (float) ($data['porcentaje_merma'] ?? 0)));

        if ($nombre === '' || $unidadId <= 0) {
            throw new RuntimeException('El nombre y la unidad de medida del ingrediente son obligatorios.');
        }

        $costoBaseUsd = $costoPresUsd / $factorPresent;
        $tasaBs       = (float) ($tasaActiva['valor_bs'] ?? 1.0);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO ingredientes (
                    codigo, nombre, unidad_medida_id, stock_actual, stock_minimo,
                    costo_promedio_usd, porcentaje_merma
                ) VALUES (
                    :codigo, :nombre, :unidad_id, :stock_actual, :stock_minimo,
                    :costo_promedio, :merma
                )
                RETURNING id
            ");
            $stmt->execute([
                ':codigo'         => $codigo !== '' ? $codigo : null,
                ':nombre'         => $nombre,
                ':unidad_id'      => $unidadId,
                ':stock_actual'   => $stockInicial,
                ':stock_minimo'   => $stockMinimo,
                ':costo_promedio' => $costoBaseUsd,
                ':merma'          => $porcentajeMerma,
            ]);

            $ingredienteId = (int) $stmt->fetchColumn();

            if ($stockInicial > 0) {
                $mov = $this->db->prepare("
                    INSERT INTO movimientos_inventario (
                        ingrediente_id, tipo_movimiento, cantidad, costo_unitario_usd, tasa_cambio_bs, referencia
                    ) VALUES (
                        :ing_id, 'ENTRADA_COMPRA', :cantidad, :costo_unit, :tasa_bs, :referencia
                    )
                ");
                $mov->execute([
                    ':ing_id'     => $ingredienteId,
                    ':cantidad'   => $stockInicial,
                    ':costo_unit' => $costoBaseUsd,
                    ':tasa_bs'    => $tasaBs,
                    ':referencia' => 'Inventario inicial',
                ]);
            }

            $this->db->commit();
            return $ingredienteId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('No se pudo crear el ingrediente: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Registra una entrada por compra y recalcula el costo promedio ponderado en USD de forma atómica.
     *
     * @param array<string, mixed> $tasaActiva
     */
    public function registrarEntradaCompra(
        int $ingredienteId,
        float $cantidadPresentacion,
        float $factorConversion,
        float $costoTotalUsd,
        array $tasaActiva,
        string $referencia = ''
    ): void {
        if ($ingredienteId <= 0 || $cantidadPresentacion <= 0 || $factorConversion <= 0 || $costoTotalUsd < 0) {
            throw new RuntimeException('Datos inválidos para registrar la compra.');
        }

        $cantidadBase = $cantidadPresentacion * $factorConversion;
        $costoUnitEntradaUsd = $costoTotalUsd / $cantidadBase;
        $tasaBs = (float) ($tasaActiva['valor_bs'] ?? 1.0);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                SELECT stock_actual, costo_promedio_usd
                FROM ingredientes
                WHERE id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $ingredienteId]);
            $actual = $stmt->fetch();

            if (!$actual) {
                throw new RuntimeException('Ingrediente no encontrado.');
            }

            $stockAnterior = max(0.0, (float) $actual['stock_actual']);
            $costoAnterior = (float) $actual['costo_promedio_usd'];
            $nuevoStock    = $stockAnterior + $cantidadBase;

            // Costo promedio ponderado en USD
            $nuevoCostoPromedio = $nuevoStock > 0
                ? (($stockAnterior * $costoAnterior) + $costoTotalUsd) / $nuevoStock
                : $costoUnitEntradaUsd;

            $upd = $this->db->prepare("
                UPDATE ingredientes
                SET stock_actual = :stock,
                    costo_promedio_usd = :costo
                WHERE id = :id
            ");
            $upd->execute([
                ':stock' => $nuevoStock,
                ':costo' => $nuevoCostoPromedio,
                ':id'    => $ingredienteId,
            ]);

            $mov = $this->db->prepare("
                INSERT INTO movimientos_inventario (
                    ingrediente_id, tipo_movimiento, cantidad, costo_unitario_usd, tasa_cambio_bs, referencia
                ) VALUES (
                    :ing_id, 'ENTRADA_COMPRA', :cantidad, :costo_unit, :tasa_bs, :referencia
                )
            ");
            $mov->execute([
                ':ing_id'     => $ingredienteId,
                ':cantidad'   => $cantidadBase,
                ':costo_unit' => $costoUnitEntradaUsd,
                ':tasa_bs'    => $tasaBs,
                ':referencia' => $referencia !== '' ? $referencia : 'Compra de reposición',
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('Error al registrar entrada de compra: ' . $e->getMessage(), 0, $e);
        }
    }
}
