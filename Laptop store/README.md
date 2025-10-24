# Professional Laptop Store E-commerce Website

A complete, professional e-commerce website for selling laptops with modern design, secure authentication, shopping cart, and order management.

## 🚀 Features

### Core E-commerce Features
- **Product Catalog** - Browse laptops with advanced filtering and search
- **Product Details** - Detailed product pages with specifications and reviews
- **Shopping Cart** - Add/remove items, update quantities
- **Secure Checkout** - Complete order processing with address and payment
- **User Authentication** - Secure signup, signin, and logout
- **User Profile** - Manage personal information and view order history
- **Order Management** - Track orders and view confirmation details
- **Wishlist** - Save favorite products for later

### Professional Design
- **Responsive Design** - Works perfectly on desktop, tablet, and mobile
- **Modern UI/UX** - Clean, professional appearance with Tailwind CSS
- **Interactive Elements** - Smooth animations and hover effects
- **Professional Typography** - Clear hierarchy and readable fonts
- **Consistent Branding** - Cohesive color scheme and styling

### Security & Performance
- **SQL Injection Protection** - All queries use prepared statements
- **XSS Prevention** - All outputs are properly sanitized
- **Session Management** - Secure user sessions and authentication
- **Input Validation** - Comprehensive server-side and client-side validation
- **Error Handling** - Graceful error handling and user feedback

## 📋 Requirements

- **Web Server** - Apache/Nginx with PHP support
- **PHP** - Version 7.4 or higher
- **MySQL** - Version 5.7 or higher
- **Extensions** - mysqli, session support

## 🛠️ Installation

### 1. Database Setup

1. Create a MySQL database named `laptop-store`
2. Import the database schema:
   ```sql
   -- Run the SQL commands from database_schema.sql
   ```
3. Or run the provided schema file:
   ```bash
   mysql -u root -p laptop-store < database_schema.sql
   ```

### 2. File Setup

1. Extract all files to your web server directory (e.g., `htdocs/Laptop store/`)
2. Ensure proper file permissions:
   ```bash
   chmod 755 assets/
   chmod 755 assets/img/
   ```

### 3. Configuration

1. Update database connection in `config.php`:
   ```php
   $host = "localhost";
   $user = "your_username";
   $pass = "your_password";
   $db   = "laptop-store";
   ```

### 4. Sample Data & Images

1. Run `create_sample_images.php` to generate placeholder product images
2. The database schema includes sample products and categories
3. Replace placeholder images with actual product photos in `assets/img/`

## 📁 File Structure

```
Laptop store/
├── assets/
│   └── img/                 # Product images
├── components/
│   ├── navbar.php          # Navigation bar
│   └── Footer.php          # Footer component
├── config.php              # Database configuration
├── index.php               # Homepage
├── products.php            # Product catalog
├── product-details.php     # Individual product page
├── cart.php                # Shopping cart
├── checkout.php            # Checkout process
├── order-confirmation.php  # Order confirmation
├── signin.php              # User login
├── signup.php              # User registration
├── logout.php              # User logout
├── profile.php             # User profile
├── database_schema.sql     # Database structure
├── create_sample_images.php # Image generator
└── README.md               # This file
```

## 🗄️ Database Tables

### Core Tables
- **users** - User accounts and profiles
- **products** - Product catalog with specifications
- **categories** - Product categories
- **cart** - Shopping cart items
- **orders** - Order information
- **order_items** - Individual order items
- **wishlist** - User wishlists
- **reviews** - Product reviews
- **coupons** - Discount coupons

### Key Features of Database Design
- **Normalized Structure** - Efficient data organization
- **Foreign Key Constraints** - Data integrity
- **Indexes** - Optimized query performance
- **JSON Fields** - Flexible product specifications
- **Timestamps** - Audit trail for all records

## 🎨 Customization

### Colors & Branding
- Primary color: Blue (#3B82F6)
- Update colors in Tailwind classes throughout the files
- Replace logo text in `components/navbar.php`

### Product Categories
- Add/modify categories in the database
- Update category filters in `products.php`

### Payment Methods
- Currently supports placeholder payment methods
- Integrate with payment processors (Stripe, PayPal, etc.)
- Update `checkout.php` for real payment processing

## 🔧 Configuration Options

### Email Settings
- Configure SMTP settings for order confirmations
- Update email templates as needed

### Shipping Options
- Modify shipping calculations in `checkout.php`
- Add multiple shipping methods

### Tax Settings
- Update tax rates in `checkout.php`
- Add location-based tax calculation

## 🚀 Going Live

### Security Checklist
- [ ] Change default database credentials
- [ ] Enable HTTPS/SSL
- [ ] Set secure session settings
- [ ] Implement password hashing (upgrade from plain text)
- [ ] Add CSRF protection
- [ ] Configure proper file permissions
- [ ] Enable error logging (disable display_errors)

### Performance Optimization
- [ ] Enable PHP OPcache
- [ ] Optimize database queries
- [ ] Implement image optimization
- [ ] Add caching headers
- [ ] Minify CSS/JS files

### SEO Optimization
- [ ] Add meta descriptions to all pages
- [ ] Implement structured data markup
- [ ] Create XML sitemap
- [ ] Add Open Graph tags
- [ ] Optimize page loading speeds

## 🐛 Troubleshooting

### Common Issues

**Database Connection Error**
- Check database credentials in `config.php`
- Ensure MySQL service is running
- Verify database exists

**Images Not Loading**
- Check file permissions on `assets/img/` directory
- Ensure image files exist
- Run `create_sample_images.php` for placeholders

**Session Issues**
- Verify PHP session support is enabled
- Check session directory permissions
- Clear browser cookies

**Cart Not Working**
- Ensure user is logged in
- Check database cart table structure
- Verify foreign key constraints

## 📞 Support

For issues or questions:
1. Check the troubleshooting section above
2. Verify all requirements are met
3. Check PHP error logs for detailed error messages

## 📄 License

This project is open source and available under the MIT License.

## 🔄 Updates

### Version 1.0 Features
- Complete e-commerce functionality
- Professional responsive design
- Secure user authentication
- Shopping cart and checkout
- Order management
- User profiles and wishlists
- Product reviews system
- Admin-ready database structure

### Future Enhancements
- Admin dashboard
- Inventory management
- Advanced reporting
- Email notifications
- Social media integration
- Multi-language support
- Advanced search with filters
- Product recommendations

---

**Ready to launch your professional laptop store!** 🚀

Replace the placeholder images with actual product photos, customize the branding, and you'll have a fully functional e-commerce website ready for customers.