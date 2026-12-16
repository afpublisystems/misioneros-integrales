# PROJECT_CONTEXT.md
# Proyecto: Misioneros Integrales — Sistema Web CNBV/DIME
# Última actualización: 09/09/2026 (v8)
# Roles: Gemini = Arquitecto | Claude = Ejecutor (código PHP/MVC/CSS)

---

## INFORMACIÓN DEL PROGRAMA

- **Nombre:** Programa de Formación Misioneros Integrales
- **Organización:** CNBV / DIME (Convención Nacional Bautista de Venezuela)
- **Lema:** "De la formación a la misión: Transforma, Multiplica e Impacta" — Mateo 13:23
- **Dominio objetivo:** misionerosintegrales.com
- **Contacto principal:** José Ramos 0424-5886540 / Yohanna de Ramos 0424-5905392
- **Email:** misionerosintegrales.cnbv@gmail.com
- **Capacidad:** 40 participantes por ciclo
- **Perfil aspirante:** 18-40 años, bautizado +1 año, sin cargas que limiten movilidad
- **Certificación:** Licenciatura en Teología — Mención Misiones (al completar 3 ciclos)

---

## ITINERARIO CICLO 1 — VIGENTE (reprogramado) — Sep 2026 a May 2027 (8 meses)

> ⚠️ **Reprogramado por la contingencia.** El arranque estaba previsto para julio 2026, pero
> se pospuso por la situación tras el doble sismo en Venezuela. El Ciclo 1 de esta primera cohorte
> arranca con 3 meses en La Guaira para acompañar a las iglesias de la zona (fortalecimiento y
> apertura de obras nuevas). Los Teques, Maracay y Trujillo salen del Ciclo 1 de este grupo y se
> ejecutan en su **2do ciclo**. Para cohortes de próximos años esas 3 ciudades vuelven al Ciclo 1.

| # | Fechas | Ciudad | Estado | Nota |
|---|--------|--------|--------|------|
| 1 | 15-09 → 14-12-2026 | La Guaira | La Guaira | 3 meses · apoyo a iglesias (15-09/12-10, 14-10/16-11, 17-11/14-12) |
| 2 | 19-01 → 15-02-2027 | Barquisimeto | Lara | — |
| 3 | 16-02 → 15-03-2027 | Acarigua | Portuguesa | — |
| 4 | 16-03 → 12-04-2027 | San Felipe | Yaracuy | — |
| 5 | 13-04 → 10-05-2027 | Valencia | Carabobo | Cierre de ciclo |

### Itinerario ORIGINAL (previo a la contingencia — archivado)

| # | Mes | Ciudad | Estado | Sede |
|---|-----|--------|--------|------|
| 1 | Julio | Los Teques | Miranda | STBV |
| 2 | Agosto | Maracay | Aragua | — |
| 3 | Septiembre | San Felipe | Yaracuy | — |
| 4 | Octubre | Valencia | Carabobo | CBCC |
| 5 | Noviembre | Acarigua | Portuguesa | — |
| 6 | Dic–Ene | Barquisimeto | Lara | 15 días c/u |
| 7 | Febrero | Trujillo | Trujillo | — |

---

## STACK TECNOLÓGICO

| Componente | Tecnología |
|------------|------------|
| Entorno local | Docker Desktop (Windows) |
| Backend | PHP 8.2-apache |
| Base de datos | MySQL 8.0 |
| Arquitectura | MVC (PHP puro, sin framework) |
| Frontend | HTML + CSS (Montserrat) + Font Awesome 6.5 |
| Puerto web | localhost:8080 |
| Puerto MySQL | 3308 externo / 3306 interno |
| phpMyAdmin | localhost:8081 |
| Ruta local | C:\xampp\htdocs\misioneros-integrales\ |
| Carpeta fuente | ./src/ (mapeada a /var/www/html) |
| Repo GitHub | https://github.com/afpublisystems/misioneros-integrales |

---

## PALETA DE COLORES OFICIAL

| Variable CSS | Hex | Uso |
|---|---|---|
| `--verde` | `#167a5e` | Color principal |
| `--verde-dark` | `#0f5a45` | Footer, hover, sidebar admin |
| `--verde-light` | `#e8f5f0` | Fondos suaves |
| `--dorado` | `#cea237` | Títulos destacados, acentos |
| `--naranja` | `#F7941D` | CTA principal |
| `--azul` | `#003d6b` | Texto oscuro, CNBV |

---

## LOGOS — `src/public/assets/logos/`

| Archivo | Descripción | Uso |
|---------|-------------|-----|
| `logo-mi-completo-t.png` | Logo completo colores originales, fondo transparente | Hero |
| `logo-mi-completo-w.png` | Logo completo todo blanco | Carrusel aliados, footer fondos oscuros |
| `logo-mi-t.png` | Solo isotipo, colores originales | Navbar fondo claro |
| `logo-mi-w.png` | Solo isotipo, todo blanco | Navbar fondo verde, sidebar admin |
| `logo-cnbv-t.png` | CNBV sin fondo blanco | Login, footer |
| `logo-dime-t.png` | DIME sin fondo blanco | Login, footer |

> Generados con Pillow desde `propuesta_logo.png` (1996×1001px, fondo negro removido)

---

## ESTRUCTURA DE CARPETAS

```
C:\xampp\htdocs\misioneros-integrales\
├── docker-compose.yml
├── Dockerfile (PHP 8.2 + pdo_mysql + mod_rewrite)
├── database/
│   ├── schema.sql                          ✅ 8 tablas + datos iniciales
│   └── migracion_001_nota_evaluador.sql    ✅ YA APLICADA
└── src/
    ├── .htaccess                           ✅ Router MVC
    ├── index.php                           ✅ Router principal con tabla de rutas
    ├── PROJECT_CONTEXT.md                  ✅ Este archivo
    ├── app/
    │   ├── config/db.php                   ✅ PDO Singleton (Database::getConnection())
    │   ├── controllers/
    │   │   ├── Controller.php              ✅ Clase base (render, redirigir, requireAuth)
    │   │   ├── PublicoController.php       ✅ 6 rutas públicas
    │   │   ├── AuthController.php          ✅ Login/Registro/Logout
    │   │   ├── CandidatoController.php     ✅ Dashboard/Perfil/Docs/Test + auto-flujo
    │   │   └── AdminController.php         ✅ Dashboard/Candidatos/Perfil/Estadísticas/Flujo/Test
    │   ├── models/
    │   │   ├── Model.php                   ✅ CRUD genérico
    │   │   ├── UsuarioModel.php            ✅ Auth bcrypt + cambiarPassword()
    │   │   ├── AspiranteModel.php          ✅ Perfil candidato
    │   │   └── DocumentoModel.php          ✅ Archivos subidos
    │   └── views/
    │       ├── layouts/
    │       │   ├── main.php                ✅ Layout público (navbar + footer)
    │       │   └── admin.php               ✅ Layout admin (sin navbar público)
    │       ├── partials/
    │       │   ├── navbar.php              ✅ Navbar público (cambia según rol)
    │       │   ├── footer.php              ✅ Footer con link "Acceso Administradores"
    │       │   └── admin_sidebar.php       ✅ Sidebar del panel admin
    │       ├── publico/
    │       │   └── home.php                ✅ Home v5 + carrusel aliados
    │       ├── auth/
    │       │   ├── login.php               ✅
    │       │   └── registro.php            ✅
    │       ├── candidato/
    │       │   ├── dashboard.php           ✅ Progress bar 5 etapas
    │       │   ├── perfil.php              ✅ 4 tabs
    │       │   ├── documentos.php          ✅ drag&drop
    │       │   └── test.php               ✅ Wizard 60 preguntas / 10 partes
    │       ├── admin/
    │       │   ├── dashboard.php           ✅ KPIs + últimas postulaciones + por estado
    │       │   ├── candidatos.php          ✅ Tabla + filtros + modal cambio estatus
    │       │   ├── ver_candidato.php       ✅ Detalle + flujo editable + docs + test + botón ficha
    │       │   ├── ver_test.php            ✅ 60 respuestas test vocacional admin
    │       │   ├── ficha_candidato.php     ✅ v6 — ficha imprimible/PDF de un postulante (sin layout)
    │       │   ├── listado_candidatos.php  ✅ v6 — listado imprimible/PDF de todos (sin layout)
    │       │   ├── perfil.php              ✅ Cambiar datos personales y contraseña
    │       │   └── estadisticas.php        ✅ Vista editable contadores públicos
    │       └── errors/
    │           ├── 404.php                 ✅
    │           └── en_construccion.php     ✅
    └── public/
        ├── css/app.css                     ✅ Estilos globales + candidato + admin
        ├── js/app.js                       ✅
        ├── assets/logos/                   ✅ 6 logos procesados
        └── uploads/documentos/             ✅ (crear manualmente si no existe)
```

---

## BASE DE DATOS — 21 tablas

| Tabla | Propósito | Estado |
|-------|-----------|--------|
| `sedes` | Ciudades del itinerario | ✅ Con datos |
| `usuarios` | Auth y roles (admin/evaluador/candidato) | ✅ Con datos |
| `aspirantes` | Registro completo candidatos + `nota_evaluador` | ✅ Migrada |
| `flujo_proceso` | Estados 5 etapas por aspirante (editables desde admin) | ✅ |
| `documentos` | Archivos subidos | ✅ |
| `test_vocacional` | Respuestas encuesta 60 preguntas (JSON) | ✅ |
| `multimedia` | Galería por sede, con actividad por foto | ✅ Vista admin hecha, migraciones 008 y 009 |
| `mensajes_contacto` | Mensajes del formulario público de contacto | ✅ Migración 003 aplicada |
| `impacto_estadisticas` | Contadores públicos editables | ✅ Con datos |
| `login_intentos` | Control de intentos fallidos de acceso | ✅ Migración 002 |
| `cuentas` | Dónde está el dinero (Zelle, pago móvil, efectivo) | ✅ Migración 005 |
| `fondos` | Destinos etiquetados del dinero | ✅ Migración 005 |
| `cuotas_estudiantes` | Cuotas de matrícula por participante | ✅ Migración 005 |
| `ingresos` | Todo el dinero que entra (matrículas, CNBV, donaciones, préstamos) | ✅ Migración 005 |
| `gastos` | Egresos del programa | ✅ Migración 005 + 006 |
| `prestamos` | Dinero recibido que hay que devolver | ✅ Migración 005 + 006 |
| `solicitudes_traslado` | Envíos a tesorería CNBV para que verifiquen y trasladen | ✅ Migración 010 |
| `seminario_cargos` | Lo que hay que pagarle al STBV por cada participante | ✅ Migración 010 |
| `colaboradores` | Quienes apoyan el programa (sección de la home) | ✅ |
| `personas_alcanzadas` | Registro de evangelismo en campo | ✅ Migración 007 |
| `configuracion` | Parámetros sueltos del sitio | ✅ |

