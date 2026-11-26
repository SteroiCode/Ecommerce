# Steroi Foodie — Food Ordering Web App

A full-stack PHP food ordering system with an admin panel, cart system, delivery tracking, and bilingual support (English / Khmer).

## Features

### Customer Side
- User registration & login
- Browse menu separated by **Food** and **Drinks**
- Food detail page with quantity picker
- Shopping cart — add, update, remove items
- Checkout with QR payment upload
- Order receipt page
- **Live delivery tracking** with status steps, countdown timer, and Google Maps embed
- Order history (My Orders)
- User profile — edit info, change password, upload avatar
- Language switcher — English / ខ្មែរ (Khmer)

### Admin Panel
- Secure admin login with role-based access (**Admin** / **Staff**)
- Dashboard with KPI stats and recent orders
- **Orders** — update delivery status (pending → confirmed → preparing → on the way → delivered)
- **Food Items** — add, edit, delete with image upload and stock tracking
- **Categories** — manage food categories
- **Menu** — manage menu items displayed as cards
- **Users** — view, edit, delete registered users
- **Stock Management** — inventory levels, low-stock alerts, restock log, availability toggle
- **Reports** — revenue charts, top items, order status breakdown with date range filter
- **Printable Report** — separate clean print page with charts and full order table
- **CSV Export** — download order data
- **Staff Management** — create staff accounts, assign roles (Admin only)
- **Admin Profile** — edit info, change password, upload avatar
- **Dark / Light mode** — persists via localStorage

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.2 |
| Database | MySQL 8.4 |
| Frontend | HTML, CSS, Vanilla JS |
| Charts | Chart.js 4.4 |
| Fonts | Inter (admin), Poppins + Battambang (user) |
| Server | Apache (WAMP / Laragon) |

## Setup

1. Clone the repo into your web server root (e.g. `C:\wamp64\www\myfood_web`)
2. Import `food_db.sql` into MySQL — creates the `food_db` database with all tables and sample data
3. Edit `config.php` if your MySQL credentials differ from the defaults (`root` / no password)
4. Visit `http://localhost/myfood_web`

## Default Credentials

| Role | URL | Username | Password |
|------|-----|----------|----------|
| User | `/userlogin.php` | `roth` | (register a new account) |
| Admin | `/admin/adminlogin.php` | `admin` | `123` |

## Folder Structure

```
myfood_web/
├── admin/              # Admin panel
│   ├── admin.css       # Admin stylesheet (Inter font, dark/light mode)
│   ├── admin_sidebar.php
│   ├── admin_topbar_user.php
│   ├── dashboard.php
│   ├── manage_orders.php
│   ├── manage_food.php
│   ├── manage_stock.php
│   ├── reports.php
│   ├── print_report.php
│   └── ...
├── css/
│   └── style.css       # User-facing stylesheet
├── images/             # Food and menu images
├── config.php          # DB connection
├── lang.php            # EN/KH translations
├── header.php          # User navbar
├── index.php           # Home page
├── menu.php            # Menu (Food + Drinks separated)
├── food_detail.php     # Food detail page
├── cart.php            # Shopping cart
├── tracking.php        # Delivery tracking
├── profile.php         # User profile
├── my_orders.php       # Order history
└── food_db.sql         # Database dump
```

## Author
**Neang Rothana** — [nrothana41@gmail.com](mailto:nrothana41@gmail.com)
