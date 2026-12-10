<?php
// Mostrar errores para diagnóstico si algo falla en PHP/SQL
error_reporting(E_ALL);
ini_set('display_errors', 1);

require('auth_check.php');
include('conexion.php');

// 1. LÓGICA: Guardar nuevo empleado
if (isset($_POST['registrar_empleado'])) {
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $puesto = $conn->real_escape_string($_POST['puesto']);

    if (!empty($nombre) && !empty($puesto)) {
        $stmt = $conn->prepare("INSERT INTO empleados (nombre, puesto) VALUES (?, ?)");
        $stmt->bind_param("ss", $nombre, $puesto);
        if ($stmt->execute()) {
            header("Location: procesar_registro.php?nombre=" . urlencode($nombre));
            exit();
        }
    }
}

// 2. LÓGICA: Editar empleado
$empleadoEditar = null;
if (isset($_GET['editar_empleado'])) {
    $idEditar = (int) $_GET['editar_empleado'];
    $stmt = $conn->prepare("SELECT * FROM empleados WHERE id = ?");
    $stmt->bind_param("i", $idEditar);
    $stmt->execute();
     $empleadoEditar = $stmt->get_result()->fetch_assoc();
}

if (isset($_POST['actualizar_empleado'])) {
    $id = (int) $_POST['id'];
    $nombreNuevo = trim($_POST['nombre']);
    $puestoNuevo = trim($_POST['puesto']);

    if (!empty($nombreNuevo) && !empty($puestoNuevo)) {
        $stmt = $conn->prepare("UPDATE empleados SET nombre = ?, puesto = ? WHERE id = ?");
        $stmt->bind_param("ssi", $nombreNuevo, $puestoNuevo, $id);
        $stmt->execute();
        header("Location: rh_panel.php");
        exit();
    }
}

// 3. CONSULTAS PARA MÉTRICAS (Seguras contra fallos)
$totalEmpleados = 0;
$asistenciasHoy = 0;
$entradasHoy    = 0;
$salidasHoy     = 0;

$resTotal = $conn->query("SELECT COUNT(*) as total FROM empleados");
if ($resTotal) $totalEmpleados = $resTotal->fetch_assoc()['total'];

$resAsis = $conn->query("SELECT COUNT(*) as total FROM asistencias WHERE DATE(fecha_hora) = CURDATE()");
if ($resAsis) $asistenciasHoy = $resAsis->fetch_assoc()['total'];

$resEnt = $conn->query("SELECT COUNT(*) as total FROM asistencias WHERE tipo='ENTRADA' AND DATE(fecha_hora) = CURDATE()");
if ($resEnt) $entradasHoy = $resEnt->fetch_assoc()['total'];

$resSal = $conn->query("SELECT COUNT(*) as total FROM asistencias WHERE tipo='SALIDA' AND DATE(fecha_hora) = CURDATE()");
if ($resSal) $salidasHoy = $resSal->fetch_assoc()['total'];

