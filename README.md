# HandyHome - Home Services Platform
### Bachelor's Final Project

A complete, modern home services booking platform similar to Sheba.xyz and Fiverr, built with PHP, MySQL, Bootstrap, HTML, and CSS.

---

## � Quick Start (For Sharing/Deployment)

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx web server
- Composer (optional - vendor folder is included)

### Setup in 5 Minutes

**1. Extract and Place Files**
```
Extract to your web server directory:
- XAMPP: C:\xampp\htdocs\home-services-fixed-v2\
- WAMP: C:\wamp64\www\home-services-fixed-v2\
- LAMP: /var/www/html/home-services-fixed-v2\
```

**2. Create Database**
- Open phpMyAdmin: `http://localhost/phpmyadmin`
- Create database: `home_services_platform`

**3. Import Database**
- In phpMyAdmin, select the database
- Go to "Import" tab
- Choose `database.sql` file
- Click "Go"

**4. Update Database Credentials (if needed)**
- Open: `includes/config.php`
- Update `DB_USER` and `DB_PASS` if different from defaults

**5. Start Using**
- Homepage: `http://localhost/home-services-fixed-v2/`
- Login: `http://localhost/home-services-fixed-v2/login.php`
  - Email: `admin@handyhome.com`
  - Password: `password`

### Email Verification & Password Reset
- ✅ Email verification works automatically when users sign up
- ✅ Password reset emails are sent when requested
- ✅ All emails are sent from: **farhanchow999@gmail.com**
- No configuration needed - emails are pre-configured and ready to use!

---

