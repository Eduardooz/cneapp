<?php
require_once 'config.php';


// ============================================
// GENERAR EXCEL - VERSIÓN CSV (más confiable)
// ============================================
if(isset($_GET['exportar_excel'])) {
    // Configurar cabeceras
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="reporte_campana_' . date('Y-m-d_H-i-s') . '.csv"');
    header('Cache-Control: max-age=0');
    
    // Crear el archivo de salida
    $output = fopen('php://output', 'w');
    
    // Agregar BOM para UTF-8 (soluciona problemas de caracteres especiales)
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Encabezados
    fputcsv($output, [
        'CÉDULA',
        'TELÉFONO', 
        'EMAIL',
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
        'PERSONA DISCAPACIDAD',
        'FECHA NACIMIENTO',
        '¿QUÉ MEJORAS NECESITA PEDERNALES?',
        '¿CONOCE A ROSSY PUERTAS?',
        '¿APOYARÍA A ROSSY PUERTAS?'
    ]);
    
    // Obtener datos
    $stmt = $pdo->query("SELECT * FROM data_cne ORDER BY nombres");
    $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Escribir datos
    foreach($datos as $row) {
        fputcsv($output, [
            $row['cedula'] ?? '',
            $row['telefono'] ?? '',
            $row['email'] ?? '',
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
            $row['fecha_nacimiento'] ?? '',
            $row['necesidades_Pedernales'] ?? '',
            $row['conoceCandidata'] ?? '',
            $row['apoyoCandidata'] ?? ''
        ]);
    }
    
    fclose($output);
    exit;
}

// ... el resto de tu código sigue igual ...

// Configurar cabeceras para API
if(isset($_GET['api'])) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST');
}

// ... el resto de tu código PHP sigue igual ...
// Configurar cabeceras para API
if(isset($_GET['api'])) {
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST');
}

// Función para responder JSON
function responder($datos, $exito = true) {
    echo json_encode(['success' => $exito, 'data' => $datos]);
    exit;
}

