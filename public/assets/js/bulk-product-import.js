document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('bulk-product-import-form');
    if (!form) {
        return;
    }

    const previewButton = document.getElementById('preview-bulk-import');
    const confirmButton = document.getElementById('confirm-bulk-import');
    const status = document.getElementById('bulk-import-status');
    const preview = document.getElementById('bulk-import-preview');
    const summary = document.getElementById('bulk-import-summary');
    const rows = document.getElementById('bulk-import-preview-rows');

    function showMessages(messages, isError = false) {
        status.replaceChildren();
        const container = document.createElement('div');
        container.className = isError ? 'alert alert-danger' : 'admin-alert';
        const list = document.createElement('ul');
        list.className = 'mb-0';
        for (const message of messages) {
            const item = document.createElement('li');
            item.textContent = message;
            list.append(item);
        }
        container.append(list);
        status.append(container);
    }

    function validationMessages(payload) {
        if (Array.isArray(payload.errors)) {
            return payload.errors;
        }
        if (payload.errors && typeof payload.errors === 'object') {
            return Object.values(payload.errors).flat();
        }
        return [payload.message || 'The import request failed.'];
    }

    async function send(url) {
        const response = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new FormData(form),
        });
        const payload = await response.json();
        return { response, payload };
    }

    function renderPreview(payload) {
        rows.replaceChildren();
        summary.textContent = `${payload.product_count} products and ${payload.image_count} images passed validation.`;

        for (const product of payload.products) {
            const row = document.createElement('tr');
            const values = [
                product.product_code,
                product.name,
                product.category,
                `₦${(Number(product.price_ngn) || 0).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`,
                String(product.stock_quantity),
                product.is_active ? 'Active' : 'Draft',
                String(product.image_count),
            ];
            for (const value of values) {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.append(cell);
            }
            rows.append(row);
        }

        preview.hidden = false;
        confirmButton.hidden = false;
        confirmButton.disabled = form.dataset.storageReady !== '1';
        previewButton.disabled = false;
    }

    form.addEventListener('change', () => {
        preview.hidden = true;
        confirmButton.hidden = true;
        status.replaceChildren();
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        previewButton.disabled = true;
        confirmButton.hidden = true;
        status.textContent = 'Validating CSV files and image archive…';

        try {
            const { response, payload } = await send(form.dataset.previewUrl);
            if (!response.ok || !payload.valid) {
                showMessages(validationMessages(payload), true);
                return;
            }

            renderPreview(payload);
            if (form.dataset.storageReady !== '1') {
                showMessages(['Persistent public object storage must be configured before production imports can store images.'], true);
            } else {
                showMessages(['Review the rows above. Nothing has been saved yet.']);
            }
        } catch {
            showMessages(['The preview could not be completed. Check the files and try again.'], true);
        } finally {
            previewButton.disabled = false;
        }
    });

    confirmButton.addEventListener('click', async () => {
        confirmButton.disabled = true;
        previewButton.disabled = true;
        status.textContent = 'Importing products and images…';

        try {
            const { response, payload } = await send(form.dataset.importUrl);
            if (!response.ok) {
                showMessages(validationMessages(payload), true);
                return;
            }

            showMessages([payload.message || 'Products imported.']);
            window.location.assign(payload.redirect_url);
        } catch {
            showMessages(['The import could not be completed. No success was confirmed; check the catalog before retrying.'], true);
        } finally {
            confirmButton.disabled = false;
            previewButton.disabled = false;
        }
    });
});