# Unified Authentication System Documentation

## Overview

The Unified Authentication System is a comprehensive security solution for the Jobkash platform that centralizes authentication, session management, and role-based access control (RBAC). It replaces the previous fragmented authentication approach with a single, secure, and maintainable system.

## Features

### 🔐 Security Features
- **Argon2ID Password Hashing**: Industry-standard password hashing with configurable parameters
- **Secure Session Management**: HttpOnly, Secure, SameSite cookies with session regeneration
- **CSRF Protection**: Token-based protection against cross-site request forgery
- **Rate Limiting**: Protection against brute force attacks
- **Account Lockout**: Automatic account locking after failed login attempts
- **Session Timeout**: Configurable session expiration with activity tracking

### 🛡️ Authentication Features
- **Multi-Factor Authentication (MFA)**: TOTP-based 2FA support
- **Remember Me**: Secure long-term authentication tokens
- **Password Reset**: Secure token-based password reset functionality
- **Email Verification**: Account verification via email tokens
- **Audit Logging**: Comprehensive activity and security event logging

### 👥 Role-Based Access Control (RBAC)
- **Flexible Roles**: System-defined and custom roles
- **Granular Permissions**: Resource-based permission system
- **Role Assignment**: Multiple roles per user with expiration
- **Permission Inheritance**: Hierarchical permission structure

## Architecture

### Core Components

```
┌─────────────────────────────────────────────────────────────┐
│                    Unified Authentication System            │
├─────────────────────────────────────────────────────────────┤
│  UnifiedAuthService  │  SessionValidator  │  DatabaseService │
│  - Authentication    │  - Session Mgmt    │  - Data Access   │
│  - Registration      │  - Role Detection  │  - Transactions  │
│  - Password Mgmt     │  - Access Control  │  - Security      │
│  - MFA Support       │  - Navigation      │  - Logging       │
└─────────────────────────────────────────────────────────────┘
```

### Database Schema

#### Core Tables
- **users**: Enhanced user table with security columns
- **roles**: System and custom roles
- **permissions**: Granular permission definitions
- **role_permissions**: Role-permission mappings
- **user_roles**: User-role assignments

#### Security Tables
- **user_sessions**: Active session tracking
- **remember_tokens**: Long-term authentication tokens
- **password_reset_tokens**: Password reset functionality
- **email_verification_tokens**: Account verification
- **csrf_tokens**: CSRF protection
- **rate_limits**: Rate limiting data

#### Audit Tables
- **user_activity_logs**: User activity tracking
- **security_events**: Security-related events
- **login_attempts**: Login attempt logging

## Installation & Setup

### 1. Database Migration

Run the migration script to set up the enhanced database schema:

```bash
php database/migration_unified_auth_security.php
```

### 2. Configuration

The system uses the following configuration options:

```php
$config = [
    'password_min_length' => 8,
    'password_require_special' => true,
    'session_secure' => isset($_SERVER['HTTPS']),
    'session_httponly' => true,
    'session_samesite' => 'Strict',
    'csrf_token_lifetime' => 3600,
    'rate_limit_window' => 900, // 15 minutes
    'rate_limit_max_attempts' => 5
];
```

### 3. Service Initialization

```php
use App\Services\UnifiedAuthService;
use App\Services\SessionValidator;

$authService = new UnifiedAuthService($db, $config);
$sessionValidator = new SessionValidator($authService);
```

## Usage

### Authentication

#### User Login
```php
$result = $authService->authenticate($email, $password, $rememberMe, $csrfToken);

if ($result['success']) {
    // User authenticated successfully
    $user = $result['user'];
    $session = $result['session'];
    $redirectUrl = $result['redirect_url'];
} else {
    // Handle authentication failure
    $error = $result['error'];
    $code = $result['code'];
}
```

#### User Registration
```php
$userData = [
    'email' => 'user@example.com',
    'password' => 'SecurePassword123!',
    'first_name' => 'John',
    'last_name' => 'Doe',
    'user_type' => 'job_seeker'
];

$result = $authService->register($userData);
```

### Session Management

#### Session Validation
```php
$sessionData = $sessionValidator->validateSession();

if ($sessionData['is_logged_in']) {
    $userRole = $sessionData['user_role'];
    $dashboardUrl = $sessionData['dashboard_url'];
    // User is logged in
} else {
    // Redirect to login
    header("Location: " . $sessionData['redirect_url']);
}
```

#### Role Checking
```php
// Check specific role
if ($sessionValidator->isEmployer()) {
    // User is an employer
}

if ($sessionValidator->isAdmin()) {
    // User is an admin
}

if ($sessionValidator->hasRole('custom_role')) {
    // User has custom role
}
```

### CSRF Protection

