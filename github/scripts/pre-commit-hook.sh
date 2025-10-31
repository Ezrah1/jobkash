#!/bin/bash
# Pre-commit hook for Git
# Place this in .git/hooks/pre-commit (make it executable)

echo "Running pre-commit checks..."

# Check PHP syntax
echo "Checking PHP syntax..."
find . -name "*.php" -not -path "./vendor/*" -not -path "./node_modules/*" -exec php -l {} \; | grep -v "No syntax errors"

if [ $? -ne 0 ]; then
    echo "❌ PHP syntax errors found!"
    exit 1
fi

# Check for debug statements (optional)
echo "Checking for debug statements..."
if grep -r "var_dump\|print_r\|dd(" --include="*.php" . | grep -v vendor | grep -v node_modules; then
    echo "⚠️  Warning: Debug statements found. Consider removing them."
    read -p "Continue anyway? (y/n) " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        exit 1
    fi
fi

echo "✅ Pre-commit checks passed!"
exit 0

