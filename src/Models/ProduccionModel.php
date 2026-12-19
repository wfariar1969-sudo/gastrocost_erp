<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Modelo de órdenes de producción con validación y descuento atómico de inventario.
 */
final class ProduccionModel
{
    private PDO $db;
    private RecetaModel $recetaModel;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->recetaModel = new RecetaModel();
    }

    /**
     * Lista el historial de órdenes de producción ordenadas de la más reciente a la más antigua.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarOrdenes(): array
    {
        $sql = "
            SELECT op.*, r.nombre AS receta_nombre, c.nombre AS categoria_nombre
            FROM ordenes_produccion op
            INNER JOIN recetas r ON r.id = op.receta_id
            INNER JOIN categorias_receta c ON c.id = r.categoria_id
            ORDER BY op.fecha_produccion DESC, op.id DESC
            LIMIT 100
        ";

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Ejecuta una orden de producción descontando en transacción ACID todos los ingredientes
     * (incluyendo sub-recetas recursivas y merma) y registrando el movimiento de salida.
     *
     * @param array<string, mixed> $tasaActiva
     */
    public function ejecutarOrdenProduccion(
        int $recetaId,
        float $multiplicador,
        array $tasaActiva,
        string $observaciones = ''
    ): string {
        if ($recetaId <= 0 || $multiplicador <= 0) {
            throw new RuntimeException('Receta o multiplicador de lote inválido.');
        }

        $recetaStmt = $this->db->prepare("
            SELECT id, nombre, peso_neto_final_kg, cantidad_porciones
            FROM recetas
            WHERE id = :id AND activo = TRUE
        ");
        $recetaStmt->execute([':id' => $recetaId]);
        $receta = $recetaStmt->fetch();

        if (!$receta) {
            throw new RuntimeException('La receta seleccionada no existe o está inactiva.');
        }

        $costos = $this->recetaModel->calcularCostoReceta($recetaId);
        $insumosRequeridos = $this->recetaModel->desglosarIngredientesTotales($recetaId, $multiplicador);
        $tasaBs = (float) ($tasaActiva['valor_bs'] ?? 1.0);
        $codigoLote = 'LOT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $this->db->beginTransaction();
        try {
            $lockStmt = $this->db->prepare("
                SELECT id, nombre, stock_actual, costo_promedio_usd
                FROM ingredientes
                WHERE id = :id
                FOR UPDATE
            ");
            $updStockStmt = $this->db->prepare("
                UPDATE ingredientes
                SET stock_actual = stock_actual - :cantidad
                WHERE id = :id
            ");
            $movStmt = $this->db->prepare("
                INSERT INTO movimientos_inventario (
                    ingrediente_id, tipo_movimiento, cantidad, costo_unitario_usd, tasa_cambio_bs, referencia
                ) VALUES (
                    :ing_id, 'SALIDA_PRODUCCION', :cantidad, :costo_unit, :tasa_bs, :referencia
                )
            ");

            foreach ($insumosRequeridos as $ingId => $req) {
                $lockStmt->execute([':id' => $ingId]);
                $ingDb = $lockStmt->fetch();

                if (!$ingDb) {
                    throw new RuntimeException("Ingrediente ID {$ingId} no encontrado.");
                }

                $disponible = (float) $ingDb['stock_actual'];
                $necesario  = (float) $req['cantidad_con_merma'];

                if ($disponible + 0.0001 < $necesario) {
                    throw new RuntimeException(sprintf(
                        'Stock insuficiente de "%s": se requieren %.2f %s (con merma) y hay %.2f %s.',
                        $req['nombre'],
                        $necesario,
                        $req['unidad_abrev'],
                        $disponible,
                        $req['unidad_abrev']
                    ));
                }

                $updStockStmt->execute([
                    ':cantidad' => $necesario,
                    ':id'       => $ingId,
                ]);

                $movStmt->execute([
                    ':ing_id'     => $ingId,
                    ':cantidad'   => $necesario,
                    ':costo_unit' => (float) $ingDb['costo_promedio_usd'],
                    ':tasa_bs'    => $tasaBs,
                    ':referencia' => "Producción {$codigoLote} ({$receta['nombre']})",
                ]);
            }

            $pesoProducido = (float) $receta['peso_neto_final_kg'] * $multiplicador;
            $porcionesProd = (int) round((float) $receta['cantidad_porciones'] * $multiplicador);
            $costoTotalLote = $costos['costo_total_usd'] * $multiplicador;

            $ordStmt = $this->db->prepare("
                INSERT INTO ordenes_produccion (
                    codigo_lote, receta_id, multiplicador_receta, cantidad_producida_kg,
                    porciones_producidas, costo_total_usd, tasa_cambio_bs, estado, observaciones
                ) VALUES (
                    :lote, :receta_id, :mult, :peso_kg, :porciones, :costo_usd, :tasa_bs, 'COMPLETADA', :obs
                )
            ");
            $ordStmt->execute([
                ':lote'      => $codigoLote,
                ':receta_id' => $recetaId,
                ':mult'      => $multiplicador,
                ':peso_kg'   => $pesoProducido,
                ':porciones' => max(1, $porcionesProd),
                ':costo_usd' => $costoTotalLote,
                ':tasa_bs'   => $tasaBs,
                ':obs'       => $observaciones,
            ]);

            $this->db->commit();
            return $codigoLote;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException($e->getMessage(), 0, $e);
        }
    }
}
