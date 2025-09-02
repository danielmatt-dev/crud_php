<?php
/**********************
 * crud.php (UI + API)
 * - BD:   personas
 * - Tabla: personas(id, name, address, phone)
 * - Frontend usa: clave, nombre, direccion, telefono
 * - Backend mapea: id,    name,   address,   phone
 **********************/

// ---------- CONFIG BD (ajusta a tu entorno) ----------
$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
$DB_PORT = getenv('DB_PORT') ?: '5432';
$DB_NAME = getenv('DB_NAME') ?: 'personas';   // tu BD
$DB_USER = getenv('DB_USER') ?: 'postgres';
$DB_PASS = getenv('DB_PASS') ?: 'armand99';

// ---------- CONEXIÓN ----------
function db_pdo(): PDO {
  global $DB_HOST, $DB_PORT, $DB_NAME, $DB_USER, $DB_PASS;
  static $pdo = null;
  if ($pdo) return $pdo;
  $dsn = "pgsql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};options='--client_encoding=UTF8'";
  $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  return $pdo;
}

// ---------- HELPERS ----------
function json_out($data, int $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json; charset=UTF-8');
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
  exit;
}
function param($arr, $key, $default = null) {
  return array_key_exists($key, $arr) ? $arr[$key] : $default;
}
function is_api_call(): bool {
  return isset($_GET['action']) || isset($_POST['action']);
}

