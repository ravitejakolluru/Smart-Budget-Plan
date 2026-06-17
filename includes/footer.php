<?php if (is_logged_in() && basename($_SERVER['PHP_SELF']) !== 'index.php'): ?>
        </main>
    </div>
</div>
<?php endif; ?>

<!-- Footer Information (For Landing / Public pages) -->
<?php if (basename($_SERVER['PHP_SELF']) === 'index.php' || !is_logged_in()): ?>
<footer class="bg-dark text-light py-5 mt-5 no-print">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5 class="d-flex align-items-center mb-3">
                    <i class="bi bi-wallet2 text-info me-2"></i>
                    Smart Expense Tracker
                </h5>
                <p class="text-muted small">
                    Empowering families to optimize spending, plan smart budgets, track goals, and build lasting financial freedom together.
                </p>
            </div>
            <div class="col-md-2 mb-4">
                <h6 class="text-uppercase mb-3 fw-bold small text-info">Product</h6>
                <ul class="list-unstyled">
                    <li><a href="#features" class="text-muted text-decoration-none small">Features</a></li>
                    <li><a href="#testimonials" class="text-muted text-decoration-none small">Testimonials</a></li>
                    <li><a href="/smart-expense-tracker/login.php" class="text-muted text-decoration-none small">Sign In</a></li>
                </ul>
            </div>
            <div class="col-md-3 mb-4">
                <h6 class="text-uppercase mb-3 fw-bold small text-info">Support & Contact</h6>
                <ul class="list-unstyled">
                    <li><span class="text-muted small"><i class="bi bi-geo-alt me-2"></i> 100 Fintech Way, Suite 400</span></li>
                    <li><span class="text-muted small"><i class="bi bi-envelope me-2"></i> support@smartsaver.com</span></li>
                    <li><span class="text-muted small"><i class="bi bi-telephone me-2"></i> +1 (800) 555-SAVE</span></li>
                </ul>
            </div>
            <div class="col-md-3 mb-4">
                <h6 class="text-uppercase mb-3 fw-bold small text-info">Security First</h6>
                <p class="text-muted small">
                    Your financial data is encrypted and saved securely. We never sell your personal details.
                </p>
            </div>
        </div>
        <hr class="border-secondary">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-muted">
            <span>&copy; <?php echo date('Y'); ?> Smart Expense Tracker. All rights reserved.</span>
            <div class="mt-2 mt-sm-0">
                <a href="#" class="text-muted text-decoration-none me-3">Privacy Policy</a>
                <a href="#" class="text-muted text-decoration-none">Terms of Service</a>
            </div>
        </div>
    </div>
</footer>
<?php endif; ?>

<!-- Bootstrap Bundle with Popper JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Main Custom Javascript -->
<script src="/smart-expense-tracker/js/main.js"></script>

<!-- Asynchronous Helpers -->
<script>
function clearNotifications() {
    fetch('/smart-expense-tracker/ajax_handler.php?action=clear_notifications')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Refresh notification badge
                const badge = document.querySelector('.badge.rounded-pill.bg-danger');
                if (badge) badge.remove();
                
                const dropdownMenu = document.querySelector('#notifDropdown + .dropdown-menu');
                if (dropdownMenu) {
                    dropdownMenu.innerHTML = `
                        <li class="dropdown-header fw-bold border-bottom pb-2">Notifications</li>
                        <li><span class="dropdown-item text-muted text-center py-3">No notifications</span></li>
                    `;
                }
            }
        })
        .catch(err => console.error('Error clearing notifications:', err));
}
</script>

</body>
</html>
