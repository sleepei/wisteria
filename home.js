// home.js - home page newsletter + misc

document.addEventListener('DOMContentLoaded', function () {
    const newsletterForm = document.getElementById('newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const input = this.querySelector('input[type="email"]');
            if (input.value) {
                showToast('you\'re on the list. welcome to wisteria.', 'success');
                input.value = '';
            }
        });
    }
});