### Schema flujo_proceso (importante)
```sql
CREATE TABLE IF NOT EXISTS flujo_proceso (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aspirante_id    INT UNSIGNED NOT NULL,
    etapa           ENUM('solicitud_formal','evaluacion_documental','test_vocacional',
                         'entrevista_personal','confirmacion_admision') NOT NULL,
    estatus         ENUM('pendiente','en_proceso','aprobado','rechazado') DEFAULT 'pendiente',
    fecha_inicio    DATETIME NULL,
    fecha_cierre    DATETIME NULL,
    evaluador_id    INT UNSIGNED NULL,
    notas           TEXT NULL,
    UNIQUE KEY unique_aspirante_etapa (aspirante_id, etapa)
);
```

### Schema test_vocacional (importante)
```sql
CREATE TABLE IF NOT EXISTS test_vocacional (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aspirante_id    INT UNSIGNED NOT NULL UNIQUE,
    respuestas      JSON NULL,         -- 60 respuestas codificadas
    puntaje_total   DECIMAL(5,2) NULL, -- reservado para futuro scoring
    completado      TINYINT(1) DEFAULT 0,
    fecha_inicio    DATETIME NULL,
    fecha_cierre    DATETIME NULL
);
```

### Schema aspirantes (columnas clave — diferente a nombre obvio)
```
anos_bautizado, nivel_academico, titulo_bachiller (TINYINT),
compromiso_movilidad (TINYINT), detalle_impedimento,
cohorte (TINYINT, DEFAULT 2), foto_publica (VARCHAR)   ← migración 011
```
> ⚠️ NO existen: `anos_en_iglesia`, `nivel_educativo`, `ocupacion`, `disponibilidad_movilidad`

---

## BASE DE DATOS — Tabla colaboradores (nueva)

```sql
CREATE TABLE colaboradores (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(200) NOT NULL,
    organizacion VARCHAR(200) NULL,
    email        VARCHAR(200) NOT NULL,
    tipo         ENUM('economico','especie','servicios','voluntariado','otro') DEFAULT 'otro',
    mensaje      TEXT NULL,
    aprobado     TINYINT(1) DEFAULT 0,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

## RUTAS IMPLEMENTADAS (index.php)

```
GET:
  /                       → PublicoController::home
  /programa               → en construcción
  /requisitos             → en construcción
  /galeria                → en construcción
  /impacto                → en construcción
  /contacto               → en construcción
  /login                  → AuthController::loginForm
  /registro               → AuthController::registroForm
  /logout                 → AuthController::logout
  /candidato/dashboard    → CandidatoController::dashboard
  /candidato/perfil       → CandidatoController::perfil
  /candidato/documentos   → CandidatoController::documentos
  /candidato/test         → CandidatoController::test
  /admin                  → AdminController::dashboard
  /admin/candidatos       → AdminController::candidatos
    ?ver=ID               → AdminController::verCandidato()  (delegado internamente)
    ?ver=ID&test=1        → AdminController::verTest()       (delegado internamente)
    ?ver=ID&ficha=1       → AdminController::fichaCandidato()    (v6, ficha imprimible)
    ?listado=1            → AdminController::listadoCandidatos() (v6, listado imprimible)
    ?exportar=1           → AdminController::exportarCSV()
  /admin/estadisticas     → AdminController::estadisticas
  /admin/galeria          → AdminController::galeria  ✅
    ?sede=ID              → muestra ítems de la sede
  /admin/perfil           → AdminController::perfil
  /admin/finanzas             → AdminController::finanzas       (resumen)
  /admin/finanzas/movimientos → AdminController::movimientos    (ingresos y gastos)
  /admin/finanzas/matriculas  → AdminController::matriculas     (becas y cuotas)
  /admin/finanzas/prestamos   → AdminController::prestamos
  /admin/finanzas/exportar    → AdminController::exportarFinanzas
    ?tipo=ingresos|gastos|matriculas
  /candidato/pagos        → CandidatoController::pagos

POST:
  /login                  → AuthController::login
  /registro               → AuthController::registro
  /candidato/perfil       → CandidatoController::guardarPerfil
  /candidato/documentos   → CandidatoController::subirDocumento
  /candidato/test         → CandidatoController::guardarTest (+ auto-upsert flujo)
  /candidato/postular     → CandidatoController::enviarPostulacion  ✅ NUEVO
  /admin/candidatos       → AdminController::actualizarEstatus
    accion=flujo          → AdminController::actualizarFlujo() (delegado internamente)
    accion=verificar_doc  → AdminController::verificarDocumento()  ✅ NUEVO
    ?exportar=1           → AdminController::exportarCSV()  ✅ NUEVO (GET)
  /admin/estadisticas     → AdminController::actualizarEstadisticas
  /admin/perfil           → AdminController::actualizarPerfil
  /contacto               → PublicoController::enviarContacto  ✅ NUEVO
  /colaborar              → PublicoController::registrarColaborador
  /candidato/pagos        → CandidatoController::subirAbono
  /admin/finanzas/ingreso           → AdminController::registrarIngreso
  /admin/finanzas/ingreso/editar    → AdminController::editarIngreso
  /admin/finanzas/gasto             → AdminController::registrarGasto
  /admin/finanzas/gasto/editar      → AdminController::editarGasto
  /admin/finanzas/prestamo          → AdminController::registrarPrestamo
  /admin/finanzas/prestamo/editar   → AdminController::editarPrestamo
  /admin/finanzas/confirmar         → AdminController::confirmarIngreso  (confirmar/rechazar)
  /admin/finanzas/anular            → AdminController::anularMovimiento
  /admin/finanzas/reactivar         → AdminController::reactivarMovimiento
  /admin/finanzas/beca              → AdminController::actualizarBeca
  /admin/finanzas/matriculas/pago   → AdminController::registrarPagoMatricula
  /admin/finanzas/traslado           → AdminController::crearTraslado
  /admin/finanzas/traslado/estatus   → AdminController::cambiarEstatusTraslado
  /admin/finanzas/seminario/generar  → AdminController::generarCargosSeminario
  /admin/finanzas/seminario/pago     → AdminController::registrarPagoSeminario
  /admin/finanzas/seminario/cargo    → AdminController::guardarCargoSeminario
  /admin/finanzas/fondo             → AdminController::crearFondo
