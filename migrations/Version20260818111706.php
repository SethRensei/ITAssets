<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260818111706 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CB03A8386');
        $this->addSql('DROP INDEX IDX_2AF5A5CB03A8386 ON asset');
        $this->addSql('EXEC [sp_rename] N\'asset.created_by_id\', N\'created_by\'');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5CDE12AB56 ON asset (created_by)');
        $this->addSql('ALTER TABLE asset_type DROP CONSTRAINT FK_68BA92E1B03A8386');
        $this->addSql('DROP INDEX IDX_68BA92E1B03A8386 ON asset_type');
        $this->addSql('EXEC [sp_rename] N\'asset_type.created_by_id\', N\'created_by\'');
        $this->addSql('ALTER TABLE asset_type ADD CONSTRAINT FK_68BA92E1DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('CREATE INDEX IDX_68BA92E1DE12AB56 ON asset_type (created_by)');
        $this->addSql('ALTER TABLE contract DROP CONSTRAINT FK_E98F2859B03A8386');
        $this->addSql('DROP INDEX IDX_E98F2859B03A8386 ON contract');
        $this->addSql('EXEC [sp_rename] N\'contract.created_by_id\', N\'created_by\'');
        $this->addSql('ALTER TABLE contract ADD CONSTRAINT FK_E98F2859DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('CREATE INDEX IDX_E98F2859DE12AB56 ON contract (created_by)');
        $this->addSql('ALTER TABLE model DROP CONSTRAINT FK_D79572D9B03A8386');
        $this->addSql('DROP INDEX IDX_D79572D9B03A8386 ON model');
        $this->addSql('EXEC [sp_rename] N\'model.created_by_id\', N\'created_by\'');
        $this->addSql('ALTER TABLE model ADD CONSTRAINT FK_D79572D9DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('CREATE INDEX IDX_D79572D9DE12AB56 ON model (created_by)');
        $this->addSql('ALTER TABLE service DROP CONSTRAINT FK_E19D9AD2B03A8386');
        $this->addSql('DROP INDEX IDX_E19D9AD2B03A8386 ON service');
        $this->addSql('EXEC [sp_rename] N\'service.created_by_id\', N\'created_by\'');
        $this->addSql('ALTER TABLE service ADD CONSTRAINT FK_E19D9AD2DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('CREATE INDEX IDX_E19D9AD2DE12AB56 ON service (created_by)');
        $this->addSql('ALTER TABLE status DROP CONSTRAINT FK_7B00651CB03A8386');
        $this->addSql('DROP INDEX IDX_7B00651CB03A8386 ON status');
        $this->addSql('EXEC [sp_rename] N\'status.created_by_id\', N\'created_by\'');
        $this->addSql('ALTER TABLE status ADD CONSTRAINT FK_7B00651CDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('CREATE INDEX IDX_7B00651CDE12AB56 ON status (created_by)');
        $this->addSql('ALTER TABLE supplier DROP CONSTRAINT FK_9B2A6C7EB03A8386');
        $this->addSql('DROP INDEX IDX_9B2A6C7EB03A8386 ON supplier');
        $this->addSql('EXEC [sp_rename] N\'supplier.created_by_id\', N\'created_by\'');
        $this->addSql('ALTER TABLE supplier ADD CONSTRAINT FK_9B2A6C7EDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('CREATE INDEX IDX_9B2A6C7EDE12AB56 ON supplier (created_by)');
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
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CDE12AB56');
        $this->addSql('DROP INDEX IDX_2AF5A5CDE12AB56 ON asset');
        $this->addSql('EXEC [sp_rename] N\'asset.created_by\', N\'created_by_id\'');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CB03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_2AF5A5CB03A8386 ON asset (created_by_id)');
        $this->addSql('ALTER TABLE asset_type DROP CONSTRAINT FK_68BA92E1DE12AB56');
        $this->addSql('DROP INDEX IDX_68BA92E1DE12AB56 ON asset_type');
        $this->addSql('EXEC [sp_rename] N\'asset_type.created_by\', N\'created_by_id\'');
        $this->addSql('ALTER TABLE asset_type ADD CONSTRAINT FK_68BA92E1B03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_68BA92E1B03A8386 ON asset_type (created_by_id)');
        $this->addSql('ALTER TABLE contract DROP CONSTRAINT FK_E98F2859DE12AB56');
        $this->addSql('DROP INDEX IDX_E98F2859DE12AB56 ON contract');
        $this->addSql('EXEC [sp_rename] N\'contract.created_by\', N\'created_by_id\'');
        $this->addSql('ALTER TABLE contract ADD CONSTRAINT FK_E98F2859B03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_E98F2859B03A8386 ON contract (created_by_id)');
        $this->addSql('ALTER TABLE model DROP CONSTRAINT FK_D79572D9DE12AB56');
        $this->addSql('DROP INDEX IDX_D79572D9DE12AB56 ON model');
        $this->addSql('EXEC [sp_rename] N\'model.created_by\', N\'created_by_id\'');
        $this->addSql('ALTER TABLE model ADD CONSTRAINT FK_D79572D9B03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_D79572D9B03A8386 ON model (created_by_id)');
        $this->addSql('ALTER TABLE service DROP CONSTRAINT FK_E19D9AD2DE12AB56');
        $this->addSql('DROP INDEX IDX_E19D9AD2DE12AB56 ON service');
        $this->addSql('EXEC [sp_rename] N\'service.created_by\', N\'created_by_id\'');
        $this->addSql('ALTER TABLE service ADD CONSTRAINT FK_E19D9AD2B03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_E19D9AD2B03A8386 ON service (created_by_id)');
        $this->addSql('ALTER TABLE status DROP CONSTRAINT FK_7B00651CDE12AB56');
        $this->addSql('DROP INDEX IDX_7B00651CDE12AB56 ON status');
        $this->addSql('EXEC [sp_rename] N\'status.created_by\', N\'created_by_id\'');
        $this->addSql('ALTER TABLE status ADD CONSTRAINT FK_7B00651CB03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_7B00651CB03A8386 ON status (created_by_id)');
        $this->addSql('ALTER TABLE supplier DROP CONSTRAINT FK_9B2A6C7EDE12AB56');
        $this->addSql('DROP INDEX IDX_9B2A6C7EDE12AB56 ON supplier');
        $this->addSql('EXEC [sp_rename] N\'supplier.created_by\', N\'created_by_id\'');
        $this->addSql('ALTER TABLE supplier ADD CONSTRAINT FK_9B2A6C7EB03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE NONCLUSTERED INDEX IDX_9B2A6C7EB03A8386 ON supplier (created_by_id)');
    }
}
