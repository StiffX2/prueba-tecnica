<?php
// index.php

// 1. CARGAMOS DEPENDENCIAS Y CONEXIÓN
require 'vendor/autoload.php';
require 'conexion.php';

use Carbon\Carbon;

// Configuramos Carbon para la hora local en español
Carbon::setLocale('es');
$fechaActual = Carbon::now('America/Lima')->isoFormat('LLLL');

// Variables globales para la interfaz
$mensaje = '';
$id_editar = '';
$nombre_editar = '';
$telefono_editar = '';

// ==========================================
// 2. LÓGICA DEL CRUD (CONTROLADOR)
// ==========================================

// D - ELIMINAR (DELETE)
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    $sql = "DELETE FROM contactos WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    $mensaje = "✅ Contacto eliminado correctamente.";
}

// C & U - GUARDAR O ACTUALIZAR (CREATE / UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = $_POST['id'] ?? '';
    $nombre   = $_POST['nombre'] ?? '';
    $telefono = $_POST['telefono'] ?? '';

    if (!empty($nombre) && !empty($telefono)) {
        if (!empty($id)) {
            // Si hay un ID, significa que estamos ACTUALIZANDO
            $sql = "UPDATE contactos SET nombre = :nombre, telefono = :telefono WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['nombre' => $nombre, 'telefono' => $telefono, 'id' => $id]);
            $mensaje = "✅ Contacto actualizado con éxito.";
        } else {
            // Si NO hay ID, significa que estamos CREANDO uno nuevo
            $sql = "INSERT INTO contactos (nombre, telefono) VALUES (:nombre, :telefono)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['nombre' => $nombre, 'telefono' => $telefono]);
            $mensaje = "✅ Nuevo contacto guardado con éxito.";
        }
    } else {
        $mensaje = "⚠️ Por favor, completa todos los campos.";
    }
}

// PREPARAR FORMULARIO PARA EDICIÓN
// Si el usuario hace clic en "Editar", cargamos los datos en las variables del formulario
if (isset($_GET['editar'])) {
    $id_editar = $_GET['editar'];
    $sql = "SELECT nombre, telefono FROM contactos WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id_editar]);
    $contacto = $stmt->fetch();
    
    if ($contacto) {
        $nombre_editar = $contacto['nombre'];
        $telefono_editar = $contacto['telefono'];
    }
}

// R - LEER (READ)
// Obtenemos todos los registros para pintarlos en la tabla
$sql = "SELECT id, nombre, telefono FROM contactos ORDER BY id DESC";
$stmt = $pdo->query($sql);
$lista_contactos = $stmt->fetchAll();

// ==========================================
// 3. INTERFAZ VISUAL (VISTA HTML)
// ==========================================
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema CRUD - Agenda</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .mensaje { background-color: #e0f7fa; padding: 10px; border-left: 4px solid #0097a7; margin-bottom: 20px;}
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background-color: #f4f4f4; }
        .btn-editar { color: blue; text-decoration: none; }
        .btn-eliminar { color: red; text-decoration: none; margin-left: 10px; }
    </style>
</head>
<body>

    <h2>Gestor de Contactos</h2>
    <p><em>Consulta realizada el: <?= ucfirst($fechaActual) ?></em></p> <?php if ($mensaje): ?>
        <div class="mensaje"><?= $mensaje ?></div>
    <?php endif; ?>

    <form action="index.php" method="POST">
        <input type="hidden" name="id" value="<?= htmlspecialchars($id_editar) ?>">
        
        <label>Nombre:</label><br>
        <input type="text" name="nombre" value="<?= htmlspecialchars($nombre_editar) ?>" required>
        <br><br>
        
        <label>Teléfono:</label><br>
        <input type="text" name="telefono" value="<?= htmlspecialchars($telefono_editar) ?>" required>
        <br><br>
        
        <button type="submit">
            <?= empty($id_editar) ? 'Guardar Nuevo Contacto' : 'Actualizar Contacto' ?>
        </button>
        
        <?php if (!empty($id_editar)): ?>
            <a href="index.php" style="margin-left: 10px;">Cancelar Edición</a>
        <?php endif; ?>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Teléfono</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lista_contactos as $row): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['nombre']) ?></td>
                    <td><?= htmlspecialchars($row['telefono']) ?></td>
                    <td>
                        <a href="index.php?editar=<?= $row['id'] ?>" class="btn-editar">Editar</a>
                        <a href="index.php?eliminar=<?= $row['id'] ?>" class="btn-eliminar" onclick="return confirm('¿Seguro que deseas eliminar este contacto?');">Eliminar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</body>
</html>