```

---

## PROCESO DE SELECCIÓN — 5 etapas (flujo_proceso)

| Clave BD | Label visible | Automático |
|----------|---------------|------------|
| `solicitud_formal` | Solicitud Formal | ✅ Se marca aprobado cuando candidato envía test |
| `evaluacion_documental` | Evaluación Documental | Manual por admin |
| `test_vocacional` | Test Vocacional | ✅ Se marca en_proceso cuando candidato envía test |
| `entrevista_personal` | Entrevista Personal | Manual por admin |
| `confirmacion_admision` | Confirmación de Admisión | Manual por admin |

**Estatus posibles por etapa:** `pendiente` → `en_proceso` → `aprobado` / `rechazado`

---

## USUARIOS EN BD (estado actual)

| id | Nombre | Email | Rol | Contraseña |
|----|--------|-------|-----|------------|
| 1 | José Ramos | misionerosintegrales.cnbv@gmail.com | admin | `password` (CAMBIAR) |
| 2 | Deilimar Pereira | deilipereira05@gmail.com | candidato | su clave |
| 3 | Admin CNBV | admin@misionerosintegrales.com | admin | incompleto |

> ⚠️ Cambiar contraseña del usuario 1 usando genhash.php
> 📌 **Producción (17/06/2026):** el único usuario con rol `admin` es `jfer22@gmail.com`. La tabla de arriba refleja el estado local/histórico, no producción.

---

## COMPORTAMIENTO DEL NAVBAR (según sesión)

| Estado | Botones mostrados |
|--------|------------------|
| Sin sesión | "Iniciar Sesión" + "Postularme" |
| `candidato` | "Mi Postulación" + "Salir" |
| `admin` o `evaluador` | "Admin" (botón azul) + "Salir" |

## ACCESO AL PANEL ADMIN

- URL: `localhost:8080/login` (mismo login para todos los roles)
- El sistema redirige automáticamente según rol:
  - `candidato` → `/candidato/dashboard`
  - `admin/evaluador` → `/admin`
- Link discreto en footer: "🔒 Acceso Administradores" → `/login`

**Reset de clave olvidada (admin):**
1. Subir `reset-admin-tmp.php` a la raíz del sitio por FTP
2. Listar admins: `?token=AF-reset-2026`
3. Fijar nueva clave: `?token=AF-reset-2026&email=EMAIL&nueva=CLAVE` (mínimo 8 caracteres)
4. **Borrar el archivo del hosting** — es puerta de entrada si se deja
- El login usa `password_verify` contra `usuarios.password` (hash bcrypt), por eso el reset genera el hash con `password_hash()`

---

## PANEL ADMIN — Funcionalidades implementadas

### Dashboard (`/admin`)
- 6 KPIs: Total, Enviadas, En revisión, Aprobados, Rechazados, Meta (40)
- Tabla "Últimas 5 Postulaciones" con avatar, iglesia, estado, estatus
- Gráfico de barras "Distribución por Estado"
- Sidebar con: Dashboard, Candidatos, Estadísticas, Galería, Mi Perfil, Ver sitio público, Cerrar sesión

### Candidatos (`/admin/candidatos`)
- Filtros tabs por estatus con contadores
- Barra de búsqueda (nombre, cédula, iglesia)
- Tabla con: avatar, nombre, email, cédula, iglesia, estado, edad, movilidad, estatus, fecha
- Modal para cambio rápido de estatus + nota del evaluador
- Badges de colores por estatus
- Botón "Exportar CSV" — descarga candidatos filtrados por estatus activo (17 columnas, BOM UTF-8, separador `;` para Excel en español)

### Ver Candidato (`/admin/candidatos?ver=ID`)
- Columna izquierda: datos personales, contacto, eclesiales, académico/movilidad
- Columna derecha:
  - **Flujo del Proceso** (5 etapas con botón "editar" ✏️ por cada una)
    - Modal para cambiar estatus (pendiente/en_proceso/aprobado/rechazado) + nota
    - INSERT ... ON DUPLICATE KEY UPDATE (upsert)
    - Fecha inicio automática al salir de pendiente; fecha cierre al aprobar/rechazar
  - **Test Vocacional** — badge de estado + fechas + botón "Ver respuestas"
  - **Documentos** — lista con tamaño, tipo, fecha, verificado + botón "Verificar/Verificado" por documento
    - POST `accion=verificar_doc` + `doc_id` → toggle campo `verificado` en tabla `documentos`
    - **Subir/reemplazar documento como admin** (v5): formulario `enctype="multipart/form-data"` con `accion=subir_doc`, `aspirante_id` y `_redirect` → `AdminController::subirDocumentoAdmin()`. Si el aspirante ya tiene ese tipo de documento, lo reemplaza (usa `DocumentoModel::porTipo()`)
  - **Meta** — email cuenta, último acceso, fechas registro/actualización, nota evaluador
- Modal cambio estatus general del aspirante (tabla `aspirantes.estatus`)

### Ver Test Vocacional (`/admin/candidatos?ver=ID&test=1`)
- Las 60 respuestas del candidato organizadas en 10 secciones colapsadas visualmente
- Cada tipo de respuesta con render específico:
  - **Radio** → etiqueta legible del valor
  - **Checkbox** → tags verdes con opciones seleccionadas
  - **Texto / textarea** → bloque cursiva con borde izquierdo verde
  - **Escala 1–10** → badge circular con color gradiente (rojo→amarillo→verde)
  - **Matriz Q22** → tabla de 9 ministerios × 4 niveles con checkmarks
  - **Q48 expectativas** → lista numerada
  - **Q56 declaración** → bloque especial + contador de palabras (mínimo 100)
- Badge estado (completado/en progreso) + fechas en header

### Mi Perfil (`/admin/perfil`)
- Card 1: Cambiar nombre, apellido, email
- Card 2: Cambiar contraseña (actual + nueva + confirmar)
- Validaciones: email único, contraseña mínimo 8 caracteres, hash bcrypt
- Actualiza la sesión inmediatamente

### Estadísticas (`/admin/estadisticas`)
- Editar contadores públicos de impacto (200+ misioneros, etc.)
- Solo rol `admin` puede editar (evaluadores tienen acceso de solo lectura)

---

## MÓDULO CANDIDATO — Funcionalidades implementadas

### Dashboard (`/candidato/dashboard`)
- Progress bar con 5 etapas del proceso de selección
- Estado actual del aspirante por etapa (desde `flujo_proceso` en `calcularProgreso()`)
- Aviso de plazo ("Plazo: 30 jun. 2026") en el header
- Card "Próximo paso contextual" — 10 estados posibles según flujo + estatus del aspirante
- Card "Checklist de postulación" — visible solo si estatus=`borrador`; lista 6 campos perfil + 4 docs requeridos
- Botón "Enviar postulación" → POST `/candidato/postular` (solo si todos los requisitos se cumplen)
- `CandidatoController::enviarPostulacion()` — valida requisitos, cambia estatus a `enviada`, registra etapa 1 en `flujo_proceso`
- `CandidatoController::validarRequisitos()` — verifica 6 campos perfil + 4 docs (cedula, titulo_bachiller, carta_pastoral, foto_reciente)
- `CandidatoController::proximoPaso()` — 10 estados contextuales, devuelve [texto, clase CSS]
- `calcularProgreso()` — actualizado para usar datos reales de `flujo_proceso` (antes devolvía todo `pendiente`)

### Perfil (`/candidato/perfil`)
- 4 tabs: Datos Personales, Eclesiales, Académico, Movilidad
- Guarda en tabla `aspirantes` via `AspiranteModel::guardarPerfil()`

### Documentos (`/candidato/documentos`)
- Drag & drop para subir archivos (PDF, JPG, PNG — máx 5 MB)
- Tipos: cedula, titulo_bachiller, carta_pastoral, foto_reciente, otros
- Nombre seguro: `{aspirante_id}_{tipo}_{timestamp}.{ext}`
- Guardado en `public/uploads/documentos/` y en tabla `documentos`

### Test Vocacional (`/candidato/test`)
- Wizard de 10 partes / 60 preguntas (ENCUESTA DE PERFIL VOCACIONAL Y APTITUDES MISIONERAS)
- Respuestas guardadas como JSON en `test_vocacional.respuestas`
- "Guardar progreso" → guarda sin completar (puede continuar después)
- "Enviar Test" → `completado=1` + auto-upsert en `flujo_proceso`:
  - `solicitud_formal` → aprobado
  - `test_vocacional` → en_proceso
- El test no se puede reeditar una vez enviado

---

## TEST VOCACIONAL — Estructura de las 10 partes

| Parte | Título | Preguntas | Tipos de campo |
|-------|--------|-----------|----------------|
| I | Llamado y Vocación Misionera | Q1–Q6 | radio, textarea, checkbox (max 3), escala 1-10 |
| II | Formación Espiritual | Q7–Q13 | radio, checkbox, condicional, text |
| III | Vida en Comunidad y Relaciones | Q14–Q20 | radio, escala 1-10, textarea, condicional |
| IV | Preparación Práctica y Ministerial | Q21–Q26 | radio, matriz 9×4, condicional, checkbox |
| V | Adaptabilidad e Interculturalidad | Q27–Q32 | radio, escala 1-10 |
| VI | Sostenibilidad y Emprendimiento | Q33–Q38 | checkbox, radio |
| VII | Salud Emocional y Resiliencia | Q39–Q44 | radio, checkbox, escala 1-10, textarea |
| VIII | Compromiso y Expectativas | Q45–Q50 | radio, text ×3, checkbox |
| IX | Preguntas Situacionales | Q51–Q55 | textarea ×5 (escenarios) |
| X | Compromiso Personal | Q56–Q60 | textarea (min 40 palabras), text, textarea ×3 |

### Claves de respuestas en JSON (selección)
- `q1` a `q60` — claves principales
- `q6[]`, `q8[]`, `q26[]`, `q33[]`, `q34[]`, `q42[]`, `q49[]` — arrays (checkboxes)
- `q22[ministerio]` — array asociativo (matriz): keys: evangelismo, discipulado, ensenanza, predicacion, alabanza, ninos, jovenes, servicio, liderazgo; values: ninguna/basica/intermedia/avanzada
- Campos adicionales: `q2_otro`, `q6_otro`, `q8_otras`, `q10_quien`, `q11_cuantos`, `q15_tiempo`, `q24_desc`, `q26_otro`, `q34_otra`, `q38_otra`, `q48_1/2/3`, `q50_otro`

---

## MÓDULO DE FINANZAS

Libro de ingresos y egresos del programa. Sustituye al diseño de la migración 004,
que solo contemplaba cuotas y gastos con categorías genéricas y nunca llegó a
crearse en la base de datos.

### Las ocho tablas y para qué sirve cada una

| Tabla | Responde a |
|-------|-----------|
| `ingresos` | ¿De dónde vino la plata? Matrícula, aporte CNBV, donación, préstamo, reintegro |
| `gastos` | ¿En qué se fue? Con rubro, beneficiario y comprobante |
| `prestamos` | ¿Qué hay que devolver? Monto, prestamista y saldo vivo |
| `fondos` | ¿Para qué estaba destinada? Permite decir "de lo que entró para franelas, cuánto queda" |
| `cuentas` | ¿Dónde está y de quién es? `pertenece` = `cnbv_dime` o `coordinador` (migración 019) |
| `cuotas_estudiantes` | ¿Cuánto debe cada participante y cuánto lleva? |
| `solicitudes_traslado` | ¿Qué pagos se le mandaron a tesorería y en qué van? |
| `seminario_cargos` | ¿Cuánto hay que pagarle al STBV por cada participante? |

### Reglas que sostienen los números

**Todo se consolida en dólares.** Un movimiento en bolívares se guarda con `monto_ves`
y `tasa_cambio`, y el sistema calcula el `monto_usd`. Antes los gastos cargados en Bs
no aparecían en ningún total.

**El dinero en bolívares pasa por tesorería.** Las matrículas en Bs caen en la cuenta
de la CNBV. Para disponer de ellas se arma una solicitud de traslado con los pagos
(fecha, monto Bs, banco y referencia) y se le manda a la tesorería de la Convención.
Cada ingreso guarda en qué solicitud se fue (`ingresos.solicitud_id`), así que no se
puede reportar dos veces. Anular la solicitud libera sus pagos para la siguiente.

**Lo del Seminario sale de la matrícula.** Por cada participante hay que pagarle al
STBV inscripción (25), carnet (10), ternanet (20) y las mensualidades de 25 — 130
el primer trimestre y 75 el segundo. Eso vive en `seminario_cargos`; el pago real es
un `gasto` con rubro `seminario_*` y los cargos que cubre quedan apuntando a él.
Si el gasto se anula, los cargos vuelven a pendiente.

**Un préstamo es dos registros.** Al registrarlo se crea también un `ingreso` con
`origen = 'prestamo'` apuntando a él, porque la plata sí entró a caja. Ese ingreso
espejo no se edita ni se anula por separado: se hace desde el préstamo, que actualiza
los dos a la vez. El controlador lo rechaza incluso por POST directo.

**El disponible real descuenta la deuda.** Tener 300 en caja de los cuales 180 son
prestados no son 300 propios. Un préstamo anulado quita la plata y la deuda a la vez,
así que ese número no se mueve — sirve de comprobación.

**Las cuotas se reparten, no se asignan.** `PagoModel::recalcularCuotas()` suma los
ingresos de matrícula confirmados del participante y los reparte en orden sobre sus
cuotas. Un pago grande cubre varias de una vez y un rechazo se deshace solo. Se dispara
al confirmar, rechazar, editar o anular un ingreso de matrícula.

**La beca define lo que paga cada quien.** `aspirantes.beca_pct` sobre
`aspirantes.costo_base_usd` (1.500 por defecto). Beca 50% → paga 750; beca 100% → cuotas
en cero con estatus `exonerada`. Cambiar la beca rehace las cuotas y reparte de nuevo
lo ya pagado.

### Abonos de matrícula desde el panel

En **Finanzas → Matrículas y becas**, cada participante que todavía deba tiene un botón
para cargarle un abono sin pasar por Ingresos y gastos. El modal muestra su saldo, acepta
el monto en USD o en bolívares con la tasa, y guarda banco, referencia y comprobante.

Lo que entra por ahí es un `ingreso` normal con `origen = 'matricula'`, estatus
`confirmado` y `registrado_via = 'admin'`, así que se reparte solo sobre las cuotas y
aparece en Ingresos y gastos como cualquier otro. A los exonerados (beca 100%) no les
sale el botón: no tienen nada que pagar.

Si el fondo va vacío, `IngresoModel::registrar()` le pone el fondo *Matrículas*.

### Traslados a tesorería

Las matrículas en bolívares no llegan a una cuenta del programa: caen en la cuenta de la
Convención. Para disponer de esa plata hay que mandarle a la tesorería de la CNBV el
listado de pagos para que los verifique contra sus estados de cuenta y después los
transfiera.

El circuito, en **Finanzas → Traslados**:

1. Arriba salen los pagos confirmados que todavía no se han reportado, con filtros por
   fecha, cuenta y «solo los que entraron en bolívares».
2. Se marcan los que van en el envío y se arma la solicitud: queda con código
   correlativo (`ST-2026-001`), fecha, concepto, destino y notas.
3. La solicitud se imprime o se baja en CSV y se le manda a tesorería.
4. Según responda tesorería, se mueve el estado: `enviada` → `verificada` →
   `trasladada`. `anulada` la deja registrada pero devuelve sus pagos a la lista.

**Solo entra lo que recibió la CNBV-DIME** (migración 018). La cuenta o el método de pago
no dicen quién tiene la plata: eso lo guarda `ingresos.destino_recepcion`, que puede ser
`cnbv_dime`, `coordinador` o `por_clasificar` (el valor por defecto). Lo que recibió un
coordinador sigue contando en los informes generales, pero nunca aparece en Traslados.
Lo `por_clasificar` tampoco, hasta que alguien lo clasifique.

- Ingresos y préstamos piden ese dato en el formulario; el préstamo propone Coordinador.
- El ingreso espejo de un préstamo hereda el destino y se cambia desde Préstamos.
- La matrícula que reporta el propio candidato entra como `cnbv_dime`.
- **Cuentas con dueño (migración 019).** En Finanzas → Cuentas cada cuenta dice si es de la
  CNBV-DIME o de un coordinador (`cuentas.pertenece`). Si el ingreso o el préstamo se carga
  en una cuenta con dueño, el destino sale de la cuenta y lo que venga en el formulario se
  ignora; el JS de `app.js` solo lo refleja en el select. Las cuentas genéricas viejas
  (Zelle, Pago Móvil…) quedan sin dueño y siguen pidiendo el destino a mano.
- La pantalla de Cuentas muestra entró / salió por cuenta, pero todavía no descuenta los
  traslados: eso queda para el informe de conciliación.
- En la cuenta solo se guardan banco y últimos 4 dígitos; el número completo no va en la BD
  ni en el repo.
- El UPDATE que arma la solicitud vuelve a revisar el destino: si uno de los pagos marcados
  ya no es elegible, se revierte la solicitud completa.

**Un pago solo puede estar en una solicitud.** Lo garantiza `ingresos.solicitud_id`, que
el UPDATE solo escribe si está en NULL y el ingreso está confirmado: si alguien lo
reportó mientras se llenaba el formulario, ese pago no entra y los demás sí.

**Los totales no se guardan, se calculan.** La solicitud no copia montos: suma los
ingresos confirmados que apuntan a ella. Si uno se anula después de enviado, el total
deja de contarlo solo.

#### Las dos versiones de la hoja

| Versión | Para qué | Qué lleva |
|---------|----------|-----------|
| Con nombres | Control interno | Participante y cédula al lado de cada pago |
| Sin nombres | Tesorería | Solo los datos de la transacción: fecha, monto Bs, tasa, USD, banco emisor, tipo de pago, referencia y observación |

Se cambia con el botón de la propia hoja (`?sin_nombres=1`) y el CSV respeta la versión
que se esté viendo.

**La versión de tesorería agrupa por transacción.** Cuando una iglesia manda en una sola
transferencia la matrícula de dos participantes, adentro se cargan dos ingresos con la
misma referencia — es lo correcto para el control de cada quien, pero el banco tiene un
solo movimiento. `TrasladoModel::pagosAgrupados()` junta los pagos que comparten fecha,
banco, referencia y método, suma los montos y pone en la observación cuántas matrículas
trae. Detalles que importan:

- Sin referencia no se agrupa nada: no hay cómo saber si son la misma transacción.
- Si las partes vinieron con tasas distintas, la tasa del grupo sale vacía; los montos
  igual se suman bien.
- Los anulados no entran en la versión agrupada, porque tampoco están en el total.

### Cuenta del Seminario (STBV)

Del costo del ciclo, una parte es del Seminario Teológico Bautista de Venezuela. Según su
nota del 31/08/2026, por cada misionero: inscripción 25, carnet institucional 10, sistema
ternanet 20 y mensualidades de 25 — USD 130 el primer trimestre y 75 el segundo.

Esa plata **sale de la matrícula que ya paga el participante**: no es una deuda nueva
para él. `seminario_cargos` responde cuánto le toca al STBV por cada uno y qué se le ha
pagado.

En **Finanzas → Seminario**:

- «Generar cargos» carga la plantilla (`SeminarioModel::PLANTILLA`) a los aprobados que
  todavía no la tengan. Repetirlo no duplica: salta a los que ya tienen cargos.
- Cada cargo se puede editar, eliminar o marcar exonerado mientras esté pendiente, y se
  pueden agregar cargos sueltos. Los meses del segundo trimestre (enero, febrero y marzo)
  son el supuesto del calendario actual; si el STBV lo mueve, se cambian desde ahí.
- El pago se registra marcando los cargos que cubre: eso crea un `gasto` con rubro
  `seminario_inscripcion` o `seminario_mensualidad`, beneficiario el STBV, y deja los
  cargos apuntando a ese gasto (`seminario_cargos.gasto_id`).
- Si el monto se deja vacío, el gasto se guarda por la suma de los cargos marcados.

**Anular el gasto devuelve los cargos a pendiente.** Lo hace `GastoModel::anular()`
llamando a `SeminarioModel::liberarPorGasto()`. Un cargo pagado no se edita ni se
elimina: para corregirlo hay que anular el gasto primero.

Después de transferirle al Seminario hay que reportar el pago a
`directorstbv2026@gmail.com` — el modal lo recuerda en las notas.

### Presupuesto contra lo real

En **Finanzas → Presupuesto** se compara el presupuesto entregado a la DIME con lo que de
verdad salió, fase por fase y rubro por rubro. Nació porque el plan contaba con que las
iglesias anfitrionas cubrieran la comida y los traslados internos de viernes a domingo, y
en la práctica de Carayaca el programa terminó pagándolo todo. El informe tiene que poder
mostrar ese gasto aparte.

**Cada gasto dice si estaba previsto.** `gastos.cobertura` es `presupuesto` (por defecto) o
`adicional`; el adicional exige `cobertura_motivo`, que sale tal cual en el informe. El
formulario avisa cuando la fecha cae de viernes a domingo, pero no marca nada solo: la
cena del domingo y el desayuno del viernes sí están en el presupuesto.

**La fase la da la fecha.** `presupuesto_fases` tiene las 7 fases del Ciclo 1 con sus
fechas; un gasto pertenece a la fase en cuyo rango cae. Lo que queda fuera (preparación
antes del 15/09, pausa de diciembre) sale en una fila aparte y solo cuenta en las vistas
de varias fases. Estas fases son las del presupuesto, no la tabla `sedes`: La Guaira son
tres fases ahí y una sola sede aquí.

**Lo presupuestado no se edita desde el panel.** `presupuesto_montos` guarda fase × rubro
con los montos de la hoja «Resumen Mensual» del Excel corregido (12 participantes). Si el
presupuesto se reformula, se corrige con SQL; el informe compara contra lo que se aprobó.

**Rubros y categorías no son lo mismo.** `PresupuestoModel::RUBROS` dice qué categorías
de `GastoModel::CATEGORIAS` caen en cada rubro (las dos del Seminario van juntas). La
contingencia es solo presupuesto; las devoluciones de préstamos no entran, porque no son
gasto del programa.

### Enlaces para cargar gastos (sin cuenta)

Coordinadores y responsables cargan gastos desde el teléfono con un enlace propio,
`/gastos?k=<token>`, sin usuario ni clave. Se crean al pie de **Caja** (`/admin/caja`).

**Solo pueden cargar.** La pantalla es la misma vista de la caja (`admin/caja.php` con
`$enlace`), sin menú, sin saldos y sin ingresos. Lo único que ven es lo que cargaron
desde el lunes. Los rubros del Seminario y las devoluciones de préstamos no salen: esos
se cargan por Finanzas, y el controlador los rechaza aunque lleguen por POST.

**El token no se guarda.** `enlaces_caja.token_hash` es su SHA-256; el enlace completo
se muestra una sola vez, al crearlo o regenerarlo, con botón para copiar y para mandarlo
por WhatsApp. Si se pierde, se regenera y el anterior deja de servir. Desactivar lo corta
al instante; reactivar devuelve el mismo enlace.

**Quién lo cargó.** El gasto lleva `enlace_id` y como `registrado_por` al admin que creó
el enlace. En Ingresos y gastos sale «Cargado por <nombre>» y en el CSV de gastos ese
nombre reemplaza al del admin. Entran directo a los totales, sin revisión previa.

**Ícono en el teléfono.** `/gastos/manifest?k=` devuelve un manifest cuyo `start_url`
trae el token, para que el ícono abra el enlace de cada quien.

### Anular, no borrar

Un movimiento cargado por error no se elimina: se marca anulado. Se queda en la tabla,
sale atenuado y con el monto tachado, y guarda motivo, responsable y fecha. Se puede
reactivar.

Cada tabla decide con **una sola columna** si el movimiento cuenta:

| Tabla | Columna | Valor que lo saca de los totales |
|-------|---------|----------------------------------|
| `ingresos` | `estatus` | `anulado` (distinto de `rechazado`, que es un comprobante inválido) |
| `gastos` | `estatus` | `anulado` |
| `prestamos` | `estatus` | `anulado` |

Anular arrastra lo que dependa del movimiento: una matrícula rehace las cuotas, una
devolución devuelve el préstamo a activo, y un préstamo se lleva su ingreso espejo.
Un préstamo con devoluciones registradas no se deja anular hasta que se anulen ellas.

**Al agregar consultas que sumen plata, filtrar siempre.** Las de `ingresos` ya filtran
por `estatus = 'confirmado'` y quedan cubiertas; las de `gastos` necesitan
`estatus = 'activo'` explícito. El listado y la exportación CSV no filtran a propósito:
ahí el anulado tiene que verse.

### Modelos

| Modelo | Responsabilidad |
|--------|-----------------|
| `IngresoModel` | Registrar, editar, confirmar, rechazar, anular y reactivar ingresos |
| `GastoModel` | Egresos y sus rubros (constante `CATEGORIAS`, alineada al presupuesto del Ciclo 1) |
| `PrestamoModel` | Préstamos, saldo vivo y sincronización con el ingreso espejo |
| `PagoModel` | Cuotas, becas y reparto de lo cobrado. Constantes `TOTAL_CUOTAS` (7) y `PRIMER_VENCIMIENTO` (2026-09-15) |
| `FinanzasModel` | Catálogos de fondos y cuentas, KPIs y consolidados |
| `TrasladoModel` | Solicitudes de traslado: qué pagos se reportaron, en qué estado van y cómo se agrupan por transacción |
| `SeminarioModel` | Cargos del STBV por participante, plantilla del ciclo y conciliación con el gasto que los paga |
| `EnlaceCajaModel` | Enlaces de carga sin cuenta: crear, regenerar, activar y buscar por token |
| `PresupuestoModel` | Fases y montos del presupuesto, cuadro presupuestado/previsto/adicional por fase y rubro, y la lista de gastos adicionales |

### Vistas

`admin/finanzas.php` (resumen), `finanzas_movimientos.php` (ingresos y gastos),
`finanzas_matriculas.php` (becas, cuotas y carga de abonos), `finanzas_prestamos.php`,
`finanzas_traslados.php` (solicitudes a tesorería), `finanzas_seminario.php` (cargos del
STBV) y `finanzas_presupuesto.php` (presupuesto contra lo real, imprimible), más el partial `partials/finanzas_nav.php` con las pestañas y los estilos que
`app.css` no cubre.

`admin/traslado_imprimir.php` es la única vista que no usa el layout `admin`: va con
`layouts/impresion.php`, una hoja suelta sin sidebar pensada para imprimir o guardar en
PDF desde el navegador.

Del lado del participante, `candidato/pagos.php` muestra su estado de cuenta y le
permite reportar pagos contra su matrícula, no contra una cuota específica.

### Comprobantes

Se guardan en `uploads/comprobantes/`, dentro de la raíz del sitio, protegidos por el
`.htaccess` de `uploads/` que bloquea ejecución de PHP y solo sirve imágenes y PDF.
La carpeta se crea sola. **No usar `BASE_PATH . '/../uploads/'`**: eso apunta fuera
del web root y fue un bug real en producción.

---

## MÓDULO DE NOTAS (migración 020)

- `materias`: cohorte + ciclo + trimestre + nombre (único), profesor, orden, activa.
  La migración trae las 5 del 1er trimestre del Ciclo 1 de la 1ra cohorte.
- `notas`: una sola nota **definitiva** por materia y misionero (único materia_id +
  aspirante_id), escala de 1 a 20 con CHECK en la BD; aprueba con 10
  (`NotaModel::APROBADO`). `actualizado_por` guarda quién la cambió por última vez.
- `/admin/notas` (NotasController): planilla de todo el trimestre, misioneros
  (`estatus = 'aprobada'` de la cohorte) en filas y materias en columnas. Se guarda
  todo junto y en una transacción; si una nota está fuera de escala no se guarda
  nada. Casilla vacía = borra la nota. Abajo se agregan o editan las materias; una
  inactiva sale de la planilla y del boletín pero conserva sus notas.
- Sin parámetros abre el último trimestre que tiene materias.
- `/admin/notas/boletin?aspirante_id=` hoja imprimible (layout `impresion`, estilos
  de `informe_estilos.php`) con todas las materias de su cohorte.
- `/candidato/notas`: el misionero ve solo las suyas, sin editar.

## FICHAS DE POSTULANTES Y MISIONEROS

- `/admin/candidatos?ver=ID&ficha=1` una ficha; `/admin/candidatos?fichas=1&cohorte=1` las
  de todos los aprobados de la cohorte (botón «Fichas de los misioneros» en Candidatos),
  una hoja carta cada una.
- No muestra nada del test vocacional. Al aprobado se le titula «Ficha del misionero /
  de la misionera» y no lleva las etapas de selección; al postulante sí.
- Medida: ~745 px de alto contra ~979 px útiles de una hoja carta con 10 mm de margen.

## COORDINADORES (migración 021)

- Tabla `coordinadores`: nombres, apellidos, cargo, foto, presentación, ciudad, estado,
  iglesia, pastor, años en el ministerio, formación y trayectoria (una por línea),
  teléfono, correo, orden, activo. La migración trae a José Ramos y Yohanna García de Ramos;
  el resto se llena desde `/admin/coordinadores`.
- Foto en `public/uploads/coordinadores/` (la protege el `.htaccess` de `public/uploads`),
  validada por tipo real con finfo, máx. 5 MB; al cambiarla se borra la anterior.
- `/admin/coordinadores/ficha?id=` ficha imprimible para aliados y donantes. Comparte
  estilos con la ficha de postulante en `partials/ficha_estilos.php`. Las secciones vacías
  no salen en la ficha; la pantalla avisa qué le falta a cada uno.

## CIUDADES DEL ITINERARIO (tabla `sedes`)

Se editan en Admin → Galería → "Editar ciudades" (solo admin): nombre, estado, meses,
orden, fechas y si está activa. No se borran porque tienen fotos (`multimedia`) y
personas de evangelismo; la que ya no va se desactiva. Las activas salen en la galería
pública y en el registro de evangelismo.

**Fotos de la galería.** Se comprimen en el navegador antes de subir (lado mayor 1920 px,
JPEG calidad 0.82; los GIF y las fotos livianas van como están) y suben de a una por AJAX
(`ajax=1`, responde JSON) para que una que falle no tumbe las demás. Se guardan en
`public/uploads/galeria/` con URL `/public/uploads/galeria/...`; la extensión sale del tipo
real del archivo. Los videos son enlaces (YouTube/Vimeo), uno por línea si son varios.

Ojo: el itinerario también está escrito a mano en vistas públicas (`programa.php`,
`impacto.php`, el subtítulo de `galeria.php` y el resumen de `candidato/perfil.php`).
Cambiar una ciudad en el panel no actualiza esos textos.

---

## MÓDULO DE EVANGELISMO

Registro de las personas alcanzadas en campo. Migración `database/migracion_007_evangelismo.sql`.

**Una persona, un tipo.** Cada persona se registra una vez en `personas_alcanzadas`
con `tipo`:

- `evangelizada`: se le predicó el evangelio. Lleva las marcas `decision_fe` y
  `discipulado`. Marcar discipulado marca también la decisión, porque nadie llega a
  discipulado sin haber decidido.
- `contacto`: contacto espiritual. Hubo oración, consejo o palabra de aliento
  (`acompanamiento`, SET con al menos uno), pero no se llegó a predicar. No cuenta
  como evangelizada, no lleva decisión ni discipulado y el apellido es opcional.
  Si después se le predica, se edita y pasa a `evangelizada`.

Totales: evangelizados y contactos se cuentan por `tipo`; decisiones y discipulados
suman las marcas.

**Dos formas de cargar:**

| Ruta | Quién | Qué puede hacer |
|------|-------|-----------------|
| `/admin/evangelismo` | admin y evaluador | Ver lista, filtrar, registrar y editar. Eliminar y manejar el PIN: solo admin |
| `/evangelismo` | cualquiera con el PIN | Solo registrar. Nunca ve la lista (hay teléfonos y direcciones) |

**El PIN.** Vive hasheado en `configuracion` (clave `evangelismo_pin`). La sesión con PIN
dura 12 horas y guarda el hash con el que entró: si el admin cambia o desactiva el PIN,
todos quedan afuera. Cinco intentos fallidos bloquean la IP 15 minutos; se reusa
`login_intentos` con el prefijo `pin:` en la clave.

**Sede.** Los formularios traen marcada la ciudad que el admin fijó en el panel
("Dónde está el equipo", clave `evangelismo_sede` en `configuracion`). Si no fijó
ninguna, sale la del itinerario cuyo rango `fecha_inicio`–`fecha_fin` incluye hoy.
Si dos rangos se pisan gana el más corto (una semana en Los Teques dentro de los meses
de La Guaira marca Los Teques). Solo se pueden elegir ciudades activas. En `/impacto` aparecen los totales en
"En campo este ciclo" apenas hay un registro; los datos personales no salen del panel.

Código: `EvangelismoController`, `EvangelismoModel`, vistas `admin/evangelismo.php`,
`publico/evangelismo.php` y el partial `partials/evangelismo_campos.php` con los campos
que comparten los dos formularios.

---

## ESTADO DE FASES

| Fase | Descripción | Estado |
|------|-------------|--------|
| FASE 1 | MVC base + Schema + Layout + Home v5 + Carrusel aliados | ✅ Completa |
| FASE 2 | Autenticación (login, registro, sesiones, roles) | ✅ Completa |
| FASE 3 | Módulo Candidato (dashboard, perfil 4 tabs, documentos drag&drop) | ✅ Completa |
| FASE 4 | Panel Admin (dashboard KPIs, gestión candidatos, mi perfil, estadísticas) | ✅ Completa |
| FASE 5 | Páginas públicas (El Programa, Requisitos, Galería, Impacto, Contacto) | ✅ Completa |
| FASE 6 | Test Vocacional (60 preguntas / 10 partes + vista admin completa) | ✅ Completa |
| FASE 7 | Gestión de flujo del proceso (admin edita etapas) + auto-upsert al enviar test | ✅ Completa |
| FASE 8 | Vista estadísticas admin (editar contadores públicos) | ✅ Completa |
| FASE 9 | Galería admin (fotos/videos por sede, drag&drop, thumbnail YouTube auto) | ✅ Completa |
| FASE 10 | Sección pública "Colaboradores" (home + tabla BD + controller) | ✅ Completa |
| FASE 11 | Refactoring y seguridad (flash helper, safeRedirect, MIME check, índices BD) | ✅ Completa |
| FASE 12 | Humanización de textos (todas las páginas públicas + dashboard candidato) | ✅ Completa |
| FASE 13 | Flujo postulación candidato (checklist + enviar + validar requisitos + flujo_proceso) | ✅ Completa |
| FASE 14 | Mejoras UX admin (verificar docs, exportar CSV, etapas selección horizontal, countdown home, WhatsApp flotante) | ✅ Completa |

---

## PENDIENTES INMEDIATOS

1. **Confirmar que se cambió la contraseña** del admin id=1 (email jfer22@gmail.com) en producción; venía con `password`.
   `src/encrypt.php` ya no existe: el hash se genera con `php -r "echo password_hash('NUEVA', PASSWORD_DEFAULT);"`
   y se pega en `usuarios.password` desde phpMyAdmin.
2. **Confirmar en phpMyAdmin de producción** que están aplicadas las migraciones 007 (evangelismo),
   008 (rutas de galería) y 009 (actividad por foto). Sin ellas, esos módulos fallan.

Resueltos (sep 2026): `src/encrypt.php` y `src/test_db.php` eliminados; `display_errors` ya no está
en `layouts/admin.php`, lo controla `index.php` según el host (activo solo en localhost); la vista
admin de la galería (`/admin/galeria`) está hecha.

---

## REGLAS DE ORO DEL PROYECTO

1. PDO obligatorio (`Database::getConnection()`) — sin mysqli directo
2. Videos → YouTube/Vimeo embed únicamente (sin subida directa)
3. MVC estricto: lógica en Modelos, presentación en Vistas
4. Nomenclatura en español para tablas y campos BD
5. Pregunta clave de movilidad en formulario de registro
6. Archivos individuales cuando son 1-2, ZIP solo si son muchos
7. Layout `admin.php` para vistas admin — tercer param en `render(..., ..., 'admin')`
8. `require APP_PATH . '/views/...'` — no usar `__DIR__` en vistas
9. `display_errors` se controla solo en `index.php` (activo en localhost, apagado en producción) — no activarlo en vistas ni layouts
10. INSERT ... ON DUPLICATE KEY UPDATE para upsert de `flujo_proceso` (UNIQUE por aspirante+etapa)
11. Usar `$this->flash('tipo', 'msg')` en lugar de `$_SESSION['flash'] = [...]` directo
12. Usar `$this->safeRedirect($url, $fallback)` para todo redirect con input del usuario
13. Validar MIME real con `finfo_file()` en uploads — extensión sola NO es suficiente
14. Nombres de archivo únicos: `bin2hex(random_bytes(8))` — NO usar `time() + random_int`
15. Textos y copys: aplicar principios del humanizador (`~/.claude/skills/humanizer/SKILL.md`) — sin rule-of-three, sin adjetivos inflados, sin em dash excesivo, lenguaje directo y concreto

---

## CONTROLLER BASE — Helpers disponibles (Controller.php)

| Método | Firma | Descripción |
|--------|-------|-------------|
| `render()` | `render(vista, datos, layout='main')` | Renderiza vista en layout |
| `redirigir()` | `redirigir(url)` | Redirect + exit |
| `requireAuth()` | `requireAuth(rol=null)` | Verifica sesión activa + rol único |
| `requireAnyRole()` | `requireAnyRole([roles])` | Verifica sesión activa + cualquiera de los roles |
| `flash()` | `flash(tipo, msg)` | Escribe `$_SESSION['flash']` (usar SIEMPRE este) |
| `safeRedirect()` | `safeRedirect(url, fallback)` | Valida que URL sea interna (anti open-redirect) |
| `post()` | `post(campo, default='')` | POST saneado con htmlspecialchars |
| `get()` | `get(campo, default='')` | GET saneado con htmlspecialchars |
| `json()` | `json(datos, codigo=200)` | Respuesta JSON + exit |

## SECCIÓN COLABORADORES (home pública)

- **Ancla:** `#colabora` en home.php
- **4 tipos de colaboración:** Apoyo Económico, Donación en Especie, Servicios Profesionales, Voluntariado
- **Formulario POST** → `/colaborar` → `PublicoController::registrarColaborador()`
- **Tabla BD:** `colaboradores` (nombre, organizacion, email, tipo ENUM, mensaje, aprobado, created_at)
- **Flash session key:** `$_SESSION['flash_colabora']` (separada del flash global del admin)
- **Vista admin `/admin/colaboradores`:** implementada — tabla filtrable + KPIs + aprobar/eliminar + modal

