<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260817143622 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE brand (id INT IDENTITY NOT NULL, name NVARCHAR(255) NOT NULL, description VARCHAR(MAX), created_at DATETIME2(6), PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1C52F9585E237E06 ON brand (name) WHERE name IS NOT NULL');
        $this->addSql('CREATE TABLE model (id INT IDENTITY NOT NULL, name NVARCHAR(100) NOT NULL, description VARCHAR(MAX), created_at DATETIME2(6), brand_id_id INT NOT NULL, created_by_id INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_D79572D924BD5740 ON model (brand_id_id)');
        $this->addSql('CREATE INDEX IDX_D79572D9B03A8386 ON model (created_by_id)');
        $this->addSql('ALTER TABLE model ADD CONSTRAINT FK_D79572D924BD5740 FOREIGN KEY (brand_id_id) REFERENCES brand (id)');
        $this->addSql('ALTER TABLE model ADD CONSTRAINT FK_D79572D9B03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA db_accessadmin');
        $this->addSql('CREATE SCHEMA db_backupoperator');
        $this->addSql('CREATE SCHEMA db_datareader');
        $this->addSql('CREATE SCHEMA db_datawriter');
        $this->addSql('CREATE SCHEMA db_ddladmin');
        $this->addSql('CREATE SCHEMA db_denydatareader');
        $this->addSql('CREATE SCHEMA db_denydatawriter');
        $this->addSql('CREATE SCHEMA db_owner');
        $this->addSql('CREATE SCHEMA db_securityadmin');
        $this->addSql('ALTER TABLE model DROP CONSTRAINT FK_D79572D924BD5740');
        $this->addSql('ALTER TABLE model DROP CONSTRAINT FK_D79572D9B03A8386');
        $this->addSql('DROP TABLE brand');
        $this->addSql('DROP TABLE model');
    }
}
