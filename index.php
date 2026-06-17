<?php
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section text-center text-lg-start animate-fade-in">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-5 mb-lg-0">
                <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-semibold mb-3">
                    <i class="bi bi-shield-check me-1"></i> Bank-Grade Family Finance Security
                </span>
                <h1 class="display-4 fw-extrabold mb-3" style="line-height: 1.2;">
                    Take Control of Your <br>
                    <span class="text-primary bg-gradient">Family Savings</span> Together
                </h1>
                <p class="lead text-muted mb-4">
                    Monitor expenses, allocate category-wise budgets, track shared savings goals, and manage your family's financial future with visual logs and reports.
                </p>
                <div class="d-flex flex-column flex-sm-row gap-3">
                    <a href="/smart-expense-tracker/register.php" class="btn btn-primary-custom btn-lg py-3 px-4">
                        <i class="bi bi-rocket-takeoff me-2"></i> Start Tracking Free
                    </a>
                    <a href="#simulator" class="btn btn-outline-secondary btn-lg py-3 px-4">
                        <i class="bi bi-calculator me-2"></i> Savings Simulator
                    </a>
                </div>
                <div class="d-flex align-items-center mt-4 text-muted small">
                    <span class="me-3"><i class="bi bi-check-circle-fill text-success me-1"></i> No Credit Card Required</span>
                    <span><i class="bi bi-check-circle-fill text-success me-1"></i> Zero Setup Fee</span>
                </div>
            </div>
            
            <!-- Fintech SVG Animated Illustration -->
            <div class="col-lg-6 text-center">
                <svg viewBox="0 0 500 400" width="100%" height="auto" style="max-width: 480px;">
                    <!-- Gradients -->
                    <defs>
                        <linearGradient id="blueGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#0f83ff" />
                            <stop offset="100%" stop-color="#00d28a" />
                        </linearGradient>
                        <linearGradient id="fadeGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                            <stop offset="0%" stop-color="#0f83ff" stop-opacity="0.2"/>
                            <stop offset="100%" stop-color="#0f83ff" stop-opacity="0.0"/>
                        </linearGradient>
                    </defs>
                    <!-- Background Cards -->
                    <rect x="30" y="50" width="440" height="300" rx="24" fill="#111827" opacity="0.03" />
                    <rect x="50" y="70" width="400" height="260" rx="16" fill="#ffffff" filter="drop-shadow(0 15px 30px rgba(0,0,0,0.08))" />
                    
                    <!-- Graph Grid -->
                    <line x1="80" y1="260" x2="420" y2="260" stroke="#e2e8f0" stroke-width="1.5" />
                    <line x1="80" y1="200" x2="420" y2="200" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4" />
                    <line x1="80" y1="140" x2="420" y2="140" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4" />
                    
                    <!-- Area Chart -->
                    <path d="M 80,260 L 80,180 Q 130,120 180,190 T 280,110 T 380,130 T 420,90 L 420,260 Z" fill="url(#fadeGrad)" />
                    <!-- Line Chart -->
                    <path d="M 80,180 Q 130,120 180,190 T 280,110 T 380,130 T 420,90" fill="none" stroke="url(#blueGrad)" stroke-width="4" stroke-linecap="round" />
                    
                    <!-- Circles on Nodes -->
                    <circle cx="180" cy="190" r="6" fill="#00d28a" stroke="#fff" stroke-width="2" />
                    <circle cx="280" cy="110" r="6" fill="#0f83ff" stroke="#fff" stroke-width="2" />
                    <circle cx="380" cy="130" r="6" fill="#0f83ff" stroke="#fff" stroke-width="2" />
                    
                    <!-- Floating Summary Pill -->
                    <rect x="260" y="190" width="160" height="60" rx="12" fill="#111827" filter="drop-shadow(0 10px 20px rgba(0,0,0,0.15))" />
                    <text x="280" y="215" fill="#9ca3af" font-family="'Plus Jakarta Sans', sans-serif" font-size="11" font-weight="600">MONTHLY SAVINGS</text>
                    <text x="280" y="238" fill="#2ecc71" font-family="'Plus Jakarta Sans', sans-serif" font-size="18" font-weight="700">+$1,450.00</text>
                </svg>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="py-5 my-4">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Designed for Smart Families</h2>
            <p class="text-muted">Everything you need to keep family finances healthy, aligned, and optimized.</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 custom-card card-hover-effect h-100 p-4">
                    <div class="metric-icon blue-bg mb-3">
                        <i class="bi bi-wallet2"></i>
                    </div>
                    <h5 class="fw-bold">Income & Expense Logs</h5>
                    <p class="text-muted mb-0">Record all your cash flows instantly, select dedicated categories, and input quick descriptions.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 custom-card card-hover-effect h-100 p-4">
                    <div class="metric-icon green-bg mb-3">
                        <i class="bi bi-pie-chart"></i>
                    </div>
                    <h5 class="fw-bold">Budget Planning Modules</h5>
                    <p class="text-muted mb-0">Allocate monthly budgets per category. Receive instant pulses and alerts when limits are crossed.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 custom-card card-hover-effect h-100 p-4">
                    <div class="metric-icon teal-bg mb-3">
                        <i class="bi bi-piggy-bank"></i>
                    </div>
                    <h5 class="fw-bold">Savings Goals Tracker</h5>
                    <p class="text-muted mb-0">Define specific savings targets like emergency funds or holidays. Track progression bars dynamically.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 custom-card card-hover-effect h-100 p-4">
                    <div class="metric-icon red-bg mb-3">
                        <i class="bi bi-people"></i>
                    </div>
                    <h5 class="fw-bold">Family Members Roster</h5>
                    <p class="text-muted mb-0">Assign expenses to specific family relatives to track who is spending what within the household.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 custom-card card-hover-effect h-100 p-4">
                    <div class="metric-icon blue-bg mb-3">
                        <i class="bi bi-file-earmark-bar-graph"></i>
                    </div>
                    <h5 class="fw-bold">Detailed Reports</h5>
                    <p class="text-muted mb-0">Generate daily, weekly, monthly, or yearly breakdowns. Export reports directly to Excel and print-friendly layouts.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 custom-card card-hover-effect h-100 p-4">
                    <div class="metric-icon green-bg mb-3">
                        <i class="bi bi-moon-stars"></i>
                    </div>
                    <h5 class="fw-bold">Modern Theme Toggle</h5>
                    <p class="text-muted mb-0">Switch between dark and light themes smoothly, saving eyes and battery on mobile screens.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Interactive Savings Simulator Slider Widget -->
