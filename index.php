<?php
require __DIR__.'/includes/auth.php';
$u=user();
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf();
 $p=fn($k)=>trim((string)($_POST[$k]??''));
 $a=$p('action');$name=$p('fullname');$email=$p('email');$pass=(string)($_POST['password']??'');
 $valid=$name!==''&&filter_var($email,FILTER_VALIDATE_EMAIL);
 $login=function($id){session_regenerate_id(true);$_SESSION['uid']=$id;};
 if($a==='login'){
  $r=q('SELECT * FROM users WHERE email=?',[$email])->fetch();
  if(!$r||!password_verify($pass,$r['password']))go('index.php#login','login','Wrong email or password.');
  $login($r['user_id']);
  if(!empty($_POST['remember']))setcookie(session_name(),session_id(),['expires'=>time()+2592000,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
  $next=$_SESSION['next']??'';unset($_SESSION['next']);
  go($r['role']==='admin'?'admin/index.php':($next?:'account.php'));
 }
 if($a==='signup'){
  if(!$valid||strlen($pass)<8||$pass!==($_POST['confirm_password']??''))go('index.php#signup','signup','Check your details. Passwords need 8+ characters and must match.');
  if(q('SELECT 1 FROM users WHERE email=?',[$email])->fetch())go('index.php#signup','signup','That email is already registered.');
  q('INSERT INTO users(full_name,email,phone,password) VALUES(?,?,?,?)',[$name,$email,substr($p('phone'),0,30),password_hash($pass,PASSWORD_DEFAULT)]);
  $login(db()->lastInsertId());$next=$_SESSION['next']??'';unset($_SESSION['next']);go($next?:'account.php');
 }
 if($a==='logout'){$_SESSION=[];session_destroy();go('index.php');}
 if($a==='inquiry'){
  if(!$valid||$p('message')==='')go('index.php#inquiry','inquiry','Enter your name, a valid email and a message.');
  q('INSERT INTO inquiries(user_id,full_name,email,message) VALUES(?,?,?,?)',[$u['user_id']??null,$name,$email,$p('message')]);
  go('index.php#inquiry','inquiry','Message sent.');
 }
 go('index.php');
}
$c=q('SELECT content_key,content_value FROM site_content')->fetchAll(PDO::FETCH_KEY_PAIR);
$rooms=q("SELECT * FROM products WHERE status='active' ORDER BY id")->fetchAll();
$f=$_SESSION['flash']??[];unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FLY | Your Stay, Your Way.</title>
    <link rel="stylesheet" href="stylesheet.css">
</head>

<body>

    <!-- NAVIGATION BAR -->
    <header class="navbar">
        <a href="#home" class="logo">
            <img src="img/logo.png" alt="FLY Logo" class="logo-img">
            <span>
                <small>Your Stay, Your Way.</small>
            </span>
        </a>

        <nav class="nav-links">
            <a href="#home">Home</a>
            <a href="#rooms">Our Rooms</a>
            <a href="#about">About Us</a>
            <a href="#contact">Contact</a>
        </nav>

        
<div class="auth-buttons">
<?php if(!$u): ?>
    <a href="#login" class="login-link">Log In</a>
    <a href="#signup" class="signup-link">Sign Up</a>
<?php else: ?>
    <?php if($u['role']==='admin'): ?><a href="admin/index.php" class="signup-link">Admin Dashboard</a>
    <?php else: ?><a href="account.php" class="signup-link">My Account · <?= e(explode(' ',$u['full_name'])[0]) ?></a><?php endif; ?>
    <form method="post" action="index.php"><?= csrf() ?><button class="login-link" name="action" value="logout" style="border:0;cursor:pointer">Log Out</button></form>
<?php endif; ?>
</div>

    </header>

    <!-- rahhh HERO SECTION -->
    <section class="hero" id="home">
        <div class="hero-content">
            <p class="eyebrow"><?= e($c['hero_tagline']??'') ?></p>

            <h1><?= nl2br(e($c['hero_title']??'')) ?></h1>

            <p class="hero-description"><?= e($c['hero_description']??'') ?></p>

            <a href="#rooms" class="primary-button">
                Explore Our Rooms →
            </a>
        </div>
    </section>

    <!-- BOOKING SEARCH -->
    <section class="search-section">
        <form class="search-bar" action="#rooms" method="get">

            <div class="search-field">
                <label for="checkin">CHECK-IN</label>
                <input type="date" id="checkin" name="checkin">
            </div>

            <div class="search-field">
                <label for="checkout">CHECK-OUT</label>
                <input type="date" id="checkout" name="checkout">
            </div>

            <div class="search-field">
                <label for="guests">GUESTS</label>
                <select id="guests" name="guests">
                    <option value="1">1 guest</option>
                    <option value="2" selected>2 guests</option>
                    <option value="3">3 guests</option>
                    <option value="4">4 guests</option>
                </select>
            </div>

            <button type="submit" class="search-button">
                Find a Room
            </button>
        </form>
    </section>

    <!-- INTRODUCTION -->
    <section class="intro" id="about">
        <p class="eyebrow">A Place for Every Journey</p>
        <h2><?= e($c['about_title']??'') ?></h2>
<p><?= nl2br(e($c['about_text']??'')) ?></p>

        <div class="features">
            <div class="feature">
                <span class="feature-icon">⌂</span>
                <h3>One Exclusive Condo</h3>
                <p>All our themed rooms are in the same condominium.</p>
            </div>

            <div class="feature">
                <span class="feature-icon">✧</span>
                <h3>Unique Experiences</h3>
                <p>Choose a room that matches your preferred destination.</p>
            </div>

            <div class="feature">
                <span class="feature-icon">♡</span>
                <h3>Comfort First</h3>
                <p>Enjoy a cozy stay with thoughtful amenities.</p>
            </div>
        </div>
    </section>

    <!-- DITO UNG MGA ROOMS SECTION -->
    <section class="rooms-section" id="rooms">
        <div class="section-heading">
            <div>
                <p class="eyebrow">FIND YOUR FAVORITE</p>
                <h2>Choose your destination.</h2>
                <p>Different countries, the same cozy address.</p>
            </div>
        </div>

        <div class="room-grid">

            <!-- JAPAN ROOM -->
            <?php foreach($rooms as $r): ?>
<article class="room-card" data-min-guests="1" data-max-guests="<?= (int)$r['capacity'] ?>">
                <div class="room-image">
                    <img
                        src="admin/assets/uploads/<?= e($r['image']) ?>"
                        alt="<?= e($r['name']) ?>">

                    <span class="room-tag"><?= e(strtoupper($r['category'])) ?></span>
                </div>

                <div class="room-info">
                    <div class="room-title">
                        <div>
                            <h3><?= e($r['name']) ?></h3>
                            <p><?= e($r['tagline']) ?></p>
                        </div>
                        <span class="room-rating">★ <?= e($r['rating']) ?></span>
                    </div>

                    <p class="room-description"><?= e($r['description']) ?></p>

                    <div class="room-details">
                        <span>♙ 1-<?= (int)$r['capacity'] ?> guests</span>
                        <span>▱ <?= e($r['bed_label']) ?></span>
                    </div>

                    <div class="room-price">
                        <p><strong>₱<?= number_format((float)$r['price']) ?></strong> / night</p>
                        <a href="room.php?id=<?= (int)$r['id'] ?>" class="room-button">
                            View Room →
                        </a>
                    </div>
                </div>
            </article>
<?php endforeach; ?>

        </div>
    </section>

    <!-- DITO UNG BOOKING INQUIRY -->
    <section class="booking-section" id="booking">
        <div class="booking-text">
            <p class="eyebrow">YOUR NEXT STAY</p>
            <h2>Ready to make yourself at home?</h2>

            <p>
                Choose your favorite themed room and book
                it. We'll help you plan your stay at <b>FLY</b>.
            </p>

            <div class="booking-note">
                <span>✧</span>
                <p>
                    <strong>Payment is verified by the host</strong><br>
                    Your reservation will need confirmation from the host.
                </p>
            </div>
        </div>

        <form class="booking-form" action="reserve.php" method="get">
            <h3>Start Your Reservation</h3>
            <p class="form-subtitle">Pick a room and your dates. You'll review and pay on the next steps.</p>

            <label for="room">Choose Your Room</label>
            <select id="room" name="room" required>
                <option value="">Select a themed room</option>
                <?php foreach($rooms as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['category'].' - '.$r['name']) ?></option><?php endforeach; ?>
            </select>
            <span class="room-error"></span>

            <div class="form-row">
                <div>
                    <label for="arrival">Check-in</label>
                    <input type="date" id="arrival" name="arrival" required>
                    <span class="arrival-error"></span>
                </div>
                <div>
                    <label for="departure">Check-out</label>
                    <input type="date" id="departure" name="departure" required>
                    <span class="departure-error"></span>
                </div>
            </div>

            <label for="guests-count">Guests</label>
            <input type="number" id="guests-count" name="guests" min="1" value="1" required>

            <button type="submit" class="primary-button full-button">Continue to Reservation →</button>
            <p class="form-disclaimer">Your booking will be reviewed and confirmed by the host.</p>
        </form>
    </section>

            
<!-- DITO UNG LOG-IN POPUP -->
<div class="auth-modal" id="login">
    <div class="auth-box">

        <a href="#home" class="close-modal" aria-label="Close">&times;</a>

        <div class="auth-logo">
            <img src="img/logo.png" alt="FLY Logo" class="auth-logo-img">
            <p>Your Stay, Your Way.</p>
        </div>

        <h3>Welcome Back!</h3>
        <p class="auth-description">
            Log in to continue planning your next stay.
        </p>

        <form action="index.php" method="post" class="auth-form">
<?= csrf() ?><input type="hidden" name="action" value="login">

            <label for="login-email">Email Address</label>
            <input
                type="email"
                id="login-email"
                name="email"
                placeholder="Enter your email"
                autocomplete="email"
                required>
            <span class="email-error"></span> 


            <label for="login-password">Password</label>
            <input
                type="password"
                id="login-password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required>

            <span class="password-error"></span> 

            <p id="login-message"><?= e($f['login']??'') ?></p>
            <div class="auth-options">
                <label class="remember-option">
                    <input type="checkbox" name="remember">
                    Remember me
                </label>
            </div>

            <button type="submit" class="auth-submit">
                Log In
            </button>
        </form>

        <p class="auth-switch">
            Don't have an account?
            <a href="#signup">Sign Up</a>
        </p>

        <a href="#home" class="back-home">← Back to Home</a>
    </div>
</div>


<!-- SIGN UP POP-UP -->
<div class="auth-modal" id="signup">
    <div class="auth-box">

        <a href="#home" class="close-modal" aria-label="Close">&times;</a>

        <div class="auth-logo">
            <img src="img/logo.png" alt="FLY Logo" class="auth-logo-img">
            <p>Your Stay, Your Way.</p>
        </div>

        <h3>Create Your Account</h3>
        <p class="auth-description">
            Sign up and start planning your next getaway.
        </p>

        <form action="index.php" method="post" class="auth-form">
<?= csrf() ?><input type="hidden" name="action" value="signup">

            <label for="signup-name">Full Name</label>
            <input
                type="text"
                id="signup-name"
                name="fullname"
                placeholder="Enter your full name"
                autocomplete="name"
                required>

            <label for="signup-email">Email Address</label>
            <input
                type="email"
                id="signup-email"
                name="email"
                placeholder="Enter your email"
                autocomplete="email"
                required>

            <label for="signup-phone">Phone</label><input type="tel" id="signup-phone" name="phone" maxlength="30">
<label for="signup-password">Create Password</label>
            <input
                type="password"
                id="signup-password"
                name="password"
                placeholder="At least 8 characters"
                minlength="8"
                autocomplete="new-password"
                required>

            <label for="confirm-password">Confirm Password</label>
            <input
                type="password"
                id="confirm-password"
                name="confirm_password"
                placeholder="Re-enter your password"
                minlength="8"
                autocomplete="new-password"
                required>

            <p id="signup-message"><?= e($f['signup']??'') ?></p>

            <label class="terms-option">
                <input type="checkbox" name="terms" required>
                I agree to the terms and conditions.
            </label>

            <button type="submit" class="auth-submit">
                Create Account
            </button>
        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="#login">Log In</a>
        </p>

        <a href="#home" class="back-home">← Back to Home</a>
    </div>
</div>

    
<section class="booking-section" id="inquiry">
        <div class="booking-text">
            <p class="eyebrow">GET IN TOUCH</p>
            <h2>Inquiries</h2>

            <p>
                Have something to ask about a room, your dates, or your stay?
                Send us a message and we'll get back to you at <b>FLY</b>.
            </p>

            <div class="booking-note">
                <span>✧</span>
                <p>
                    <strong>Replies come from the host</strong><br>
                    We'll answer using the email you provide.
                </p>
            </div>
        </div>

        <form class="booking-form contact-form" action="index.php" method="post"><?= csrf() ?><input type="hidden" name="action" value="inquiry">
            <h3>Send an Inquiry</h3>
            <p class="form-subtitle">Tell us who you are and what you'd like to know.</p>

            <label for="inq-name">Name</label>
            <input id="inq-name" name="fullname" required value="<?= e($u['full_name']??'') ?>">

            <label for="inq-email">Email</label>
            <input id="inq-email" type="email" name="email" required value="<?= e($u['email']??'') ?>">

            <label for="inq-message">Message</label>
            <textarea id="inq-message" name="message" rows="4" required></textarea>

            <button type="submit" class="primary-button full-button">Send Inquiry →</button>
            <p class="form-disclaimer"><?= e($f['inquiry']??'') ?: 'We\'ll reply to the email you provided.' ?></p>
        </form>
    </section>
<!-- FOOTER -->
    <footer class="footer" id="contact">
        <div class="footer-brand">
 
            <a href="#home" class="logo footer-logo">
                <img src="img/logo.png" alt="FLY Logo" class="logo-img">
                <span>
                    <small>Your Stay, Your Way.</small>
                </span>
            </a>
            <p>
                A little piece of the world, all in one place.
            </p>
        </div>

        <div class="footer-links">
            <h4>Explore</h4>
            <a href="#home">Home</a>
            <a href="#rooms">Our Rooms</a>
            <a href="#about">About Us</a>
        </div>

        <div class="footer-links">
            <h4>Get in Touch</h4>
            <a href="mailto:hello@fly.example">
                Email Us
            </a>
            <a href="#inquiry">Inquiries</a>
        </div>

        <div class="footer-bottom">
            <p>© 2026 FLY. All rights reserved.</p>
            <p>Your Stay, Your Way.</p>
        </div>
    </footer>
 <script src="script.js"></script>
</body>
</html>