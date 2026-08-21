<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260821100507 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CA6A2CDC5');
        $this->addSql('DROP INDEX IDX_2AF5A5CA6A2CDC5 ON asset');
        $this->addSql('ALTER TABLE asset DROP COLUMN asset_type_id');
        $this->addSql('ALTER TABLE model ADD asset_type_id INT NOT NULL');
        $this->addSql('ALTER TABLE model ADD CONSTRAINT FK_D79572D9A6A2CDC5 FOREIGN KEY (asset_type_id) REFERENCES asset_type (id)');
        $this->addSql('CREATE INDEX IDX_D79572D9A6A2CDC5 ON model (asset_type_id)');
        $this->addSql('ALTER TABLE sim_card DROP COLUMN imsi');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_60AA437DCFE2BA1A ON sim_card (iccid) WHERE iccid IS NOT NULL');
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
        $this->addSql('ALTER TABLE asset ADD asset_type_id INT');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CA6A2CDC5 FOREIGN KEY (asset_type_id) REFERENCES asset_type (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_2AF5A5CA6A2CDC5 ON asset (asset_type_id)');
        $this->addSql('ALTER TABLE model DROP CONSTRAINT FK_D79572D9A6A2CDC5');
        $this->addSql('DROP INDEX IDX_D79572D9A6A2CDC5 ON model');
        $this->addSql('ALTER TABLE model DROP COLUMN asset_type_id');
        $this->addSql('DROP INDEX UNIQ_60AA437DCFE2BA1A ON sim_card');
        $this->addSql('ALTER TABLE sim_card ADD imsi NVARCHAR(50)');
    }
}
