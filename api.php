<?php
// api.php

// 1. IMPORTAR DEPENDENCIAS
require 'vendor/autoload.php';
require 'conexion.php';

use Carbon\Carbon;

// 2. CONFIGURAR CABECERAS HTTP PARA LA API
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // Permite peticiones desde cualquier frontend
header('Access-Control-Allow-Methods: GET, POST'); // Métodos permitidos
header('Access-Control-Allow-Headers: Content-Type'); 

// 3. GENERAR TIMESTAMP CON COMPOSER (Carbon)
// Configuramos la zona horaria de Lima
$timestamp = Carbon::now('America/Lima')->toDateTimeString();

// 4. DETECTAR EL TIPO DE PETICIÓN (GET o POST)
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    // ==========================================
    // MÉTODO GET: LEER DATOS
    // ==========================================
    if ($metodo === 'GET') {
        // Consultamos todas las canciones
        $sql = "SELECT id, titulo, artista, id_genero FROM canciones ORDER BY id DESC";
        $stmt = $pdo->query($sql);
        $canciones = $stmt->fetchAll();

        // Armamos la respuesta exitosa (200 OK)
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'timestamp' => $timestamp, // Usamos la variable de Carbon
            'total_resultados' => count($canciones),
            'data' => $canciones
        ]);
        exit;
    }

    // ==========================================
    // MÉTODO POST: CREAR UN NUEVO REGISTRO
    // ==========================================
    elseif ($metodo === 'POST') {
        // En las APIs modernas, los datos POST suelen llegar como un JSON en el cuerpo de la petición (Body)
        $json = file_get_contents('php://input');
        $datos = json_decode($json, true);

        // Validamos que nos hayan enviado los datos requeridos
        if (isset($datos['titulo']) && isset($datos['artista']) && isset($datos['id_genero'])) {
            
            $sql = "INSERT INTO canciones (titulo, artista, id_genero) VALUES (:titulo, :artista, :id_genero)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'titulo' => $datos['titulo'],
                'artista' => $datos['artista'],
                'id_genero' => $datos['id_genero']
            ]);

            // Armamos la respuesta de creación exitosa (201 Created)
            http_response_code(201);
            echo json_encode([
                'status' => 'success',
                'timestamp' => $timestamp,
                'message' => 'Canción registrada exitosamente',
                'id_insertado' => $pdo->lastInsertId() // Devuelve el ID del nuevo registro
            ]);
            exit;
        } else {
            // Faltan datos (400 Bad Request)
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'timestamp' => $timestamp,
                'message' => 'Faltan datos obligatorios (titulo, artista, id_genero)'
            ]);
            exit;
        }
    }

    // ==========================================
    // SI USAN OTRO MÉTODO (PUT, DELETE, etc.)
    // ==========================================
    else {
        http_response_code(405); // 405 Method Not Allowed
        echo json_encode([
            'status' => 'error',
            'message' => 'Método HTTP no permitido'
        ]);
        exit;
    }

} catch (Exception $e) {
    // Captura cualquier error de MySQL y devuelve un JSON elegante
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'timestamp' => $timestamp,
        'message' => 'Error interno del servidor',
        'detalle' => $e->getMessage() // Ojo: en producción real no se suele mostrar el detalle del error al usuario
    ]);
}
?>