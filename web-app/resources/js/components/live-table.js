// Filter, sortir, dan pagination tanpa reload halaman penuh.
//
// - Form dengan [data-live-form] mengirim ulang filter lewat fetch (input teks di-debounce).
// - Link dengan [data-live-link] (pagination, sortir, reset) juga dimuat lewat fetch.
// - Server hanya mengembalikan potongan tabel (header X-Partial), lalu isi #review-results diganti.
// - URL diperbarui lewat history.pushState sehingga tombol Back dan link tetap berfungsi.

const DEBOUNCE_MS = 300;

export default function liveTable({ form = '[data-live-form]', target = '#review-results' } = {}) {
    const formEl = document.querySelector(form);
    const targetEl = document.querySelector(target);
    if (!formEl || !targetEl) return;

    let controller = null;
    let timer = null;

    async function load(url, push = true) {
        controller?.abort();
        controller = new AbortController();
        targetEl.classList.add('opacity-60', 'pointer-events-none', 'transition-opacity');

        try {
            const response = await fetch(url, {
                headers: { 'X-Partial': 'results', 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                signal: controller.signal,
                credentials: 'same-origin',
            });

            if (response.redirected && response.url.includes('/login')) {
                window.location.href = response.url;
                return;
            }
            if (!response.ok) throw new Error(response.status);

            targetEl.innerHTML = await response.text();
            window.Alpine?.initTree(targetEl);
            if (push) history.pushState({ live: true }, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') window.location.href = url; // cadangan: muat halaman biasa
            return;
        } finally {
            targetEl.classList.remove('opacity-60', 'pointer-events-none');
        }
    }

    const urlFromForm = () => {
        const params = new URLSearchParams(new FormData(formEl));
        for (const [key, value] of [...params]) if (value === '') params.delete(key);
        const query = params.toString();
        return formEl.action + (query ? `?${query}` : '');
    };

    formEl.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);
        load(urlFromForm());
    });

    formEl.addEventListener('input', (event) => {
        if (event.target.matches('[data-debounce]')) {
            clearTimeout(timer);
            timer = setTimeout(() => load(urlFromForm()), DEBOUNCE_MS);
        }
    });

    formEl.addEventListener('change', (event) => {
        if (!event.target.matches('[data-debounce]')) load(urlFromForm());
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-live-link]');
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey) return;
        event.preventDefault();

        // Reset: kosongkan isi form supaya tampilan filter ikut bersih.
        if (link.closest('[data-live-form]')) {
            formEl.querySelectorAll('input[type=search],input[type=date]').forEach((el) => (el.value = ''));
            formEl.querySelectorAll('[data-select]').forEach((el) => el.dispatchEvent(new CustomEvent('select-reset')));
        }
        formEl.querySelectorAll('input[type=checkbox]').forEach((el) => (el.checked = false));

        load(link.href);
        // Pertahankan sortir saat berpindah halaman.
        const sort = new URL(link.href).searchParams;
        for (const key of ['sort', 'dir']) {
            const input = formEl.querySelector(`[name=${key}]`);
            if (input && sort.get(key)) input.value = sort.get(key);
        }
    });

    window.addEventListener('popstate', () => load(location.href, false));
}
