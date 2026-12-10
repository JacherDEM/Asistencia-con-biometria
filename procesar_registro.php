<?php
require('auth_check.php');
$nombre = isset($_GET['nombre']) ? $_GET['nombre'] : '';
// Dispara el escáner de fotos de Python en segundo plano
$ctx = stream_context_create(['http' => ['timeout' => 2]]);
@file_get_contents("http://127.0.0.1:5001/api/registro/" . urlencode($nombre), false, $ctx);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>RH - Capturando Biometría</title>
    <style>
        body { font-family: 'Segoe UI', Arial; text-align: center; padding-top: 30px; background: #f8f9fa; }
        .card { background: white; padding: 25px; display: inline-block; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .camera-container { width: 640px; height: 480px; background: #333; margin: 15px auto; border-radius: 8px; overflow: hidden; border: 3px solid #dc3545; }
        .camera-container img { width: 100%; height: 100%; object-fit: cover; }
        h2 { margin-bottom: 5px; }
        p { color: #666; margin-top: 0; }
    </style>
</head>
<body>
    <div class="card">
        <h2>📸 Capturando el Rostro de: <span style="color:#007bff;"><?php echo htmlspecialchars($nombre); ?></span></h2>
        <p>Por favor, pídele al empleado que mire fijamente a la cámara web.</p>
        
        <div class="camera-container">
            <img id="videoFeed" src="http://127.0.0.1:5001/video_feed" alt="Cámara cargando / No disponible">
        </div>

        <h3 style="color: #dc3545;" id="porcentaje">Tomando muestras y entrenando modelo...</h3>
    </div>

    <script>
        // Pregunta a Python cada segundo si ya terminó de tomar las fotos y entrenar
        let intervalo = setInterval(function() {
            fetch('http://127.0.0.1:5001/api/status')
                .then(res => res.json())
                .then(data => {
                    if (data.registro === "finalizado") {
                        clearInterval(intervalo);
                        alert("¡Empleado registrado y rostro indexado correctamente!");
                        window.location.href = "rh_panel.php";
                    }
                })
                .catch(err => {
                    console.log("Esperando respuesta del microservicio...");
                });
        }, 1000);
    </script>
</body>
</html>