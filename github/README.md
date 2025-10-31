# GitHub Configuration & Scripts

This folder contains GitHub-related configurations, workflows, and utility scripts for the Jobkash project.

## 📁 Folder Structure

```
.github/
├── workflows/          # GitHub Actions CI/CD workflows
│   ├── ci.yml         # Continuous Integration pipeline
│   └── release.yml    # Release automation
├── ISSUE_TEMPLATE/    # GitHub issue templates
│   ├── bug_report.md
│   └── feature_request.md
└── pull_request_template.md  # PR template

github/
├── scripts/           # Helper scripts
│   ├── pre-commit-hook.sh      # Git pre-commit hook (Linux/Mac)
│   ├── pre-commit-hook.bat     # Git pre-commit hook (Windows)
│   ├── deploy.sh               # Deployment script (Linux)
│   ├── check-environment.sh    # Environment validation (Linux/Mac)
│   └── check-environment.bat   # Environment validation (Windows)
└── README.md          # This file
```

## 🚀 GitHub Actions Workflows

### CI Pipeline (`.github/workflows/ci.yml`)

Automatically runs on every push and pull request to `main`, `develop`, or `master` branches:

- ✅ **PHP Tests**: Runs PHPUnit tests across PHP 8.1, 8.2, and 8.3
- ✅ **Code Quality**: Static analysis with PHPStan
- ✅ **Code Style**: Checks code formatting with PHP-CS-Fixer
- ✅ **Syntax Check**: Validates PHP syntax

### Release Workflow (`.github/workflows/release.yml`)

Triggered on GitHub releases:

- 📦 Creates optimized production build
- 📦 Generates release archive (excludes dev dependencies)
- 📦 Uploads artifact for download

## 🛠️ Utility Scripts

### Environment Check Scripts

Validate your local environment setup:

**Linux/Mac:**

```bash
chmod +x github/scripts/check-environment.sh
./github/scripts/check-environment.sh
```

**Windows:**

```cmd
github\scripts\check-environment.bat
```

Checks for:

- PHP version (>= 8.1)
- Required PHP extensions
- Composer installation
- Required directories and permissions

### Pre-commit Hooks

Automatically validate code before commits:

**Setup (Linux/Mac):**

```bash
cp github/scripts/pre-commit-hook.sh .git/hooks/pre-commit
chmod +x .git/hooks/pre-commit
```

**Setup (Windows):**

```cmd
copy github\scripts\pre-commit-hook.bat .git\hooks\pre-commit
```

The hook will:

- ✅ Check PHP syntax for all PHP files
- ⚠️ Warn about debug statements (var_dump, print_r, dd)

### Deployment Script

**Linux/Mac only:**

```bash
chmod +x github/scripts/deploy.sh
./github/scripts/deploy.sh [environment]
```

Automates:

- 📦 Backup creation
- 📥 Git pull
- 📚 Composer install (production)
- 🗄️ Database migrations
- 🧹 Cache clearing
- 🔐 Permission setup

## 📋 Issue & PR Templates

### Issue Templates

Located in `.github/ISSUE_TEMPLATE/`:

- **Bug Report**: Structured template for reporting bugs
- **Feature Request**: Template for suggesting new features

### Pull Request Template

All PRs will include a checklist for:

- Code style compliance
- Testing verification
- Documentation updates
- Code quality checks

## 🎯 Quick Start Guide

### 1. Initialize Git Repository

```bash
git init
git add .
git commit -m "Initial commit"
```

### 2. Set Up Pre-commit Hook (Optional)

**Windows:**

```cmd
copy github\scripts\pre-commit-hook.bat .git\hooks\pre-commit
```

**Linux/Mac:**

```bash
cp github/scripts/pre-commit-hook.sh .git/hooks/pre-commit
chmod +x .git/hooks/pre-commit
```

### 3. Connect to GitHub

```bash
git remote add origin https://github.com/yourusername/jobkash.git
git branch -M main
git push -u origin main
```

### 4. Verify GitHub Actions

Once pushed, check the "Actions" tab in your GitHub repository to see workflows running.

## 📝 Best Practices

1. **Always run tests locally** before pushing

   ```bash
   composer test
   ```

2. **Check code quality** before committing

   ```bash
   composer quality
   ```

3. **Use meaningful commit messages**

   - `fix: resolve login issue`
   - `feat: add job search filters`
   - `docs: update README`

4. **Create feature branches** for new work

   ```bash
   git checkout -b feature/new-feature
   ```

5. **Run environment check** on new setups
   ```bash
   ./github/scripts/check-environment.sh
   ```

## 🔧 Customization

### Modify CI Workflow

Edit `.github/workflows/ci.yml` to:

- Add new test commands
- Change PHP versions tested
- Add deployment steps

### Modify Issue Templates

Customize templates in `.github/ISSUE_TEMPLATE/` to match your project needs.

### Add Custom Scripts

Add your own scripts to `github/scripts/` for project-specific automation.

## 📚 Related Documentation

- [Composer Scripts](../composer.json) - Available composer commands
- [Project Documentation](../docs/) - Project-specific docs
- [Cloudflare Setup](../Cloudflare/README.md) - Deployment setup

## 🆘 Troubleshooting

### GitHub Actions Not Running

1. Check repository settings → Actions
2. Ensure workflows are in `.github/workflows/`
3. Verify YAML syntax is correct

### Pre-commit Hook Not Working

1. Ensure file is executable: `chmod +x .git/hooks/pre-commit`
2. Check file path: `.git/hooks/pre-commit`
3. Verify script has proper shebang (Linux/Mac)

### Environment Check Fails

1. Review error messages
2. Install missing PHP extensions
3. Run `composer install` if vendor directory missing
4. Create missing directories with proper permissions

---

**Note**: GitHub Actions workflows are located in `.github/workflows/` at the project root, not in this folder. This `github/` folder contains helper scripts and utilities.
