    </main>

    <footer style="background: linear-gradient(135deg, #1a237e, #283593); color: white; padding: 3rem 0 1rem;">
        <div class="container">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; margin-bottom: 2rem;">
                <div>
                    <h3 style="color: #ffd700; margin-bottom: 1rem;">GlobalExpress Logistics</h3>
                    <p>Your trusted partner for reliable shipping and logistics solutions across the United States and worldwide.</p>
                    <div style="margin-top: 1rem;">
                        <span style="color: #ffd700;">★</span> Rated 4.8/5 by 10,000+ customers
                    </div>
                </div>
                
                <div>
                    <h4 style="color: #ffd700; margin-bottom: 1rem;">Quick Links</h4>
                    <ul style="list-style: none; padding: 0;">
                        <li><a href="index.php" style="color: white; text-decoration: none; line-height: 2;">Home</a></li>
                        <li><a href="services.php" style="color: white; text-decoration: none; line-height: 2;">Services</a></li>
                        <li><a href="pricing.php" style="color: white; text-decoration: none; line-height: 2;">Pricing</a></li>
                        <li><a href="track-shipment.php" style="color: white; text-decoration: none; line-height: 2;">Track Shipment</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 style="color: #ffd700; margin-bottom: 1rem;">Contact Info</h4>
                    <p>📞 1-800-GLOBAL-X (1-800-456-2259)</p>
                    <p>📧 support@globalexpress.com</p>
                    <p>🏢 123 Commerce Street, New York, NY 10001</p>
                    <p>🕒 Mon-Fri: 8AM-8PM EST | Sat: 9AM-5PM EST</p>
                </div>
                
                <div>
                    <h4 style="color: #ffd700; margin-bottom: 1rem;">Newsletter</h4>
                    <p>Subscribe for shipping tips and exclusive offers</p>
                    <form style="display: flex; gap: 10px; margin-top: 1rem;">
                        <input type="email" placeholder="Your email" style="padding: 10px; border: none; border-radius: 5px; flex: 1;">
                        <button type="submit" style="background: #ffd700; color: #1a237e; border: none; padding: 10px 15px; border-radius: 5px; font-weight: bold;">Subscribe</button>
                    </form>
                </div>
            </div>
            
            <div style="border-top: 1px solid #3949ab; padding-top: 2rem; text-align: center;">
                <p>&copy; 2024 GlobalExpress Logistics. All rights reserved. | 
                   <a href="privacy.php" style="color: #ffd700; text-decoration: none;">Privacy Policy</a> | 
                   <a href="terms.php" style="color: #ffd700; text-decoration: none;">Terms of Service</a></p>
                <p style="margin-top: 0.5rem; font-size: 0.9rem; opacity: 0.8;">
                    USDOT: 2857346 | MC: 987654 | FAA: GLEX123
                </p>
            </div>
        </div>
    </footer>

    <script>
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
</body>
</html>