// admin.js - admin panel tabs, add/edit/delete products

document.addEventListener('DOMContentLoaded', function () {

    // ─── tab switching ───
    const tabs   = document.querySelectorAll('.admin-tab');
    const panels = document.querySelectorAll('.admin-panel');

    tabs.forEach(tab => {
        tab.addEventListener('click', function () {
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));

            this.classList.add('active');
            const panel = document.getElementById('panel-' + this.dataset.tab);
            if (panel) panel.classList.add('active');
        });
    });

    // ─── product form: create ───
    const form       = document.getElementById('product-form');
    const editIdInput = document.getElementById('edit-product-id');
    const submitBtn  = document.getElementById('product-form-submit');
    const cancelBtn  = document.getElementById('product-form-cancel');
    const formTitle  = document.getElementById('product-form-title');

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            const id       = editIdInput.value;
            const isEdit   = !!id;
            const payload  = {
                title:        document.getElementById('p-title').value.trim(),
                price:        parseFloat(document.getElementById('p-price').value),
                category_id:  parseInt(document.getElementById('p-category').value),
                style:        document.getElementById('p-style').value,
                color:        document.getElementById('p-color').value.trim(),
                limited_drop: document.getElementById('p-limited').checked ? 1 : 0,
                description:  document.getElementById('p-desc').value.trim()
            };

            if (isEdit) payload.id = parseInt(id);

            if (!payload.title || !payload.price || !payload.category_id) {
                showToast('please fill in required fields', 'error');
                return;
            }

            submitBtn.classList.add('loading');

            fetch('/wisteria/app/api/admin-product.php', {
                method: isEdit ? 'PUT' : 'POST',
                headers: { 'content-type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast(isEdit ? 'product updated' : 'product added', 'success');
                    form.reset();
                    editIdInput.value = '';
                    cancelBtn.hidden = true;
                    formTitle.textContent = 'add new product';
                    submitBtn.textContent = 'add product';
                    // reload after short delay to refresh product table
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    showToast(data.error || 'failed to save product', 'error');
                }
            })
            .catch(() => showToast('network error', 'error'))
            .finally(() => submitBtn.classList.remove('loading'));
        });
    }

    // cancel edit
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            form.reset();
            editIdInput.value = '';
            cancelBtn.hidden = true;
            formTitle.textContent = 'add new product';
            submitBtn.textContent = 'add product';
        });
    }

    // ─── edit product: populate form ───
    document.querySelectorAll('.edit-product-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            // switch to add product tab
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));
            document.querySelector('[data-tab="add-product"]').classList.add('active');
            document.getElementById('panel-add-product').classList.add('active');

            // populate form fields
            editIdInput.value = this.dataset.id;
            document.getElementById('p-title').value    = this.dataset.title;
            document.getElementById('p-price').value    = this.dataset.price;
            document.getElementById('p-category').value = this.dataset.category;
            document.getElementById('p-style').value    = this.dataset.style;
            document.getElementById('p-color').value    = this.dataset.color;
            document.getElementById('p-limited').checked = this.dataset.limited === '1';
            document.getElementById('p-desc').value     = this.dataset.desc;

            formTitle.textContent    = 'edit product';
            submitBtn.textContent    = 'save changes';
            cancelBtn.hidden         = false;
        });
    });

    // ─── delete product ───
    document.querySelectorAll('.delete-product-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const id    = this.dataset.id;
            const title = this.dataset.title;

            if (!confirm(`delete "${title}"? this cannot be undone.`)) return;

            fetch('/wisteria/app/api/admin-product.php', {
                method: 'DELETE',
                headers: { 'content-type': 'application/json' },
                body: JSON.stringify({ id: parseInt(id) })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const row = document.getElementById('product-row-' + id);
                    if (row) {
                        row.style.opacity = '0';
                        row.style.transition = 'opacity 0.3s';
                        setTimeout(() => row.remove(), 300);
                    }
                    showToast('product deleted', 'info');
                } else {
                    showToast(data.error || 'delete failed', 'error');
                }
            })
            .catch(() => showToast('network error', 'error'));
        });
    });
});
