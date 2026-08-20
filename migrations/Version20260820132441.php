<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260820132441 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE offer_type (id INT IDENTITY NOT NULL, name NVARCHAR(100) NOT NULL, type NVARCHAR(255) NOT NULL, data_quota INT, voice_quota INT, status BIT, description NVARCHAR(255), created_at DATETIME2(6), created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_7226793EDE12AB56 ON offer_type (created_by)');
        $this->addSql('ALTER TABLE offer_type ADD DEFAULT 1 FOR status');
        $this->addSql('CREATE TABLE package (id INT IDENTITY NOT NULL, name NVARCHAR(100), code_offer NVARCHAR(30), payment_mode NVARCHAR(255) NOT NULL, bs_price NUMERIC(10, 2), data_quota INT, voice_quota INT, extra_voice_cost NUMERIC(10, 2), extra_data_cost NUMERIC(10, 2), is_active BIT, created_at DATETIME2(6), offer_type_id INT, operator INT, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_DE68679564444A9A ON package (offer_type_id)');
        $this->addSql('CREATE INDEX IDX_DE686795D7A6A781 ON package (operator)');
        $this->addSql('CREATE INDEX IDX_DE686795DE12AB56 ON package (created_by)');
        $this->addSql('CREATE TABLE sim_card (id INT IDENTITY NOT NULL, phone NVARCHAR(25) NOT NULL, iccid NVARCHAR(50) NOT NULL, imsi NVARCHAR(50), sim_status NVARCHAR(255) NOT NULL, pin_code NVARCHAR(20), pin_code_2 NVARCHAR(20), puk_code NVARCHAR(20), puk_code_2 NVARCHAR(20), notes NVARCHAR(255), created_at DATETIME2(6), package_id INT, status_id INT, service_id INT, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_60AA437D444F97DD ON sim_card (phone) WHERE phone IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_60AA437DF44CABFF ON sim_card (package_id)');
        $this->addSql('CREATE INDEX IDX_60AA437D6BF700BD ON sim_card (status_id)');
        $this->addSql('CREATE INDEX IDX_60AA437DED5CA9E6 ON sim_card (service_id)');
        $this->addSql('CREATE INDEX IDX_60AA437DDE12AB56 ON sim_card (created_by)');
        $this->addSql('ALTER TABLE offer_type ADD CONSTRAINT FK_7226793EDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE package ADD CONSTRAINT FK_DE68679564444A9A FOREIGN KEY (offer_type_id) REFERENCES offer_type (id)');
        $this->addSql('ALTER TABLE package ADD CONSTRAINT FK_DE686795D7A6A781 FOREIGN KEY (operator) REFERENCES supplier (id)');
        $this->addSql('ALTER TABLE package ADD CONSTRAINT FK_DE686795DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE sim_card ADD CONSTRAINT FK_60AA437DF44CABFF FOREIGN KEY (package_id) REFERENCES package (id)');
        $this->addSql('ALTER TABLE sim_card ADD CONSTRAINT FK_60AA437D6BF700BD FOREIGN KEY (status_id) REFERENCES status (id)');
        $this->addSql('ALTER TABLE sim_card ADD CONSTRAINT FK_60AA437DED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('ALTER TABLE sim_card ADD CONSTRAINT FK_60AA437DDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE status ADD code NVARCHAR(8) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_7B00651C77153098 ON status (code) WHERE code IS NOT NULL');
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
        $this->addSql('ALTER TABLE offer_type DROP CONSTRAINT FK_7226793EDE12AB56');
        $this->addSql('ALTER TABLE package DROP CONSTRAINT FK_DE68679564444A9A');
        $this->addSql('ALTER TABLE package DROP CONSTRAINT FK_DE686795D7A6A781');
        $this->addSql('ALTER TABLE package DROP CONSTRAINT FK_DE686795DE12AB56');
        $this->addSql('ALTER TABLE sim_card DROP CONSTRAINT FK_60AA437DF44CABFF');
        $this->addSql('ALTER TABLE sim_card DROP CONSTRAINT FK_60AA437D6BF700BD');
        $this->addSql('ALTER TABLE sim_card DROP CONSTRAINT FK_60AA437DED5CA9E6');
        $this->addSql('ALTER TABLE sim_card DROP CONSTRAINT FK_60AA437DDE12AB56');
        $this->addSql('DROP TABLE offer_type');
        $this->addSql('DROP TABLE package');
        $this->addSql('DROP TABLE sim_card');
        $this->addSql('DROP INDEX UNIQ_7B00651C77153098 ON status');
        $this->addSql('ALTER TABLE status DROP COLUMN code');
    }
}
