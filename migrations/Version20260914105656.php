<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260914105656 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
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
    }
}