## GALERÍA POR ÁLBUMES (migración 022)

- **Tablas:** `albumes` (titulo, descripcion, fecha, sede_id, actividad, portada_id, publicado,
  destacado, orden) y `multimedia.album_id`. Cada foto o video pertenece a un álbum;
  `multimedia.sede_id` y `actividad` siguen al álbum. La migración repartió lo que ya había en un
  álbum por ciudad + actividad.
- **Modelo:** `GaleriaModel` (álbumes, ítems, portada, orden, destacado, lote, pies, `urlEmbed()`).
- **Panel** `/admin/galeria`: álbumes agrupados por ciudad, se ordenan arrastrando (SortableJS
  por CDN, modo `forceFallback`; en el teléfono hay que dejar el dedo un momento).
  - «Nuevo álbum» crea el álbum por AJAX (`guardar_album` + `ajax=1` devuelve `id`) y en el mismo
    paso sube las fotos elegidas.
  - Dentro de un álbum (`?album=ID`): elegir fotos las sube solas, con reintento si se cae la señal;
    arrastrar para ordenar (`ordenar`); pie editable en el sitio (`pie`); estrella = portada;
    marcar varias para mover a otro álbum, ocultar, mostrar o eliminar (`lote`).
  - «Destacar»: solo un álbum a la vez; sale grande en la portada de la galería.
  - Un álbum solo se borra vacío; si no, se despublica.
