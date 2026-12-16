<?php
/**
 * AdminController
 * Panel de administración CNBV/DIME
 * Roles permitidos: admin, evaluador
 */

require_once APP_PATH . '/controllers/Controller.php';
require_once APP_PATH . '/models/AspiranteModel.php';
require_once APP_PATH . '/models/UsuarioModel.php';
require_once APP_PATH . '/models/PagoModel.php';
require_once APP_PATH . '/models/GastoModel.php';
require_once APP_PATH . '/models/IngresoModel.php';
require_once APP_PATH . '/models/PrestamoModel.php';
require_once APP_PATH . '/models/FinanzasModel.php';
require_once APP_PATH . '/models/PresupuestoModel.php';
require_once APP_PATH . '/models/EnlaceCajaModel.php';
require_once APP_PATH . '/helpers/TestScorer.php';

class AdminController extends Controller {

    private AspiranteModel $aspirantes;

    public function __construct() {
        $this->aspirantes = new AspiranteModel();
    }

    // ── GET /admin ────────────────────────────────────────────
    public function dashboard(): void {
        $this->requireAdminOEvaluador();

        $db = Database::getConnection();

        // KPIs generales
        $kpis = [
            'total'       => $this->contarPorEstatus(''),
            'borrador'    => $this->contarPorEstatus('borrador'),
            'enviada'     => $this->contarPorEstatus('enviada'),
            'en_revision' => $this->contarPorEstatus('en_revision'),
            'aprobada'    => $this->contarPorEstatus('aprobada'),
            'rechazada'   => $this->contarPorEstatus('rechazada'),
        ];

        // Últimos 5 aspirantes registrados
        $stmt = $db->prepare("
            SELECT a.id, a.nombres, a.apellidos, a.ciudad_origen, a.estado_origen,
                   a.iglesia, a.estatus, a.created_at, u.email
            FROM aspirantes a
            LEFT JOIN usuarios u ON u.id = a.usuario_id
            ORDER BY a.created_at DESC
            LIMIT 5
        ");
        $stmt->execute();
        $recientes = $stmt->fetchAll();

        // Distribución por estado
        $stmt2 = $db->prepare("
            SELECT estado_origen, COUNT(*) AS total
            FROM aspirantes
            GROUP BY estado_origen
            ORDER BY total DESC
            LIMIT 8
        ");
        $stmt2->execute();
        $por_estado = $stmt2->fetchAll();

        $this->render('admin/dashboard', [
            'titulo'     => 'Panel de Administración',
            'kpis'       => $kpis,
            'recientes'  => $recientes,
            'por_estado' => $por_estado,
        ], 'admin');
    }

    // ── GET /admin/candidatos ─────────────────────────────────
    public function candidatos(): void {
        $this->requireAdminOEvaluador();

        // Si viene ?ver=ID delegamos al detalle
        if (isset($_GET['ver'])) {
            // Si además viene ?test=1, mostramos el test vocacional
            if (isset($_GET['test'])) {
                $this->verTest();
            } elseif (isset($_GET['ficha'])) {
                $this->fichaCandidato();
            } else {
                $this->verCandidato();
            }
            return;
        }

        if (isset($_GET['fichas'])) {
            $this->fichasMisioneros();
            return;
        }

        // Si viene ?exportar=1, generar CSV
        if (isset($_GET['exportar'])) {
            $this->exportarCSV();
            return;
        }

        // Si viene ?listado=1, mostrar listado imprimible
        if (isset($_GET['listado'])) {
            $this->listadoCandidatos();
            return;
        }

        $filtro_estatus = $_GET['estatus'] ?? '';
        $filtro_cohorte = $_GET['cohorte'] ?? '';
        $busqueda       = trim($_GET['q'] ?? '');
        $db             = Database::getConnection();

        $sql    = "SELECT a.*, u.email FROM aspirantes a LEFT JOIN usuarios u ON u.id = a.usuario_id WHERE 1=1";
        $params = [];

        if ($filtro_estatus) {
            $sql .= " AND a.estatus = :estatus";
            $params[':estatus'] = $filtro_estatus;
        }
        if ($filtro_cohorte !== '') {
            $sql .= " AND a.cohorte = :cohorte";
            $params[':cohorte'] = (int) $filtro_cohorte;
        }
        if ($busqueda) {
            $sql .= " AND (a.nombres LIKE :q1 OR a.apellidos LIKE :q2 OR a.cedula LIKE :q3 OR a.iglesia LIKE :q4)";
            $like = "%{$busqueda}%";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $sql .= " ORDER BY a.created_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $lista = $stmt->fetchAll();

        $this->render('admin/candidatos', [
            'titulo'          => 'Gestión de Candidatos',
            'lista'           => $lista,
            'filtro_estatus'  => $filtro_estatus,
            'filtro_cohorte'  => $filtro_cohorte,
            'busqueda'        => $busqueda,
            'totales'         => [
                'todos'       => $this->contarPorEstatus('', $filtro_cohorte),
                'enviada'     => $this->contarPorEstatus('enviada', $filtro_cohorte),
                'en_revision' => $this->contarPorEstatus('en_revision', $filtro_cohorte),
                'aprobada'    => $this->contarPorEstatus('aprobada', $filtro_cohorte),
                'rechazada'   => $this->contarPorEstatus('rechazada', $filtro_cohorte),
            ],
        ], 'admin');
    }

    // ── GET /admin/candidatos?exportar=1 — descargar CSV ─────────
    public function exportarCSV(): void {
        $this->requireAdminOEvaluador();

        $db     = Database::getConnection();
        $filtro = $_GET['estatus'] ?? '';
        $sql    = "
            SELECT
                a.id,
                a.nombres,
                a.apellidos,
                a.cedula,
                u.email,
                a.telefono,
                a.genero,
                a.edad,
                a.estado_civil,
                a.ciudad_origen,
                a.estado_origen,
                a.iglesia,
                a.pastor,
                a.anos_bautizado,
                a.nivel_academico,
                a.estatus,
                a.created_at
            FROM aspirantes a
            LEFT JOIN usuarios u ON u.id = a.usuario_id
        ";
        $params = [];
        if ($filtro) {
            $sql .= " WHERE a.estatus = :estatus";
            $params[':estatus'] = $filtro;
        }
        $sql .= " ORDER BY a.created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $nombre_archivo = 'candidatos_' . date('Y-m-d') . ($filtro ? "_{$filtro}" : '') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        // BOM para que Excel abra con tildes correctamente
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');

        // Encabezados
        fputcsv($out, [
            'ID', 'Nombres', 'Apellidos', 'Cédula', 'Email',
            'Teléfono', 'Género', 'Edad', 'Estado Civil',
            'Ciudad', 'Estado', 'Iglesia', 'Pastor',
            'Años bautizado', 'Nivel académico', 'Estatus', 'Fecha registro',
        ], ';');

        foreach ($filas as $f) {
            fputcsv($out, [
                $f['id'],
                $f['nombres'],
                $f['apellidos'],
                $f['cedula'],
                $f['email'],
                $f['telefono'],
                $f['genero'],
                $f['edad'],
                $f['estado_civil'],
                $f['ciudad_origen'],
                $f['estado_origen'],
                $f['iglesia'],
                $f['pastor'],
                $f['anos_bautizado'],
                $f['nivel_academico'],
                ucfirst(str_replace('_', ' ', $f['estatus'])),
                $f['created_at'],
            ], ';');
        }

        fclose($out);
        exit;
    }

    // ── GET /admin/candidatos?listado=1 — listado imprimible ─────
    public function listadoCandidatos(): void {
        $this->requireAdminOEvaluador();

        $db             = Database::getConnection();
        $filtro_estatus = $_GET['estatus'] ?? '';
        $busqueda       = trim($_GET['q'] ?? '');

        $sql    = "SELECT a.*, u.email,
                   (SELECT d.ruta FROM documentos d
                    WHERE d.aspirante_id = a.id
                      AND d.tipo = 'foto_personal'
                      AND d.mime_type LIKE 'image/%'
                    ORDER BY d.id DESC LIMIT 1) AS foto_ruta
                   FROM aspirantes a
                   LEFT JOIN usuarios u ON u.id = a.usuario_id
                   WHERE 1=1";
        $params = [];

        if ($filtro_estatus) {
            $sql .= " AND a.estatus = :estatus";
            $params[':estatus'] = $filtro_estatus;
        }
        if ($busqueda) {
            $sql .= " AND (a.nombres LIKE :q1 OR a.apellidos LIKE :q2 OR a.cedula LIKE :q3 OR a.iglesia LIKE :q4)";
            $like = "%{$busqueda}%";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }
        $sql .= " ORDER BY a.apellidos, a.nombres";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $lista = $stmt->fetchAll();

        $this->renderParcial('admin/listado_candidatos', [
            'lista'          => $lista,
            'filtro_estatus' => $filtro_estatus,
            'busqueda'       => $busqueda,
        ]);
    }

    // ── GET /admin/candidatos?ver=ID — ver detalle ───────────────
    public function verCandidato(): void {
        $this->requireAdminOEvaluador();

        $id = (int) ($_GET['ver'] ?? 0);
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT a.*, u.email, u.ultimo_acceso
            FROM aspirantes a
            LEFT JOIN usuarios u ON u.id = a.usuario_id
            WHERE a.id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $aspirante = $stmt->fetch();

        if (!$aspirante) {
            $this->redirigir('/admin/candidatos');
        }

        // Documentos
        require_once APP_PATH . '/models/DocumentoModel.php';
        $docModel   = new DocumentoModel();
        $documentos = $docModel->porAspirante($id);

        // Flujo del proceso
        $stmt2 = $db->prepare("SELECT * FROM flujo_proceso WHERE aspirante_id = :id ORDER BY etapa");
        $stmt2->execute([':id' => $id]);
        $flujo = $stmt2->fetchAll();

        // Test vocacional
        $stmt3 = $db->prepare("SELECT * FROM test_vocacional WHERE aspirante_id = ? LIMIT 1");
        $stmt3->execute([$id]);
        $test = $stmt3->fetch() ?: null;

        $this->render('admin/ver_candidato', [
            'titulo'     => $aspirante['nombres'] . ' ' . $aspirante['apellidos'],
            'aspirante'  => $aspirante,
            'documentos' => $documentos,
            'flujo'      => $flujo,
            'test'       => $test,
        ], 'admin');
    }

    // ── GET /admin/candidatos?ver=ID&ficha=1 — ficha imprimible ──
    public function fichaCandidato(): void {
        $this->requireAdminOEvaluador();

        $ficha = $this->datosFicha((int) ($_GET['ver'] ?? 0));
        if (!$ficha) {
            $this->redirigir('/admin/candidatos');
            return;
        }
        $this->renderParcial('admin/ficha_candidato', [
            'fichas' => [$ficha],
            'volver' => '/admin/candidatos?ver=' . $ficha['aspirante']['id'],
        ]);
    }

    // ── GET /admin/candidatos?fichas=1&cohorte=N — una hoja por misionero ──
    public function fichasMisioneros(): void {
        $this->requireAdminOEvaluador();

        $cohorte = max(1, (int) ($_GET['cohorte'] ?? 1));
        $stmt = Database::getConnection()->prepare("
            SELECT id FROM aspirantes
            WHERE estatus = 'aprobada' AND cohorte = :c
            ORDER BY apellidos, nombres
        ");
        $stmt->execute([':c' => $cohorte]);

        $this->renderParcial('admin/ficha_candidato', [
            'fichas' => array_filter(array_map([$this, 'datosFicha'], $stmt->fetchAll(PDO::FETCH_COLUMN))),
            'volver' => '/admin/candidatos?estatus=aprobada&cohorte=' . $cohorte,
        ]);
    }

    /** Aspirante, foto y etapas del proceso para armar su ficha. */
    private function datosFicha(int $id): ?array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT a.*, u.email
            FROM aspirantes a
            LEFT JOIN usuarios u ON u.id = a.usuario_id
            WHERE a.id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $aspirante = $stmt->fetch();
        if (!$aspirante) return null;

        // Foto del aspirante (documento tipo foto_personal)
        require_once APP_PATH . '/models/DocumentoModel.php';
        $foto = (new DocumentoModel())->porTipo($id, 'foto_personal');

        $stmt = $db->prepare("SELECT * FROM flujo_proceso WHERE aspirante_id = :id ORDER BY etapa");
        $stmt->execute([':id' => $id]);

        return [
            'aspirante' => $aspirante,
            'foto_ruta' => ($foto && str_starts_with($foto['mime_type'] ?? '', 'image/'))
                ? '/' . ltrim($foto['ruta'], '/')
                : null,
            'flujo'     => $stmt->fetchAll(),
        ];
    }

    // ── GET /admin/candidatos?ver=ID&test=1 — ver test vocacional ──
    public function verTest(): void {
        $this->requireAdminOEvaluador();

        $id = (int) ($_GET['ver'] ?? 0);
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT a.*, u.email
            FROM aspirantes a
            LEFT JOIN usuarios u ON u.id = a.usuario_id
            WHERE a.id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $aspirante = $stmt->fetch();

        if (!$aspirante) {
            $this->redirigir('/admin/candidatos');
            return;
        }

        $stmt2 = $db->prepare("SELECT * FROM test_vocacional WHERE aspirante_id = ? LIMIT 1");
        $stmt2->execute([$id]);
        $test = $stmt2->fetch() ?: null;

        $respuestas = [];
        $scoring    = null;
        if ($test && !empty($test['respuestas'])) {
            $respuestas = json_decode($test['respuestas'], true) ?: [];
            if (!empty($test['completado'])) {
                $scoring = TestScorer::calcular($respuestas);
            }
        }

        $this->render('admin/ver_test', [
            'titulo'     => 'Test Vocacional — ' . $aspirante['nombres'] . ' ' . $aspirante['apellidos'],
            'aspirante'  => $aspirante,
            'test'       => $test,
            'respuestas' => $respuestas,
            'scoring'    => $scoring,
        ], 'admin');
    }

    // ── POST /admin/candidatos — cambiar estatus ──────────────
    public function actualizarEstatus(): void {
        $this->requireAdminOEvaluador();

        // Si viene accion=flujo, delegamos al gestor de etapas
        if (($_POST['accion'] ?? '') === 'flujo') {
            $this->actualizarFlujo();
            return;
        }

        // Si viene accion=reset_clave, delegamos al reset de contraseña
        if (($_POST['accion'] ?? '') === 'reset_clave') {
            $this->resetearClave();
            return;
        }

        // Si viene accion=verificar_doc, toggleamos verificado del documento
        if (($_POST['accion'] ?? '') === 'verificar_doc') {
            $this->verificarDocumento();
            return;
        }

        // Si viene accion=subir_doc, el admin sube o reemplaza un documento del candidato
        if (($_POST['accion'] ?? '') === 'subir_doc') {
            $this->subirDocumentoAdmin();
            return;
        }

        $id        = (int) ($_POST['id'] ?? 0);
        $estatus   = $_POST['estatus'] ?? '';
        $nota      = trim($_POST['nota'] ?? '');
        $estatuses = ['enviada', 'en_revision', 'aprobada', 'rechazada', 'borrador'];

        if ($id && in_array($estatus, $estatuses)) {
            $this->aspirantes->actualizar($id, [
                'estatus'       => $estatus,
                'nota_evaluador'=> $nota,
            ]);

            // Al aprobar: generar las 7 cuotas si no existen aún
            if ($estatus === 'aprobada') {
                (new PagoModel())->generarCuotas($id);
            }

            $this->flash('exito', 'Estatus actualizado correctamente.');
        }

        // Redirigir al detalle si viene del modal de ver_candidato
        $redirect = $this->safeRedirect($_POST['_redirect'] ?? '', '/admin/candidatos');
        $this->redirigir($redirect);
    }

    // ── POST /admin/candidatos (accion=reset_clave) — resetear contraseña candidato ──
    public function resetearClave(): void {
        $this->requireAuth('admin'); // Solo admin, no evaluador

        $usuario_id = (int) ($_POST['usuario_id'] ?? 0);
        $nueva      = trim($_POST['nueva_clave'] ?? '');
        $redirect   = $this->safeRedirect($_POST['_redirect'] ?? '', '/admin/candidatos');

        if (!$usuario_id || strlen($nueva) < 8) {
            $this->flash('error', 'La contraseña debe tener al menos 8 caracteres.');
            $this->redirigir($redirect);
            return;
        }

        require_once APP_PATH . '/models/UsuarioModel.php';
        (new UsuarioModel())->cambiarPassword($usuario_id, $nueva);
        $this->flash('exito', 'Contraseña del candidato actualizada correctamente.');
        $this->redirigir($redirect);
    }

    // ── POST /admin/candidatos (accion=verificar_doc) — toggle verificado ──
    public function verificarDocumento(): void {
        $this->requireAdminOEvaluador();

        $doc_id   = (int) ($_POST['doc_id'] ?? 0);
        $redirect = $this->safeRedirect($_POST['_redirect'] ?? '', '/admin/candidatos');

        if ($doc_id) {
            $db = Database::getConnection();
            $db->prepare("UPDATE documentos SET verificado = NOT verificado WHERE id = ?")
               ->execute([$doc_id]);
            $this->flash('exito', 'Estado del documento actualizado.');
        }

        $this->redirigir($redirect);
    }

    // ── POST /admin/candidatos (accion=subir_doc) — admin sube/reemplaza documento ──
    public function subirDocumentoAdmin(): void {
        $this->requireAdminOEvaluador();

        $aspirante_id = (int) ($_POST['aspirante_id'] ?? 0);
        $tipo         = $_POST['tipo'] ?? '';
        $redirect     = $this->safeRedirect($_POST['_redirect'] ?? '', '/admin/candidatos');

        $aspirante = $this->aspirantes->porId($aspirante_id);
        if (!$aspirante) {
            $this->flash('error', 'Candidato no encontrado.');
            $this->redirigir('/admin/candidatos');
        }

        // Validar archivo recibido
        $err_php = $_FILES['archivo']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err_php !== UPLOAD_ERR_OK) {
            $grande  = in_array($err_php, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            $this->flash('error', $grande
                ? 'El archivo es demasiado grande. Máximo permitido: 5 MB.'
                : 'No se recibió ningún archivo. Intenta de nuevo.');
            $this->redirigir($redirect);
        }

        $tipos_validos = ['cedula_identidad','titulo_bachiller','carta_pastoral','carta_motivacion','foto_personal','otro'];
        if (!in_array($tipo, $tipos_validos, true)) {
            $this->flash('error', 'Tipo de documento no válido.');
            $this->redirigir($redirect);
        }

        $archivo = $_FILES['archivo'];

        $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf','jpg','jpeg','png'], true)) {
            $this->flash('error', 'Formato no permitido. Usa PDF, JPG o PNG.');
            $this->redirigir($redirect);
        }
        if ($archivo['size'] > 5 * 1024 * 1024) {
            $this->flash('error', 'El archivo supera los 5 MB permitidos.');
            $this->redirigir($redirect);
        }

        $nombre_archivo = $aspirante_id . '_' . $tipo . '_' . time() . '.' . $ext;
        $dir_destino    = BASE_PATH . '/uploads/documentos/';
        if (!is_dir($dir_destino)) {
            mkdir($dir_destino, 0755, true);
        }
        if (!move_uploaded_file($archivo['tmp_name'], $dir_destino . $nombre_archivo)) {
            $this->flash('error', 'No se pudo guardar el archivo en el servidor.');
            $this->redirigir($redirect);
        }

        require_once APP_PATH . '/models/DocumentoModel.php';
        $docModel = new DocumentoModel();

        // Si ya existe uno del mismo tipo, borrar el archivo físico anterior para no dejar huérfanos
        $previo = $docModel->porTipo($aspirante_id, $tipo);
        if ($previo && !empty($previo['ruta'])) {
            $ruta_previa = BASE_PATH . '/' . $previo['ruta'];
            if (is_file($ruta_previa)) {
                @unlink($ruta_previa);
            }
        }

        $docModel->guardar([
            'aspirante_id'  => $aspirante_id,
            'tipo'          => $tipo,
            'nombre_archivo'=> $nombre_archivo,
            'ruta'          => 'uploads/documentos/' . $nombre_archivo,
            'mime_type'     => $archivo['type'],
            'tamanio_kb'    => (int) ceil($archivo['size'] / 1024),
        ]);

        $this->flash('exito', $previo
            ? 'Documento reemplazado correctamente.'
            : 'Documento subido correctamente.');
        $this->redirigir($redirect);
    }

    // ── POST /admin/candidatos (accion=flujo) — actualizar etapa ──
    public function actualizarFlujo(): void {
        $this->requireAdminOEvaluador();

        $aspirante_id    = (int) ($_POST['aspirante_id'] ?? 0);
        $etapa           = $_POST['etapa']   ?? '';
        $estatus         = $_POST['estatus'] ?? '';
        $notas           = trim($_POST['notas'] ?? '');

        $etapas_validas  = [
            'solicitud_formal', 'evaluacion_documental', 'test_vocacional',
            'entrevista_personal', 'confirmacion_admision',
        ];
        $estatuses_validos = ['pendiente', 'en_proceso', 'aprobado', 'rechazado'];

        if ($aspirante_id && in_array($etapa, $etapas_validas) && in_array($estatus, $estatuses_validos)) {
            $db = Database::getConnection();

            $db->prepare("
                INSERT INTO flujo_proceso (aspirante_id, etapa, estatus, notas, evaluador_id,
                                          fecha_inicio, fecha_cierre)
                VALUES (?, ?, ?, ?, ?,
                    IF(? != 'pendiente', NOW(), NULL),
                    IF(? IN ('aprobado','rechazado'), NOW(), NULL))
                ON DUPLICATE KEY UPDATE
                    estatus      = VALUES(estatus),
                    notas        = VALUES(notas),
                    evaluador_id = VALUES(evaluador_id),
                    fecha_inicio = CASE
                        WHEN fecha_inicio IS NULL AND VALUES(estatus) != 'pendiente' THEN NOW()
                        ELSE fecha_inicio
                    END,
                    fecha_cierre = CASE
                        WHEN VALUES(estatus) IN ('aprobado','rechazado') THEN NOW()
                        WHEN VALUES(estatus) NOT IN ('aprobado','rechazado') THEN NULL
                        ELSE fecha_cierre
                    END,
                    updated_at   = NOW()
            ")->execute([
                $aspirante_id, $etapa, $estatus, $notas ?: null, (int)$_SESSION['usuario_id'],
                $estatus,   // for fecha_inicio IF condition
                $estatus,   // for fecha_cierre IF condition
            ]);

            $this->flash('exito', 'Etapa «' . ucwords(str_replace('_', ' ', $etapa)) . '» actualizada correctamente.');
        }

        $redirect = $this->safeRedirect($_POST['_redirect'] ?? '', '/admin/candidatos');
        $this->redirigir($redirect);
    }

    // ── GET /admin/galeria ────────────────────────────────────
    public function galeria(): void {
        $this->requireAdminOEvaluador();
        $db      = Database::getConnection();
        $galeria = new GaleriaModel();

        $sedes = $db->query("
            SELECT s.*, (SELECT COUNT(*) FROM albumes a WHERE a.sede_id = s.id) AS total_albumes
            FROM sedes s ORDER BY s.activa DESC, s.orden
        ")->fetchAll();

        $album = null;
        if ($id = (int) ($_GET['album'] ?? 0)) {
            $album = $galeria->album($id, false);
        }

        $this->render('admin/galeria', [
            'titulo'      => 'Galería',
            'actividades' => self::ACTIVIDADES_GALERIA,
            'sedes'       => $sedes,
            'albumes'     => $galeria->albumes(false),
            'eventos'     => $galeria->eventos(),
            'album'       => $album,
            'items'       => $album ? $galeria->items((int) $album['id'], false) : [],
            'pendientes'  => $album ? $galeria->sinMiniatura((int) $album['id']) : [],
        ], 'admin');
    }

    // ── POST /admin/galeria ───────────────────────────────────
    public function gestionarGaleria(): void {
        $this->requireAdminOEvaluador();

        $galeria  = new GaleriaModel();
        $accion   = $_POST['accion'] ?? '';
        $album_id = (int) ($_POST['album_id'] ?? 0);
        $album    = $album_id ? $galeria->album($album_id, false) : null;
        $volver   = $album ? "/admin/galeria?album={$album_id}" : '/admin/galeria';

        // Las fotos y miniaturas llegan de a una desde el navegador y esperan JSON
        $ajax      = !empty($_POST['ajax']);
        $responder = function (bool $ok, string $msg) use ($ajax, $volver): void {
            if ($ajax) {
                $this->json(['ok' => $ok, 'msg' => $msg], $ok ? 200 : 422);
            }
            $this->flash($ok ? 'exito' : 'error', $msg);
            $this->redirigir($volver);
        };

        if ($accion === 'guardar_album') {
            $titulo  = trim($_POST['titulo'] ?? '');
            $sede_id = (int) ($_POST['sede_id'] ?? 0);
            $fecha   = $_POST['fecha'] ?? '';
            $act     = $_POST['actividad'] ?? '';
            $fecha_ok = $fecha === '' || (($f = DateTime::createFromFormat('Y-m-d', $fecha)) && $f->format('Y-m-d') === $fecha);

            if ($titulo === '' || !$sede_id || !$fecha_ok) {
                $responder(false, 'El álbum necesita título, ciudad y una fecha válida.');
            }
            // El evento se puede crear ahí mismo, escribiendo su nombre
            $evento_id = null;
            if (($_POST['evento_id'] ?? '') === 'nuevo') {
                $nombre = trim($_POST['evento_nuevo'] ?? '');
                if ($nombre === '') {
                    $responder(false, 'Escribe el nombre del evento nuevo.');
                }
                $evento_id = $galeria->guardarEvento(mb_substr($nombre, 0, 150), null);
            } elseif ($ev = (int) ($_POST['evento_id'] ?? 0)) {
                $evento_id = $galeria->evento($ev) ? $ev : null;
            }
            $id = $galeria->guardarAlbum([
                'titulo'      => mb_substr($titulo, 0, 150),
                'descripcion' => trim($_POST['descripcion'] ?? '') ?: null,
                'fecha'       => $fecha ?: null,
                'sede_id'     => $sede_id,
                'evento_id'   => $evento_id,
                'actividad'   => isset(self::ACTIVIDADES_GALERIA[$act]) ? $act : null,
                'publicado'   => empty($_POST['publicado']) ? 0 : 1,
            ], $album ? $album_id : 0);
            // Crear y subir en un paso: el navegador crea el álbum y con este id sube las fotos
            if ($ajax) {
                $this->json(['ok' => true, 'id' => $id]);
            }
            $this->flash('exito', $album ? 'Álbum actualizado.' : 'Álbum creado.');
            $this->redirigir("/admin/galeria?album={$id}");
        }

        if ($accion === 'guardar_evento') {
            $titulo = trim($_POST['titulo'] ?? '');
            if ($titulo === '') {
                $responder(false, 'El evento necesita un nombre.');
            }
            $galeria->guardarEvento(mb_substr($titulo, 0, 150), trim($_POST['descripcion'] ?? '') ?: null, (int) ($_POST['evento_id'] ?? 0));
            $this->flash('exito', 'Evento guardado.');
            $this->redirigir('/admin/galeria#eventos');
        }

        if ($accion === 'eliminar_evento') {
            $galeria->eliminarEvento((int) ($_POST['evento_id'] ?? 0));
            $this->flash('exito', 'Evento eliminado. Sus álbumes siguen en su ciudad.');
            $this->redirigir('/admin/galeria#eventos');
        }

        if ($accion === 'eliminar_album' && $album) {
            if ($galeria->eliminarAlbumVacio($album_id)) {
                $this->flash('exito', 'Álbum eliminado.');
                $this->redirigir('/admin/galeria');
            }
            $responder(false, 'Solo se puede eliminar un álbum vacío. Para que no salga en el sitio, despublícalo.');
        }

        if ($accion === 'ordenar_albumes') {
            $galeria->ordenarAlbumes((array) ($_POST['ids'] ?? []));
            $responder(true, 'Orden guardado.');
        }

        if (!$album) {
            $responder(false, 'No se encontró el álbum.');
        }

        if ($accion === 'destacar') {
            $galeria->alternarDestacado($album);
            $responder(true, $album['destacado'] ? 'Ya no es el álbum destacado.' : 'Este álbum sale ahora grande arriba en la galería.');
        }

        if ($accion === 'ordenar') {
            $galeria->ordenarItems($album_id, (array) ($_POST['ids'] ?? []));
            $responder(true, 'Orden guardado.');
        }

        if ($accion === 'lote') {
            $items = $galeria->itemsDe($album_id, (array) ($_POST['ids'] ?? []));
            $op    = $_POST['op'] ?? '';
            if (!$items) {
                $responder(false, 'No marcaste ninguna.');
            }
            $c   = count($items);
            $uno = $c === 1;
            if ($op === 'mover') {
                $destino = $galeria->album((int) ($_POST['destino'] ?? 0), false);
                if (!$destino || (int) $destino['id'] === $album_id) {
                    $responder(false, 'Elige otro álbum para moverlas.');
                }
                $galeria->moverItems($items, $album, $destino);
                $responder(true, ($uno ? 'Se movió 1' : "Se movieron {$c}") . " a «{$destino['titulo']}».");
            }
            if ($op === 'ocultar' || $op === 'mostrar') {
                $galeria->mostrarItems($items, $op === 'mostrar');
                $responder(true, $op === 'mostrar'
                    ? ($uno ? 'Ya se ve en el sitio.' : "Ya se ven {$c} en el sitio.")
                    : ($uno ? 'Quedó oculta del sitio.' : "Quedaron {$c} ocultas del sitio."));
            }
            if ($op === 'eliminar') {
                $galeria->eliminarItems($items, $album_id);
                array_walk($items, fn($it) => $this->borrarArchivosGaleria($it));
                $responder(true, $uno ? 'Se eliminó 1.' : "Se eliminaron {$c}.");
            }
            $responder(false, 'Acción no válida.');
        }

        if ($accion === 'subir') {
            $desc = trim($_POST['descripcion'] ?? '') ?: null;

            if (($_POST['tipo'] ?? '') === 'video') {
                // Se pueden pegar varios enlaces, uno por línea
                $urls = array_filter(array_map('trim', preg_split('/\R/', $_POST['video_url'] ?? '')));
                if (!$urls) {
                    $responder(false, 'Pega al menos un enlace de YouTube o Vimeo.');
                }
                foreach ($urls as $url) {
                    if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
                        $responder(false, 'Este enlace no es válido: ' . mb_substr($url, 0, 80));
                    }
                }
                foreach ($urls as $url) {
                    $thumb = preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/', $url, $m)
                        ? "https://img.youtube.com/vi/{$m[1]}/hqdefault.jpg" : null;
                    $galeria->agregarItem($album, 'video', $url, $thumb, $desc);
                }
                $responder(true, count($urls) === 1 ? 'Video agregado.' : count($urls) . ' videos agregados.');
            }

            $url = $this->guardarImagenGaleria($_FILES['archivo'] ?? null, (int) $album['sede_id'], 5);
            if (!$url) {
                $responder(false, 'Solo JPG, PNG, WEBP o GIF de máximo 5 MB.');
            }
            $thumb = $this->guardarImagenGaleria($_FILES['miniatura'] ?? null, (int) $album['sede_id'], 1, $url) ?: $url;
            $galeria->agregarItem($album, 'foto', $url, $thumb, $desc);
            $responder(true, 'Foto agregada.');
        }

        $item_id = (int) ($_POST['item_id'] ?? 0);
        $item    = $item_id ? $galeria->item($item_id, $album_id) : null;
        if (!$item) {
            $responder(false, 'No se encontró la foto.');
        }

        if ($accion === 'pie') {
            $pie = mb_substr(trim($_POST['pie'] ?? ''), 0, 255);
            $galeria->ponerPie($item_id, $pie === '' ? null : $pie);
            $responder(true, 'Pie guardado.');

        } elseif ($accion === 'miniatura') {
            if ($item['tipo'] !== 'foto' || !str_starts_with($item['url'], '/')) {
                $responder(false, 'Solo las fotos subidas aquí llevan miniatura.');
            }
            $thumb = $this->guardarImagenGaleria($_FILES['miniatura'] ?? null, (int) $album['sede_id'], 1, $item['url']);
            if (!$thumb) {
                $responder(false, 'No se pudo guardar la miniatura.');
            }
            $galeria->ponerMiniatura($item_id, $thumb);
            $responder(true, 'Miniatura lista.');

        } elseif ($accion === 'portada') {
            $galeria->ponerPortada($album_id, $item_id);
            $this->flash('exito', 'Portada cambiada.');

        } elseif ($accion === 'toggle_activo') {
            $galeria->alternarActivo($item_id);

        } elseif ($accion === 'eliminar') {
            $galeria->eliminarItem($album_id, $item_id);
            $this->borrarArchivosGaleria($item);
            $this->flash('exito', 'Eliminada.');
        }

        $this->redirigir($volver);
    }

    private function borrarArchivosGaleria(array $item): void {
        if ($item['tipo'] !== 'foto') return;
        // basename: sirve para las rutas viejas (/uploads/...) y las nuevas (/public/uploads/...)
        foreach (array_unique([$item['url'], $item['thumb_url']]) as $ruta) {
            $path = BASE_PATH . '/public/uploads/galeria/' . basename((string) $ruta);
            if ($ruta && is_file($path)) @unlink($path);
        }
    }

    /**
     * Guarda una imagen subida en public/uploads/galeria y devuelve su URL.
     * Con $de_original, el archivo es la miniatura de esa foto y se nombra
     * igual con «_t» para que se reconozcan juntas.
     */
    private function guardarImagenGaleria(?array $file, int $sede_id, int $max_mb, ?string $de_original = null): ?string {
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > $max_mb * 1024 * 1024) return null;

        // La extensión sale del tipo real del archivo, no del nombre
        $extensiones = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset($extensiones[$mime])) return null;