// ============================================
// API ENDPOINTS
// ============================================
if(isset($_GET['api'])) {
    $accion = $_GET['accion'] ?? '';
    
    // Obtener opciones para filtros
    if($accion == 'opciones') {
        $tipo = $_GET['tipo'] ?? '';
        $campo = match($tipo) {
            'provincias' => 'nom_provincia',
            'cantones' => 'nom_canton',
            'parroquias' => 'nom_parroquia',
            'juntas' => 'num_junta',
            default => null
        };
        
        if($campo) {
            $stmt = $pdo->query("SELECT DISTINCT $campo FROM data_cne WHERE $campo IS NOT NULL AND $campo != '' ORDER BY $campo");
            $resultado = $stmt->fetchAll(PDO::FETCH_COLUMN);
            responder($resultado);
        }
        responder([]);
    }
    
    // ============================================
    // LISTA POR JUNTA
    // ============================================
    if($accion == 'lista_por_junta') {
        $junta = $_GET['junta'] ?? '';
        
        if(empty($junta)) {
            responder(['error' => 'No se especificó la junta'], false);
            exit;
        }
        
        try {
            // Verificar si hay datos
            $check = $pdo->prepare("SELECT COUNT(*) FROM data_cne WHERE num_junta = ?");
            $check->execute([$junta]);
            $total = $check->fetchColumn();
            
            if($total == 0) {
                responder(['mensaje' => 'No hay miembros en esta junta', 'total' => 0, 'personas' => []], true);
                exit;
            }
            
            // Obtener los datos
            $stmt = $pdo->prepare("SELECT cedula, nombres, telefono, genero, edad, 
                                          necesidades_Pedernales, conoceCandidata, apoyoCandidata,
                                          nom_provincia, nom_canton, nom_parroquia, num_junta
                                   FROM data_cne 
                                   WHERE num_junta = ? 
                                   ORDER BY nombres ASC");
            $stmt->execute([$junta]);
            $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            responder([
                'junta' => $junta,
                'total' => $total,
                'personas' => $resultado
            ], true);
        } catch (PDOException $e) {
            responder(['error' => 'Error en la consulta: ' . $e->getMessage()], false);
        }
    }
    
    // Obtener primer registro
    if($accion == 'primer_registro') {
        $provincia = $_GET['provincia'] ?? '';
        $canton = $_GET['canton'] ?? '';
        $parroquia = $_GET['parroquia'] ?? '';
        $junta = $_GET['junta'] ?? '';
        
        $sql = "SELECT * FROM data_cne WHERE 1=1";
        $params = [];
        
        if(!empty($provincia)) {
            $sql .= " AND nom_provincia = ?";
            $params[] = $provincia;
        }
        if(!empty($canton)) {
            $sql .= " AND nom_canton = ?";
            $params[] = $canton;
        }
        if(!empty($parroquia)) {
            $sql .= " AND nom_parroquia = ?";
            $params[] = $parroquia;
        }
        if(!empty($junta)) {
            $sql .= " AND num_junta = ?";
            $params[] = $junta;
        }
        
        $sql .= " LIMIT 1";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);
        responder($registro);
    }
    
    // Buscar por cédula
    if($accion == 'buscar_cedula') {
        $cedula = $_GET['cedula'] ?? '';
        if(empty($cedula)) {
            responder(null, false);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT * FROM data_cne WHERE cedula = ?");
        $stmt->execute([$cedula]);
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);
        responder($registro);
    }
    
    // Obtener siguiente registro
    if($accion == 'siguiente') {
        $cedula_actual = $_GET['cedula_actual'] ?? '';
        $provincia = $_GET['provincia'] ?? '';
        $canton = $_GET['canton'] ?? '';
        $parroquia = $_GET['parroquia'] ?? '';
        $junta = $_GET['junta'] ?? '';
        
        $sql = "SELECT * FROM data_cne WHERE cedula > ?";
        $params = [$cedula_actual];
        
        if(!empty($provincia)) {
            $sql .= " AND nom_provincia = ?";
            $params[] = $provincia;
        }
        if(!empty($canton)) {
            $sql .= " AND nom_canton = ?";
            $params[] = $canton;
        }
        if(!empty($parroquia)) {
            $sql .= " AND nom_parroquia = ?";
            $params[] = $parroquia;
        }
        if(!empty($junta)) {
            $sql .= " AND num_junta = ?";
            $params[] = $junta;
        }
        
        $sql .= " ORDER BY cedula ASC LIMIT 1";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);
        responder($registro);
    }
    
    // Obtener todos los registros
    if($accion == 'todos') {
        $stmt = $pdo->query("SELECT * FROM data_cne ORDER BY nombres");
        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
        responder($registros);
    }
    
    // ============================================
    // ACTUALIZAR DATOS - AGREGADO
    // ============================================
    if($accion == 'actualizar_campania' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $cedula = $data['cedula'] ?? '';
        $telefono = $data['telefono'] ?? '';
        $mejoras = $data['mejorasPedernales'] ?? '';
        $conoce = $data['conoceRossy'] ?? '';
        $apoya = $data['apoyoRossy'] ?? '';
        
        if(empty($cedula)) {
            responder(['mensaje' => 'Cédula no proporcionada'], false);
            exit;
        }
        
        try {
            // Actualizar los campos
            $stmt = $pdo->prepare("UPDATE data_cne SET 
                                    telefono = ?,
                                    necesidades_Pedernales = ?,
                                    conoceCandidata = ?,
                                    apoyoCandidata = ?
                                    WHERE cedula = ?");
            
            $exito = $stmt->execute([$telefono, $mejoras, $conoce, $apoya, $cedula]);
            
            if($exito) {
                // Obtener el registro actualizado
                $stmt = $pdo->prepare("SELECT * FROM data_cne WHERE cedula = ?");
                $stmt->execute([$cedula]);
                $registro_actualizado = $stmt->fetch(PDO::FETCH_ASSOC);
                
                responder([
                    'mensaje' => 'Datos actualizados correctamente',
                    'registro' => $registro_actualizado
                ], true);
            } else {
                responder(['mensaje' => 'Error al actualizar los datos'], false);
            }
        } catch (PDOException $e) {
            responder(['mensaje' => 'Error: ' . $e->getMessage()], false);
        }
    }
    
    exit;
}

// ============================================
// HTML - Cargar datos iniciales
// ============================================
$provincias = $pdo->query("SELECT DISTINCT nom_provincia FROM data_cne WHERE nom_provincia IS NOT NULL AND nom_provincia != '' ORDER BY nom_provincia")->fetchAll(PDO::FETCH_COLUMN);
$cantones = $pdo->query("SELECT DISTINCT nom_canton FROM data_cne WHERE nom_canton IS NOT NULL AND nom_canton != '' ORDER BY nom_canton")->fetchAll(PDO::FETCH_COLUMN);
$parroquias = $pdo->query("SELECT DISTINCT nom_parroquia FROM data_cne WHERE nom_parroquia IS NOT NULL AND nom_parroquia != '' ORDER BY nom_parroquia")->fetchAll(PDO::FETCH_COLUMN);
$juntas = $pdo->query("SELECT DISTINCT num_junta FROM data_cne WHERE num_junta IS NOT NULL AND num_junta != '' ORDER BY num_junta")->fetchAll(PDO::FETCH_COLUMN);

