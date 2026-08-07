<?php
require_once 'includes/BDcon.php';
require_once 'includes/Auth.php';
$auth = new Auth($conn);
$auth->redirectIfNotLoggedIn();

// Verificar si es invitado
$isGuest = (htmlspecialchars($auth->getUsername()) == 'invitado');
$isAdmin = (htmlspecialchars($auth->getUsername()) == 'admin1');
$isNormalAdmin = (htmlspecialchars($auth->getUsername()) == 'admin');
//envia al index si es invitado o admin normal
if (($isGuest || $isNormalAdmin)&& !$isAdmin) {
    header('Location: index.php');
    exit;
}

// Obtener estadísticas
$stats = [];

// Activos
$query = "SELECT status, COUNT(*) as count FROM activos GROUP BY status";
$result = $conn->query($query);
$stats['activos'] = ['total' => 0, 'status' => []];
while ($row = $result->fetch_assoc()) {
    $stats['activos']['status'][$row['status']] = $row['count'];
    $stats['activos']['total'] += $row['count'];
}

// Tabletas
$query = "SELECT estado, COUNT(*) as count FROM tabletas GROUP BY estado";
$result = $conn->query($query);
$stats['tabletas'] = ['total' => 0, 'estado' => []];
while ($row = $result->fetch_assoc()) {
    $stats['tabletas']['estado'][$row['estado']] = $row['count'];
    $stats['tabletas']['total'] += $row['count'];
}

// Usuarios y cuentas (actualizado para el nuevo sistema)
$query = "SELECT COUNT(*) as total FROM usuarios";
$result = $conn->query($query);
$stats['usuarios'] = $result->fetch_assoc()['total'];

// Obtencion de estadísticas de cuentas activas (excluyendo cuentas con valor 'N/A' o vacías)
$query = "SELECT COUNT(*) as total FROM cuentas_asociadas WHERE cuenta != 'N/A' AND cuenta != '' AND contracorreo != 'N/A' AND contracorreo != ''";
$result = $conn->query($query);
$stats['cuentas'] = $result->fetch_assoc()['total'];

// Obtencion de estadísticas de dispositivos asignados
$query = "SELECT 
            COUNT(CASE WHEN tipo = 'Celular' AND asignado_a != 'Sin Asignar' THEN 1 END) as celulares_asignados,
            COUNT(CASE WHEN tipo IN ('Laptop', 'Desktop') AND asignado_a != 'Sin Asignar' THEN 1 END) as pcs_asignadas,
            COUNT(CASE WHEN tipo = 'Celular' AND asignado_a = 'Sin Asignar' THEN 1 END) as celulares_sin_asignar,
            COUNT(CASE WHEN tipo IN ('Laptop', 'Desktop') AND asignado_a = 'Sin Asignar' THEN 1 END) as pcs_sin_asignar
          FROM activos";
$result = $conn->query($query);
$stats['dispositivos'] = $result->fetch_assoc();

// Obtencion de  distribución de licencias por tipo
$query = "SELECT 
            tl.tipo_licencia,
            COUNT(ul.id_licencia) as cantidad
          FROM tipos_licencia tl
          LEFT JOIN usuario_licencias ul ON tl.id_licencia = ul.id_licencia
          GROUP BY tl.tipo_licencia
          ORDER BY cantidad DESC";
$result = $conn->query($query);
$stats['licencias'] = [];
while ($row = $result->fetch_assoc()) {
    $stats['licencias'][$row['tipo_licencia']] = $row['cantidad'];
} 

