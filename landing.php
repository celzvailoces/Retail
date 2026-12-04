<?php
if (!function_exists('current_user')) {
    require_once __DIR__ . '/config.php';
}
$loggedIn = (bool)current_user();
$demoAvailable = !$loggedIn && is_file(__DIR__ . '/demo.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="RetailHubPh provides smart solutions for retail stores and small businesses.">
    <title>RetailHubPh | Retail & Small Business</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Flaticon Uicons -->
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css">

    <style>
        :root {
            --primary: #174c3c;
            --primary-dark: #10372c;
            --accent: #e8a94c;
            --light: #f8f7f2;
            --white: #ffffff;
            --dark: #202923;
            --gray: #69736d;
            --border: #e8e8df;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            scroll-behavior: smooth;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--light);
            color: var(--dark);
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        button, input, textarea {
            font: inherit;
        }

        /* NAVIGATION */

        header {
            position: fixed;
            width: 100%;
            top: 0;
            left: 0;
            z-index: 1000;
            background: rgba(248,247,242,.95);
            backdrop-filter: blur(15px);
            border-bottom: 1px solid var(--border);
        }

        nav {
            max-width: 1200px;
            height: 80px;
            padding: 0 25px;
            margin: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 26px;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -1px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .logo-img-icon {
            height: 34px;
            width: auto;
            object-fit: contain;
            flex-shrink: 0;
        }

        .logo-img-text {
            height: 24px;
            width: auto;
            object-fit: contain;
            max-width: 170px;
            flex-shrink: 0;
        }

        .logo span {
            color: var(--accent);
        }

        .nav-links {
            display: flex;
            gap: 35px;
            list-style: none;
        }

        .nav-links a {
            font-size: 14px;
            font-weight: 600;
            transition: .3s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: var(--accent);
        }

        .nav-btn {
            background: var(--primary);
            color: white;
            padding: 12px 23px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 700;
            transition: .3s;
        }

        .nav-btn:hover {
            background: var(--accent);
            color: var(--dark);
        }

        .menu-toggle {
            display: none;
            font-size: 25px;
            cursor: pointer;
            border: none;
            background: none;
            color: var(--primary);
        }

        /* HERO */

        .hero {
            min-height: 720px;
            padding: 150px 25px 90px;
            display: flex;
            align-items: center;
            background:
                linear-gradient(90deg, rgba(15,45,34,.90), rgba(15,45,34,.35)),
                url('https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=1800&q=85');
            background-size: cover;
            background-position: center;
            color: white;
        }

        .hero-content {
            max-width: 1200px;
            width: 100%;
            margin: auto;
        }

        .hero-label {
            color: var(--accent);
            font-weight: 800;
            letter-spacing: 3px;
            font-size: 12px;
            margin-bottom: 25px;
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(45px, 6vw, 76px);
            line-height: 1.12;
            max-width: 750px;
            margin-bottom: 25px;
        }

        .hero h1 span {
            color: var(--accent);
        }

        .hero p {
            max-width: 560px;
            color: #e3e9e4;
            line-height: 1.8;
            font-size: 16px;
            margin-bottom: 35px;
        }

        .hero-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px 28px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 14px;
            transition: .3s;
        }

        .btn-primary {
            background: var(--accent);
            color: var(--dark);
        }

        .btn-primary:hover {
            background: white;
            transform: translateY(-4px);
        }

        .btn-outline {
            border: 1px solid white;
            color: white;
        }

        .btn-outline:hover {
            background: white;
            color: var(--primary);
        }

        /* GENERAL SECTIONS */

        section {
            padding: 100px 25px;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .section-heading {
            text-align: center;
            max-width: 650px;
            margin: 0 auto 55px;
        }

        .section-heading small {
            color: var(--accent);
            font-weight: 800;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .section-heading h2 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(32px, 4vw, 46px);
            margin: 15px 0;
            color: var(--primary);
        }

        .section-heading p {
            color: var(--gray);
            line-height: 1.8;
        }

        /* ABOUT */

        .about {
            background: white;
        }

        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 70px;
            align-items: center;
        }

        .about-image {
            height: 450px;
            border-radius: 20px;
            overflow: hidden;
        }

        .about-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: .5s;
        }

        .about-image:hover img {
            transform: scale(1.06);
        }

        .about-text small {
            color: var(--accent);
            font-weight: 800;
            letter-spacing: 2px;
        }

        .about-text h2 {
            font-family: 'Playfair Display', serif;
            font-size: 43px;
            color: var(--primary);
            margin: 18px 0;
        }

        .about-text p {
            color: var(--gray);
            line-height: 1.9;
            margin-bottom: 20px;
        }

        .about-points {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 17px;
            margin-top: 25px;
        }

        .about-points div {
            font-weight: 700;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .about-points i {
            color: var(--accent);
            font-size: 17px;
        }

        /* SERVICES */

        .services {
            background: var(--light);
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .service-card {
            background: white;
            padding: 35px 28px;
            border-radius: 16px;
            border: 1px solid #eeeeea;
            transition: .3s;
        }

        .service-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,.08);
        }

        .service-icon {
            width: 65px;
            height: 65px;
            background: #eaf1eb;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 25px;
            color: var(--primary);
            transition: .3s;
        }

        .service-icon i {
            font-size: 27px;
            line-height: 1;
        }

        .service-card:hover .service-icon {
            background: var(--primary);
            color: var(--accent);
            transform: scale(1.08);
        }

        .service-card h3 {
            color: var(--primary);
            font-size: 20px;
            margin-bottom: 15px;
        }

        .service-card p {
            color: var(--gray);
            line-height: 1.8;
            font-size: 14px;
        }

        /* CALL TO ACTION */

        .cta {
            background: var(--primary);
            text-align: center;
            color: white;
        }

        .cta h2 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(32px, 4vw, 45px);
            margin-bottom: 20px;
        }

        .cta p {
            color: #d7e3dc;
            margin-bottom: 30px;
            line-height: 1.8;
        }

        /* CONTACT */

        .contact {
            background: white;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: .8fr 1.2fr;
            gap: 60px;
        }

        .contact-info h3 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            color: var(--primary);
            margin-bottom: 20px;
        }

        .contact-info > p {
            color: var(--gray);
            line-height: 1.8;
            margin-bottom: 30px;
        }

        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 25px;
        }

        .contact-icon {
            min-width: 45px;
            height: 45px;
            border-radius: 12px;
            background: #eaf1eb;
            display: grid;
            place-items: center;
            color: var(--primary);
            font-size: 19px;
        }

        .contact-item strong {
            display: block;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .contact-item span {
            color: var(--gray);
            font-size: 14px;
        }

        .contact-form {
            background: var(--light);
            padding: 35px;
            border-radius: 18px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 9px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 1px solid #deded5;
            border-radius: 8px;
            outline: none;
            background: white;
            font-family: inherit;
            transition: .3s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(23,76,60,.08);
        }

        .form-group textarea {
            height: 130px;
            resize: vertical;
        }

        .submit-btn {
            width: 100%;
            padding: 16px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: .3s;
        }

        .submit-btn:hover {
            background: var(--accent);
            color: var(--dark);
        }

        #form-message {
            margin-top: 15px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.6;
        }

        /* FOOTER */

        footer {
            background: #102d24;
            color: white;
            padding: 60px 25px 25px;
        }

        .footer-content {
            max-width: 1200px;
            margin: auto;
            display: flex;
            justify-content: space-between;
            gap: 40px;
            flex-wrap: wrap;
            padding-bottom: 40px;
        }

        .footer-brand {
            max-width: 350px;
        }

        .footer-brand h2 {
            color: white;
            margin-bottom: 15px;
        }

        .footer-brand h2 span {
            color: var(--accent);
        }

        .footer-brand p {
            color: #b6c6bd;
            line-height: 1.8;
            font-size: 14px;
        }

        .footer-links h4 {
            margin-bottom: 20px;
        }

        .footer-links a {
            display: block;
            color: #b6c6bd;
            margin-bottom: 12px;
            font-size: 14px;
        }

        .footer-links a:hover {
            color: var(--accent);
        }

        .copyright {
            max-width: 1200px;
            margin: auto;
            border-top: 1px solid #345046;
            padding-top: 25px;
            text-align: center;
            color: #b6c6bd;
            font-size: 13px;
        }

        /* SCROLL ANIMATION */

        .reveal {
            opacity: 0;
            transform: translateY(35px);
            transition: all .8s ease;
        }

        .reveal.show {
            opacity: 1;
            transform: translateY(0);
        }

        /* RESPONSIVE */

        @media(max-width: 850px) {

            .nav-links {
                position: absolute;
                top: 80px;
                left: 0;
                width: 100%;
                background: var(--light);
                display: none;
                flex-direction: column;
                gap: 0;
                padding: 15px 25px;
                box-shadow: 0 10px 20px rgba(0,0,0,.08);
            }

            .nav-links.show {
                display: flex;
            }

            .nav-links li a {
                display: block;
                padding: 15px 0;
            }

            .nav-btn {
                display: none;
            }

            .menu-toggle {
                display: block;
            }

            .about-grid,
            .contact-grid {
                grid-template-columns: 1fr;
            }

            .services-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .about-image {
                height: 350px;
            }
        }

        @media(max-width: 550px) {

            .hero {
                min-height: 650px;
            }

            .services-grid {
                grid-template-columns: 1fr;
            }

            .about-points {
                grid-template-columns: 1fr;
            }

            section {
                padding: 75px 20px;
            }

            .contact-form {
                padding: 22px;
            }

            .about-text h2 {
                font-size: 34px;
            }

            .footer-content {
                flex-direction: column;
            }
        }

        @media(prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
                animation-duration: .01ms !important;
            }

            .reveal {
                opacity: 1;
                transform: none;
            }
        }
    </style>
