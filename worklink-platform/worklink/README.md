# WorkLink Platform

A comprehensive web platform connecting informal workers (carpenters, plumbers, electricians, tailors, hairdressers, etc.) with clients who need their services.

## Features

### 🧑‍💼 User Dashboard (Workers & Clients)
- User registration and login with email/phone & password
- Profile creation with photo, bio, skills, location, availability, and pricing
- Job search with filters (location, skill, price, etc.)
- Job application and bid submission
- Job posting (by clients)
- Real-time messaging/chat between client and worker
- Reviews and ratings system
- Wallet system with balance, withdrawal, and deposit options
- Notifications (new job alerts, message alerts, bid acceptance)
- Booking calendar and work history

### 🛠 Admin Dashboard
- Secure admin authentication
- View and manage all users (workers & clients)
- View all job posts and applications
- Approve or suspend accounts
- Review reported users or jobs
- Site-wide statistics: number of users, jobs completed, active jobs, earnings
- Admin panel for sending platform-wide notifications
- Feature or promote certain workers

### 🌟 Additional Features
- Mobile-responsive design
- Category-based service directory
- Blog/News section for updates or tips
- Support center with FAQs and contact form
- Multi-language support (English and French)
- Secure backend with user roles (admin, client, worker)

## Tech Stack

- **Frontend**: HTML, CSS, JavaScript
- **Backend**: PHP with custom API
- **Database**: MySQL
- **Authentication**: JWT (JSON Web Tokens)
- **Styling**: Custom CSS with responsive design
- **Icons**: Font Awesome

## Installation & Setup

### Prerequisites
- Web server (Apache/Nginx)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Modern web browser

### Database Setup

1. Create a MySQL database named `worklink`
2. Import the database schema:
   ```bash
   mysql -u your_username -p worklink < database/worklink_database.sql
   ```

### Backend Configuration

1. Update database credentials in `backend/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'worklink');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

2. Configure JWT secret key:
   ```php
   define('JWT_SECRET', 'your_secure_secret_key');
   ```

3. Set up file upload directory:
   ```bash
   mkdir assets/uploads
   chmod 755 assets/uploads
   ```

### Web Server Configuration

#### Apache
Create `.htaccess` file in the root directory:
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/(.*)$ backend/api/index.php [QSA,L]
```

#### Nginx
Add to your server configuration:
```nginx
location /api/ {
    try_files $uri $uri/ /backend/api/index.php?$query_string;
}
```

### Frontend Setup

1. Ensure all files are accessible via web server
2. Update API base URL in JavaScript files if needed
3. Test responsive design on different devices

## Default Login Credentials

### Admin Account
- **Email**: admin@worklink.com
- **Password**: password (change immediately)

### Test Worker Account
- **Email**: john.carpenter@email.com
- **Password**: password

### Test Client Account
- **Email**: client1@email.com
- **Password**: password

## API Endpoints

### Authentication
- `POST /api/auth/register` - User registration
- `POST /api/auth/login` - User login
- `GET /api/auth/profile` - Get user profile
- `PUT /api/auth/profile` - Update user profile

### Jobs
- `GET /api/jobs` - Get jobs with filters
- `POST /api/jobs` - Create new job
- `GET /api/jobs/{id}` - Get job details
- `POST /api/jobs/{id}/apply` - Apply for job

### Messages
- `GET /api/messages?conversations=true` - Get conversations
- `POST /api/messages?send=true` - Send message
- `GET /api/messages?conversation=true&user_id={id}` - Get conversation messages

### Admin (Requires admin role)
- `GET /api/admin/stats` - Get dashboard statistics
- `GET /api/admin/users` - Get all users
- `PUT /api/admin/user-status` - Update user status

## File Structure

```
worklink/
├── frontend/
│   ├── index.html              # Landing page
│   ├── client-dashboard.html   # Client dashboard
│   ├── worker-dashboard.html   # Worker dashboard
│   └── admin-dashboard.html    # Admin dashboard
├── backend/
│   ├── config.php             # Configuration
│   ├── database.php           # Database connection
│   ├── jwt_handler.php        # JWT authentication
│   ├── models/                # Data models
│   │   ├── User.php
│   │   ├── Job.php
│   │   └── Message.php
│   └── api/                   # API endpoints
│       ├── index.php
│       ├── auth.php
│       ├── jobs.php
│       ├── messages.php
│       └── admin.php
├── assets/
│   ├── css/                   # Stylesheets
│   │   ├── main.css
│   │   ├── responsive.css
│   │   └── dashboard.css
│   ├── js/                    # JavaScript files
│   │   ├── main.js
│   │   ├── auth.js
│   │   └── client-dashboard.js
│   └── images/                # Image assets
├── database/
│   └── worklink_database.sql  # Database schema and sample data
└── docs/
    └── README.md              # This file
```

## Security Features

- Password hashing with bcrypt
- JWT token-based authentication
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- CSRF protection
- File upload validation
- Rate limiting (recommended for production)

## Browser Support

- Chrome 70+
- Firefox 65+
- Safari 12+
- Edge 79+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support and questions:
- Email: support@worklink.com
- Documentation: [Link to docs]
- Issues: [Link to issue tracker]

## Changelog

### Version 1.0.0 (2025-01-08)
- Initial release
- User registration and authentication
- Job posting and application system
- Real-time messaging
- Admin dashboard
- Responsive design
- Multi-language support (basic)

## Roadmap

### Version 1.1.0 (Planned)
- Payment integration
- Advanced search filters
- Mobile app
- Video calling
- Advanced analytics

### Version 1.2.0 (Planned)
- AI-powered job matching
- Automated scheduling
- Advanced reporting
- Third-party integrations

