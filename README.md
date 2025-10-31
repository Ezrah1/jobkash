# Jobkash - Modern Job Board Platform

A comprehensive job board application built with PHP, featuring advanced search capabilities, user authentication, and job management.

## ✨ Features

- 🔍 Advanced job search and filtering
- 👤 Multi-role authentication (Jobseeker, Employer, Admin)
- 🏢 Company profiles and management
- 📝 Job application system
- 🔔 Job alerts and notifications
- 📊 Analytics dashboard
- 🔐 Secure authentication with MFA support
- 🌍 Multi-country support

## 🚀 Quick Start

### Requirements

- PHP >= 8.1
- Composer
- MySQL/MariaDB
- XAMPP (for Windows) or Apache/Nginx
- Required PHP extensions: pdo, pdo_mysql, mbstring, openssl, json

### Installation

1. **Clone the repository**

   ```bash
   git clone https://github.com/yourusername/jobkash.git
   cd jobkash
   ```

2. **Install dependencies**

   ```bash
   composer install
   ```

3. **Configure environment**

   ```bash
   cp .env.example .env
   # Edit .env with your database credentials
   ```

4. **Set up database**

   ```bash
   php database/setup.php
   ```

5. **Check environment**

   ```bash
   # Windows
   github\scripts\check-environment.bat

   # Linux/Mac
   chmod +x github/scripts/check-environment.sh
   ./github/scripts/check-environment.sh
   ```

6. **Start development server**
   - XAMPP: Start Apache from XAMPP Control Panel
   - Access: `http://localhost/Jobkash`

## 📁 Project Structure

```
Jobkash/
├── src/App/              # Application core
│   ├── Http/            # HTTP layer (Controllers, Routes, Middleware)
│   ├── Services/        # Business logic services
│   ├── Repositories/    # Data access layer
│   └── Providers/       # Service providers
├── resources/views/     # View templates
├── public/             # Public assets and uploads
├── database/           # Database scripts and migrations
├── tests/              # Test files
├── docs/               # Documentation
├── .github/            # GitHub workflows and templates
└── github/             # GitHub helper scripts
```

## 🛠️ Development

### Running Tests

```bash
# Run all tests
composer test

# Run with coverage
composer test-coverage
```

### Code Quality

```bash
# Check code style
composer cs-check

# Fix code style
composer cs

# Run static analysis
composer stan

# Run all quality checks
composer quality
```

### Available Composer Scripts

- `composer test` - Run PHPUnit tests
- `composer test-coverage` - Generate test coverage report
- `composer cs` - Fix code style issues
- `composer cs-check` - Check code style (dry run)
- `composer stan` - Run PHPStan static analysis
- `composer quality` - Run all quality checks

## 🌐 Deployment

### Cloudflare Tunnel Setup

See [Cloudflare/README.md](Cloudflare/README.md) for Cloudflare tunnel configuration.

### Production Deployment

1. Install production dependencies:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

2. Run database migrations
3. Set up environment variables
4. Configure web server
5. Set proper file permissions

See [github/scripts/deploy.sh](github/scripts/deploy.sh) for automated deployment.

## 📚 Documentation

- [Authentication System](docs/UNIFIED_AUTHENTICATION_SYSTEM.md)
- [QA Checklist](docs/QA_CHECKLIST.md)
- [Routing Solution](COMPLETE_ROUTING_SOLUTION.md)
- [Cloudflare Setup](Cloudflare/README.md)
- [Contributing Guide](CONTRIBUTING.md)

## 🤝 Contributing

We welcome contributions! Please see [CONTRIBUTING.md](CONTRIBUTING.md) for guidelines.

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'feat: add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 🔧 Configuration

### Environment Variables

Key environment variables (see `.env.example`):

- Database connection settings
- Mail configuration
- Session settings
- Security keys

### Database Setup

Run the setup script:

```bash
php database/setup.php
```

This will:

- Create necessary tables
- Set up default admin account
- Seed initial data (if configured)

## 🧪 Testing

### Test Coverage

```bash
composer test-coverage
```

View coverage report in `coverage/index.html`

### Running Specific Tests

```bash
vendor/bin/phpunit tests/AuthenticationTest.php
```

## 📋 CI/CD

GitHub Actions workflows are configured for:

- ✅ Automated testing on push/PR
- ✅ Code quality checks
- ✅ Release automation

See [.github/workflows/](.github/workflows/) for workflow definitions.

## 🐛 Issues & Support

- **Bug Reports**: Use the [bug report template](.github/ISSUE_TEMPLATE/bug_report.md)
- **Feature Requests**: Use the [feature request template](.github/ISSUE_TEMPLATE/feature_request.md)
- **Questions**: Check existing issues or create a new discussion

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 👥 Authors

- Jobkash Team - [team@jobkash.com](mailto:team@jobkash.com)

## 🙏 Acknowledgments

- Built with modern PHP best practices
- Uses PSR standards for code organization
- Implements secure authentication patterns

---

Made with ❤️ by the Jobkash Team
