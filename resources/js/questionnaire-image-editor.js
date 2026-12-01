export function sendImageRequest(url, method, revision, file, csrfToken, onProgress) {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();

        if (file) {
            request.upload.addEventListener('progress', event => {
                if (event.lengthComputable) onProgress(event.loaded / event.total);
            });
            request.upload.addEventListener('load', () => onProgress(1));
        }

        const unconfirmed = message => reject(Object.assign(
            new Error(`${message} Abre la versión actual y comprueba la imagen antes de reintentar.`),
            { uncertain: true },
        ));

        for (const event of ['error', 'timeout', 'abort']) {
            request.addEventListener(event, () => unconfirmed('La conexión se interrumpió y la imagen quedó sin confirmar.'));
        }

        request.addEventListener('load', () => {
            let data;
            try {
                data = JSON.parse(request.responseText);
            } catch {
                data = null;
            }

            const status = request.status;
            if (status >= 500 || status === 408 || status === 0) {
                unconfirmed('El servidor no pudo confirmar la operación de imagen.');
                return;
            }
            if (status >= 200 && status < 300) {
                if (!data || !/^[a-f0-9]{64}$/.test(data.revision ?? '')) {
                    unconfirmed('La respuesta del servidor no confirmó el cambio de imagen.');
                    return;
                }
                resolve(data);
                return;
            }

            const fallback = {
                401: 'La sesión expiró. Inicia sesión en otra pestaña y vuelve a intentarlo aquí.',
                403: 'No tienes permiso para cambiar esta imagen.',
                404: 'La pregunta o la opción ya no está disponible. Recarga el editor.',
                409: 'La pregunta cambió en otra sesión. La imagen no se modificó. Abre la versión actual antes de reintentar.',
                413: 'La imagen o la solicitud supera el tamaño permitido.',
                419: 'La sesión expiró. Inicia sesión en otra pestaña y vuelve a intentarlo aquí.',
                429: 'Se alcanzó el límite de solicitudes. Espera un minuto e inténtalo otra vez.',
            };
            const validation = status === 422 ? Object.values(data?.errors ?? {}).flat()[0] : null;
            reject(Object.assign(new Error(
                validation || fallback[status] || 'No se pudo completar el cambio de imagen.',
            ), { status, errors: data?.errors ?? {} }));
        });

        request.open(method, url);
        request.timeout = 60000;
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-CSRF-TOKEN', csrfToken);

        if (file) {
            const body = new FormData();
            body.append('revision', revision);
            body.append('image', file, 'imagen');
            request.send(body);
        } else {
            request.setRequestHeader('Content-Type', 'application/json');
            request.send(JSON.stringify({ revision }));
        }
    });
}
