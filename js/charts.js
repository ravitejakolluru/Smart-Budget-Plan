// Charting Engine Configuration - Smart Expense Tracker

/**
 * Initialize Expense Categories Pie/Doughnut Chart
 * @param {string} canvasId 
 * @param {Array} labels 
 * @param {Array} data 
 * @param {Array} colors 
 */
function initCategoryChart(canvasId, labels, data, colors) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;

    // Default colors fallback
    const defaultColors = ['#e74c3c', '#3498db', '#e84393', '#9b59b6', '#2ecc71', '#f1c40f', '#fd7e14', '#95a5a6'];
    const backgroundColors = (colors && colors.length > 0) ? colors : defaultColors;

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: backgroundColors,
                borderWidth: 2,
                borderColor: getComputedStyle(document.documentElement).getPropertyValue('--bg-card').trim() || '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: getComputedStyle(document.documentElement).getPropertyValue('--text-main').trim() || '#1e293b',
                        font: {
                            family: 'Plus Jakarta Sans',
                            size: 11
                        },
                        padding: 15
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' ' + context.label + ': $' + context.raw.toFixed(2);
                        }
                    }
                }
            },
            cutout: '65%'
        }
    });
}

/**
 * Initialize Monthly Spending Bar Chart
 * @param {string} canvasId 
 * @param {Array} labels 
 * @param {Array} incomeData 
 * @param {Array} expenseData 
 */
function initMonthlySpendingChart(canvasId, labels, incomeData, expenseData) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;

    const themeText = getComputedStyle(document.documentElement).getPropertyValue('--text-main').trim() || '#1e293b';
    const themeBorder = getComputedStyle(document.documentElement).getPropertyValue('--border-color').trim() || '#e2e8f0';

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Income',
                    data: incomeData,
                    backgroundColor: '#2ecc71',
                    borderRadius: 6,
                    borderWidth: 0
                },
                {
                    label: 'Expenses',
                    data: expenseData,
                    backgroundColor: '#3498db',
                    borderRadius: 6,
                    borderWidth: 0
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        color: themeText,
                        font: {
                            family: 'Plus Jakarta Sans',
                            size: 12,
                            weight: '500'
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' ' + context.dataset.label + ': $' + context.raw.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: themeText,
                        font: {
                            family: 'Plus Jakarta Sans'
                        }
                    }
                },
                y: {
                    grid: {
                        color: themeBorder
                    },
                    ticks: {
                        color: themeText,
                        font: {
                            family: 'Plus Jakarta Sans'
                        },
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                }
            }
        }
    });
}

/**
 * Initialize Historical Expense Trends Line Chart
 * @param {string} canvasId 
 * @param {Array} labels 
 * @param {Array} data 
 */
function initExpenseTrendsChart(canvasId, labels, data) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;

    const themeText = getComputedStyle(document.documentElement).getPropertyValue('--text-main').trim() || '#1e293b';
    const themeBorder = getComputedStyle(document.documentElement).getPropertyValue('--border-color').trim() || '#e2e8f0';

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Spending Trend',
                data: data,
                borderColor: '#e74c3c',
                backgroundColor: 'rgba(231, 76, 60, 0.08)',
                borderWidth: 3,
                fill: true,
                tension: 0.35,
                pointBackgroundColor: '#e74c3c',
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' Spent: $' + context.raw.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: themeText,
                        font: {
                            family: 'Plus Jakarta Sans'
                        }
                    }
                },
                y: {
                    grid: {
                        color: themeBorder
                    },
                    ticks: {
                        color: themeText,
                        font: {
                            family: 'Plus Jakarta Sans'
                        },
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                }
            }
        }
    });
}

/**
 * Initialize Family Member Contributions Pie Chart
 * @param {string} canvasId 
 * @param {Array} labels 
 * @param {Array} data 
 */
function initFamilySpendingChart(canvasId, labels, data) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;

    const defaultColors = ['#1abc9c', '#9b59b6', '#3498db', '#f1c40f', '#e67e22', '#e74c3c'];

    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: defaultColors.slice(0, labels.length),
                borderWidth: 2,
                borderColor: getComputedStyle(document.documentElement).getPropertyValue('--bg-card').trim() || '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        color: getComputedStyle(document.documentElement).getPropertyValue('--text-main').trim() || '#1e293b',
                        font: {
                            family: 'Plus Jakarta Sans',
                            size: 11
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' ' + context.label + ': $' + context.raw.toFixed(2);
                        }
                    }
                }
            }
        }
    });
}
