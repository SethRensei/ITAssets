<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261016072326 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE contract DROP CONSTRAINT FK_E98F2859DE12AB56');
        $this->addSql('ALTER TABLE contract_supplier DROP CONSTRAINT FK_E9D77812576E0FD');
        $this->addSql('ALTER TABLE contract_supplier DROP CONSTRAINT FK_E9D77812ADD6D8C');
        $this->addSql('DROP TABLE contract');
        $this->addSql('DROP TABLE contract_supplier');
        $this->addSql('ALTER TABLE asset ALTER COLUMN state NVARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE assignment ADD planned_return_at DATE');
        $this->addSql('ALTER TABLE assignment ADD recovery_alert_sent_at DATETIME2(6)');
        $this->addSql('ALTER TABLE assignment ALTER COLUMN assigned_at DATE');
        $this->addSql('ALTER TABLE printer_stat ADD fullname NVARCHAR(255)');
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
        $this->addSql('CREATE TABLE contract (id INT IDENTITY NOT NULL, code NVARCHAR(130) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, type NVARCHAR(15) COLLATE SQL_Latin1_General_CP1_CI_AS, start_date DATE NOT NULL, end_date DATE, target_value NUMERIC(18, 2), actual_value NUMERIC(18, 2), open_value NUMERIC(18, 2), currency NVARCHAR(20) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, currency_rate NUMERIC(18, 2), department NVARCHAR(255) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, cost_center NVARCHAR(85) COLLATE SQL_Latin1_General_CP1_CI_AS, created_at DATETIME2(6) NOT NULL, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE NONCLUSTERED INDEX UNIQ_E98F285977153098 ON contract (code) WHERE code IS NOT NULL');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_E98F2859DE12AB56 ON contract (created_by)');
        $this->addSql('ALTER TABLE contract ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE contract_supplier (contract_id INT NOT NULL, supplier_id INT NOT NULL, PRIMARY KEY (contract_id, supplier_id))');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_E9D77812576E0FD ON contract_supplier (contract_id)');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_E9D77812ADD6D8C ON contract_supplier (supplier_id)');
        $this->addSql('ALTER TABLE contract ADD CONSTRAINT FK_E98F2859DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE contract_supplier ADD CONSTRAINT FK_E9D77812576E0FD FOREIGN KEY (contract_id) REFERENCES contract (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE contract_supplier ADD CONSTRAINT FK_E9D77812ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE asset ALTER COLUMN state NVARCHAR(30) NOT NULL');
        $this->addSql('ALTER TABLE assignment DROP COLUMN planned_return_at');
        $this->addSql('ALTER TABLE assignment DROP COLUMN recovery_alert_sent_at');
        $this->addSql('ALTER TABLE assignment ALTER COLUMN assigned_at DATE NOT NULL');
        $this->addSql('ALTER TABLE printer_stat DROP COLUMN fullname');
    }
}
