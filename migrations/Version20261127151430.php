<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261127151430 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE asset_network (id INT IDENTITY NOT NULL, hostname NVARCHAR(30) NOT NULL, ip_address NVARCHAR(15), serial_number NVARCHAR(35), iosversion NVARCHAR(30), status NVARCHAR(255) NOT NULL, site NVARCHAR(120) NOT NULL, sub_site NVARCHAR(120), status_smart_net NVARCHAR(255), mac_address NVARCHAR(30), end_of_life DATETIME2(6), end_of_support DATETIME2(6), under_warranty NVARCHAR(15), warranty_expired NVARCHAR(15), warranty_type NVARCHAR(15), description VARCHAR(MAX), model_id INT, equipment_type_id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_36AC6EA7975B7E7 ON asset_network (model_id)');
        $this->addSql('CREATE INDEX IDX_36AC6EAB337437C ON asset_network (equipment_type_id)');
        $this->addSql('ALTER TABLE asset_network ADD CONSTRAINT FK_36AC6EA7975B7E7 FOREIGN KEY (model_id) REFERENCES model (id)');
        $this->addSql('ALTER TABLE asset_network ADD CONSTRAINT FK_36AC6EAB337437C FOREIGN KEY (equipment_type_id) REFERENCES asset_type (id)');
        $this->addSql('ALTER TABLE contract DROP CONSTRAINT FK_E98F2859DE12AB56');
        $this->addSql('ALTER TABLE contract_supplier DROP CONSTRAINT FK_E9D77812576E0FD');
        $this->addSql('ALTER TABLE contract_supplier DROP CONSTRAINT FK_E9D77812ADD6D8C');
        $this->addSql('DROP TABLE contract');
        $this->addSql('DROP TABLE contract_supplier');
        $this->addSql('ALTER TABLE asset ALTER COLUMN state NVARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE assignment ALTER COLUMN assigned_at DATE');
        $this->addSql('EXEC [sp_rename] N\'import_file.records_imported\', N\'file_size\'');
        $this->addSql('EXEC [sp_rename] N\'import_file.uploaded_at\', N\'created_at\'');
        $this->addSql('ALTER TABLE import_file ADD original_name NVARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE import_file ADD file_path NVARCHAR(500)');
        $this->addSql('ALTER TABLE import_file ADD rows_count INT NOT NULL');
        $this->addSql('ALTER TABLE import_file ADD error_message VARCHAR(MAX)');
        $this->addSql('ALTER TABLE import_file ADD updated_at DATETIME2(6) NOT NULL');
        $this->addSql('ALTER TABLE import_file ALTER COLUMN file_name NVARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE import_file ALTER COLUMN file_type NVARCHAR(20) NOT NULL');
        $this->addSql('ALTER TABLE import_file ALTER COLUMN status NVARCHAR(20) NOT NULL');
        $this->addSql('ALTER TABLE import_file ALTER COLUMN year INT NOT NULL');
        $this->addSql('ALTER TABLE import_file ALTER COLUMN month INT NOT NULL');
        $this->addSql('ALTER TABLE location_stat DROP COLUMN location_name');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN location_id INT NOT NULL');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN year INT NOT NULL');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN month INT NOT NULL');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN total_impressions INT NOT NULL');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN eni_total_month INT NOT NULL');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN percentage DOUBLE PRECISION NOT NULL');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN printer_count INT NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_location_stat_period ON location_stat (location_id, year, month) WHERE location_id IS NOT NULL AND year IS NOT NULL AND month IS NOT NULL');
        $this->addSql('DROP INDEX ix_id ON monthly_usage');
        $this->addSql('ALTER TABLE printer ADD location_snapshot NVARCHAR(170)');
        $this->addSql('ALTER TABLE printer ADD serial_number NVARCHAR(200)');
        $this->addSql('ALTER TABLE report ADD created_at DATETIME2(6) NOT NULL');
        $this->addSql('ALTER TABLE report ADD updated_at DATETIME2(6) NOT NULL');
        $this->addSql('ALTER TABLE report ALTER COLUMN name NVARCHAR(170) NOT NULL');
        $this->addSql('ALTER TABLE report ALTER COLUMN type NVARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE report ALTER COLUMN month INT NOT NULL');
        $this->addSql('ALTER TABLE report ALTER COLUMN year INT NOT NULL');
        $this->addSql('ALTER TABLE report ALTER COLUMN status NVARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE reporting_period ALTER COLUMN year INT NOT NULL');
        $this->addSql('ALTER TABLE reporting_period ALTER COLUMN status NVARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE reporting_period ALTER COLUMN validated_at DATETIME2(6)');
        $this->addSql('EXEC [sp_rename] N\'roles.uq_roles_name\', N\'UNIQ_B63E2EC75E237E06\', N\'INDEX\'');
        $this->addSql('EXEC [sp_rename] N\'roles.uq_roles_label\', N\'UNIQ_B63E2EC7EA750E8\', N\'INDEX\'');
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
        $this->addSql('ALTER TABLE asset_network DROP CONSTRAINT FK_36AC6EA7975B7E7');
        $this->addSql('ALTER TABLE asset_network DROP CONSTRAINT FK_36AC6EAB337437C');
        $this->addSql('DROP TABLE asset_network');
        $this->addSql('ALTER TABLE asset ALTER COLUMN state NVARCHAR(30) NOT NULL');
        $this->addSql('ALTER TABLE assignment ALTER COLUMN assigned_at DATE NOT NULL');
        $this->addSql('EXEC [sp_rename] N\'import_file.file_size\', N\'records_imported\'');
        $this->addSql('ALTER TABLE import_file ADD uploaded_at DATETIME2(6) NOT NULL');
        $this->addSql('ALTER TABLE import_file DROP COLUMN original_name');
        $this->addSql('ALTER TABLE import_file DROP COLUMN file_path');
        $this->addSql('ALTER TABLE import_file DROP COLUMN rows_count');
        $this->addSql('ALTER TABLE import_file DROP COLUMN error_message');
        $this->addSql('ALTER TABLE import_file DROP COLUMN created_at');
        $this->addSql('ALTER TABLE import_file DROP COLUMN updated_at');
        $this->addSql('ALTER TABLE import_file ALTER COLUMN file_name NVARCHAR(170)');
        $this->addSql('ALTER TABLE import_file ALTER COLUMN file_type NVARCHAR(170)');
        $this->addSql('ALTER TABLE import_file ALTER COLUMN year INT');
        $this->addSql('ALTER TABLE import_file ALTER COLUMN month INT');
        $this->addSql('ALTER TABLE import_file ALTER COLUMN status NVARCHAR(50)');
        $this->addSql('DROP INDEX uniq_location_stat_period ON location_stat');
        $this->addSql('ALTER TABLE location_stat ADD location_name NVARCHAR(170)');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN location_id INT');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN year INT');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN month INT');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN total_impressions INT');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN eni_total_month INT');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN percentage DOUBLE PRECISION');
        $this->addSql('ALTER TABLE location_stat ALTER COLUMN printer_count INT');
        $this->addSql('CREATE NONCLUSTERED INDEX ix_id ON monthly_usage (id)');
        $this->addSql('ALTER TABLE printer DROP COLUMN location_snapshot');
        $this->addSql('ALTER TABLE printer DROP COLUMN serial_number');
        $this->addSql('ALTER TABLE report DROP COLUMN created_at');
        $this->addSql('ALTER TABLE report DROP COLUMN updated_at');
        $this->addSql('ALTER TABLE report ALTER COLUMN name NVARCHAR(170)');
        $this->addSql('ALTER TABLE report ALTER COLUMN type NVARCHAR(50)');
        $this->addSql('ALTER TABLE report ALTER COLUMN month INT');
        $this->addSql('ALTER TABLE report ALTER COLUMN year INT');
        $this->addSql('ALTER TABLE report ALTER COLUMN status NVARCHAR(50)');
        $this->addSql('ALTER TABLE reporting_period ALTER COLUMN year INT');
        $this->addSql('ALTER TABLE reporting_period ALTER COLUMN status NVARCHAR(50)');
        $this->addSql('ALTER TABLE reporting_period ALTER COLUMN validated_at DATETIME2(6) NOT NULL');
        $this->addSql('EXEC [sp_rename] N\'roles.uniq_b63e2ec7ea750e8\', N\'UQ_roles_label\', N\'INDEX\'');
        $this->addSql('EXEC [sp_rename] N\'roles.uniq_b63e2ec75e237e06\', N\'UQ_roles_name\', N\'INDEX\'');
    }
}
