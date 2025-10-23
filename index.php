<?php
// Start session and include configuration
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get statistics for display
$stats = [
    'total_shipments' => 12500,
    'on_time_rate' => 99.7,
    'states_served' => 50,
    'happy_customers' => 10000
];

// Get recent testimonials
$testimonials = [
    [
        'name' => 'Sarah Johnson',
        'company' => 'TechGadgets Inc.',
        'text' => 'GlobalExpress has revolutionized our supply chain. Their real-time tracking and reliable delivery have boosted our customer satisfaction by 40%.',
        'rating' => 5
    ],
    [
        'name' => 'Mike Rodriguez',
        'company' => 'Global Imports LLC',
        'text' => 'The customs clearance service saved us countless hours. Professional, efficient, and always on time. Highly recommended!',
        'rating' => 5
    ],
    [
        'name' => 'Emily Chen',
        'company' => 'Fashion Forward',
        'text' => 'Their overnight shipping service is a game-changer for our time-sensitive fashion deliveries. Never missed a deadline!',
        'rating' => 5
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GlobalExpress - Premium Logistics & Shipping Services</title>
    <style>
        /* ===== RESET & BASE STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #1a237e;
            --secondary-color: #29559b;
            --accent-color: #ffd700;
            --text-color: #333;
            --text-light: #666;
            --background-light: #f8f9fa;
            --white: #ffffff;
            --border-color: #e3e8f0;
            --success-color: #28a745;
            --error-color: #dc3545;
            --warning-color: #ffc107;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: var(--background-light);
            overflow-x: hidden;
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        /* ===== RESPONSIVE GRID SYSTEM ===== */
        .grid {
            display: grid;
            gap: 2rem;
        }

        .grid-2 { grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
        .grid-3 { grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); }
        .grid-4 { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }

        /* ===== HERO SECTION ===== */
        .hero {
            background: linear-gradient(rgba(25, 35, 126, 0.8), rgba(41, 85, 155, 0.8)), url('https://images.unsplash.com/photo-1566576721346-d4a3b4eaeb55?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80');
            background-size: cover;
            background-position: center;
            color: var(--white);
            padding: 120px 0 80px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" fill="white" opacity="0.1"><path d="M50 0L100 50L50 100L0 50Z"/></svg>');
            background-size: 200px;
            animation: float 20s infinite linear;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h1 {
            font-size: clamp(2.5rem, 5vw, 3.5rem);
            margin-bottom: 1rem;
            animation: fadeInUp 1s ease;
            background: linear-gradient(135deg, var(--white), #e3f2fd);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1.2;
        }

        .hero p {
            font-size: clamp(1.1rem, 2.5vw, 1.3rem);
            margin-bottom: 2rem;
            animation: fadeInUp 1s ease 0.2s both;
            opacity: 0.9;
            line-height: 1.6;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            position: relative;
        }

        .btn {
            padding: clamp(12px, 3vw, 15px) clamp(25px, 4vw, 35px);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
            font-size: clamp(1rem, 2vw, 1.1rem);
            position: relative;
            overflow: hidden;
            text-align: center;
            min-width: 140px;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            color: var(--white);
            box-shadow: 0 4px 15px rgba(41, 85, 155, 0.3);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(41, 85, 155, 0.4);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: var(--white);
            border: 2px solid var(--white);
            backdrop-filter: blur(10px);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-3px);
        }

        /* ===== STATISTICS SECTION ===== */
        .stats-section {
            background: linear-gradient(135deg, var(--primary-color), #283593);
            color: var(--white);
            padding: clamp(3rem, 5vw, 4rem) 0;
            position: relative;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr));
            gap: clamp(1rem, 3vw, 2rem);
            text-align: center;
        }

        .stat-item {
            padding: clamp(1.5rem, 3vw, 2rem);
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.3s;
        }

        .stat-item:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: clamp(2rem, 5vw, 3rem);
            font-weight: bold;
            color: var(--accent-color);
            display: block;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: clamp(0.9rem, 2vw, 1.1rem);
            opacity: 0.9;
        }

        /* ===== TRACKING WIDGET ===== */
        .tracking-section {
            padding: clamp(3rem, 5vw, 4rem) 0;
            background: var(--background-light);
        }

        .tracking-widget {
            background: var(--white);
            padding: clamp(2rem, 4vw, 3rem);
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(41, 85, 155, 0.1);
            max-width: min(700px, 100%);
            margin: 0 auto;
            position: relative;
            border: 1px solid var(--border-color);
        }

        .tracking-widget::before {
            content: '';
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: min(100px, 80%);
            height: 10px;
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            border-radius: 5px;
        }

        .tracking-widget h3 {
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            text-align: center;
            font-size: clamp(1.5rem, 3vw, 1.8rem);
            font-weight: 700;
        }

        .track-input {
            display: flex;
            gap: clamp(0.5rem, 2vw, 1rem);
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .track-input input {
            flex: 1;
            min-width: 200px;
            padding: clamp(12px, 3vw, 16px);
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: clamp(1rem, 2vw, 1.1rem);
            background: #fafbfc;
            transition: all 0.3s;
        }

        .track-input input:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(41, 85, 155, 0.1);
            background: var(--white);
        }

        .track-input button {
            padding: clamp(12px, 3vw, 16px) clamp(20px, 3vw, 30px);
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            color: var(--white);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: clamp(1rem, 2vw, 1.1rem);
            white-space: nowrap;
            min-width: 120px;
        }

        .track-input button:hover {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            transform: translateY(-2px);
        }

        /* ===== QUOTE CALCULATOR ===== */
        .quote-calculator {
            background: var(--white);
            padding: clamp(3rem, 5vw, 5rem) 0;
        }

        .calculator-form {
            background: linear-gradient(135deg, var(--background-light), var(--white));
            padding: clamp(2rem, 4vw, 3rem);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(41, 85, 155, 0.1);
            border: 1px solid var(--border-color);
        }

        .section-title {
            text-align: center;
            margin-bottom: clamp(2rem, 4vw, 3rem);
        }

        .section-title h2 {
            color: var(--primary-color);
            font-size: clamp(2rem, 4vw, 2.8rem);
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1.2;
        }

        .section-title p {
            color: var(--text-light);
            font-size: clamp(1rem, 2vw, 1.2rem);
            max-width: min(600px, 90%);
            margin: 0 auto;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: clamp(1rem, 2vw, 1.5rem);
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--primary-color);
            font-size: clamp(1rem, 2vw, 1.1rem);
        }

        .form-group select,
        .form-group input {
            width: 100%;
            padding: clamp(12px, 3vw, 14px);
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: clamp(1rem, 2vw, 1.1rem);
            background: var(--white);
            transition: all 0.3s;
        }

        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(41, 85, 155, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(250px, 100%), 1fr));
            gap: clamp(1rem, 2vw, 1.5rem);
        }

        .quote-result {
            background: linear-gradient(135deg, #e8f4fc, #f0f8ff);
            padding: clamp(1.5rem, 3vw, 2rem);
            border-radius: 12px;
            margin-top: clamp(1rem, 2vw, 2rem);
            display: none;
            border-left: 5px solid var(--secondary-color);
            animation: slideDown 0.5s ease;
        }

        /* ===== SERVICES ===== */
        .services {
            padding: clamp(3rem, 5vw, 5rem) 0;
            background: linear-gradient(135deg, var(--background-light), #e3f2fd);
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr));
            gap: clamp(1.5rem, 3vw, 2.5rem);
        }

        .service-card {
            background: var(--white);
            padding: clamp(2rem, 4vw, 3rem) clamp(1.5rem, 3vw, 2rem);
            border-radius: 20px;
            text-align: center;
            transition: all 0.4s;
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(41, 85, 155, 0.1), transparent);
            transition: left 0.6s;
        }

        .service-card:hover::before {
            left: 100%;
        }

        .service-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(41, 85, 155, 0.15);
            border-color: var(--secondary-color);
        }

        .service-icon {
            font-size: clamp(3rem, 6vw, 4rem);
            margin-bottom: clamp(1rem, 2vw, 2rem);
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: inline-block;
        }

        .service-card h3 {
            color: var(--primary-color);
            margin-bottom: clamp(1rem, 2vw, 1.5rem);
            font-size: clamp(1.3rem, 3vw, 1.5rem);
            font-weight: 700;
            line-height: 1.3;
        }

        .service-card p {
            color: var(--text-light);
            line-height: 1.7;
            font-size: clamp(1rem, 2vw, 1.1rem);
            margin-bottom: clamp(1rem, 2vw, 1.5rem);
        }

        .service-features {
            list-style: none;
            padding: 0;
            margin: clamp(1rem, 2vw, 1.5rem) 0;
            text-align: left;
        }

        .service-features li {
            padding: 0.5rem 0;
            color: var(--text-light);
            position: relative;
            padding-left: 25px;
            font-size: clamp(0.9rem, 2vw, 1rem);
        }

        .service-features li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: var(--success-color);
            font-weight: bold;
        }

        /* ===== TESTIMONIALS ===== */
        .testimonials {
            padding: clamp(3rem, 5vw, 5rem) 0;
            background: var(--white);
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr));
            gap: clamp(1.5rem, 3vw, 2rem);
        }

        .testimonial-card {
            background: var(--background-light);
            padding: clamp(2rem, 4vw, 2.5rem);
            border-radius: 15px;
            border-left: 5px solid var(--secondary-color);
            position: relative;
        }

        .testimonial-card::before {
            content: '"';
            font-size: clamp(3rem, 6vw, 4rem);
            color: var(--secondary-color);
            position: absolute;
            top: 10px;
            left: 20px;
            opacity: 0.2;
        }

        .testimonial-text {
            font-size: clamp(1rem, 2vw, 1.1rem);
            line-height: 1.7;
            margin-bottom: clamp(1rem, 2vw, 1.5rem);
            color: var(--text-light);
            font-style: italic;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: clamp(0.75rem, 2vw, 1rem);
            flex-wrap: wrap;
        }

        .author-avatar {
            width: clamp(40px, 8vw, 50px);
            height: clamp(40px, 8vw, 50px);
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-weight: bold;
            font-size: clamp(1rem, 2vw, 1.2rem);
            flex-shrink: 0;
        }

        .author-info h4 {
            color: var(--primary-color);
            margin-bottom: 0.2rem;
            font-size: clamp(1rem, 2vw, 1.1rem);
        }

        .author-info p {
            color: var(--text-light);
            font-size: clamp(0.8rem, 2vw, 0.9rem);
        }

        .rating {
            color: var(--accent-color);
            margin-top: 0.5rem;
            font-size: clamp(0.9rem, 2vw, 1rem);
        }

        /* ===== PARTNERS SECTION ===== */
        .partners {
            padding: clamp(2rem, 4vw, 3rem) 0;
            background: var(--background-light);
            border-top: 1px solid var(--border-color);
        }

        .partners-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(120px, 100%), 1fr));
            gap: clamp(1rem, 3vw, 2rem);
            align-items: center;
            opacity: 0.6;
        }

        .partner-logo {
            text-align: center;
            font-size: clamp(1.5rem, 3vw, 2rem);
            font-weight: bold;
            color: var(--secondary-color);
            padding: clamp(0.5rem, 2vw, 1rem);
        }

        /* ===== AMERICAN FLAG ELEMENT ===== */
        .usa-flag {
            display: inline-block;
            width: clamp(20px, 4vw, 28px);
            height: clamp(12px, 3vw, 16px);
            background: linear-gradient(90deg, 
                #b22234 0%, #b22234 40%, 
                #ffffff 40%, #ffffff 44%, 
                #3c3b6e 44%, #3c3b6e 48%, 
                #ffffff 48%, #ffffff 100%);
            margin-right: clamp(8px, 2vw, 12px);
            vertical-align: middle;
            border: 1px solid #ddd;
            border-radius: 2px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        /* ===== ANIMATIONS ===== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }

        /* ===== RESPONSIVE BREAKPOINTS ===== */
        /* Mobile First Approach */

        /* Small devices (landscape phones, 576px and up) */
        @media (min-width: 576px) {
            .container {
                width: 85%;
            }
            
            .hero-buttons {
                flex-direction: row;
            }
            
            .track-input {
                flex-wrap: nowrap;
            }
        }

        /* Medium devices (tablets, 768px and up) */
        @media (min-width: 768px) {
            .container {
                width: 80%;
            }
            
            .hero {
                padding: 140px 0 100px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
            }
            
            .form-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Large devices (desktops, 992px and up) */
        @media (min-width: 992px) {
            .container {
                width: 90%;
                max-width: 1200px;
            }
            
            .hero {
                padding: 160px 0 120px;
            }
            
            .services-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            
            .testimonials-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* Extra large devices (large desktops, 1200px and up) */
        @media (min-width: 1200px) {
            .hero h1 {
                font-size: 3.5rem;
            }
            
            .hero p {
                font-size: 1.3rem;
            }
        }

        /* ===== TOUCH DEVICE OPTIMIZATIONS ===== */
        @media (hover: none) and (pointer: coarse) {
            .service-card:hover {
                transform: none;
            }
            
            .stat-item:hover {
                transform: none;
            }
            
            .btn:hover {
                transform: none;
            }
            
            /* Increase tap targets for mobile */
            .btn {
                min-height: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .form-group select,
            .form-group input {
                min-height: 44px;
            }
        }

        /* ===== HIGH DPI DISPLAYS ===== */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .hero {
                background-image: linear-gradient(rgba(25, 35, 126, 0.8), rgba(41, 85, 155, 0.8)), url('https://images.unsplash.com/photo-1566576721346-d4a3b4eaeb55?ixlib=rb-4.0.3&auto=format&fit=crop&w=4000&q=80');
            }
        }

        /* ===== PRINT STYLES ===== */
        @media print {
            .hero-buttons,
            .tracking-widget::before,
            .service-card::before {
                display: none;
            }
            
            .hero {
                background: var(--primary-color);
                color: var(--white);
            }
            
            .service-card {
                break-inside: avoid;
                box-shadow: none;
                border: 1px solid #ccc;
            }
        }

        /* ===== REDUCED MOTION ===== */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* ===== DARK MODE SUPPORT ===== */
        @media (prefers-color-scheme: dark) {
            :root {
                --text-color: #e0e0e0;
                --text-light: #b0b0b0;
                --background-light: #1a1a1a;
                --white: #2d2d2d;
                --border-color: #404040;
            }
            
            .service-card,
            .tracking-widget,
            .calculator-form,
            .testimonial-card {
                background: var(--white);
            }
        }

        /* ===== ACCESSIBILITY ===== */
        @media (prefers-contrast: high) {
            :root {
                --primary-color: #0000ff;
                --secondary-color: #0000cc;
                --accent-color: #ffff00;
            }
        }

        /* ===== ORIENTATION SPECIFIC ===== */
        @media (orientation: landscape) and (max-height: 500px) {
            .hero {
                padding: 100px 0 60px;
                min-height: 100vh;
            }
            
            .hero h1 {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include("header.php");?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1><span class="usa-flag"></span>Premium Logistics & Shipping Services</h1>
                <p>Fast, reliable, and secure shipping solutions across the United States and worldwide. Trusted by 10,000+ businesses since 1995.</p>
                <div class="hero-buttons">
                    <a href="book-shipment.php" class="btn btn-primary">Book Shipment Now</a>
                    <a href="#quote-calculator" class="btn btn-secondary">Get Instant Quote</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($stats['total_shipments']); ?>+</span>
                    <span class="stat-label">Shipments Delivered</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $stats['on_time_rate']; ?>%</span>
                    <span class="stat-label">On-Time Delivery Rate</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $stats['states_served']; ?></span>
                    <span class="stat-label">States Served</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($stats['happy_customers']); ?>+</span>
                    <span class="stat-label">Happy Customers</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Tracking Widget -->
    <section class="tracking-section">
        <div class="container">
            <div class="tracking-widget">
                <h3>Track Your Shipment</h3>
                <div class="track-input">
                    <input type="text" id="trackingNumber" placeholder="Enter tracking number (e.g., USNY123456)" maxlength="12" aria-label="Tracking Number">
                    <button onclick="trackShipment()" aria-label="Track Shipment">Track Shipment</button>
                </div>
                <div id="trackingResult" style="margin-top: 1rem; display: none;" role="alert"></div>
                <div style="text-align: center; margin-top: 1rem;">
                    <small style="color: var(--text-light);">Need help? Call 1-800-456-2259 or <a href="contact.php" style="color: var(--secondary-color);">contact support</a></small>
                </div>
            </div>
        </div>
    </section>

    <!-- Quote Calculator -->
    <section class="quote-calculator" id="quote-calculator">
        <div class="container">
            <div class="section-title">
                <h2>Get Instant Quote</h2>
                <p>Calculate your shipping cost in seconds with our transparent pricing calculator</p>
            </div>
            
            <div class="calculator-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="origin">From</label>
                        <select id="origin" aria-label="Origin City">
                            <option value="">Select Origin</option>
                            <option value="new-york">New York, NY</option>
                            <option value="los-angeles">Los Angeles, CA</option>
                            <option value="chicago">Chicago, IL</option>
                            <option value="houston">Houston, TX</option>
                            <option value="miami">Miami, FL</option>
                            <option value="london">London, UK</option>
                            <option value="tokyo">Tokyo, Japan</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="destination">To</label>
                        <select id="destination" aria-label="Destination City">
                            <option value="">Select Destination</option>
                            <option value="los-angeles">Los Angeles, CA</option>
                            <option value="new-york">New York, NY</option>
                            <option value="chicago">Chicago, IL</option>
                            <option value="houston">Houston, TX</option>
                            <option value="miami">Miami, FL</option>
                            <option value="london">London, UK</option>
                            <option value="tokyo">Tokyo, Japan</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="weight">Weight (lbs)</label>
                        <input type="number" id="weight" min="0.1" step="0.1" placeholder="e.g., 12.5" aria-label="Package Weight">
                    </div>
                    
                    <div class="form-group">
                        <label for="service">Service Type</label>
                        <select id="service" aria-label="Service Type">
                            <option value="standard">Standard (5-7 days)</option>
                            <option value="express">Express (2-3 days)</option>
                            <option value="priority">Priority (1 day)</option>
                            <option value="overnight">Overnight</option>
                        </select>
                    </div>
                </div>
                
                <button onclick="calculateQuote()" class="btn-primary" style="width: 100%; margin-top: 1rem; padding: 16px; font-size: 1.1rem;">Calculate Shipping Cost</button>
                
                <div id="quoteResult" class="quote-result">
                    <h4>Estimated Cost: <span id="estimatedCost">$0.00</span></h4>
                    <p id="deliveryTime"></p>
                    <p style="margin-top: 8px; font-size: 0.9rem; color: var(--text-light);">All prices in USD. Final cost may vary based on actual dimensions. <a href="pricing.php" style="color: var(--secondary-color);">View detailed pricing</a></p>
                    <button onclick="location.href='book-shipment.php'" class="btn-primary" style="margin-top: 1rem; padding: 12px 24px;">Book This Shipment</button>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services">
        <div class="container">
            <div class="section-title">
                <h2>Our Premium Services</h2>
                <p>Comprehensive logistics solutions tailored to your business needs</p>
            </div>
            
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon" aria-hidden="true">✈️</div>
                    <h3>Air Freight</h3>
                    <p>Fast and efficient air cargo services with real-time tracking and temperature control.</p>
                    <ul class="service-features">
                        <li>Next flight out options</li>
                        <li>International coverage</li>
                        <li>Priority handling</li>
                        <li>Customs clearance</li>
                    </ul>
                </div>
                
                <div class="service-card">
                    <div class="service-icon" aria-hidden="true">🚚</div>
                    <h3>Ground Shipping</h3>
                    <p>Reliable ground transportation across all 50 states with flexible options.</p>
                    <ul class="service-features">
                        <li>LTL & FTL options</li>
                        <li>White glove service</li>
                        <li>Regional coverage</li>
                        <li>Real-time tracking</li>
                    </ul>
                </div>
                
                <div class="service-card">
                    <div class="service-icon" aria-hidden="true">🌎</div>
                    <h3>International</h3>
                    <p>Seamless global logistics with expert customs brokerage and documentation.</p>
                    <ul class="service-features">
                        <li>150+ countries</li>
                        <li>Duty management</li>
                        <li>Multi-language support</li>
                        <li>Compliance assurance</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials">
        <div class="container">
            <div class="section-title">
                <h2>What Our Customers Say</h2>
                <p>Join thousands of satisfied businesses that trust GlobalExpress</p>
            </div>
            
            <div class="testimonials-grid">
                <?php foreach ($testimonials as $testimonial): ?>
                <div class="testimonial-card">
                    <div class="testimonial-text"><?php echo $testimonial['text']; ?></div>
                    <div class="testimonial-author">
                        <div class="author-avatar" aria-hidden="true"><?php echo substr($testimonial['name'], 0, 1); ?></div>
                        <div class="author-info">
                            <h4><?php echo $testimonial['name']; ?></h4>
                            <p><?php echo $testimonial['company']; ?></p>
                            <div class="rating" aria-label="<?php echo $testimonial['rating']; ?> out of 5 stars">
                                <?php echo str_repeat('★', $testimonial['rating']); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Partners Section -->
    <section class="partners">
        <div class="container">
            <div class="partners-grid">
                <div class="partner-logo">AMAZON</div>
                <div class="partner-logo">WALMART</div>
                <div class="partner-logo">TARGET</div>
                <div class="partner-logo">BEST BUY</div>
                <div class="partner-logo">HOME DEPOT</div>
            </div>
        </div>
    </section>

    <?php include("footer.php");?>

    <script>
        // Enhanced responsive functionality
        function trackShipment() {
            const trackingNumber = document.getElementById('trackingNumber').value.trim().toUpperCase();
            const resultDiv = document.getElementById('trackingResult');
            const trackButton = document.querySelector('.track-input button');
            
            if (!trackingNumber) {
                showResult('error', 'Please enter a tracking number');
                return;
            }
            
            if (!trackingNumber.match(/^US[A-Z]{2}\d{6,8}$/)) {
                showResult('warning', 'Please enter a valid tracking number (e.g., USNY123456)');
                return;
            }
            
            // Show loading state
            trackButton.innerHTML = '⏳ Tracking...';
            trackButton.disabled = true;
            
            setTimeout(() => {
                const sampleStatus = {
                    'USNY123456': { status: 'In Transit', location: 'Chicago Distribution Center', eta: '2024-12-28' },
                    'USLA789012': { status: 'Out for Delivery', location: 'Los Angeles, CA', eta: '2024-12-24' },
                    'USCH345678': { status: 'Delivered', location: 'Miami, FL', date: '2024-12-20' },
                    'USTX901234': { status: 'Customs Clearance', location: 'New York Customs', eta: '2024-12-26' }
                };
                
                if (sampleStatus[trackingNumber]) {
                    const shipment = sampleStatus[trackingNumber];
                    showResult('success', `
                        <h4 style="color: #155724; margin-bottom: 10px;">✅ Shipment Found: ${trackingNumber}</h4>
                        <p style="margin: 8px 0;"><strong>Status:</strong> ${shipment.status}</p>
                        <p style="margin: 8px 0;"><strong>Location:</strong> ${shipment.location}</p>
                        ${shipment.eta ? `<p style="margin: 8px 0;"><strong>ETA:</strong> ${new Date(shipment.eta).toLocaleDateString()}</p>` : ''}
                        <a href="track-shipment.php?tracking=${trackingNumber}" style="display: inline-block; margin-top: 15px; padding: 10px 20px; background: var(--secondary-color); color: white; text-decoration: none; border-radius: 5px; font-weight: 600;">View Full Details</a>
                    `);
                } else {
                    showResult('error', 'Tracking number not found. Please check the number or contact support at 1-800-456-2259');
                }
                
                trackButton.innerHTML = 'Track Shipment';
                trackButton.disabled = false;
            }, 1500);
        }

        function showResult(type, message) {
            const resultDiv = document.getElementById('trackingResult');
            const colors = {
                success: { bg: '#d4edda', border: '#28a745', text: '#155724' },
                error: { bg: '#f8d7da', border: '#dc3545', text: '#721c24' },
                warning: { bg: '#fff3cd', border: '#ffc107', text: '#856404' }
            };
            
            resultDiv.innerHTML = `<div style="background: ${colors[type].bg}; color: ${colors[type].text}; padding: 15px; border-radius: 8px; border-left: 4px solid ${colors[type].border}; animation: slideDown 0.3s ease;">${message}</div>`;
            resultDiv.style.display = 'block';
            
            // Auto-hide after 10 seconds
            setTimeout(() => {
                resultDiv.style.display = 'none';
            }, 10000);
        }

        function calculateQuote() {
            const origin = document.getElementById('origin').value;
            const destination = document.getElementById('destination').value;
            const weight = parseFloat(document.getElementById('weight').value);
            const service = document.getElementById('service').value;
            const resultDiv = document.getElementById('quoteResult');
            
            if (!origin || !destination || !weight || weight <= 0) {
                showResult('error', 'Please fill all fields correctly');
                return;
            }
            
            const prices = calculateShippingPrice(weight, origin, destination, service);
            document.getElementById('estimatedCost').textContent = '$' + prices.total.toLocaleString('en-US', {minimumFractionDigits: 2});
            document.getElementById('deliveryTime').textContent = 'Estimated delivery: ' + prices.deliveryTime;
            
            resultDiv.style.display = 'block';
            resultDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function calculateShippingPrice(weight, origin, destination, service) {
            const basePrices = {
                'standard': { base: 25, rate: 2.5, days: '5-7 business days' },
                'express': { base: 45, rate: 4.5, days: '2-3 business days' },
                'priority': { base: 75, rate: 7.5, days: '1 business day' },
                'overnight': { base: 100, rate: 10, days: 'Next business day' }
            };
            
            const isInternational = origin.includes('london') || origin.includes('tokyo') || 
                                  destination.includes('london') || destination.includes('tokyo');
            const multiplier = isInternational ? 2.5 : 1;
            
            const serviceInfo = basePrices[service];
            const total = (serviceInfo.base + (weight * serviceInfo.rate)) * multiplier;
            
            return {
                total: Math.round(total * 100) / 100,
                deliveryTime: serviceInfo.days
            };
        }

        // Responsive event handlers
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-format tracking number
            document.getElementById('trackingNumber').addEventListener('input', function(e) {
                this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            });
            
            // Enter key support
            document.getElementById('trackingNumber').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') trackShipment();
            });
            
            // Weight validation
            document.getElementById('weight').addEventListener('input', function(e) {
                if (this.value < 0.1) this.value = 0.1;
            });
            
            // Responsive animations
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });
            
            document.querySelectorAll('.service-card, .testimonial-card').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'all 0.6s ease';
                observer.observe(el);
            });
            
            // Mobile menu toggle (if needed)
            
            // Initial setup and window resize handler
            setupMobileMenu();
            window.addEventListener('resize', setupMobileMenu);
            
            // Pre-populate form
            document.getElementById('origin').value = 'new-york';
            document.getElementById('destination').value = 'los-angeles';
            document.getElementById('weight').value = '15';
            document.getElementById('service').value = 'standard';
        });

        // Touch device optimizations
        if ('ontouchstart' in window) {
            document.body.classList.add('touch-device');
            
            // Increase tap target sizes
            const tapTargets = document.querySelectorAll('.btn, .service-card, .stat-item');
            tapTargets.forEach(target => {
                target.style.minHeight = '44px';
                target.style.cursor = 'pointer';
            });
        }
    </script>
</body>
</html>