<?php
$page_title = "Contact Us";
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $subject = sanitizeInput($_POST['subject']);
    $message = sanitizeInput($_POST['message']);
    
    // Basic validation
    if (!empty($name) && !empty($email) && !empty($message)) {
        // In a real application, you would send an email here
        $success = "Thank you for your message! We'll get back to you within 24 hours.";
    } else {
        $error = "Please fill in all required fields.";
    }
}
?>
<?php include("header.php");?>

<style>
    .contact-hero {
        background: linear-gradient(135deg, #1a237e, #29559b);
        color: white;
        padding: 120px 0 80px;
        text-align: center;
    }

    .contact-content {
        padding: 4rem 0;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4rem;
    }

    .contact-form {
        background: white;
        padding: 2.5rem;
        border-radius: 15px;
        box-shadow: 0 5px 25px rgba(41, 85, 155, 0.1);
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: #1a237e;
    }

    .form-group input, .form-group textarea, .form-group select {
        width: 100%;
        padding: 12px;
        border: 2px solid #e3e8f0;
        border-radius: 6px;
        font-size: 1rem;
        transition: all 0.3s;
    }

    .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
        outline: none;
        border-color: #29559b;
        box-shadow: 0 0 0 3px rgba(41, 85, 155, 0.1);
    }

    .contact-info {
        background: #f8f9fa;
        padding: 2.5rem;
        border-radius: 15px;
    }

    .info-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .info-icon {
        font-size: 2rem;
        color: #29559b;
    }

    .locations-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 2rem;
        margin-top: 3rem;
    }

    .location-card {
        background: white;
        padding: 1.5rem;
        border-radius: 10px;
        box-shadow: 0 3px 15px rgba(0,0,0,0.1);
    }

    @media (max-width: 768px) {
        .contact-content {
            grid-template-columns: 1fr;
            gap: 2rem;
        }
    }
</style>

<section class="contact-hero">
    <div class="container">
        <h1>Contact Us</h1>
        <p style="font-size: 1.2rem; opacity: 0.9;">We're here to help with all your shipping needs</p>
    </div>
</section>

<div class="container">
    <section class="contact-content">
        <!-- Contact Form -->
        <div class="contact-form">
            <h2 style="color: #1a237e; margin-bottom: 2rem;">Send us a Message</h2>
            
            <?php if (isset($success)): ?>
                <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                    ✅ <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                    ❌ <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" required value="<?php echo $_POST['name'] ?? ''; ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" required value="<?php echo $_POST['email'] ?? ''; ?>">
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo $_POST['phone'] ?? ''; ?>">
                </div>

                <div class="form-group">
                    <label for="subject">Subject *</label>
                    <select id="subject" name="subject" required>
                        <option value="">Select a subject</option>
                        <option value="general">General Inquiry</option>
                        <option value="quote">Request a Quote</option>
                        <option value="support">Customer Support</option>
                        <option value="tracking">Tracking Issue</option>
                        <option value="billing">Billing Question</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" rows="5" required><?php echo $_POST['message'] ?? ''; ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 1.1rem;">Send Message</button>
            </form>
        </div>

        <!-- Contact Information -->
        <div class="contact-info">
            <h2 style="color: #1a237e; margin-bottom: 2rem;">Get in Touch</h2>
            
            <div class="info-item">
                <div class="info-icon">📞</div>
                <div>
                    <h4>Phone Support</h4>
                    <p>1-800-GLOBAL-X (1-800-456-2259)</p>
                    <small>24/7 Customer Support</small>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon">📧</div>
                <div>
                    <h4>Email Us</h4>
                    <p>support@globalexpress.com</p>
                    <small>Typically respond within 2 hours</small>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon">🏢</div>
                <div>
                    <h4>Headquarters</h4>
                    <p>123 Commerce Street<br>New York, NY 10001</p>
                    <small>Mon-Fri: 8AM-8PM EST</small>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon">💬</div>
                <div>
                    <h4>Live Chat</h4>
                    <p>Available on our website</p>
                    <small>Mon-Sun: 6AM-12AM EST</small>
                </div>
            </div>

            <!-- Emergency Contact -->
            <div style="background: #fff3cd; padding: 1.5rem; border-radius: 8px; margin-top: 2rem;">
                <h4 style="color: #856404; margin-bottom: 0.5rem;">🚨 Emergency After Hours</h4>
                <p style="color: #856404; margin: 0;">For urgent delivery issues after business hours: 1-800-HELP-NOW</p>
            </div>
        </div>
    </section>

    <!-- Locations Section -->
    <section style="margin: 4rem 0;">
        <h2 style="text-align: center; color: #1a237e; margin-bottom: 2rem;">Our Service Centers</h2>
        <div class="locations-grid">
            <div class="location-card">
                <h4>New York, NY</h4>
                <p>123 Commerce Street<br>New York, NY 10001</p>
                <p>📞 (212) 555-7890</p>
            </div>
            <div class="location-card">
                <h4>Los Angeles, CA</h4>
                <p>456 Shipping Avenue<br>Los Angeles, CA 90001</p>
                <p>📞 (213) 555-1234</p>
            </div>
            <div class="location-card">
                <h4>Chicago, IL</h4>
                <p>789 Logistics Blvd<br>Chicago, IL 60601</p>
                <p>📞 (312) 555-5678</p>
            </div>
            <div class="location-card">
                <h4>Miami, FL</h4>
                <p>321 Cargo Way<br>Miami, FL 33101</p>
                <p>📞 (305) 555-9012</p>
            </div>
        </div>
    </section>
</div>

<?php include("footer.php");?>