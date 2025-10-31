<?php

declare(strict_types=1);

/**
 * Database Seeder
 * 
 * Populates the database with sample data for testing and development.
 */

// Load environment variables manually
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Database configuration
$host = $_ENV['DB_HOST'] ?? 'localhost';
$database = $_ENV['DB_DATABASE'] ?? 'jobkash';
$username = $_ENV['DB_USERNAME'] ?? 'root';
$password = $_ENV['DB_PASSWORD'] ?? '';

try {
    // Connect to database
    $pdo = new PDO("mysql:host={$host};dbname={$database};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "✅ Connected to database\n";

    // Add company_id column to users table if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN company_id INT NULL AFTER status");
        echo "✅ Added company_id column to users table\n";
    } catch (PDOException $e) {
        // Column might already exist, continue
        echo "ℹ️  company_id column already exists or couldn't be added\n";
    }

    // Clear existing data
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("TRUNCATE TABLE applications");
    $pdo->exec("TRUNCATE TABLE saved_jobs");
    $pdo->exec("TRUNCATE TABLE job_alerts");
    $pdo->exec("TRUNCATE TABLE jobs");
    $pdo->exec("TRUNCATE TABLE companies");
    $pdo->exec("TRUNCATE TABLE job_categories");
    $pdo->exec("TRUNCATE TABLE users");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "✅ Cleared existing data\n";

    // Insert sample data
    seedData($pdo);

    echo "\n🎉 Database seeded successfully!\n";

} catch (PDOException $e) {
    echo "❌ Database seeding failed: " . $e->getMessage() . "\n";
    exit(1);
}

