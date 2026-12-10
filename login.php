<?php
session_start();
include('conexion.php');

if (isset($_SESSION['usuario_id'])) {
    header("Location: rh_panel.php");
    exit();
}

$error = '';

$result = $conn->query("SELECT COUNT(*) as total FROM usuarios_rh");
$totalUsuarios = $result->fetch_assoc()['total'];
$modoSetup = ($totalUsuarios == 0);

if ($modoSetup) {
    if (isset($_POST['crear_admin'])) {
        $usuario = trim($_POST['usuario']);
        $password = $_POST['password'];
        $nombre = trim($_POST['nombre_completo']);

        if (!empty($usuario) && !empty($password) && !empty($nombre)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO usuarios_rh (usuario, password_hash, nombre_completo, rol) VALUES (?, ?, ?, 'admin')");
            $stmt->bind_param("sss", $usuario, $hash, $nombre);
            $stmt->execute();
            header("Location: login.php");
            exit();
        } else {
            $error = "Todos los campos son obligatorios.";
        }
    }
} else {
    if (isset($_POST['login'])) {
        $usuario = trim($_POST['usuario']);
        $password = $_POST['password'];

        $stmt = $conn->prepare("SELECT id, usuario, password_hash, nombre_completo, rol FROM usuarios_rh WHERE usuario = ?");
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();
            if (password_verify($password, $user['password_hash'])) {
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['usuario'] = $user['usuario'];
                $_SESSION['nombre_completo'] = $user['nombre_completo'];
                $_SESSION['rol'] = $user['rol'];
                header("Location: rh_panel.php");
                exit();
            } else {
                $error = "Usuario o contraseña incorrectos.";
            }
        } else {
            $error = "Usuario o contraseña incorrectos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $modoSetup ? 'Configuración Inicial' : 'Iniciar Sesión'; ?> - RH</title>
    <style>
        body { font-family: 'Segoe UI', Arial; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 35px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 320px; }
        h2 { text-align: center; margin-top: 0; }
        input { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #007bff; color: white; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; }
        .error { color: #dc3545; text-align: center; margin-bottom: 15px; }
        .aviso { color: #6c757d; font-size: 13px; text-align: center; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="card">
        <?php if ($modoSetup): ?>
            <h2>🔐 Configuración Inicial</h2>
            <p class="aviso">No hay usuarios de RH registrados. Crea la cuenta de administrador.</p>
            <?php if ($error) echo "<p class='error'>$error</p>"; ?>
            <form method="POST">
                <input type="text" name="usuario" placeholder="Usuario" required>
                <input type="text" name="nombre_completo" placeholder="Nombre completo" required>
                <input type="password" name="password" placeholder="Contraseña" required>
                <button type="submit" name="crear_admin">Crear Administrador</button>
            </form>
        <?php else: ?>
            <h2>🔐 Iniciar Sesión</h2>
            <?php if ($error) echo "<p class='error'>$error</p>"; ?>
            <form method="POST">
                <input type="text" name="usuario" placeholder="Usuario" required>
                <input type="password" name="password" placeholder="Contraseña" required>
                <button type="submit" name="login">Entrar</button>
            </form>
        <?php endif; ?>
        <br>
        <div style="text-align:center;"><a href="index.php">⬅️ Volver a Asistencia</a></div>
    </div>
</body>
</html>