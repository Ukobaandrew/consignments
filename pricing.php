<?php
$page_title = "Pricing & Rates";
require_once 'includes/config.php';
require_once 'includes/functions.php';
?>
<?php include("header.php");?>

<style>
    .pricing-hero {
        background: linear-gradient(135deg, #1a237e, #29559b);
        color: white;
        padding: 120px 0 80px;
        text-align: center;
    }

    .pricing-tables {
        padding: 4rem 0;
    }

    .pricing-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin: 3rem 0;
    }

    .pricing-card {
        background: white;
        padding: 2.5rem;
        border-radius: 15px;
        box-shadow: 0 5px 25px rgba(41, 85, 155, 0.1);
        text-align: center;
        border: 2px solid #e3e8f0;
        transition: transform 0.3s;
        position: relative;
    }

    .pricing-card.featured {
        border-color: #29559b;
        transform: scale(1.05);
    }

    .pricing-card.featured::before {
        content: 'Most Popular';
        position: absolute;
        top: -10px;
        left: 50%;
        transform: translateX(-50%);
        background: #29559b;
        color: white;
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: bold;
    }

    .pricing-card h3 {
        color: #1a237e;
        margin-bottom: 1rem;
    }

    .price {
        font-size: 3rem;
        font-weight: bold;
        color: #29559b;
        margin: 1rem 0;
    }

    .price span {
        font-size: 1rem;
        color: #666;
    }

    .features-list {
        list-style: none;
        padding: 0;
        margin: 2rem 0;
    }

    .features-list li {
        padding: 0.5rem 0;
        border-bottom: 1px solid #f0f0f0;
    }

    .features-list li:last-child {
        border-bottom: none;
    }

    .rate-table {
        background: white;
        padding: 2rem;
        border-radius: 15px;
        box-shadow: 0 5px 25px rgba(41, 85, 155, 0.1);
        margin: 2rem 0;
        overflow-x: auto;
    }

    .rate-table table {
        width: 100%;
        border-collapse: collapse;
    }

    .rate-table th, .rate-table td {
        padding: 1rem;
        text-align: left;
        border-bottom: 1px solid #e3e8f0;
    }

    .rate-table th {
        background: #f8f9fa;
        color: #1a237e;
        font-weight: 600;
    }

    @media (max-width: 768px) {
        .pricing-card.featured {
            transform: none;
        }
        
        .pricing-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="pricing-hero">
    <div class="container">
        <h1>Transparent Pricing</h1>
        <p style="font-size: 1.2rem; opacity: 0.9;">Competitive rates with no hidden fees</p>
    </div>
</section>

<div class="container">
    <section class="pricing-tables">
        <div class="pricing-grid">
            <!-- Domestic Ground -->
            <div class="pricing-card">
                <h3>Domestic Ground</h3>
                <div class="price">$25<span>/shipment + $2.50/lb</span></div>
                <ul class="features-list">
                    <li>✓ 5-7 business days</li>
                    <li>✓ Real-time tracking</li>
                    <li>✓ $100 included insurance</li>
                    <li>✓ Package handling</li>
                    <li>✓ Email notifications</li>
                </ul>
                <a href="book-shipment.php" class="btn btn-primary">Choose Plan</a>
            </div>

            <!-- Express Shipping -->
            <div class="pricing-card featured">
                <h3>Express Shipping</h3>
                <div class="price">$45<span>/shipment + $4.50/lb</span></div>
                <ul class="features-list">
                    <li>✓ 2-3 business days</li>
                    <li>✓ Priority handling</li>
                    <li>✓ $500 included insurance</li>
                    <li>✓ Signature required</li>
                    <li>✓ SMS notifications</li>
                </ul>
                <a href="book-shipment.php" class="btn btn-primary">Choose Plan</a>
            </div>

            <!-- Overnight -->
            <div class="pricing-card">
                <h3>Overnight</h3>
                <div class="price">$75<span>/shipment + $7.50/lb</span></div>
                <ul class="features-list">
                    <li>✓ Next business day</li>
                    <li>✓ Highest priority</li>
                    <li>✓ $1000 included insurance</li>
                    <li>✓ Guaranteed delivery</li>
                    <li>✓ 24/7 support</li>
                </ul>
                <a href="book-shipment.php" class="btn btn-primary">Choose Plan</a>
            </div>
        </div>

        <!-- Rate Table -->
        <div class="rate-table">
            <h2 style="color: #1a237e; margin-bottom: 2rem; text-align: center;">Detailed Rate Chart</h2>
            <table>
                <thead>
                    <tr>
                        <th>Weight (lbs)</th>
                        <th>Ground</th>
                        <th>Express</th>
                        <th>Overnight</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>1-5 lbs</td><td>$35-45</td><td>$55-70</td><td>$85-110</td></tr>
                    <tr><td>6-10 lbs</td><td>$45-60</td><td>$70-90</td><td>$110-140</td></tr>
                    <tr><td>11-20 lbs</td><td>$60-85</td><td>$90-120</td><td>$140-190</td></tr>
                    <tr><td>21-50 lbs</td><td>$85-150</td><td>$120-220</td><td>$190-350</td></tr>
                    <tr><td>51-100 lbs</td><td>$150-275</td><td>$220-400</td><td>$350-625</td></tr>
                </tbody>
            </table>
        </div>

        <!-- Additional Services -->
        <div style="text-align: center; margin: 3rem 0;">
            <h2 style="color: #1a237e; margin-bottom: 1rem;">Additional Services</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 10px;">
                    <h4>Signature Required</h4>
                    <p style="color: #29559b; font-weight: bold;">+$5.00</p>
                </div>
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 10px;">
                    <h4>Additional Insurance</h4>
                    <p style="color: #29559b; font-weight: bold;">+$2.00 per $100</p>
                </div>
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 10px;">
                    <h4>Saturday Delivery</h4>
                    <p style="color: #29559b; font-weight: bold;">+$15.00</p>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include("footer.php");?>