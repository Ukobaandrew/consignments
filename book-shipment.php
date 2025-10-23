<?php
$page_title = "Book Shipment";
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Require authentication for booking
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = 'book-shipment.php';
    header('Location: login.php');
    exit();
}

// Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sender_name = sanitizeInput($_POST['sender_name']);
    $sender_phone = sanitizeInput($_POST['sender_phone']);
    $sender_address = sanitizeInput($_POST['sender_address']);
    $receiver_name = sanitizeInput($_POST['receiver_name']);
    $receiver_phone = sanitizeInput($_POST['receiver_phone']);
    $receiver_address = sanitizeInput($_POST['receiver_address']);
    $description = sanitizeInput($_POST['description']);
    $weight = floatval($_POST['weight']);
    $service_type = sanitizeInput($_POST['service_type']);
    $special_instructions = sanitizeInput($_POST['special_instructions']);
    
    // Generate tracking number
    $tracking_number = generateTrackingNumber('US');
    
    // Calculate price
    $price = calculateShippingPrice($weight, $sender_address, $receiver_address, $service_type);
    
    try {
        global $db;
        $query = "INSERT INTO consignments (consignment_id, user_id, pickup_address, delivery_address, receiver_name, receiver_phone, description, weight, price, service_type, special_instructions) 
                 VALUES (:consignment_id, :user_id, :pickup_address, :delivery_address, :receiver_name, :receiver_phone, :description, :weight, :price, :service_type, :special_instructions)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':consignment_id', $tracking_number);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->bindParam(':pickup_address', $sender_address);
        $stmt->bindParam(':delivery_address', $receiver_address);
        $stmt->bindParam(':receiver_name', $receiver_name);
        $stmt->bindParam(':receiver_phone', $receiver_phone);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':weight', $weight);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':service_type', $service_type);
        $stmt->bindParam(':special_instructions', $special_instructions);
        
        if ($stmt->execute()) {
            // Add to tracking history
            updateShipmentStatus($tracking_number, 'Pending', 'Booking Received', 'Shipment booked online');
            
            logActivity($_SESSION['user_id'], 'BOOK_SHIPMENT', "Booked shipment: $tracking_number");
            
            $_SESSION['success'] = "Shipment booked successfully! Your tracking number is: $tracking_number";
            header('Location: customer/shipment-details.php?tracking=' . $tracking_number);
            exit();
        }
    } catch (PDOException $e) {
        error_log("Booking error: " . $e->getMessage());
        $error = "System error occurred. Please try again later.";
    }
}
?>
<?php include("header.php");?>

