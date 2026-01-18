document.addEventListener('DOMContentLoaded', () => {
    // --- VARIABLES DE ESTADO ---
    let columns = [];
    let rowCount = 0;
    
    // --- ELEMENTOS DOM ---
    const views = {
        1: document.getElementById('view-1'),
        2: document.getElementById('view-2'),
        3: document.getElementById('view-3')
    };
    const indicators = {
        1: document.getElementById('step-ind-1'),
        2: document.getElementById('step-ind-2'),
        3: document.getElementById('step-ind-3')
    };

    const colsInput = document.getElementById('colsInput');
    const instancesContainer = document.getElementById('instancesContainer');
    const targetSelect = document.getElementById('targetSelect');
    const resultsArea = document.getElementById('resultsArea');
    const loadingDiv = document.getElementById('loading');

    // Elementos de Secciones con Contenido vs Aviso
    const p2Content = document.getElementById('p2-content');
    const p2Warning = document.getElementById('p2-warning');
    const p3Content = document.getElementById('p3-content');
    const p3Warning = document.getElementById('p3-warning');


    // --- NAVEGACIÓN PRINCIPAL ---
    
    // Función global para cambiar de paso
    window.goToStep = function(step) {
        // 1. Guardar columnas si hay cambios en el input
        if (colsInput.value.trim() !== "") {
            updateColumnsFromInput();
        }

        // 2. Gestión Visual de Pantallas
        Object.values(views).forEach(v => { v.classList.remove('active'); v.classList.add('hidden'); });
        Object.values(indicators).forEach(i => i.classList.remove('active'));

        views[step].classList.remove('hidden');
        views[step].classList.add('active');
        indicators[step].classList.add('active');

        // 3. Lógica específica de cada paso
        if (step === 2) {
            handleStep2View();
        } else if (step === 3) {
            handleStep3View();
        }
    };

    // Asignar clicks
    indicators[1].onclick = () => goToStep(1);
    indicators[2].onclick = () => goToStep(2);
    indicators[3].onclick = () => goToStep(3);

    document.getElementById('btnGoTo2').onclick = () => goToStep(2);
    document.getElementById('btnBackTo1').onclick = () => goToStep(1);
    document.getElementById('btnGoTo3').onclick = () => goToStep(3);
    document.getElementById('btnBackTo2').onclick = () => goToStep(2);


    // --- LÓGICA DE VALIDACIÓN DE VISTAS ---

    function updateColumnsFromInput() {
        const val = colsInput.value.trim();
        if(val) {
            columns = val.split(',').map(c => c.trim()).filter(c => c !== "");
        } else {
            columns = [];
        }
    }

    function handleStep2View() {
        updateColumnsFromInput(); 

        if (columns.length < 2) {
            p2Content.style.display = 'none';
            p2Warning.style.display = 'block';
        } else {
            p2Content.style.display = 'block';
            p2Warning.style.display = 'none';
            updateInputPlaceholders();
            if (instancesContainer.children.length === 0) addInstanceRow();
        }
    }

    function handleStep3View() {
        updateColumnsFromInput();
        const data = getInstancesData(true);

        if (columns.length < 2 || !data) {
             p3Content.style.display = 'none';
             p3Warning.style.display = 'block';
        } else {
            p3Content.style.display = 'block';
            p3Warning.style.display = 'none';
            
            populateTargetSelect();
            // Pequeño retardo para asegurar renderizado antes de calcular
            setTimeout(() => solveTree(), 50);
        }
    }


    // --- LÓGICA DE INSTANCIAS (PANTALLA 2) ---
    document.getElementById('btnAddInstance').onclick = () => addInstanceRow();

    function addInstanceRow(prefilledValue = '') {
        rowCount++;
        const div = document.createElement('div');
        div.className = 'instance-row';
        div.id = `row-${rowCount}`;

        const idSpan = document.createElement('span');
        idSpan.className = 'instance-id';
        idSpan.textContent = rowCount;

        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'instances[]';
        input.value = prefilledValue;
        input.placeholder = columns.length > 0 ? columns.join(', ') : 'Valores...';
        
        const btnDel = document.createElement('button');
        btnDel.type = 'button';
        btnDel.className = 'delete-btn';
        btnDel.textContent = '×';
        btnDel.onclick = () => div.remove();

        div.appendChild(idSpan);
        div.appendChild(input);
        div.appendChild(btnDel);
        instancesContainer.appendChild(div);
    }

    function updateInputPlaceholders() {
        const inputs = document.querySelectorAll('input[name="instances[]"]');
        const placeholder = columns.join(', ');
        inputs.forEach(inp => inp.placeholder = placeholder);
    }

    function getInstancesData(silentMode = false) {
        const inputs = document.querySelectorAll('input[name="instances[]"]');
        const data = [];
        let error = null;

        inputs.forEach(input => {
            if (error) return;
            if (input.value.trim() === "") return;

            const values = input.value.split(',').map(v => v.trim());
            
            if (values.length !== columns.length) {
                error = `Error en fila #${input.parentNode.querySelector('.instance-id').textContent}: Esperados ${columns.length}, encontrados ${values.length}.`;
                return;
            }

            let rowObj = {};
            columns.forEach((col, index) => rowObj[col] = values[index]);
            data.push(rowObj);
        });

        if (error) {
            if(!silentMode) alert(error);
            return null;
        }
        if (data.length === 0) {
            if(!silentMode) alert("Necesitas al menos una instancia.");
            return null;
        }
        return data;
    }


    // --- LÓGICA DE RESOLUCIÓN (PANTALLA 3) ---
    function populateTargetSelect() {
        const currentVal = targetSelect.value;
        targetSelect.innerHTML = '';
        
        columns.forEach((col, index) => {
            const opt = document.createElement('option');
            opt.value = col;
            opt.textContent = col;
            
            // --- CAMBIO AQUI: Seleccionar la PRIMERA columna por defecto (index 0) ---
            if (index === 0) opt.selected = true;
            
            targetSelect.appendChild(opt);
        });

        // Si ya había una selección válida antes (por ejemplo si el usuario vuelve atrás y regresa), la mantenemos
        if(currentVal && columns.includes(currentVal)) {
            targetSelect.value = currentVal;
        }
    }

    targetSelect.addEventListener('change', solveTree);

    function solveTree() {
        const data = getInstancesData(true);
        const target = targetSelect.value;
        
        if (!data || !target) return;

        resultsArea.style.opacity = '0.5';
        loadingDiv.classList.remove('hidden');

        const formData = new FormData();
        formData.append('ajax_action', '1');
        formData.append('jsonData', JSON.stringify(data));
        formData.append('targetClass', target);

        fetch('index.php', { method: 'POST', body: formData })
        .then(res => res.text())
        .then(html => {
            resultsArea.innerHTML = html;
            resultsArea.style.opacity = '1';
            loadingDiv.classList.add('hidden');
        })
        .catch(err => {
            resultsArea.innerHTML = `<p style="color:red">Error: ${err}</p>`;
            loadingDiv.classList.add('hidden');
        });
    }


    // --- IMPORTAR / EXPORTAR GLOBAL ---
    const btnExport = document.getElementById('btnExport');
    const btnImport = document.getElementById('btnImport');
    const fileInput = document.getElementById('fileInput');

    btnExport.onclick = () => {
        updateColumnsFromInput();
        const inputs = document.querySelectorAll('input[name="instances[]"]');
        const rawData = Array.from(inputs).map(i => i.value).filter(v => v.trim() !== "");
        
        if (!colsInput.value && rawData.length === 0) return alert("Nada que exportar.");

        const exportObj = { 
            cols: colsInput.value, 
            data: rawData,
            target: targetSelect.value 
        };
        
        const dataStr = "data:text/json;charset=utf-8," + encodeURIComponent(JSON.stringify(exportObj));
        const a = document.createElement('a');
        a.href = dataStr;
        a.download = "arbol_decision.json";
        a.click();
        a.remove();
    };

    btnImport.onclick = () => fileInput.click();

    fileInput.onchange = (e) => {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (ev) => {
            try {
                const obj = JSON.parse(ev.target.result);
                
                if (obj.cols) {
                    colsInput.value = obj.cols;
                    columns = obj.cols.split(',').map(c => c.trim()).filter(c => c !== "");
                }
                
                if (obj.data && Array.isArray(obj.data)) {
                    instancesContainer.innerHTML = '';
                    rowCount = 0;
                    obj.data.forEach(val => addInstanceRow(val));
                }

                // Intentamos pre-seleccionar el target si viene en el JSON
                if (obj.target) {
                    // Guardamos esto temporalmente en el select aunque estemos ocultos
                    // La funcion populateTargetSelect lo machacará luego, pero podemos guardar la intención
                    // Sin embargo, lo más limpio es dejar que el usuario vaya al paso 3 y elija.
                }

                alert("Datos importados.");
                goToStep(2); 

            } catch (err) { alert("Error en JSON."); }
        };
        reader.readAsText(file);
        fileInput.value = ''; 
    };
});