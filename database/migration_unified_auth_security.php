<?php

/**
 * Unified Authentication Security Migration
 * 
 * This migration enhances the database schema for improved security:
 * - Normalizes user/companies/roles structure
 * - Adds audit/logging tables
 * - Implements RBAC (Role-Based Access Control)
 * - Adds security enhancements
 * - Creates proper indices for performance
 */

// Database connection
$host = 'localhost';
$dbname = 'jobkash';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    echo "🔐 Starting Unified Authentication Security Migration...\n\n";

    // Start transaction
    $pdo->beginTransaction();

    // 1. Create backup of existing data
    echo "📦 Creating backup of existing data...\n";
    $this->createBackup($pdo);

    // 2. Normalize users table
    echo "👥 Normalizing users table...\n";
    $this->normalizeUsersTable($pdo);

    // 3. Create roles and permissions tables
    echo "🔑 Creating RBAC tables...\n";
    $this->createRBACTables($pdo);

    // 4. Create audit and logging tables
    echo "📊 Creating audit and logging tables...\n";
    $this->createAuditTables($pdo);

    // 5. Create security tables
    echo "🛡️ Creating security tables...\n";
    $this->createSecurityTables($pdo);

    // 6. Create session management tables
    echo "🔐 Creating session management tables...\n";
    $this->createSessionTables($pdo);

    // 7. Add security indices
    echo "📈 Adding security indices...\n";
    $this->addSecurityIndices($pdo);

    // 8. Migrate existing data
    echo "🔄 Migrating existing data...\n";
    $this->migrateExistingData($pdo);

    // 9. Create default roles and permissions
    echo "⚙️ Creating default roles and permissions...\n";
    $this->createDefaultRolesAndPermissions($pdo);

    // Commit transaction
    $pdo->commit();
    
    echo "\n✅ Migration completed successfully!\n";
    echo "📋 Summary:\n";
    echo "   - Users table normalized\n";
    echo "   - RBAC system implemented\n";
    echo "   - Audit logging enabled\n";
    echo "   - Security enhancements added\n";
    echo "   - Session management improved\n";
    echo "   - Performance indices created\n";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "❌ Migration failed: " . $e->getMessage() . "\n";
    echo "🔄 Database has been rolled back to previous state.\n";
    exit(1);
}

/**
 * Create backup of existing data
 */
function createBackup($pdo) {
    $backupDir = __DIR__ . '/backups/' . date('Y-m-d_H-i-s');
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }

    $tables = ['users', 'companies', 'jobs', 'applications'];
    
    foreach ($tables as $table) {
        try {
            $result = $pdo->query("SELECT * FROM {$table}");
            $data = $result->fetchAll();
            file_put_contents("{$backupDir}/{$table}.json", json_encode($data, JSON_PRETTY_PRINT));
            echo "   ✅ Backed up {$table} table\n";
        } catch (Exception $e) {
            echo "   ⚠️ Could not backup {$table}: " . $e->getMessage() . "\n";
        }
    }
}

/**
 * Normalize users table
 */
function normalizeUsersTable($pdo) {
    // Add missing security columns if they don't exist
    $securityColumns = [
        'mfa_enabled' => "ADD COLUMN `mfa_enabled` tinyint(1) NOT NULL DEFAULT 0 AFTER `email_verified_at`",
        'mfa_secret' => "ADD COLUMN `mfa_secret` varchar(32) DEFAULT NULL AFTER `mfa_enabled`",
        'verification_token' => "ADD COLUMN `verification_token` varchar(64) DEFAULT NULL AFTER `mfa_secret`",
        'password_reset_token' => "ADD COLUMN `password_reset_token` varchar(64) DEFAULT NULL AFTER `verification_token`",
        'password_reset_expires' => "ADD COLUMN `password_reset_expires` datetime DEFAULT NULL AFTER `password_reset_token`",
        'failed_login_attempts' => "ADD COLUMN `failed_login_attempts` int(11) NOT NULL DEFAULT 0 AFTER `password_reset_expires`",
        'account_locked_until' => "ADD COLUMN `account_locked_until` datetime DEFAULT NULL AFTER `failed_login_attempts`",
        'user_type' => "ADD COLUMN `user_type` enum('job_seeker','employer','admin') DEFAULT 'job_seeker' AFTER `account_locked_until`",
        'company_id' => "ADD COLUMN `company_id` int(11) DEFAULT NULL AFTER `user_type`",
        'last_login_at' => "ADD COLUMN `last_login_at` timestamp NULL DEFAULT NULL AFTER `company_id`",
        'created_at' => "ADD COLUMN `created_at` timestamp DEFAULT CURRENT_TIMESTAMP AFTER `last_login_at`",
        'updated_at' => "ADD COLUMN `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`"
    ];

    foreach ($securityColumns as $columnName => $sql) {
        try {
            // Check if column exists
            $result = $pdo->query("SHOW COLUMNS FROM users LIKE '{$columnName}'");
            if ($result->rowCount() == 0) {
                $pdo->exec("ALTER TABLE `users` {$sql}");
                echo "   ✅ Added column: {$columnName}\n";
            } else {
                echo "   ✅ Column {$columnName} already exists\n";
            }
        } catch (Exception $e) {
            echo "   ⚠️ Could not add column {$columnName}: " . $e->getMessage() . "\n";
        }
    }

    // Update existing role column to user_type if needed
    try {
        $pdo->exec("UPDATE users SET user_type = role WHERE user_type IS NULL AND role IS NOT NULL");
        echo "   ✅ Migrated role data to user_type\n";
    } catch (Exception $e) {
        echo "   ⚠️ Could not migrate role data: " . $e->getMessage() . "\n";
    }
}

