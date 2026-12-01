// ==========================================
// Importar eventos desde archivo JSON
// ==========================================

document.addEventListener('DOMContentLoaded', () => {
    const btnImportar = document.getElementById('btn-importar');
    const inputImportar = document.getElementById('input-importar');

    if (!btnImportar || !inputImportar) return;

    // 1. Al hacer clic en "Importar eventos", abrir el selector de archivos
    btnImportar.addEventListener('click', () => {
        inputImportar.value = ''; // Resetear para poder seleccionar el mismo archivo otra vez
        inputImportar.click();
    });

    // 2. Al seleccionar un archivo, procesarlo
    inputImportar.addEventListener('change', async (e) => {
        const archivo = e.target.files[0];
        if (!archivo) return;

        // Validación básica del archivo
        if (!archivo.name.toLowerCase().endsWith('.json') && archivo.type !== 'application/json') {
            alert('⚠️ Por favor selecciona un archivo .json válido.');
            return;
        }

        // Confirmación antes de importar
        const confirmar = confirm(
            '📥 Importar eventos\n\n' +
            'Los eventos del archivo se AGREGARÁN a tu agenda actual.\n\n' +
            '¿Deseas continuar?'
        );
        if (!confirmar) return;

        // Leer el archivo
        const lector = new FileReader();

        lector.onload = async (event) => {
            const contenido = event.target.result;

            // Validar que sea JSON antes de enviar
            try {
                JSON.parse(contenido);
            } catch (err) {
                alert('❌ El archivo no contiene JSON válido:\n' + err.message);
                return;
            }

            // Mostrar feedback visual
            btnImportar.disabled = true;
            const textoOriginal = btnImportar.innerHTML;
            btnImportar.innerHTML = '⏳ Importando...';

            try {
                const response = await fetch('data/importar.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: contenido,
                });

                const resultado = await response.json();

                if (resultado.success) {
                    let mensaje = '✅ ' + resultado.message;
                    if (resultado.errores && resultado.errores.length > 0) {
                        mensaje += '\n\nDetalles:\n• ' + resultado.errores.slice(0, 5).join('\n• ');
                        if (resultado.errores.length > 5) {
                            mensaje += '\n• ...y ' + (resultado.errores.length - 5) + ' más';
                        }
                    }
                    alert(mensaje);

                    // Recargar la página para ver los nuevos eventos
                    window.location.href = 'dashboard.php?ok=1';
                } else {
                    alert('❌ Error al importar: ' + resultado.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('❌ Error de conexión al importar. Intenta de nuevo.');
            } finally {
                btnImportar.disabled = false;
                btnImportar.innerHTML = textoOriginal;
                inputImportar.value = '';
            }
        };

        lector.onerror = () => {
            alert('❌ No se pudo leer el archivo.');
        };

        lector.readAsText(archivo);
    });
});