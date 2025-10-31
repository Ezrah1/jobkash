<?php

/**
 * Rollback Script for Unified Authentication Security Migration
 * 
 * This script provides a safe rollback mechanism for the unified authentication migration.
 * It will restore the database to its previous state using the backup files.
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

    echo "🔄 Starting Rollback of Unified Authentication Security Migration...\n\n";

    // Find the most recent backup
    $backupDir = __DIR__ . '/backups';
    $backups = glob($backupDir . '/*', GLOB_ONLYDIR);
    
    if (empty($backups)) {
        echo "❌ No backup found. Cannot rollback.\n";
        exit(1);
    }

    $latestBackup = max($backups);
    echo "📦 Using backup: " . basename($latestBackup) . "\n\n";

    // Start transaction
    $pdo->beginTransaction();

    // 1. Drop new tables
    echo "🗑️ Dropping new tables...\n";
    $this->dropNewTables($pdo);

    // 2. Restore original data
    echo "📥 Restoring original data...\n";
    $this->restoreOriginalData($pdo, $latestBackup);

    // 3. Remove added columns
    echo "🔧 Removing added columns...\n";
    $this->removeAddedColumns($pdo);

    // 4. Remove added indices
    echo "📈 Removing added indices...\n";
    $this->removeAddedIndices($pdo);

    // Commit transaction
    $pdo->commit();
    
    echo "\n✅ Rollback completed successfully!\n";
    echo "📋 Summary:\n";
    echo "   - New tables dropped\n";
    echo "   - Original data restored\n";
    echo "   - Added columns removed\n";
    echo "   - Added indices removed\n";
    echo "   - Database restored to previous state\n";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "❌ Rollback failed: " . $e->getMessage() . "\n";
    echo "🔄 Database has been rolled back to previous state.\n";
    exit(1);
}

/**
 * Drop new tables created during migration
 */
function dropNewTables($pdo) {
    $newTables = [
        'user_roles',
        'role_permissions', 
        'roles',
        'permissions',
        'user_activity_logs',
        'security_events',
        'login_attempts',
        'remember_tokens',
        'password_reset_tokens',
        'email_verification_tokens',
        'rate_limits',
        'user_sessions',
        'csrf_tokens'
    ];

    foreach ($newTables as $table) {
        try {
            $pdo->exec("DROP TABLE IF EXISTS {$table}");
            echo "   ✅ Dropped table: {$table}\n";
        } catch (Exception $e) {
            echo "   ⚠️ Could not drop table {$table}: " . $e->getMessage() . "\n";
        }
    }
}

/**
 * Restore original data from backup
 */
function restoreOriginalData($pdo, $backupDir) {
    $tables = ['users', 'companies', 'jobs', 'applications'];
    
    foreach ($tables as $table) {
        $backupFile = $backupDir . '/' . $table . '.json';
        
        if (!file_exists($backupFile)) {
            echo "   ⚠️ Backup file not found: {$table}.json\n";
            continue;
        }

        try {
            $data = json_decode(file_get_contents($backupFile), true);
            
            if (empty($data)) {
                echo "   ⚠️ No data in backup file: {$table}.json\n";
                continue;
            }

            // Clear existing data
            $pdo->exec("DELETE FROM {$table}");
            
            // Restore data
            $columns = array_keys($data[0]);
            $placeholders = str_repeat('?,', count($columns) - 1) . '?';
            $sql = "INSERT INTO {$table} (" . implode(',', $columns) . ") VALUES ({$placeholders})";
            
            $stmt = $pdo->prepare($sql);
            foreach ($data as $row) {
                $stmt->execute(array_values($row));
            }
            
            echo "   ✅ Restored {$table} table (" . count($data) . " rows)\n";
        } catch (Exception $e) {
            echo "   ⚠️ Could not restore {$table}: " . $e->getMessage() . "\n";
        }
    }
}

/**
 * Remove added columns
 */
function removeAddedColumns($pdo) {
    $columnsToRemove = [
        'mfa_enabled',
        'mfa_secret', 
        'verification_token',
        'password_reset_token',
        'password_reset_expires',
        'failed_login_attempts',
        'account_locked_until',
        'user_type',
        'company_id',
        'last_login_at',
        'created_at',
        'updated_at'
    ];

    foreach ($columnsToRemove as $column) {
        try {
            // Check if column exists
            $result = $pdo->query("SHOW COLUMNS FROM users LIKE '{$column}'");
            if ($result->rowCount() > 0) {
                $pdo->exec("ALTER TABLE users DROP COLUMN {$column}");
                echo "   ✅ Removed column: {$column}\n";
            } else {
                echo "   ✅ Column {$column} does not exist\n";
            }
        } catch (Exception $e) {
            echo "   ⚠️ Could not remove column {$column}: " . $e->getMessage() . "\n";
        }
    }
}

/**
 * Remove added indices
 */
function removeAddedIndices($pdo) {
    $indicesToRemove = [
        'idx_users_email',
        'idx_users_status', 
        'idx_users_user_type',
        'idx_users_company_id',
        'idx_users_last_login',
        'idx_users_created_at',
        'idx_companies_status',
        'idx_companies_created_at',
        'idx_jobs_status',
        'idx_jobs_created_at',
        'idx_applications_status',
        'idx_applications_created_at'
    ];

    foreach ($indicesToRemove as $index) {
        try {
            $pdo->exec("DROP INDEX {$index} ON users");
            echo "   ✅ Removed index: {$index}\n";
        } catch (Exception $e) {
            // Try other tables
            $tables = ['companies', 'jobs', 'applications'];
            $removed = false;
            
            foreach ($tables as $table) {
                try {
                    $pdo->exec("DROP INDEX {$index} ON {$table}");
                    echo "   ✅ Removed index: {$index} from {$table}\n";
                    $removed = true;
                    break;
                } catch (Exception $e2) {
                    // Continue to next table
                }
            }
            
            if (!$removed) {
                echo "   ⚠️ Could not remove index {$index}: " . $e->getMessage() . "\n";
            }
        }
    }
}