/**
 * Create RBAC tables
 */
function createRBACTables($pdo) {
    // Roles table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS roles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(50) UNIQUE NOT NULL,
            display_name VARCHAR(100) NOT NULL,
            description TEXT,
            is_system_role BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_name (name),
            INDEX idx_system_role (is_system_role)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Permissions table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) UNIQUE NOT NULL,
            display_name VARCHAR(150) NOT NULL,
            description TEXT,
            resource VARCHAR(50) NOT NULL,
            action VARCHAR(50) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_name (name),
            INDEX idx_resource (resource),
            INDEX idx_action (action)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Role permissions junction table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS role_permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            role_id INT NOT NULL,
            permission_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
            FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
            UNIQUE KEY unique_role_permission (role_id, permission_id),
            INDEX idx_role_id (role_id),
            INDEX idx_permission_id (permission_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // User roles junction table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_roles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            role_id INT NOT NULL,
            assigned_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            expires_at TIMESTAMP NULL DEFAULT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
            UNIQUE KEY unique_user_role (user_id, role_id),
            INDEX idx_user_id (user_id),
            INDEX idx_role_id (role_id),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    echo "   ✅ Created RBAC tables\n";
}

/**
 * Create audit and logging tables
 */
function createAuditTables($pdo) {
    // User activity logs
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            action VARCHAR(100) NOT NULL,
            resource_type VARCHAR(50) DEFAULT NULL,
            resource_id INT DEFAULT NULL,
            metadata JSON DEFAULT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_action (action),
            INDEX idx_created_at (created_at),
            INDEX idx_ip_address (ip_address)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Security events log
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS security_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_type VARCHAR(50) NOT NULL,
            severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
            user_id INT DEFAULT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT,
            details JSON DEFAULT NULL,
            resolved BOOLEAN DEFAULT FALSE,
            resolved_at TIMESTAMP NULL DEFAULT NULL,
            resolved_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_event_type (event_type),
            INDEX idx_severity (severity),
            INDEX idx_user_id (user_id),
            INDEX idx_created_at (created_at),
            INDEX idx_resolved (resolved)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Login attempts log
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL,
            user_id INT DEFAULT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT,
            success BOOLEAN DEFAULT FALSE,
            failure_reason VARCHAR(100) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_email (email),
            INDEX idx_user_id (user_id),
            INDEX idx_ip_address (ip_address),
            INDEX idx_success (success),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    echo "   ✅ Created audit and logging tables\n";
}

/**
 * Create security tables
 */
function createSecurityTables($pdo) {
    // Remember tokens for "remember me" functionality
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS remember_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token VARCHAR(64) UNIQUE NOT NULL,
            expires_at TIMESTAMP NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_used_at TIMESTAMP NULL DEFAULT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_token (token),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Password reset tokens
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS password_reset_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token VARCHAR(64) UNIQUE NOT NULL,
            expires_at TIMESTAMP NOT NULL,
            used BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            used_at TIMESTAMP NULL DEFAULT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_token (token),
            INDEX idx_expires_at (expires_at),
            INDEX idx_used (used)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Email verification tokens
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS email_verification_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token VARCHAR(64) UNIQUE NOT NULL,
            expires_at TIMESTAMP NOT NULL,
            used BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            used_at TIMESTAMP NULL DEFAULT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_token (token),
            INDEX idx_expires_at (expires_at),
            INDEX idx_used (used)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Rate limiting table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rate_limits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            identifier VARCHAR(255) NOT NULL,
            action VARCHAR(50) NOT NULL,
            attempts INT DEFAULT 1,
            window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            expires_at TIMESTAMP NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_identifier_action (identifier, action),
            INDEX idx_identifier (identifier),
            INDEX idx_action (action),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    echo "   ✅ Created security tables\n";
}

