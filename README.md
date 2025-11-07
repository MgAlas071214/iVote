# Online Voting System (Enhanced)

A secure, feature-rich online voting system built with PHP, MySQL, and Bootstrap. This enhanced version includes comprehensive security improvements, performance optimizations, and better user experience.

## 🚀 Features

### Core Functionality
- **Multi-Election Support**: Create and manage multiple elections simultaneously
- **Position-Based Voting**: Support for multiple positions within each election
- **Candidate Management**: Add, edit, and manage candidates with photos
- **Real-time Results**: View election results with vote counts and percentages
- **User Management**: Admin and voter role management
- **Passkey Protection**: Secure elections with unique passkeys

### Security Enhancements
- **CSRF Protection**: Cross-Site Request Forgery protection on all forms
- **Rate Limiting**: Prevent brute force attacks on login and passkey verification
- **Input Validation**: Comprehensive input sanitization and validation
- **Secure File Uploads**: Protected file upload with malicious content detection
- **Session Security**: Enhanced session management with integrity validation
- **Password Security**: Strong password requirements and secure hashing
- **Security Logging**: Comprehensive logging of security events
- **XSS Protection**: Output encoding to prevent cross-site scripting

### Performance Optimizations
- **Query Caching**: Intelligent caching system for database queries
- **Image Optimization**: Automatic image resizing and compression
- **Performance Monitoring**: Query execution time tracking
- **Memory Management**: Optimized memory usage and limits
- **Database Indexing**: Improved database schema with proper indexes

### User Experience
- **Responsive Design**: Mobile-friendly Bootstrap interface
- **Error Handling**: User-friendly error messages and pages
- **Progress Tracking**: Visual feedback during voting process
- **Avatar Support**: User profile pictures
- **Intuitive Navigation**: Clean and organized interface

## 🛠️ Technology Stack

- **Backend**: Native PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **UI Framework**: Bootstrap 5.3
- **Icons**: Font Awesome 6.0
- **Security**: PHP password_hash(), PDO prepared statements

## 📁 Project Structure

```
OVS/
├── config/
│   └── database.php          # Database configuration and connection
├── includes/
│   ├── session.php           # Session management and authentication
│   ├── header.php            # Common header template
│   └── footer.php            # Common footer template
├── assets/
│   ├── css/
│   │   └── style.css         # Custom styles
│   └── js/
│       └── script.js         # JavaScript functionality
├── user/
│   ├── dashboard.php         # User dashboard
│   ├── elections.php         # Elections listing
│   ├── vote.php             # Voting interface
│   └── vote_process.php     # Vote processing
├── admin/
│   ├── dashboard.php         # Admin dashboard
│   ├── elections.php         # Election management
│   └── create_election.php   # Create elections
├── uploads/
│   └── candidates/           # Candidate photos (if needed)
├── index.php                 # Landing page
├── login.php                 # Login page
├── register.php              # Registration page
├── logout.php                # Logout functionality
├── database.sql              # Database setup script
└── README.md                 # This file
```

## 🚀 Installation & Setup

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- PHP extensions: PDO, PDO_MySQL

### Step 1: Download and Extract
1. Download the project files
2. Extract to your web server directory (e.g., `htdocs/OVS/`)

### Step 2: Database Setup
1. Create a MySQL database named `ovs_db`
2. Import the core schema and seed data:
   - Using phpMyAdmin: Import `database.sql`
   - Or via CLI:
     ```bash
     mysql -u root -p ovs_db < database.sql
     ```
3. Import supporting tables required by authentication and admin features:
   - `add_user_sessions_table.sql`
   - `add_staff_assignments_table.sql`
   (Use phpMyAdmin to import each file or run them via CLI.)

### Step 3: Configure Database
1. Edit `config/database.php`
2. Update database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'ovs_db');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

### Step 4: Web Server Configuration
1. Ensure your web server can access the project directory
2. Set proper permissions for the `uploads/` directory (if using file uploads)
3. Configure URL rewriting if needed

### Step 5: Test the System
1. Open your browser and navigate to the project URL
2. The system will automatically initialize any missing tables on first visit
3. Use the default admin account seeded during migration:
   - **Email**: `admin@ovs.com`
   - **Password**: `password` (from `database.sql`)
   - If you prefer `admin123`: delete the admin row in `users` and refresh the homepage to let the app auto-seed the admin with Argon2id-hashed `admin123`.
     ```sql
     DELETE FROM users WHERE email = 'admin@ovs.com';
     ```
4. Immediately change the admin password in the UI to a strong one.

## 👥 Default Accounts

### Admin Account
- **Email**: admin@ovs.com
- **Password**: `password` (seeded via SQL) or `admin123` if auto-seeded by the app
- **Role**: Administrator

