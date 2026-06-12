// Variables globales
let registroActualCedula = '';

// DOM Elements
const buscarCedulaInput = document.getElementById('buscarCedula');
const buscarBtn = document.getElementById('buscarBtn');
const siguienteBtn = document.getElementById('siguienteBtn');
const verProgresoBtn = document.getElementById('verProgresoBtn');
const aplicarFiltrosBtn = document.getElementById('aplicarFiltrosBtn');
const limpiarFiltrosBtn = document.getElementById('limpiarFiltrosBtn');
const actualizarBtn = document.getElementById('actualizarBtn');
const verListaJuntaBtn = document.getElementById('verListaJuntaBtn');

const filtroProvincia = document.getElementById('filtroProvincia');
const filtroCanton = document.getElementById('filtroCanton');
const filtroParroquia = document.getElementById('filtroParroquia');
const filtroJunta = document.getElementById('filtroJunta');

const progresoModal = document.getElementById('progresoModal');
const listaJuntaModal = document.getElementById('listaJuntaModal');

function mostrarMensaje(mensaje, tipo) {
    const msgDiv = document.createElement('div');
    msgDiv.textContent = mensaje;
    msgDiv.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        padding: 12px 20px;
        background: ${tipo === 'error' ? '#dc3545' : '#28a745'};
        color: white;
        border-radius: 5px;
        z-index: 9999;
        font-size: 14px;
        animation: fadeInOut 3s ease;
    `;
    document.body.appendChild(msgDiv);
    setTimeout(() => msgDiv.remove(), 3000);
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function cargarRegistroEnFormulario(registro) {
    if (!registro) return;
    
    document.getElementById('cedula').value = registro.cedula || '';
    document.getElementById('telefono').value = registro.telefono || '';
    document.getElementById('email').value = registro.email || '';
    document.getElementById('nombres').value = registro.nombres || '';
    document.getElementById('genero').value = registro.genero || '';
    document.getElementById('edad').value = registro.edad || '';
    document.getElementById('mejorasPedernales').value = registro.necesidades_Pedernales || '';
    document.getElementById('conoceRossy').value = registro.conoceCandidata || '';
    document.getElementById('apoyoRossy').value = registro.apoyoCandidata || '';
    document.getElementById('provincia').value = registro.nom_provincia || '';
    document.getElementById('canton').value = registro.nom_canton || '';
    document.getElementById('parroquia').value = registro.nom_parroquia || '';
    document.getElementById('zona').value = registro.nom_zona || '';
    document.getElementById('recinto').value = registro.nom_recinto || '';
    document.getElementById('numJunta').value = registro.num_junta || '';
    document.getElementById('mrvr').value = registro.MRVR || '';
    document.getElementById('discapacidad').value = registro.persona_discapacidad || '';
    document.getElementById('fechaNacimiento').value = registro.fecha_nacimiento || '';
    
    registroActualCedula = registro.cedula;
    console.log('Registro cargado:', registro.nombres);
}

async function cargarPrimerRegistro() {
    try {
        const response = await fetch('index.php?api=1&accion=primer_registro');
        const data = await response.json();
        if (data.success && data.data) {
            cargarRegistroEnFormulario(data.data);
        } else if (window.primerRegistro && window.primerRegistro.cedula) {
            cargarRegistroEnFormulario(window.primerRegistro);
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

async function buscarPorCedula() {
    const cedula = buscarCedulaInput.value.trim();
    if (!cedula) {
        mostrarMensaje('Ingrese una cédula', 'error');
        return;
    }
    
    try {
        const response = await fetch(`index.php?api=1&accion=buscar_cedula&cedula=${encodeURIComponent(cedula)}`);
        const data = await response.json();
        if (data.success && data.data) {
            cargarRegistroEnFormulario(data.data);
            mostrarMensaje('Registro encontrado', 'success');
        } else {
            mostrarMensaje('No se encontró la cédula', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarMensaje('Error al buscar', 'error');
    }
}

async function siguienteRegistro() {
    if (!registroActualCedula) {
        mostrarMensaje('No hay registro actual', 'error');
        return;
    }
    
    const params = new URLSearchParams({
        api: 1,
        accion: 'siguiente',
        cedula_actual: registroActualCedula,
        provincia: filtroProvincia?.value || '',
        canton: filtroCanton?.value || '',
        parroquia: filtroParroquia?.value || '',
        junta: filtroJunta?.value || ''
    });
    
    try {
        const response = await fetch(`index.php?${params.toString()}`);
        const data = await response.json();
        if (data.success && data.data) {
            cargarRegistroEnFormulario(data.data);
        } else {
            mostrarMensaje('No hay más registros', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarMensaje('Error al cargar siguiente', 'error');
    }
}

async function aplicarFiltros() {
    const provincia = filtroProvincia?.value || '';
    const canton = filtroCanton?.value || '';
    const parroquia = filtroParroquia?.value || '';
    const junta = filtroJunta?.value || '';
    
    if (!provincia && !canton && !parroquia && !junta) {
        mostrarMensaje('Seleccione al menos un filtro', 'error');
        return;
    }
    
    const params = new URLSearchParams({
        api: 1,
        accion: 'primer_registro',
        provincia: provincia,
        canton: canton,
        parroquia: parroquia,
        junta: junta
    });
    
    try {
        const response = await fetch(`index.php?${params.toString()}`);
        const data = await response.json();
        if (data.success && data.data) {
            cargarRegistroEnFormulario(data.data);
            mostrarMensaje('Filtros aplicados', 'success');
        } else {
            mostrarMensaje('No hay registros con esos filtros', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarMensaje('Error al aplicar filtros', 'error');
    }
}

function limpiarFiltros() {
    if (filtroProvincia) filtroProvincia.value = '';
    if (filtroCanton) filtroCanton.value = '';
    if (filtroParroquia) filtroParroquia.value = '';
    if (filtroJunta) filtroJunta.value = '';
    cargarPrimerRegistro();
    mostrarMensaje('Filtros limpiados', 'success');
}

// ============================================
// FUNCIÓN ACTUALIZAR DATOS - AGREGADA
// ============================================
async function actualizarDatos() {
    if (!registroActualCedula) {
        mostrarMensaje('No hay registro seleccionado', 'error');
        return;
    }
    
    // Obtener valores actuales de los campos
    const telefono = document.getElementById('telefono').value;
    const mejoras = document.getElementById('mejorasPedernales').value;
    const conoce = document.getElementById('conoceRossy').value;
    const apoyo = document.getElementById('apoyoRossy').value;
    
    const datos = {
        cedula: registroActualCedula,
        telefono: telefono,
        mejorasPedernales: mejoras,
        conoceRossy: conoce,
        apoyoRossy: apoyo
    };
    
    console.log('Enviando datos para actualizar:', datos);
    mostrarMensaje('Actualizando datos...', 'success');
    
    try {
        const response = await fetch('index.php?api=1&accion=actualizar_campania', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(datos)
        });
        
        const data = await response.json();
        console.log('Respuesta del servidor:', data);
        
        if (data.success && data.data.registro) {
            // Actualizar los campos con los datos devueltos
            const registro = data.data.registro;
            document.getElementById('telefono').value = registro.telefono || '';
            document.getElementById('mejorasPedernales').value = registro.necesidades_Pedernales || '';
            document.getElementById('conoceRossy').value = registro.conoceCandidata || '';
            document.getElementById('apoyoRossy').value = registro.apoyoCandidata || '';
            
            mostrarMensaje('✅ Datos actualizados correctamente', 'success');
        } else {
            mostrarMensaje('❌ Error al actualizar los datos', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarMensaje('❌ Error de conexión', 'error');
    }
}

async function verProgreso() {
    try {
        const response = await fetch('index.php?api=1&accion=todos');
        const data = await response.json();
        
        if (data.success && data.data) {
            const registros = data.data;
            const total = registros.length;
            const conocen = registros.filter(r => r.conoceCandidata === 'SI').length;
            const apoyan = registros.filter(r => r.apoyoCandidata === 'SI').length;
            
            let html = `
                <div style="background: linear-gradient(135deg, #1e3c72, #2a5298); color: white; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-around;">
                        <div><div style="font-size: 32px;">${total}</div><div>Total</div></div>
                        <div><div style="font-size: 32px; color: #90EE90;">${conocen}</div><div>Conocen</div></div>
                        <div><div style="font-size: 32px; color: #90EE90;">${apoyan}</div><div>Apoyan</div></div>
                    </div>
                </div>
                <div style="max-height: 400px; overflow-y: auto;">
            `;
            
            registros.forEach(reg => {
                html += `
                    <div style="background: #f8f9fa; padding: 10px; margin: 5px 0; border-left: 4px solid ${reg.apoyoCandidata === 'SI' ? 'green' : 'gray'}; cursor: pointer;" onclick="cargarPorCedula('${reg.cedula}')">
                        <strong>${escapeHtml(reg.nombres)}</strong><br>
                        Conoce: ${reg.conoceCandidata || 'Pendiente'} | Apoya: ${reg.apoyoCandidata || 'Pendiente'}
                    </div>
                `;
            });
            
            html += `</div>`;
            document.getElementById('progresoInfo').innerHTML = html;
            progresoModal.style.display = 'block';
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarMensaje('Error al cargar progreso', 'error');
    }
}

async function mostrarListaJunta(junta) {
    if (!junta) {
        mostrarMensaje('Primero seleccione una junta en el filtro', 'error');
        return;
    }
    
    try {
        const response = await fetch(`index.php?api=1&accion=lista_por_junta&junta=${encodeURIComponent(junta)}`);
        const data = await response.json();
        
        if (data.success && data.data.personas) {
            const personas = data.data.personas;
            let html = `
                <div style="background: #1e3c72; color: white; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center;">
                    <strong>Total de miembros: ${personas.length}</strong>
                </div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #2a5298; color: white;">
                        <tr><th>#</th><th>Cédula</th><th>Nombres</th><th>Teléfono</th><th>Conoce</th><th>Apoya</th></tr>
                    </thead>
                    <tbody>
            `;
            
            personas.forEach((persona, index) => {
                html += `
                    <tr style="cursor: pointer;" onclick="cargarPorCedula('${persona.cedula}')">
                        <td>${index + 1}</td>
                        <td>${escapeHtml(persona.cedula)}</td>
                        <td>${escapeHtml(persona.nombres)}</td>
                        <td>${escapeHtml(persona.telefono || 'N/A')}</td>
                        <td style="${persona.conoceCandidata === 'SI' ? 'color:green;font-weight:bold' : ''}">${escapeHtml(persona.conoceCandidata || 'Pendiente')}</td>
                        <td style="${persona.apoyoCandidata === 'SI' ? 'color:green;font-weight:bold' : ''}">${escapeHtml(persona.apoyoCandidata || 'Pendiente')}</td>
                    </tr>
                `;
            });
            
            html += `</tbody></table>`;
            document.getElementById('listaJuntaInfo').innerHTML = html;
            document.getElementById('nombreJuntaModal').innerHTML = `: ${escapeHtml(junta)}`;
            listaJuntaModal.style.display = 'block';
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarMensaje('Error al cargar la lista', 'error');
    }
}

async function verListaJunta() {
    const junta = filtroJunta?.value || '';
    if (!junta) {
        mostrarMensaje('Primero seleccione una junta en el filtro', 'error');
        return;
    }
    await mostrarListaJunta(junta);
}

window.cargarPorCedula = async function(cedula) {
    try {
        const response = await fetch(`index.php?api=1&accion=buscar_cedula&cedula=${encodeURIComponent(cedula)}`);
        const data = await response.json();
        if (data.success && data.data) {
            cargarRegistroEnFormulario(data.data);
            if (progresoModal) progresoModal.style.display = 'none';
            if (listaJuntaModal) listaJuntaModal.style.display = 'none';
            mostrarMensaje('Registro cargado correctamente', 'success');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarMensaje('Error al cargar el registro', 'error');
    }
};

function init() {
    console.log('Inicializando aplicación...');
    
    buscarBtn?.addEventListener('click', buscarPorCedula);
    siguienteBtn?.addEventListener('click', siguienteRegistro);
    verProgresoBtn?.addEventListener('click', verProgreso);
    aplicarFiltrosBtn?.addEventListener('click', aplicarFiltros);
    limpiarFiltrosBtn?.addEventListener('click', limpiarFiltros);
    actualizarBtn?.addEventListener('click', actualizarDatos);
    verListaJuntaBtn?.addEventListener('click', verListaJunta);
    
    document.querySelector('#progresoModal .close-progreso')?.addEventListener('click', () => {
        progresoModal.style.display = 'none';
    });
    document.querySelector('#listaJuntaModal .close-lista')?.addEventListener('click', () => {
        listaJuntaModal.style.display = 'none';
    });
    
    window.onclick = (e) => {
        if (e.target === progresoModal) progresoModal.style.display = 'none';
        if (e.target === listaJuntaModal) listaJuntaModal.style.display = 'none';
    };
    
    buscarCedulaInput?.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') buscarPorCedula();
    });
    
    cargarPrimerRegistro();
}

document.addEventListener('DOMContentLoaded', init);

const style = document.createElement('style');
style.textContent = `
    @keyframes fadeInOut {
        0% { opacity: 0; transform: translateX(100%); }
        10% { opacity: 1; transform: translateX(0); }
        90% { opacity: 1; transform: translateX(0); }
        100% { opacity: 0; transform: translateX(100%); }
    }
    table { width: 100%; border-collapse: collapse; }
    th { background: #1e3c72; color: white; padding: 10px; }
    td { padding: 8px; border-bottom: 1px solid #ddd; }
    tr:hover { background: #f0f0f0; }
    .modal-large { width: 90%; max-width: 1000px; }
`;
document.head.appendChild(style);


// Botón para exportar Excel
const exportarExcelBtn = document.getElementById('exportarExcelBtn');
if (exportarExcelBtn) {
    exportarExcelBtn.addEventListener('click', function(e) {
        e.preventDefault();
        window.location.href = 'index.php?exportar_excel=1';
    });
}