// Últimos activos agregados
$query = "SELECT id, tipo, name, marca, modelo, status FROM activos ORDER BY fecha_creacion DESC LIMIT 5";
$ultimos_activos = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// Últimas tabletas agregadas
$query = "SELECT id, marca, modelo, estado FROM tabletas ORDER BY fecha_creacion DESC LIMIT 5";
$ultimas_tabletas = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// Últimos usuarios agregados
$query = "SELECT Id, nombre, cargo FROM usuarios ORDER BY fecha_creacion DESC LIMIT 10";
$ultimos_usuarios = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gestor de Activos</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="./assets/images/Logo.png">
    <!-- Chart.js para los gráficos -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .chart-actions {
            display: flex;
            gap: 8px;
            margin-top: 5px;
        }
        
        .chart-btn {
            padding: 4px 8px;
            border: 1px solid #ddd;
            font-family: 'Inter', system-ui, sans-serif !important;
            background: #f8f9fc;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }

        .chart-btn:hover {
            background: #e9ecef;
        }
        
        .chart-btn.active {
            background: #4e73df;
            color: white;
            border-color: #4e73df;
        }
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        /* ESTILOS PARA IMPRESIÓN */
        .print-controls {
            margin: 20px 0;
            text-align: right;
        }
        
        .print-btn {
            background: #4e73df;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .print-btn:hover {
            background: #2e59d9;
        }
        
        /* Estilos para impresión */
        @media print {
            /* ocultar estos elementos para la impresion con display none*/
            .print-controls,
            .header,
            .footer-section,
            .stat-link,
            .chart-actions,
            .chart-btn,
            .fa-arrow-right,
            .alert-content,
            .nav-list {
                display: none !important;
            }
            
            /* Ajustes generales de impresión */
            body {
                background: white !important;
                color: black !important;
                font-size: 12pt;
            }
            
            .main-container {
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .chart-grid{
                margin-top: 100px !important;
            }
            
            /* Mejora de tarjetas en impresión */
            .stats-grid,
            .recent-grid,
            .charts-grid,
            .charts-grid-nogrid {
                display: block !important;
                page-break-inside: avoid;
            }
            .chart-card{
                text-align: center !important;
            }
            
            .stat-card,
            .recent-card,
            .chart-card {
                border: 1px solid #ddd !important;
                margin-bottom: 20px !important;
                page-break-inside: avoid;
                background: white !important;
                box-shadow: none !important;
            }
            
            /* Asegurar que los gráficos se impriman correctamente */
            .chart-container {
                height: 300px !important;
                page-break-inside: avoid;
            }
            
            /* Mejorar tablas para impresión */
            .gen-table table {
                width: 100% !important;
                border-collapse: collapse !important;
            }
            
            .gen-table th,
            .gen-table td {
                border: 1px solid #ddd !important;
                padding: 8px !important;
                background: white !important;
                color: black !important;
            }
            
            /* Ajustar badges para impresión */
            .status-badge {
                border: 1px solid #5a5a5aff !important;
                color: black !important;
                background: white !important;
                padding: 2px 6px !important;
            }
            
            /* Evitar saltos de página indeseados */
            h1, h2, h3{
                page-break-after: avoid;
            }
            
            /* Ajustar márgenes de impresión */
            @page {
                margin: 1cm;
            }
            /* Encabezado de impresión */
            .main-container::before {
                content: "Reporte de Dashboard";
                display: block;
                text-align: center;
                font-size: 16pt;
                font-weight: bold;
                margin-bottom: 20px;
                border-bottom: 2px solid #000;
                padding-bottom: 10px;
            }
        }
    </style>
</head>
<body>
<?php include 'includes/header.php'; ?>

<div class="main-container">
    <h1><i class="fas fa-tachometer-alt"></i>Panel de Control</h1>

    <!-- BOTÓN DE IMPRESIÓN -->
    <div class="print-controls">
        <button class="print-btn" onclick="window.print()">
            <i class="fas fa-print"></i> Imprimir Reporte
        </button>
    </div>
    <!-- Sección de Estadísticas -->
    <div class="stats-grid">
        <!-- Tarjeta de Activos -->
        <div class="stat-card">
            <div class="stat-header">
                <h3><i class="fas fa-desktop"></i> Activos</h3>
                <span class="stat-total"><?= $stats['activos']['total'] ?></span>
            </div>
            <div class="stat-details">
                <?php foreach ($stats['activos']['status'] as $status => $count): ?>
                    <div class="stat-item">
                        <span class="status-badge <?= strtolower(str_replace(' ', '-', $status)) ?>"><?= $status ?></span>
                        <span class="stat-count"><?= $count ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <a href="activos.php" class="stat-link">Ver todos los activos <i class="fas fa-arrow-right"></i></a>
        </div>
        
        <!-- Tarjeta de Tabletas -->
        <div class="stat-card">
            <div class="stat-header">
                <h3><i class="fas fa-tablet-alt"></i> Tabletas</h3>
                <span class="stat-total"><?= $stats['tabletas']['total'] ?></span>
            </div>
            <div class="stat-details">
                <?php foreach ($stats['tabletas']['estado'] as $estado => $count): ?>
                    <div class="stat-item">
                        <span class="status-badge <?= strtolower(str_replace(' ', '-', $estado)) ?>"><?= $estado ?></span>
                        <span class="stat-count"><?= $count ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <a href="tablets.php" class="stat-link">Ver todas las tabletas <i class="fas fa-arrow-right"></i></a>
        </div>
        
        <!-- Tarjeta de Usuarios y Cuentas -->
        <div class="stat-card">
            <div class="stat-header">
                <h3><i class="fas fa-user-tie"></i> Usuarios & Cuentas</h3>
                <span class="stat-total"><?= $stats['usuarios'] ?> / <?= $stats['cuentas'] ?></span>
            </div>
            <div class="stat-details">
                <div class="stat-subsection">
                    <h4><i class="fas fa-users"></i> Usuarios</h4>
                    <div class="stat-item">
                        <span class="stat-label">Total</span>
                        <span class="stat-count"><?= $stats['usuarios'] ?></span>
                    </div>
                </div>
                <div class="stat-subsection">
                    <h4><i class="fas fa-envelope"></i> Cuentas</h4>
                    <div class="stat-item">
                        <span class="stat-label">Total</span>
                        <span class="stat-count"><?= $stats['cuentas'] ?></span>
                    </div>
                </div>
                <div class="stat-subsection">
                    <h4><i class="fas fa-mobile-alt"></i> Dispositivos</h4>
                    <div class="stat-item">
                        <span class="stat-label">Celulares asignados</span>
                        <span class="stat-count"><?= $stats['dispositivos']['celulares_asignados'] ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">PCs asignadas</span>
                        <span class="stat-count"><?= $stats['dispositivos']['pcs_asignadas'] ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Celulares sin asignar</span>
                        <span class="stat-count"><?= $stats['dispositivos']['celulares_sin_asignar'] ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">PCs sin asignar</span>
                        <span class="stat-count"><?= $stats['dispositivos']['pcs_sin_asignar'] ?></span>
                    </div>
                </div>
            </div>
            <a href="general.php" class="stat-link">Ver todos los usuarios <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
    
    <!-- Sección de Últimos Registros -->
    <div class="recent-grid">
        <!-- Últimos Activos -->
        <div class="recent-card">
            <div class="recent-header">
                <h3><i class="fas fa-clock"></i> Últimos Activos</h3>
            </div>
            <div class="gen-table">
                <table>
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Nombre</th>
                            <th>Marca/Modelo</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimos_activos as $activo): ?>
                        <tr>
                            <td><?= $activo['tipo'] ?></td>
                            <td><?= $activo['name'] ?></td>
                            <td><?= $activo['marca'] ?> <?= $activo['modelo'] ?></td>
                            <td><span class="status-badge <?= strtolower(str_replace(' ', '-', $activo['status'])) ?>"><?= $activo['status'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Últimas Tabletas -->
        <div class="recent-card">
            <div class="recent-header">
                <h3><i class="fas fa-clock"></i> Últimas Tabletas</h3>
            </div>
            <div class="gen-table">
                <table>
                    <thead>
                        <tr>
                            <th>Marca</th>
                            <th>Modelo</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimas_tabletas as $tableta): ?>
                        <tr>
                            <td><?= $tableta['marca'] ?></td>
                            <td><?= $tableta['modelo'] ?></td>
                            <td><span class="status-badge <?= strtolower(str_replace(' ', '-', $tableta['estado'])) ?>"><?= $tableta['estado'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Últimos Usuarios -->
        <div class="recent-card">
            <div class="recent-header">
                <h3><i class="fas fa-clock"></i> Últimos Usuarios</h3>
            </div>
            <div class="gen-table">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Cargo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimos_usuarios as $usuario): ?>
                        <tr>
                            <td><?= $usuario['nombre'] ?></td>
                            <td><?= $usuario['cargo'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Sección de Gráficos -->
    <div class="charts-grid">
        <!-- Gráfico 1: Distribución de Activos -->
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-chart-pie"></i> Distribución de Activos</h3>
            </div>
            <div class="chart-container">
                <canvas id="activosChart"></canvas>
            </div>
        </div>
        
        <!-- Gráfico 2: Dispositivos Asignados vs Sin Asignar -->
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-chart-bar"></i> Estado de Dispositivos</h3>
            </div>
            <div class="chart-container">
                <canvas id="dispositivosChart"></canvas>
            </div>
        </div>
        

    </div>

        <!-- GRÁFICO: Distribución de Licencias por Tipo (Barras Horizontales) -->
    <div class="charts-grid-nogrid">
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-key"></i> Distribución de Licencias</h3>
                <div class="chart-actions">
                    <button class="chart-btn active" data-chart="horizontal">Barras</button>
                    <button class="chart-btn" data-chart="polar">Polar</button>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="licenciasChart"></canvas>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// Función para generar colores únicos para las licencias
function generarColoresLicencias(cantidad) {
    const coloresBase = [
        '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', 
        '#858796', '#f8f9fc', '#5a5c69', '#2e59d9', '#17a673',
        '#2c9faf', '#dda20a', '#be2617', '#6c757d', '#3817a6',
        '#a61764', '#17a697', '#a67717', '#6b17a6', '#a61717'
    ];
    
    // Si necesitamos más colores de los base, generamos variaciones
    if (cantidad > coloresBase.length) {
        const coloresAdicionales = [];
        for (let i = coloresBase.length; i < cantidad; i++) {
            const hue = (i * 137.508) % 360; // Usar el ángulo dorado para distribuir colores
            coloresAdicionales.push(`hsl(${hue}, 70%, 65%)`);
        }
        return [...coloresBase, ...coloresAdicionales];
    }
    
    return coloresBase.slice(0, cantidad);
}

const estadoColores = {
    'activo': '#1cc88a',
    'inactivo': '#e74a3b',
    'pendiente': '#f6c23e',
    'bloqueado': '#36b9cc',
    'en-reparacion': '#858796',
    'en-mantenimiento': '#858796',
    'retirado': '#721c24',
    'Mtto-Pendiente': '#1b1e21',
    'suspendida': '#856404',
    'eliminada': '#721c24',
    'fuera-de-servicio': '#383d41',
    'extraviada': '#721c24',
    'pendiente-mantenimiento': '#664d03',
    'no-asignado': '#495057',
    'vencida': '#856404',
    'en-revision': '#0c5460',
    'asignado': '#1cc88a',
    'sin-asignar': '#e74a3b',
    'default': '#4e73df'
};

function getBackgroundColorForStatus(status) {
    const statusKey = status.toLowerCase().replace(/[\s_]/g, '-');
    return estadoColores[statusKey] || estadoColores['default'];
}

// Datos para gráfico de activos
const activosLabels = [<?php echo '"'.implode('","', array_keys($stats['activos']['status'])).'"'; ?>];
const activosData = {
    labels: activosLabels,
    datasets: [{
        data: [<?php echo implode(',', array_values($stats['activos']['status'])); ?>],
        backgroundColor: activosLabels.map(label => getBackgroundColorForStatus(label)),
        hoverBackgroundColor: activosLabels.map(label => {
            const color = getBackgroundColorForStatus(label);
            const hoverShades = {
                '#1cc88a': '#17a673',
                '#e74a3b': '#be2617',
                '#f6c23e': '#dda20a',
                '#36b9cc': '#2c9faf',
                '#858796': '#6c757d',
                '#721c24': '#58151c',
                '#1b1e21': '#121416',
                '#856404': '#6a5103',
                '#383d41': '#2c3034',
                '#664d03': '#4d3a02',
                '#495057': '#3a4046',
                '#0c5460': '#0a424b',
                '#4e73df': '#2e59d9'
            };
            return hoverShades[color] || '#2e59d9';
        }),
        hoverBorderColor: "rgba(234, 236, 244, 1)"
    }]
};

// Datos para gráfico de dispositivos
const dispositivosLabels = ['Celulares', 'Computadoras'];
const dispositivosData = {
    labels: dispositivosLabels,
    datasets: [
        {
            label: 'Asignados',
            data: [
                <?= $stats['dispositivos']['celulares_asignados'] ?>,
                <?= $stats['dispositivos']['pcs_asignadas'] ?>
            ],
            backgroundColor: '#1cc88a',
            borderColor: '#1cc88a',
            borderWidth: 1
        },
        {
            label: 'Sin Asignar',
            data: [
                <?= $stats['dispositivos']['celulares_sin_asignar'] ?>,
                <?= $stats['dispositivos']['pcs_sin_asignar'] ?>
            ],
            backgroundColor: '#e74a3b',
            borderColor: '#e74a3b',
            borderWidth: 1
        }
    ]
};

// manejo de grafico de barras horizontales y polar para licencias
const licenciasLabels = [<?php echo '"'.implode('","', array_keys($stats['licencias'])).'"'; ?>];
const licenciasData = [<?php echo implode(',', array_values($stats['licencias'])); ?>];
const licenciasColores = generarColoresLicencias(licenciasLabels.length);

// Configuración para gráfico de barras horizontales
const licenciasBarData = {
    labels: licenciasLabels,
    datasets: [{
        label: 'Cantidad de Usuarios',
        data: licenciasData,
        backgroundColor: licenciasColores,
        borderColor: licenciasColores.map(color => {
            if (color.startsWith('hsl')) {
                return color.replace(')', ', 0.8)').replace('hsl', 'hsla');
            }
            return color.replace('rgb', 'rgba').replace(')', ', 0.8)');
        }),
        borderWidth: 1,
        borderRadius: 4,
        borderSkipped: false,
    }]
};

// Configuración para gráfico polar
const licenciasPolarData = {
    labels: licenciasLabels,
    datasets: [{
        data: licenciasData,
        backgroundColor: licenciasColores,
        hoverBackgroundColor: licenciasColores.map(color => {
            if (color.startsWith('hsl')) {
                return color.replace(/hsl\((\d+),\s*([\d.]+)%,\s*([\d.]+)%\)/, (match, h, s, l) => {
                    return `hsl(${h}, ${s}%, ${Math.max(0, l - 10)}%)`;
                });
            }
            return color.replace(/#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})/i, (match, r, g, b) => {
                const darken = (hex, amount) => Math.max(0, parseInt(hex, 16) - amount).toString(16).padStart(2, '0');
                return `#${darken(r, 20)}${darken(g, 20)}${darken(b, 20)}`;
            });
        }),
        hoverBorderColor: "rgba(234, 236, 244, 1)",
        borderWidth: 2,
        borderColor: '#fff'
    }]
};

const horizontalBarOptions = {
    indexAxis: 'y',
    maintainAspectRatio: false,
    responsive: true,
    plugins: {
        legend: {
            display: false
        },
        tooltip: {
            callbacks: {
                label: function(context) {
                    return `Usuarios: ${context.raw}`;
                }
            }
        }
    },
    scales: {
        x: {
            beginAtZero: true,
            ticks: {
                precision: 0,
                stepSize: 1
            },
            grid: {
                display: true,
                drawBorder: false
            },
            title: {
                display: true,
                text: 'Cantidad de Usuarios'
            }
        },
        y: {
            grid: {
                display: false
            },
            ticks: {
                autoSkip: false, // Esto evita que se omitan etiquetas
                font: {
                    size: 11 // Tamaño de fuente más pequeño para que quepan todos los nombres
                }
            }
        }
    }
};
const polarAreaOptions = {
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                boxWidth: 12,
                padding: 10, 
                font: {
                    size: 10 
                },
                generateLabels: function(chart) {
                    // Etiquetas personalizadas para mostrar mejor los nombres largos
                    const data = chart.data;
                    if (data.labels.length && data.datasets.length) {
                        return data.labels.map(function(label, i) {
                            const value = data.datasets[0].data[i];
                            // Acortar etiquetas muy largas
                            const shortLabel = label.length > 20 ? label.substring(0, 17) + '...' : label;
                            return {
                                text: `${shortLabel} (${value})`,
                                fillStyle: data.datasets[0].backgroundColor[i],
                                hidden: isNaN(data.datasets[0].data[i]) || chart.getDatasetMeta(0).data[i].hidden,
                                index: i
                            };
                        });
                    }
                    return [];
                }
            }
        }
    },
    scales: {
        r: {
            ticks: {
                display: false,
                stepSize: 1
            }
        }
    }
};

