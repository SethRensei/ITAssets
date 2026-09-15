<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260910094937 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE monthly_usage (id INT IDENTITY NOT NULL, billing_period DATETIME2(6) NOT NULL, bundle_cost NUMERIC(10, 2), other_cost NUMERIC(10, 2), phone_number NVARCHAR(20), offer_name NVARCHAR(100), reconciliation_status NVARCHAR(255) NOT NULL, created_at DATETIME2(6) NOT NULL, sim_card_id INT, supplier_id INT, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_137387F8D73F686380623D9E ON monthly_usage (sim_card_id, billing_period) WHERE sim_card_id IS NOT NULL AND billing_period IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_137387F8D73F6863 ON monthly_usage (sim_card_id)');
        $this->addSql('CREATE INDEX IDX_137387F82ADD6D8C ON monthly_usage (supplier_id)');
        $this->addSql('CREATE INDEX IDX_137387F8DE12AB56 ON monthly_usage (created_by)');
        $this->addSql('ALTER TABLE monthly_usage ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('ALTER TABLE monthly_usage ADD CONSTRAINT FK_137387F8D73F6863 FOREIGN KEY (sim_card_id) REFERENCES sim_card (id)');
        $this->addSql('ALTER TABLE monthly_usage ADD CONSTRAINT FK_137387F82ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id)');
        $this->addSql('ALTER TABLE monthly_usage ADD CONSTRAINT FK_137387F8DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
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
        $this->addSql('ALTER TABLE monthly_usage DROP CONSTRAINT FK_137387F8D73F6863');
        $this->addSql('ALTER TABLE monthly_usage DROP CONSTRAINT FK_137387F82ADD6D8C');
        $this->addSql('ALTER TABLE monthly_usage DROP CONSTRAINT FK_137387F8DE12AB56');
        $this->addSql('DROP TABLE monthly_usage');
    }
}
