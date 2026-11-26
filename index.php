<?php
session_start();
include('lang.php');
if(!isset($_SESSION['id'])) {
    header("Location: userlogin.php");
    exit;
}
$user = $_SESSION['username'] ?? "Guest";
$isKh = ($lang === 'kh');
$fontClass = $isKh ? 'kh-font' : '';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Foodie Paradise</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Battambang:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=5">
  <style>
    body { padding-top: 62px; }
    @media(max-width:700px){ body { padding-top: 56px; } }

    /* Grid: 3 col desktop → 2 col mobile */
    .grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 18px;
    }
    .card { width: 100%; }
    .card a { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding: 10px 6px; font-size: 13px; }

    @media (max-width: 700px) {
      .grid { grid-template-columns: repeat(2, 1fr) !important; gap: 11px; }
      .card img  { height: 120px; }
      .card h3   { font-size: 12px; margin: 7px 7px 3px; }
      .card p    { font-size: 11px; margin: 0 7px 7px; }
      .card a    { font-size: 11px; padding: 8px 4px; }
    }

    .kh-font, .kh-font * { font-family: 'Battambang', sans-serif !important; }
    /* Battambang renders larger — normalize sizes */
    .kh-font .card h3   { font-size: 14px; }
    .kh-font .card p    { font-size: 13px; }
    .kh-font .card a    { font-size: 12px; }
    .kh-font h2         { font-size: 1.4rem; }
  </style>
</head>

<body class="<?php echo $fontClass; ?>">

<?php include('header.php'); ?>

<!-- ===== HERO SLIDESHOW ===== -->
<section class="hero">
  <div class="slides">
    <img src="images/Burger1.jpg" alt="Burgers">
    <div class="hero-text">
      <h1><?php echo t('slide1_h'); ?></h1>
      <p><?php echo t('slide1_p'); ?></p>
    </div>
  </div>
  <div class="slides">
    <img src="images/pizza1.avif" alt="Pizza">
    <div class="hero-text">
      <h1><?php echo t('slide2_h'); ?></h1>
      <p><?php echo t('slide2_p'); ?></p>
    </div>
  </div>
  <div class="slides">
    <img src="images/coca1.webp" alt="Drinks">
    <div class="hero-text">
      <h1><?php echo t('slide3_h'); ?></h1>
      <p><?php echo t('slide3_p'); ?></p>
    </div>
  </div>
  <div class="slides">
    <img src="images/pepci1.jpg" alt="Drinks">
    <div class="hero-text">
      <h1><?php echo t('slide4_h'); ?></h1>
      <p><?php echo t('slide4_p'); ?></p>
    </div>
  </div>
</section>

<!-- ===== POPULAR DISHES ===== -->
<div class="container">
  <h2><?php echo t('popular'); ?></h2>
  <div class="grid">

    <div class="card">
      <img src="images/pizza.jpg" alt="Pizza">
      <h3>Cheese Pizza</h3>
      <p>$8.99</p>
      <a href="cart.php?add=1"><?php echo t('add_cart'); ?></a>
    </div>

    <div class="card">
      <img src="images/burger.jpg" alt="Burger">
      <h3>Classic Burger</h3>
      <p>$5.99</p>
      <a href="cart.php?add=2"><?php echo t('add_cart'); ?></a>
    </div>

    <div class="card">
      <img src="images/salad.jpg" alt="Salad">
      <h3>Healthy Salad</h3>
      <p>$4.50</p>
      <a href="cart.php?add=6"><?php echo t('add_cart'); ?></a>
    </div>

    <div class="card">
      <img src="images/Dr_paper.jpg" alt="Dr Pepper">
      <h3>Dr Pepper</h3>
      <p>$2.50</p>
      <a href="cart.php?add=7"><?php echo t('add_cart'); ?></a>
    </div>

    <div class="card">
      <img src="images/coca.jpg" alt="Coca Cola">
      <h3>Coca Cola</h3>
      <p>$1.00</p>
      <a href="cart.php?add=3"><?php echo t('add_cart'); ?></a>
    </div>

    <div class="card">
      <img src="images/Pepci.jpg" alt="Pepsi">
      <h3>Pepsi Cool</h3>
      <p>$2.50</p>
      <a href="cart.php?add=9"><?php echo t('add_cart'); ?></a>
    </div>

    <div class="card">
      <img src="images/chickenwing.jpg" alt="Chicken Wing">
      <h3>Chicken Wing</h3>
      <p>$5.50</p>
      <a href="cart.php?add=8"><?php echo t('add_cart'); ?></a>
    </div>

    <div class="card">
      <img src="images/BerryShake.jpg" alt="Berry Shake">
      <h3>Berry Shake</h3>
      <p>$4.50</p>
      <a href="cart.php?add=5"><?php echo t('add_cart'); ?></a>
    </div>

    <div class="card">
      <img src="images/chicken.jpg" alt="Chicken">
      <h3>Spicy Chicken</h3>
      <p>$6.00</p>
      <a href="cart.php?add=4"><?php echo t('add_cart'); ?></a>
    </div>

  </div>
</div>

<!-- ===== ABOUT ===== -->
<section class="about">
  <div class="about-container">
    <h2><?php echo t('about_title'); ?></h2>
    <p><?php echo t('about_1'); ?></p>
    <p><?php echo t('about_2'); ?></p>
  </div>
</section>

<!-- ===== CONTACT ===== -->
<section class="contact">
  <h2><?php echo t('contact'); ?></h2>
  <p>📞 012 345 678 &nbsp;|&nbsp; 📧 nrothana41@foodieparadise.com</p>
  <p>🏠 Choam Chao, Phnom Penh, Cambodia</p>
</section>

<footer><?php echo t('footer'); ?></footer>

<script>
let slideIndex = 0;
showSlides();
function showSlides() {
  const slides = document.getElementsByClassName("slides");
  for (let i = 0; i < slides.length; i++) slides[i].style.display = "none";
  slideIndex++;
  if (slideIndex > slides.length) slideIndex = 1;
  slides[slideIndex - 1].style.display = "block";
  setTimeout(showSlides, 4000);
}
</script>

</body>
</html>