/**
 * Create session management tables
 */
function createSessionTables($pdo) {
    // User sessions table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            session_id VARCHAR(128) UNIQUE NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT,
            expires_at TIMESTAMP NOT NULL,
            last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_session_id (session_id),
            INDEX idx_expires_at (expires_at),
            INDEX idx_last_activity (last_activity)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // CSRF tokens table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS csrf_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token VARCHAR(64) UNIQUE NOT NULL,
            expires_at TIMESTAMP NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_token (token),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    echo "   ✅ Created session management tables\n";
}

/**
 * Add security indices
 */
function addSecurityIndices($pdo) {
    $indices = [
        "CREATE INDEX idx_users_email ON users(email)",
        "CREATE INDEX idx_users_status ON users(status)",
        "CREATE INDEX idx_users_user_type ON users(user_type)",
        "CREATE INDEX idx_users_company_id ON users(company_id)",
        "CREATE INDEX idx_users_last_login ON users(last_login_at)",
        "CREATE INDEX idx_users_created_at ON users(created_at)",
        "CREATE INDEX idx_companies_status ON companies(status)",
        "CREATE INDEX idx_companies_created_at ON companies(created_at)",
        "CREATE INDEX idx_jobs_status ON jobs(status)",
        "CREATE INDEX idx_jobs_created_at ON jobs(created_at)",
        "CREATE INDEX idx_applications_status ON applications(status)",
        "CREATE INDEX idx_applications_created_at ON applications(created_at)"
    ];

    foreach ($indices as $index) {
        try {
            $pdo->exec($index);
            echo "   ✅ Added index\n";
        } catch (Exception $e) {
            echo "   ⚠️ Could not add index: " . $e->getMessage() . "\n";
        }
    }
}

/**
 * Migrate existing data
 */