#### Generate Token
```php
$csrfToken = $authService->generateCsrfToken();
```

#### Validate Token
```php
if ($authService->validateCsrfToken($token)) {
    // Token is valid
} else {
    // Token is invalid or expired
}
```

### Password Management

#### Password Validation
The system automatically validates password strength:
- Minimum length (configurable)
- Special characters (configurable)
- Mixed case letters
- Numbers

#### Password Reset
```php
// Generate reset token
$token = $authService->generatePasswordResetToken($email);

// Reset password
$result = $authService->resetPassword($token, $newPassword);
```

## Header Integration

### Standard Header
```php
<?php
$sessionData = $sessionValidator->validateSession();
if ($sessionData['is_logged_in']): ?>
    <!-- User is logged in -->
    <span>Welcome, <?= htmlspecialchars($sessionData['user_name']) ?></span>
    <a href="<?= $getAssetPath($sessionData['dashboard_url']) ?>">Dashboard</a>
<?php else: ?>
    <!-- User is not logged in -->
    <a href="<?= $getAssetPath('/auth/login') ?>">Login</a>
<?php endif; ?>
```

### Role-Specific Headers
```php
<?php
$accessCheck = $sessionValidator->validateRoleAccess('employer');
if (!$accessCheck['valid']) {
    header("Location: " . $getAssetPath($accessCheck['redirect_url']));
    exit;
}
// User has employer access
?>
```

## Testing

### Unit Tests
```bash
php vendor/bin/phpunit tests/AuthenticationTest.php
```

### Integration Tests
```bash
php vendor/bin/phpunit tests/IntegrationTest.php
```

### Test Coverage
The test suite covers:
- User authentication and registration
- Session management and timeout
- Role-based access control
- CSRF protection
- Rate limiting
- Password strength validation
- Account locking
- Remember me functionality

## Security Considerations

### Password Security
- Passwords are hashed using Argon2ID with secure parameters
- Password strength validation prevents weak passwords
- Password reset tokens have limited lifetime

### Session Security
- Session IDs are regenerated on login
- Sessions have configurable timeouts
- Secure cookie settings prevent XSS attacks
- Session data is validated on every request

### CSRF Protection
- CSRF tokens are generated for each session
- Tokens have configurable lifetime
- All forms should include CSRF tokens

### Rate Limiting
- Login attempts are rate limited per IP and email
- Account lockout after multiple failed attempts
- Rate limiting data is stored securely

### Audit Logging
- All authentication events are logged
- Security events are tracked and monitored
- Failed login attempts are recorded
- User activity is logged for compliance

## Rollback Plan

### Emergency Rollback
If issues arise, use the rollback script:

```bash
php database/rollback_unified_auth_security.php
```

### Backup Strategy
- Database backups are created before migration
- Backup files are stored in `database/backups/`
- Rollback restores original data and removes new tables

### Monitoring
- Monitor authentication success rates
- Track failed login attempts
- Monitor session timeout patterns
- Watch for security events

## Troubleshooting

### Common Issues

#### Session Not Persisting
- Check cookie settings
- Verify session configuration
- Check for JavaScript errors

#### CSRF Token Errors
- Ensure tokens are generated for each form
- Check token lifetime configuration
- Verify token validation logic

#### Rate Limiting Issues
- Check rate limit configuration
- Monitor rate limit tables
- Clear rate limit data if needed

#### Database Connection Issues
- Verify database credentials
- Check table existence
- Monitor database logs

### Debug Mode
Enable debug mode for detailed logging:

```php
$config['debug'] = true;
$authService = new UnifiedAuthService($db, $config);
```

## Performance Considerations

### Database Optimization
- Proper indexing on frequently queried columns
- Regular cleanup of expired tokens and sessions
- Optimized queries for session validation

### Caching
- Session data can be cached for performance
- Role permissions can be cached
- Consider Redis for session storage

### Monitoring
- Monitor authentication response times
- Track database query performance
- Monitor memory usage

## Future Enhancements

### Planned Features
- OAuth2/OpenID Connect integration
- Social login providers
- Advanced MFA options
- API authentication
- Mobile app authentication

### Scalability
- Horizontal scaling support
- Load balancer compatibility
- Database sharding support
- Microservices architecture

## Support

### Documentation
- API documentation: `docs/api/`
- Code examples: `examples/`
- Configuration guide: `docs/configuration.md`

### Contact
- Technical support: support@jobkash.com
- Security issues: security@jobkash.com
- Documentation: docs@jobkash.com

## Changelog

### Version 1.0.0
- Initial release of unified authentication system
- Argon2ID password hashing
- Secure session management
- RBAC implementation
- CSRF protection
- Rate limiting
- Audit logging
- Comprehensive test suite
