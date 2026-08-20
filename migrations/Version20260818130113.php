<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260818130113 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5C4107BEA0');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5C881ECFA7');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CB7A9FAFA');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CD63673B0');
        $this->addSql('DROP INDEX IDX_2AF5A5C881ECFA7 ON asset');
        $this->addSql('DROP INDEX IDX_2AF5A5C4107BEA0 ON asset');
        $this->addSql('DROP INDEX IDX_2AF5A5CB7A9FAFA ON asset');
        $this->addSql('DROP INDEX IDX_2AF5A5CD63673B0 ON asset');
        $this->addSql('EXEC [sp_rename] N\'asset.status_id_id\', N\'status_id\'');
        $this->addSql('ALTER TABLE asset ADD model_id INT');
        $this->addSql('ALTER TABLE asset ADD asset_type_id INT');
        $this->addSql('ALTER TABLE asset ADD service_id INT');
        $this->addSql('ALTER TABLE asset DROP COLUMN model_id_id');
        $this->addSql('ALTER TABLE asset DROP COLUMN asset_type_id_id');
        $this->addSql('ALTER TABLE asset DROP COLUMN service_id_id');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5C6BF700BD FOREIGN KEY (status_id) REFERENCES status (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5C7975B7E7 FOREIGN KEY (model_id) REFERENCES model (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CA6A2CDC5 FOREIGN KEY (asset_type_id) REFERENCES asset_type (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5C6BF700BD ON asset (status_id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5C7975B7E7 ON asset (model_id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5CA6A2CDC5 ON asset (asset_type_id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5CED5CA9E6 ON asset (service_id)');
        $this->addSql('ALTER TABLE [user] DROP CONSTRAINT FK_8D93D649D63673B0');
        $this->addSql('DROP INDEX IDX_8D93D649D63673B0 ON [user]');
        $this->addSql('EXEC [sp_rename] N\'[user].service_id_id\', N\'service_id\'');
        $this->addSql('ALTER TABLE [user] ADD CONSTRAINT FK_8D93D649ED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('CREATE INDEX IDX_8D93D649ED5CA9E6 ON [user] (service_id)');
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
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5C6BF700BD');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5C7975B7E7');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CA6A2CDC5');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CED5CA9E6');
        $this->addSql('DROP INDEX IDX_2AF5A5C6BF700BD ON asset');
        $this->addSql('DROP INDEX IDX_2AF5A5C7975B7E7 ON asset');
        $this->addSql('DROP INDEX IDX_2AF5A5CA6A2CDC5 ON asset');
        $this->addSql('DROP INDEX IDX_2AF5A5CED5CA9E6 ON asset');
        $this->addSql('EXEC [sp_rename] N\'asset.status_id\', N\'status_id_id\'');
        $this->addSql('ALTER TABLE asset ADD model_id_id INT');
        $this->addSql('ALTER TABLE asset ADD asset_type_id_id INT');
        $this->addSql('ALTER TABLE asset ADD service_id_id INT');
        $this->addSql('ALTER TABLE asset DROP COLUMN model_id');
        $this->addSql('ALTER TABLE asset DROP COLUMN asset_type_id');
        $this->addSql('ALTER TABLE asset DROP COLUMN service_id');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5C4107BEA0 FOREIGN KEY (model_id_id) REFERENCES model (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5C881ECFA7 FOREIGN KEY (status_id_id) REFERENCES status (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CB7A9FAFA FOREIGN KEY (asset_type_id_id) REFERENCES asset_type (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CD63673B0 FOREIGN KEY (service_id_id) REFERENCES service (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_2AF5A5C881ECFA7 ON asset (status_id_id)');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_2AF5A5C4107BEA0 ON asset (model_id_id)');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_2AF5A5CB7A9FAFA ON asset (asset_type_id_id)');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_2AF5A5CD63673B0 ON asset (service_id_id)');
        $this->addSql('ALTER TABLE [user] DROP CONSTRAINT FK_8D93D649ED5CA9E6');
        $this->addSql('DROP INDEX IDX_8D93D649ED5CA9E6 ON [user]');
        $this->addSql('EXEC [sp_rename] N\'[user].service_id\', N\'service_id_id\'');
        $this->addSql('ALTER TABLE [user] ADD CONSTRAINT FK_8D93D649D63673B0 FOREIGN KEY (service_id_id) REFERENCES service (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_8D93D649D63673B0 ON [user] (service_id_id)');
    }
}
