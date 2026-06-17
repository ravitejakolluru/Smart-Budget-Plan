// Main UX Scripts - Smart Expense Tracker

document.addEventListener('DOMContentLoaded', function() {
    // 1. Dark Mode Toggle Script
    const themeToggleBtn = document.getElementById('theme-toggle');
    const currentTheme = localStorage.getItem('theme') || 'light';
    
    // Set initial theme
    document.documentElement.setAttribute('data-theme', currentTheme);
    updateThemeIcon(currentTheme);

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function() {
            let theme = document.documentElement.getAttribute('data-theme');
            let newTheme = 'light';
            
            if (theme === 'light') {
                newTheme = 'dark';
            }
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        });
    }

    function updateThemeIcon(theme) {
        if (!themeToggleBtn) return;
        const icon = themeToggleBtn.querySelector('i');
        if (theme === 'dark') {
            icon.className = 'bi bi-sun-fill';
            themeToggleBtn.setAttribute('title', 'Switch to Light Mode');
        } else {
            icon.className = 'bi bi-moon-stars-fill';
            themeToggleBtn.setAttribute('title', 'Switch to Dark Mode');
        }
    }

    // 2. Client-side Search and Filter for Tables
    const searchInput = document.getElementById('table-search');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const filter = searchInput.value.toLowerCase();
            const table = document.querySelector('.table-custom, .table');
            if (!table) return;
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) { // Skip header row
                let row = rows[i];
                let textContent = row.textContent || row.innerText;
                if (textContent.toLowerCase().indexOf(filter) > -1) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            }
        });
    }

    // 3. Dynamic Category Icon Picker (For adding/editing categories if admin)
    const categoryIconSelect = document.getElementById('category-icon-select');
    const categoryIconPreview = document.getElementById('category-icon-preview');
    if (categoryIconSelect && categoryIconPreview) {
        categoryIconSelect.addEventListener('change', function() {
            categoryIconPreview.className = 'bi ' + this.value + ' fs-3 text-primary';
        });
    }

    // 4. Client-side Budget Alert warnings
    const budgetProgressBars = document.querySelectorAll('.budget-progress');
    budgetProgressBars.forEach(bar => {
        const value = parseFloat(bar.getAttribute('aria-valuenow'));
        const max = parseFloat(bar.getAttribute('aria-valuemax'));
        const percentage = (value / max) * 100;
        
        if (percentage >= 100) {
            bar.classList.add('bg-danger');
            // If card parent exists, highlight it slightly
            const card = bar.closest('.custom-card');
            if (card) {
                card.classList.add('budget-overspent');
            }
        } else if (percentage >= 80) {
            bar.classList.add('bg-warning');
        } else {
            bar.classList.add('bg-success');
        }
    });

    // 5. Tooltips initialization
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
