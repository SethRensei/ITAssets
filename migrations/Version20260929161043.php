<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260929161043 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE contract_supplier DROP CONSTRAINT FK_E9D77812576E0FD');
        $this->addSql('ALTER TABLE contract_supplier DROP CONSTRAINT FK_E9D77812ADD6D8C');
        $this->addSql('DROP TABLE contract_supplier');
        $this->addSql('ALTER TABLE contract ADD supplier_id INT NOT NULL');
        $this->addSql('ALTER TABLE contract ADD CONSTRAINT FK_E98F28592ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id)');
        $this->addSql('CREATE INDEX IDX_E98F28592ADD6D8C ON contract (supplier_id)');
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
        $this->addSql('CREATE TABLE contract_supplier (contract_id INT NOT NULL, supplier_id INT NOT NULL, PRIMARY KEY (contract_id, supplier_id))');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_E9D77812576E0FD ON contract_supplier (contract_id)');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_E9D77812ADD6D8C ON contract_supplier (supplier_id)');
        $this->addSql('ALTER TABLE contract_supplier ADD CONSTRAINT FK_E9D77812576E0FD FOREIGN KEY (contract_id) REFERENCES contract (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE contract_supplier ADD CONSTRAINT FK_E9D77812ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE contract DROP CONSTRAINT FK_E98F28592ADD6D8C');
        $this->addSql('DROP INDEX IDX_E98F28592ADD6D8C ON contract');
        $this->addSql('ALTER TABLE contract DROP COLUMN supplier_id');
    }
}