// Variable global para la instancia del gráfico
let licenciasChartInstance = null;

// Función para cambiar entre tipos de gráfico
function cambiarTipoGrafico(tipo) {
    if (licenciasChartInstance) {
        licenciasChartInstance.destroy();
    }
    
    const ctx = document.getElementById('licenciasChart').getContext('2d');
    
    if (tipo === 'horizontal') {
        licenciasChartInstance = new Chart(ctx, {
            type: 'bar',
            data: licenciasBarData,
            options: horizontalBarOptions
        });
    } else if (tipo === 'polar') {
        licenciasChartInstance = new Chart(ctx, {
            type: 'polarArea',
            data: licenciasPolarData,
            options: polarAreaOptions
        });
    }
    
    // Actualizar botones activos
    document.querySelectorAll('.chart-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.querySelector(`.chart-btn[data-chart="${tipo}"]`).classList.add('active');
}

// Inicializar gráficos al cargar DOM
document.addEventListener('DOMContentLoaded', function() {
    // Gráfico de dona (activos)
    const ctx1 = document.getElementById('activosChart').getContext('2d');
    new Chart(ctx1, {
        type: 'doughnut',
        data: activosData,
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        padding: 20
                    }
                }
            },
            cutout: '70%'
        }
    });

    // Gráfico de barras (dispositivos)
    const ctx2 = document.getElementById('dispositivosChart').getContext('2d');
    new Chart(ctx2, {
        type: 'bar',
        data: dispositivosData,
        options: {
            maintainAspectRatio: false,
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        stepSize: 1
                    },
                    grid: {
                        display: true,
                        drawBorder: false
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        padding: 20,
                        usePointStyle: true
                    }
                }
            },
            barPercentage: 0.6,
            categoryPercentage: 0.8
        }
    });

    // Inicializar gráfico de licencias (por defecto barras horizontales)
    cambiarTipoGrafico('horizontal');
    
    // Agregar event listeners a los botones de cambio
    document.querySelectorAll('.chart-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            cambiarTipoGrafico(this.dataset.chart);
        });
    });
});
</script>

</body>
</html>