<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261105111719 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('EXEC [sp_rename] N\'printer.dept_id\', N\'org_id\'');
        $this->addSql('ALTER TABLE printer DROP COLUMN dep_code');
        $this->addSql('ALTER TABLE printer DROP COLUMN dept_name');
        $this->addSql('EXEC [sp_rename] N\'printer_stat.dept_name\', N\'fullname\'');
        $this->addSql('ALTER TABLE printer_stat ADD username NVARCHAR(255)');
        $this->addSql('ALTER TABLE printer_stat DROP COLUMN dept_id');
        $this->addSql('ALTER TABLE printer_stat DROP COLUMN dep_code');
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
        $this->addSql('EXEC [sp_rename] N\'printer.org_id\', N\'dept_id\'');
        $this->addSql('ALTER TABLE printer ADD dep_code NVARCHAR(170)');
        $this->addSql('ALTER TABLE printer ADD dept_name NVARCHAR(255)');
        $this->addSql('ALTER TABLE printer_stat ADD dept_id INT');
        $this->addSql('ALTER TABLE printer_stat ADD dept_name NVARCHAR(255)');
        $this->addSql('ALTER TABLE printer_stat ADD dep_code NVARCHAR(50)');
        $this->addSql('ALTER TABLE printer_stat DROP COLUMN fullname');
        $this->addSql('ALTER TABLE printer_stat DROP COLUMN username');
    }
}