<style>
    .booking-hero {
        background: linear-gradient(135deg, #1a237e, #29559b);
        color: white;
        padding: 120px 0 80px;
        text-align: center;
    }

    .booking-container {
        max-width: 800px;
        margin: 2rem auto;
        padding: 0 20px;
    }

    .booking-form {
        background: white;
        padding: 2.5rem;
        border-radius: 15px;
        box-shadow: 0 5px 25px rgba(41, 85, 155, 0.1);
    }

    .form-section {
        margin-bottom: 2.5rem;
        padding-bottom: 2rem;
        border-bottom: 2px solid #f0f0f0;
    }

    .form-section h3 {
        color: #1a237e;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 10px;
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

    .form-group input, .form-group select, .form-group textarea {
        width: 100%;
        padding: 12px;
        border: 2px solid #e3e8f0;
        border-radius: 6px;
        font-size: 1rem;
        transition: all 0.3s;
    }

    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        outline: none;
        border-color: #29559b;
        box-shadow: 0 0 0 3px rgba(41, 85, 155, 0.1);
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .price-preview {
        background: #e8f4fc;
        padding: 1.5rem;
        border-radius: 8px;
        margin: 1.5rem 0;
        text-align: center;
    }

    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="booking-hero">
    <div class="container">
        <h1>Book a Shipment</h1>
        <p style="font-size: 1.2rem; opacity: 0.9;">Fast, reliable shipping across the United States</p>
    </div>
</section>

<div class="booking-container">
    <div class="booking-form">
        <h2 style="color: #1a237e; text-align: center; margin-bottom: 2rem;">New Shipment Details</h2>
        
        <?php if (isset($error)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                ❌ <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="bookingForm">
            <!-- Sender Information -->
            <div class="form-section">
                <h3>📦 Sender Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="sender_name">Your Name *</label>
                        <input type="text" id="sender_name" name="sender_name" required 
                               value="<?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?>">
                    </div>
                    <div class="form-group">
                        <label for="sender_phone">Phone Number *</label>
                        <input type="tel" id="sender_phone" name="sender_phone" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="sender_address">Pickup Address *</label>
                    <textarea id="sender_address" name="sender_address" rows="3" required></textarea>
                </div>
            </div>

            <!-- Receiver Information -->
            <div class="form-section">
                <h3>🏠 Receiver Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="receiver_name">Receiver Name *</label>
                        <input type="text" id="receiver_name" name="receiver_name" required>
                    </div>
                    <div class="form-group">
                        <label for="receiver_phone">Receiver Phone *</label>
                        <input type="tel" id="receiver_phone" name="receiver_phone" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="receiver_address">Delivery Address *</label>
                    <textarea id="receiver_address" name="receiver_address" rows="3" required></textarea>
                </div>
            </div>

            <!-- Shipment Details -->
            <div class="form-section">
                <h3>📋 Shipment Details</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="weight">Weight (lbs) *</label>
                        <input type="number" id="weight" name="weight" min="0.1" step="0.1" required 
                               onchange="calculatePrice()">
                    </div>
                    <div class="form-group">
                        <label for="service_type">Service Type *</label>
                        <select id="service_type" name="service_type" required onchange="calculatePrice()">
                            <option value="standard">Standard (5-7 days) - $25 + $2.50/lb</option>
                            <option value="express">Express (2-3 days) - $45 + $4.50/lb</option>
                            <option value="priority">Priority (1 day) - $75 + $7.50/lb</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="description">Package Description *</label>
                    <input type="text" id="description" name="description" required 
                           placeholder="e.g., Electronics, Documents, Clothing...">
                </div>
                <div class="form-group">
                    <label for="special_instructions">Special Instructions</label>
                    <textarea id="special_instructions" name="special_instructions" rows="2" 
                              placeholder="Any special handling requirements..."></textarea>
                </div>
            </div>

            <!-- Price Preview -->
            <div class="price-preview" id="pricePreview" style="display: none;">
                <h4>Estimated Cost: <span id="estimatedPrice">$0.00</span></h4>
                <p id="deliveryEstimate"></p>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 1.1rem;">
                Book Shipment & Continue to Payment
            </button>
        </form>
    </div>
</div>

<script>
    function calculatePrice() {
        const weight = parseFloat(document.getElementById('weight').value) || 0;
        const service = document.getElementById('service_type').value;
        const pricePreview = document.getElementById('pricePreview');
        const estimatedPrice = document.getElementById('estimatedPrice');
        const deliveryEstimate = document.getElementById('deliveryEstimate');

        if (weight > 0) {
            // Simplified pricing calculation
            const basePrices = {
                'standard': { base: 25, rate: 2.5, days: '5-7 business days' },
                'express': { base: 45, rate: 4.5, days: '2-3 business days' },
                'priority': { base: 75, rate: 7.5, days: '1 business day' }
            };

            const serviceInfo = basePrices[service];
            const total = serviceInfo.base + (weight * serviceInfo.rate);

            estimatedPrice.textContent = '$' + total.toFixed(2);
            deliveryEstimate.textContent = 'Estimated delivery: ' + serviceInfo.days;
            pricePreview.style.display = 'block';
        } else {
            pricePreview.style.display = 'none';
        }
    }

    // Auto-calculate on page load if values exist
    document.addEventListener('DOMContentLoaded', function() {
        const weight = document.getElementById('weight').value;
        if (weight && weight > 0) {
            calculatePrice();
        }
    });
</script>

<?php include("footer.php");?>