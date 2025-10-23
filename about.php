<?php
$page_title = "About Us";
require_once 'includes/config.php';
require_once 'includes/functions.php';
?>
<?php include("header.php");?>

<style>
    .about-hero {
        background: linear-gradient(135deg, #1a237e, #29559b);
        color: white;
        padding: 120px 0 80px;
        text-align: center;
    }

    .about-content {
        padding: 4rem 0;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 2rem;
        margin: 3rem 0;
    }

    .stat-card {
        text-align: center;
        padding: 2rem;
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 25px rgba(41, 85, 155, 0.1);
    }

    .stat-number {
        font-size: 3rem;
        font-weight: bold;
        color: #29559b;
        display: block;
    }

    .team-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 2rem;
        margin: 3rem 0;
    }

    .team-card {
        background: white;
        padding: 2rem;
        border-radius: 15px;
        box-shadow: 0 5px 25px rgba(41, 85, 155, 0.1);
        text-align: center;
    }

    .team-card img {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        margin-bottom: 1rem;
        object-fit: cover;
    }

    .values-section {
        background: #f8f9fa;
        padding: 4rem 0;
        margin: 4rem 0;
    }

    .values-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 2rem;
    }

    .value-card {
        text-align: center;
        padding: 2rem;
    }

    .value-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #29559b;
    }
</style>

<section class="about-hero">
    <div class="container">
        <h1>About GlobalExpress Logistics</h1>
        <p style="font-size: 1.2rem; opacity: 0.9;">Delivering excellence since 1995</p>
    </div>
</section>

<div class="container">
    <section class="about-content">
        <div style="max-width: 800px; margin: 0 auto; text-align: center;">
            <h2 style="color: #1a237e; margin-bottom: 2rem;">Our Story</h2>
            <p style="font-size: 1.1rem; line-height: 1.8; margin-bottom: 2rem;">
                Founded in 1995, GlobalExpress Logistics has grown from a small regional carrier to a nationwide 
                logistics leader. Our commitment to reliability, innovation, and customer service has made us 
                the trusted choice for businesses across the United States.
            </p>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-number">28+</span>
                <span>Years of Experience</span>
            </div>
            <div class="stat-card">
                <span class="stat-number">50</span>
                <span>States Served</span>
            </div>
            <div class="stat-card">
                <span class="stat-number">10K+</span>
                <span>Happy Customers</span>
            </div>
            <div class="stat-card">
                <span class="stat-number">99.7%</span>
                <span>On-Time Delivery</span>
            </div>
        </div>

        <!-- Mission & Vision -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 3rem; margin: 4rem 0;">
            <div style="background: white; padding: 2.5rem; border-radius: 15px; box-shadow: 0 5px 25px rgba(41, 85, 155, 0.1);">
                <h3 style="color: #1a237e; margin-bottom: 1rem;">Our Mission</h3>
                <p>To provide reliable, efficient, and innovative logistics solutions that empower businesses to grow and succeed in a connected world.</p>
            </div>
            <div style="background: white; padding: 2.5rem; border-radius: 15px; box-shadow: 0 5px 25px rgba(41, 85, 155, 0.1);">
                <h3 style="color: #1a237e; margin-bottom: 1rem;">Our Vision</h3>
                <p>To be the most trusted logistics partner in North America, known for exceptional service and cutting-edge technology.</p>
            </div>
        </div>
    </section>
</div>

<!-- Values Section -->
<section class="values-section">
    <div class="container">
        <h2 style="text-align: center; color: #1a237e; margin-bottom: 3rem;">Our Values</h2>
        <div class="values-grid">
            <div class="value-card">
                <div class="value-icon">⚡</div>
                <h4>Reliability</h4>
                <p>Consistent, on-time delivery you can count on</p>
            </div>
            <div class="value-card">
                <div class="value-icon">🔒</div>
                <h4>Security</h4>
                <p>Your shipments are safe and protected</p>
            </div>
            <div class="value-card">
                <div class="value-icon">💡</div>
                <h4>Innovation</h4>
                <p>Continuous improvement through technology</p>
            </div>
            <div class="value-card">
                <div class="value-icon">🤝</div>
                <h4>Partnership</h4>
                <p>Working together for your success</p>
            </div>
        </div>
    </div>
</section>

<?php include("footer.php");?>