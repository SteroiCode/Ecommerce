<?php
// Language switcher — call this before session_start() or after, just include it
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'kh'])) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'en';

$text = [
    'en' => [
        'home'      => 'Home',
        'menu'      => 'Menu',
        'cart'      => 'Cart',
        'login'     => 'Login',
        'logout'    => 'Logout',
        'register'  => 'Register',
        'popular'   => 'Our Popular Dishes',
        'add_cart'  => 'Add to Cart',
        'about_title' => 'About Us',
        'about_1'   => 'Welcome to <strong>Foodie Paradise</strong>, your number one source for all kinds of tasty meals. We\'re dedicated to giving you the best food experience with focus on quality, freshness, and fast delivery.',
        'about_2'   => 'Founded in 2025, Foodie Paradise has come a long way from its beginnings as a small local kitchen. We now serve hundreds of happy customers daily — and we love to make you smile with every bite!',
        'contact'   => 'Contact Us',
        'footer'    => '© 2025 Foodie Paradise. All rights reserved.',
        'slide1_h'  => 'Welcome to Foodie Paradise 🍔',
        'slide1_p'  => 'Fresh. Fast. Delicious — delivered right to your door.',
        'slide2_h'  => 'Hot & Fresh Pizzas 🍕',
        'slide2_p'  => 'Order now and enjoy the taste of Italy at home.',
        'slide3_h'  => 'Refreshing Drinks 🥤',
        'slide3_p'  => 'Cool off with our special beverages and shakes.',
        'slide4_h'  => 'Refreshing Drinks 🥤',
        'slide4_p'  => 'Cool and Fresh with our special shakes.',
    ],
    'kh' => [
        'home'      => 'ទំព័រដើម',
        'menu'      => 'មុខម្ហូប',
        'cart'      => 'កន្ត្រក',
        'login'     => 'ចូលគណនី',
        'logout'    => 'ចេញ',
        'register'  => 'ចុះឈ្មោះ',
        'popular'   => 'មុខម្ហូបពេញនិយម',
        'add_cart'  => 'បន្ថែមទៅកន្ត្រក',
        'about_title' => 'អំពីយើង',
        'about_1'   => 'សូមស្វាគមន៍មក <strong>Foodie Paradise</strong> ប្រភពទីមួយរបស់អ្នកសម្រាប់អាហារឆ្ងាញ់គ្រប់ប្រភេទ។ យើងខំប្រឹងផ្តល់ជូននូវបទពិសោធន៍ម្ហូបអាហារដ៏ល្អបំផុត ដោយផ្តោតលើគុណភាព ភាពស្រស់ស្អាត និងការដឹកជញ្ជូនយ៉ាងរហ័ស។',
        'about_2'   => 'បង្កើតឡើងក្នុងឆ្នាំ ២០២៥ Foodie Paradise បានរីកចម្រើនច្រើនពីផ្ទះបាយតូចមួយ។ ឥឡូវនេះយើងបម្រើអតិថិជនរាប់រយនាក់ក្នុងមួយថ្ងៃ — យើងស្រឡាញ់ការធ្វើអោយអ្នករីករាយជារៀងរាល់ការញ៉ាំ!',
        'contact'   => 'ទំនាក់ទំនង',
        'footer'    => '© ២០២៥ Foodie Paradise។ រក្សាសិទ្ធិគ្រប់យ៉ាង។',
        'slide1_h'  => 'សូមស្វាគមន៍មក Foodie Paradise 🍔',
        'slide1_p'  => 'ស្រស់. រហ័ស. ឆ្ងាញ់ — ដឹកជូនដល់ទ្វាររបស់អ្នក។',
        'slide2_h'  => 'ភីហ្សាក្តៅ និងស្រស់ 🍕',
        'slide2_p'  => 'បញ្ជាទិញឥឡូវ ហើយរីករាយជាមួយរសជាតិអ៊ីតាលី។',
        'slide3_h'  => 'ភេសជ្ជៈត្រជាក់ 🥤',
        'slide3_p'  => 'សើម និងស្រស់ជាមួយភេសជ្ជៈ និងស្ម៉ូទ្ធីពិសេសរបស់យើង។',
        'slide4_h'  => 'ភេសជ្ជៈត្រជាក់ 🥤',
        'slide4_p'  => 'ត្រជាក់ និងស្រស់ជាមួយស្ម៉ូទ្ធីពិសេស។',
    ],
];

function t($key) {
    global $text, $lang;
    return $text[$lang][$key] ?? $text['en'][$key] ?? $key;
}
?>
