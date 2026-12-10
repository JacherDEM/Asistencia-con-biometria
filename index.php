<?php include('conexion.php'); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Terminal de Asistencia Local</title>
    <style>
        body { font-family: 'Segoe UI', Arial; text-align: center; background: #f0f2f5; padding-top: 30px; }
        .card { background: white; padding: 25px; display: inline-block; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .camera-container { width: 640px; height: 480px; background: #333; margin: 15px auto; border-radius: 8px; overflow: hidden; border: 3px solid #007bff; position: relative; }
        .camera-container img { width: 100%; height: 100%; object-fit: cover; }
        button { padding: 12px 24px; font-size: 16px; background: #28a745; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        button:disabled { background: #ccc; cursor: not-allowed; }
        .btn-rh { background: #6c757d; margin-top: 15px; padding: 8px 16px; font-size: 14px;}
    </style>
</head>
<body>
    <div class="card">
        <h2>⏱️ Control de Asistencia Biométrica</h2>
        <p>Párate frente al monitor y presiona el botón para registrar tu asistencia:</p>
        
        <div class="camera-container">
            <img id="videoFeed" src="http://127.0.0.1:5001/video_feed" alt="Cámara no disponible / Apagada">
        </div>

        <button id="btnEscanear" onclick="procesarAsistencia()">Confirmar Identidad y Registrar</button>
        <h3 id="status" style="margin-top: 25px; color: #007bff;"></h3>
    </div>
    <br>
    <a href="rh_panel.php"><button class="btn-rh">Acceder al Panel de RH (Registros)</button></a>

<script>
    function procesarAsistencia() {
        let status = document.getElementById('status');
        let btn = document.getElementById('btnEscanear');
        
        btn.disabled = true;
        status.innerHTML = "<span style='color:#007bff;'>Procesando firma biométrica...</span>";

        // Agregamos un no-cache para que el navegador no guarde respuestas viejas de la API
        fetch('http://127.0.0.1:5001/api/identificar', { cache: "no-store" })
            .then(res => res.json())
            .then(data => {
                if (data.usuario === "no_model") {
                    btn.disabled = false; // Reactivar botón
                    status.innerHTML = "<span style='color:red;'>Error: No hay una base de datos de rostros entrenada. Ve a RH.</span>";
                } else if (data.usuario === "unknown" || !data.usuario) {
                    btn.disabled = false; // Reactivar botón
                    status.innerHTML = "<span style='color:orange;'>Rostro no reconocido en este cuadro. Asegúrate de mirar fijo a la cámara e intenta de nuevo.</span>";
                } else {
                    // Rostro identificado con éxito, enviamos a PHP
                    registrarEnBaseDatos(data.usuario);
                }
            })
            .catch(err => {
                btn.disabled = false; // Reactivar botón en caso de error de red
                status.innerHTML = "<span style='color:red;'>Error: No se pudo conectar con el microservicio de Python.</span>";
            });
    }

    function registrarEnBaseDatos(nombre) {
        fetch(window.location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'marcar_nombre=' + encodeURIComponent(nombre)
        })
        .then(res => res.json())
        .then(resPhp => {
            let status = document.getElementById('status');
            let btn = document.getElementById('btnEscanear');
            btn.disabled = false; // Reactivar siempre tras finalizar el flujo
            
            if(resPhp.status === 'success') {
                status.innerHTML = `<span style='color:green; font-size: 20px;'>¡Marcaje Exitoso!<br>Empleado: <b>${resPhp.user}</b><br>Acción: <b>${resPhp.tipo}</b></span>`;
                setTimeout(() => { status.innerHTML = ""; }, 4000);
            } else {
                status.innerHTML = `<span style='color:red;'>${resPhp.message}</span>`;
            }
        })
        .catch(err => {
            document.getElementById('btnEscanear').disabled = false;
            status.innerHTML = "<span style='color:red;'>Error al guardar en el servidor local PHP.</span>";
        });
    }
</script>
</body>
</html>

<?php
// Lógica de Registro Inteligente que responde a la petición de JavaScript
if (isset($_POST['marcar_nombre'])) {
    $nombre = $conn->real_escape_string($_POST['marcar_nombre']);
    
    $query_hoy = "SELECT tipo FROM asistencias WHERE empleado_nombre = '$nombre' AND DATE(fecha_hora) = CURDATE() ORDER BY id DESC LIMIT 1";
    $result_hoy = $conn->query($query_hoy);
    
    $tipo_evento = ($result_hoy->num_rows > 0 && $result_hoy->fetch_assoc()['tipo'] == 'ENTRADA') ? 'SALIDA' : 'ENTRADA';
    
    $conn->query("INSERT INTO asistencias (empleado_nombre, tipo) VALUES ('$nombre', '$tipo_evento')");
    echo json_encode(["status" => "success", "user" => $nombre, "tipo" => $tipo_evento]);
    exit();
}
?>