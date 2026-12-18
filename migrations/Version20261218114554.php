<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261218114554 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE asset_network (id INT IDENTITY NOT NULL, hostname NVARCHAR(30) NOT NULL, ip_address NVARCHAR(15), serial_number NVARCHAR(35), iosversion NVARCHAR(30), status NVARCHAR(255) NOT NULL, site NVARCHAR(120) NOT NULL, sub_site NVARCHAR(120), status_smart_net NVARCHAR(255), mac_address NVARCHAR(30), end_of_life DATETIME2(6), end_of_support DATETIME2(6), under_warranty NVARCHAR(15), warranty_expired NVARCHAR(15), warranty_type NVARCHAR(15), description VARCHAR(MAX), created_at DATETIME2(6) NOT NULL, acquired_at DATETIME2(6), model_id INT, equipment_type_id INT NOT NULL, brand_id INT NOT NULL, created_by_id INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_36AC6EA7975B7E7 ON asset_network (model_id)');
        $this->addSql('CREATE INDEX IDX_36AC6EAB337437C ON asset_network (equipment_type_id)');
        $this->addSql('CREATE INDEX IDX_36AC6EA44F5D008 ON asset_network (brand_id)');
        $this->addSql('CREATE INDEX IDX_36AC6EAB03A8386 ON asset_network (created_by_id)');
        $this->addSql('ALTER TABLE asset_network ADD CONSTRAINT FK_36AC6EA7975B7E7 FOREIGN KEY (model_id) REFERENCES model (id)');
        $this->addSql('ALTER TABLE asset_network ADD CONSTRAINT FK_36AC6EAB337437C FOREIGN KEY (equipment_type_id) REFERENCES asset_type (id)');
        $this->addSql('ALTER TABLE asset_network ADD CONSTRAINT FK_36AC6EA44F5D008 FOREIGN KEY (brand_id) REFERENCES brand (id)');
        $this->addSql('ALTER TABLE asset_network ADD CONSTRAINT FK_36AC6EAB03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id)');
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
        $this->addSql('ALTER TABLE asset_network DROP CONSTRAINT FK_36AC6EA7975B7E7');
        $this->addSql('ALTER TABLE asset_network DROP CONSTRAINT FK_36AC6EAB337437C');
        $this->addSql('ALTER TABLE asset_network DROP CONSTRAINT FK_36AC6EA44F5D008');
        $this->addSql('ALTER TABLE asset_network DROP CONSTRAINT FK_36AC6EAB03A8386');
        $this->addSql('DROP TABLE asset_network');
    }
}