// ---------- ROUTER API ----------
if (is_api_call()) {
  $pdo = db_pdo();
  $action = $_GET['action'] ?? $_POST['action'] ?? '';

  try {
    switch ($action) {
      // Listar todos
      case 'list': {
        $rows = $pdo->query("SELECT id, name, address, phone FROM personas ORDER BY id")->fetchAll();
        $out = array_map(fn($r) => [
          'clave'     => (string)$r['id'],
          'nombre'    => $r['name'],
          'direccion' => $r['address'],
          'telefono'  => $r['phone'],
        ], $rows);
        json_out($out, 200);
      }

      // Obtener uno por clave
      case 'get': {
        $clave = trim((string) param($_GET, 'clave', ''));
        if ($clave === '') json_out(['error' => 'clave requerida'], 400);

        $stmt = $pdo->prepare("SELECT id, name, address, phone FROM personas WHERE id = :id");
        $stmt->execute([':id' => $clave]);
        $row = $stmt->fetch();
        if (!$row) json_out(['error' => 'No encontrado'], 404);

        $out = [
          'clave'     => (string)$row['id'],
          'nombre'    => $row['name'],
          'direccion' => $row['address'],
          'telefono'  => $row['phone'],
        ];
        json_out($out, 200);
      }

      // Crear (POST)
      case 'create': {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Método no permitido'], 405);
        $clave     = trim((string) param($_POST, 'clave', ''));
        $nombre    = trim((string) param($_POST, 'nombre', ''));
        $direccion = trim((string) param($_POST, 'direccion', ''));
        $telefono  = trim((string) param($_POST, 'telefono', ''));

        if ($clave === '' || $nombre === '' || $direccion === '' || $telefono === '') {
          json_out(['error' => 'Faltan datos obligatorios'], 400);
        }

        $stmt = $pdo->prepare("
          INSERT INTO personas (id, name, address, phone)
          VALUES (:id, :name, :address, :phone)
        ");
        try {
          $stmt->execute([
            ':id'      => $clave,
            ':name'    => $nombre,
            ':address' => $direccion,
            ':phone'   => $telefono,
          ]);
        } catch (PDOException $e) {
          if ($e->getCode() === '23505') { // unique_violation
            json_out(['error' => 'La clave ya existe'], 409);
          }
          json_out(['error' => 'Error en inserción', 'detail' => $e->getMessage()], 500);
        }
        json_out(['message' => 'Creado'], 201);
      }

      // Actualizar (POST)
      case 'update': {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Método no permitido'], 405);
        $clave     = trim((string) param($_POST, 'clave', ''));
        $nombre    = param($_POST, 'nombre', null);
        $direccion = param($_POST, 'direccion', null);
        $telefono  = param($_POST, 'telefono', null);

        if ($clave === '') json_out(['error' => 'Clave requerida'], 400);

        $sets = [];
        $params = [':id' => $clave];

        if ($nombre !== null && trim($nombre) !== '')    { $sets[] = 'name = :name';       $params[':name']    = trim($nombre); }
        if ($direccion !== null && trim($direccion) !== '') { $sets[] = 'address = :address'; $params[':address'] = trim($direccion); }
        if ($telefono !== null && trim($telefono) !== '') { $sets[] = 'phone = :phone';     $params[':phone']   = trim($telefono); }

        if (!$sets) json_out(['message' => 'Nada que actualizar'], 200);

        $sql = "UPDATE personas SET ".implode(', ', $sets)." WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) json_out(['error' => 'Clave no encontrada'], 404);
        json_out(['message' => 'Actualizado'], 200);
      }

      // Eliminar (POST)
      case 'delete': {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Método no permitido'], 405);
        $clave = trim((string) param($_POST, 'clave', ''));
        if ($clave === '') json_out(['error' => 'Clave requerida'], 400);

        $stmt = $pdo->prepare("DELETE FROM personas WHERE id = :id");
        $stmt->execute([':id' => $clave]);

        if ($stmt->rowCount() === 0) json_out(['error' => 'Clave no encontrada'], 404);
        json_out(['message' => 'Eliminado'], 200);
      }

      default:
        json_out(['error' => 'Acción no reconocida'], 400);
    }
  } catch (Throwable $e) {
    json_out(['error' => 'Error inesperado', 'detail' => $e->getMessage()], 500);
  }
  exit; // seguridad
}

// ---------- UI (HTML + JS) ----------
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<title>Personas</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<style>
  :root { --gap: 10px; }
  body { font-family: system-ui, Arial, sans-serif; margin: 24px; }
  h1 { margin: 0 0 16px; }
  .toolbar { display:flex; gap: var(--gap); margin-bottom: 12px; }
  button { padding: 8px 12px; cursor: pointer; }
  table { width: 100%; border-collapse: collapse; }
  th, td { padding: 8px; border: 1px solid #e1e1e1; }
  th { background: #f5f5f7; text-align: left; }
  tr:hover { background: #fafafa; }
  .actions { display:flex; gap: 6px; }
  .muted { color:#777; font-size: 12px; }
  .modal-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,.25); display:none; align-items: center; justify-content: center; padding: 16px; }
  .modal { background: #fff; width: 100%; max-width: 720px; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,.25); overflow: hidden; }
  .modal header, .modal footer { padding: 12px 16px; background: #f8f8fb; }
  .modal header { font-weight: 600; }
  .modal .content { padding: 16px; }
  .grid { display:grid; grid-template-columns: repeat(2, 1fr); gap: var(--gap); }
  label { display:block; font-size: 12px; color:#444; margin-bottom: 4px; }
  input[type=text], input[type=tel] { width:100%; padding:10px; border:1px solid #ddd; border-radius: 8px; }
  .row { display:flex; gap: var(--gap); }
  .right { margin-left: auto; }
  .danger { background:#ffecec; color:#b40000; border: 1px solid #ffbcbc; }
  .hide { display:none; }
</style>
</head>
<body>
  <h1>Personas</h1>
  <div class="toolbar">
    <button id="btnNew">Nueva persona</button>
    <span id="status" class="muted"></span>
  </div>

  <table id="tbl">
    <thead>
      <tr>
        <th style="width:140px">Clave</th>
        <th>Nombre</th>
        <th>Dirección</th>
        <th style="width:160px">Teléfono</th>
        <th style="width:160px">Acciones</th>
      </tr>
    </thead>
    <tbody id="tbody">
      <tr><td colspan="5"><em>Cargando…</em></td></tr>
    </tbody>
  </table>

  <!-- Modal Form -->
  <div class="modal-backdrop" id="modalBackdrop" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
      <header id="modalTitle">Persona</header>
      <div class="content">
        <form id="formPerson">
          <div class="grid">
            <div>
              <label>Clave</label>
              <input type="text" id="clave" name="clave" required />
            </div>
            <div>
              <label>Nombre</label>
              <input type="text" id="nombre" name="nombre" required />
            </div>
            <div>
              <label>Dirección</label>
              <input type="text" id="direccion" name="direccion" required />
            </div>
            <div>
              <label>Teléfono</label>
              <input type="tel" id="telefono" name="telefono" required />
            </div>
          </div>
        </form>
      </div>
      <footer class="row">
        <button id="btnCancel">Cancelar</button>
        <div class="right row">
          <button id="btnDelete" class="danger hide">Eliminar</button>
          <button id="btnSave">Guardar</button>
        </div>
      </footer>
    </div>
  </div>

<script>
  const tbody = document.getElementById('tbody');
  const statusEl = document.getElementById('status');
  const modal = document.getElementById('modalBackdrop');

  const form = document.getElementById('formPerson');
  const inpClave = document.getElementById('clave');
  const inpNombre = document.getElementById('nombre');
  const inpDireccion = document.getElementById('direccion');
  const inpTelefono = document.getElementById('telefono');

  const btnNew = document.getElementById('btnNew');
  const btnSave = document.getElementById('btnSave');
  const btnDelete = document.getElementById('btnDelete');
  const btnCancel = document.getElementById('btnCancel');
  const modalTitle = document.getElementById('modalTitle');

  let editing = false;
  let originalClave = null;

  function setStatus(msg) { statusEl.textContent = msg || ''; }

  function openModal(mode, record = null) {
    editing = (mode === 'edit');
    btnDelete.classList.toggle('hide', !editing);
    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');

    if (editing && record) {
      modalTitle.textContent = 'Editar persona';
      inpClave.value = record.clave || '';
      inpNombre.value = record.nombre || '';
      inpDireccion.value = record.direccion || '';
      inpTelefono.value = record.telefono || '';
      originalClave = record.clave || '';
      inpClave.readOnly = true;
    } else {
      modalTitle.textContent = 'Nueva persona';
      form.reset();
      originalClave = null;
      inpClave.readOnly = false;
    }
    inpNombre.focus();
  }

  function closeModal() {
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
  }

  async function loadList() {
    setStatus('Cargando…');
    try {
      const res = await fetch('crud.php?action=list');
      const data = await res.json();
      renderTable(Array.isArray(data) ? data : []);
      setStatus('');
    } catch (e) {
      tbody.innerHTML = `<tr><td colspan="5">Error al cargar</td></tr>`;
      setStatus('Error al cargar');
    }
  }

  function renderTable(rows) {
    if (!rows.length) {
      tbody.innerHTML = `<tr><td colspan="5"><em>Sin registros</em></td></tr>`;
      return;
    }
    tbody.innerHTML = '';
    for (const p of rows) {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${escapeHtml(p.clave ?? '')}</td>
        <td>${escapeHtml(p.nombre ?? '')}</td>
        <td>${escapeHtml(p.direccion ?? '')}</td>
        <td>${escapeHtml(p.telefono ?? '')}</td>
        <td class="actions">
          <button data-action="edit">Editar</button>
          <button data-action="delete" class="danger">Eliminar</button>
        </td>
      `;

      tr.addEventListener('click', (ev) => {
        if (ev.target && ev.target.dataset && (ev.target.dataset.action === 'edit' || ev.target.dataset.action === 'delete')) {
          return;
        }
        openModal('edit', p);
      });

      tr.querySelector('button[data-action="edit"]').addEventListener('click', (ev) => {
        ev.stopPropagation();
        openModal('edit', p);
      });

      tr.querySelector('button[data-action="delete"]').addEventListener('click', async (ev) => {
        ev.stopPropagation();
        await doDelete(p.clave);
      });

      tbody.appendChild(tr);
    }
  }

  function escapeHtml(s) {
    return String(s)
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#39;');
  }

  async function doSave() {
    const fd = new FormData(form);
    const payload = {
      clave: fd.get('clave')?.toString().trim(),
      nombre: fd.get('nombre')?.toString().trim(),
      direccion: fd.get('direccion')?.toString().trim(),
      telefono: fd.get('telefono')?.toString().trim(),
      action: editing ? 'update' : 'create',
    };

    if (!payload.clave || !payload.nombre || !payload.direccion || !payload.telefono) {
      alert('Completa todos los campos.');
      return;
    }

    setStatus(editing ? 'Actualizando…' : 'Creando…');

    try {
      const res = await fetch('crud.php', { method: 'POST', body: buildFormData(payload) });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      closeModal();
      await loadList();
      setStatus('Listo');
    } catch (e) {
      console.error(e);
      setStatus('Error al guardar');
      alert('Ocurrió un error al guardar.');
    }
  }

  async function doDelete(clave) {
    if (!clave) return;
    if (!confirm(`¿Eliminar la persona con clave "${clave}"?`)) return;

    setStatus('Eliminando…');
    try {
      const fd = new FormData();
      fd.set('action', 'delete');
      fd.set('clave', clave);
      const res = await fetch('crud.php', { method: 'POST', body: fd });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      await loadList();
      setStatus('Listo');
    } catch (e) {
      console.error(e);
      setStatus('Error al eliminar');
      alert('Ocurrió un error al eliminar.');
    }
  }

  function buildFormData(obj) {
    const fd = new FormData();
    Object.entries(obj).forEach(([k, v]) => fd.append(k, v ?? ''));
    return fd;
  }

  btnNew.addEventListener('click', () => openModal('new'));
  btnCancel.addEventListener('click', () => closeModal());
  btnSave.addEventListener('click', (e) => { e.preventDefault(); doSave(); });
  btnDelete.addEventListener('click', async (e) => {
    e.preventDefault();
    if (!editing) return;
    await doDelete(originalClave);
    closeModal();
  });

  modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

  loadList();
</script>
</body>
</html>
