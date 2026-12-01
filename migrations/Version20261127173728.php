<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261127173728 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE asset_network ADD created_at DATETIME2(6) NOT NULL');
        $this->addSql('ALTER TABLE asset_network ADD acquired_at DATETIME2(6)');
        $this->addSql('ALTER TABLE asset_network ADD brand_id INT NOT NULL');
        $this->addSql('ALTER TABLE asset_network ADD created_by_id INT');
        $this->addSql('ALTER TABLE asset_network ADD CONSTRAINT FK_36AC6EA44F5D008 FOREIGN KEY (brand_id) REFERENCES brand (id)');
        $this->addSql('ALTER TABLE asset_network ADD CONSTRAINT FK_36AC6EAB03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id)');
        $this->addSql('CREATE INDEX IDX_36AC6EA44F5D008 ON asset_network (brand_id)');
        $this->addSql('CREATE INDEX IDX_36AC6EAB03A8386 ON asset_network (created_by_id)');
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
        $this->addSql('ALTER TABLE asset_network DROP CONSTRAINT FK_36AC6EA44F5D008');
        $this->addSql('ALTER TABLE asset_network DROP CONSTRAINT FK_36AC6EAB03A8386');
        $this->addSql('DROP INDEX IDX_36AC6EA44F5D008 ON asset_network');
        $this->addSql('DROP INDEX IDX_36AC6EAB03A8386 ON asset_network');
        $this->addSql('ALTER TABLE asset_network DROP COLUMN created_at');
        $this->addSql('ALTER TABLE asset_network DROP COLUMN acquired_at');
        $this->addSql('ALTER TABLE asset_network DROP COLUMN brand_id');
        $this->addSql('ALTER TABLE asset_network DROP COLUMN created_by_id');
    }
}
