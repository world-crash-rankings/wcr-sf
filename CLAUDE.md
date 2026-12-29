# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

World Crash Rankings (WCR) - A Symfony 8.0 web application that manages Burnout 3: Takedown crash mode rankings, players, scores, and related statistics. The application tracks world records, player rankings across multiple metrics (total, average position, average percent, average stars), and provides a full admin panel for data management.

## Development Commands

### Quality Assurance
```bash
make phpcs         # Check code style (PSR-12)
make phpcs-fix     # Auto-fix code style issues
make phpstan       # Run static analysis (level 8)
make qa            # Run both phpcs and phpstan
```

### Database Management
```bash
make db-create     # Create database
make db-migrate    # Run migrations
make db-diff       # Generate a migration from entity changes
make db-fixtures   # Load fixtures
make db-reset      # Drop, recreate, migrate, and load fixtures
make db-rollback   # Rollback last migration
```

### Development Server
```bash
make serve         # Start Symfony development server
make serve-stop    # Stop development server
make serve-log     # View server logs
```

### Messenger Worker
```bash
make worker        # Run the scheduled tasks (nightly sitemap), in a separate terminal
```

### Testing
```bash
make test          # Run PHPUnit tests
make test-coverage # Run tests with coverage report (requires Xdebug)
```

### Dependencies
```bash
make install       # Install Composer dependencies
make update        # Update Composer dependencies
```

### Cache Management
```bash
make cache-clear   # Clear Symfony cache
make cache-warmup  # Warm up cache
```

### Data Management
```bash
# Fix missing chart_rank for PR entries (use with caution - may create duplicates)
php bin/console app:fix-pr-ranks                # Fix missing chart_rank for all personal record entries
php bin/console app:fix-pr-ranks --zone=16      # Fix missing chart_rank for specific zone only
php bin/console app:fix-pr-ranks --dry-run      # Show what would be fixed without making changes

# Recalculate ranks properly (recommended - only one rank per player per zone)
php bin/console app:recalculate-ranks           # Recalculate all zone rankings (best score per player)
php bin/console app:recalculate-ranks --zone=16 # Recalculate specific zone only
php bin/console app:recalculate-ranks --dry-run # Preview changes without applying
```

Run `make` or `make help` to see all available commands.

## Architecture

### Technology Stack
- **Framework**: Symfony 8.0
- **PHP**: 8.4+
- **ORM**: Doctrine ORM 3.6
- **Database**: MySQL
- **Template Engine**: Twig
- **Asset Management**: Asset Mapper (not Webpack Encore)
- **Frontend**: Symfony UX (Turbo, Stimulus)

### Code Quality Standards
- **Coding Standard**: PSR-12 (enforced by PHP_CodeSniffer)
- **Static Analysis**: PHPStan level 8 (strictest)
- **Additional Rules**:
  - Strict types declaration required (`declare(strict_types=1)`)
  - Short array syntax only (no `array()`)
  - Symfony-aware PHPStan rules enabled via phpstan-symfony extension

### Directory Structure
```
src/
├── Command/          # Console commands (create-user, generate-sitemap)
├── Controller/       # HTTP controllers (public + Admin/)
├── DataFixtures/     # Doctrine fixtures
├── Entity/           # Doctrine entities (Player, Score, Zone, Country, etc.)
├── Enum/             # PHP enums (Platform, ProofType, GlitchType, etc.)
├── Event/            # Custom event classes
├── EventSubscriber/  # Event subscribers (Discord notifications)
├── Form/             # Symfony form types
├── Repository/       # Doctrine repositories with custom queries
├── Security/         # Custom user provider
├── Service/          # Business logic (ScoreService)
├── Twig/             # Custom Twig extensions
└── Kernel.php        # Application kernel

config/
├── packages/         # Bundle configurations
├── routes/           # Routing configurations
└── services.yaml     # Service container configuration

migrations/           # Doctrine migrations
tests/                # PHPUnit tests
templates/            # Twig templates (public + admin/)
public/               # Web-accessible files
```

### Dependency Injection
- Autowiring enabled by default in `config/services.yaml`
- All classes in `src/` are automatically registered as services
- Service IDs are fully-qualified class names

## Key Business Logic

### ScoreService (`src/Service/ScoreService.php`)
Central service handling all ranking calculations. When a score is added, updated, or deleted:
- **percent_wr**: Score as percentage of world record
- **stars**: Based on zone-specific thresholds
- **chart_rank / best_rank**: Position tracking in zone rankings
- **Personal records (pr_entry)**: Auto-flagged
- **Player statistics**: total, avg_pos, avg_percent, avg_stars recalculated
- **Player ranks**: total_rank, avg_pos_rank, avg_percent_rank, avg_stars_rank updated
- **Non-rankable glitches**: Freeze and Sink glitch types are excluded from personal records and rankings

### Entities
- **Player**: Profiles with computed statistics and rankings
- **Score**: Individual crash scores with platform, proof type, glitch type metadata
- **Zone**: Crash zones/maps with star thresholds and strategies
- **Country**: Player nationalities with country-level rankings
- **Car / Strat**: Vehicles and strategies linked to zones
- **Star**: Zone-specific star threshold scoring
- **News**: Site announcements with rich text
- **User**: Admin authentication (ROLE_ADMIN, ROLE_SUPER_ADMIN)

### Enums
- **Platform**: GC, Xbox, PS2
- **ProofType**: Pic, XBL, Replay, Live, Freeze
- **GlitchType**: None, Glitch, Sink, Freeze
- **Frequency** / **Version**: Additional score metadata

### Notifications
- Discord notifications sent on new scores via Symfony Notifier (ScoreDiscordSubscriber)

## Important Notes

- **Language**: The website is entirely in English - all content, messages, and UI text must be in English only
- **Generated Files**: `config/preload.php` and `config/reference.php` are auto-generated by Symfony and excluded from PHPCS
- **Strict Types**: All new PHP files must include `declare(strict_types=1);`
- **No Docker**: This project runs without Docker (unlike some Symfony projects)
- **Turbo Forms**: Add `data-turbo="false"` to forms that have issues with Symfony UX Turbo intercepting submissions
- **Pagination**: Uses KNP Paginator for all paginated lists
- **SEO**: Full meta tags (OG, Twitter, canonical), JSON-LD structured data, sitemap generation command

## Workflow feature

Rules read by the global `/start-feature` and `/continue-feature` skills (local tracking file `.claude/feature-status/<name>.md`, never committed).

- **Git**: allowed (`git add`, `git commit`, `git push`…), but always ask for confirmation before running a command that changes state.
- **Schema**: update the entity, then generate a Doctrine migration (`make db-diff`) and run it with `make db-migrate`. Never write raw SQL by hand.
- **Quality**: `make qa` (phpcs + PHPStan level 8) at the end of the session; fix every error before finishing.
- **Reminders**:
  - Score/ranking business logic goes through `ScoreService`, never in controllers; Doctrine queries go through repositories.
  - Twig templates: Bootstrap 5 classes only, no inline CSS nor `<style>` tags.
