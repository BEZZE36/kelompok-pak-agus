export class JsonRequestError extends Error {
    constructor(message, status = 0) {
        super(message);
        this.name = 'JsonRequestError';
        this.status = status;
    }
}

export async function fetchJson(input, options = {}) {
    const headers = new Headers(options.headers || {});
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');

    const response = await fetch(input, {
        credentials: 'same-origin',
        ...options,
        headers,
    });

    const contentType = response.headers.get('content-type') || '';
    if (!contentType.toLowerCase().includes('application/json')) {
        throw new JsonRequestError('Server mengembalikan format yang tidak valid.', response.status);
    }

    const text = await response.text();
    let data = null;
    try {
        data = text ? JSON.parse(text) : null;
    } catch {
        throw new JsonRequestError('Respons JSON tidak dapat dibaca.', response.status);
    }

    if (!response.ok) {
        throw new JsonRequestError(data?.message || `Permintaan gagal (${response.status}).`, response.status);
    }

    return data;
}
