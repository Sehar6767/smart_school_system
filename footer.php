<?php
// footer.php
?>
</div> <!-- Close main-content -->
</div> <!-- Close container -->

<!-- Footer Section -->
<footer class="footer">
    <div class="footer-content">
        <div class="footer-grid">
            <div class="footer-column">
                <div class="footer-logo">
                    <div class="logo-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="logo-text">
                        <h3>Smart School</h3>
                        <p>Excellence in Education Since 1995</p>
                    </div>
                </div>
                <p class="footer-description">
                    We are committed to providing quality education and nurturing future leaders through innovative teaching methods and modern facilities.
                </p>
                <div class="social-icons">
                    <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-youtube"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>

            <div class="footer-column">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="index.php"><i class="fas fa-chevron-right"></i> Home</a></li>
                    <li><a href="about.php"><i class="fas fa-chevron-right"></i> About Us</a></li>
                    <li><a href="academics.php"><i class="fas fa-chevron-right"></i> Academics</a></li>
                    <li><a href="admissions.php"><i class="fas fa-chevron-right"></i> Admissions</a></li>
                    <li><a href="contact.php"><i class="fas fa-chevron-right"></i> Contact</a></li>
                </ul>
            </div>

            <div class="footer-column">
                <h4>Important Links</h4>
                <ul class="footer-links">
                    <li><a href="parent_portal.php"><i class="fas fa-chevron-right"></i> Parent Portal</a></li>
                    <li><a href="student_portal.php"><i class="fas fa-chevron-right"></i> Student Portal</a></li>
                    <li><a href="staff_portal.php"><i class="fas fa-chevron-right"></i> Staff Portal</a></li>
                    <li><a href="results.php"><i class="fas fa-chevron-right"></i> Results</a></li>
                    <li><a href="gallery.php"><i class="fas fa-chevron-right"></i> Gallery</a></li>
                </ul>
            </div>

            <div class="footer-column">
                <h4>Contact Info</h4>
                <div class="contact-info">
                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <strong>Address</strong>
                            <p>123 Education Street, Karachi, Pakistan</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <strong>Phone</strong>
                            <p>+92 21 12345678</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <strong>Email</strong>
                            <p>info@smartschool.edu.pk</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <strong>Office Hours</strong>
                            <p>Mon - Fri: 8:00 AM - 4:00 PM</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="copyright">
                <p>&copy; <?php echo date('Y'); ?> Smart School Management System. All rights reserved.</p>
                <p>Designed with <i class="fas fa-heart" style="color: #ef4444;"></i> for better education</p>
            </div>
            <div class="footer-links-bottom">
                <a href="privacy.php">Privacy Policy</a>
                <a href="terms.php">Terms of Service</a>
                <a href="sitemap.php">Sitemap</a>
            </div>
        </div>
    </div>
</footer>

<style>
    /* ========== FOOTER STYLES ========== */
    .footer {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        color: white;
        padding: 60px 0 20px;
        margin-top: auto;
    }

    .footer-content {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 20px;
    }

    .footer-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 40px;
        margin-bottom: 40px;
    }

    .footer-column h4 {
        color: white;
        margin-bottom: 25px;
        font-size: 1.3rem;
        position: relative;
        padding-bottom: 10px;
    }

    .footer-column h4::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: 0;
        width: 50px;
        height: 3px;
        background: var(--primary);
        border-radius: 2px;
    }

    .footer-logo {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
    }

    .footer-logo .logo-icon {
        width: 50px;
        height: 50px;
        background: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 1.5rem;
    }

    .footer-logo .logo-text h3 {
        color: white;
        margin: 0;
        font-size: 1.5rem;
    }

    .footer-logo .logo-text p {
        color: #94a3b8;
        font-size: 0.9rem;
        margin: 5px 0 0;
    }

    .footer-description {
        color: #94a3b8;
        line-height: 1.7;
        margin-bottom: 25px;
        font-size: 0.95rem;
    }

    .social-icons {
        display: flex;
        gap: 15px;
    }

    .social-icon {
        width: 40px;
        height: 40px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        text-decoration: none;
        transition: all 0.3s;
    }

    .social-icon:hover {
        background: var(--primary);
        transform: translateY(-3px);
    }

    .footer-links {
        list-style: none;
    }

    .footer-links li {
        margin-bottom: 12px;
    }

    .footer-links a {
        color: #94a3b8;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s;
        font-size: 0.95rem;
    }

    .footer-links a:hover {
        color: white;
        transform: translateX(5px);
    }

    .footer-links a i {
        font-size: 0.8rem;
        color: var(--primary);
    }

    .contact-info {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .contact-item {
        display: flex;
        gap: 15px;
        align-items: flex-start;
    }

    .contact-item i {
        color: var(--primary);
        font-size: 1.2rem;
        margin-top: 3px;
    }

    .contact-item div {
        flex: 1;
    }

    .contact-item strong {
        display: block;
        color: white;
        font-size: 0.9rem;
        margin-bottom: 5px;
    }

    .contact-item p {
        color: #94a3b8;
        font-size: 0.9rem;
        line-height: 1.5;
        margin: 0;
    }

    .footer-bottom {
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        padding-top: 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .copyright {
        color: #94a3b8;
        font-size: 0.9rem;
    }

    .copyright p {
        margin-bottom: 5px;
    }

    .footer-links-bottom {
        display: flex;
        gap: 30px;
    }

    .footer-links-bottom a {
        color: #94a3b8;
        text-decoration: none;
        font-size: 0.9rem;
        transition: color 0.3s;
    }

    .footer-links-bottom a:hover {
        color: white;
    }

    /* ========== RESPONSIVE FOOTER ========== */
    @media (max-width: 992px) {
        .footer-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 40px 30px;
        }
    }

    @media (max-width: 768px) {
        .footer-grid {
            grid-template-columns: 1fr;
            gap: 40px;
        }

        .footer-bottom {
            flex-direction: column;
            text-align: center;
            gap: 20px;
        }

        .footer-links-bottom {
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
        }
    }
</style>

<script>
    // Mobile Menu Toggle
    document.getElementById('mobileMenuBtn').addEventListener('click', function() {
        document.getElementById('navMenu').classList.toggle('show');
    });

    // Close mobile menu when clicking outside
    document.addEventListener('click', function(event) {
        const navMenu = document.getElementById('navMenu');
        const mobileBtn = document.getElementById('mobileMenuBtn');

        if (!navMenu.contains(event.target) && !mobileBtn.contains(event.target)) {
            navMenu.classList.remove('show');
        }
    });

    // Active link highlighting
    document.addEventListener('DOMContentLoaded', function() {
        const currentPage = window.location.pathname.split('/').pop();
        const navLinks = document.querySelectorAll('.nav-link');

        navLinks.forEach(link => {
            if (link.getAttribute('href') === currentPage) {
                link.classList.add('active');
            }
        });
    });
</script>
</body>

</html>