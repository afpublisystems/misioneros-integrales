<?php
/**
 * CoordinadoresController
 * Datos de los coordinadores y su ficha imprimible para aliados y donantes.
 */

require_once APP_PATH . '/controllers/Controller.php';

class CoordinadoresController extends Controller {

    private const CAMPOS_TEXTO = [
        'nombres', 'apellidos', 'cargo', 'presentacion', 'ciudad', 'estado',
        'iglesia', 'pastor', 'formacion', 'trayectoria', 'telefono', 'email',
    ];

    private CoordinadorModel $modelo;

    public function __construct() {
        $this->modelo = new CoordinadorModel();
    }

    // ── GET /admin/coordinadores ──────────────────────────────
    public function index(): void {
        $this->requireAnyRole(['admin', 'evaluador']);

        $this->render('admin/coordinadores', [
            'titulo'        => 'Coordinadores',
            'coordinadores' => $this->modelo->listar(),
        ], 'admin');
    }

    // ── POST /admin/coordinadores ─────────────────────────────
    public function guardar(): void {
        $this->requireAnyRole(['admin', 'evaluador']);

        $volver = '/admin/coordinadores';
        $id     = (int) ($_POST['id'] ?? 0);
        $actual = $id ? $this->modelo->porId($id) : null;
        if ($id && !$actual) {
            $this->flash('error', 'No se encontró al coordinador.');
            $this->redirigir($volver);
            return;
        }

        $datos = [];
        foreach (self::CAMPOS_TEXTO as $c) {
            $datos[$c] = trim($_POST[$c] ?? '') ?: null;
        }
        if (!$datos['nombres'] || !$datos['apellidos'] || !$datos['cargo']) {
            $this->flash('error', 'Nombres, apellidos y cargo son obligatorios.');
            $this->redirigir($volver);
            return;
        }
        if ($datos['email'] && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'El correo no es válido.');
            $this->redirigir($volver);
            return;
        }
        $anos = trim($_POST['anos_ministerio'] ?? '');
        $datos['anos_ministerio'] = $anos === '' ? null : max(0, min(99, (int) $anos));
        $datos['orden']  = max(0, min(255, (int) ($_POST['orden'] ?? 0)));
        $datos['activo'] = isset($_POST['activo']) ? 1 : 0;

        if (!empty($_FILES['foto']['name'])) {
            $foto = $this->subirFoto($_FILES['foto']);
            if ($foto === null) {
                $this->flash('error', 'La foto debe ser JPG, PNG o WEBP de máximo 5 MB.');
                $this->redirigir($volver);
                return;
            }
            $datos['foto'] = $foto;
        }

        if ($id) {
            $this->modelo->actualizar($id, $datos);
            if (isset($datos['foto']) && !empty($actual['foto'])) {
                @unlink(BASE_PATH . $actual['foto']);
            }
        } else {
            $this->modelo->insertar($datos);
        }
        $this->flash('exito', 'Datos guardados.');
        $this->redirigir($volver);
    }

    // ── GET /admin/coordinadores/ficha?id= ────────────────────
    public function ficha(): void {
        $this->requireAnyRole(['admin', 'evaluador']);

        $coordinador = $this->modelo->porId((int) ($_GET['id'] ?? 0));
        if (!$coordinador) {
            $this->redirigir('/admin/coordinadores');
            return;
        }
        $this->renderParcial('admin/ficha_coordinador', ['c' => $coordinador]);
    }

    private function subirFoto(array $file): ?string {
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) return null;
        // La extensión sale del tipo real del archivo, no del nombre
        $extensiones = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset($extensiones[$mime])) return null;

        $dir = BASE_PATH . '/public/uploads/coordinadores/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $nombre = 'coord_' . bin2hex(random_bytes(8)) . '.' . $extensiones[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . $nombre)) return null;
        return '/public/uploads/coordinadores/' . $nombre;
    }
}
