#!/bin/bash
# Environment check script for Jobkash
# Validates that all required dependencies and configurations are in place

echo "🔍 Checking Jobkash environment..."

ERRORS=0
WARNINGS=0

# Check PHP version
echo -n "Checking PHP version... "
PHP_VERSION=$(php -r 'echo PHP_VERSION;')
PHP_MAJOR=$(echo $PHP_VERSION | cut -d. -f1)
PHP_MINOR=$(echo $PHP_VERSION | cut -d. -f2)

if [ "$PHP_MAJOR" -ge 8 ] && [ "$PHP_MINOR" -ge 1 ]; then
    echo "✅ PHP $PHP_VERSION"
else
    echo "❌ PHP $PHP_VERSION (requires >= 8.1)"
    ((ERRORS++))
fi

# Check required PHP extensions
REQUIRED_EXTENSIONS=("pdo" "pdo_mysql" "mbstring" "openssl" "json")
for ext in "${REQUIRED_EXTENSIONS[@]}"; do
    echo -n "Checking PHP extension $ext... "
    php -m | grep -i "$ext" > /dev/null
    if [ $? -eq 0 ]; then
        echo "✅"
    else
        echo "❌ Missing"
        ((ERRORS++))
    fi
done

# Check Composer
echo -n "Checking Composer... "
if command -v composer &> /dev/null; then
    echo "✅ $(composer --version)"
else
    echo "❌ Not installed"
    ((ERRORS++))
fi

# Check vendor directory
echo -n "Checking vendor directory... "
if [ -d "vendor" ]; then
    echo "✅"
else
    echo "⚠️  Not found (run: composer install)"
    ((WARNINGS++))
fi

# Check .env file
echo -n "Checking .env file... "
if [ -f ".env" ]; then
    echo "✅"
else
    echo "⚠️  Not found (copy from .env.example)"
    ((WARNINGS++))
fi

# Check storage directories
STORAGE_DIRS=("storage/logs" "storage/cache" "storage/sessions")
for dir in "${STORAGE_DIRS[@]}"; do
    echo -n "Checking $dir... "
    if [ -d "$dir" ] && [ -w "$dir" ]; then
        echo "✅"
    else
        echo "⚠️  Missing or not writable"
        ((WARNINGS++))
    fi
done

# Check upload directories
UPLOAD_DIRS=("public/uploads/applications" "public/uploads/resumes")
for dir in "${UPLOAD_DIRS[@]}"; do
    echo -n "Checking $dir... "
    if [ -d "$dir" ] && [ -w "$dir" ]; then
        echo "✅"
    else
        echo "⚠️  Missing or not writable"
        ((WARNINGS++))
    fi
done

# Summary
echo ""
echo "📊 Summary:"
echo "   Errors: $ERRORS"
echo "   Warnings: $WARNINGS"

if [ $ERRORS -eq 0 ]; then
    echo "✅ Environment check passed!"
    exit 0
else
    echo "❌ Environment check failed! Please fix the errors above."
    exit 1
fi

