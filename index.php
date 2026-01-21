<?php
// --- BLOQUE 1: LÓGICA DE RESOLUCIÓN (AJAX) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    
    $resultHTML = '';
    $debugLog = [];

    try {
        $data = json_decode($_POST['jsonData'], true);
        $targetClass = $_POST['targetClass'];
        
        if (empty($data)) throw new Exception("No hay datos para procesar.");

        $attributes = array_keys($data[0]);
        $attributes = array_diff($attributes, [$targetClass]);

        // --- Funciones Auxiliares ---
        function getUniqueValues($data, $col) { return array_unique(array_column($data, $col)); }

        // --- LÓGICA DE BONDAD POR ACIERTOS (ACCURACY) ---
        function calculateBondadAccuracy($data, $attr, $targetClass) {
            $totalRows = count($data);
            $values = getUniqueValues($data, $attr);
            
            $totalCorrect = 0;
            $explanationParts = [];

            foreach ($values as $val) {
                // Subconjunto
                $subset = array_filter($data, function($row) use ($attr, $val) { 
                    return $row[$attr] == $val; 
                });

                if (empty($subset)) continue;

                // Contar clases
                $counts = array_count_values(array_column($subset, $targetClass));
                
                // Mayoritaria = Aciertos
                $correctInSubset = max($counts);
                
                $totalCorrect += $correctInSubset;
                $explanationParts[] = $correctInSubset;
            }

            $bondad = ($totalRows > 0) ? ($totalCorrect / $totalRows) : 0;
            $mathString = "(" . implode(" + ", $explanationParts) . ")/$totalRows = <strong>" . number_format($bondad, 4) . "</strong>";

            return [
                'gain' => $bondad,
                'explanation' => $mathString
            ];
        }

        // --- CONSTRUCCIÓN DEL ÁRBOL ---
        function buildTree($data, $attributes, $targetClass, $path = "Inicio") {
            global $debugLog;
            $uniqueClasses = getUniqueValues($data, $targetClass);
            
            if (count($uniqueClasses) === 1) return reset($uniqueClasses);
            
            if (empty($attributes)) {
                $counts = array_count_values(array_column($data, $targetClass));
                arsort($counts);
                return key($counts);
            }

            $bestGain = -1;
            $bestAttr = null;
            $stepCandidates = [];

            foreach ($attributes as $attr) {
                $result = calculateBondadAccuracy($data, $attr, $targetClass);
                $gain = $result['gain'];

                $stepCandidates[] = [
                    'attr' => $attr, 
                    'gain' => $gain, 
                    'explanation' => $result['explanation'],
                    'is_winner' => false
                ];

                if ($gain > $bestGain) { 
                    $bestGain = $gain; 
                    $bestAttr = $attr; 
                }
            }

            foreach ($stepCandidates as &$candidate) {
                if ($candidate['attr'] === $bestAttr) $candidate['is_winner'] = true;
            }
            unset($candidate);

            if (!empty($stepCandidates)) {
                $debugLog[] = [
                    'path' => $path,
                    'info_extra' => count($data) . " instancias en este nodo", 
                    'candidates' => $stepCandidates
                ];
            }

            $tree = ['attribute' => $bestAttr, 'branches' => []];
            $remainingAttrs = array_diff($attributes, [$bestAttr]);
            $values = getUniqueValues($data, $bestAttr);

            foreach ($values as $val) {
                $subset = array_filter($data, function($row) use ($bestAttr, $val) { return $row[$bestAttr] == $val; });
                
                if (empty($subset)) {
                    $counts = array_count_values(array_column($data, $targetClass));
                    arsort($counts);
                    $tree['branches'][$val] = key($counts);
                } else {
                    $newPath = ($path === "Inicio") ? "$bestAttr = $val" : "$path ➔ $bestAttr = $val";
                    $tree['branches'][$val] = buildTree($subset, $remainingAttrs, $targetClass, $newPath);
                }
            }
            return $tree;
        }

        // --- CAMBIO AQUÍ: Función recursiva actualizada ---
        function printTreeHTML($node, $targetName) {
            // Si es un nodo hoja (resultado final)
            if (!is_array($node)) { 
                // AQUI ESTÁ EL CAMBIO SOLICITADO: "Clase es Valor"
                echo "<span class='leaf-label'>➔ $targetName es $node</span>"; 
                return; 
            }
            
            echo "<ul>";
            foreach ($node['branches'] as $value => $child) {
                echo "<li>Si <strong>{$node['attribute']}</strong> es '{$value}' "; 
                // Pasamos el nombre de la clase recursivamente
                printTreeHTML($child, $targetName); 
                echo "</li>";
            }
            echo "</ul>";
        }

        $resultTree = buildTree($data, $attributes, $targetClass);

        // --- HTML DE RESPUESTA ---
        ob_start(); 
        ?>
        <div style="margin-bottom: 30px;">
            <h3>📊 Tablas de Bondad (Cálculo por Aciertos)</h3>
            <p style="font-size:0.9em; color:#666;">
                La bondad se calcula sumando los aciertos de la clase mayoritaria de cada subconjunto dividido por el total.
            </p>
            <?php foreach ($debugLog as $index => $step): ?>
                <div class="calculation-step">
                    <div class="step-title">
                        <strong>Paso <?php echo $index + 1; ?>:</strong> Nodo "<em><?php echo $step['path']; ?></em>"
                        <small>(<?php echo $step['info_extra']; ?>)</small>
                    </div>
                    <table class="calc-table">
                        <thead>
                            <tr>
                                <th>Atributo</th>
                                <th>Fórmula (Aciertos / Total)</th>
                                <th style="text-align:center;">Elección</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            usort($step['candidates'], function($a, $b) { return $b['gain'] <=> $a['gain']; });
                            foreach ($step['candidates'] as $cand): 
                                $rowClass = $cand['is_winner'] ? 'winner' : '';
                            ?>
                                <tr class="<?php echo $rowClass; ?>">
                                    <td><strong><?php echo $cand['attr']; ?></strong></td>
                                    <td style="font-family: monospace; font-size: 1.1em; color: #444;">
                                        <?php echo $cand['explanation']; ?>
                                    </td>
                                    <td style="text-align:center; font-size: 1.2em;">
                                        <?php echo $cand['is_winner'] ? '✅' : ''; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="border-top: 2px solid #ddd; padding-top: 20px;">
            <h3>🌳 Árbol de Decisión Resultante</h3>
            <div class="tree-display">
                <?php 
                    echo "<ul class='tree'><li><strong>Inicio</strong>"; 
                    // Llamada inicial pasando el nombre de la clase objetivo
                    printTreeHTML($resultTree, $targetClass); 
                    echo "</li></ul>"; 
                ?>
            </div>
        </div>
        <?php
        echo ob_get_clean();

    } catch (Exception $e) {
        echo "<div style='color:red; padding:20px; text-align:center;'>Error: " . $e->getMessage() . "</div>";
    }
    exit; 
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generador de Árboles de Decisión</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="main-wrapper">
    
    <div class="global-tools">
        <h1 class="app-title">🌲 Generador de Árboles de Decisión</h1>
        <div class="actions">
            <input type="file" id="fileInput" accept=".json" style="display: none;">
            <button type="button" id="btnImport" class="tool-btn">📂 Importar JSON</button>
            <button type="button" id="btnExport" class="tool-btn">💾 Exportar JSON</button>
        </div>
    </div>

    <div class="progress-bar">
        <div class="step-indicator active" id="step-ind-1">1. Columnas</div>
        <div class="step-indicator" id="step-ind-2">2. Datos</div>
        <div class="step-indicator" id="step-ind-3">3. Resolución</div>
    </div>

    <div class="container">
        <section id="view-1" class="view-section active">
            <h2>Paso 1: Definición de Variables</h2>
            <p>Introduce los nombres de las columnas separados por comas. La primera columna se considerará la clase.</p>
            
            <label for="colsInput">Columnas (Clase + Atributos):</label>
            <input type="text" id="colsInput" placeholder="Ej: Clase, X1, X2, X3">
            
            <div class="nav-buttons right">
                <button type="button" id="btnGoTo2" class="primary-btn">Siguiente &rarr;</button>
            </div>
        </section>

        <section id="view-2" class="view-section hidden">
            <h2>Paso 2: Introducción de Datos</h2>
            
            <div id="p2-content">
                <p>Añade instancias manualmente o importalas.</p>
                <div id="instancesContainer"></div>
                <button type="button" id="btnAddInstance" class="secondary-btn" style="width:100%; margin-top:10px;">+ Agregar Fila</button>

                <div class="nav-buttons split">
                    <button type="button" id="btnBackTo1" class="text-btn">&larr; Atrás</button>
                    <button type="button" id="btnGoTo3" class="primary-btn">Siguiente &rarr;</button>
                </div>
            </div>

            <div id="p2-warning" class="warning-box" style="display:none;">
                <h3>⚠️ Faltan Definiciones</h3>
                <p>No has definido las columnas todavía.</p>
                <button type="button" onclick="document.getElementById('step-ind-1').click()" class="primary-btn">Ir al Paso 1</button>
            </div>
        </section>

        <section id="view-3" class="view-section hidden">
            <h2>Paso 3: Análisis y Resolución</h2>
            
            <div id="p3-content">
                <div class="control-panel">
                    <label for="targetSelect">🎯 Selecciona la Clase Objetivo (Target):</label>
                    <select id="targetSelect"></select>
                    <small>Se calculará la bondad basándose en el <strong>% de Aciertos</strong> (instancias bien clasificadas).</small>
                </div>

                <div id="loading" class="hidden" style="text-align:center; padding:20px; color:#3498db; border:1px dashed #3498db;">
                    Calculando...
                </div>

                <div id="resultsArea">
                    <div style="text-align:center; padding: 40px; color: #aaa;">Esperando datos...</div>
                </div>

                <div class="nav-buttons left">
                    <button type="button" id="btnBackTo2" class="text-btn">&larr; Modificar Datos</button>
                </div>
            </div>

            <div id="p3-warning" class="warning-box" style="display:none;">
                <h3>⚠️ Faltan Datos</h3>
                <p>Necesitas introducir instancias en el paso anterior para generar el árbol.</p>
                <button type="button" onclick="document.getElementById('step-ind-2').click()" class="primary-btn">Ir al Paso 2</button>
            </div>
        </section>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>