async function apiFetch(path, options = {}) {
    const base = window.APP_BASE_PATH || '';
    const url = base + '/proxy.php?path=' + encodeURIComponent(path);

    const res = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            ...(options.body ? {'Content-Type': 'application/json'} : {}),
            ...(options.headers || {})
        },
        ...options,
    });

    const text = await res.text();
    let data;
    try {
        data = JSON.parse(text);
    } catch {
        data = text;
    }

    return {status: res.status, data};
}

window.apiFetch = apiFetch;