# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a Symfony 7.3 application configured with:
- PHP 8.2+
- Doctrine ORM 3.5 with PostgreSQL
- Asset Mapper (no Node.js/Webpack required)
- Stimulus and Turbo for frontend interactions
- PHPUnit for testing
- Docker Compose for local development

## Security Best Practices

### CRITICAL: Never Commit Secrets or Credentials

**NEVER push the following to version control:**
- `.env`, `.env.dev`, `.env.test`, `.env.local` files containing secrets
- `APP_SECRET` values
- Database passwords
- API keys, tokens, or authentication credentials
- Private keys or certificates
- Any sensitive configuration data

**What IS safe to commit:**
- `.env.example`, `.env.*.example` files (templates without secrets)
- Default/placeholder values like `!ChangeMe!`
- Public configuration without sensitive data

**Best practices:**
1. Always use `.env.local` for local overrides (automatically ignored by git)
2. Use environment variables in production
3. For production secrets, use Symfony's secrets management: `php bin/console secrets:set SECRET_NAME`
4. Double-check `git status` before committing to ensure no `.env` files are staged
5. Use `.gitignore` to exclude all `.env` files except `.env.example`

**If secrets are accidentally committed:**
1. **IMMEDIATELY** rotate/regenerate all exposed credentials
2. Remove files from git history or recreate the repository
3. Never assume a "fixed" commit erases the exposure - secrets remain in git history

## Development Commands

### Starting the Application

```bash
# Start Docker services (PostgreSQL + Mailpit)
docker compose up -d

# Start Symfony development server
symfony serve -d

# Or use PHP built-in server
php -S localhost:8000 -t public/
```

### Database Management

```bash
# Create database
php bin/console doctrine:database:create

# Run migrations
php bin/console doctrine:migrations:migrate

# Generate a new migration after entity changes
php bin/console make:migration

# Validate schema
php bin/console doctrine:schema:validate
```

### Code Generation

```bash
# Create a new controller
php bin/console make:controller

# Create a new entity
php bin/console make:entity

# Create CRUD operations
php bin/console make:crud

# Create a form
php bin/console make:form

# Generate authentication (form login)
php bin/console make:security:form-login

# Generate custom authenticator
php bin/console make:security:custom

# Create user entity
php bin/console make:user

# Create registration form
php bin/console make:registration-form
```

### Asset Management

```bash
# Install JavaScript dependencies via importmap
php bin/console importmap:install

# Add a new JavaScript package
php bin/console importmap:require package-name

# Debug asset mapping
php bin/console debug:asset-map
```

### Testing

```bash
# Run all tests
php bin/phpunit

# Run tests with coverage
php bin/phpunit --coverage-html var/coverage

# Run specific test file
php bin/phpunit tests/Controller/HomeControllerTest.php

# Run tests in a specific directory
php bin/phpunit tests/Controller/
```

### Debugging and Cache

```bash
# Clear cache
php bin/console cache:clear

# Warm up cache
php bin/console cache:warmup

# List all routes
php bin/console debug:router

# Show details for a specific route
php bin/console debug:router route_name

# List all services
php bin/console debug:container

# Show autowiring information
php bin/console debug:autowiring
```

## Architecture

### Directory Structure

- `src/Controller/`: Controllers using PHP attributes for routing
- `src/Entity/`: Doctrine entities with attribute-based mapping
- `src/Repository/`: Doctrine repositories
- `templates/`: Twig templates
- `assets/`: Frontend assets (JavaScript, CSS)
- `config/`: Configuration files (YAML)
- `config/packages/`: Bundle-specific configuration
- `migrations/`: Doctrine migrations
- `tests/`: PHPUnit tests
- `public/`: Web root (entry point: index.php)

### Routing

Routes are defined using PHP attributes directly in controllers:

```php
#[Route('/path', name: 'route.name')]
```

Route configuration is loaded from `config/routes.yaml` which scans all controllers in `src/Controller/`.

### Dependency Injection

Services are auto-wired and auto-configured by default (see `config/services.yaml`). All classes in `src/` are automatically registered as services.

### Database

- Default configuration: PostgreSQL via Docker
- ORM uses attribute mapping on entities in `src/Entity/`
- Naming strategy: `underscore_number_aware`
- Migrations stored in `migrations/` directory
- Connection string in `.env` file via `DATABASE_URL`

### Frontend

This project uses **AssetMapper** instead of Webpack/Encore:
- No Node.js required
- JavaScript dependencies managed via `importmap.php`
- Main entry point: `assets/app.js`
- Stimulus controllers in `assets/controllers/`
- Hotwired Turbo enabled for SPA-like navigation
- CSS in `assets/styles/`

### Security

- Security configuration in `config/packages/security.yaml`
- Password hashing uses auto algorithm
- Default firewall: `main` (lazy loading)
- User provider currently set to in-memory (needs customization for real users)

#### Authentication Commands