        $dir = BASE_PATH . '/public/uploads/galeria/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $base   = $de_original ? pathinfo(basename($de_original), PATHINFO_FILENAME) . '_t' : 'gal_' . $sede_id . '_' . bin2hex(random_bytes(8));
        $nombre = $base . '.' . $extensiones[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . $nombre)) return null;

        return '/public/uploads/galeria/' . $nombre;
    }

    // ── POST /admin/galeria/sede — crear o editar una ciudad ──
    // Las ciudades no se borran: tienen fotos y personas registradas
    // en evangelismo. La que ya no va, se desactiva y sale del sitio.
    public function guardarSede(): void {
        $this->requireAuth('admin');

        $volver = '/admin/galeria';
        $id     = (int) ($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $estado = trim($_POST['estado'] ?? '');
        $mes    = trim($_POST['mes'] ?? '');
        $orden  = (int) ($_POST['orden'] ?? 0);
        $inicio = $_POST['fecha_inicio'] ?? '';
        $fin    = $_POST['fecha_fin'] ?? '';

        $fecha_ok = fn($f) => $f === '' || (($d = DateTime::createFromFormat('Y-m-d', $f)) && $d->format('Y-m-d') === $f);

        if ($nombre === '' || $estado === '' || $mes === '') {
            $this->flash('error', 'Ciudad, estado y meses son obligatorios.');
        } elseif ($orden < 1 || $orden > 99) {
            $this->flash('error', 'El orden debe ser un número entre 1 y 99.');
        } elseif (!$fecha_ok($inicio) || !$fecha_ok($fin)) {
            $this->flash('error', 'Revisa las fechas.');
        } elseif ($inicio !== '' && $fin !== '' && $inicio > $fin) {
            $this->flash('error', 'La fecha de inicio no puede ser después de la de fin.');
        } else {
            $datos = [
                ':nombre' => mb_substr($nombre, 0, 100),
                ':estado' => mb_substr($estado, 0, 100),
                ':mes'    => mb_substr($mes, 0, 50),
                ':orden'  => $orden,
                ':inicio' => $inicio ?: null,
                ':fin'    => $fin ?: null,
                ':activa' => empty($_POST['activa']) ? 0 : 1,
            ];
            $db = Database::getConnection();

            if ($id) {
                $datos[':id'] = $id;
                $db->prepare("
                    UPDATE sedes SET nombre = :nombre, estado = :estado, mes = :mes, orden = :orden,
                           fecha_inicio = :inicio, fecha_fin = :fin, activa = :activa
                    WHERE id = :id
                ")->execute($datos);
                $this->flash('exito', 'Ciudad actualizada.');
            } else {
                $db->prepare("
                    INSERT INTO sedes (nombre, estado, mes, orden, fecha_inicio, fecha_fin, activa)
                    VALUES (:nombre, :estado, :mes, :orden, :inicio, :fin, :activa)
                ")->execute($datos);
                $this->flash('exito', 'Ciudad agregada.');
            }
        }

        $this->redirigir($volver);
    }

    // ── GET /admin/estadisticas ───────────────────────────────
    public function estadisticas(): void {
        $this->requireAdminOEvaluador();
        $db = Database::getConnection();

        $stmt = $db->query("SELECT * FROM impacto_estadisticas ORDER BY orden");
        $stats = $stmt->fetchAll();

        $this->render('admin/estadisticas', [
            'titulo' => 'Estadísticas de Impacto',
            'stats'  => $stats,
        ], 'admin');
    }

    // ── POST /admin/estadisticas ──────────────────────────────
    public function actualizarEstadisticas(): void {
        $this->requireAuth('admin'); // Solo admin, no evaluador
        $db = Database::getConnection();

        foreach ($_POST['valor'] as $id => $valor) {
            $stmt = $db->prepare("UPDATE impacto_estadisticas SET valor = :v WHERE id = :id");
            $stmt->execute([':v' => (int) $valor, ':id' => (int) $id]);
        }
        $this->flash('exito', 'Estadísticas actualizadas.');
        $this->redirigir('/admin/estadisticas');
    }


    // ── GET /admin/perfil ─────────────────────────────────────
    public function perfil(): void {
        $this->requireAdminOEvaluador();
        $db   = Database::getConnection();
        $stmt = $db->prepare("SELECT id, nombre, apellido, email, rol FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['usuario_id']]);
        $usuario = $stmt->fetch();

        $this->render('admin/perfil', [
            'titulo'  => 'Mi Perfil',
            'usuario' => $usuario,
        ], 'admin');
    }

    // ── POST /admin/perfil ────────────────────────────────────
    public function actualizarPerfil(): void {
        $this->requireAdminOEvaluador();

        $db      = Database::getConnection();
        $id      = (int) $_SESSION['usuario_id'];
        $accion  = $_POST['accion'] ?? '';
        $errores = [];

        if ($accion === 'datos') {
            $nombre   = trim($_POST['nombre']   ?? '');
            $apellido = trim($_POST['apellido']  ?? '');
            $email    = strtolower(trim($_POST['email'] ?? ''));

            if (!$nombre || !$apellido)
                $errores[] = 'Nombre y apellido son obligatorios.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL))
                $errores[] = 'El correo no es valido.';

            if (!$errores) {
                $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = :e AND id != :id");
                $stmt->execute([':e' => $email, ':id' => $id]);
                if ($stmt->fetch()) $errores[] = 'Ese correo ya esta en uso.';
            }

            if (!$errores) {
                $stmt = $db->prepare("UPDATE usuarios SET nombre=:n, apellido=:a, email=:e WHERE id=:id");
                $stmt->execute([':n'=>$nombre, ':a'=>$apellido, ':e'=>$email, ':id'=>$id]);
                $_SESSION['usuario_nombre'] = $nombre . ' ' . $apellido;
                $_SESSION['usuario_email']  = $email;
                $this->flash('exito', 'Datos actualizados correctamente.');
                $this->redirigir('/admin/perfil');
            }

        } elseif ($accion === 'password') {
            $actual   = $_POST['password_actual']   ?? '';
            $nueva    = $_POST['password_nueva']    ?? '';
            $confirma = $_POST['password_confirma'] ?? '';

            $stmt = $db->prepare("SELECT password FROM usuarios WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $hash = $stmt->fetchColumn();

            if (!password_verify($actual, $hash))
                $errores[] = 'La contrasena actual no es correcta.';
            if (strlen($nueva) < 8)
                $errores[] = 'La nueva contrasena debe tener al menos 8 caracteres.';
            if ($nueva !== $confirma)
                $errores[] = 'La confirmacion no coincide.';

            if (!$errores) {
                require_once APP_PATH . '/models/UsuarioModel.php';
                $uModel = new UsuarioModel();
                $uModel->cambiarPassword($id, $nueva);
                $this->flash('exito', 'Contrasena actualizada correctamente.');
                $this->redirigir('/admin/perfil');
            }
        }

        $stmt = $db->prepare("SELECT id, nombre, apellido, email, rol FROM usuarios WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $usuario = $stmt->fetch();

        $this->render('admin/perfil', [
            'titulo'  => 'Mi Perfil',
            'usuario' => $usuario,
            'errores' => $errores,
            'accion'  => $accion,
        ], 'admin');
    }

    // ── GET /admin/colaboradores ──────────────────────────────
    public function colaboradores(): void {
        $this->requireAdminOEvaluador();

        $db   = Database::getConnection();
        $filtro = $_GET['filtro'] ?? 'todos';

        if ($filtro === 'pendientes') {
            $where = 'WHERE aprobado = 0';
        } elseif ($filtro === 'aprobados') {
            $where = 'WHERE aprobado = 1';
        } else {
            $where = '';
        }

        $stmt = $db->query("
            SELECT id, nombre, organizacion, email, tipo, mensaje, aprobado, created_at
            FROM colaboradores
            $where
            ORDER BY aprobado ASC, created_at DESC
        ");
        $colaboradores = $stmt->fetchAll();

        // Contadores
        $total     = (int) $db->query("SELECT COUNT(*) FROM colaboradores")->fetchColumn();
        $pendientes = (int) $db->query("SELECT COUNT(*) FROM colaboradores WHERE aprobado = 0")->fetchColumn();
        $aprobados  = (int) $db->query("SELECT COUNT(*) FROM colaboradores WHERE aprobado = 1")->fetchColumn();

        $this->render('admin/colaboradores', [
            'titulo'       => 'Colaboradores',
            'colaboradores' => $colaboradores,
            'filtro'        => $filtro,
            'total'         => $total,
            'pendientes'    => $pendientes,
            'aprobados'     => $aprobados,
        ], 'admin');
    }

    // ── POST /admin/colaboradores ─────────────────────────────
    public function gestionarColaborador(): void {
        $this->requireAdminOEvaluador();

        $db     = Database::getConnection();
        $id     = (int) ($_POST['id'] ?? 0);
        $accion = $_POST['accion'] ?? '';

        if (!$id) {
            $this->flash('error', 'ID inválido.');
            $this->redirigir('/admin/colaboradores');
            return;
        }

        if ($accion === 'aprobar') {
            $db->prepare("UPDATE colaboradores SET aprobado = 1 WHERE id = :id")
               ->execute([':id' => $id]);
            $this->flash('exito', 'Colaborador aprobado.');
        } elseif ($accion === 'rechazar') {
            $db->prepare("DELETE FROM colaboradores WHERE id = :id")
               ->execute([':id' => $id]);
            $this->flash('exito', 'Registro eliminado.');
        } else {
            $this->flash('error', 'Acción no reconocida.');
        }

        $this->redirigir('/admin/colaboradores');
    }

    // ══════════════════════════════════════════════════════════
    // FINANZAS
    // ══════════════════════════════════════════════════════════

    // ── GET /admin/finanzas ───────────────────────────────────
    public function finanzas(): void {
        $this->requireAdminOEvaluador();

        $fin       = new FinanzasModel();
        $ingresos  = new IngresoModel();
        $gastos    = new GastoModel();
        $pagos     = new PagoModel();

        $this->render('admin/finanzas', [
            'titulo'              => 'Finanzas',
            'kpis'                => $fin->kpis(),
            'matricula'           => $pagos->totalesMatricula(),
            'fondos'              => $fin->resumenPorFondo(),
            'cuentas'             => $fin->resumenPorCuenta(),
            'flujo'               => $fin->flujoMensual(),
            'pendientes'          => $ingresos->pendientes(),
            'ultimos_ingresos'    => $ingresos->listar([], 8),
            'ultimos_gastos'      => $gastos->recientes(8),
            'gastos_categoria'    => $gastos->totalesPorCategoria(),
            'prestamos'           => (new PrestamoModel())->listar(),
        ], 'admin');
    }

    // ── GET /admin/finanzas/movimientos ───────────────────────
    public function movimientos(): void {
        $this->requireAdminOEvaluador();

        $fin = new FinanzasModel();

        $filtros = [
            'origen'    => $_GET['origen']    ?? '',
            'categoria' => $_GET['categoria'] ?? '',
            'fondo_id'  => $_GET['fondo_id']  ?? '',
            'desde'     => $_GET['desde']     ?? '',
            'hasta'     => $_GET['hasta']     ?? '',
            'aspirante_id' => (int) ($_GET['aspirante_id'] ?? 0),
        ];

        $this->render('admin/finanzas_movimientos', [
            'titulo'      => 'Ingresos y gastos',
            'filtros'     => $filtros,
            'ingresos'    => (new IngresoModel())->listar($filtros),
            'gastos'      => (new GastoModel())->listar($filtros),
            'fondos'      => $fin->fondos(),
            'cuentas'     => $fin->cuentas(),
            'categorias'  => GastoModel::CATEGORIAS,
            'origenes'    => IngresoModel::ORIGENES,
            'aprobados'   => (new AspiranteModel())->todosConEstatus('aprobada'),
            'prestamos'   => (new PrestamoModel())->activos(),
            'tab'         => $_GET['tab'] ?? 'ingresos',
        ], 'admin');
    }

    // ── POST /admin/finanzas/ingreso ──────────────────────────
    public function registrarIngreso(): void {
        $this->requireAdminOEvaluador();

        $volver = '/admin/finanzas/movimientos';
        $datos  = $this->datosIngresoDesdePost($volver);
        if ($datos === null) return;

        $datos['estatus']        = 'confirmado';
        $datos['registrado_via'] = 'admin';
        $datos['registrado_por'] = (int) $_SESSION['usuario_id'];

        (new IngresoModel())->registrar($datos);
        $this->flash('exito', 'Ingreso registrado.');
        $this->redirigir($volver);
    }

    // ── POST /admin/finanzas/gasto ────────────────────────────
    public function registrarGasto(): void {
        $this->requireAdminOEvaluador();

        $volver = '/admin/finanzas/movimientos?tab=gastos';
        $datos  = $this->datosGastoDesdePost($volver);
        if ($datos === null) return;

        (new GastoModel())->registrar($datos, (int) $_SESSION['usuario_id']);
        $this->flash('exito', 'Gasto registrado.');
        $this->redirigir($volver);
    }

    // ── GET /admin/caja ───────────────────────────────────────
    // Carga rápida desde el teléfono. Guarda en las mismas tablas que
    // Finanzas; lo que necesita más datos (matrículas, préstamos y sus
    // devoluciones) se sigue cargando allá.
    public function caja(): void {
        if (empty($_SESSION['usuario_id'])) {
            $_SESSION['tras_login'] = '/admin/caja';
        }
        $this->requireAdminOEvaluador();

        $fin    = new FinanzasModel();
        $lunes  = date('Y-m-d', strtotime('monday this week'));
        $semana = $fin->movimientosDesde($lunes);

        $entro = $salio = 0.0;
        foreach ($semana as $m) {
            if (!$m['cuenta']) continue;
            if ($m['tipo'] === 'ingreso') {
                $entro += $m['monto_usd'];
            } else {
                $salio += $m['monto_usd'];
            }
        }

        $this->render('admin/caja', [
            'titulo'      => 'Caja',
            'es_app'      => true,
            'kpis'        => $fin->kpis(),
            'semana'      => $semana,
            'entro'       => $entro,
            'salio'       => $salio,
            'cuentas'     => $fin->cuentas(),
            'fondos'      => $fin->fondos(),
            'categorias'  => array_diff_key(GastoModel::CATEGORIAS, ['devolucion_prestamo' => 1]),
            'origenes'    => array_diff_key(IngresoModel::ORIGENES, ['matricula' => 1, 'prestamo' => 1]),
            'ultima_tasa' => $fin->ultimaTasa(),
            'tipo'        => ($_GET['tipo'] ?? '') === 'ingreso' ? 'ingreso' : 'gasto',
            'enlaces'     => (new EnlaceCajaModel())->listar(),
            'enlace_nuevo'=> $this->tomarEnlaceNuevo(),
        ], 'admin');
    }

    // ── POST /admin/caja/enlace ───────────────────────────────
    // Crear, regenerar, desactivar o reactivar un enlace de carga
    public function gestionarEnlaceCaja(): void {
        $this->requireAdminOEvaluador();

        $volver  = '/admin/caja#enlaces';
        $enlaces = new EnlaceCajaModel();
        $accion  = $_POST['accion'] ?? '';
        $id      = (int) ($_POST['id'] ?? 0);

        if ($accion === 'crear') {
            $nombre = mb_substr(trim($_POST['nombre'] ?? ''), 0, 100);
            if ($nombre === '') {
                $this->flash('error', 'Escribe el nombre de quien va a usar el enlace.');
                $this->redirigir($volver);
            }
            $_SESSION['enlace_nuevo'] = ['nombre' => $nombre, 'token' => $enlaces->crear($nombre, (int) $_SESSION['usuario_id'])];
            $this->redirigir($volver);
        }

        $enlace = $id ? $enlaces->porId($id) : false;
        if (!$enlace) {
            $this->flash('error', 'No se encontró ese enlace.');
            $this->redirigir($volver);
        }

        switch ($accion) {
            case 'regenerar':
                $_SESSION['enlace_nuevo'] = ['nombre' => $enlace['nombre'], 'token' => $enlaces->regenerar($id)];
                break;
            case 'desactivar':
                $enlaces->activar($id, false);
                $this->flash('exito', "{$enlace['nombre']} ya no puede cargar gastos.");
                break;
            case 'activar':
                $enlaces->activar($id, true);
                $this->flash('exito', "{$enlace['nombre']} puede volver a cargar gastos con el mismo enlace.");
                break;
        }
        $this->redirigir($volver);
    }

    /** El enlace recién creado se muestra una sola vez */
    private function tomarEnlaceNuevo(): ?array {
        $nuevo = $_SESSION['enlace_nuevo'] ?? null;
        unset($_SESSION['enlace_nuevo']);
        if (!$nuevo) return null;

        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return [
            'nombre' => $nuevo['nombre'],
            'url'    => ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/gastos?k=' . $nuevo['token'],
        ];
    }

    // ══════════════════════════════════════════════════════════
    // GASTOS POR ENLACE (sin cuenta)
    // ══════════════════════════════════════════════════════════

    /** Lo del Seminario y los préstamos se carga por Finanzas, no por enlace */
    private const RUBROS_ENLACE_EXCLUIDOS = [
        'devolucion_prestamo' => 1, 'seminario_inscripcion' => 1, 'seminario_mensualidad' => 1,
    ];

    // ── GET /gastos?k=... ─────────────────────────────────────
    public function gastosEnlace(): void {
        $token   = (string) ($_GET['k'] ?? '');
        $enlaces = new EnlaceCajaModel();
        $enlace  = $enlaces->porToken($token);
        if (!$enlace) $this->enlaceInactivo();

        $lunes  = date('Y-m-d', strtotime('monday this week'));
        $semana = array_map(fn($g) => [
            'tipo'      => 'gasto',
            'concepto'  => $g['concepto'],
            'fecha'     => $g['fecha_gasto'],
            'cuenta'    => $g['estatus'] === 'activo',
            'estatus'   => $g['estatus'],
            'monto_usd' => $g['monto_usd'],
            'monto_ves' => $g['monto_ves'],
        ], $enlaces->gastosDesde((int) $enlace['id'], $lunes));

        $fin = new FinanzasModel();
        $this->render('admin/caja', [
            'titulo'      => 'Gastos',
            'es_app'      => true,
            'manifest'    => '/gastos/manifest?k=' . $token,
            'enlace'      => $enlace,
            'token'       => $token,
            'semana'      => $semana,
            'cuentas'     => $fin->cuentas(),
            'fondos'      => [],
            'categorias'  => array_diff_key(GastoModel::CATEGORIAS, self::RUBROS_ENLACE_EXCLUIDOS),
            'origenes'    => [],
            'ultima_tasa' => $fin->ultimaTasa(),
            'tipo'        => 'gasto',
        ], 'admin');
    }

    // ── POST /gastos ──────────────────────────────────────────
    public function registrarGastoEnlace(): void {
        $token   = (string) ($_POST['k'] ?? '');
        $enlaces = new EnlaceCajaModel();
        $enlace  = $enlaces->porToken($token);
        if (!$enlace) $this->enlaceInactivo();

        $volver = '/gastos?k=' . $token;

        if (array_key_exists($_POST['categoria'] ?? '', self::RUBROS_ENLACE_EXCLUIDOS)) {
            $this->flash('error', 'Ese rubro se carga desde Finanzas.');
            $this->redirigir($volver);
        }
        if (trim($_POST['concepto'] ?? '') === '') {
            $_POST['concepto'] = GastoModel::CATEGORIAS[$_POST['categoria'] ?? ''] ?? '';
        }

        $datos = $this->datosGastoDesdePost($volver);
        if ($datos === null) return;

        $datos['fondo_id']    = 0;
        $datos['prestamo_id'] = 0;
        $datos['enlace_id']   = (int) $enlace['id'];

        (new GastoModel())->registrar($datos, (int) $enlace['creado_por']);
        $enlaces->marcarUso((int) $enlace['id']);

        $this->flash('exito', 'Gasto de ' . usd($datos['monto_usd']) . ' guardado.');
        $this->redirigir($volver);
    }

    // ── GET /gastos/manifest?k=... ────────────────────────────
    // Para que el ícono en la pantalla de inicio abra con el enlace de cada quien
    public function manifestEnlace(): void {
        $token = (string) ($_GET['k'] ?? '');
        if (!(new EnlaceCajaModel())->porToken($token)) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: application/manifest+json; charset=utf-8');
        echo json_encode([
            'name'             => 'Gastos · Misioneros Integrales',
            'short_name'       => 'Gastos MI',
            'start_url'        => '/gastos?k=' . $token,
            'scope'            => '/gastos',
            'display'          => 'standalone',
            'background_color' => '#ffffff',
            'theme_color'      => '#167a5e',
            'icons'            => [
                ['src' => '/public/assets/icons/caja-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => '/public/assets/icons/caja-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function enlaceInactivo(): never {
        http_response_code(404);
        $this->render('admin/enlace_inactivo', ['titulo' => 'Enlace no disponible'], 'admin');
        exit;
    }

    // ── POST /admin/caja ──────────────────────────────────────
    public function registrarCaja(): void {
        $this->requireAdminOEvaluador();

        $es_ingreso = ($_POST['tipo'] ?? '') === 'ingreso';
        $volver     = '/admin/caja' . ($es_ingreso ? '?tipo=ingreso' : '');

        // Desde el teléfono el concepto es opcional: si no lo escriben,
        // queda el nombre del rubro o del origen.
        if (trim($_POST['concepto'] ?? '') === '') {
            $_POST['concepto'] = $es_ingreso
                ? (IngresoModel::ORIGENES[$_POST['origen'] ?? ''] ?? '')
                : (GastoModel::CATEGORIAS[$_POST['categoria'] ?? ''] ?? '');
        }

        if ($es_ingreso) {
            if (in_array($_POST['origen'] ?? '', ['matricula', 'prestamo'], true)) {
                $this->flash('error', 'Las matrículas y los préstamos se cargan en Finanzas.');
                $this->redirigir($volver);
            }
            $datos = $this->datosIngresoDesdePost($volver);
            if ($datos === null) return;

            $datos['estatus']        = 'confirmado';
            $datos['registrado_via'] = 'admin';
            $datos['registrado_por'] = (int) $_SESSION['usuario_id'];
            (new IngresoModel())->registrar($datos);
        } else {
            if (($_POST['categoria'] ?? '') === 'devolucion_prestamo') {
                $this->flash('error', 'Las devoluciones de préstamos se cargan en Finanzas.');
                $this->redirigir($volver);
            }
            $datos = $this->datosGastoDesdePost($volver);
            if ($datos === null) return;

            (new GastoModel())->registrar($datos, (int) $_SESSION['usuario_id']);
        }

        $this->flash('exito', ($es_ingreso ? 'Ingreso' : 'Gasto') . ' de ' . usd($datos['monto_usd']) . ' guardado.');
        $this->redirigir($volver);
    }

    // ── POST /admin/finanzas/confirmar ────────────────────────
    public function confirmarIngreso(): void {
        $this->requireAdminOEvaluador();

        $id     = (int) ($_POST['id'] ?? 0);
        $accion = $_POST['accion'] ?? '';
        $notas  = trim($_POST['notas_admin'] ?? '');

        if (!$id || !in_array($accion, ['confirmar', 'rechazar'])) {
            $this->flash('error', 'Solicitud inválida.');
            $this->redirigir('/admin/finanzas');
            return;
        }

        $ingresos = new IngresoModel();
        $admin_id = (int) $_SESSION['usuario_id'];

        if ($accion === 'confirmar') {
            $ok = $ingresos->confirmar($id, $admin_id, $notas ?: null);
            $this->flash($ok ? 'exito' : 'error', $ok ? 'Pago confirmado.' : 'No se pudo confirmar el pago.');
        } else {
            if ($notas === '') {
                $this->flash('error', 'Debes indicar el motivo del rechazo.');
                $this->redirigir('/admin/finanzas');
                return;
            }
            $ok = $ingresos->rechazar($id, $admin_id, $notas);
            $this->flash($ok ? 'exito' : 'error', $ok ? 'Pago rechazado.' : 'No se pudo rechazar.');
        }

        $this->redirigir('/admin/finanzas');
    }

    // ── GET /admin/finanzas/matriculas ────────────────────────
    public function matriculas(): void {
        $this->requireAdminOEvaluador();

        $fin     = new FinanzasModel();
        $pagos   = new PagoModel();
        $resumen = $pagos->resumenPorEstudiante();

        // Cuotas de cada participante, para el detalle desplegable
        $cuotas = [];
        foreach ($resumen as $r) {
            $cuotas[$r['aspirante_id']] = $pagos->cuotasPorAspirante((int) $r['aspirante_id']);
        }

        $this->render('admin/finanzas_matriculas', [
            'titulo'      => 'Matrículas y becas',
            'resumen'     => $resumen,
            'cuotas'      => $cuotas,
            'totales'     => $pagos->totalesMatricula(),
            'cuentas'     => $fin->cuentas(),
            'ultima_tasa' => $fin->ultimaTasa(),
        ], 'admin');
    }

    // ── POST /admin/finanzas/matriculas/pago ──────────────────
    // Abono de matrícula cargado por el admin. Entra confirmado y
    // el reparto sobre las cuotas lo hace IngresoModel::registrar().
    public function registrarPagoMatricula(): void {
        $this->requireAdminOEvaluador();

        $volver = '/admin/finanzas/matriculas';

        $_POST['origen'] = 'matricula';
        if (trim($_POST['concepto'] ?? '') === '') {
            $_POST['concepto'] = 'Abono a matrícula';
        }

        $datos = $this->datosIngresoDesdePost($volver);
        if ($datos === null) return;

        $datos['estatus']        = 'confirmado';
        $datos['registrado_via'] = 'admin';
        $datos['registrado_por'] = (int) $_SESSION['usuario_id'];

        (new IngresoModel())->registrar($datos);
        $this->flash('exito', 'Abono de ' . usd($datos['monto_usd']) . ' registrado.');
        $this->redirigir($volver);
    }

    // ── POST /admin/finanzas/beca ─────────────────────────────
    public function actualizarBeca(): void {
        $this->requireAdminOEvaluador();

        $aspirante_id = (int) ($_POST['aspirante_id'] ?? 0);
        $beca         = (float) ($_POST['beca_pct'] ?? -1);
        $costo        = $_POST['costo_base_usd'] !== '' ? (float) $_POST['costo_base_usd'] : null;

        if (!$aspirante_id || $beca < 0 || $beca > 100) {
            $this->flash('error', 'La beca debe estar entre 0 y 100 por ciento.');
            $this->redirigir('/admin/finanzas/matriculas');
            return;
        }

        (new PagoModel())->actualizarBeca(
            $aspirante_id,
            $beca,
            trim($_POST['beca_notas'] ?? '') ?: null,
            $costo
        );

        $this->flash('exito', 'Beca actualizada y cuotas recalculadas.');
        $this->redirigir('/admin/finanzas/matriculas');
    }

    // ── GET /admin/finanzas/prestamos ─────────────────────────
    public function prestamos(): void {
        $this->requireAdminOEvaluador();

        $fin = new FinanzasModel();

        $this->render('admin/finanzas_prestamos', [
            'titulo'    => 'Préstamos',
            'prestamos' => (new PrestamoModel())->listar(),
            'saldo'     => (new PrestamoModel())->saldoTotal(),
            'fondos'    => $fin->fondos(),
            'cuentas'   => $fin->cuentas(),
        ], 'admin');
    }

    // ── POST /admin/finanzas/prestamo ─────────────────────────
    public function registrarPrestamo(): void {
        $this->requireAdminOEvaluador();

        $volver = '/admin/finanzas/prestamos';
        $datos  = $this->datosPrestamoDesdePost($volver);
        if ($datos === null) return;

        (new PrestamoModel())->registrar($datos, (int) $_SESSION['usuario_id']);
        $this->flash('exito', 'Préstamo registrado. El monto entra a caja y queda como deuda por pagar.');
        $this->redirigir($volver);
    }

    // ── POST /admin/finanzas/fondo ────────────────────────────
    public function crearFondo(): void {
        $this->requireAdminOEvaluador();

        $nombre = trim($_POST['nombre'] ?? '');
        if ($nombre === '') {
            $this->flash('error', 'El fondo necesita un nombre.');
            $this->redirigir('/admin/finanzas');
            return;
        }

        try {
            (new FinanzasModel())->crearFondo(
                $nombre,
                trim($_POST['descripcion'] ?? ''),
                ($_POST['tipo'] ?? 'especifico') === 'general' ? 'general' : 'especifico'
            );
            $this->flash('exito', 'Fondo creado.');
        } catch (PDOException $e) {
            $this->flash('error', 'Ya existe un fondo con ese nombre.');
        }

        $this->redirigir('/admin/finanzas');
    }

    // ── GET /admin/finanzas/cuentas ───────────────────────────
    public function cuentas(): void {
        $this->requireAdminOEvaluador();

        $this->render('admin/finanzas_cuentas', [
            'titulo'  => 'Cuentas',
            'cuentas' => (new FinanzasModel())->resumenPorCuenta(false),
        ], 'admin');
    }

    // ── POST /admin/finanzas/cuenta ───────────────────────────
    public function guardarCuenta(): void {
        $this->requireAdminOEvaluador();

        $volver = '/admin/finanzas/cuentas';
        $nombre = trim($_POST['nombre'] ?? '');
        $tipo   = $_POST['tipo'] ?? '';
        $moneda = $_POST['moneda'] ?? '';
        $pertenece = $_POST['pertenece'] ?? '';

        if ($nombre === ''
            || !in_array($tipo, ['zelle', 'pago_movil', 'transferencia', 'efectivo', 'otro'], true)
            || !in_array($moneda, ['USD', 'VES'], true)
            || !in_array($pertenece, ['cnbv_dime', 'coordinador', ''], true)) {
            $this->flash('error', 'Revisa el nombre, el tipo, la moneda y de quién es la cuenta.');
            $this->redirigir($volver);
            return;
        }

        try {
            (new FinanzasModel())->guardarCuenta([
                'nombre'    => $nombre,
                'tipo'      => $tipo,
                'moneda'    => $moneda,
                'pertenece' => $pertenece ?: null,
                'titular'   => trim($_POST['titular'] ?? ''),
                'detalle'   => trim($_POST['detalle'] ?? ''),
                'activa'    => isset($_POST['activa']) ? 1 : 0,
                'orden'     => max(0, min(127, (int) ($_POST['orden'] ?? 0))),
            ], (int) ($_POST['id'] ?? 0));
            $this->flash('exito', 'Cuenta guardada.');
        } catch (PDOException $e) {
            $this->flash('error', 'Ya existe una cuenta con ese nombre.');
        }

        $this->redirigir($volver);
    }

    // ── POST /admin/finanzas/ingreso/editar ───────────────────
    public function editarIngreso(): void {
        $this->requireAdminOEvaluador();

        $volver   = '/admin/finanzas/movimientos';
        $id       = (int) ($_POST['id'] ?? 0);
        $ingresos = new IngresoModel();
        $actual   = $id ? $ingresos->porId($id) : false;

        if (!$actual) {
            $this->flash('error', 'No se encontró el ingreso.');
            $this->redirigir($volver);
            return;
        }

        // El ingreso de un préstamo es el espejo del préstamo:
        // se edita allá para que los dos queden iguales.
        if ($actual['origen'] === 'prestamo') {
            $this->flash('error', 'Este ingreso viene de un préstamo. Edítalo desde la sección Préstamos.');
            $this->redirigir($volver);
            return;
        }

        $datos = $this->datosIngresoDesdePost($volver);
        if ($datos === null) return;

        if (!empty($actual['solicitud_id'])
            && $datos['destino_recepcion'] !== $actual['destino_recepcion']) {
            $this->flash('error', 'No puedes cambiar quién recibió un ingreso que ya forma parte de una solicitud de traslado.');
            $this->redirigir($volver);
            return;
        }

        $ingresos->editar($id, $datos);
        $this->flash('exito', 'Ingreso actualizado.');
        $this->redirigir($volver);
    }

    // ── POST /admin/finanzas/gasto/editar ─────────────────────
    public function editarGasto(): void {
        $this->requireAdminOEvaluador();

        $volver = '/admin/finanzas/movimientos?tab=gastos';
        $id     = (int) ($_POST['id'] ?? 0);
        $gastos = new GastoModel();

        if (!$id || !$gastos->porId($id)) {
            $this->flash('error', 'No se encontró el gasto.');
            $this->redirigir($volver);
            return;
        }

        $datos = $this->datosGastoDesdePost($volver);
        if ($datos === null) return;

        $gastos->editar($id, $datos);
        $this->flash('exito', 'Gasto actualizado.');
        $this->redirigir($volver);
    }

    // ── POST /admin/finanzas/prestamo/editar ──────────────────
    public function editarPrestamo(): void {
        $this->requireAdminOEvaluador();

        $volver    = '/admin/finanzas/prestamos';
        $id        = (int) ($_POST['id'] ?? 0);
        $prestamos = new PrestamoModel();

        if (!$id || !$prestamos->porId($id)) {
            $this->flash('error', 'No se encontró el préstamo.');
            $this->redirigir($volver);
            return;
        }

        $datos = $this->datosPrestamoDesdePost($volver);
        if ($datos === null) return;

        $prestamos->editar($id, $datos);
        $this->flash('exito', 'Préstamo actualizado. El ingreso en caja se ajustó al nuevo monto.');
        $this->redirigir($volver);
    }

    // ══════════════════════════════════════════════════════════
    // TRASLADOS A TESORERÍA
    // ══════════════════════════════════════════════════════════

    // ── GET /admin/finanzas/traslados ─────────────────────────
    public function traslados(): void {
        $this->requireAdminOEvaluador();

        $traslados = new TrasladoModel();

        $filtros = [
            'desde'          => $_GET['desde']     ?? '',
            'hasta'          => $_GET['hasta']     ?? '',
            'cuenta_id'      => $_GET['cuenta_id'] ?? '',
            'solo_bolivares' => isset($_GET['solo_bolivares']),
        ];

        $this->render('admin/finanzas_traslados', [
            'titulo'       => 'Traslados de fondos',
            'filtros'      => $filtros,
            'solicitudes'  => $traslados->listar(),
            'sin_reportar' => $traslados->ingresosSinReportar($filtros),
            'totales'      => $traslados->totales(),
            'cuentas'      => (new FinanzasModel())->cuentas(),
            'estatus'      => TrasladoModel::ESTATUS,
        ], 'admin');
    }

    // ── POST /admin/finanzas/traslado ─────────────────────────
    public function crearTraslado(): void {
        $this->requireAdminOEvaluador();

        $volver   = '/admin/finanzas/traslados';
        $concepto = trim($_POST['concepto'] ?? '');
        $ingresos = $_POST['ingresos'] ?? [];

        if ($concepto === '' || !is_array($ingresos) || empty($ingresos)) {
            $this->flash('error', 'Ponle un concepto y marca al menos un pago.');
            $this->redirigir($volver);
            return;
        }

        $id = (new TrasladoModel())->crear([
            'fecha'    => $_POST['fecha'] ?: date('Y-m-d'),
            'concepto' => $concepto,
            'destino'  => trim($_POST['destino'] ?? ''),
            'notas'    => trim($_POST['notas'] ?? ''),
        ], $ingresos, (int) $_SESSION['usuario_id']);

        if (!$id) {
            $this->flash('error', 'No se pudo armar la solicitud.');
            $this->redirigir($volver);
            return;
        }

        $this->flash('exito', 'Solicitud armada. Revísala e imprímela para tesorería.');
        $this->redirigir('/admin/finanzas/traslado?id=' . $id);
    }

    // ── POST /admin/finanzas/traslado/estatus ─────────────────
    public function cambiarEstatusTraslado(): void {
        $this->requireAdminOEvaluador();

        $id      = (int) ($_POST['id'] ?? 0);
        $estatus = $_POST['estatus'] ?? '';

        if (!$id || !(new TrasladoModel())->cambiarEstatus($id, $estatus)) {
            $this->flash('error', 'No se pudo cambiar el estado de la solicitud.');
        } else {
            $this->flash('exito', $estatus === 'anulada'
                ? 'Solicitud anulada. Sus pagos vuelven a quedar sin reportar.'
                : 'Solicitud marcada como ' . TrasladoModel::ESTATUS[$estatus] . '.');
        }

        $this->redirigir('/admin/finanzas/traslados');
    }

    // ── GET /admin/finanzas/traslado ──────────────────────────
    // El listado que se le manda a tesorería, listo para imprimir
    // o guardar en PDF desde el navegador.
    public function verTraslado(): void {
        $this->requireAdminOEvaluador();

        $traslados = new TrasladoModel();
        $solicitud = $traslados->conTotales((int) ($_GET['id'] ?? 0));

        if (!$solicitud) {
            $this->flash('error', 'Esa solicitud no existe.');
            $this->redirigir('/admin/finanzas/traslados');
            return;
        }

        // Tesorería solo verifica las transacciones: esa versión sale sin
        // nombres y con los pagos de una misma referencia en una línea.
        $sin_nombres = isset($_GET['sin_nombres']);

        $this->render('admin/traslado_imprimir', [
            'titulo'      => 'Solicitud ' . $solicitud['codigo'],
            'solicitud'   => $solicitud,
            'pagos'       => $sin_nombres
                             ? $traslados->pagosAgrupados((int) $solicitud['id'])
                             : $traslados->pagosDe((int) $solicitud['id']),
            'sin_nombres' => $sin_nombres,
        ], 'impresion');
    }

    // ══════════════════════════════════════════════════════════
    // SEMINARIO (STBV)
    // ══════════════════════════════════════════════════════════

    // ── GET /admin/finanzas/seminario ─────────────────────────
    public function seminario(): void {
        $this->requireAdminOEvaluador();

        $sem     = new SeminarioModel();
        $resumen = $sem->resumenPorEstudiante();

        $cargos = [];
        foreach ($resumen as $r) {
            $cargos[$r['aspirante_id']] = $sem->cargosPorAspirante((int) $r['aspirante_id']);
        }

        $fin = new FinanzasModel();

        $this->render('admin/finanzas_seminario', [
            'titulo'      => 'Seminario (STBV)',
            'resumen'     => $resumen,
            'cargos'      => $cargos,
            'pendientes'  => $sem->pendientes(),
            'totales'     => $sem->totales(),
            'conceptos'   => SeminarioModel::CONCEPTOS,
            'cuentas'     => $fin->cuentas(),
            'fondos'      => $fin->fondos(),
            'ultima_tasa' => $fin->ultimaTasa(),
        ], 'admin');
    }

    // ══════════════════════════════════════════════════════════
    // PRESUPUESTO CONTRA LO REAL
    // ══════════════════════════════════════════════════════════

    // ── GET /admin/finanzas/presupuesto ───────────────────────
    public function presupuesto(): void {
        $this->requireAdminOEvaluador();

        $pre    = new PresupuestoModel();
        $fases  = $pre->fases();
        $cuadro = $pre->cuadro();
        [$ids, $etiqueta, $ver] = $pre->seleccion($fases, (string) ($_GET['fase'] ?? ''));

        $por_fase = [];
        foreach ($fases as $f) {
            $por_fase[] = $f + PresupuestoModel::totales($pre->filas($cuadro, [(int) $f['id']]));
        }
        $fuera = PresupuestoModel::totales($pre->filas($cuadro, [0]));

        $filas = $pre->filas($cuadro, $ids);

        $this->render('admin/finanzas_presupuesto', [
            'titulo'      => 'Presupuesto',
            'fases'       => $fases,
            'por_fase'    => $por_fase,
            'fuera'       => $fuera,
            'ver'         => $ver,
            'etiqueta'    => $etiqueta,
            'filas'       => $filas,
            'totales'     => PresupuestoModel::totales($filas),
            'adicionales' => $pre->adicionales($fases, $ids),
            'categorias'  => GastoModel::CATEGORIAS,
        ], 'admin');
    }

    // ── POST /admin/finanzas/seminario/generar ────────────────
    public function generarCargosSeminario(): void {
        $this->requireAdminOEvaluador();

        $generados = (new SeminarioModel())->generarParaAprobados();

        $this->flash(
            $generados ? 'exito' : 'error',
            $generados
                ? "Cargos generados para $generados participante" . ($generados === 1 ? '' : 's') . '.'
                : 'Todos los participantes aprobados ya tenían sus cargos.'
        );
        $this->redirigir('/admin/finanzas/seminario');
    }

    // ── POST /admin/finanzas/seminario/pago ───────────────────
    // Un pago al Seminario es un gasto del programa; los cargos que
    // cubre quedan amarrados a ese gasto.
    public function registrarPagoSeminario(): void {
        $this->requireAdminOEvaluador();

        $volver = '/admin/finanzas/seminario';
        $cargos = $_POST['cargos'] ?? [];

        if (!is_array($cargos) || empty($cargos)) {
            $this->flash('error', 'Marca los cargos que cubre el pago.');
            $this->redirigir($volver);
            return;
        }

        $sem   = new SeminarioModel();
        $total = $sem->totalDeCargos($cargos);

        if ($total <= 0) {
            $this->flash('error', 'Esos cargos ya estaban pagados.');
            $this->redirigir($volver);
            return;
        }

        // El monto del gasto es la suma de lo que se está saldando,
        // salvo que lo escriban a mano (pago en Bs, por ejemplo).
        if ((float) ($_POST['monto_usd'] ?? 0) <= 0 && (float) ($_POST['monto_ves'] ?? 0) <= 0) {
            $_POST['monto_usd'] = $total;
        }
        if (trim($_POST['concepto'] ?? '') === '') {
            $_POST['concepto'] = 'Pago al Seminario — ' . count($cargos) . ' cargo' . (count($cargos) === 1 ? '' : 's');
        }
        if (trim($_POST['beneficiario'] ?? '') === '') {
            $_POST['beneficiario'] = 'Seminario Teológico Bautista de Venezuela';
        }

        $datos = $this->datosGastoDesdePost($volver);
        if ($datos === null) return;

        $gasto_id = (new GastoModel())->registrar($datos, (int) $_SESSION['usuario_id']);
        $marcados = $sem->marcarPagados($cargos, $gasto_id, $datos['fecha_gasto']);

        $this->flash('exito', "Pago de " . usd($datos['monto_usd']) . " registrado: $marcados cargos saldados.");
        $this->redirigir($volver);
    }

    // ── POST /admin/finanzas/seminario/cargo ──────────────────
    public function guardarCargoSeminario(): void {
        $this->requireAdminOEvaluador();

        $volver = '/admin/finanzas/seminario';
        $sem    = new SeminarioModel();
        $accion = $_POST['accion'] ?? 'agregar';
        $id     = (int) ($_POST['id'] ?? 0);

        if ($accion === 'eliminar') {
            $ok = $id && $sem->eliminarCargo($id);
            $this->flash($ok ? 'exito' : 'error',
                $ok ? 'Cargo eliminado.' : 'Un cargo ya pagado no se puede eliminar.');
            $this->redirigir($volver);
            return;
        }

        $descripcion = trim($_POST['descripcion'] ?? '');
        $monto       = (float) ($_POST['monto_usd'] ?? 0);

        if ($descripcion === '' || $monto < 0) {
            $this->flash('error', 'Revisa la descripción y el monto del cargo.');
            $this->redirigir($volver);
            return;
        }

        $datos = [
            'aspirante_id' => (int) ($_POST['aspirante_id'] ?? 0),
            'trimestre'    => max(1, (int) ($_POST['trimestre'] ?? 1)),
            'concepto'     => array_key_exists($_POST['concepto'] ?? '', SeminarioModel::CONCEPTOS)
                              ? $_POST['concepto'] : 'otro',
            'descripcion'  => $descripcion,
            'monto_usd'    => $monto,
            'estatus'      => ($_POST['estatus'] ?? '') === 'exonerado' ? 'exonerado' : 'pendiente',
            'notas'        => trim($_POST['notas'] ?? ''),
        ];

        if ($accion === 'editar') {
            $ok = $id && $sem->editarCargo($id, $datos);
            $this->flash($ok ? 'exito' : 'error',
                $ok ? 'Cargo actualizado.' : 'Un cargo ya pagado no se puede cambiar.');
        } else {
            if (!$datos['aspirante_id']) {
                $this->flash('error', 'Indica de qué participante es el cargo.');
                $this->redirigir($volver);
                return;
            }
            $sem->agregarCargo($datos);
            $this->flash('exito', 'Cargo agregado.');
        }

        $this->redirigir($volver);
    }

    // ── Armado y validación de los formularios ────────────────
    // Se comparten entre registrar y editar para que las reglas
    // no se dupliquen y no se desincronicen con el tiempo.

    private function datosIngresoDesdePost(string $volver): ?array {
        $origen = $_POST['origen'] ?? '';
        $montos = $this->normalizarMontos($_POST);

        if (!array_key_exists($origen, IngresoModel::ORIGENES) || $montos['monto_usd'] <= 0) {
            $this->flash('error', 'Revisa el origen y el monto del ingreso.');
            $this->redirigir($volver);
            return null;
        }

        $concepto = trim($_POST['concepto'] ?? '');
        if ($concepto === '') {
            $this->flash('error', 'El concepto es obligatorio.');
            $this->redirigir($volver);
            return null;
        }

        $destino_recepcion = (new FinanzasModel())->pertenenciaDeCuenta((int) ($_POST['cuenta_id'] ?? 0))
            ?? $_POST['destino_recepcion'] ?? ($origen === 'matricula' ? 'cnbv_dime' : '');
        if (!in_array($destino_recepcion, ['cnbv_dime', 'coordinador', 'por_clasificar'], true)) {
            $this->flash('error', 'Selecciona dónde se recibió el dinero.');
            $this->redirigir($volver);
            return null;
        }

        $aspirante_id = $origen === 'matricula' ? (int) ($_POST['aspirante_id'] ?? 0) : 0;
        if ($origen === 'matricula' && !$aspirante_id) {
            $this->flash('error', 'Indica de qué participante es la matrícula.');
            $this->redirigir($volver);
            return null;
        }

        $ruta = null;
        if (!empty($_FILES['comprobante']['name'])) {
            $ruta = $this->subirComprobante($_FILES['comprobante'], 'ing');
            if ($ruta === false) {
                $this->flash('error', 'Archivo inválido. Usa JPG, PNG o PDF (máx 5 MB).');
                $this->redirigir($volver);
                return null;
            }
        }

        return [
            'fecha'            => $_POST['fecha'] ?: date('Y-m-d'),
            'origen'           => $origen,
            'aspirante_id'     => $aspirante_id ?: null,
            'fondo_id'         => (int) ($_POST['fondo_id']  ?? 0),
            'cuenta_id'        => (int) ($_POST['cuenta_id'] ?? 0),
            'destino_recepcion' => $destino_recepcion,
            'aportante'        => trim($_POST['aportante'] ?? ''),
            'concepto'         => $concepto,
            'monto_usd'        => $montos['monto_usd'],
            'monto_ves'        => $montos['monto_ves'],
            'tasa_cambio'      => $montos['tasa'],
            'metodo_pago'      => $_POST['metodo_pago'] ?? 'efectivo',
            'banco_origen'     => trim($_POST['banco_origen'] ?? ''),
            'referencia'       => trim($_POST['referencia'] ?? ''),
            'comprobante_ruta' => $ruta,
            'notas'            => trim($_POST['notas'] ?? ''),
        ];
    }

    private function datosGastoDesdePost(string $volver): ?array {
        $concepto  = trim($_POST['concepto'] ?? '');
        $categoria = $_POST['categoria'] ?? '';
        $montos    = $this->normalizarMontos($_POST);

        if ($concepto === '' || !array_key_exists($categoria, GastoModel::CATEGORIAS) || $montos['monto_usd'] <= 0) {
            $this->flash('error', 'Concepto, rubro y monto son obligatorios.');
            $this->redirigir($volver);
            return null;
        }

        $prestamo_id = (int) ($_POST['prestamo_id'] ?? 0);
        if ($categoria === 'devolucion_prestamo' && !$prestamo_id) {
            $this->flash('error', 'Indica a qué préstamo corresponde la devolución.');
            $this->redirigir($volver);
            return null;
        }

        $cobertura = ($_POST['cobertura'] ?? '') === 'adicional' ? 'adicional' : 'presupuesto';
        $motivo    = $cobertura === 'adicional' ? trim($_POST['cobertura_motivo'] ?? '') : '';
        if ($cobertura === 'adicional' && $motivo === '') {
            $this->flash('error', 'Di por qué es un gasto adicional, para que conste en el informe.');
            $this->redirigir($volver);
            return null;
        }

        $ruta = null;
        if (!empty($_FILES['comprobante']['name'])) {
            $ruta = $this->subirComprobante($_FILES['comprobante'], 'gasto');
            if ($ruta === false) {
                $this->flash('error', 'Archivo inválido. Usa JPG, PNG o PDF (máx 5 MB).');
                $this->redirigir($volver);
                return null;
            }
        }

        return [
            'fecha_gasto'      => $_POST['fecha_gasto'] ?: date('Y-m-d'),
            'concepto'         => $concepto,
            'categoria'        => $categoria,
            'cobertura'        => $cobertura,
            'cobertura_motivo' => mb_substr($motivo, 0, 200),
            'fondo_id'         => (int) ($_POST['fondo_id']  ?? 0),
            'cuenta_id'        => (int) ($_POST['cuenta_id'] ?? 0),
            'prestamo_id'      => $prestamo_id,
            'beneficiario'     => trim($_POST['beneficiario'] ?? ''),
            'monto_usd'        => $montos['monto_usd'],
            'monto_ves'        => $montos['monto_ves'],
            'tasa_cambio'      => $montos['tasa'],
            'metodo_pago'      => $_POST['metodo_pago'] ?? 'efectivo',
            'referencia'       => trim($_POST['referencia'] ?? ''),
            'comprobante_ruta' => $ruta,
            'notas'            => trim($_POST['notas'] ?? ''),
        ];
    }

    private function datosPrestamoDesdePost(string $volver): ?array {
        $prestamista = trim($_POST['prestamista'] ?? '');
        $concepto    = trim($_POST['concepto'] ?? '');
        $montos      = $this->normalizarMontos($_POST);

        $destino_recepcion = (new FinanzasModel())->pertenenciaDeCuenta((int) ($_POST['cuenta_id'] ?? 0))
            ?? $_POST['destino_recepcion'] ?? 'coordinador';
        if (!in_array($destino_recepcion, ['cnbv_dime', 'coordinador', 'por_clasificar'], true)) {
            $this->flash('error', 'Selecciona dónde se recibió el préstamo.');
            $this->redirigir($volver);
            return null;
        }

        if ($prestamista === '' || $concepto === '' || $montos['monto_usd'] <= 0) {
            $this->flash('error', 'Quién prestó, para qué y cuánto son obligatorios.');
            $this->redirigir($volver);
            return null;
        }

        return [
            'prestamista'      => $prestamista,
            'telefono'         => trim($_POST['telefono'] ?? ''),
            'concepto'         => $concepto,
            'fondo_id'         => (int) ($_POST['fondo_id']  ?? 0),
            'cuenta_id'        => (int) ($_POST['cuenta_id'] ?? 0),
            'destino_recepcion' => $destino_recepcion,
            'monto_usd'        => $montos['monto_usd'],
            'monto_ves'        => $montos['monto_ves'],
            'tasa_cambio'      => $montos['tasa'],
            'metodo_pago'      => $_POST['metodo_pago'] ?? 'efectivo',
            'referencia'       => trim($_POST['referencia'] ?? ''),
            'fecha_prestamo'   => $_POST['fecha_prestamo'] ?: date('Y-m-d'),
            'fecha_compromiso' => $_POST['fecha_compromiso'] ?? '',
            'notas'            => trim($_POST['notas'] ?? ''),
        ];
    }

    // ── POST /admin/finanzas/anular ───────────────────────────
    // Un movimiento no se borra: se anula. Se queda registrado,
    // deja de contar en los totales y guarda quién y por qué.
    public function anularMovimiento(): void {
        $this->requireAdminOEvaluador();

        $tipo   = $_POST['tipo']   ?? '';
        $id     = (int) ($_POST['id'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');
        $admin  = (int) $_SESSION['usuario_id'];

        $destinos = [
            'ingreso'  => '/admin/finanzas/movimientos',
            'gasto'    => '/admin/finanzas/movimientos?tab=gastos',
            'prestamo' => '/admin/finanzas/prestamos',
        ];
        $volver = $destinos[$tipo] ?? '/admin/finanzas';

        if (!$id || !isset($destinos[$tipo])) {
            $this->flash('error', 'Solicitud inválida.');
            $this->redirigir($volver);
            return;
        }
        if ($motivo === '') {
            $this->flash('error', 'Escribe el motivo de la anulación.');
            $this->redirigir($volver);
            return;
        }

        if ($tipo === 'ingreso') {
            $ingresos = new IngresoModel();
            $ing      = $ingresos->porId($id);
            if ($ing && $ing['origen'] === 'prestamo') {
                $this->flash('error', 'Este ingreso viene de un préstamo. Anula el préstamo y el ingreso se va con él.');
                $this->redirigir($volver);
                return;
            }
            $ok = $ingresos->anular($id, $admin, $motivo);
            $this->flash($ok ? 'exito' : 'error',
                $ok ? 'Ingreso anulado. Ya no cuenta en los totales.' : 'No se pudo anular el ingreso.');

        } elseif ($tipo === 'gasto') {
            $ok = (new GastoModel())->anular($id, $admin, $motivo);
            $this->flash($ok ? 'exito' : 'error',
                $ok ? 'Gasto anulado. Ya no cuenta en los totales.' : 'No se pudo anular el gasto.');

        } else {
            $res = (new PrestamoModel())->anular($id, $admin, $motivo);
            $this->flash($res['ok'] ? 'exito' : 'error', $res['msg']);
        }

        $this->redirigir($volver);
    }

    // ── POST /admin/finanzas/reactivar ────────────────────────
    public function reactivarMovimiento(): void {
        $this->requireAdminOEvaluador();

        $tipo = $_POST['tipo'] ?? '';
        $id   = (int) ($_POST['id'] ?? 0);

        $destinos = [
            'ingreso'  => '/admin/finanzas/movimientos',
            'gasto'    => '/admin/finanzas/movimientos?tab=gastos',
            'prestamo' => '/admin/finanzas/prestamos',
        ];
        $volver = $destinos[$tipo] ?? '/admin/finanzas';

        if (!$id || !isset($destinos[$tipo])) {
            $this->flash('error', 'Solicitud inválida.');
            $this->redirigir($volver);
            return;
        }

        $ok = match ($tipo) {
            'ingreso'  => (new IngresoModel())->reactivar($id),
            'gasto'    => (new GastoModel())->reactivar($id),
            'prestamo' => (new PrestamoModel())->reactivar($id),
        };

        $this->flash($ok ? 'exito' : 'error',
            $ok ? 'Movimiento reactivado. Vuelve a contar en los totales.'
                : 'No se pudo reactivar el movimiento.');
        $this->redirigir($volver);
    }

    // ── GET /admin/finanzas/exportar ──────────────────────────
    public function exportarFinanzas(): void {
        $this->requireAdminOEvaluador();

        $tipo  = $_GET['tipo'] ?? 'ingresos';
        $fecha = date('Y-m-d');

        header('Content-Type: text/csv; charset=utf-8');

        if ($tipo === 'gastos') {
            header("Content-Disposition: attachment; filename=gastos_{$fecha}.csv");
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8
            fputcsv($out, ['Fecha','Concepto','Categoría','Cobertura','Motivo','Fondo','Cuenta','Beneficiario','Monto USD','Monto Bs','Tasa','Método','Referencia','Registrado por','Notas'], ';');
            foreach ((new GastoModel())->todosParaExportar() as $r) {
                fputcsv($out, [
                    $r['fecha_gasto'], $r['concepto'],
                    GastoModel::CATEGORIAS[$r['categoria']] ?? $r['categoria'],
                    $r['cobertura'] === 'adicional' ? 'Adicional' : 'Presupuestado', $r['cobertura_motivo'],
                    $r['fondo'], $r['cuenta'], $r['beneficiario'],
                    $r['monto_usd'], $r['monto_ves'], $r['tasa_cambio'],
                    $r['metodo_pago'], $r['referencia'], $r['registrado_por'], $r['notas'],
                ], ';');
            }
        } elseif ($tipo === 'traslado') {
            $traslados = new TrasladoModel();
            $solicitud = $traslados->conTotales((int) ($_GET['id'] ?? 0));
            if (!$solicitud) { http_response_code(404); exit; }

            $sin_nombres = isset($_GET['sin_nombres']);
            $sufijo      = $sin_nombres ? '-sin-nombres' : '';

            header("Content-Disposition: attachment; filename={$solicitud['codigo']}{$sufijo}.csv");
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            if ($sin_nombres) {
                fputcsv($out, ['Fecha','Monto Bs','Tasa','Monto USD','Banco emisor','Tipo de pago','Referencia','Observación'], ';');
                foreach ($traslados->pagosAgrupados((int) $solicitud['id']) as $r) {
                    fputcsv($out, [
                        $r['fecha'],
                        number_format($r['monto_ves'], 2, '.', ''),
                        $r['tasa_cambio'],
                        number_format($r['monto_usd'], 2, '.', ''),
                        $r['banco_origen'], IngresoModel::METODOS[$r['metodo_pago']] ?? $r['metodo_pago'],
                        $r['referencia'], $r['observacion'],
                    ], ';');
                }
                fputcsv($out, ['TOTAL', $solicitud['total_ves'], '', $solicitud['total_usd'], '', '', '', ''], ';');
            } else {
                fputcsv($out, ['Fecha','Participante','Cédula','Concepto','Banco origen','Referencia','Método','Monto Bs','Tasa','Monto USD'], ';');
                foreach ($traslados->pagosDe((int) $solicitud['id']) as $r) {
                    fputcsv($out, [
                        $r['fecha'], $r['de_quien'], $r['cedula'], $r['concepto'],
                        $r['banco_origen'], $r['referencia'], $r['metodo_pago'],
                        $r['monto_ves'], $r['tasa_cambio'], $r['monto_usd'],
                    ], ';');
                }
                fputcsv($out, ['', '', '', '', '', '', 'TOTAL', $solicitud['total_ves'], '', $solicitud['total_usd']], ';');
            }
        } elseif ($tipo === 'seminario') {
            header("Content-Disposition: attachment; filename=seminario_{$fecha}.csv");
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['Participante','Cédula','Trimestre','Concepto','Descripción','Monto USD','Estatus','Fecha de pago'], ';');
            $sem = new SeminarioModel();
            foreach ($sem->resumenPorEstudiante() as $r) {
                foreach ($sem->cargosPorAspirante((int) $r['aspirante_id']) as $c) {
                    fputcsv($out, [
                        $r['nombre'], $r['cedula'], $c['trimestre'],
                        SeminarioModel::CONCEPTOS[$c['concepto']] ?? $c['concepto'],
                        $c['descripcion'], $c['monto_usd'], $c['estatus'], $c['fecha_pago'],
                    ], ';');
                }
            }
        } elseif ($tipo === 'presupuesto') {
            $pre    = new PresupuestoModel();
            $fases  = $pre->fases();
            [$ids, $etiqueta, $ver] = $pre->seleccion($fases, (string) ($_GET['fase'] ?? ''));
            $filas  = $pre->filas($pre->cuadro(), $ids);
            $t      = PresupuestoModel::totales($filas);

            header("Content-Disposition: attachment; filename=presupuesto-{$ver}_{$fecha}.csv");
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['Presupuesto contra lo real — ' . $etiqueta], ';');
            fputcsv($out, ['Rubro','Presupuestado USD','Gastado previsto USD','Gastado adicional USD','Total gastado USD','Diferencia USD'], ';');
            foreach ($filas as $f) {
                $gastado = $f['previsto'] + $f['adicional'];
                fputcsv($out, [
                    $f['nombre'],
                    number_format($f['presupuesto'], 2, '.', ''), number_format($f['previsto'], 2, '.', ''),
                    number_format($f['adicional'], 2, '.', ''), number_format($gastado, 2, '.', ''),
                    number_format($f['presupuesto'] - $gastado, 2, '.', ''),
                ], ';');
            }
            fputcsv($out, [
                'TOTAL',
                number_format($t['presupuesto'], 2, '.', ''), number_format($t['previsto'], 2, '.', ''),
                number_format($t['adicional'], 2, '.', ''), number_format($t['gastado'], 2, '.', ''),
                number_format($t['diferencia'], 2, '.', ''),
            ], ';');

            fputcsv($out, [], ';');
            fputcsv($out, ['Gastos adicionales'], ';');
            fputcsv($out, ['Fecha','Concepto','Rubro','A quién','Motivo','Monto USD','Monto Bs'], ';');
            foreach ($pre->adicionales($fases, $ids) as $g) {
                fputcsv($out, [
                    $g['fecha_gasto'], $g['concepto'],
                    GastoModel::CATEGORIAS[$g['categoria']] ?? $g['categoria'],
                    $g['beneficiario'], $g['cobertura_motivo'], $g['monto_usd'], $g['monto_ves'],
                ], ';');
            }
        } elseif ($tipo === 'matriculas') {
            header("Content-Disposition: attachment; filename=matriculas_{$fecha}.csv");
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['Participante','Cédula','Costo base USD','Beca %','A pagar USD','Pagado USD','Saldo USD','Cuotas completadas','Próximo vencimiento'], ';');
            foreach ((new PagoModel())->resumenPorEstudiante() as $r) {
                fputcsv($out, [
                    $r['nombre'], $r['cedula'], $r['costo_base_usd'], $r['beca_pct'],
                    $r['total_a_pagar'], $r['total_pagado'],
                    round((float)$r['total_a_pagar'] - (float)$r['total_pagado'], 2),
                    $r['cuotas_completadas'] . '/' . $r['total_cuotas'],
                    $r['proximo_vencimiento'],
                ], ';');
            }
        } else {
            header("Content-Disposition: attachment; filename=ingresos_{$fecha}.csv");
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['Fecha','Origen','De quién','Concepto','Fondo','Cuenta','Monto USD','Monto Bs','Tasa','Método','Referencia','Estatus','Notas'], ';');
            foreach ((new IngresoModel())->todosParaExportar() as $r) {
                fputcsv($out, [
                    $r['fecha'],
                    IngresoModel::ORIGENES[$r['origen']] ?? $r['origen'],
                    $r['de_quien'], $r['concepto'], $r['fondo'], $r['cuenta'],
                    $r['monto_usd'], $r['monto_ves'], $r['tasa_cambio'],
                    $r['metodo_pago'], $r['referencia'], $r['estatus'], $r['notas'],
                ], ';');
            }
        }

        fclose($out);
        exit;
    }

    /**
     * Un movimiento puede venir en USD o en bolívares. Si viene en Bs
     * con tasa, se convierte: todo se consolida en USD.
     */
    private function normalizarMontos(array $post): array {
        $usd  = (float) ($post['monto_usd']   ?? 0);
        $ves  = (float) ($post['monto_ves']   ?? 0);
        $tasa = (float) ($post['tasa_cambio'] ?? 0);

        // Con Bs y tasa, los dólares salen de ahí aunque venga un USD cargado:
        // al editar, el USD viejo llega precargado y tapaba la tasa corregida.
        if ($ves > 0 && $tasa > 0) {
            $usd = round($ves / $tasa, 2);
        }

        return [
            'monto_usd' => $usd,
            'monto_ves' => $ves ?: null,
            'tasa'      => $tasa ?: null,
        ];
    }


    // ── Helpers ───────────────────────────────────────────────
    private function requireAdminOEvaluador(): void {
        if (empty($_SESSION['usuario_id'])) {
            $this->redirigir('/login');
        }
        if (!in_array($_SESSION['usuario_rol'], ['admin', 'evaluador'])) {
            http_response_code(403);
            require APP_PATH . '/views/errors/403.php';
            exit;
        }
    }

    /**
     * Sube un comprobante de pago/gasto al servidor.
     * @return string|false  Ruta relativa o false si hay error
     */
    private function subirComprobante(array $file, string $prefijo = 'comp'): string|false {
        $extPermitidas = ['jpg','jpeg','png','pdf'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $extPermitidas)) return false;
        if ($file['size'] > 5 * 1024 * 1024) return false;

        $dir = BASE_PATH . '/uploads/comprobantes/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $nombre = $prefijo . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . $nombre)) return false;

        return 'uploads/comprobantes/' . $nombre;
    }

    private function contarPorEstatus(string $estatus, string $cohorte = ''): int {
        $where  = [];
        $params = [];

        if ($estatus !== '') {
            $where[] = 'estatus = :e';
            $params[':e'] = $estatus;
        }
        if ($cohorte !== '') {
            $where[] = 'cohorte = :c';
            $params[':c'] = (int) $cohorte;
        }

        $sql  = 'SELECT COUNT(*) FROM aspirantes';
        $sql .= $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
