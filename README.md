# 🧑‍💼 Sistema de Control de Asistencia con Reconocimiento Facial

Sistema web para registrar la **entrada y salida de empleados mediante reconocimiento facial**, con un panel de Recursos Humanos para administrar al personal y consultar el historial de asistencias.

Proyecto desarrollado en equipo como parte de las prácticas profesionales de Ingeniería en TI.

![PHP](https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white)
![Python](https://img.shields.io/badge/Python-3776AB?logo=python&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?logo=javascript&logoColor=black)

---

## ✨ Características

- **Marcaje por rostro**: el empleado se coloca frente a la cámara y confirma su identidad con un botón.
- **Entrada/Salida automática**: el sistema alterna entre `ENTRADA` y `SALIDA` según el último marcaje del día.
- **Alta de personal con captura biométrica**: al registrar un empleado, se capturan muestras de su rostro y se entrena el modelo de reconocimiento.
- **Panel de Recursos Humanos** protegido con inicio de sesión:
  - Métricas del día: empleados registrados, marcajes, entradas y salidas.
  - Historial de las últimas 100 asistencias.
  - Alta y edición de empleados.
- **Autenticación segura**: contraseñas almacenadas con hash (`password_hash`) y sesiones PHP.
- **Configuración inicial guiada**: si no existen usuarios de RH, la primera pantalla permite crear la cuenta de administrador.

---

## 🏗️ Arquitectura

El sistema se compone de dos partes que se comunican por HTTP en la máquina local:

```
┌──────────────────────┐        HTTP         ┌───────────────────────────┐
│  Aplicación web PHP  │ ◄─────────────────► │  Microservicio de Python  │
│  (interfaz + lógica  │   127.0.0.1:5001    │  (cámara + reconocimiento │
│   de negocio + BD)   │                     │   facial)                 │
└──────────┬───────────┘                     └───────────────────────────┘
           │
           ▼
   ┌───────────────┐
   │ MySQL         │
   │ gestion_      │
   │ asistencia    │
   └───────────────┘
```

**Flujo de un marcaje:**
1. El navegador muestra el video en vivo desde el microservicio (`/video_feed`).
2. Al presionar el botón, se consulta `/api/identificar` y el microservicio devuelve el nombre del empleado reconocido.
3. La aplicación PHP registra el evento en la base de datos como `ENTRADA` o `SALIDA`.

**Endpoints del microservicio utilizados:**

| Endpoint | Función |
|---|---|
| `GET /` | Verifica que el microservicio esté activo |
| `GET /video_feed` | Transmisión de video (MJPEG) con detección y reconocimiento en vivo |
| `GET /api/identificar` | Devuelve el último empleado reconocido (o `unknown` / `no_model`) |
| `GET /api/registro/<nombre>` | Inicia la captura de 100 muestras del rostro y el entrenamiento |
| `GET /api/status` | Informa el estado del registro (`esperando`, `capturando`, `entrenando`, `finalizado`) |

### 🧠 Cómo funciona el reconocimiento facial

1. **Detección**: cada fotograma se convierte a escala de grises y se detectan rostros con un clasificador **Haar Cascade** de OpenCV.
2. **Registro de un empleado**: al darlo de alta, el microservicio captura **100 fotos** del rostro (recortadas y redimensionadas a 100×100 px) y las guarda en `data/<nombre>/`.
3. **Entrenamiento**: con todas las carpetas de `data/` se entrena un modelo **LBPH (Local Binary Patterns Histograms)** que se guarda en `modeloAsistencia.xml`.
4. **Identificación**: cada rostro detectado se compara contra el modelo; si la distancia es menor al umbral configurado (`80`), se considera reconocido y se expone en `/api/identificar`.

---

## 🛠️ Tecnologías

| Área | Herramientas |
|---|---|
| Backend web | PHP, MySQLi |
| Base de datos | MySQL / MariaDB |
| Frontend | HTML, CSS, JavaScript (Fetch API) |
| Microservicio de visión | Python, Flask, Flask-CORS |
| Reconocimiento facial | OpenCV (detector Haar Cascade + LBPH Face Recognizer), NumPy, imutils |
| Hardware | Cámara web |

---

## 📁 Estructura del proyecto

```
.
├── index.php               # Terminal de asistencia (cámara + marcaje)
├── login.php               # Inicio de sesión y configuración inicial de RH
├── logout.php              # Cierre de sesión
├── auth_check.php          # Protección de páginas que requieren sesión
├── rh_panel.php            # Panel de RH: métricas, historial, alta/edición
├── procesar_registro.php   # Pantalla de captura biométrica de un empleado nuevo
├── conexion.php            # Conexión a MySQL
├── database.sql            # Script de creación de la base de datos
├── app_core.py             # Microservicio Flask: cámara, registro y reconocimiento facial
├── requirements.txt        # Dependencias de Python
├── data/                   # (generado) fotos de rostros por empleado — NO se sube al repo
└── modeloAsistencia.xml    # (generado) modelo LBPH entrenado — NO se sube al repo
```

---

## 🚀 Instalación

### Requisitos

- PHP 8.0 o superior
- MySQL o MariaDB (por ejemplo, vía XAMPP o Laragon)
- Python 3.8 o superior
- Cámara web
- Windows (el microservicio usa el backend de cámara `CAP_DSHOW`; en Linux/macOS hay que cambiarlo en `app_core.py`)

### Pasos

1. **Clona el repositorio**
   ```bash
   git clone https://github.com/JacherDEM/Asistencia-con-biometria.git
   cd Asistencia-con-biometria
   ```

2. **Crea la base de datos** importando el script incluido:
   ```bash
   mysql -u root -p < database.sql
   ```
   (o ejecútalo desde phpMyAdmin / HeidiSQL). Esto crea la base `gestion_asistencia` con tres tablas:

   | Tabla | Contenido |
   |---|---|
   | `empleados` | Nombre (único), puesto y fecha de alta |
   | `asistencias` | Nombre del empleado, tipo (`ENTRADA`/`SALIDA`) y fecha y hora del marcaje |
   | `usuarios_rh` | Usuarios del panel de RH, con contraseña hasheada y rol (`admin` / `rh`) |

3. **Configura la conexión** en `conexion.php` con tus propias credenciales de MySQL.

4. **Inicia el microservicio de Python**
   ```bash
   pip install -r requirements.txt
   python app_core.py
   ```
   Debe quedar escuchando en `http://127.0.0.1:5001`.

   Contenido de `requirements.txt`:
   ```
   flask
   flask-cors
   opencv-contrib-python
   numpy
   imutils
   ```
   > Se necesita `opencv-contrib-python` (no `opencv-python`), porque el módulo `cv2.face` con LBPH viene en el paquete *contrib*.

5. **Inicia el servidor web** (Apache de XAMPP/Laragon, o el servidor integrado de PHP):
   ```bash
   php -S localhost:8000
   ```

6. Abre `http://localhost:8000/login.php` y crea la cuenta de administrador de RH.

### 🔒 Privacidad de los datos biométricos

Las fotos de rostros (`data/`) y el modelo entrenado (`modeloAsistencia.xml`) son datos personales sensibles y **no deben subirse al repositorio**. Se recomienda un `.gitignore` con:

```
data/
modeloAsistencia.xml
conexion.php
__pycache__/
```

---

## 📖 Uso

1. **Registrar un empleado**: entra al panel de RH, captura nombre y puesto, y pulsa *Guardar y Escanear Rostro*. El empleado debe mirar a la cámara mientras se toman las muestras.
2. **Marcar asistencia**: en la pantalla principal (`index.php`), el empleado se coloca frente a la cámara y presiona *Confirmar Identidad y Registrar*.
3. **Consultar registros**: desde el panel de RH se revisan las métricas del día y el historial.

---

## 🗺️ Mejoras futuras

- [ ] Mover las credenciales de la base de datos a variables de entorno (`.env`).
- [ ] Usar consultas preparadas en todos los puntos de acceso a la base de datos.
- [ ] Agregar detección de vida (anti-suplantación con fotografías).
- [ ] Recargar el modelo en memoria automáticamente tras entrenar (hoy requiere reiniciar la transmisión de video).
- [ ] Reconocer el rostro en el momento exacto del clic, en lugar de usar el último rostro detectado.
- [ ] Compatibilidad multiplataforma de la cámara (Linux/macOS).
- [ ] Evaluar modelos más robustos que LBPH (embeddings con redes neuronales) para mejorar la precisión.
- [ ] Reportes exportables (PDF / Excel) por periodo y por empleado.
- [ ] Baja de empleados y reentrenamiento del modelo.
- [ ] Control de acceso por roles dentro del panel de RH.
- [ ] Contenerización con Docker.

---

## 👥 Equipo

Proyecto desarrollado por un equipo de 3 integrantes activos:

---

## 📄 Licencia

`[Elegir una: MIT / uso académico]`