**IMPORTANT:** As of Symfony 5.1+, `make:auth` is deprecated. Use these modern commands instead:

- **`make:security:form-login`**: Generate form-based login authentication (replaces `make:auth`)
- **`make:security:custom`**: Create custom authenticators (API, JWT, OAuth, etc.)
- **`make:user`**: Generate User entity for authentication
- **`make:registration-form`**: Generate user registration controller and form

These commands follow Symfony's modern authenticator-based security system.

### Messenger

- Configured with Doctrine transport
- Transport DSN: `doctrine://default?auto_setup=0`
- Configuration in `config/packages/messenger.yaml`

### Testing

- PHPUnit 12.4 configured via `phpunit.dist.xml`
- Test environment uses `APP_ENV=test`
- Tests in `tests/` directory with `App\Tests` namespace
- Test database uses suffix pattern: `_test%env(default::TEST_TOKEN)%`
- Strict mode enabled: fails on deprecations, notices, and warnings

## Environment Configuration

The application uses `.env` files for configuration:
- `.env`: Committed defaults
- `.env.local`: Local overrides (not committed)
- `.env.test`: Test environment settings
- `.env.dev`: Dev environment settings

Key environment variables:
- `APP_ENV`: Application environment (dev, test, prod)
- `APP_SECRET`: Secret key for security features
- `DATABASE_URL`: Database connection string
- `MESSENGER_TRANSPORT_DSN`: Messenger transport configuration
- `MAILER_DSN`: Mailer configuration

## Docker Services

- **database**: PostgreSQL 16 Alpine on port 5432
- **mailer**: Mailpit for email testing on ports 1025 (SMTP) and 8025 (Web UI)

## Common Patterns

### Creating a Controller

Controllers extend `AbstractController` and use attribute routing. Declare classes as `final` when they don't need to be extended.

### Creating an Entity

Entities are PHP classes with Doctrine attributes. Always run `make:migration` after modifying entities.

### Adding JavaScript

Use the importmap system instead of npm:
1. Add package: `php bin/console importmap:require package-name`
2. Import in `assets/app.js` or controller files

### Creating Forms

Use `make:form` to generate form types. Forms are rendered in Twig with form helper functions.

## Available MCP Servers

This project has access to the following MCP (Model Context Protocol) servers:

### GitHub MCP (`mcp__github__*`)
Use GitHub MCP tools for:
- Creating and managing branches
- Creating, updating, and reviewing pull requests
- Managing issues and comments
- Checking CI/CD status
- Searching repositories and code

**Key tools:**
- `mcp__github__create_or_update_file` - Create/update files via GitHub API
- `mcp__github__push_files` - Push multiple files in a single commit
- `mcp__github__create_pull_request` - Create PRs programmatically
- `mcp__github__get_file_contents` - Read files from GitHub
- `mcp__github__create_branch` - Create new branches
- `mcp__github__list_commits` - View commit history

**When to use:** Prefer GitHub MCP tools when working with Git operations that require PR creation, branch management, or GitHub-specific features. This ensures proper workflow adherence.

### Context7 MCP (`mcp__context7__*`)
Use Context7 MCP for enhanced codebase understanding:
- Semantic code search across the project
- Finding related code patterns
- Understanding code relationships and dependencies
- Analyzing code structure and architecture

**Key tools:**
- `mcp__context7__semantic_search` - Search code by meaning, not just text
- `mcp__context7__find_references` - Find all references to a symbol
- `mcp__context7__analyze_codebase` - Get architectural insights

**When to use:** Use Context7 when you need to understand code relationships, find similar patterns, or perform semantic analysis beyond simple text search.

## Git Workflow Rules

### Branch Management

**CRITICAL: NEVER commit directly to main branch**

Always create a feature/fix/chore branch for any changes.

**Branch naming conventions:**
- `feature/description` - for new features
- `fix/description` - for bug fixes
- `chore/description` - for maintenance tasks (dependencies, config, etc.)

Examples: `fix/github-actions-sqlite-path`, `feature/add-dinosaur-feeding`

### Pull Request Workflow

1. Create a branch for your changes
2. Make commits on the branch
3. Push the branch to GitHub
4. Create a Pull Request to main
5. Wait for CI checks to pass
6. Merge the PR (squash merge preferred)

### Required for All Changes

- All changes MUST go through Pull Requests
- PRs MUST have passing CI checks before merge
- Use descriptive PR titles and detailed descriptions
- Include test plan in PR description

### Commit Message Format

- Use clear, descriptive commit messages
- Start with a verb in imperative mood (Add, Fix, Update, Remove)
- Include AI co-author attribution: `Co-Authored-By: Claude <noreply@anthropic.com>`
- Add emoji prefix when using Claude Code: `🤖 Generated with [Claude Code](https://claude.com/claude-code)`

### Branch Protection

The main branch is protected:
- No force pushes allowed
- No direct commits allowed
- Requires pull request reviews (when configured)
