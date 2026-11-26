<?php
// upload.php
// Script para guardar histórico y actualizar clases_actual.csv

$uploadDir = __DIR__ . DIRECTORY_SEPARATOR;
date_default_timezone_set('Europe/Madrid');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        exit('Error al subir el archivo. Código: ' . ($_FILES['file']['error'] ?? 'desconocido'));
    }

    $fileTmpPath = $_FILES['file']['tmp_name'];
    $fileName = $_FILES['file']['name'];

    // Validar extensión
    $fileNameCmps = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));

    if ($fileExtension !== 'csv') {
        exit('Error: Solo se permiten archivos .csv');
    }

    // Crear nombre histórico
    $timestamp = date('Y-m-d_H-i-s');
    $historicalName = 'clases_' . $timestamp . '.csv';
    $historicalPath = $uploadDir . $historicalName;

    // Ruta del archivo actual
    $currentPath = $uploadDir . 'clases_actual.csv';

    // Mover archivo subido a histórico
    if (!move_uploaded_file($fileTmpPath, $historicalPath)) {
        exit('Error al guardar el archivo en el servidor.');
    }

    // Copiar histórico a clases_actual.csv
    if (!copy($historicalPath, $currentPath)) {
        exit('Se ha guardado el histórico, pero no se pudo actualizar clases_actual.csv');
    }

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>CSV actualizado</title>';
    echo '<link rel="stylesheet" href="style.css"></head><body>';
    echo '<div class="upload-container">';
    echo '<h2>CSV actualizado correctamente</h2>';
    echo '<p>Histórico guardado como: <strong>' . htmlspecialchars($historicalName) . '</strong></p>';
    echo '<p>Archivo activo: <strong>clases_actual.csv</strong></p>';
    echo '<p><a href="upload.html">&larr; Volver</a></p>';
    echo '</div></body></html>';
} else {
    echo 'Método no permitido.';
}