export class ProgressApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.status = status;
        this.validationErrors = errors;
    }
}

export class ProgressApiResponseError extends Error {
    constructor() {
        super('O servidor retornou uma resposta inválida. Tente novamente.');
    }
}

function isObject(value) {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function expectedDataType(url, method) {
    const normalizedMethod = method.toUpperCase();

    if (normalizedMethod === 'POST' || normalizedMethod === 'PUT') {
        return 'object';
    }

    if (normalizedMethod !== 'GET') {
        return null;
    }

    const pathSegments = new URL(url, window.location.origin).pathname.split('/').filter(Boolean);
    const apiPetsIndex = pathSegments.findIndex((segment, index) => (
        segment === 'api' && pathSegments[index + 1] === 'pets'
    ));

    if (apiPetsIndex === -1) {
        return null;
    }

    const segmentsAfterPetCollection = pathSegments.length - apiPetsIndex - 4;

    if (segmentsAfterPetCollection === 0) {
        return 'array';
    }

    if (segmentsAfterPetCollection === 1) {
        return 'object';
    }

    return 'invalid';
}

function hasValidResponseShape(payload, dataType) {
    if (!isObject(payload) || !Object.prototype.hasOwnProperty.call(payload, 'data')) {
        return false;
    }

    if (Array.isArray(payload.data)) {
        if (dataType === 'object' || dataType === 'invalid' || !payload.data.every(isObject)) {
            return false;
        }
    } else if (!isObject(payload.data)) {
        return false;
    } else if (dataType === 'array' || dataType === 'invalid') {
        return false;
    }

    if (payload.links !== undefined) {
        if (!isObject(payload.links)) {
            return false;
        }

        if (payload.links.next != null && typeof payload.links.next !== 'string') {
            return false;
        }
    }

    if (payload.meta !== undefined) {
        if (!isObject(payload.meta)) {
            return false;
        }

        if (payload.meta.total !== undefined && (!Number.isFinite(payload.meta.total) || payload.meta.total < 0)) {
            return false;
        }
    }

    return true;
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

    if (!['GET', 'HEAD', 'OPTIONS'].includes(method.toUpperCase())) {
        const token = xsrfToken();

        if (token) {
            headers['X-XSRF-TOKEN'] = token;
        }
    }

    if (data !== null) {
        headers['Content-Type'] = 'application/json';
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
        if (!response.ok) {
            throw new ProgressApiError(
                'Não foi possível concluir a solicitação.',
                response.status,
            );
        }

        throw new ProgressApiResponseError();
    }

    if (!response.ok) {
        throw new ProgressApiError(
            payload?.message ?? 'Não foi possível concluir a solicitação.',
            response.status,
            payload?.errors,
        );
    }

    if (!hasValidResponseShape(payload, expectedDataType(url, method))) {
        throw new ProgressApiResponseError();
    }

    return payload;
}
