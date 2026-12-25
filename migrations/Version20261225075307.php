<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\MySQL80Platform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Written by hand: doctrine:migrations:diff does not detect charset differences.
 * The oldest tables were still in latin1 or utf8mb3, unlike a database created from the baseline.
 */
final class Version20261225075307 extends AbstractMigration
{
    private const string TARGET = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci';

    private const array TABLES = [
        'cars',
        'countries',
        'news',
        'players',
        'scores',
        'stars',
        'strats',
        'strats_cars',
        'zones',
    ];

    public function getDescription(): string
    {
        return 'Convert the latin1 and utf8mb3 tables to utf8mb4';
    }

    public function up(Schema $schema): void
    {
        // utf8mb4_0900_ai_ci does not exist before MySQL 8, nor on older MariaDB versions.
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof MySQL80Platform,
            'This migration requires MySQL 8.'
        );

        // Default of the current database, for the tables created without a charset. It was
        // utf8mb4_unicode_ci in production, unlike the tables created by Doctrine migrations.
        $this->addSql('ALTER DATABASE ' . self::TARGET);

        foreach (self::TABLES as $table) {
            $this->addSql(sprintf('ALTER TABLE %s CONVERT TO %s', $table, self::TARGET));
        }
    }

    public function down(Schema $schema): void
    {
        // Text saved since then may not exist in latin1.
        $this->throwIrreversibleMigrationException('The conversion to utf8mb4 cannot be reverted.');
    }

    // MySQL commits implicitly on every DDL statement.
    public function isTransactional(): bool
    {
        return false;
    }
}
