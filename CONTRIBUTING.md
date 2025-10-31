# Contributing to Jobkash

Thank you for your interest in contributing to Jobkash! This document provides guidelines and instructions for contributing.

## 🚀 Getting Started

### Prerequisites

- PHP >= 8.1
- Composer
- MySQL/MariaDB
- XAMPP (for local development)

### Setup Development Environment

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

5. **Run environment check**

   ```bash
   # Windows
   github\scripts\check-environment.bat

   # Linux/Mac
   chmod +x github/scripts/check-environment.sh
   ./github/scripts/check-environment.sh
   ```

## 📝 Development Workflow

### 1. Create a Feature Branch

```bash
git checkout -b feature/your-feature-name
# or
git checkout -b fix/bug-description
```

### 2. Make Your Changes

- Follow PSR-12 coding standards
- Write clear, self-documenting code
- Add comments for complex logic
- Update documentation as needed

### 3. Run Tests & Quality Checks

```bash
# Run tests
composer test

# Check code style
composer cs-check

# Run static analysis
composer stan

# Run all quality checks
composer quality
```

### 4. Commit Your Changes

Use conventional commit messages:

- `fix: description` - Bug fixes
- `feat: description` - New features
- `docs: description` - Documentation changes
- `refactor: description` - Code refactoring
- `test: description` - Test additions/changes
- `chore: description` - Maintenance tasks

Example:

```bash
git commit -m "feat: add advanced job search filters"
```

### 5. Push and Create Pull Request

```bash
git push origin feature/your-feature-name
```

Then create a Pull Request on GitHub.

## 🧪 Testing

### Running Tests

```bash
# Run all tests
composer test

# Run with coverage
composer test-coverage
```

### Writing Tests

- Place test files in `tests/` directory
- Follow naming convention: `*Test.php`
- Use PHPUnit assertions
- Test both success and failure scenarios

## 📐 Code Standards

### PHP Code Style

- Follow PSR-12 coding standards
- Use type hints where possible
- Add return type declarations
- Keep functions focused and small
- Use meaningful variable names

### Code Formatting

Run code formatter before committing:

```bash
composer cs
```

## 🐛 Reporting Bugs

1. Check existing issues to avoid duplicates
2. Use the bug report template
3. Provide:
   - Clear description
   - Steps to reproduce
   - Expected vs actual behavior
   - Environment details
   - Error logs/screenshots

## 💡 Suggesting Features

1. Check existing feature requests
2. Use the feature request template
3. Describe:
   - The feature and its benefits
   - Use cases
   - Possible implementation approach

## 📋 Pull Request Guidelines

### Before Submitting

- [ ] Code follows project style guidelines
- [ ] All tests pass locally
- [ ] Added tests for new functionality
- [ ] Updated documentation
- [ ] No console errors or warnings
- [ ] PHPStan analysis passes
- [ ] Code style checks pass

### PR Description

Include:

- Description of changes
- Related issue number
- Testing instructions
- Screenshots (if UI changes)

## 🔍 Code Review Process

1. All PRs require review before merging
2. Address review comments promptly
3. Keep PRs focused and reasonably sized
4. Respond to feedback professionally

## 📚 Project Structure

```
Jobkash/
├── src/App/          # Application code
├── resources/views/  # View templates
├── public/          # Public assets
├── database/        # Database scripts
├── tests/           # Test files
└── docs/            # Documentation
```

## 🆘 Getting Help

- Check existing documentation in `docs/`
- Search existing issues
- Ask questions in discussions
- Contact maintainers if needed

## 📄 License

By contributing, you agree that your contributions will be licensed under the same license as the project (MIT License).

---

Thank you for contributing to Jobkash! 🎉