$primer_registro = $pdo->query("SELECT * FROM data_cne LIMIT 1")->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Memoria de Campaña - Pedernales</title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 MEMORIA DE CAMPAÑA</h1>
            <p class="subtitle">Sistema de Gestión de Datos - CNE</p>
        </div>

        <div class="toolbar">
            <div class="search-group">
                <label>🔍 Buscar por Cédula:</label>
                <div style="display: flex; gap: 10px;">
                    <input type="text" id="buscarCedula" placeholder="Ingrese cédula..." class="input-search" style="flex: 1;">
                    <button id="buscarBtn" class="btn btn-secondary">Buscar</button>
                </div>
            </div>

            <div class="filtros-row" style="display: flex; gap: 15px; flex-wrap: wrap; margin-top: 15px;">
                <div class="select-group" style="flex: 1;">
                    <label>📌 Filtrar por Provincia:</label>
                    <select id="filtroProvincia" class="select-filtro">
                        <option value="">Todas las provincias</option>
                        <?php foreach($provincias as $prov): ?>
                            <option value="<?php echo htmlspecialchars($prov); ?>"><?php echo htmlspecialchars($prov); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="select-group" style="flex: 1;">
                    <label>🏛️ Filtrar por Cantón:</label>
                    <select id="filtroCanton" class="select-filtro">
                        <option value="">Todos los cantones</option>
                        <?php foreach($cantones as $cant): ?>
                            <option value="<?php echo htmlspecialchars($cant); ?>"><?php echo htmlspecialchars($cant); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="select-group" style="flex: 1;">
                    <label>⛪ Filtrar por Parroquia:</label>
                    <select id="filtroParroquia" class="select-filtro">
                        <option value="">Todas las parroquias</option>
                        <?php foreach($parroquias as $parr): ?>
                            <option value="<?php echo htmlspecialchars($parr); ?>"><?php echo htmlspecialchars($parr); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="select-group" style="flex: 1;">
                    <label>📋 Filtrar por Junta:</label>
                    <select id="filtroJunta" class="select-filtro">
                        <option value="">Todas las juntas</option>
                        <?php foreach($juntas as $junt): ?>
                            <option value="<?php echo htmlspecialchars($junt); ?>"><?php echo htmlspecialchars($junt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="nav-group" style="display: flex; gap: 10px; align-items: flex-end;">
                    <button id="aplicarFiltrosBtn" class="btn btn-primary">🔍 Aplicar Filtros</button>
                    <button id="limpiarFiltrosBtn" class="btn btn-secondary">🗑️ Limpiar Filtros</button>
                    <button id="verListaJuntaBtn" class="btn btn-info">📋 Ver Lista de Junta</button>
                </div>


               <a href="export_excel.php" class="btn btn-success">📊 Generar Excel</a>
            </div>

            <div class="nav-buttons" style="display: flex; gap: 10px; margin-top: 15px;">
                <button id="siguienteBtn" class="btn btn-success">⏩ Siguiente Registro</button>
                <button id="verProgresoBtn" class="btn btn-info">📈 Ver Progreso</button>
            </div>
        </div>

        <div class="form-container">
            <form id="registroForm">
                <div class="form-row">
                    <div class="form-group">
                        <label>🆔 CÉDULA:</label>
                        <input type="text" id="cedula" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>📱 TELÉFONO:</label>
                        <input type="text" id="telefono" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>📧 EMAIL:</label>
                        <input type="text" id="email" class="form-control" readonly>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>👤 NOMBRES Y APELLIDOS:</label>
                        <input type="text" id="nombres" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>⚥ GÉNERO:</label>
                        <input type="text" id="genero" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>📅 EDAD:</label>
                        <input type="text" id="edad" class="form-control" readonly>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>💬 ¿Qué mejoras necesita Pedernales?:</label>
                        <input type="text" id="mejorasPedernales" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>💬 ¿Conoce a Rossy Puertas?:</label>
                        <input type="text" id="conoceRossy" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>💬 ¿Apoyaría a Rossy Puertas?:</label>
                        <input type="text" id="apoyoRossy" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>🏘️ PROVINCIA:</label>
                        <input type="text" id="provincia" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>🏛️ CANTÓN:</label>
                        <input type="text" id="canton" class="form-control" readonly>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>⛪ PARROQUIA:</label>
                        <input type="text" id="parroquia" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>📍 ZONA:</label>
                        <input type="text" id="zona" class="form-control" readonly>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>🏘️ RECINTO:</label>
                        <input type="text" id="recinto" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>📋 NÚMERO JUNTA:</label>
                        <input type="text" id="numJunta" class="form-control" readonly>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>✅ MRVR:</label>
                        <input type="text" id="mrvr" class="form-control" readonly>
                    </div>
                    <div class="form-group">
                        <label>♿ PERSONA DISCAPACIDAD:</label>
                        <input type="text" id="discapacidad" class="form-control" readonly>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>📅 FECHA NACIMIENTO:</label>
                        <input type="text" id="fechaNacimiento" class="form-control" readonly>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" id="actualizarBtn" class="btn btn-success">💾 Actualizar Datos</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Lista de Junta -->
    <div id="listaJuntaModal" class="modal">
        <div class="modal-content modal-large">
            <span class="close-lista">&times;</span>
            <h2>📋 Lista de Miembros de la Junta <span id="nombreJuntaModal"></span></h2>
            <div id="listaJuntaInfo" style="max-height: 500px; overflow-y: auto; padding: 10px;"></div>
        </div>
    </div>

    <!-- Modal Progreso -->
    <div id="progresoModal" class="modal">
        <div class="modal-content modal-large">
            <span class="close-progreso">&times;</span>
            <h2>📊 Progreso de la Campaña</h2>
            <div id="progresoInfo"></div>
        </div>
    </div>

    <script>
        window.primerRegistro = <?php echo json_encode($primer_registro); ?>;
    </script>
    <script src="app.js"></script>
</body>
</html>