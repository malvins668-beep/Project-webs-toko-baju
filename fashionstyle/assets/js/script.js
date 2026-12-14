document.addEventListener('DOMContentLoaded', () => {
    const roleSelect = document.querySelector('[data-role-select]');
    const storeField = document.querySelector('[data-store-field]');
    if (roleSelect && storeField) {
        const storeName = storeField.querySelector('input');
        const syncStoreField = () => {
            const isSeller = roleSelect.value === 'seller';
            storeField.hidden = !isSeller;
            storeName.required = isSeller;
        };
        roleSelect.addEventListener('change', syncStoreField);
        syncStoreField();
    }

    document.querySelectorAll('[data-confirm]').forEach((element) => {
        element.addEventListener('click', (event) => {
            if (!window.confirm(element.dataset.confirm)) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-quantity]').forEach((input) => {
        input.addEventListener('change', () => {
            const minimum = Number(input.min || 1);
            const maximum = Number(input.max || 99);
            input.value = String(Math.max(minimum, Math.min(maximum, Number(input.value) || minimum)));
        });
    });

    document.querySelectorAll('[data-image-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const preview = document.querySelector(input.dataset.imagePreview);
            const file = input.files?.[0];
            if (!preview || !file) return;
            const url = URL.createObjectURL(file);
            preview.src = url;
            preview.hidden = false;
        });
    });
});
