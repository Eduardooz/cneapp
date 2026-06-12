<?php
require_once 'config.php';

// Configurar cabeceras
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="reporte_campana_' . date('Y-m-d_H-i-s') . '.csv"');
header('Cache-Control: max-age=0');

// Obtener los datos
$stmt = $pdo->query("SELECT * FROM data_cne");
$datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Verificar si hay datos
if(empty($datos)) {
    echo "No hay datos en la base de datos";
    exit;
}

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Escribir encabezados personalizados
fputcsv($output, [
    'CÉDULA',
    'TELÉFONO',
    'EMAIL',
    'QUE MEJORIAS NECESITA PEDERNALES',
    'CONOCE A ROSSY PUERTAS',
    'VOTARIO POR ROSSY PUERTAS',
    'NOMBRES Y APELLIDOS',
    'GÉNERO',
    'EDAD',
    'PROVINCIA',
    'CANTÓN',
    'PARROQUIA',
    'ZONA',
    'RECINTO',
    'NÚMERO JUNTA',
    'MRVR',
    'DISCAPACIDAD',
    'FECHA NACIMIENTO'
]);

// Escribir datos
foreach($datos as $row) {
    fputcsv($output, [
        $row['cedula'] ?? '',
        $row['telefono'] ?? '',
        $row['email'] ?? '',
        $row['necesidades_Pedernales'] ?? '',
        $row['conoceCandidata'] ?? '',
        $row['apoyoCandidata'] ?? '',
        $row['nombres'] ?? '',
        $row['genero'] ?? '',
        $row['edad'] ?? '',
        $row['nom_provincia'] ?? '',
        $row['nom_canton'] ?? '',
        $row['nom_parroquia'] ?? '',
        $row['nom_zona'] ?? '',
        $row['nom_recinto'] ?? '',
        $row['num_junta'] ?? '',
        $row['MRVR'] ?? '',
        $row['persona_discapacidad'] ?? '',
        $row['fecha_nacimiento'] ?? ''
    ]);
}

fclose($output);
exit;
?>