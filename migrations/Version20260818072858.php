<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260818072858 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE supplier (id INT IDENTITY NOT NULL, code NVARCHAR(120) NOT NULL, name NVARCHAR(200) NOT NULL, email NVARCHAR(120) NOT NULL, phone NVARCHAR(25), address NVARCHAR(200), contact_name NVARCHAR(150) NOT NULL, alt_email NVARCHAR(120), alt_contact NVARCHAR(150), status BIT NOT NULL, created_at DATETIME2(6), created_by_id INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9B2A6C7E77153098 ON supplier (code) WHERE code IS NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9B2A6C7EE7927C74 ON supplier (email) WHERE email IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_9B2A6C7EB03A8386 ON supplier (created_by_id)');
        $this->addSql('ALTER TABLE supplier ADD DEFAULT 1 FOR status');
        $this->addSql('ALTER TABLE supplier ADD CONSTRAINT FK_9B2A6C7EB03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE [user] ADD service_id_id INT');
        $this->addSql('ALTER TABLE [user] ADD CONSTRAINT FK_8D93D649D63673B0 FOREIGN KEY (service_id_id) REFERENCES service (id)');
        $this->addSql('CREATE INDEX IDX_8D93D649D63673B0 ON [user] (service_id_id)');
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
        $this->addSql('ALTER TABLE supplier DROP CONSTRAINT FK_9B2A6C7EB03A8386');
        $this->addSql('DROP TABLE supplier');
        $this->addSql('ALTER TABLE [user] DROP CONSTRAINT FK_8D93D649D63673B0');
        $this->addSql('DROP INDEX IDX_8D93D649D63673B0 ON [user]');
        $this->addSql('ALTER TABLE [user] DROP COLUMN service_id_id');
    }
}
