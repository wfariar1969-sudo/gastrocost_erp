<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Modelo de encargos navideños y repostería, control de abonos y consolidado de compras.
 */
final class PedidoModel
{
    private PDO $db;
    private RecetaModel $recetaModel;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->recetaModel = new RecetaModel();
    }

    /**
     * Lista todos los pedidos con datos de cliente, resumen de producto y saldo pendiente.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPedidos(): array
    {
        $sql = "
            SELECT
                p.*,
                c.nombre AS cliente_nombre,
                c.telefono AS cliente_telefono,
                (p.total_usd - p.abonado_usd) AS saldo_usd,
                COALESCE(
                    STRING_AGG(
                        CONCAT(r.nombre, ' (', pd.cantidad, ' ', pd.modalidad_venta, ')'),
                        ', '
                    ),
                    ''
                ) AS resumen_items
            FROM pedidos p
            INNER JOIN clientes c ON c.id = p.cliente_id
            LEFT JOIN pedido_detalles pd ON pd.pedido_id = p.id
            LEFT JOIN recetas r ON r.id = pd.receta_id
            GROUP BY p.id, c.nombre, c.telefono
            ORDER BY
                CASE p.estado
                    WHEN 'PENDIENTE' THEN 1
                    WHEN 'EN_PRODUCCION' THEN 2
                    WHEN 'LISTO' THEN 3
                    WHEN 'ENTREGADO' THEN 4
                    ELSE 5
                END,
                p.fecha_entrega ASC
        ";

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Registra un nuevo encargo de cliente con su ítem principal y abono inicial opcional.
     *
     * @param array<string, mixed> $tasaActiva
     */
    public function crearPedido(
        string $clienteNombre,
        string $clienteTelefono,
        string $clienteDireccion,
        string $fechaEntrega,
        int $recetaId,
        string $modalidadVenta,
        float $cantidad,
        float $abonoUsd,
        string $metodoPago,
        array $tasaActiva,
        string $observaciones = ''
    ): string {
        if ($clienteNombre === '' || $recetaId <= 0 || $cantidad <= 0 || $fechaEntrega === '') {
            throw new RuntimeException('Faltan datos obligatorios para registrar el encargo.');
        }

        $modalidad = strtoupper($modalidadVenta) === 'KILO' ? 'KILO' : 'PORCION';
        $costos = $this->recetaModel->calcularCostoReceta($recetaId);
        $precioUnitario = $modalidad === 'KILO'
            ? $costos['precio_kilo_usd']
            : $costos['precio_porcion_usd'];

        $totalUsd = round($precioUnitario * $cantidad, 2);
        $abonoReal = min($totalUsd, max(0.0, round($abonoUsd, 2)));
        $tasaBs = (float) ($tasaActiva['valor_bs'] ?? 1.0);
        $numeroPedido = 'ENC-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $this->db->beginTransaction();
        try {
            // Buscar cliente por nombre o crear uno nuevo
            $cliStmt = $this->db->prepare("SELECT id FROM clientes WHERE LOWER(nombre) = LOWER(:nombre) LIMIT 1");
            $cliStmt->execute([':nombre' => $clienteNombre]);
            $clienteId = $cliStmt->fetchColumn();

            if (!$clienteId) {
                $insCli = $this->db->prepare("
                    INSERT INTO clientes (nombre, telefono, direccion)
                    VALUES (:nombre, :tel, :dir)
                    RETURNING id
                ");
                $insCli->execute([
                    ':nombre' => $clienteNombre,
                    ':tel'    => $clienteTelefono,
                    ':dir'    => $clienteDireccion,
                ]);
                $clienteId = (int) $insCli->fetchColumn();
            } else {
                $clienteId = (int) $clienteId;
            }

            $pedStmt = $this->db->prepare("
                INSERT INTO pedidos (
                    numero_pedido, cliente_id, fecha_entrega, estado,
                    total_usd, abonado_usd, tasa_cambio_referencia, observaciones
                ) VALUES (
                    :num, :cli_id, :entrega, 'PENDIENTE',
                    :total, :abonado, :tasa, :obs
                )
                RETURNING id
            ");
            $pedStmt->execute([
                ':num'     => $numeroPedido,
                ':cli_id'  => $clienteId,
                ':entrega' => $fechaEntrega,
                ':total'   => $totalUsd,
                ':abonado' => $abonoReal,
                ':tasa'    => $tasaBs,
                ':obs'     => $observaciones,
            ]);
            $pedidoId = (int) $pedStmt->fetchColumn();

            $detStmt = $this->db->prepare("
                INSERT INTO pedido_detalles (
                    pedido_id, receta_id, modalidad_venta, cantidad, precio_unitario_usd, subtotal_usd
                ) VALUES (
                    :ped_id, :rec_id, :mod, :cant, :precio, :sub
                )
            ");
            $detStmt->execute([
                ':ped_id' => $pedidoId,
                ':rec_id' => $recetaId,
                ':mod'    => $modalidad,
                ':cant'   => $cantidad,
                ':precio' => $precioUnitario,
                ':sub'    => $totalUsd,
            ]);

            if ($abonoReal > 0) {
                $pagoStmt = $this->db->prepare("
                    INSERT INTO pedido_pagos (
                        pedido_id, monto_usd, monto_bs, tasa_aplicada, metodo_pago, referencia
                    ) VALUES (
                        :ped_id, :usd, :bs, :tasa, :metodo, 'Abono inicial'
                    )
                ");
                $pagoStmt->execute([
                    ':ped_id' => $pedidoId,
                    ':usd'    => $abonoReal,
                    ':bs'     => round($abonoReal * $tasaBs, 2),
                    ':tasa'   => $tasaBs,
                    ':metodo' => $metodoPago !== '' ? $metodoPago : 'Efectivo USD',
                ]);
            }

            $this->db->commit();
            return $numeroPedido;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('Error al registrar el pedido: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Registra un abono parcial o total a un pedido existente en transacción ACID.
     *
     * @param array<string, mixed> $tasaActiva
     */
    public function registrarAbono(
        int $pedidoId,
        float $montoUsd,
        string $metodoPago,
        string $referencia,
        array $tasaActiva
    ): void {
        if ($pedidoId <= 0 || $montoUsd <= 0) {
            throw new RuntimeException('El monto del abono debe ser mayor a cero.');
        }

        $tasaBs = (float) ($tasaActiva['valor_bs'] ?? 1.0);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                SELECT total_usd, abonado_usd
                FROM pedidos
                WHERE id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $pedidoId]);
            $pedido = $stmt->fetch();

            if (!$pedido) {
                throw new RuntimeException('Pedido no encontrado.');
            }

            $saldo = (float) $pedido['total_usd'] - (float) $pedido['abonado_usd'];
            if ($montoUsd > $saldo + 0.01) {
                throw new RuntimeException('El abono excede el saldo pendiente ($' . number_format($saldo, 2) . ').');
            }

            $pagoStmt = $this->db->prepare("
                INSERT INTO pedido_pagos (
                    pedido_id, monto_usd, monto_bs, tasa_aplicada, metodo_pago, referencia
                ) VALUES (
                    :ped_id, :usd, :bs, :tasa, :metodo, :ref
                )
            ");
            $pagoStmt->execute([
                ':ped_id' => $pedidoId,
                ':usd'    => $montoUsd,
                ':bs'     => round($montoUsd * $tasaBs, 2),
                ':tasa'   => $tasaBs,
                ':metodo' => $metodoPago !== '' ? $metodoPago : 'Pago Móvil',
                ':ref'    => $referencia,
            ]);

            $upd = $this->db->prepare("
                UPDATE pedidos
                SET abonado_usd = abonado_usd + :monto
                WHERE id = :id
            ");
            $upd->execute([
                ':monto' => $montoUsd,
                ':id'    => $pedidoId,
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('Error al registrar abono: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Cambia el estado operativo de un encargo.
     */
    public function actualizarEstado(int $pedidoId, string $estado): void
    {
        $permitidos = ['PENDIENTE', 'EN_PRODUCCION', 'LISTO', 'ENTREGADO', 'CANCELADO'];
        if (!in_array($estado, $permitidos, true)) {
            throw new RuntimeException('Estado de pedido no permitido.');
        }

        $stmt = $this->db->prepare("UPDATE pedidos SET estado = :estado WHERE id = :id");
        $stmt->execute([
            ':estado' => $estado,
            ':id'     => $pedidoId,
        ]);
    }

    /**
     * Consolida todos los insumos necesarios para cumplir con los pedidos PENDIENTES y EN_PRODUCCION,
     * comparándolos contra el stock actual para generar la lista de compras.
     *
     * @return array<int, array<string, mixed>>
     */
    public function consolidarInsumosPedidosPendientes(): array
    {
        $sql = "
            SELECT
                pd.receta_id,
                pd.modalidad_venta,
                pd.cantidad,
                r.peso_neto_final_kg,
                r.cantidad_porciones
            FROM pedido_detalles pd
            INNER JOIN pedidos p ON p.id = pd.pedido_id
            INNER JOIN recetas r ON r.id = pd.receta_id
            WHERE p.estado IN ('PENDIENTE', 'EN_PRODUCCION')
        ";
        $detalles = $this->db->query($sql)->fetchAll();

        $consolidado = [];

        foreach ($detalles as $d) {
            $multiplicador = ((string) $d['modalidad_venta'] === 'KILO')
                ? ((float) $d['cantidad'] / max(0.0001, (float) $d['peso_neto_final_kg']))
                : ((float) $d['cantidad'] / max(1, (int) $d['cantidad_porciones']));

            $insumos = $this->recetaModel->desglosarIngredientesTotales((int) $d['receta_id'], $multiplicador);

            foreach ($insumos as $ingId => $item) {
                if (!isset($consolidado[$ingId])) {
                    $consolidado[$ingId] = [
                        'ingrediente_id'     => $ingId,
                        'nombre'             => $item['nombre'],
                        'unidad_abrev'       => $item['unidad_abrev'],
                        'requerido'          => 0.0,
                        'stock_actual'       => $item['stock_actual'],
                        'costo_promedio_usd' => $item['costo_promedio_usd'],
                    ];
                }
                $consolidado[$ingId]['requerido'] += $item['cantidad_con_merma'];
            }
        }

        foreach ($consolidado as &$row) {
            $faltante = max(0.0, $row['requerido'] - $row['stock_actual']);
            $row['faltante']             = $faltante;
            $row['costo_faltante_usd']   = round($faltante * $row['costo_promedio_usd'], 2);
        }
        unset($row);

        usort($consolidado, fn(array $a, array $b): int => $b['faltante'] <=> $a['faltante']);

        return $consolidado;
    }
}
