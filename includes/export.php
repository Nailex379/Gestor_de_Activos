<?php
require_once 'BDcon.php';
require_once 'Auth.php';
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Verificar parámetros
$table = $_GET['table'] ?? '';

// Validar tabla
$tablesQuery = "SHOW TABLES";
$tablesResult = $conn->query($tablesQuery);
$validTables = [];
while ($row = $tablesResult->fetch_array()) {
    $validTables[] = $row[0];
}

if (!in_array($table, $validTables)) {
    die('Tabla no válida');
}

// Consulta especial para la tabla usuarios con relaciones
if ($table == 'usuarios') {
    $query = "SELECT 
                u.Id,
                u.nombre,
                u.cedula,
                u.cargo,
                GROUP_CONCAT(DISTINCT ca.cuenta SEPARATOR '; ') AS cuentas_asociadas,
                GROUP_CONCAT(DISTINCT ca.contracorreo SEPARATOR '; ') AS contrasenas_correo,
                GROUP_CONCAT(DISTINCT ca.links_pc SEPARATOR '; ') AS links_pc,
                GROUP_CONCAT(DISTINCT tl.tipo_licencia SEPARATOR '; ') AS licencias,
                GROUP_CONCAT(DISTINCT ul.fecha_asignacion SEPARATOR '; ') AS fechas_asignacion_licencias,
                GROUP_CONCAT(DISTINCT CONCAT(a.tipo, ': ', a.name, ' (S/N: ', a.numero_serie, ', Estado: ', a.status, ', Ubicación: ', a.ubicacion, ')') SEPARATOR ' | ') AS activos_asignados,
                u.fecha_creacion,
                u.fecha_actualizacion
              FROM usuarios u
              LEFT JOIN cuentas_asociadas ca ON u.Id = ca.usuario_id
              LEFT JOIN usuario_licencias ul ON u.Id = ul.id_usuario
              LEFT JOIN tipos_licencia tl ON ul.id_licencia = tl.id_licencia
              LEFT JOIN activos a ON u.nombre = a.asignado_a
              GROUP BY u.Id
              ORDER BY u.Id";
} else {
    // Consulta normal para otras tablas
    $query = "SELECT * FROM $table";
}

// Instancia de Spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Consulta para obtener datos
$result = $conn->query($query);

// Obtencion de campos
$fields = $result->fetch_fields();
$columnLetters = range('A', 'Z');
$headerColumns = array_slice($columnLetters, 0, count($fields));

// Estilo para los encabezados
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF'],
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '4472C4'], // Azul corporativo
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000'],
        ],
    ],
];

// Estilo para las celdas de datos
$dataStyle = [
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_LEFT,
        'vertical' => Alignment::VERTICAL_CENTER,
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000'],
        ],
    ],
];

// Escribir encabezados con estilo
foreach ($headerColumns as $index => $column) {
    $fieldName = $fields[$index]->name;
    $displayName = ucfirst(str_replace('_', ' ', $fieldName));
    $sheet->setCellValue($column.'1', $displayName);
    $sheet->getStyle($column.'1')->applyFromArray($headerStyle);
    // Autoajustar el ancho de las columnas
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

// Escribir datos con estilo
$rowNumber = 2;
$result = $conn->query($query); // Re-ejecutar la consulta
while ($row = $result->fetch_assoc()) {
    foreach ($headerColumns as $index => $column) {
        $fieldName = $fields[$index]->name;
        $value = $row[$fieldName] ?? null;
        $displayValue = ($value === null || $value === '') ? 'N/A' : $value;
        
        // Formatear fechas
        if (strtotime($displayValue) !== false && preg_match('/^\d{4}-\d{2}-\d{2}/', $displayValue) && $displayValue !== 'N/A') {
            $displayValue = date('d/m/Y', strtotime($displayValue));
        }
        
        $sheet->setCellValue($column.$rowNumber, $displayValue);
        $sheet->getStyle($column.$rowNumber)->applyFromArray($dataStyle);
        
        // Formato condicional para celdas N/A
        if ($displayValue === 'N/A') {
            $sheet->getStyle($column.$rowNumber)
                  ->getFont()
                  ->getColor()
                  ->setARGB(Color::COLOR_RED);
        }
    }
    $rowNumber++;
}

// Alternar colores de filas para mejor legibilidad
$highestRow = $sheet->getHighestRow();
for ($row = 2; $row <= $highestRow; $row++) {
    $fillColor = $row % 2 == 0 ? 'FFFFFF' : 'E6E6E6'; // Blanco y gris claro alternado
    foreach ($headerColumns as $column) {
        $sheet->getStyle($column.$row)
              ->getFill()
              ->setFillType(Fill::FILL_SOLID)
              ->getStartColor()
              ->setARGB($fillColor);
    }
}

// Congelar la fila de encabezados para navegación
$sheet->freezePane('A2');

// Nombre del archivo según la tabla
$fileName = ($table == 'usuarios') ? 'informacion_correos_completa' : $table;
$fileName .= '_export_' . date('Y-m-d') . '.xlsx';

// Configurar headers para descarga
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $fileName . '"');
header('Cache-Control: max-age=0');

// Crear writer y enviar al output
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;