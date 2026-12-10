export class ProgressApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.status = status;
        this.validationErrors = errors;
    }
}

function xsrfToken() {
    const cookie = document.cookie.split('; ').find((value) => value.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}

export async function requestProgressApi(url, method = 'GET', data = null) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };
    const options = {
        method,
        credentials: 'same-origin',
        headers,
    };

    if (data !== null) {
        headers['Content-Type'] = 'application/json';
        const token = xsrfToken();

        if (token) {
            headers['X-XSRF-TOKEN'] = token;
        }

        options.body = JSON.stringify(data);
    }

    const response = await fetch(new URL(url, window.location.origin), options);

    if (response.status === 204) {
        return null;
    }

    let payload;

    try {
        payload = await response.json();
    } catch {
        throw new Error('O servidor retornou uma resposta inválida. Tente novamente.');
    }

    if (!response.ok) {
        throw new ProgressApiError(
            payload.message ?? 'Não foi possível concluir a solicitação.',
            response.status,
            payload.errors,
        );
    }

    return payload;
}