### Sample User Accounts
- **Email**: alice@example.com
- **Password**: password123
- **Role**: User

(Additional sample users are included in the database setup)

## 🔧 Configuration

### Database Settings
Edit `config/database.php` to match your MySQL setup:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ovs_db');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### Security Settings
- Session timeout can be configured in `includes/session.php`
- Password requirements can be modified in registration forms
- File upload settings can be adjusted for candidate photos

## 📊 Database Schema

### Users Table
- `id` - Primary key
- `first_name`, `middle_name`, `last_name`, `suffix`
- `email` - Unique email address
- `password` - Hashed password (Argon2id recommended)
- `id_number` - Unique ID per user
- `college`, `year_section`
- `avatar` - Optional profile image
- `role` - User role (user/admin)
- `has_voted` - Boolean flag
- `is_active` - Boolean flag used by authentication
- `created_at` - Registration timestamp

### Elections Table
- `id` - Primary key
- `title` - Election title
- `description` - Election description
- `start_date` - Voting start date/time
- `end_date` - Voting end date/time
- `status` - Election status (active/inactive/completed)
- `created_at` - Creation timestamp

### Candidates Table
- `id` - Primary key
- `election_id` - Foreign key to elections
- `name` - Candidate name
- `photo` - Optional photo filename
- `description` - Candidate description
- `created_at` - Creation timestamp

### Votes Table
- `id` - Primary key
- `user_id` - Foreign key to users
- `election_id` - Foreign key to elections
- `candidate_id` - Foreign key to candidates
- `vote_time` - Vote timestamp
- Unique constraint on (user_id, election_id)

## 🔒 Security Features

### Authentication & Authorization
- Session-based authentication
- Role-based access control
- Secure password hashing with `password_hash()`
- Protection against session hijacking

### Data Protection
- SQL injection prevention with prepared statements
- XSS protection with `htmlspecialchars()`
- CSRF protection through session validation
- Input validation and sanitization

### Vote Security
- One vote per user per election
- Real-time vote validation
- Secure vote processing with multiple checks
- Audit trail for all votes

## 🎨 User Interface

### Design Features
- **Responsive Design** - Works on desktop, tablet, and mobile
- **Modern UI** - Clean, professional interface using Bootstrap 5
- **Interactive Elements** - Real-time updates and smooth animations
- **Accessibility** - Proper ARIA labels and keyboard navigation

### Color Scheme
- Primary: Blue gradient (#667eea to #764ba2)
- Success: Green gradient (#56ab2f to #a8e6cf)
- Danger: Red gradient (#ff416c to #ff4b2b)
- Info: Blue gradient for alerts and notifications

## 📱 Mobile Responsiveness

The system is fully responsive and optimized for:
- **Desktop**: Full feature access with detailed views
- **Tablet**: Optimized layouts with touch-friendly controls
- **Mobile**: Streamlined interface for voting on-the-go

## 🔧 Customization

### Styling
- Edit `assets/css/style.css` for custom styles
- Modify Bootstrap variables for theme changes
- Add custom animations and transitions

### Functionality
- Extend JavaScript in `assets/js/script.js`
- Add new features by creating additional PHP files
- Modify database schema for additional fields

### Localization
- Text strings can be extracted for translation
- Date formats can be customized
- Language-specific content can be added

## 🚀 Deployment

### Production Checklist
1. **Security**
   - Change default admin password
   - Use HTTPS in production
   - Configure proper file permissions
   - Enable error logging

2. **Performance**
   - Enable PHP OPcache
   - Configure MySQL query cache
   - Use CDN for static assets
   - Implement caching strategies

3. **Monitoring**
   - Set up error monitoring
   - Configure backup systems
   - Monitor database performance
   - Track user analytics

## 🐛 Troubleshooting

### Common Issues

**Database Connection Error**
- Verify database credentials in `config/database.php`
- Ensure MySQL service is running
- Check database permissions

**Session Issues**
- Verify PHP session configuration
- Check file permissions for session storage
- Clear browser cookies if needed

**Voting Problems**
- Ensure election is active and within date range
- Check if user has already voted
- Verify candidate exists for the election

### Debug Mode
Enable error reporting for development:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 📈 Performance Optimization

### Database Optimization
- Indexes are created on frequently queried columns
- Use prepared statements for all queries
- Implement query result caching where appropriate

### Frontend Optimization
- Minified CSS and JavaScript files
- Optimized images and assets
- Lazy loading for large datasets

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is open source and available under the [MIT License](LICENSE).

## 📞 Support

For support and questions:
- Create an issue in the repository
- Check the troubleshooting section
- Review the documentation

## 🔄 Updates

### Version 1.0.0
- Initial release with core voting functionality
- User and admin interfaces
- Security features implemented
- Responsive design

---

**Built with ❤️ using native PHP and modern web technologies**