- **Fotos sin GPS y livianas:** toda foto (menos GIF) se vuelve a dibujar en el navegador antes de
  subir: pierde los metadatos EXIF (ubicación incluida), queda de máximo 1920 px en JPEG 0.85, y sale
  una miniatura de 600 px que se guarda con sufijo `_t`. No depende de GD en el servidor.
  Fotos viejas sin miniatura (`thumb_url = url`): botón «Generar miniaturas» dentro del álbum.
- **Pública:** `/galeria` abre con la foto del álbum destacado (o el más reciente) y lista los
  álbumes por ciudad en el orden del itinerario. `/galeria?album=ID`: cabecera con la portada,
  compartir por WhatsApp o copiar enlace, mosaico con carga diferida y visor a pantalla completa.
- **Vista previa al compartir:** el controlador arma etiquetas Open Graph (`$meta_extra`, que
  `layouts/main.php` imprime en el head) con la portada del álbum. En producción las URL salen
  con `https://misionerosintegrales.com`.
- **Validación de subida:** MIME real con `finfo`, ≤ 5 MB la foto y ≤ 1 MB la miniatura; nombre aleatorio.

## EVENTOS Y VISTAS DE LA GALERÍA (migración 023)

- **Tabla `galeria_eventos`** (`id`, `titulo`, `descripcion`) y `albumes.evento_id` (FK, `ON DELETE SET NULL`).
  Un evento junta álbumes de una misma ocasión (prácticas en Carayaca, graduación). Es opcional:
  el álbum sigue en su ciudad. No hay subálbumes a propósito: un solo nivel es más fácil en el teléfono.
