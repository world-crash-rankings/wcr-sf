<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Baseline: the whole schema as it was when migrations were introduced.
 * Only recorded as executed on databases that already have it, such as production.
 */
final class Version20261225072557 extends AbstractMigration
{
    private const array TABLES = [
        'cars',
        'countries',
        'news',
        'players',
        'scores',
        'stars',
        'strats',
        'strats_cars',
        'user',
        'zones',
        'messenger_messages',
    ];

    public function getDescription(): string
    {
        return 'Baseline: initial schema';
    }

    public function up(Schema $schema): void
    {
        // All the tables are required: a partial schema must fail instead of being accepted.
        // Not skipIf(): a skipped migration is not recorded, and would run again on every deployment.
        if ($this->connection->createSchemaManager()->tablesExist(self::TABLES)) {
            $this->write('The schema already exists, nothing to create.');

            return;
        }

        $this->addSql('CREATE TABLE cars (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE countries (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, name_url VARCHAR(255) NOT NULL, abr VARCHAR(3) NOT NULL, iso VARCHAR(2) NOT NULL, INDEX idx_country_abr (abr), INDEX idx_country_iso (iso), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE news (id INT AUTO_INCREMENT NOT NULL, content LONGTEXT NOT NULL, registration DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE players (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, name_url VARCHAR(255) NOT NULL, notes LONGTEXT DEFAULT NULL, total BIGINT UNSIGNED DEFAULT NULL, avg_pos NUMERIC(5, 3) DEFAULT NULL, avg_stars NUMERIC(3, 1) DEFAULT NULL, avg_percent NUMERIC(5, 2) DEFAULT NULL, total_rank INT DEFAULT NULL, avg_pos_rank INT DEFAULT NULL, avg_stars_rank INT DEFAULT NULL, avg_percent_rank INT DEFAULT NULL, wcr_channel VARCHAR(255) DEFAULT NULL, personnal_channel VARCHAR(255) DEFAULT NULL, xbl_total TINYINT DEFAULT NULL, country_id INT NOT NULL, INDEX IDX_264E43A6F92F3E70 (country_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE scores (id INT AUTO_INCREMENT NOT NULL, score BIGINT UNSIGNED NOT NULL, damage BIGINT UNSIGNED DEFAULT NULL, multi BIGINT UNSIGNED DEFAULT NULL, former_wr TINYINT DEFAULT 0 NOT NULL, pr_entry TINYINT DEFAULT 0 NOT NULL, emulator TINYINT DEFAULT 0 NOT NULL, chart_rank INT UNSIGNED DEFAULT NULL, best_rank INT UNSIGNED DEFAULT NULL, proof_type VARCHAR(20) DEFAULT NULL, proof_link VARCHAR(255) DEFAULT NULL, platform VARCHAR(10) DEFAULT NULL, version VARCHAR(10) DEFAULT NULL, freq VARCHAR(10) DEFAULT NULL, glitch VARCHAR(10) DEFAULT NULL, percent_wr NUMERIC(5, 2) DEFAULT NULL, stars INT DEFAULT NULL, registration DATETIME NOT NULL, realisation DATE DEFAULT NULL, inaccurate VARCHAR(50) DEFAULT NULL, player_id INT NOT NULL, zone_id INT NOT NULL, car_id INT DEFAULT NULL, strat_id INT DEFAULT NULL, INDEX idx_player_zone (player_id, zone_id), INDEX idx_zone_score (zone_id, score), INDEX IDX_750375E99E6F5DF (player_id), INDEX IDX_750375E9F2C3FAB (zone_id), INDEX IDX_750375EC3C6F69F (car_id), INDEX IDX_750375EC03F64FC (strat_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE stars (id INT AUTO_INCREMENT NOT NULL, nb_stars INT UNSIGNED NOT NULL, score BIGINT UNSIGNED NOT NULL, zone_id INT NOT NULL, UNIQUE INDEX UNIQ_ZONE_NBSTARS (zone_id, nb_stars), INDEX IDX_11DC02C9F2C3FAB (zone_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE strats (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT NOT NULL, hz50 TINYINT DEFAULT NULL, hz60 TINYINT DEFAULT NULL, gc TINYINT DEFAULT NULL, xbox TINYINT DEFAULT NULL, ps2 TINYINT DEFAULT NULL, runaway TINYINT DEFAULT NULL, best_damage BIGINT UNSIGNED NOT NULL, best_multi BIGINT UNSIGNED NOT NULL, best_total BIGINT UNSIGNED NOT NULL, zone_id INT NOT NULL, INDEX IDX_3A5ACDB79F2C3FAB (zone_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE strats_cars (strat_id INT NOT NULL, car_id INT NOT NULL, INDEX IDX_AAA0FACFC03F64FC (strat_id), INDEX IDX_AAA0FACFC3C6F69F (car_id), PRIMARY KEY (strat_id, car_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, username VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), UNIQUE INDEX UNIQ_IDENTIFIER_USERNAME (username), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE zones (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, ps2 TINYINT DEFAULT NULL, dmg_wr_known TINYINT DEFAULT NULL, description LONGTEXT NOT NULL, best_damage BIGINT UNSIGNED NOT NULL, best_multi BIGINT UNSIGNED NOT NULL, best_total BIGINT UNSIGNED NOT NULL, glitch VARCHAR(255) DEFAULT NULL, top25_channel VARCHAR(255) NOT NULL, best_vids_channel VARCHAR(255) NOT NULL, forum VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE players ADD CONSTRAINT FK_264E43A6F92F3E70 FOREIGN KEY (country_id) REFERENCES countries (id)');
        $this->addSql('ALTER TABLE scores ADD CONSTRAINT FK_750375E99E6F5DF FOREIGN KEY (player_id) REFERENCES players (id)');
        $this->addSql('ALTER TABLE scores ADD CONSTRAINT FK_750375E9F2C3FAB FOREIGN KEY (zone_id) REFERENCES zones (id)');
        $this->addSql('ALTER TABLE scores ADD CONSTRAINT FK_750375EC3C6F69F FOREIGN KEY (car_id) REFERENCES cars (id)');
        $this->addSql('ALTER TABLE scores ADD CONSTRAINT FK_750375EC03F64FC FOREIGN KEY (strat_id) REFERENCES strats (id)');
        $this->addSql('ALTER TABLE stars ADD CONSTRAINT FK_11DC02C9F2C3FAB FOREIGN KEY (zone_id) REFERENCES zones (id)');
        $this->addSql('ALTER TABLE strats ADD CONSTRAINT FK_3A5ACDB79F2C3FAB FOREIGN KEY (zone_id) REFERENCES zones (id)');
        $this->addSql('ALTER TABLE strats_cars ADD CONSTRAINT FK_AAA0FACFC03F64FC FOREIGN KEY (strat_id) REFERENCES strats (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE strats_cars ADD CONSTRAINT FK_AAA0FACFC3C6F69F FOREIGN KEY (car_id) REFERENCES cars (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // Reverting the baseline would drop every table, data included.
        $this->throwIrreversibleMigrationException('The baseline cannot be reverted.');
    }

    // MySQL commits implicitly on every DDL statement.
    public function isTransactional(): bool
    {
        return false;
    }
}
