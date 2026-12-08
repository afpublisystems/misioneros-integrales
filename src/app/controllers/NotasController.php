<?php
/**
 * NotasController
 * Planilla de notas definitivas por trimestre, materias y boletín.
 * El misionero ve las suyas desde /candidato/notas (CandidatoController).
 */

require_once APP_PATH . '/controllers/Controller.php';

class NotasController extends Controller {

    private NotaModel $modelo;

    public function __construct() {
        $this->modelo = new NotaModel();
    }

    // ── GET /admin/notas ──────────────────────────────────────
    public function index(): void {
        $this->requireAnyRole(['admin', 'evaluador']);

        [$cohorte, $ciclo, $trimestre] = $this->periodo();
        $materias = $this->modelo->materias($cohorte, $ciclo, $trimestre, false);
        $activas  = array_filter($materias, fn($m) => $m['activa']);

        $this->render('admin/notas', [
            'titulo'        => 'Notas',
            'cohorte'       => $cohorte,
            'ciclo'         => $ciclo,
            'trimestre'     => $trimestre,
            'periodos'      => $this->modelo->periodos($cohorte),
            'materias'      => $materias,
            'activas'       => $activas,
            'participantes' => $this->modelo->participantes($cohorte),
            'notas'         => $this->modelo->notasDe(array_column($activas, 'id')),
        ], 'admin');
    }

    // ── POST /admin/notas ─────────────────────────────────────
    public function guardar(): void {
        $this->requireAnyRole(['admin', 'evaluador']);

        [$cohorte, $ciclo, $trimestre] = $this->periodo($_POST);
        $volver = "/admin/notas?cohorte=$cohorte&ciclo=$ciclo&trimestre=$trimestre";

        // Solo se aceptan materias activas del periodo y participantes de la cohorte
        $materias = array_column($this->modelo->materias($cohorte, $ciclo, $trimestre), 'id');
        $personas = array_column($this->modelo->participantes($cohorte), 'id');

        $limpias = [];
        foreach ((array) ($_POST['nota'] ?? []) as $aspirante_id => $porMateria) {
            if (!in_array((int) $aspirante_id, $personas)) continue;
            foreach ((array) $porMateria as $materia_id => $valor) {
                if (!in_array((int) $materia_id, $materias)) continue;
                $valor = str_replace(',', '.', trim((string) $valor));
                if ($valor === '') {
                    $limpias[(int) $aspirante_id][(int) $materia_id] = null;
                    continue;
                }
                if (!is_numeric($valor) || $valor < NotaModel::MINIMA || $valor > NotaModel::MAXIMA) {
                    $this->flash('error', 'Las notas van de ' . NotaModel::MINIMA . ' a ' . NotaModel::MAXIMA . '. No se guardó nada; revisa la planilla.');
                    $this->redirigir($volver);
                    return;
                }
                $limpias[(int) $aspirante_id][(int) $materia_id] = round((float) $valor, 2);
            }
        }

        $this->modelo->guardarPlanilla($limpias, (int) $_SESSION['usuario_id']);
        $this->flash('exito', 'Notas guardadas.');
        $this->redirigir($volver);
    }

    // ── POST /admin/notas/materia ─────────────────────────────
    public function guardarMateria(): void {
        $this->requireAnyRole(['admin', 'evaluador']);

        [$cohorte, $ciclo, $trimestre] = $this->periodo($_POST);
        $volver = "/admin/notas?cohorte=$cohorte&ciclo=$ciclo&trimestre=$trimestre";
        $nombre = trim($_POST['nombre'] ?? '');

        if ($nombre === '') {
            $this->flash('error', 'La materia necesita un nombre.');
            $this->redirigir($volver);
            return;
        }

        try {
            $this->modelo->guardarMateria([
                'cohorte'   => $cohorte,
                'ciclo'     => $ciclo,
                'trimestre' => $trimestre,
                'nombre'    => $nombre,
                'profesor'  => trim($_POST['profesor'] ?? '') ?: null,
                'orden'     => max(0, min(255, (int) ($_POST['orden'] ?? 0))),
                'activa'    => isset($_POST['activa']) ? 1 : 0,
            ], (int) ($_POST['id'] ?? 0));
            $this->flash('exito', 'Materia guardada.');
        } catch (PDOException $e) {
            $this->flash('error', 'Esa materia ya existe en este trimestre.');
        }
        $this->redirigir($volver);
    }

    // ── GET /admin/notas/boletin?aspirante_id= ────────────────
    public function boletin(): void {
        $this->requireAnyRole(['admin', 'evaluador']);

        $aspirante = (new AspiranteModel())->porId((int) ($_GET['aspirante_id'] ?? 0));
        if (!$aspirante) {
            $this->flash('error', 'No se encontró al participante.');
            $this->redirigir('/admin/notas');
            return;
        }

        $this->render('admin/notas_boletin', [
            'titulo'    => 'Boletín de ' . $aspirante['nombres'],
            'aspirante' => $aspirante,
            'notas'     => $this->modelo->boletin((int) $aspirante['id'], (int) $aspirante['cohorte']),
            'volver'    => $this->safeRedirect($_GET['volver'] ?? '', '/admin/notas'),
        ], 'impresion');
    }

    /**
     * Cohorte, ciclo y trimestre pedidos; si no vienen, la cohorte que está
     * cursando y el último trimestre que ya tiene materias.
     */
    private function periodo(?array $fuente = null): array {
        $fuente  ??= $_GET;
        $cohorte = max(1, (int) ($fuente['cohorte'] ?? 1));
        if (isset($fuente['ciclo'], $fuente['trimestre'])) {
            return [$cohorte, max(1, min(3, (int) $fuente['ciclo'])), max(1, min(3, (int) $fuente['trimestre']))];
        }
        $ultimo = array_slice($this->modelo->periodos($cohorte), -1)[0] ?? ['ciclo' => 1, 'trimestre' => 1];
        return [$cohorte, (int) $ultimo['ciclo'], (int) $ultimo['trimestre']];
    }
}
