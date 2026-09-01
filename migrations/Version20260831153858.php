<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260831153858 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE assignment ADD delivery_mode NVARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE assignment ADD valid_token NVARCHAR(100)');
        $this->addSql('ALTER TABLE assignment ADD token_expire_at DATETIME2(6)');
        $this->addSql('ALTER TABLE assignment ADD confirmed_at DATETIME2(6)');
        $this->addSql('ALTER TABLE assignment ADD recipient_email NVARCHAR(255)');
        $this->addSql('ALTER TABLE assignment ADD is_confirmed BIT');
        $this->addSql('ALTER TABLE assignment ADD confirm_ip_address NVARCHAR(50)');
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
        $this->addSql('ALTER TABLE assignment DROP COLUMN delivery_mode');
        $this->addSql('ALTER TABLE assignment DROP COLUMN valid_token');
        $this->addSql('ALTER TABLE assignment DROP COLUMN token_expire_at');
        $this->addSql('ALTER TABLE assignment DROP COLUMN confirmed_at');
        $this->addSql('ALTER TABLE assignment DROP COLUMN recipient_email');
        $this->addSql('ALTER TABLE assignment DROP COLUMN is_confirmed');
        $this->addSql('ALTER TABLE assignment DROP COLUMN confirm_ip_address');
    }
}