## �📋 Table of Contents
- [Features](#features)
- [Technologies Used](#technologies-used)
- [Installation Guide](#installation-guide)
- [Database Setup](#database-setup)
- [Project Structure](#project-structure)
- [User Roles](#user-roles)
- [Key Features Explained](#key-features-explained)
- [Screenshots](#screenshots)
- [Credits](#credits)

---

## ✨ Features

### For Customers
- ✅ User registration with email verification
- ✅ Browse services by categories
- ✅ Search and filter services
- ✅ Book services with scheduling
- ✅ Order management dashboard
- ✅ Favorite/wishlist services
- ✅ Rate and review providers
- ✅ Message providers
- ✅ Profile management

### For Service Providers
- ✅ Provider registration with document verification (NID, Trade License)
- ✅ Admin approval system
- ✅ Create and manage services
- ✅ Order management
- ✅ Earnings tracking
- ✅ Review management
- ✅ Profile and business details management
- ✅ Upload service gallery images

### For Admin
- ✅ Dashboard with statistics
- ✅ Approve/reject providers
- ✅ Manage all users (customers & providers)
- ✅ Manage service categories
- ✅ View and manage all orders
- ✅ Review and ratings moderation
- ✅ Site settings management
- ✅ Generate reports

### General Features
- ✅ Modern, clean, and responsive design
- ✅ Email verification system
- ✅ Secure password hashing
- ✅ File upload for documents and images
- ✅ Rating and review system
- ✅ Order status tracking
- ✅ Notification system
- ✅ Search functionality
- ✅ Payment integration ready
- ✅ Mobile-responsive interface

---

## 🛠 Technologies Used

- **Backend:** PHP 7.4+
- **Database:** MySQL 5.7+
- **Frontend:** HTML5, CSS3, JavaScript
- **CSS Framework:** Bootstrap 5.3
- **Icons:** Font Awesome 6.4
- **Fonts:** Google Fonts (Inter, Playfair Display)
- **Server:** Apache (XAMPP/WAMP/LAMP)

---

## 📥 Installation Guide

### Prerequisites
1. **Install XAMPP/WAMP/LAMP**
   - Download from: https://www.apachefriends.org/
   - Install and start Apache and MySQL services

2. **Install a Code Editor** (Optional but recommended)
   - VS Code: https://code.visualstudio.com/
   - Or any other editor of your choice

### Step-by-Step Installation

#### 1. Download and Extract Files
```bash
# Extract the zip file to your web server directory
# For XAMPP: C:\xampp\htdocs\
# For WAMP: C:\wamp64\www\
# For LAMP: /var/www/html/

# Folder should be: htdocs/home-services-platform/
```

#### 2. Create Database
```bash
# Open phpMyAdmin: http://localhost/phpmyadmin
# Click on "New" to create a database
# Database name: home_services_platform
# Collation: utf8mb4_general_ci
```

#### 3. Import Database
```bash
# In phpMyAdmin, select the database you just created
# Click on "Import" tab
# Choose the file: database.sql
# Click "Go" to import
```

#### 4. Configure Database Connection
```php
# Open: includes/config.php
# Update these lines with your database credentials:

define('DB_HOST', 'localhost');
define('DB_USER', 'root');           // Your MySQL username
define('DB_PASS', '');               // Your MySQL password (default is empty for XAMPP)
define('DB_NAME', 'home_services_platform');
```

#### 5. Set File Permissions
```bash
# Make uploads folders writable (Linux/Mac only)
chmod -R 755 uploads/
chmod -R 755 uploads/profile/
chmod -R 755 uploads/services/
chmod -R 755 uploads/documents/
```

#### 6. Access the Website
```
Home Page: http://localhost/home-services-platform/
Admin Login: http://localhost/home-services-platform/login.php
   Email: admin@handyhome.com
  Password: password
```

---

## 🗄 Database Setup

### Database Structure
The database consists of the following main tables:

1. **users** - Stores all user accounts (customers, providers, admin)
2. **provider_details** - Additional information for providers
3. **service_categories** - Service category master data
4. **services** - Service listings by providers
5. **orders** - Customer booking records
6. **reviews** - Ratings and reviews
7. **favorites** - Customer wishlist
8. **notifications** - System notifications
9. **messages** - Chat between customers and providers
10. **payments** - Payment transaction records
11. **coupons** - Discount coupon codes
12. **contact_messages** - Contact form submissions
13. **site_settings** - Site configuration

### Default Data Included
- ✅ Admin account (email: admin@handyhome.com, password: password)
- ✅ 10 service categories (Cleaning, Plumbing, Electrical, etc.)
- ✅ Site settings

---

## 📁 Project Structure

```
home-services-platform/
│
├── admin/                      # Admin panel files
│   ├── dashboard.php          # Admin dashboard
│   ├── users.php              # Manage users
│   ├── providers.php          # Approve providers
│   ├── categories.php         # Manage categories
│   ├── orders.php             # View all orders
│   └── settings.php           # Site settings
│
├── customer/                   # Customer dashboard
│   ├── dashboard.php          # Customer dashboard
│   ├── orders.php             # Customer orders
│   ├── favorites.php          # Wishlist
│   ├── profile.php            # Profile settings
│   └── messages.php           # Chat/messages
│
├── provider/                   # Provider dashboard
│   ├── dashboard.php          # Provider dashboard
│   ├── services.php           # Manage services
│   ├── add-service.php        # Add new service
│   ├── orders.php             # Provider orders
│   ├── earnings.php           # Earnings report
│   └── profile.php            # Profile settings
│
├── includes/                   # PHP includes
│   └── config.php             # Database & configuration
│
├── css/                        # Stylesheets
│   └── style.css              # Main stylesheet
│
├── js/                         # JavaScript files
│   └── main.js                # Main JS file
│
├── images/                     # Static images
│
├── uploads/                    # User uploads
│   ├── profile/               # Profile pictures
│   ├── services/              # Service images
│   └── documents/             # Verification documents
│
├── index.php                   # Homepage
├── login.php                   # Login page
├── register.php               # Customer registration
├── provider-register.php      # Provider registration
├── verify-email.php           # Email verification handler
├── logout.php                 # Logout handler
├── services.php               # Browse services
├── service-detail.php         # Service details
├── contact.php                # Contact page
├── about.php                  # About page
├── database.sql               # Database dump
└── README.md                  # This file
```

---

## 👥 User Roles

### 1. Admin
**Access:** Complete system control

**Credentials (default):**
- Email: admin@handyhome.com
- Password: password

**Capabilities:**
- Approve/reject provider registrations
- Manage all users
- Manage service categories
- View all orders and transactions
- Moderate reviews
- Configure site settings
- Generate reports

### 2. Service Provider
**Registration:** Requires admin approval after email verification

**Capabilities:**
- Create and manage service listings
- Upload service images
- Manage orders/bookings
- Track earnings
- Respond to customer reviews
- Update business profile
- Chat with customers

**Required Documents:**
- National ID (NID) card image
- Trade License (optional)
- Business information

### 3. Customer
**Registration:** Immediate access after email verification

**Capabilities:**
- Browse and search services
- Book services
- Track orders
- Rate and review services
- Manage favorites/wishlist
- Update profile
- Chat with providers

---

## 🔑 Key Features Explained

### 1. Email Verification System
- Users must verify their email before accessing the platform
- Verification link sent via email upon registration
- Token-based verification for security

### 2. Provider Approval Workflow
```
Provider Registration → Email Verification → Admin Review → Approval/Rejection → Provider can add services
```

### 3. Service Booking Flow
```
Customer browses services → Selects service → Books with date/time → Provider confirms → Service delivered → Customer reviews
```

### 4. File Upload System
- Profile pictures (customers & providers)
- Service images
- NID cards and trade licenses
- Maximum file size: 5MB
- Allowed formats: JPG, JPEG, PNG, GIF, PDF

### 5. Rating System
- 5-star rating system
- Written reviews
- Provider can respond to reviews
- Average rating displayed on provider profile

---

## 🎨 Customization Guide

### Changing Colors
Edit `css/style.css`:
```css
:root {
    --primary-color: #4F46E5;      /* Change this for primary color */
    --secondary-color: #10B981;    /* Change this for secondary color */
}
```

### Changing Site Name and Logo
Edit `includes/config.php`:
```php
define('SITE_NAME', 'Your Site Name');
define('SITE_URL', 'http://localhost/your-folder/');
define('ADMIN_EMAIL', 'your-email@example.com');
```

### Adding New Service Categories
1. Login as admin
2. Go to Admin Dashboard → Categories
3. Click "Add Category"
4. Fill in category details
5. Choose an icon from Font Awesome

---

## 🔒 Security Features

- ✅ Password hashing using PHP's `password_hash()`
- ✅ SQL injection prevention with `mysqli_real_escape_string()`
- ✅ XSS protection with `htmlspecialchars()`
- ✅ Session management
- ✅ File upload validation
- ✅ Email verification
- ✅ Admin approval for providers
- ✅ CSRF protection (recommended to add)

---

## 📧 Email Configuration

**Default:** Uses PHP's `mail()` function (may not work on localhost)

**For Production (Recommended):**
1. Install PHPMailer:
```bash
composer require phpmailer/phpmailer
```

2. Update `includes/config.php`:
```php
// Replace the send_email() function with PHPMailer implementation
```

**Testing Emails on Localhost:**
- Use MailHog: https://github.com/mailhog/MailHog
- Or configure Fake Sendmail for XAMPP

---

## 🚀 Deployment Guide

### For Live Server (e.g., Hostinger, Bluehost)

1. **Upload Files**
   - Use FileZilla or cPanel File Manager
   - Upload all files to `public_html/` or subdirectory

2. **Create Database**
   - Create MySQL database via cPanel
   - Import `database.sql`

3. **Update Configuration**
   - Edit `includes/config.php` with live database credentials
   - Update `SITE_URL` to your domain

4. **Set Permissions**
   - uploads/ folder: 755
   - config.php: 644

5. **Test Everything**
   - Registration
   - Email verification
   - Login
   - Service booking

---

## 🐛 Troubleshooting

### Common Issues

**1. Database Connection Error**
```
Solution: Check credentials in includes/config.php
```

**2. Email Not Sending**
```
Solution: Configure SMTP or use PHPMailer
```

**3. Upload Not Working**
```
Solution: Check folder permissions (755 for uploads/)
```

**4. Blank Page After Login**
```
Solution: Check if session_start() is called in config.php
```

**5. CSS/Images Not Loading**
```
Solution: Check file paths and folder structure
```

---

## 📝 TODO / Future Enhancements

- [ ] Payment gateway integration (Stripe, PayPal, bKash)
- [ ] Real-time chat using WebSockets
- [ ] SMS notifications
- [ ] Advanced search with filters
- [ ] Service packages
- [ ] Subscription plans for providers
- [ ] Mobile app (React Native/Flutter)
- [ ] Analytics dashboard
- [ ] Multi-language support
- [ ] Social media login (Google, Facebook)

---

## 📄 License

This project is created for educational purposes (Bachelor's Final Project).
Free to use and modify for your academic projects.

---

## 👨‍💻 Credits

**Developed by:** [Your Name]
**Project Type:** Bachelor's Final Year Project
**Institution:** [Your University Name]
**Year:** 2024

**Technologies:**
- PHP
- MySQL
- Bootstrap 5
- Font Awesome
- Google Fonts

---

## 📞 Support

For any questions or issues:
- Email: your-email@example.com
- GitHub: [Your GitHub Profile]

---

## 🌟 Acknowledgments

- Bootstrap Team for the amazing CSS framework
- Font Awesome for the icons
- Google Fonts for the typography
- Stack Overflow community for solutions

---

**Happy Coding! 🚀**

Remember to change the default admin password after first login!
