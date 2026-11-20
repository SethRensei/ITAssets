<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261120132739 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CED5CA9E6');
        $this->addSql('DROP INDEX IDX_2AF5A5CED5CA9E6 ON asset');
        $this->addSql('ALTER TABLE asset DROP COLUMN service_id');
        $this->addSql('ALTER TABLE sim_card DROP CONSTRAINT FK_60AA437DED5CA9E6');
        $this->addSql('DROP INDEX IDX_60AA437DED5CA9E6 ON sim_card');
        $this->addSql('ALTER TABLE sim_card DROP COLUMN service_id');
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
        $this->addSql('ALTER TABLE asset ADD service_id INT');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_2AF5A5CED5CA9E6 ON asset (service_id)');
        $this->addSql('ALTER TABLE sim_card ADD service_id INT');
        $this->addSql('ALTER TABLE sim_card ADD CONSTRAINT FK_60AA437DED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_60AA437DED5CA9E6 ON sim_card (service_id)');
    }
}
