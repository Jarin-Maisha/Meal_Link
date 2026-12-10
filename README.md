# MealLink

MealLink is a modular PHP & MySQL web application designed for local deployment on **XAMPP (Apache + MySQL)**. It connects **Customers**, **Partner Restaurants**, and **Kitchen/Delivery Staff** to manage daily meal bookings, meal plan subscriptions, monthly food budgets, payments, calorie/consumption logs, dietary preferences, kitchen preparation, delivery tracking, and customer feedback.

---

## Project Architecture & File Structure

MealLink follows a strict separation of concerns—HTML/PHP presentation, CSS styling, client-side JavaScript, reusable includes, database config, SQL schema, and backend processing endpoints are kept in separate files:

```text
MealLink/
├── index.php                     # Public landing page
├── login.php                     # Sign-in page with demo credential quick-fill
├── register.php                  # Multi-role account registration
├── logout.php                    # Session termination
├── config/
│   └── database.php              # PDO MySQL connection configuration
├── assets/
│   ├── css/
│   │   ├── style.css             # Global theme, typography, forms, landing & auth UI
│   │   ├── dashboard.css         # Portal shell, KPI cards, calendar, budget & table UI
│   │   └── responsive.css        # Tablet & mobile breakpoints
│   ├── js/
│   │   ├── main.js               # Navigation drawer, alerts, filters, confirmations
│   │   ├── calendar.js           # Interactive monthly meal calendar (Fetch API)
│   │   ├── budget.js             # Live budget calculator & HTML5 Canvas chart
│   │   └── validation.js         # Client-side form validation
│   └── images/                   # Brand logo & SVG illustrations
├── includes/
│   ├── auth.php                  # Session guards, CSRF protection, flash helpers
│   ├── header.php                # Shared HTML head & external stylesheet links
│   ├── navbar.php                # Top navigation bar
│   ├── sidebar.php               # Role-aware sidebar navigation
│   └── footer.php                # Shared footer & external JS script links
├── customer/                     # Customer portal views
│   ├── dashboard.php
│   ├── meal-calendar.php
│   ├── meal-plans.php
│   ├── budget.php
│   ├── payments.php
│   ├── consumption.php
│   ├── preferences.php
│   └── feedback.php
├── restaurant/                   # Restaurant partner portal views
│   ├── dashboard.php
│   ├── meal-plans.php
│   ├── menus.php
│   ├── bookings.php
│   ├── food-preparation.php
│   ├── meal-confirmation.php
│   └── feedback-management.php
├── staff/                        # Kitchen & delivery staff portal views
│   ├── dashboard.php
│   ├── preparation-list.php
│   └── meal-tracking.php
├── backend/                      # Form processors & JSON API endpoints
│   ├── auth/
│   ├── bookings/
│   ├── meal-plans/
│   ├── budget/
│   ├── payments/
│   ├── consumption/
│   ├── preparation/
│   ├── tracking/
│   ├── preferences/
│   └── feedback/
└── database/
    └── meallink.sql              # Complete MySQL schema & sample seed data
```

---

## Database Setup (XAMPP + MySQL)

1. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Import `database/meallink.sql` using **one** of the following methods:
   - **Option A — phpMyAdmin:**
     1. Visit `http://localhost/phpmyadmin`.
     2. Click **Import** in the top navigation bar.
     3. Select `MealLink/database/meallink.sql` and click **Go**.
     4. This automatically creates the `meallink` database, all 11 relational tables, and sample data.
   - **Option B — MySQL CLI (Windows XAMPP):**
     ```cmd
     C:\xampp\mysql\bin\mysql.exe -u root < "C:\xampp\htdocs\MealLink\database\meallink.sql"
     ```

---

## Project Configuration

Database settings are defined in `config/database.php`:

```php
define('DB_HOST', getenv('MEALLINK_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('MEALLINK_DB_NAME') ?: 'meallink');
define('DB_USER', getenv('MEALLINK_DB_USER') ?: 'root');
define('DB_PASS', getenv('MEALLINK_DB_PASS') !== false ? (string) getenv('MEALLINK_DB_PASS') : '');
```

- Default XAMPP settings (`127.0.0.1`, database `meallink`, user `root`, empty password) work out of the box.
- If your MySQL root user has a password or runs on a custom host/port, update `config/database.php` or set the `MEALLINK_DB_*` environment variables.

---

## How to Run the Application

1. Place or copy the `MealLink` folder into your XAMPP document root:
   `C:\xampp\htdocs\MealLink`
2. Ensure **Apache** and **MySQL** are running in the XAMPP Control Panel.
3. Open your browser and navigate to:
   `http://localhost/MealLink/`
4. Click **Sign In** (`http://localhost/MealLink/login.php`) or **Get Started** (`http://localhost/MealLink/register.php`).

---

## Demo Accounts

All seeded demo accounts use the password: `password123`

| Role | Email | Portal Highlights |
| :--- | :--- | :--- |
| **Customer** | `amina@meallink.local` | Meal calendar, subscriptions, budget chart, payments, consumption, preferences, feedback |
| **Restaurant** | `chef@greenbowl.local` | Meal plans, daily menus, booking confirmation, food prep queue, handoff confirmation, feedback replies |
| **Staff** | `tarek@meallink.local` | Daily preparation checklist and delivery/handoff tracking |

*(Quick-fill buttons for all three demo roles are also available directly on `login.php`.)*
