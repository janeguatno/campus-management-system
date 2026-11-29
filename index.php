<?php
$contact = [
    'office'   => 'SLSU Visitor Management Office',
    'address'  => 'Southern Leyte State University, Sogod Southern Leyte',
    'email'    => 'visitorlog@slsu.edu.ph',
    'phone'    => '(+63) 011-7890',
    'mobile'   => '0912 876 8487',
    'hours'    => 'Mon – Sat, 7:00 AM – 9:00 PM',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SLSU Campus Visitors Log System</title>
    <link rel="stylesheet" href="style.css?v=<?php echo filemtime(__DIR__ . '/style.css'); ?>">
</head>
<body class="landing">

    <header class="lp-nav">
        <a href="#home" class="lp-brand"><span></span> SLSU Visitor Log</a>
        <nav>
            <a href="#how">How it works</a>
            <a href="#features">Features</a>
            <a href="#contact">Contact</a>
            <a href="login.php" class="lp-nav-btn">Login</a>
        </nav>
    </header>

    <section class="lp-hero" id="home">
        <div class="lp-hero-text">
            <span class="lp-pill">Paperless campus entry</span>
            <h1>Visit the campus <em>faster</em> with your own QR code.</h1>
            <p>Register once, choose your purpose of visit, and show your QR code to the guard.
               No long lines, no paper logbook every visit is recorded securely.</p>
            <div class="lp-cta">
                <a href="user/user_register.php" class="lp-btn lp-btn-gold">Register as Visitor</a>
                <a href="login.php" class="lp-btn lp-btn-ghost">Login</a>
            </div>
        </div>
        <div class="lp-hero-art" aria-hidden="true">
            <div class="lp-qr-card">
                <div class="lp-qr"></div>
                <b>Visitor Pass</b>
                <small>Show this to the guard</small>
                <span class="badge badge-checked-in">Checked In</span>
            </div>
        </div>
    </section>

    <section class="lp-section" id="how">
        <h2>How it works</h2>
        <p class="lp-lead">Three quick steps from the door to the gate.</p>
        <div class="lp-grid-3">
            <div class="lp-box"><b class="lp-num">1</b><h3>Register</h3><p>Create your visitor account with your name, email and contact number.</p></div>
            <div class="lp-box"><b class="lp-num">2</b><h3>Get your QR</h3><p>Pick your purpose of visit and a unique QR code is generated. View or print it anytime.</p></div>
            <div class="lp-box"><b class="lp-num">3</b><h3>Scan at the gate</h3><p>The guard scans your QR to check you in, and again when you leave.</p></div>
        </div>
    </section>

    <section class="lp-section lp-alt" id="features">
        <h2>Built for the campus</h2>
        <p class="lp-lead">Simple for visitors, clear for guards, controlled by admins.</p>
        <div class="lp-grid-3">
            <div class="lp-box"><div class="lp-ico">&#128100;</div><h3>For Visitors</h3><p>Create visits, see your history and print your QR code.</p></div>
            <div class="lp-box"><div class="lp-ico">&#128737;</div><h3>For Guards</h3><p>Scan QR codes, view visitor logs and watch live dashboard metrics and reports.</p></div>
            <div class="lp-box"><div class="lp-ico">&#9881;</div><h3>For Admins</h3><p>Manage user accounts safely, nothing is permanently deleted only archived.</p></div>
        </div>
    </section>

    <footer class="lp-footer" id="contact">
        <div class="lp-footer-grid">
            <div>
                <div class="lp-brand lp-brand-light"><span></span> SLSU Visitor Log</div>
                <p class="lp-foot-text">Southern Leyte State University Campus Visitors Log Management System.</p>
            </div>
            <div>
                <h4>Quick links</h4>
                <a href="login.php">Login</a>
                <a href="user/user_register.php">Register</a>
                <a href="#how">How it works</a>
                <a href="#features">Features</a>
            </div>
            <div>
                <h4>Customer service</h4>
                <p><?php echo htmlspecialchars($contact['office']); ?></p>
                <p>&#9993; <a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>"><?php echo htmlspecialchars($contact['email']); ?></a></p>
                <p>&#9742; <?php echo htmlspecialchars($contact['phone']); ?></p>
                <p>&#128241; <?php echo htmlspecialchars($contact['mobile']); ?></p>
            </div>
            <div>
                <h4>Visit us</h4>
                <p>&#128205; <?php echo htmlspecialchars($contact['address']); ?></p>
                <p>&#128339; <?php echo htmlspecialchars($contact['hours']); ?></p>
            </div>
        </div>
    </footer>

</body>
</html>
