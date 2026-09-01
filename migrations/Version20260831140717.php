<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260831140717 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE sim_bundle (id INT IDENTITY NOT NULL, name NVARCHAR(100) NOT NULL, type NVARCHAR(255) NOT NULL, price NUMERIC(18, 2) NOT NULL, status BIT, description NVARCHAR(255), created_at DATETIME2(6) NOT NULL, created_by INT, operator INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_84FEDE78DE12AB56 ON sim_bundle (created_by)');
        $this->addSql('CREATE INDEX IDX_84FEDE78D7A6A781 ON sim_bundle (operator)');
        $this->addSql('ALTER TABLE sim_bundle ADD DEFAULT 1 FOR status');
        $this->addSql('ALTER TABLE sim_bundle ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE sim_bundle_sim_card (sim_bundle_id INT NOT NULL, sim_card_id INT NOT NULL, PRIMARY KEY (sim_bundle_id, sim_card_id))');
        $this->addSql('CREATE INDEX IDX_A7E614B4791DCBD6 ON sim_bundle_sim_card (sim_bundle_id)');
        $this->addSql('CREATE INDEX IDX_A7E614B4D73F6863 ON sim_bundle_sim_card (sim_card_id)');
        $this->addSql('ALTER TABLE sim_bundle ADD CONSTRAINT FK_84FEDE78DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE sim_bundle ADD CONSTRAINT FK_84FEDE78D7A6A781 FOREIGN KEY (operator) REFERENCES supplier (id)');
        $this->addSql('ALTER TABLE sim_bundle_sim_card ADD CONSTRAINT FK_A7E614B4791DCBD6 FOREIGN KEY (sim_bundle_id) REFERENCES sim_bundle (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE sim_bundle_sim_card ADD CONSTRAINT FK_A7E614B4D73F6863 FOREIGN KEY (sim_card_id) REFERENCES sim_card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE offer_type DROP CONSTRAINT FK_7226793EDE12AB56');
        $this->addSql('ALTER TABLE package DROP CONSTRAINT FK_DE68679564444A9A');
        $this->addSql('ALTER TABLE package DROP CONSTRAINT FK_DE686795D7A6A781');
        $this->addSql('ALTER TABLE package DROP CONSTRAINT FK_DE686795DE12AB56');        
        $this->addSql('ALTER TABLE sim_card DROP CONSTRAINT FK_60AA437DF44CABFF');
        $this->addSql('DROP INDEX UNIQ_60AA437DCFE2BA1A ON sim_card');
        $this->addSql('DROP INDEX IDX_60AA437DF44CABFF ON sim_card');
        $this->addSql('DROP TABLE offer_type');
        $this->addSql('DROP TABLE package');
        $this->addSql('ALTER TABLE sim_card DROP COLUMN iccid');
        $this->addSql('ALTER TABLE sim_card DROP COLUMN pin_code');
        $this->addSql('ALTER TABLE sim_card DROP COLUMN pin_code_2');
        $this->addSql('ALTER TABLE sim_card DROP COLUMN puk_code');
        $this->addSql('ALTER TABLE sim_card DROP COLUMN puk_code_2');
        $this->addSql('ALTER TABLE sim_card DROP COLUMN package_id');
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
        $this->addSql('CREATE TABLE offer_type (id INT IDENTITY NOT NULL, name NVARCHAR(100) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, type NVARCHAR(255) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, data_quota INT, voice_quota INT, status BIT, description NVARCHAR(255) COLLATE SQL_Latin1_General_CP1_CI_AS, created_at DATETIME2(6) NOT NULL, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_7226793EDE12AB56 ON offer_type (created_by)');
        $this->addSql('ALTER TABLE offer_type ADD DEFAULT 1 FOR status');
        $this->addSql('ALTER TABLE offer_type ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE package (id INT IDENTITY NOT NULL, name NVARCHAR(100) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, code_offer NVARCHAR(30) COLLATE SQL_Latin1_General_CP1_CI_AS, payment_mode NVARCHAR(255) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, bs_price NUMERIC(10, 2), data_quota INT, voice_quota INT, extra_voice_cost NUMERIC(10, 2), extra_data_cost NUMERIC(10, 2), is_active BIT, created_at DATETIME2(6) NOT NULL, offer_type_id INT, operator INT, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_DE68679564444A9A ON package (offer_type_id)');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_DE686795D7A6A781 ON package (operator)');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_DE686795DE12AB56 ON package (created_by)');
        $this->addSql('ALTER TABLE package ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('ALTER TABLE offer_type ADD CONSTRAINT FK_7226793EDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE package ADD CONSTRAINT FK_DE68679564444A9A FOREIGN KEY (offer_type_id) REFERENCES offer_type (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE package ADD CONSTRAINT FK_DE686795D7A6A781 FOREIGN KEY (operator) REFERENCES supplier (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE package ADD CONSTRAINT FK_DE686795DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE sim_bundle DROP CONSTRAINT FK_84FEDE78DE12AB56');
        $this->addSql('ALTER TABLE sim_bundle DROP CONSTRAINT FK_84FEDE78D7A6A781');
        $this->addSql('ALTER TABLE sim_bundle_sim_card DROP CONSTRAINT FK_A7E614B4791DCBD6');
        $this->addSql('ALTER TABLE sim_bundle_sim_card DROP CONSTRAINT FK_A7E614B4D73F6863');
        $this->addSql('DROP TABLE sim_bundle');
        $this->addSql('DROP TABLE sim_bundle_sim_card');
        $this->addSql('ALTER TABLE sim_card ADD iccid NVARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE sim_card ADD pin_code NVARCHAR(20)');
        $this->addSql('ALTER TABLE sim_card ADD pin_code_2 NVARCHAR(20)');
        $this->addSql('ALTER TABLE sim_card ADD puk_code NVARCHAR(20)');
        $this->addSql('ALTER TABLE sim_card ADD puk_code_2 NVARCHAR(20)');
        $this->addSql('ALTER TABLE sim_card ADD package_id INT');
        $this->addSql('ALTER TABLE sim_card ADD CONSTRAINT FK_60AA437DF44CABFF FOREIGN KEY (package_id) REFERENCES package (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE UNIQUE NONCLUSTERED INDEX UNIQ_60AA437DCFE2BA1A ON sim_card (iccid) WHERE iccid IS NOT NULL');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_60AA437DF44CABFF ON sim_card (package_id)');
    }
}
