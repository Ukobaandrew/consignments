<?php
$page_title = "Our Services";
require_once 'includes/config.php';
require_once 'includes/functions.php';
?>
<?php include("header.php");?>

<style>
    .services-hero {
        background: linear-gradient(135deg, #1a237e, #29559b);
        color: white;
        padding: 120px 0 80px;
        text-align: center;
    }

    .services-hero h1 {
        font-size: 3rem;
        margin-bottom: 1rem;
    }

    .services-content {
        padding: 4rem 0;
    }

    .service-detail {
        background: white;
        padding: 3rem;
        margin: 2rem 0;
        border-radius: 15px;
        box-shadow: 0 5px 25px rgba(41, 85, 155, 0.1);
        border-left: 5px solid #29559b;
    }

    .service-detail h2 {
        color: #1a237e;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .service-icon {
        font-size: 2.5rem;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin: 2rem 0;
    }

    .feature-card {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 10px;
        text-align: center;
        transition: transform 0.3s;
    }

    .feature-card:hover {
        transform: translateY(-5px);
    }

    .cta-section {
        background: linear-gradient(135deg, #1a237e, #29559b);
        color: white;
        padding: 4rem 0;
        text-align: center;
        margin-top: 4rem;
    }

    @media (max-width: 768px) {
        .services-hero h1 {
            font-size: 2.2rem;
        }
        
        .service-detail {
            padding: 2rem 1.5rem;
        }
    }
</style>

<section class="services-hero">
    <div class="container">
        <h1>Our Logistics Services</h1>
        <p style="font-size: 1.2rem; opacity: 0.9;">Comprehensive shipping solutions tailored to your business needs</p>
    </div>
</section>

<div class="container">
    <section class="services-content">
        <!-- Air Freight Service -->
        <div class="service-detail">
            <h2><span class="service-icon">✈️</span> Air Freight Services</h2>
            <p>Fast and efficient air cargo solutions for time-sensitive shipments. Our air freight services ensure your packages reach their destination quickly and securely.</p>
            
            <div class="features-grid">
                <div class="feature-card">
                    <h4>Next Flight Out</h4>
                    <p>Urgent shipments on the next available flight</p>
                </div>
                <div class="feature-card">
                    <h4>Temperature Control</h4>
                    <p>Climate-sensitive cargo handling</p>
                </div>
                <div class="feature-card">
                    <h4>Real-Time Tracking</h4>
                    <p>Live updates from pickup to delivery</p>
                </div>
            </div>
        </div>

        <!-- Ground Shipping -->
        <div class="service-detail">
            <h2><span class="service-icon">🚚</span> Ground Shipping</h2>
            <p>Reliable ground transportation across all 50 states. Perfect for less time-sensitive shipments that require cost-effective solutions.</p>
            
            <div class="features-grid">
                <div class="feature-card">
                    <h4>LTL & FTL</h4>
                    <p>Less-than-truckload and full truckload options</p>
                </div>
                <div class="feature-card">
                    <h4>White Glove Service</h4>
                    <p>Special handling for fragile items</p>
                </div>
                <div class="feature-card">
                    <h4>Regional Coverage</h4>
                    <p>Comprehensive US coverage</p>
                </div>
            </div>
        </div>

        <!-- International Shipping -->
        <div class="service-detail">
            <h2><span class="service-icon">🌎</span> International Shipping</h2>
            <p>Seamless global logistics with customs clearance expertise. We handle all documentation and regulatory requirements.</p>
            
            <div class="features-grid">
                <div class="feature-card">
                    <h4>Customs Brokerage</h4>
                    <p>Expert customs clearance services</p>
                </div>
                <div class="feature-card">
                    <h4>Duty & Tax Management</h4>
                    <p>Comprehensive tax handling</p>
                </div>
                <div class="feature-card">
                    <h4>Global Network</h4>
                    <p>Partners in 150+ countries</p>
                </div>
            </div>
        </div>

        <!-- Warehousing -->
        <div class="service-detail">
            <h2><span class="service-icon">🏢</span> Warehousing & Distribution</h2>
            <p>Secure storage solutions with advanced inventory management and distribution capabilities.</p>
            
            <div class="features-grid">
                <div class="feature-card">
                    <h4>Climate Control</h4>
                    <p>Temperature-sensitive storage</p>
                </div>
                <div class="feature-card">
                    <h4>Inventory Management</h4>
                    <p>Real-time stock monitoring</p>
                </div>
                <div class="feature-card">
                    <h4>Pick & Pack</h4>
                    <p>Order fulfillment services</p>
                </div>
            </div>
        </div>
    </section>
</div>

<section class="cta-section">
    <div class="container">
        <h2 style="margin-bottom: 1rem;">Ready to Ship?</h2>
        <p style="font-size: 1.2rem; margin-bottom: 2rem;">Get a free quote for your shipping needs</p>
        <a href="book-shipment.php" class="btn btn-primary" style="background: #ffd700; color: #1a237e; padding: 15px 30px; font-size: 1.1rem;">Get Free Quote</a>
    </div>
</section>

<?php include("footer.php");?>