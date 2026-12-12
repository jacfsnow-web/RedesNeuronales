<?php
/**
 * ============================================================================
 * CONTROLADOR DE PERIODOS ACADEMICOS
 * ============================================================================
 */

class PeriodosController
{
    private static $tabla = 'periodos_academicos';

    public static function obtener_lista($pagina = 1, $registros_por_pagina = 10)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            $total = (int)ConexionBD::obtener_valor("SELECT COUNT(*) FROM " . self::$tabla);

            require_once __DIR__ . '/../includes/pagination.php';
            $paginator = new Paginator($total, $registros_por_pagina, $pagina);

            $sql = "SELECT * FROM " . self::$tabla . " ORDER BY es_actual DESC, fecha_inicio DESC LIMIT ? OFFSET ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$paginator->obtener_limit(), $paginator->obtener_offset()]);
            $periodos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return ['periodos' => $periodos, 'total' => $total, 'paginator' => $paginator];
        } catch (Exception $e) {
            return ['periodos' => [], 'total' => 0, 'paginator' => null, 'error' => $e->getMessage()];
        }
    }

    public static function obtener_por_id($id_periodo)
    {
        try {
            $sql = "SELECT * FROM " . self::$tabla . " WHERE id_periodo = ?";
            return ConexionBD::obtener_fila($sql, [$id_periodo]) ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    public static function obtener_actual()
    {
        try {
            $sql = "SELECT * FROM " . self::$tabla . " WHERE es_actual = TRUE LIMIT 1";
            return ConexionBD::obtener_fila($sql) ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    public static function crear($datos)
    {
        try {
            $errores = [];
            if (empty($datos['nombre_periodo'])) $errores[] = 'El nombre es requerido';
            if (empty($datos['fecha_inicio'])) $errores[] = 'La fecha de inicio es requerida';
            if (empty($datos['fecha_fin'])) $errores[] = 'La fecha de fin es requerida';
            if (!empty($datos['fecha_inicio']) && !empty($datos['fecha_fin']) && $datos['fecha_inicio'] >= $datos['fecha_fin']) {
                $errores[] = 'La fecha de inicio debe ser menor que la fecha de fin';
            }

            if (!empty($errores)) {
                return ['exito' => false, 'mensaje' => implode(', ', $errores), 'id' => null];
            }

            $conexion = ConexionBD::obtener_conexion();
            $es_actual = !empty($datos['es_actual']) ? 1 : 0;

            if ($es_actual) {
                $conexion->prepare("UPDATE " . self::$tabla . " SET es_actual = FALSE WHERE es_actual = TRUE")->execute();
            }

            $sql = "INSERT INTO " . self::$tabla . " (nombre_periodo, fecha_inicio, fecha_fin, estado, es_actual)
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                $datos['nombre_periodo'],
                $datos['fecha_inicio'],
                $datos['fecha_fin'],
                !empty($datos['estado']) ? $datos['estado'] : 'activo',
                $es_actual
            ]);

            $id = (int)$conexion->lastInsertId();
            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id, 'crear', json_encode($datos), $_SESSION['id_usuario'] ?? 0);
            return ['exito' => true, 'mensaje' => 'Periodo creado correctamente', 'id' => $id];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al crear periodo: ' . $e->getMessage(), 'id' => null];
        }
    }

    public static function actualizar($id_periodo, $datos)
    {
        try {
            $periodo = self::obtener_por_id($id_periodo);
            if (!$periodo) {
                return ['exito' => false, 'mensaje' => 'Periodo no encontrado'];
            }

            $errores = [];
            if (!empty($datos['fecha_inicio']) && !empty($datos['fecha_fin']) && $datos['fecha_inicio'] >= $datos['fecha_fin']) {
                $errores[] = 'La fecha de inicio debe ser menor que la fecha de fin';
            }
            if (!empty($errores)) {
                return ['exito' => false, 'mensaje' => implode(', ', $errores)];
            }

            $conexion = ConexionBD::obtener_conexion();
            $campos = [];
            $valores = [];

            if (isset($datos['nombre_periodo'])) { $campos[] = "nombre_periodo = ?"; $valores[] = $datos['nombre_periodo']; }
            if (isset($datos['fecha_inicio'])) { $campos[] = "fecha_inicio = ?"; $valores[] = $datos['fecha_inicio']; }
            if (isset($datos['fecha_fin'])) { $campos[] = "fecha_fin = ?"; $valores[] = $datos['fecha_fin']; }
            if (isset($datos['estado'])) { $campos[] = "estado = ?"; $valores[] = $datos['estado']; }

            $es_actual = !empty($datos['es_actual']) ? 1 : 0;
            if ($es_actual && !$periodo['es_actual']) {
                $conexion->prepare("UPDATE " . self::$tabla . " SET es_actual = FALSE WHERE es_actual = TRUE")->execute();
            }
            $campos[] = "es_actual = ?";
            $valores[] = $es_actual;

            $valores[] = $id_periodo;
            $sql = "UPDATE " . self::$tabla . " SET " . implode(', ', $campos) . " WHERE id_periodo = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($valores);

            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_periodo, 'actualizar', json_encode($datos), $_SESSION['id_usuario'] ?? 0);
            return ['exito' => true, 'mensaje' => 'Periodo actualizado correctamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al actualizar: ' . $e->getMessage()];
        }
    }

    public static function eliminar($id_periodo)
    {
        try {
            $conexion = ConexionBD::obtener_conexion();
            // Verificar si tiene grupos asociados
            $sql = "SELECT COUNT(*) FROM grupos WHERE id_periodo = ?";
            $count = ConexionBD::obtener_valor($sql, [$id_periodo]);
            if ($count) {
                return ['exito' => false, 'mensaje' => 'No se puede eliminar: el periodo tiene grupos asociados. Cambie el estado a cerrado.'];
            }

            $sql = "DELETE FROM " . self::$tabla . " WHERE id_periodo = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$id_periodo]);

            require_once __DIR__ . '/../includes/helpers.php';
            registrar_auditoria(self::$tabla, $id_periodo, 'eliminar', '', $_SESSION['id_usuario'] ?? 0);
            return ['exito' => true, 'mensaje' => 'Periodo eliminado correctamente'];
        } catch (Exception $e) {
            return ['exito' => false, 'mensaje' => 'Error al eliminar: ' . $e->getMessage()];
        }
    }
}
