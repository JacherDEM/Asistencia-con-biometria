-- Base de datos del sistema de control de asistencia con reconocimiento facial
CREATE DATABASE IF NOT EXISTS gestion_asistencia;
USE gestion_asistencia;

-- 1. Empleados (solo RH puede registrarlos)
CREATE TABLE IF NOT EXISTS empleados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    puesto VARCHAR(50) NOT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Asistencias (entradas y salidas automáticas)
CREATE TABLE IF NOT EXISTS asistencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empleado_nombre VARCHAR(100) NOT NULL,
    tipo VARCHAR(20) NOT NULL, -- ENTRADA o SALIDA
    fecha_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Usuarios de RH con acceso al panel
CREATE TABLE IF NOT EXISTS usuarios_rh (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    nombre_completo VARCHAR(100) NOT NULL,
    rol ENUM('admin','rh') NOT NULL DEFAULT 'rh',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
