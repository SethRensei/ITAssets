<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260817151746 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE asset (id INT IDENTITY NOT NULL, name NVARCHAR(150), serial_number NVARCHAR(35), state NVARCHAR(30) NOT NULL, acquired_at DATE, tag NVARCHAR(50), location NVARCHAR(120), created_at DATETIME2(6), status_id_id INT NOT NULL, model_id_id INT, asset_type_id_id INT, created_by_id INT, service_id_id INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_2AF5A5C881ECFA7 ON asset (status_id_id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5C4107BEA0 ON asset (model_id_id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5CB7A9FAFA ON asset (asset_type_id_id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5CB03A8386 ON asset (created_by_id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5CD63673B0 ON asset (service_id_id)');
        $this->addSql('CREATE TABLE service (id INT IDENTITY NOT NULL, name NVARCHAR(100) NOT NULL, acronym NVARCHAR(20), created_at DATETIME2(6), created_by_id INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E19D9AD25E237E06 ON service (name) WHERE name IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_E19D9AD2B03A8386 ON service (created_by_id)');
        $this->addSql('CREATE TABLE status (id INT IDENTITY NOT NULL, label NVARCHAR(50) NOT NULL, description VARCHAR(MAX), created_at DATETIME2(6), created_by_id INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_7B00651CB03A8386 ON status (created_by_id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5C881ECFA7 FOREIGN KEY (status_id_id) REFERENCES status (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5C4107BEA0 FOREIGN KEY (model_id_id) REFERENCES model (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CB7A9FAFA FOREIGN KEY (asset_type_id_id) REFERENCES asset_type (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CB03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CD63673B0 FOREIGN KEY (service_id_id) REFERENCES service (id)');
        $this->addSql('ALTER TABLE service ADD CONSTRAINT FK_E19D9AD2B03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE status ADD CONSTRAINT FK_7B00651CB03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id)');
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
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5C881ECFA7');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5C4107BEA0');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CB7A9FAFA');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CB03A8386');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CD63673B0');
        $this->addSql('ALTER TABLE service DROP CONSTRAINT FK_E19D9AD2B03A8386');
        $this->addSql('ALTER TABLE status DROP CONSTRAINT FK_7B00651CB03A8386');
        $this->addSql('DROP TABLE asset');
        $this->addSql('DROP TABLE service');
        $this->addSql('DROP TABLE status');
    }
}