<section id="simulator" class="py-5 bg-light border-top border-bottom">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-5 mb-4 mb-lg-0">
                <h3 class="fw-bold mb-3">Savings Potential Simulator</h3>
                <p class="text-muted">
                    Small budget optimizations build significant savings over time. Move the slider to see what you could save by reducing minor daily spending.
                </p>
                <div class="card p-3 border-0 shadow-sm mt-3 bg-white">
                    <h6 class="fw-bold mb-2">Daily Coffee or Fast Food?</h6>
                    <p class="small text-muted mb-0">Cutting out a simple $10/day of unplanned purchases adds up rapidly. Check the timeline to verify!</p>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm p-4 bg-white">
                    <label for="savingSlider" class="form-label fw-bold d-flex justify-content-between">
                        <span>Daily Amount Saved:</span>
                        <span class="text-primary fs-5" id="sliderVal">$15</span>
                    </label>
                    <input type="range" class="form-range" min="5" max="100" step="5" value="15" id="savingSlider">
                    
                    <div class="row text-center mt-4 g-2">
                        <div class="col-4">
                            <div class="p-3 border rounded bg-light">
                                <div class="text-muted small">1 YEAR</div>
                                <h4 class="fw-bold text-success mt-1" id="save1Y">$5,475</h4>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 border rounded bg-light">
                                <div class="text-muted small">5 YEARS</div>
                                <h4 class="fw-bold text-success mt-1" id="save5Y">$27,375</h4>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 border rounded bg-light">
                                <div class="text-muted small">10 YEARS</div>
                                <h4 class="fw-bold text-success mt-1" id="save10Y">$54,750</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Benefits Section -->