// 4. CONSULTAS PARA TABLAS
$empleados   = $conn->query("SELECT * FROM empleados ORDER BY id DESC");
$asistencias = $conn->query("SELECT * FROM asistencias ORDER BY id DESC LIMIT 100");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Control - Recursos Humanos</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; background: #f8f9fa; color: #333; }
        
        .topbar { background: #212529; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .topbar .user-info { font-weight: bold; }
        .topbar a { color: white; text-decoration: none; background: #dc3545; padding: 8px 16px; border-radius: 5px; font-size: 14px; transition: background 0.2s; }
        .topbar a:hover { background: #bb2d3b; }

        .contenido { padding: 30px; max-width: 1400px; margin: 0 auto; }
        
        .stats { display: flex; gap: 20px; margin-bottom: 25px; flex-wrap: wrap; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); flex: 1; min-width: 180px; text-align: center; border-top: 4px solid #007bff; }
        .stat-card .num { font-size: 30px; font-weight: bold; color: #007bff; }
        .stat-card .label { color: #6c757d; font-size: 13px; margin-top: 5px; text-transform: uppercase; letter-spacing: 0.5px; }

        .row { display: flex; gap: 25px; flex-wrap: wrap; align-items: flex-start; }
        .box { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); flex: 1; min-width: 340px; margin-bottom: 25px; }
        .box h2 { margin-top: 0; font-size: 20px; color: #212529; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px; margin-bottom: 20px; }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #dee2e6; padding: 12px; text-align: left; font-size: 14px; }
        th { background: #007bff; color: white; font-weight: 600; }
        tr:nth-child(even) { background-color: #f8f9fa; }

        label { font-weight: 600; font-size: 13px; color: #495057; display: block; margin-bottom: 5px; }
        input[type="text"] { width: 100%; padding: 10px; margin-bottom: 18px; border: 1px solid #ced4da; border-radius: 5px; font-size: 14px; }
        input[type="text"]:focus { outline: none; border-color: #80bdff; box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25); }

        .btn-add { background: #007bff; color: white; border: none; padding: 10px 20px; font-size: 14px; border-radius: 5px; cursor: pointer; font-weight: bold; width: 100%; transition: background 0.2s; }
        .btn-add:hover { background: #0056b3; }
        .btn-toggle { background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: bold; margin-bottom: 20px; display: inline-block; }
        .btn-toggle:hover { background: #5a6268; }

        .link-back { display: inline-block; margin-top: 15px; color: #6c757d; text-decoration: none; font-size: 14px; }
        .link-back:hover { color: #007bff; }
    </style>
</head>
<body>

    <div class="topbar">
        <div class="user-info">👤 Usuario RH: <?php echo htmlspecialchars($_SESSION['nombre_completo'] ?? $_SESSION['usuario'] ?? 'Administrador'); ?></div>
        <a href="logout.php">Cerrar Sesión</a>
    </div>

    <div class="contenido">

        <!-- Métricas Rápidas -->
        <div class="stats">
            <div class="stat-card"><div class="num"><?php echo $totalEmpleados; ?></div><div class="label">Empleados Registrados</div></div>
            <div class="stat-card"><div class="num"><?php echo $asistenciasHoy; ?></div><div class="label">Marcajes Hoy</div></div>
            <div class="stat-card"><div class="num"><?php echo $entradasHoy; ?></div><div class="label">Entradas Hoy</div></div>
            <div class="stat-card"><div class="num"><?php echo $salidasHoy; ?></div><div class="label">Salidas Hoy</div></div>
        </div>

        <div class="row">
            <!-- Formulario de Registro / Edición -->
            <div class="box" style="max-width: 380px;">
                <h2><?php echo $empleadoEditar ? '✏️ Editar Empleado' : '➕ Alta de Personal (RH)'; ?></h2>
                <form action="" method="POST">
                    <?php if ($empleadoEditar): ?>
                        <input type="hidden" name="id" value="<?php echo $empleadoEditar['id']; ?>">
                    <?php endif; ?>

                    <label>Nombre Completo (Sin espacios ni acentos):</label>
                    <input type="text" name="nombre" placeholder="Ej: Alexis_Ochoa" value="<?php echo $empleadoEditar ? htmlspecialchars($empleadoEditar['nombre']) : ''; ?>" required>

                    <label>Puesto Administrativo:</label>
                    <input type="text" name="puesto" placeholder="Ej: Diseñador UI/UX" value="<?php echo $empleadoEditar ? htmlspecialchars($empleadoEditar['puesto']) : ''; ?>" required>

                    <button type="submit" name="<?php echo $empleadoEditar ? 'actualizar_empleado' : 'registrar_empleado'; ?>" class="btn-add">
                        <?php echo $empleadoEditar ? 'Guardar Cambios' : 'Guardar y Escanear Rostro'; ?>
                    </button>
                </form>
                <?php if ($empleadoEditar): ?>
                    <a href="rh_panel.php" class="link-back">❌ Cancelar Edición</a>
                <?php endif; ?>
                <br>
                <a href="index.php" class="link-back">⬅️ Volver a la Ventana de Entrada</a>
            </div>

            <!-- Historial de Asistencias -->
            <div class="box">
                <h2>📋 Historial de Asistencias Registradas</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Empleado</th>
                            <th>Evento</th>
                            <th>Fecha y Hora</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($asistencias && $asistencias->num_rows > 0): 
                            while($row = $asistencias->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['empleado_nombre'] ?? 'Sin nombre'); ?></td>
                            <td>
                                <b style="color: <?php echo ($row['tipo'] == 'ENTRADA') ? '#28a745' : '#dc3545'; ?>;">
                                    <?php echo htmlspecialchars($row['tipo'] ?? '-'); ?>
                                </b>
                            </td>
                            <td><?php echo htmlspecialchars($row['fecha_hora'] ?? '-'); ?></td>
                        </tr>
                        <?php 
                            endwhile; 
                        else: 
                        ?>
                        <tr>
                            <td colspan="3" style="text-align:center; color:#6c757d; padding:20px;">
                                No hay marcajes registrados todavía.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Botón para alternar la tabla de empleados -->
        <button type="button" class="btn-toggle" onclick="toggleTabla('tablaEmpleados')">
            👥 Ver / Ocultar Empleados Registrados
        </button>

        <!-- Tabla desplegable de Empleados -->
        <div class="box" id="tablaEmpleados" style="display:none;">
            <h2>👥 Lista de Empleados Registrados</h2>
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Puesto</th>
                        <th>Fecha Registro</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($empleados && $empleados->num_rows > 0): 
                        while($e = $empleados->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($e['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($e['puesto']); ?></td>
                        <td><?php echo htmlspecialchars($e['creado_en'] ?? $e['fecha_registro'] ?? 'N/A'); ?></td>
                        <td>
                            <a href="rh_panel.php?editar_empleado=<?php echo $e['id']; ?>" style="background:#ffc107; color:#212529; text-decoration:none; padding:5px 10px; border-radius:4px; font-size:12px; font-weight:bold;">Editar</a>
                        </td>
                    </tr>
                    <?php 
                        endwhile; 
                    else: 
                    ?>
                    <tr>
                        <td colspan="4" style="text-align:center; color:#6c757d; padding:20px;">
                            No hay empleados registrados en la base de datos.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <script>
    function toggleTabla(id) {
        const el = document.getElementById(id);
        el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
    }
    </script>
</body>
</html>