<?php require __DIR__ . '/mobile-head.php'; ?>
</head>

<body>

    <!-- NAVIGATION -->
    <header>
        <nav>
            <a href="#home" class="logo"><img src="img/logoicon.png" alt="" class="logo-img-icon"><img src="img/logotext.png" alt="RetailHubPh" class="logo-img-text"></a>

            <ul class="nav-links" id="navLinks">
                <li><a href="#home" class="active">Home</a></li>
                <li><a href="#about">About Us</a></li>
                <li><a href="#services">Services</a></li>
                <li><a href="#contact">Contact</a></li>
                <li><a href="index.php?mode=app">Get the App</a></li>
                <?php if ($demoAvailable): ?><li><a id="open-guest-demo" href="demo.php">Guest Demo</a></li><?php endif; ?>
                <?php if ($loggedIn): ?>
                    <li><a href="index.php?page=dashboard">Dashboard</a></li>
                <?php else: ?>
                    <li><a href="index.php?mode=login">Sign In</a></li>
                <?php endif; ?>
            </ul>

            <?php if ($loggedIn): ?>
                <a href="index.php?page=dashboard" class="nav-btn">Dashboard ↗</a>
            <?php else: ?>
                <a href="index.php?mode=login" class="nav-btn">Get Started ↗</a>
            <?php endif; ?>

            <button class="menu-toggle" id="menuToggle"
                aria-label="Toggle navigation"
                aria-expanded="false">
                <i class="fi fi-rr-menu-burger"></i>
            </button>
        </nav>
    </header>

    <!-- HOME SECTION -->
    <section class="hero" id="home">

        <div class="hero-content reveal">

            <div class="hero-label">WELCOME TO RetailHubPh</div>

            <h1>
                Empowering Small Businesses,
                <span>Growing Big Dreams.</span>
            </h1>

            <p>
                Your trusted partner in retail and small business growth.
                Discover smart solutions, improve your operations, and
                create meaningful connections with your customers.
            </p>

            <div class="hero-buttons">
                <a href="<?= $loggedIn ? 'index.php?page=dashboard' : 'index.php?mode=login' ?>" class="btn btn-primary">
                    <?= $loggedIn ? 'Go to Dashboard' : 'Get Started Now' ?>
                    <i class="fi fi-rr-arrow-up-right"></i>
                </a>

                <a href="#about" class="btn btn-outline">
                    Discover More
                </a>
                <a href="index.php?mode=app" class="btn btn-outline">Get the App</a>
            </div>

        </div>
    </section>

    <!-- ABOUT SECTION -->
    <section class="about" id="about">

        <div class="container about-grid">

            <div class="about-image reveal">
                <img
                    src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?auto=format&fit=crop&w=1000&q=85"
                    alt="Small business owner serving customers">
            </div>

            <div class="about-text reveal">

                <small>ABOUT RetailHubPh</small>

                <h2>Supporting Businesses, Building Communities.</h2>

                <p>
                    RetailHubPh is dedicated to helping retailers and small
                    business owners succeed in a competitive marketplace.
                    We believe every business deserves the opportunity to
                    grow, innovate, and reach more customers.
                </p>

                <p>
                    Our goal is to provide accessible business solutions,
                    practical resources, and valuable insights that help
                    entrepreneurs manage their operations and achieve
                    sustainable growth.
                </p>

                <div class="about-points">
                    <div>
                        <i class="fi fi-rr-check-circle"></i>
                        Customer Focused
                    </div>

                    <div>
                        <i class="fi fi-rr-check-circle"></i>
                        Business Growth
                    </div>

                    <div>
                        <i class="fi fi-rr-check-circle"></i>
                        Smart Solutions
                    </div>

                    <div>
                        <i class="fi fi-rr-check-circle"></i>
                        Community Driven
                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- SERVICES SECTION -->
    <section class="services" id="services">

        <div class="container">

            <div class="section-heading reveal">

                <small>WHAT WE OFFER</small>

                <h2>Solutions for Modern Businesses</h2>

                <p>
                    Explore services designed to help retail stores,
                    entrepreneurs, and small businesses operate better.
                </p>

            </div>

            <div class="services-grid">

                <!-- SERVICE 1 -->
                <div class="service-card reveal">

                    <div class="service-icon">
                        <i class="fi fi-rr-shopping-bag"></i>
                    </div>

                    <h3>Retail Management</h3>

                    <p>
                        Improve daily retail operations, organize products,
                        and provide better customer shopping experiences.
                    </p>

                </div>

                <!-- SERVICE 2 -->
                <div class="service-card reveal">

                    <div class="service-icon">
                        <i class="fi fi-rr-boxes"></i>
                    </div>

                    <h3>Inventory Management</h3>

                    <p>
                        Keep track of products, monitor stock levels,
                        and make smarter inventory decisions.
                    </p>

                </div>

                <!-- SERVICE 3 -->
                <div class="service-card reveal">

                    <div class="service-icon">
                        <i class="fi fi-rr-chart-histogram"></i>
                    </div>

                    <h3>Business Analytics</h3>

                    <p>
                        Understand your business performance through
                        reports, sales insights, and useful data.
                    </p>

                </div>

                <!-- SERVICE 4 -->
                <div class="service-card reveal">

                    <div class="service-icon">
                        <i class="fi fi-rr-credit-card"></i>
                    </div>

                    <h3>Sales & Transactions</h3>

                    <p>
                        Organize sales transactions and simplify
                        your business payment processes.
                    </p>

                </div>

                <!-- SERVICE 5 -->
                <div class="service-card reveal">

                    <div class="service-icon">
                        <i class="fi fi-rr-smartphone"></i>
                    </div>

                    <h3>Digital Solutions</h3>

                    <p>
                        Embrace digital tools and technology to
                        improve productivity and business efficiency.
                    </p>

                </div>

                <!-- SERVICE 6 -->
                <div class="service-card reveal">

                    <div class="service-icon">
                        <i class="fi fi-rr-handshake"></i>
                    </div>

                    <h3>Business Support</h3>

                    <p>
                        Access practical guidance and resources
                        to help your business move forward.
                    </p>

                </div>

            </div>
        </div>
    </section>

    <!-- CALL TO ACTION -->
    <section class="cta">

        <div class="container reveal">

            <h2>Your Business Deserves to Grow.</h2>

            <p>
                Start building a stronger, smarter, and more successful
                business with the right solutions.
            </p>

            <a href="<?= $loggedIn ? 'index.php?page=dashboard' : 'index.php?mode=login' ?>" class="btn btn-primary">
                <?= $loggedIn ? 'Go to Dashboard' : 'Connect With Us / Sign In' ?>
                <i class="fi fi-rr-arrow-up-right"></i>
            </a>

        </div>
    </section>

    <!-- CONTACT SECTION -->
    <section class="contact" id="contact">

        <div class="container">

            <div class="section-heading reveal">

                <small>GET IN TOUCH</small>

                <h2>Let's Talk About Your Business</h2>

                <p>
                    Have questions or want to learn more?
                    Send us a message. We would love to hear from you.
                </p>

            </div>

            <div class="contact-grid">

                <!-- CONTACT INFORMATION -->
                <div class="contact-info reveal">

                    <h3>We Are Here to Help.</h3>

                    <p>
                        Whether you are starting a new business or
                        improving an existing retail store, let's
                        discuss how we can support your goals.
                    </p>

                    <div class="contact-item">

                        <div class="contact-icon">
                            <i class="fi fi-rr-marker"></i>
                        </div>

                        <div>
                            <strong>Our Location</strong>
                            <span>Zamboanga City, Philippines</span>
                        </div>

                    </div>

                    <div class="contact-item">

                        <div class="contact-icon">
                            <i class="fi fi-rr-envelope"></i>
                        </div>

                        <div>
                            <strong>Email Address</strong>
                            <span>hello@retailhub.com</span>
                        </div>

                    </div>

                    <div class="contact-item">

                        <div class="contact-icon">
                            <i class="fi fi-rr-phone-call"></i>
                        </div>

                        <div>
                            <strong>Phone Number</strong>
                            <span>+63 900 000 0000</span>
                        </div>

                    </div>

                </div>

                <!-- CONTACT FORM -->
                <form class="contact-form reveal" id="contactForm">

                    <div class="form-group">

                        <label for="name">Full Name</label>

                        <input
                            type="text"
                            id="name"
                            placeholder="Enter your full name"
                            required>

                    </div>

                    <div class="form-group">

                        <label for="email">Email Address</label>

                        <input
                            type="email"
                            id="email"
                            placeholder="Enter your email"
                            required>

                    </div>

                    <div class="form-group">

                        <label for="subject">Subject</label>

                        <input
                            type="text"
                            id="subject"
                            placeholder="What is your inquiry?"
                            required>

                    </div>

                    <div class="form-group">

                        <label for="message">Your Message</label>

                        <textarea
                            id="message"
                            placeholder="Write your message here..."
                            required></textarea>

                    </div>

                    <button type="submit" class="submit-btn">
                        Send Message
                        <i class="fi fi-rr-paper-plane"></i>
                    </button>

                    <div id="form-message" role="status" aria-live="polite"></div>

                </form>

            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>

        <div class="footer-content">

            <div class="footer-brand">

                <div style="display:flex;align-items:center;gap:10px;margin-bottom:15px;"><img src="img/logoicon.png" alt="" style="height:32px;width:auto;object-fit:contain;"><img src="img/logotext.png" alt="RetailHubPh" style="height:22px;width:auto;object-fit:contain;filter:brightness(0) invert(1);"></div>

                <p>
                    Empowering retailers and small businesses
                    through innovation, technology, and smart
                    business solutions.
                </p>

            </div>

            <div class="footer-links">

                <h4>Quick Links</h4>

                <a href="#home">Home</a>
                <a href="#about">About Us</a>
                <a href="#services">Services</a>
                <a href="#contact">Contact</a>
                <a href="<?= $loggedIn ? 'index.php?page=dashboard' : 'index.php?mode=login' ?>"><?= $loggedIn ? 'Dashboard' : 'Sign In' ?></a>

            </div>

            <div class="footer-links">

                <h4>Our Services</h4>

                <a href="#services">Retail Management</a>
                <a href="#services">Inventory Management</a>
                <a href="#services">Business Analytics</a>
                <a href="#services">Digital Solutions</a>

            </div>

        </div>

        <div class="copyright">

            © <span id="year"></span> RetailHubPh.
            All Rights Reserved.

        </div>

    </footer>

    <!-- JAVASCRIPT -->
    <script>

        // MOBILE NAVIGATION
        const menuToggle = document.getElementById("menuToggle");
        const navLinks = document.getElementById("navLinks");

        menuToggle.addEventListener("click", () => {

            const isOpen = navLinks.classList.toggle("show");

            menuToggle.setAttribute("aria-expanded", isOpen);

            menuToggle.innerHTML = isOpen
                ? '<i class="fi fi-rr-cross"></i>'
                : '<i class="fi fi-rr-menu-burger"></i>';

        });

        // CLOSE MOBILE MENU AFTER CLICK
        document.querySelectorAll(".nav-links a").forEach(link => {

            link.addEventListener("click", () => {

                navLinks.classList.remove("show");

                menuToggle.setAttribute("aria-expanded", "false");

                menuToggle.innerHTML =
                    '<i class="fi fi-rr-menu-burger"></i>';

            });

        });

        // SCROLL REVEAL ANIMATION
        const revealObserver = new IntersectionObserver(entries => {

            entries.forEach(entry => {

                if (entry.isIntersecting) {

                    entry.target.classList.add("show");

                    revealObserver.unobserve(entry.target);

                }

            });

        }, {
            threshold: 0.12
        });

        document.querySelectorAll(".reveal").forEach(element => {
            revealObserver.observe(element);
        });

        // ACTIVE NAVIGATION
        const sections = document.querySelectorAll("section[id]");
        const navigationLinks = document.querySelectorAll(".nav-links a");

        window.addEventListener("scroll", () => {

            let current = "";

            sections.forEach(section => {

                const sectionTop = section.offsetTop - 120;

                if (window.scrollY >= sectionTop) {
                    current = section.getAttribute("id");
                }

            });

            navigationLinks.forEach(link => {

                link.classList.toggle(
                    "active",
                    link.getAttribute("href") === "#" + current
                );

            });

        });

        // CONTACT FORM VALIDATION
        const contactForm = document.getElementById("contactForm");
        const formMessage = document.getElementById("form-message");

        contactForm.addEventListener("submit", function(event) {

            event.preventDefault();

            const name = document.getElementById("name").value.trim();
            const email = document.getElementById("email").value.trim();
            const subject = document.getElementById("subject").value.trim();
            const message = document.getElementById("message").value.trim();

            if (!name || !email || !subject || !message) {

                formMessage.style.color = "red";
                formMessage.textContent = "Please complete all fields.";

                return;

            }

            formMessage.style.color = "#174c3c";

            formMessage.textContent =
                "Thank you, " + name +
                "! Your message has been validated. Connect a backend to send it.";

            contactForm.reset();

        });

        // DYNAMIC COPYRIGHT YEAR
        document.getElementById("year").textContent =
            new Date().getFullYear();

    </script>

<?php if ($demoAvailable): ?>
    <?php $demoRender = 'homepage'; require __DIR__ . '/demo.php'; ?>
<?php endif; ?>
</body>
</html>
