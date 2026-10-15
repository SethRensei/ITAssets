<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261013142221 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE printer ADD dep_code NVARCHAR(170)');
        $this->addSql('ALTER TABLE printer ADD dept_id INT');
        $this->addSql('ALTER TABLE printer ADD dept_name NVARCHAR(255)');
        $this->addSql('ALTER TABLE printer ALTER COLUMN name NVARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE printer_stat ADD dept_id INT');
        $this->addSql('ALTER TABLE printer_stat ADD dept_name NVARCHAR(255)');
        $this->addSql('ALTER TABLE printer_stat ADD dep_code NVARCHAR(50)');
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
        $this->addSql('ALTER TABLE printer DROP COLUMN dep_code');
        $this->addSql('ALTER TABLE printer DROP COLUMN dept_id');
        $this->addSql('ALTER TABLE printer DROP COLUMN dept_name');
        $this->addSql('ALTER TABLE printer ALTER COLUMN name NVARCHAR(170)');
        $this->addSql('ALTER TABLE printer_stat DROP COLUMN dept_id');
        $this->addSql('ALTER TABLE printer_stat DROP COLUMN dept_name');
        $this->addSql('ALTER TABLE printer_stat DROP COLUMN dep_code');
    }
}
