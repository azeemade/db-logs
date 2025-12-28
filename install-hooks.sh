#!/bin/sh

HOOK_DIR=".git/hooks"
PRE_COMMIT_HOOK="$HOOK_DIR/pre-commit"

if [ ! -d ".git" ]; then
    echo "Error: .git directory not found. Please initialize git first."
    exit 1
fi

echo "Installing pre-commit hook..."

cat > "$PRE_COMMIT_HOOK" << 'EOF'
#!/bin/sh
echo "Running Unit Tests..."
if [ -f "./vendor/bin/pest" ]; then
    ./vendor/bin/pest
else
    ./vendor/bin/phpunit
fi

if [ $? -ne 0 ]; then
 echo "Tests failed! Commit aborted."
 exit 1
fi
echo "Tests passed!"
EOF

chmod +x "$PRE_COMMIT_HOOK"
echo "Pre-commit hook installed successfully."