<section class="py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 order-lg-2 mb-4 mb-lg-0 text-center">
                <svg viewBox="0 0 400 300" width="100%" height="auto" style="max-width: 380px;">
                    <!-- Piggy Bank Illustration -->
                    <ellipse cx="200" cy="160" rx="90" ry="70" fill="#0f83ff" opacity="0.1" />
                    <!-- Coin Slot -->
                    <rect x="190" y="70" width="20" height="8" rx="3" fill="#64748b" />
                    <!-- Dropping Coins -->
                    <circle cx="200" cy="110" r="14" fill="#fd7e14" />
                    <text x="195" y="115" fill="#fff" font-family="sans-serif" font-weight="bold" font-size="14">$</text>
                    
                    <circle cx="200" cy="155" r="30" fill="#2ecc71" opacity="0.2" />
                    <path d="M190 160 L197 167 L212 150" fill="none" stroke="#2ecc71" stroke-width="4" stroke-linecap="round" />
                </svg>
            </div>
            <div class="col-lg-6 order-lg-1">
                <h3 class="fw-bold mb-4">Why track with Smart Expense Tracker?</h3>
                
                <div class="d-flex mb-3">
                    <div class="text-success me-3"><i class="bi bi-patch-check-fill fs-4"></i></div>
                    <div>
                        <h5 class="fw-bold mb-1">Financial Clarity</h5>
                        <p class="text-muted">Know exactly where your household income is flowing. No more guessing at the end of the month.</p>
                    </div>
                </div>
                <div class="d-flex mb-3">
                    <div class="text-success me-3"><i class="bi bi-patch-check-fill fs-4"></i></div>
                    <div>
                        <h5 class="fw-bold mb-1">Prevent Impulse Buying</h5>
                        <p class="text-muted">Budgets help keep impulse purchases down by creating visual constraints on each specific category.</p>
                    </div>
                </div>
                <div class="d-flex mb-3">
                    <div class="text-success me-3"><i class="bi bi-patch-check-fill fs-4"></i></div>
                    <div>
                        <h5 class="fw-bold mb-1">Build Shared Goals</h5>
                        <p class="text-muted">Collaborate with family members, assign tasks, and watch savings grow in a combined space.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section id="testimonials" class="py-5 bg-light border-top">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">What Families Say</h2>
            <p class="text-muted">Real stories from families who achieved control over their expenses.</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-4 bg-white h-100">
                    <div class="text-warning mb-3">
                        <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                    </div>
                    <p class="text-muted">"This system changed how my husband and I manage bills. Assigning specific expenses to the kids' accounts helps us monitor utility limits easily."</p>
                    <div class="d-flex align-items-center mt-3">
                        <div class="bg-info-subtle text-info rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width: 45px; height: 45px;">H</div>
                        <div>
                            <h6 class="fw-bold mb-0">Helen Carter</h6>
                            <span class="small text-muted">Mother of 2, NY</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-4 bg-white h-100">
                    <div class="text-warning mb-3">
                        <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                    </div>
                    <p class="text-muted">"The budget utilization progress bars are life-savers. We set an entertainment limit, and the red alert stops us from overspending."</p>
                    <div class="d-flex align-items-center mt-3">
                        <div class="bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width: 45px; height: 45px;">M</div>
                        <div>
                            <h6 class="fw-bold mb-0">Mark Spencer</h6>
                            <span class="small text-muted">Business Manager</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-4 bg-white h-100">
                    <div class="text-warning mb-3">
                        <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                    </div>
                    <p class="text-muted">"We built our Summer Vacation Fund in just 4 months. Tracking our deadlines and daily achievements visually made it fun and interactive!"</p>
                    <div class="d-flex align-items-center mt-3">
                        <div class="bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width: 45px; height: 45px;">D</div>
                        <div>
                            <h6 class="fw-bold mb-0">David Miller</h6>
                            <span class="small text-muted">Software Engineer</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call-to-Action Section -->
<section class="py-5 bg-primary text-white text-center">
    <div class="container py-4">
        <h2 class="fw-bold mb-3">Ready to achieve your savings goals?</h2>
        <p class="lead mb-4" style="opacity: 0.9;">Join thousands of families optimizing their spending today.</p>
        <a href="/smart-expense-tracker/register.php" class="btn btn-light btn-lg px-4 py-3 fw-bold text-primary shadow">
            Create Free Account Now
        </a>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const slider = document.getElementById('savingSlider');
    const sliderVal = document.getElementById('sliderVal');
    const save1Y = document.getElementById('save1Y');
    const save5Y = document.getElementById('save5Y');
    const save10Y = document.getElementById('save10Y');

    function updateSavings() {
        const val = parseInt(slider.value);
        sliderVal.textContent = '$' + val;
        
        const yr = val * 365;
        save1Y.textContent = '$' + yr.toLocaleString();
        save5Y.textContent = '$' + (yr * 5).toLocaleString();
        save10Y.textContent = '$' + (yr * 10).toLocaleString();
    }

    if (slider) {
        slider.addEventListener('input', updateSavings);
        updateSavings();
    }
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