function seedData(PDO $pdo): void
{
    // Insert job categories
    $categories = [
        ['name' => 'Technology', 'slug' => 'technology', 'description' => 'Software development, IT, and tech roles'],
        ['name' => 'Marketing', 'slug' => 'marketing', 'description' => 'Digital marketing, content, and advertising'],
        ['name' => 'Design', 'slug' => 'design', 'description' => 'UI/UX, graphic design, and creative roles'],
        ['name' => 'Sales', 'slug' => 'sales', 'description' => 'Sales, business development, and account management'],
        ['name' => 'Finance', 'slug' => 'finance', 'description' => 'Accounting, banking, and financial services'],
        ['name' => 'Healthcare', 'slug' => 'healthcare', 'description' => 'Medical, nursing, and healthcare administration'],
    ];

    foreach ($categories as $category) {
        $stmt = $pdo->prepare("INSERT INTO job_categories (name, slug, description) VALUES (?, ?, ?)");
        $stmt->execute([$category['name'], $category['slug'], $category['description']]);
    }
    echo "✅ Job categories inserted\n";

    // Insert users (employers and job seekers)
    $users = [
        // Admin
        ['email' => 'admin@techcorp.com', 'password_hash' => password_hash('password', PASSWORD_DEFAULT), 'first_name' => 'Admin', 'last_name' => 'User', 'role' => 'admin', 'status' => 'active'],
        // Employers
        ['email' => 'employer@techcorp.com', 'password_hash' => password_hash('password', PASSWORD_DEFAULT), 'first_name' => 'John', 'last_name' => 'Smith', 'role' => 'employer', 'status' => 'active', 'company_id' => 1],
        ['email' => 'hr@websolutions.com', 'password_hash' => password_hash('password', PASSWORD_DEFAULT), 'first_name' => 'Sarah', 'last_name' => 'Johnson', 'role' => 'employer', 'status' => 'active', 'company_id' => 2],
        ['email' => 'jobs@cloudsystems.com', 'password_hash' => password_hash('password', PASSWORD_DEFAULT), 'first_name' => 'Mike', 'last_name' => 'Davis', 'role' => 'employer', 'status' => 'active', 'company_id' => 3],
        ['email' => 'careers@innovationlabs.com', 'password_hash' => password_hash('password', PASSWORD_DEFAULT), 'first_name' => 'Lisa', 'last_name' => 'Wilson', 'role' => 'employer', 'status' => 'active', 'company_id' => 4],
        // Job Seekers
        ['email' => 'jobseeker@example.com', 'password_hash' => password_hash('password', PASSWORD_DEFAULT), 'first_name' => 'Jane', 'last_name' => 'Doe', 'role' => 'job_seeker', 'status' => 'active'],
        ['email' => 'alex@example.com', 'password_hash' => password_hash('password', PASSWORD_DEFAULT), 'first_name' => 'Alex', 'last_name' => 'Brown', 'role' => 'job_seeker', 'status' => 'active'],
        ['email' => 'maria@example.com', 'password_hash' => password_hash('password', PASSWORD_DEFAULT), 'first_name' => 'Maria', 'last_name' => 'Garcia', 'role' => 'job_seeker', 'status' => 'active'],
        ['email' => 'david@example.com', 'password_hash' => password_hash('password', PASSWORD_DEFAULT), 'first_name' => 'David', 'last_name' => 'Lee', 'role' => 'job_seeker', 'status' => 'active'],
    ];

    foreach ($users as $user) {
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, first_name, last_name, role, status, company_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user['email'], $user['password_hash'], $user['first_name'], $user['last_name'], $user['role'], $user['status'], $user['company_id'] ?? null]);
    }
    echo "✅ Users inserted\n";

    // Insert companies
    $companies = [
        [
            'name' => 'Tech Corp',
            'slug' => 'tech-corp',
            'description' => 'Leading technology company specializing in innovative software solutions and digital transformation.',
            'website' => 'https://techcorp.com',
            'industry' => 'Technology',
            'company_size' => '501-1000',
            'founded_year' => 2010,
            'headquarters' => 'New York, NY',
            'verified' => 1,
            'created_by' => 1
        ],
        [
            'name' => 'Web Solutions',
            'slug' => 'web-solutions',
            'description' => 'Full-service web development and digital marketing agency helping businesses grow online.',
            'website' => 'https://websolutions.com',
            'industry' => 'Technology',
            'company_size' => '51-200',
            'founded_year' => 2015,
            'headquarters' => 'San Francisco, CA',
            'verified' => 1,
            'created_by' => 2
        ],
        [
            'name' => 'Cloud Systems',
            'slug' => 'cloud-systems',
            'description' => 'Cloud infrastructure and DevOps solutions provider helping companies scale their operations.',
            'website' => 'https://cloudsystems.com',
            'industry' => 'Technology',
            'company_size' => '201-500',
            'founded_year' => 2018,
            'headquarters' => 'Austin, TX',
            'verified' => 1,
            'created_by' => 3
        ],
        [
            'name' => 'Innovation Labs',
            'slug' => 'innovation-labs',
            'description' => 'Research and development company focused on emerging technologies and breakthrough innovations.',
            'website' => 'https://innovationlabs.com',
            'industry' => 'Technology',
            'company_size' => '11-50',
            'founded_year' => 2020,
            'headquarters' => 'Seattle, WA',
            'verified' => 1,
            'created_by' => 4
        ],
    ];

    foreach ($companies as $company) {
        $stmt = $pdo->prepare("INSERT INTO companies (name, slug, description, website, industry, company_size, founded_year, headquarters, verified, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$company['name'], $company['slug'], $company['description'], $company['website'], $company['industry'], $company['company_size'], $company['founded_year'], $company['headquarters'], $company['verified'], $company['created_by']]);
    }
    echo "✅ Companies inserted\n";

    // Insert jobs
    $jobs = [
        [
            'title' => 'Senior PHP Developer',
            'slug' => 'senior-php-developer-tech-corp',
            'company_id' => 1,
            'description' => 'We are looking for an experienced PHP developer to join our team and help build scalable web applications. You will work with modern PHP frameworks and contribute to our growing platform.',
            'requirements' => '• 5+ years of PHP development experience\n• Experience with Laravel or Symfony\n• Knowledge of MySQL and database optimization\n• Experience with RESTful APIs\n• Strong problem-solving skills',
            'benefits' => '• Competitive salary\n• Health insurance\n• Flexible working hours\n• Professional development budget\n• Remote work options',
            'location' => 'New York, NY',
            'salary_min' => 80000,
            'salary_max' => 120000,
            'job_type' => 'full_time',
            'experience_level' => 'senior',
            'category_id' => 1,
            'featured' => 1,
            'created_by' => 1
        ],
        [
            'title' => 'Frontend Developer',
            'slug' => 'frontend-developer-web-solutions',
            'company_id' => 2,
            'description' => 'Join our frontend team and work on cutting-edge web applications. You will be responsible for creating responsive and interactive user interfaces using modern JavaScript frameworks.',
            'requirements' => '• 3+ years of frontend development experience\n• Proficiency in React, Vue.js, or Angular\n• Strong CSS and HTML skills\n• Experience with responsive design\n• Knowledge of modern build tools',
            'benefits' => '• Competitive salary\n• Health and dental insurance\n• Flexible schedule\n• Team building events\n• Learning opportunities',
            'location' => 'San Francisco, CA',
            'salary_min' => 70000,
            'salary_max' => 100000,
            'job_type' => 'full_time',
            'experience_level' => 'mid',
            'category_id' => 1,
            'featured' => 1,
            'created_by' => 2
        ],
        [
            'title' => 'DevOps Engineer',
            'slug' => 'devops-engineer-cloud-systems',
            'company_id' => 3,
            'description' => 'We need a DevOps engineer to help us scale our infrastructure and improve our deployment processes. You will work with AWS, Docker, and Kubernetes.',
            'requirements' => '• 4+ years of DevOps experience\n• Experience with AWS or similar cloud platforms\n• Knowledge of Docker and Kubernetes\n• Experience with CI/CD pipelines\n• Strong scripting skills (Bash, Python)',
            'benefits' => '• Competitive salary\n• Comprehensive health benefits\n• Stock options\n• Professional development\n• Work-life balance',
            'location' => 'Austin, TX',
            'salary_min' => 90000,
            'salary_max' => 130000,
            'job_type' => 'full_time',
            'experience_level' => 'senior',
            'category_id' => 1,
            'featured' => 0,
            'created_by' => 3
        ],
        [
            'title' => 'Product Manager',
            'slug' => 'product-manager-innovation-labs',
            'company_id' => 4,
            'description' => 'Lead product development for our next-generation platform. You will work closely with engineering and design teams to deliver innovative solutions.',
            'requirements' => '• 5+ years of product management experience\n• Experience with agile methodologies\n• Strong analytical and communication skills\n• Experience with user research\n• Technical background preferred',
            'benefits' => '• Competitive salary\n• Equity participation\n• Health insurance\n• Flexible work arrangements\n• Innovation time',
            'location' => 'Seattle, WA',
            'salary_min' => 100000,
            'salary_max' => 150000,
            'job_type' => 'full_time',
            'experience_level' => 'senior',
            'category_id' => 2,
            'featured' => 0,
            'created_by' => 4
        ],
        [
            'title' => 'UI/UX Designer',
            'slug' => 'ui-ux-designer-tech-corp',
            'company_id' => 1,
            'description' => 'Create beautiful and intuitive user experiences for our web and mobile applications. You will work with our design team to create wireframes, prototypes, and final designs.',
            'requirements' => '• 3+ years of UI/UX design experience\n• Proficiency in Figma, Sketch, or Adobe XD\n• Strong portfolio of design work\n• Understanding of user research\n• Experience with design systems',
            'benefits' => '• Competitive salary\n• Health insurance\n• Design tools and software\n• Creative freedom\n• Team collaboration',
            'location' => 'New York, NY',
            'salary_min' => 60000,
            'salary_max' => 90000,
            'job_type' => 'full_time',
            'experience_level' => 'mid',
            'category_id' => 3,
            'featured' => 0,
            'created_by' => 1
        ],
        [
            'title' => 'Sales Manager',
            'slug' => 'sales-manager-web-solutions',
            'company_id' => 2,
            'description' => 'Lead our sales team and drive revenue growth. You will be responsible for developing sales strategies and building relationships with clients.',
            'requirements' => '• 5+ years of sales experience\n• Experience in B2B sales\n• Strong leadership skills\n• Excellent communication abilities\n• Track record of meeting sales targets',
            'benefits' => '• Competitive base salary + commission\n• Health insurance\n• Sales incentives\n• Professional development\n• Team leadership opportunities',
            'location' => 'San Francisco, CA',
            'salary_min' => 70000,
            'salary_max' => 110000,
            'job_type' => 'full_time',
            'experience_level' => 'senior',
            'category_id' => 4,
            'featured' => 0,
            'created_by' => 2
        ],
    ];

    foreach ($jobs as $job) {
        $stmt = $pdo->prepare("INSERT INTO jobs (title, slug, company_id, description, requirements, benefits, location, salary_min, salary_max, job_type, experience_level, category_id, featured, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$job['title'], $job['slug'], $job['company_id'], $job['description'], $job['requirements'], $job['benefits'], $job['location'], $job['salary_min'], $job['salary_max'], $job['job_type'], $job['experience_level'], $job['category_id'], $job['featured'], $job['created_by']]);
    }
    echo "✅ Jobs inserted\n";

    // Insert more jobs for better testing
    $additionalJobs = [
        [
            'title' => 'Data Scientist',
            'slug' => 'data-scientist-tech-corp',
            'company_id' => 1,
            'description' => 'Join our data science team to analyze complex datasets and build machine learning models that drive business decisions.',
            'requirements' => '• 3+ years of data science experience\n• Proficiency in Python and R\n• Experience with machine learning frameworks\n• Strong statistical knowledge\n• Experience with SQL and databases',
            'benefits' => '• Competitive salary\n• Health insurance\n• Flexible working hours\n• Professional development\n• Cutting-edge projects',
            'location' => 'Seattle, WA',
            'salary_min' => 90000,
            'salary_max' => 130000,
            'job_type' => 'full_time',
            'experience_level' => 'mid',
            'category_id' => 1,
            'featured' => 1,
            'created_by' => 1
        ],
        [
            'title' => 'Marketing Manager',
            'slug' => 'marketing-manager-web-solutions',
            'company_id' => 2,
            'description' => 'Lead our marketing efforts and develop strategies to grow our brand and acquire new customers.',
            'requirements' => '• 4+ years of marketing experience\n• Experience with digital marketing\n• Strong analytical skills\n• Leadership experience\n• Creative thinking',
            'benefits' => '• Competitive salary\n• Health insurance\n• Marketing budget\n• Team leadership\n• Growth opportunities',
            'location' => 'New York, NY',
            'salary_min' => 70000,
            'salary_max' => 100000,
            'job_type' => 'full_time',
            'experience_level' => 'senior',
            'category_id' => 2,
            'featured' => 0,
            'created_by' => 2
        ],
        [
            'title' => 'Content Writer',
            'slug' => 'content-writer-tech-corp',
            'company_id' => 1,
            'description' => 'Create engaging content for our blog, website, and marketing materials to help communicate our brand message.',
            'requirements' => '• 2+ years of content writing experience\n• Excellent writing skills\n• SEO knowledge\n• Creative thinking\n• Portfolio of work',
            'benefits' => '• Competitive salary\n• Health insurance\n• Creative freedom\n• Remote work options\n• Professional development',
            'location' => 'Chicago, IL',
            'salary_min' => 45000,
            'salary_max' => 65000,
            'job_type' => 'part_time',
            'experience_level' => 'junior',
            'category_id' => 2,
            'featured' => 0,
            'created_by' => 1
        ],
        [
            'title' => 'Sales Representative',
            'slug' => 'sales-representative-cloud-systems',
            'company_id' => 3,
            'description' => 'Drive sales growth by building relationships with potential clients and closing deals for our cloud solutions.',
            'requirements' => '• 2+ years of sales experience\n• B2B sales experience\n• Strong communication skills\n• Goal-oriented mindset\n• Technical aptitude',
            'benefits' => '• Base salary + commission\n• Health insurance\n• Sales training\n• Performance bonuses\n• Career advancement',
            'location' => 'Miami, FL',
            'salary_min' => 50000,
            'salary_max' => 80000,
            'job_type' => 'full_time',
            'experience_level' => 'mid',
            'category_id' => 4,
            'featured' => 0,
            'created_by' => 3
        ],
        [
            'title' => 'Backend Developer',
            'slug' => 'backend-developer-innovation-labs',
            'company_id' => 4,
            'description' => 'Build robust backend systems and APIs for our innovative platform using modern technologies.',
            'requirements' => '• 3+ years of backend development\n• Experience with Node.js or Python\n• Database design skills\n• API development experience\n• Problem-solving abilities',
            'benefits' => '• Competitive salary\n• Equity participation\n• Health insurance\n• Flexible work\n• Innovation projects',
            'location' => 'Boston, MA',
            'salary_min' => 80000,
            'salary_max' => 120000,
            'job_type' => 'full_time',
            'experience_level' => 'mid',
            'category_id' => 1,
            'featured' => 1,
            'created_by' => 4
        ],
    ];

    foreach ($additionalJobs as $job) {
        $stmt = $pdo->prepare("INSERT INTO jobs (title, slug, company_id, description, requirements, benefits, location, salary_min, salary_max, job_type, experience_level, category_id, featured, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$job['title'], $job['slug'], $job['company_id'], $job['description'], $job['requirements'], $job['benefits'], $job['location'], $job['salary_min'], $job['salary_max'], $job['job_type'], $job['experience_level'], $job['category_id'], $job['featured'], $job['created_by']]);
    }
    echo "✅ Additional jobs inserted\n";

    // Insert applications
    $applications = [
        ['user_id' => 6, 'job_id' => 1, 'status' => 'pending', 'applied_at' => date('Y-m-d H:i:s', strtotime('-2 days'))],
        ['user_id' => 6, 'job_id' => 2, 'status' => 'interview', 'applied_at' => date('Y-m-d H:i:s', strtotime('-1 week'))],
        ['user_id' => 6, 'job_id' => 3, 'status' => 'rejected', 'applied_at' => date('Y-m-d H:i:s', strtotime('-2 weeks'))],
        ['user_id' => 7, 'job_id' => 1, 'status' => 'pending', 'applied_at' => date('Y-m-d H:i:s', strtotime('-1 day'))],
        ['user_id' => 7, 'job_id' => 4, 'status' => 'interview', 'applied_at' => date('Y-m-d H:i:s', strtotime('-3 days'))],
        ['user_id' => 8, 'job_id' => 2, 'status' => 'pending', 'applied_at' => date('Y-m-d H:i:s', strtotime('-5 days'))],
        ['user_id' => 8, 'job_id' => 5, 'status' => 'interview', 'applied_at' => date('Y-m-d H:i:s', strtotime('-1 week'))],
        ['user_id' => 9, 'job_id' => 3, 'status' => 'pending', 'applied_at' => date('Y-m-d H:i:s', strtotime('-3 days'))],
        ['user_id' => 9, 'job_id' => 6, 'status' => 'rejected', 'applied_at' => date('Y-m-d H:i:s', strtotime('-1 week'))],
    ];

    foreach ($applications as $application) {
        $stmt = $pdo->prepare("INSERT INTO applications (user_id, job_id, status, applied_at) VALUES (?, ?, ?, ?)");
        $stmt->execute([$application['user_id'], $application['job_id'], $application['status'], $application['applied_at']]);
    }
    echo "✅ Applications inserted\n";

    // Insert saved jobs
    $savedJobs = [
        ['user_id' => 6, 'job_id' => 1],
        ['user_id' => 6, 'job_id' => 2],
        ['user_id' => 6, 'job_id' => 4],
        ['user_id' => 7, 'job_id' => 1],
        ['user_id' => 7, 'job_id' => 3],
        ['user_id' => 8, 'job_id' => 2],
        ['user_id' => 8, 'job_id' => 5],
        ['user_id' => 9, 'job_id' => 3],
    ];

    foreach ($savedJobs as $savedJob) {
        $stmt = $pdo->prepare("INSERT INTO saved_jobs (user_id, job_id) VALUES (?, ?)");
        $stmt->execute([$savedJob['user_id'], $savedJob['job_id']]);
    }
    echo "✅ Saved jobs inserted\n";

    // Insert job alerts
    $jobAlerts = [
        ['user_id' => 6, 'keywords' => 'PHP Developer', 'location' => 'New York', 'is_active' => 1],
        ['user_id' => 6, 'keywords' => 'Frontend Developer', 'location' => 'San Francisco', 'is_active' => 1],
        ['user_id' => 7, 'keywords' => 'Data Scientist', 'location' => 'Seattle', 'is_active' => 1],
        ['user_id' => 8, 'keywords' => 'UI/UX Designer', 'location' => 'New York', 'is_active' => 1],
        ['user_id' => 9, 'keywords' => 'DevOps Engineer', 'location' => 'Austin', 'is_active' => 1],
    ];

    foreach ($jobAlerts as $alert) {
        $stmt = $pdo->prepare("INSERT INTO job_alerts (user_id, keywords, location, is_active) VALUES (?, ?, ?, ?)");
        $stmt->execute([$alert['user_id'], $alert['keywords'], $alert['location'], $alert['is_active']]);
    }
    echo "✅ Job alerts inserted\n";
}