- **Panel:** botón "Eventos" abre la lista (editar nombre y descripción, eliminar). Al eliminar, los
  álbumes quedan sueltos. En el modal del álbum, "¿Es parte de un evento?" deja elegir uno o crear
  uno nuevo escribiendo el nombre (`evento_id = 'nuevo'` + `evento_nuevo`).
- **Sitio:** `/galeria?ver=ciudad|actividad|fecha` agrupa los mismos álbumes por ciudad (por defecto),
  por actividad (`ACTIVIDADES_GALERIA`, lo demás en "Otros momentos") o por mes, el más reciente arriba.
  Dentro de cada grupo, si hay 2 o más álbumes del mismo evento salen en una sola tarjeta que lleva a
  `/galeria?evento=ID`: cabecera con portada, ciudades, rango de fechas, compartir y sus álbumes por fecha.
  Un evento sin álbumes visibles redirige a `/galeria`. Un álbum de un evento vuelve al evento.

## NOTAS TÉCNICAS IMPORTANTES

- **✅ Servidor producción PHP 8.4**: Webempresa corre PHP 8.4. Soporta `match()`, union types, named arguments, `str_contains()`, etc. Sin restricciones de versión.
- **`Database::getConnection()`** — nombre correcto del método Singleton (NO `getInstance()`)
- **Layout admin**: Las vistas admin usan `render('admin/vista', [...], 'admin')` como tercer parámetro
- **Migración `nota_evaluador`**: YA aplicada en BD (no ejecutar de nuevo → error #1060 duplicado)
- **CSS admin**: Todo en `app.css` al final, sección "PANEL ADMIN"
- **Sesión**: `$_SESSION['usuario_nombre']`, `$_SESSION['usuario_email']`, `$_SESSION['usuario_rol']`, `$_SESSION['usuario_id']`
- **Delegación en candidatos()**: Si `?ver=ID` → `verCandidato()`; si `?ver=ID&test=1` → `verTest()`
- **Delegación en actualizarEstatus()**: Si `accion=flujo` POST → `actualizarFlujo()`
- **flujo_proceso upsert**: Usar siempre INSERT ... ON DUPLICATE KEY UPDATE (no UPDATE sólo)
- **Test JSON keys**: Las respuestas de checkboxes son arrays (ej: `$respuestas['q6']` es array, no string)
- **Docker exec MySQL**: Para ejecutar SQL directo: `docker exec misioneros-integrales-db-1 mysql -uroot -psecret_password misioneros_integrales_db -e "SQL..."`

---

## BUGS CORREGIDOS (historial)

| Bug | Causa | Fix |
|-----|-------|-----|
| `$_SESSION->flash()` en AdminController | sed sustituyó mal | Reemplazado con `$this->flash()` |
| Redundant SELECT en `galeria()` | Query extra para obtener sede ya cargada | `array_filter($sedes, ...)` — sin query extra |
| Colisión en nombres de archivo | `time() + random_int` insuficiente | `bin2hex(random_bytes(8))` |
| Open redirect en `_redirect` POST | Sin validación del valor | `$this->safeRedirect()` — solo rutas internas |
| Upload MIME bypass | Solo verificaba extensión del nombre | `finfo_file()` para MIME real del archivo |



| Bug | Causa | Fix |
|-----|-------|-----|
| `TypeError` en `calcularProgreso()` | PDO retorna `false` sin registro | `$aspirante = ... ?: null` |
| Sidebar desaparecía en perfil/docs | CSS solo en dashboard.php inline | Movido todo a `app.css` |
| Nombre no aparecía en sidebar | `session_regenerate_id()` antes de poblar `$_SESSION` | Invertir orden |
| Admin panel en blanco (pantalla verde) | Layout `main.php` envolvía en `<main>` aplastando grid | Crear `layouts/admin.php` separado |
| Vista admin no encontrada | Archivos se llamaban `admin_dashboard.php` en vez de `dashboard.php` | Renombrar archivos |
| `verCandidato()` siempre cargaba ID=0 | Leía `$_GET['id']` pero URL usa `?ver=ID` | Cambiado a `$_GET['ver']` |
| Columnas inexistentes en aspirantes | Nombres incorrectos: `anos_en_iglesia`, `nivel_educativo`, etc. | Ver schema real arriba |

---

## HOME v5 — SECCIONES

1. **Hero** — PNG transparente sobre overlay verde con imagen Unsplash, logos CNBV/DIME blancos
2. **Countdown band** — Cuenta regresiva JS a `2026-06-30T23:59:59` (días/horas/min/seg), se oculta al llegar a cero
3. **Impacto Esperado** — 4 cards doradas (200+ misioneros, 200+ iglesias, 70+ microempresas, 21+ estados)
4. **Ejes Formativos** — 3 cards (Teológica, Habilidades, Prácticas)
5. **Estructura del Programa** — Semana típica + Timeline 8 meses con scroll horizontal
6. **Perfil + Inversión** — Requisitos + Beca 50% card verde
7. **CTA Final** — "Ve y haz discípulos..." Mateo 28:19
8. **Carrusel Aliados** — Scroll infinito CSS, pausa en hover, fade en bordes, 10 organizaciones

## FOOTER — Características

- 4 columnas: Brand (logo + lema), Programa (links), Contacto (directivos + logos CNBV/DIME), CTA postulación
- Link discreto "Acceso Administradores" → `/login` (opacidad baja, visible en hover)
- **Botón flotante WhatsApp** (`position:fixed; bottom:1.5rem; right:1.5rem`) → `wa.me/584245886540` con mensaje pre-llenado

## REQUISITOS — Etapas de Selección

- Reemplazó la línea vertical (max-width 680px) con un **grid horizontal de 5 columnas**
- `.proceso-grid` > `.proceso-card` con `__conector` entre tarjetas, `__num`, `__icono`
- Responsive: 5 cols desktop → 3 cols tablet → 2 cols mobile
- Nueva sección "¿Cómo es el proceso?" antes del CTA final (pasos con estimados de tiempo)

---

## REGISTRO DE CAMBIOS EN PRODUCCIÓN

### v12 — 02/11/2026 — Enlaces para cargar gastos sin contraseña

**Contexto:** José y Yohanna, y después el responsable de los traslados a las prácticas,
necesitan cargar gastos desde el teléfono sin entrar al sistema.

| Archivo | Cambio |
|---------|--------|
| `database/migracion_013_enlaces_caja.sql` | **Nueva** — tabla `enlaces_caja` y `gastos.enlace_id` |
| `models/EnlaceCajaModel.php` | **Nuevo** |
| `controllers/AdminController.php` | `gastosEnlace()`, `registrarGastoEnlace()`, `manifestEnlace()` y `gestionarEnlaceCaja()` |
| `views/admin/caja.php` | Modo enlace: sin menú, saldos ni ingresos |
| `views/partials/enlaces_caja.php`, `views/admin/enlace_inactivo.php` | **Nuevas** — gestión de enlaces y aviso de enlace vencido |
| `views/layouts/admin.php` | Manifest variable para el ícono de cada enlace |
| `views/admin/finanzas_movimientos.php`, `models/GastoModel.php` | «Cargado por» en el listado y en el CSV |
| `index.php` | Rutas `/gastos`, `/gastos/manifest` y `/admin/caja/enlace` |

**Al subir:** aplicar la 013 (o `migrar-013-tmp.php`) antes del código, igual que la 012.

### v11 — 02/11/2026 — Presupuesto contra lo real y gastos adicionales

**Contexto:** en la práctica de Carayaca las iglesias no pudieron cubrir los fines de
semana y el programa pagó comida y traslados que el presupuesto no contemplaba. Hacía falta
llevar esa plata aparte para el informe a la DIME.

| Archivo | Cambio |
|---------|--------|
| `database/migracion_012_presupuesto.sql` | **Nueva** — `gastos.cobertura` y `cobertura_motivo`; tablas `presupuesto_fases` y `presupuesto_montos` con el presupuesto del Ciclo 1 cargado |
| `models/PresupuestoModel.php` | **Nuevo** — cuadro por fase y rubro, selección de fases y gastos adicionales |
| `views/admin/finanzas_presupuesto.php` | **Nueva** — KPIs, cuadro por rubro, lista de adicionales con su motivo y resumen fase por fase; se imprime sin el menú |
| `controllers/AdminController.php` | `presupuesto()`, CSV `tipo=presupuesto`, validación de cobertura y motivo; el CSV de gastos trae la cobertura |
| `views/admin/finanzas_movimientos.php`, `caja.php` | Campo «¿Estaba en el presupuesto?» con motivo y aviso de fin de semana; badge «Adicional» en el listado |
| `views/partials/finanzas_nav.php`, `index.php` | Pestaña y ruta `/admin/finanzas/presupuesto` |

**Al subir:** aplicar la 012 antes de subir el código. Sin la columna `cobertura`, guardar
un gasto falla.

### v10 — 28/10/2026 — Página de la 1era cohorte y convocatoria de la 2da

**Contexto:** el sitio seguía invitando a postularse al ciclo que ya arrancó, con fechas de
2026 en requisitos, programa y el panel del candidato. Y no había dónde ver quiénes son los
14 que están cursando.

| Archivo | Cambio |
|---------|--------|
| `database/migracion_011_cohortes.sql` | **Nueva** — `aspirantes.cohorte` (1 = en curso, 2 = convocatoria abierta, DEFAULT 2) y `aspirantes.foto_publica`; deja en cohorte 1 lo que ya existía y le asigna su retrato a los 14 |
| `views/publico/cohorte.php` | **Nueva** — rejilla de participantes con retrato, nombre, ciudad e iglesia |
| `public/assets/cohorte1/*.jpg` | **Nuevas** — los 14 retratos, 800x1000, mismo encuadre y peso parejo (~85 KB) |
| `controllers/PublicoController.php` | `cohorte()`: arma la lista desde `aspirantes`, junta ciudad y estado y cuenta ciudades e iglesias |
| `controllers/AuthController.php` | Los cupos cuentan solo la cohorte 2. El filtro anterior comparaba contra `'rechazado'`, valor que no existe en el enum, así que nunca descontaba nada |
| `controllers/AdminController.php` | Filtro por cohorte en el listado de candidatos, con los contadores de cada pestaña respetándolo |
| `views/admin/candidatos.php` | Selector de cohorte y la cohorte a la vista en cada fila |
| `views/publico/home.php` | Banda que lleva a la página de la cohorte |
| `views/publico/requisitos.php`, `programa.php` | Fechas de 2026 fuera: la convocatoria es la 2da cohorte |
| `views/candidato/dashboard*.php`, `perfil.php` | El panel le habla a la cohorte del postulante, no a la de 2026 |
| `views/partials/navbar.php`, `footer.php` | Enlace «1era Cohorte» |

**Pendiente:** las fechas firmes de la convocatoria (cierre de postulaciones y notificación).
Mientras no estén, esos textos hablan en relativo: «al cerrar la convocatoria», «antes de
iniciar el ciclo».

### v9 — 22/10/2026 — Abonos desde el panel, traslados a tesorería y cuenta del Seminario

**Contexto:** tres huecos del día a día. Los abonos de matrícula había que cargarlos por
Ingresos y gastos aunque se estuviera viendo el estado de cuenta del participante. El
dinero en bolívares cae en la cuenta de la CNBV y para sacarlo hay que mandarle a
tesorería un listado que verifiquen, cosa que se llevaba por fuera. Y la parte del costo
que es del Seminario (nota del STBV del 31/08/2026) no estaba en ningún lado.

| Archivo | Cambio |
|---------|--------|
| `database/migracion_010_traslados_seminario.sql` | **Nueva** — tablas `solicitudes_traslado` y `seminario_cargos`, y columna `ingresos.solicitud_id` |
| `models/TrasladoModel.php` | **Nuevo** — solicitudes, pagos sin reportar, cambios de estado, totales y agrupación por transacción |
| `models/SeminarioModel.php` | **Nuevo** — plantilla del ciclo, cargos por participante, conciliación con el gasto que los paga |
| `models/IngresoModel.php` | Constante `METODOS` con los nombres legibles del método de pago |
| `models/GastoModel.php` | Al anular un gasto se liberan los cargos del Seminario que cubría |
| `controllers/AdminController.php` | `registrarPagoMatricula()`, las cuatro acciones de traslados, las cuatro del Seminario y los CSV de ambos |
| `views/admin/finanzas_matriculas.php` | Botón y modal para cargarle un abono al participante, con su saldo a la vista |
| `views/admin/finanzas_traslados.php` | **Nueva** — pagos sin reportar, armado de solicitudes y seguimiento de estados |
| `views/admin/finanzas_seminario.php` | **Nueva** — cargos por participante y registro del pago al STBV |
| `views/admin/traslado_imprimir.php` | **Nueva** — la hoja para tesorería, con y sin nombres |
| `views/layouts/impresion.php` | **Nuevo** — layout de hoja suelta para imprimir o guardar en PDF |
| `views/partials/finanzas_nav.php` | Pestañas «Traslados» y «Seminario» |
| `index.php` | Rutas de abonos, traslados y Seminario |

**Decisiones que vale la pena recordar:**

| Decisión | Por qué |
|----------|---------|
| El pago al Seminario sale de la matrícula, no es deuda aparte del participante | Lo que el participante paga ya incluye su parte del STBV; al programa le toca llevar cuánto le debe al Seminario por cada uno |
| Un ingreso guarda en qué solicitud se reportó | Evita pedir dos veces el mismo pago; anular la solicitud lo libera |
| La hoja de tesorería va sin nombres y agrupa por referencia | Ellos verifican transacciones contra su estado de cuenta: una transferencia que trae dos matrículas es un solo movimiento |
| Los totales de la solicitud se calculan, no se copian | Si un pago se anula después de enviado, el total se corrige solo |
| El segundo trimestre del STBV quedó con enero, febrero y marzo | Supuesto del calendario actual; los cargos se editan desde el panel si el Seminario lo mueve |

### v8 — 09/09/2026 — Módulo de finanzas y limpieza de la home

**Contexto:** el programa empezó a recibir dinero antes de arrancar el ciclo (un préstamo
para las franelas de los participantes), así que hizo falta un libro de ingresos y egresos
de verdad, no solo el control de cuotas que estaba planteado.

| Archivo | Cambio |
|---------|--------|
| `database/migracion_005_finanzas_v2.sql` | Esquema del módulo: `ingresos`, `gastos`, `prestamos`, `fondos`, `cuentas`, `cuotas_estudiantes`. Beca y costo base en `aspirantes`. Reemplaza a la 004, que nunca se aplicó |
| `database/migracion_006_anulaciones.sql` | Estatus `anulado` y columnas de auditoría en las tres tablas de movimientos |
| `database/fix_cuentas_duplicadas.sql` | Limpieza para bases donde la 005 se corrió dos veces. Reapunta los movimientos antes de borrar las cuentas repetidas |
| `models/IngresoModel.php`, `PrestamoModel.php`, `FinanzasModel.php` | Nuevos |
| `models/PagoModel.php` | Reescrito: cuotas por beca, reparto de lo cobrado, estado de cuenta |
| `models/GastoModel.php` | Rubros del presupuesto del Ciclo 1, fondo, cuenta, beneficiario y tasa |
| `controllers/AdminController.php` | Secciones de finanzas, registro/edición/anulación de movimientos, becas y exportación CSV |
| `controllers/CandidatoController.php` | El participante reporta pagos contra su matrícula, no contra una cuota |
| `views/admin/finanzas*.php`, `partials/finanzas_nav.php` | Vistas del módulo |
| `views/candidato/pagos.php` | Estado de cuenta con beca, cuotas e historial de pagos reportados |
| `views/publico/home.php` | Popup de convocatoria eliminado (markup, CSS y script) |
| `index.php` | Rutas del módulo y helper `usd()` para montos negativos |

**Bugs corregidos en el camino:**

| Bug | Detalle |
|-----|---------|
| Comprobantes fuera del web root | Se guardaban en `BASE_PATH/../uploads/comprobantes`, un nivel por encima de la raíz del sitio. Los enlaces daban 404 y quedaban sin la protección del `.htaccess` |
| Gastos en bolívares invisibles | `monto_usd` y `monto_ves` eran campos sueltos y los totales solo sumaban dólares |
| Clases CSS inexistentes | Las vistas usaban `.admin-card`, `.admin-tabla`, `.form-control` y `.form-row`, que no existen en `app.css`. Además el partial redefinía `.modal` en oscuro sobre un admin claro: tablas sin estilo y etiquetas ilegibles |
| Cuentas duplicadas | `cuentas.nombre` no tenía índice único; correr la migración dos veces duplicaba el selector |
| Resumen mensual descuadrado | Faltaban dos rubros y el hospedaje nunca se repartía (comparaba `"Oeste"` contra `"Occidente"`) |

### v7 — 21/07/2026 — Itinerario Ciclo 1 reprogramado por la contingencia (sismos)

**Contexto:** el arranque de julio 2026 se pospuso por el doble sismo en Venezuela. El Ciclo 1 de
la primera cohorte se reajustó a 5 sedes (Sep 2026 – May 2027), empezando con 3 meses en La Guaira
para acompañar a las iglesias de la zona. Los Teques, Maracay y Trujillo pasan al 2do ciclo de este
grupo. Ver tabla al inicio (itinerario vigente + original archivado).

| Archivo | Cambio |
|---------|--------|
| `views/publico/programa.php` | Timeline reescrito a 5 paradas (La Guaira → Barquisimeto → Acarigua → San Felipe → Valencia) + nota de reprogramación (`.itinerario-nota`). Fechas, "Julio 2026 → Sep 2026 – May 2027", "7 → 5 ciudades", inscripciones "Abiertas" |
| `views/publico/home.php` | Countdown regresivo (vencido, target 30-jun-2026) eliminado; banda queda como aviso "Postulaciones abiertas". Popup: inicio Sep 2026, stat "Duración 8 meses" (antes "Cierre convocatoria" con días restantes). Stat "7 → 5 ciudades" |
| `views/publico/impacto.php` | Array `$sedes_itinerario` y "Estados recorridos" a las 5 sedes/estados nuevos; "7 → 5 ciudades"; "julio → septiembre 2026" |
| `views/publico/galeria.php` | "7 → 5 sedes", lista de sedes y fechas nuevas |
| `views/publico/requisitos.php` | "7 → 5 sedes", fechas Sep 2026 – May 2027, paso "Confirmación" Sep 2026 |
| `views/publico/pensum.php`, `partials/footer.php` | "julio → septiembre 2026" |
| `views/candidato/perfil.php` | Ruta-mini de movilidad y pregunta clave a las 5 sedes / Sep 2026 – May 2027 |
| `views/candidato/dashboard.php`, `dashboard_candidato.php`, `admin/dashboard.php` | Encabezado "Ciclo 1 · Julio → Septiembre 2026" |
| `database/schema.sql` | Seed `sedes` reescrito a las 5 sedes nuevas |
| `database/migracion_004_itinerario_reprogramado.sql` | **Nueva** — UPDATE de la tabla `sedes` en producción (ejecutar solo si la galería no tiene fotos ligadas a sedes) |

**Decisiones de enfoque:**
- El sitio público muestra el itinerario vigente + una nota honesta de la reprogramación (no se ocultó el cambio). El histórico completo queda solo en este doc, no en el sitio.
- Countdown eliminado porque apuntaba a una fecha vencida; convocatoria queda como "abiertas" sin fecha.



**Cambios de funcionalidad:**

| Archivo | Cambio |
|---------|--------|
| `controllers/AdminController.php` | Nuevo método `fichaCandidato()` — ficha imprimible/PDF de un postulante (foto, resumen de presentación autogenerado con concordancia de género, datos eclesiales/contacto, perfil vocacional si el test está completo, estado del proceso). Se entra por `?ver=ID&ficha=1` (delegación en `candidatos()`, igual patrón que `?test=1`). Renderiza con `renderParcial()` (documento HTML completo sin layout admin) |
| `controllers/AdminController.php` | Nuevo método `listadoCandidatos()` — listado imprimible/PDF de todos los postulantes. Se entra por `?listado=1`. Respeta filtro de estatus y búsqueda. La foto de cada uno se trae con subconsulta correlacionada (`foto_personal`, sin N+1). Columnas: #, foto, nombre, cédula (solo dígitos vía `preg_replace('/\D+/','',...)`, en una línea), edad, teléfono, ciudad/estado, iglesia, pastor. Filtro de estatus propio en la barra (dropdown que conserva la búsqueda) |
| `views/admin/ficha_candidato.php` | **Nueva** — hoja A4 vertical, CSS de impresión, paleta oficial, botón "Imprimir / Guardar PDF" |
| `views/admin/listado_candidatos.php` | **Nueva** — hoja apaisada (`@page { size: landscape }`), botón imprimir, filtro de estatus, miniaturas de foto |
| `views/admin/ver_candidato.php` | Botón "Generar ficha" en el encabezado (abre `?ver=ID&ficha=1` en pestaña nueva) |
| `views/admin/candidatos.php` | Botón "Imprimir listado" junto a "Exportar CSV" (conserva filtro y búsqueda activos) |

**Bug corregido (afectaba producción):**

| Archivo | Bug | Causa | Fix |
|---------|-----|-------|-----|
| `controllers/AdminController.php` | Error fatal `PDOException HY093: Invalid parameter number` al usar el buscador (lupa) de `/admin/candidatos` | El placeholder nombrado `:q` se repetía 4 veces en el `LIKE`, y la conexión usa `PDO::ATTR_EMULATE_PREPARES => false` (no permite reusar un placeholder) | Placeholders únicos `:q1`–`:q4` con el mismo valor. Mismo fix aplicado en `candidatos()` y `listadoCandidatos()` |

**Notas técnicas:**
- Las fotos en los reportes salen de la tabla `documentos` (tipo `foto_personal`, `mime_type LIKE 'image/%'`); URL servida desde `/uploads/documentos/...` (la columna `ruta` se guarda sin slash inicial y la vista antepone `/`)
- Los logos en los reportes usan `/public/assets/logos/` (`logo-mi-w.png` blanco en la ficha sobre fondo verde, `logo-mi-t.png` a color en el listado)
- Sin cambios en base de datos. Archivos a subir por FTP: `AdminController.php`, `ver_candidato.php`, `candidatos.php` (reemplazo) + `ficha_candidato.php`, `listado_candidatos.php` (nuevos)

### v5 — 17/06/2026 — Popup de convocatoria, subida de documentos por admin y reset de clave

**Cambios de funcionalidad:**

| Archivo | Cambio |
|---------|--------|
| `views/publico/home.php` | Popup de convocatoria: eliminado el bloque "Cupos disponibles" y su `fetch('/api/cupos')`. Quedan solo Inicio y Cierre de convocatoria |
| `views/publico/home.php` | Fix móvil: se bloquea el scroll de la página de fondo mientras el popup está abierto (clase `body.popup-abierto` con `overflow:hidden`, añadida/quitada en JS al abrir/cerrar). En móvil la tarjeta queda centrada con `max-height:90vh` y scroll interno, ya no descuadra la página al cerrar |
| `controllers/AdminController.php` | Nuevo método `subirDocumentoAdmin()` — sube/reemplaza documentos de un candidato desde el panel admin |
| `models/DocumentoModel.php` | Nuevo método `porTipo($aspirante_id, $tipo)` — busca documento existente de un tipo para reemplazarlo |
| `views/admin/ver_candidato.php` | Formulario de subida de documento por admin en el bloque Documentos |

**Acceso admin / reset de clave:**
- Admin de producción: `jfer22@gmail.com` (rol `admin`), tabla `usuarios`, columna `password` (hash bcrypt vía `password_hash`/`password_verify`)
- Procedimiento de reset olvidado: script temporal `reset-admin-tmp.php` (token + rol admin/evaluador) que fija un nuevo hash. Se sube a la raíz, se ejecuta por navegador y **se borra del hosting** después. NO se versiona en git

**Notas de despliegue:**
- Archivos temporales `reset-admin-tmp.php` y `reset-clave-tmp.php` quedan fuera de git y deben borrarse del hosting tras usarse
- Commits: `0940da1` (popup home) y `3b2b10c` (subida documentos admin) en `main`

### v4 — 31/03/2026 — Correcciones producción post-deploy

**Bugs corregidos:**

| Archivo | Bug | Causa | Fix |
|---------|-----|-------|-----|
| `CandidatoController.php` | HTTP 500 al subir documentos | Path incorrecto `public/uploads/documentos/` — no coincidía con URL `/uploads/documentos/` | Cambiado a `BASE_PATH . '/uploads/documentos/'` |
| `DocumentoModel.php` | HTTP 500 en POST documentos | Union type `int|bool` — Eliminado como precaución (innecesario, PHP 8.4 lo soporta; cambio inofensivo) |
| `AspiranteModel.php` | Potencial HTTP 500 en guardar perfil | Union type `int|bool` — Eliminado como precaución (innecesario, PHP 8.4 lo soporta; cambio inofensivo) |
| `CandidatoController.php` | HTTP 500 al subir documentos | `match()` — Reemplazado con switch/case como precaución (innecesario, PHP 8.4 lo soporta; cambio inofensivo) |
| `AdminController.php` | Potencial HTTP 500 en colaboradores | `match()` — Reemplazado con if/else como precaución (innecesario, PHP 8.4) |
| `AuthController.php` | Potencial HTTP 500 en login | `match()` — Reemplazado con if/else como precaución (innecesario, PHP 8.4) |

**Infraestructura creada en producción:**
- Carpeta `misionerosintegrales.com/uploads/` creada en cPanel
- Carpeta `misionerosintegrales.com/uploads/documentos/` creada en cPanel
- Archivo `uploads/.htaccess` subido (bloquea ejecución de scripts en uploads)

**Regla añadida a REGLAS DE ORO:**
- El servidor de producción (Webempresa) corre PHP 8.4. Sintaxis moderna (match, union types, str_contains, etc.) completamente soportada.
