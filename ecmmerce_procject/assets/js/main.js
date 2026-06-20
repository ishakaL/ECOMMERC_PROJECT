document.addEventListener('DOMContentLoaded', function () {
    const menuToggle = document.getElementById('menuToggle');
    const mobileMenu = document.getElementById('mobileMenu');

    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', function () {
            mobileMenu.classList.toggle('hidden');
        });
    }

    // CART FIX START: handle Add-to-Cart forms via AJAX to update cart count dynamically
    document.querySelectorAll('.add-to-cart-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const url = form.getAttribute('action');
            const formData = new FormData(form);

            fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            }).then(res => res.json()).then(data => {
                if (data && data.success) {
                    // Update cart count badge if present
                    const badge = document.getElementById('cartCount');
                    if (badge && typeof data.count !== 'undefined') {
                        badge.textContent = data.count;
                    }
                    // Optionally show a quick confirmation
                    alert(data.message || 'Added to cart');
                } else {
                    alert(data.message || 'Unable to add to cart');
                }
            }).catch(err => {
                console.error('Add to cart error', err);
                alert('Unable to add to cart.');
            });
        });
    });
    // CART FIX END
});
