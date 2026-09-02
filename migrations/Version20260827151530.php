<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260827151530 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE import_file (id INT IDENTITY NOT NULL, file_name NVARCHAR(170), file_type NVARCHAR(170), status NVARCHAR(50), year INT, month INT, records_imported INT, uploaded_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE location_stat (id INT IDENTITY NOT NULL, location_id INT, location_name NVARCHAR(170), year INT, month INT, total_impressions INT, eni_total_month INT, percentage DOUBLE PRECISION, printer_count INT, created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE printer (id INT IDENTITY NOT NULL, name NVARCHAR(170), ip_address NVARCHAR(170), model NVARCHAR(170), location_id INT, location_name NVARCHAR(170), status BIT, counter_total INT, created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE printer_stat (id INT IDENTITY NOT NULL, year INT, month INT, bw_impressions INT, color_impressions INT, total_impressions INT, source_type NVARCHAR(50), created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6) NOT NULL, printer_id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_4C43F1E046EC494A ON printer_stat (printer_id)');
        $this->addSql('CREATE TABLE report (id INT IDENTITY NOT NULL, name NVARCHAR(170), type NVARCHAR(50), month INT, year INT, file_path NVARCHAR(255), status NVARCHAR(50), generated_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE reporting_period (id INT IDENTITY NOT NULL, year INT, month INT, status NVARCHAR(50), validated_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE printer_stat ADD CONSTRAINT FK_4C43F1E046EC494A FOREIGN KEY (printer_id) REFERENCES printer (id)');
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
        $this->addSql('ALTER TABLE printer_stat DROP CONSTRAINT FK_4C43F1E046EC494A');
        $this->addSql('DROP TABLE import_file');
        $this->addSql('DROP TABLE location_stat');
        $this->addSql('DROP TABLE printer');
        $this->addSql('DROP TABLE printer_stat');
        $this->addSql('DROP TABLE report');
        $this->addSql('DROP TABLE reporting_period');
    }
}