function migrateExistingData($pdo) {
    // Migrate existing users to have proper user_type
    try {
        $pdo->exec("UPDATE users SET user_type = 'job_seeker' WHERE user_type IS NULL");
        echo "   ✅ Migrated user types\n";
    } catch (Exception $e) {
        echo "   ⚠️ Could not migrate user types: " . $e->getMessage() . "\n";
    }

    // Set company_id for employers
    try {
        $pdo->exec("
            UPDATE users u 
            JOIN companies c ON c.user_id = u.id 
            SET u.company_id = c.id 
            WHERE u.user_type = 'employer' AND u.company_id IS NULL
        ");
        echo "   ✅ Set company_id for employers\n";
    } catch (Exception $e) {
        echo "   ⚠️ Could not set company_id: " . $e->getMessage() . "\n";
    }
}

/**
 * Create default roles and permissions
 */
function createDefaultRolesAndPermissions($pdo) {
    // Create default roles
    $roles = [
        ['name' => 'super_admin', 'display_name' => 'Super Administrator', 'description' => 'Full system access', 'is_system_role' => true],
        ['name' => 'admin', 'display_name' => 'Administrator', 'description' => 'System administration', 'is_system_role' => true],
        ['name' => 'moderator', 'display_name' => 'Moderator', 'description' => 'Content moderation', 'is_system_role' => true],
        ['name' => 'employer', 'display_name' => 'Employer', 'description' => 'Job posting and management', 'is_system_role' => true],
        ['name' => 'job_seeker', 'display_name' => 'Job Seeker', 'description' => 'Job searching and applications', 'is_system_role' => true]
    ];

    foreach ($roles as $role) {
        try {
            $pdo->prepare("
                INSERT IGNORE INTO roles (name, display_name, description, is_system_role) 
                VALUES (?, ?, ?, ?)
            ")->execute(array_values($role));
        } catch (Exception $e) {
            echo "   ⚠️ Could not create role {$role['name']}: " . $e->getMessage() . "\n";
        }
    }

    // Create default permissions
    $permissions = [
        // User management
        ['name' => 'users.view', 'display_name' => 'View Users', 'description' => 'View user profiles', 'resource' => 'users', 'action' => 'view'],
        ['name' => 'users.create', 'display_name' => 'Create Users', 'description' => 'Create new users', 'resource' => 'users', 'action' => 'create'],
        ['name' => 'users.edit', 'display_name' => 'Edit Users', 'description' => 'Edit user profiles', 'resource' => 'users', 'action' => 'edit'],
        ['name' => 'users.delete', 'display_name' => 'Delete Users', 'description' => 'Delete users', 'resource' => 'users', 'action' => 'delete'],
        
        // Job management
        ['name' => 'jobs.view', 'display_name' => 'View Jobs', 'description' => 'View job listings', 'resource' => 'jobs', 'action' => 'view'],
        ['name' => 'jobs.create', 'display_name' => 'Create Jobs', 'description' => 'Create job postings', 'resource' => 'jobs', 'action' => 'create'],
        ['name' => 'jobs.edit', 'display_name' => 'Edit Jobs', 'description' => 'Edit job postings', 'resource' => 'jobs', 'action' => 'edit'],
        ['name' => 'jobs.delete', 'display_name' => 'Delete Jobs', 'description' => 'Delete job postings', 'resource' => 'jobs', 'action' => 'delete'],
        
        // Company management
        ['name' => 'companies.view', 'display_name' => 'View Companies', 'description' => 'View company profiles', 'resource' => 'companies', 'action' => 'view'],
        ['name' => 'companies.create', 'display_name' => 'Create Companies', 'description' => 'Create company profiles', 'resource' => 'companies', 'action' => 'create'],
        ['name' => 'companies.edit', 'display_name' => 'Edit Companies', 'description' => 'Edit company profiles', 'resource' => 'companies', 'action' => 'edit'],
        ['name' => 'companies.delete', 'display_name' => 'Delete Companies', 'description' => 'Delete company profiles', 'resource' => 'companies', 'action' => 'delete'],
        
        // Application management
        ['name' => 'applications.view', 'display_name' => 'View Applications', 'description' => 'View job applications', 'resource' => 'applications', 'action' => 'view'],
        ['name' => 'applications.manage', 'display_name' => 'Manage Applications', 'description' => 'Manage job applications', 'resource' => 'applications', 'action' => 'manage'],
        
        // System administration
        ['name' => 'system.settings', 'display_name' => 'System Settings', 'description' => 'Manage system settings', 'resource' => 'system', 'action' => 'settings'],
        ['name' => 'system.logs', 'display_name' => 'View Logs', 'description' => 'View system logs', 'resource' => 'system', 'action' => 'logs'],
        ['name' => 'system.analytics', 'display_name' => 'View Analytics', 'description' => 'View system analytics', 'resource' => 'system', 'action' => 'analytics']
    ];

    foreach ($permissions as $permission) {
        try {
            $pdo->prepare("
                INSERT IGNORE INTO permissions (name, display_name, description, resource, action) 
                VALUES (?, ?, ?, ?, ?)
            ")->execute(array_values($permission));
        } catch (Exception $e) {
            echo "   ⚠️ Could not create permission {$permission['name']}: " . $e->getMessage() . "\n";
        }
    }

    // Assign permissions to roles
    $rolePermissions = [
        'super_admin' => ['users.view', 'users.create', 'users.edit', 'users.delete', 'jobs.view', 'jobs.create', 'jobs.edit', 'jobs.delete', 'companies.view', 'companies.create', 'companies.edit', 'companies.delete', 'applications.view', 'applications.manage', 'system.settings', 'system.logs', 'system.analytics'],
        'admin' => ['users.view', 'users.edit', 'jobs.view', 'jobs.edit', 'companies.view', 'companies.edit', 'applications.view', 'applications.manage', 'system.logs', 'system.analytics'],
        'moderator' => ['users.view', 'jobs.view', 'jobs.edit', 'companies.view', 'applications.view', 'applications.manage'],
        'employer' => ['jobs.view', 'jobs.create', 'jobs.edit', 'jobs.delete', 'companies.view', 'companies.edit', 'applications.view', 'applications.manage'],
        'job_seeker' => ['jobs.view', 'companies.view', 'applications.view']
    ];

    foreach ($rolePermissions as $roleName => $permissionNames) {
        try {
            $roleId = $pdo->query("SELECT id FROM roles WHERE name = '{$roleName}'")->fetchColumn();
            if ($roleId) {
                foreach ($permissionNames as $permissionName) {
                    $permissionId = $pdo->query("SELECT id FROM permissions WHERE name = '{$permissionName}'")->fetchColumn();
                    if ($permissionId) {
                        $pdo->prepare("
                            INSERT IGNORE INTO role_permissions (role_id, permission_id) 
                            VALUES (?, ?)
                        ")->execute([$roleId, $permissionId]);
                    }
                }
            }
        } catch (Exception $e) {
            echo "   ⚠️ Could not assign permissions to role {$roleName}: " . $e->getMessage() . "\n";
        }
    }

    echo "   ✅ Created default roles and permissions\n";
}
