(function () {
    'use strict';

    // Sidebar toggle (mobile = drawer, desktop = collapse)
    var toggle = document.getElementById('sidebarToggle');
    var overlay = document.getElementById('sidebarOverlay');
    if (toggle) {
        toggle.addEventListener('click', function () {
            if (window.innerWidth <= 1000) {
                document.body.classList.remove('sidebar-collapsed');
                document.body.classList.toggle('sidebar-open');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
            }
        });
    }
    if (overlay) {
        overlay.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    }

    // Dropdowns
    document.addEventListener('click', function (e) {
        var toggleBtn = e.target.closest('[data-dropdown-toggle]');
        if (toggleBtn) {
            var parent = toggleBtn.closest('.dropdown');
            document.querySelectorAll('.dropdown.open').forEach(function (d) {
                if (d !== parent) d.classList.remove('open');
            });
            parent.classList.toggle('open');
            e.stopPropagation();
            return;
        }
        if (!e.target.closest('.dropdown-menu')) {
            document.querySelectorAll('.dropdown.open').forEach(function (d) {
                d.classList.remove('open');
            });
        }
    });

    // Delete / destructive confirm
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.matches('form[data-confirm]')) {
            var msg = form.getAttribute('data-confirm') || 'Pakka delete karna hai?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        }
    });

    // Alerts close + auto hide
    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.closest('.alert').remove();
        });
    });
    document.querySelectorAll('.alert-success').forEach(function (el) {
        setTimeout(function () {
            if (el && el.parentNode) el.remove();
        }, 6000);
    });

    // Auto-calculate job order total
    var qty = document.getElementById('qty');
    var rate = document.getElementById('rate');
    var total = document.getElementById('total_preview');
    if (qty && rate && total) {
        var recalc = function () {
            var v = (parseFloat(qty.value) || 0) * (parseFloat(rate.value) || 0);
            total.textContent = 'PKR ' + v.toLocaleString('en-US', { maximumFractionDigits: 0 });
        };
        qty.addEventListener('input', recalc);
        rate.addEventListener('input', recalc);
        recalc();
    }

    // Deposit refund partial preview
    var depAmount = document.getElementById('deposit_amount_view');
    var refundInput = document.getElementById('refund_amount');
    var diffPreview = document.getElementById('diff_preview');
    if (refundInput && diffPreview && depAmount) {
        var updateDiff = function () {
            var dep = parseFloat(depAmount.getAttribute('data-amount')) || 0;
            var ref = parseFloat(refundInput.value) || 0;
            var diff = dep - ref;
            diffPreview.textContent = 'PKR ' + diff.toLocaleString('en-US', { maximumFractionDigits: 0 });
            diffPreview.style.color = diff > 0 ? '#b91c1c' : '#15803d';
        };
        refundInput.addEventListener('input', updateDiff);
        updateDiff();
    }

    // Auto submit filter selects
    document.querySelectorAll('form[data-auto-submit] select, form[data-auto-submit] input[type="date"]').forEach(function (el) {
        el.addEventListener('change', function () {
            el.form.submit();
        });
    });
})();
