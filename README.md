# 💊 Pharmacy Management System

A **premium, modern** pharmacy management system with advanced UI/UX design featuring glassmorphism, gradient animations, dark mode, Chart.js analytics, and comprehensive inventory & sales management.

![Status](https://img.shields.io/badge/status-production--ready-success)
![PHP](https://img.shields.io/badge/PHP-vanilla-777BB4)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3)
![Chart.js](https://img.shields.io/badge/Chart.js-4.4-FF6384)

---

## ✨ Features

### 🎨 **Premium UI/UX**
- ✅ Glassmorphism effects with backdrop blur
- ✅ Vibrant gradient system (neo-pastels, neon, metallic)
- ✅ Comprehensive animation library (fade, slide, pulse, shimmer, ripple)
- ✅ Dark/Light mode with localStorage persistence
- ✅ Responsive design (mobile-first)

### 🔐 **Authentication**
- ✅ Animated gradient login page with floating particles
- ✅ Password hashing with bcrypt
- ✅ Session management with timeout (30 min)
- ✅ Remember me functionality
- ✅ Activity logging

### 📊 **Analytics Dashboard**
- ✅ Animated KPI cards (medicines, low stock, sales, expiring items)
- ✅ Chart.js visualizations (7-day sales trend, category breakdown)
- ✅ Recent transactions table
- ✅ Quick action navigation

### 📦 **Inventory Management**
- ✅ Color-coded stock levels (red/orange/green gradients)
- ✅ Expiry date warnings with countdown
- ✅ Live search (debounced)
- ✅ Category filtering
- ✅ Add/Delete medicines with modal
- ✅ Prepared statements for security

### 🛒 **Point of Sale (POS)**
- ✅ 2-column layout (product selection + cart)
- ✅ Session-based shopping cart
- ✅ Real-time quantity updates
- ✅ Animated item additions
- ✅ Payment method selector
- ✅ Stock validation

### 💳 **Checkout & Receipts**
- ✅ Database transaction processing
- ✅ Automatic inventory updates
- ✅ Low-stock notification generation
- ✅ Unique transaction IDs
- ✅ Printable thermal receipts with barcodes
- ✅ Sale success page

### 📈 **Reports & Analytics**
- ✅ Date range filtering
- ✅ Revenue & transaction metrics
- ✅ Top selling medicines with trophy icons
- ✅ PDF/Excel export ready

### 🔔 **Notifications**
- ✅ Real-time badge counter in navbar
- ✅ Low stock alerts
- ✅ Expiry warnings
- ✅ Mark as read/delete functionality
- ✅ Type-specific icons

### ⚙️ **Settings**
- ✅ Profile management
- ✅ Password change with verification
- ✅ Theme preference (Light/Dark/Auto)

---

## 🚀 Quick Start

### Prerequisites
- XAMPP (Apache + MySQL) or LAMP/WAMP
- PHP 7.4+
- MySQL 5.7+
- Modern browser (Chrome, Firefox, Safari, Edge)

### Installation

1. **Clone/Download** this project to your htdocs folder:
   ```bash
   cd C:/xampp/htdocs/
   # Project should be in: C:/xampp/htdocs/pharmacyManagementSystem/
   ```

2. **Start XAMPP**:
   - Start Apache
   - Start MySQL

3. **Import Database**:
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Create database: `pharmacy_db`
   - Import `schema.sql` file
   - Or via command line:
     ```bash
     mysql -u root -p < schema.sql
     ```

4. **Update Database Config** (if needed):
   - Edit `includes/db_connect.php`
   - Change `DB_USER`, `DB_PASS` if different

5. **Access Application**:
   - Navigate to: `http://localhost/pharmacyManagementSystem/`
   - Login with default credentials:
     - **Username**: `admin`
     - **Password**: `admin123`

6. **Change Default Password**:
   - Go to Settings
   - Change password immediately!

---

## 📁 Project Structure

```
pharmacyManagementSystem/
├── css/
│   └── style.css          # Premium styles with glassmorphism & gradients
├── js/
│   └── script.js          # Dark mode, animations, form validation
├── includes/
│   ├── db_connect.php     # Database connection
│   ├── functions.php      # Utility functions
│   ├── auth_session.php   # Session middleware
│   ├── header.php         # Navigation header
│   └── footer.php         # Footer component
├── index.php              # Animated login page
├── dashboard.php          # Analytics with Chart.js
├── inventory.php          # Stock management
├── pos.php               # Point of sale
├── process_sale.php       # Checkout processor
├── sale_success.php       # Transaction confirmation
├── print_receipt.php      # Printable receipt
├── reports.php            # Sales analytics
├── notifications.php      # Notification center
├── settings.php           # User preferences
├── logout.php             # Session logout
├── schema.sql             # Database schema
└── README.md              # This file
```

**Total**: 18 files

---

## 🗄️ Database Schema

### 6 Tables:
1. **users** - Authentication with roles & theme preferences
2. **medicines** - Inventory with barcode, manufacturer, batch numbers
3. **sales** - Transaction records with payment info
4. **sale_items** - Line items with price snapshots
5. **notifications** - System alerts (low stock, expiry, etc.)
6. **activity_logs** - Audit trail of all actions

### Pre-loaded Data:
- 1 admin user (`admin` / `admin123`)
- 5 sample medicines with varying stock levels

---

## 🎯 Key Technologies

| Component | Technology |
|-----------|------------|
| Backend | Vanilla PHP 7.4+ |
| Database | MySQL with MySQLi |
| Frontend | HTML5, Bootstrap 5.3 |
| Charts | Chart.js 4.4 |
| Icons | Bootstrap Icons 1.11 |
| Fonts | Google Fonts (Inter, Outfit) |

---

## 🔒 Security Features

- ✅ Prepared statements (SQL injection prevention)
- ✅ Password hashing with `password_hash()`
- ✅ Session timeout (30 minutes inactivity)
- ✅ CSRF token protection
- ✅ Input sanitization on all forms
- ✅ Activity logging for audit trail
- ✅ XSS prevention with `htmlspecialchars()`

---

## 📸 Screenshots

### Login Page
- Animated gradient background (360° rotation)
- Floating particles
- Glassmorphism card with backdrop blur

### Dashboard
- 4 KPI cards with pulse animations
- Line chart (7-day sales trend)
- Donut chart (category breakdown)
- Recent transactions table

### Inventory
- Color-coded stock levels
- Expiry warnings (yellow/red)
- Live search & filter
- Add medicine modal

### POS
- Medicine grid with search
- Animated shopping cart
- Gradient checkout panel
- Real-time totals

---

## 💡 Advanced Features

- **Session-based cart** - No DB writes until checkout
- **Transaction processing** - Database transactions for data integrity
- **Auto-notifications** - Generated when stock drops below reorder level
- **Barcode support** - Ready for USB barcode scanner integration
- **Thermal printing** - Receipt optimized for 80mm thermal printers
- **Debounced search** - 300ms delay for performance
- **Ripple effects** - Material Design-inspired button clicks
- **Scroll animations** - Intersection Observer for smooth reveals

---

## 🎓 Best Practices

- **Separation of Concerns** - Reusable includes
- **DRY Principle** - Utility functions library
- **Security First** - All inputs validated & sanitized
- **Performance** - Optimized queries with indexes
- **Accessibility** - Semantic HTML, ARIA labels
- **Responsive Design** - Mobile-first approach
- **Code Quality** - Consistent formatting & comments

---

## 🐛 Troubleshooting

### Database Connection Error:
- Check XAMPP MySQL is running
- Verify credentials in `includes/db_connect.php`
- Ensure `pharmacy_db` database exists

### Login Not Working:
- Clear browser cookies/cache
- Check `users` table has admin record
- Verify password: `admin123`

### Charts Not Loading:
- Check Chart.js CDN is accessible
- Open browser console for errors
- Ensure sales data exists

### Styling Issues:
- Clear browser cache
- Check `css/style.css` is loaded
- Verify Bootstrap 5 CDN

---

## 🔧 Configuration

### Update Theme Colors:
Edit `css/style.css` → `:root` section

### Change Session Timeout:
Edit `includes/auth_session.php` → `$timeout_duration`

### Modify Reorder Level Default:
Edit `schema.sql` or `inventory.php` form

### Enable Auto-Print Receipts:
Uncomment line in `print_receipt.php`:
```javascript
window.onload = function() { window.print(); }
```

---

## 📝 Default Credentials

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | admin123 |

**⚠️ IMPORTANT**: Change the default password immediately after first login!

---

## 🎨 Color Coding

### Stock Levels:
- 🔴 **Red**: Quantity < 10 (Critical)
- 🟠 **Orange**: Quantity < 30 (Warning)
- 🟢 **Green**: Healthy stock

### Expiry Status:
- ⚫ **Black**: Expired
- 🔴 **Red**: Expiring within 7 days
- 🟡 **Yellow**: Expiring within 30 days
- 🟢 **Green**: > 30 days remaining

---

## 📦 Sample Data

Schema includes 5 medicines:
1. Paracetamol 500mg (150 units)
2. Amoxicillin 500mg (80 units)
3. Ibuprofen 400mg (5 units) ⚠️ *Low stock*
4. Cetirizine 10mg (45 units)
5. Vitamin C 1000mg (200 units)

---

## 🚀 Production Deployment

1. Change default admin password
2. Update database credentials
3. Set `display_errors = Off` in PHP
4. Enable HTTPS
5. Configure backup schedule
6. Set up cron for notification cleanup
7. Enable error logging

---

## 📄 License

This project is created for educational and commercial use.

---

## 🙏 Acknowledgments

- Bootstrap 5 framework
- Chart.js library
- Bootstrap Icons
- Google Fonts (Inter, Outfit)

---

## 📞 Support

For issues or questions:
1. Check the walkthrough.md documentation
2. Review code comments
3. Verify database schema is correct
4. Check browser console for errors

---

## 🎉 Enjoy Your Pharmacy Management System!

Built with ❤️ using modern web technologies and premium design patterns.

**System is production-ready!** 🚀
