<?php
/**
 * NotaModel
 * Materias de cada trimestre y la nota definitiva de cada misionero.
 * Escala de 1 a 20, aprueba con 10.
 */

class NotaModel extends Model {

    public const MINIMA   = 1;
    public const MAXIMA   = 20;
    public const APROBADO = 10;

    protected string $tabla = 'materias';

    public function materias(int $cohorte, int $ciclo, int $trimestre, bool $solo_activas = true): array {
        $stmt = $this->db->prepare("
            SELECT * FROM materias
            WHERE cohorte = :co AND ciclo = :ci AND trimestre = :tr" . ($solo_activas ? " AND activa = 1" : "") . "
            ORDER BY activa DESC, orden ASC, nombre ASC
        ");
        $stmt->execute([':co' => $cohorte, ':ci' => $ciclo, ':tr' => $trimestre]);
        return $stmt->fetchAll();
    }

    /** Ciclos y trimestres que ya tienen materias, para el selector. */
    public function periodos(int $cohorte): array {
        $stmt = $this->db->prepare("
            SELECT DISTINCT ciclo, trimestre FROM materias
            WHERE cohorte = :co ORDER BY ciclo, trimestre
        ");
        $stmt->execute([':co' => $cohorte]);
        return $stmt->fetchAll();
    }

    public function participantes(int $cohorte): array {
        $stmt = $this->db->prepare("
            SELECT id, nombres, apellidos, cedula FROM aspirantes
            WHERE estatus = 'aprobada' AND cohorte = :co
            ORDER BY apellidos, nombres
        ");
        $stmt->execute([':co' => $cohorte]);
        return $stmt->fetchAll();
    }

    /** [aspirante_id][materia_id] => nota */
    public function notasDe(array $materia_ids): array {
        if (!$materia_ids) return [];
        $marcas = implode(',', array_fill(0, count($materia_ids), '?'));
        $stmt = $this->db->prepare("SELECT aspirante_id, materia_id, nota FROM notas WHERE materia_id IN ($marcas)");
        $stmt->execute(array_values($materia_ids));
        $mapa = [];
        foreach ($stmt->fetchAll() as $n) {
            $mapa[$n['aspirante_id']][$n['materia_id']] = (float) $n['nota'];
        }
        return $mapa;
    }

    /**
     * Guarda la planilla completa. $notas = [aspirante_id][materia_id] => valor;
     * un valor vacío borra la nota. Todo o nada.
     */
    public function guardarPlanilla(array $notas, int $usuario_id): void {
        $upsert = $this->db->prepare("
            INSERT INTO notas (materia_id, aspirante_id, nota, actualizado_por)
            VALUES (:m, :a, :n, :u)
            ON DUPLICATE KEY UPDATE
                actualizado_por = IF(nota <> VALUES(nota), VALUES(actualizado_por), actualizado_por),
                nota = VALUES(nota)
        ");
        $borrar = $this->db->prepare("DELETE FROM notas WHERE materia_id = :m AND aspirante_id = :a");

        $this->db->beginTransaction();
        try {
            foreach ($notas as $aspirante_id => $porMateria) {
                foreach ($porMateria as $materia_id => $valor) {
                    $claves = [':m' => $materia_id, ':a' => $aspirante_id];
                    if ($valor === null) {
                        $borrar->execute($claves);
                    } else {
                        $upsert->execute($claves + [':n' => $valor, ':u' => $usuario_id]);
                    }
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function guardarMateria(array $d, int $id = 0): void {
        if ($id) {
            $this->actualizar($id, $d);
        } else {
            $this->insertar($d);
        }
    }

    /** Todas las materias de la cohorte del misionero, con su nota si ya la tiene. */
    public function boletin(int $aspirante_id, int $cohorte): array {
        $stmt = $this->db->prepare("
            SELECT m.ciclo, m.trimestre, m.nombre, m.profesor, n.nota
            FROM materias m
            LEFT JOIN notas n ON n.materia_id = m.id AND n.aspirante_id = :a
            WHERE m.cohorte = :co AND m.activa = 1
            ORDER BY m.ciclo, m.trimestre, m.orden, m.nombre
        ");
        $stmt->execute([':a' => $aspirante_id, ':co' => $cohorte]);
        return $stmt->fetchAll();
    }
}
