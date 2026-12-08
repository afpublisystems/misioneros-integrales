<?php
/**
 * CoordinadorModel
 * Coordinadores del programa, con los datos de su ficha para aliados.
 */

class CoordinadorModel extends Model {

    protected string $tabla = 'coordinadores';

    public function listar(): array {
        return $this->db->query("SELECT * FROM coordinadores ORDER BY activo DESC, orden ASC, apellidos ASC")->fetchAll();
    }
}
