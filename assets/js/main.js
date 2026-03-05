/**
 * JavaScript principal del sistema
 * Sistema de Facturación
 */

// Calcular conversión en tiempo real
function calcularConversion() {
    const montoInput = document.getElementById('monto_original');
    const divisaSelect = document.getElementById('tipo_divisa');
    const monedaBase = document.getElementById('moneda_base')?.value || 'EUR';
    const resultadoDiv = document.getElementById('resultado_conversion');
    
    if (!montoInput || !divisaSelect || !resultadoDiv) return;
    
    const monto = parseFloat(montoInput.value) || 0;
    const divisa = divisaSelect.value;
    
    if (monto > 0 && divisa) {
        // Obtener tasa mediante AJAX
        fetch(`/Facturas/api/obtener_tasa.php?divisa=${divisa}&moneda_base=${monedaBase}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const montoConvertido = monto / data.tasa;
                    const simboloBase = monedaBase === 'EUR' ? '€' : '$';
                    const simboloDivisa = obtenerSimboloDivisa(divisa);
                    
                    resultadoDiv.innerHTML = `
                        <div class="alert alert-info">
                            <strong>Conversión:</strong> ${simboloDivisa} ${formatearNumero(monto)} = 
                            ${simboloBase} ${formatearNumero(montoConvertido)}<br>
                            <small>Tasa: ${data.par_divisas} = ${formatearNumero(data.tasa)}</small>
                        </div>
                    `;
                    
                    // Actualizar campo oculto si existe
                    const montoConvertidoInput = document.getElementById('monto_convertido');
                    if (montoConvertidoInput) {
                        montoConvertidoInput.value = montoConvertido.toFixed(2);
                    }
                } else {
                    resultadoDiv.innerHTML = `
                        <div class="alert alert-warning">
                            No se pudo obtener la tasa de cambio
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                resultadoDiv.innerHTML = `
                    <div class="alert alert-danger">
                        Error al calcular conversión
                    </div>
                `;
            });
    } else {
        resultadoDiv.innerHTML = '';
    }
}

// Obtener símbolo de divisa
function obtenerSimboloDivisa(divisa) {
    const simbolos = {
        'EUR': '€',
        'USD': '$',
        'VES': 'Bs.',
        'USDT': 'USDT'
    };
    return simbolos[divisa] || '';
}

// Formatear número
function formatearNumero(numero) {
    return new Intl.NumberFormat('es-ES', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(numero);
}

// Actualizar barra de progreso
function actualizarProgreso(proyectoId) {
    fetch(`/Facturas/api/obtener_progreso.php?proyecto_id=${proyectoId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const progressBar = document.getElementById(`progreso-${proyectoId}`);
                if (progressBar) {
                    progressBar.style.width = data.porcentaje + '%';
                    progressBar.textContent = data.porcentaje + '%';
                    progressBar.setAttribute('aria-valuenow', data.porcentaje);
                    
                    // Cambiar color según porcentaje
                    progressBar.className = 'progress-bar';
                    if (data.porcentaje >= 100) {
                        progressBar.classList.add('bg-success');
                    } else if (data.porcentaje >= 75) {
                        progressBar.classList.add('bg-info');
                    } else if (data.porcentaje >= 50) {
                        progressBar.classList.add('bg-primary');
                    } else if (data.porcentaje >= 25) {
                        progressBar.classList.add('bg-warning');
                    } else {
                        progressBar.classList.add('bg-danger');
                    }
                }
            }
        })
        .catch(error => console.error('Error:', error));
}

// Confirmar eliminación
function confirmarEliminacion(mensaje = '¿Estás seguro de eliminar este elemento?') {
    return confirm(mensaje);
}

// Validar formulario de pago
function validarFormularioPago() {
    const tipoDivisa = document.getElementById('tipo_divisa')?.value;
    const hashTransaccion = document.getElementById('hash_transaccion')?.value;
    
    if (tipoDivisa === 'USDT' && !hashTransaccion) {
        alert('El hash de transacción es obligatorio para pagos en USDT');
        return false;
    }
    
    if (tipoDivisa === 'USDT' && hashTransaccion) {
        // Validar formato de hash (64 caracteres hexadecimales)
        const hashRegex = /^[a-fA-F0-9]{64}$/;
        if (!hashRegex.test(hashTransaccion)) {
            alert('El hash de transacción no tiene un formato válido (debe ser 64 caracteres hexadecimales)');
            return false;
        }
    }
    
    return true;
}

// Mostrar/ocultar campo de hash según divisa
function toggleHashField() {
    const tipoDivisa = document.getElementById('tipo_divisa')?.value;
    const hashField = document.getElementById('hash_field');
    
    if (hashField) {
        if (tipoDivisa === 'USDT') {
            hashField.style.display = 'block';
            document.getElementById('hash_transaccion').required = true;
        } else {
            hashField.style.display = 'none';
            document.getElementById('hash_transaccion').required = false;
        }
    }
}

// Cargar tasa al cambiar divisa
function cargarTasaDivisa() {
    const divisaSelect = document.getElementById('tipo_divisa');
    const tasaDisplay = document.getElementById('tasa_display');
    
    if (!divisaSelect || !tasaDisplay) return;
    
    const divisa = divisaSelect.value;
    const monedaBase = document.getElementById('moneda_base')?.value || 'EUR';
    
    if (divisa) {
        fetch(`/Facturas/api/obtener_tasa.php?divisa=${divisa}&moneda_base=${monedaBase}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    tasaDisplay.innerHTML = `
                        <div class="alert alert-secondary">
                            <i class="bi bi-currency-exchange"></i> 
                            Tasa actual: <strong>${data.par_divisas} = ${formatearNumero(data.tasa)}</strong>
                            <br><small>Actualizada: ${data.fecha_actualizacion}</small>
                        </div>
                    `;
                }
            })
            .catch(error => console.error('Error:', error));
    }
}

// Event listeners cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    // Calcular conversión en tiempo real
    const montoInput = document.getElementById('monto_original');
    const divisaSelect = document.getElementById('tipo_divisa');
    
    if (montoInput) {
        montoInput.addEventListener('input', calcularConversion);
    }
    
    if (divisaSelect) {
        divisaSelect.addEventListener('change', function() {
            toggleHashField();
            cargarTasaDivisa();
            calcularConversion();
        });
        
        // Cargar tasa inicial
        toggleHashField();
        cargarTasaDivisa();
    }
    
    // Validar formulario de pago al enviar
    const formPago = document.getElementById('form_pago');
    if (formPago) {
        formPago.addEventListener('submit', function(e) {
            if (!validarFormularioPago()) {
                e.preventDefault();
            }
        });
    }
    
    // Animaciones de entrada
    const elements = document.querySelectorAll('.fade-in');
    elements.forEach((el, index) => {
        setTimeout(() => {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }, index * 100);
    });
});

// Función para copiar al portapapeles
function copiarAlPortapapeles(texto) {
    navigator.clipboard.writeText(texto).then(() => {
        alert('Copiado al portapapeles');
    }).catch(err => {
        console.error('Error al copiar:', err);
    });
}

// Función para imprimir
function imprimirPagina() {
    window.print();
}
