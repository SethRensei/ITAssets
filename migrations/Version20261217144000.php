<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261217144000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE connected_apps (id INT IDENTITY NOT NULL, name NVARCHAR(120) NOT NULL, description VARCHAR(MAX), url NVARCHAR(500) NOT NULL, is_active BIT NOT NULL, created_at DATETIME2(6) NOT NULL, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_708FE41BDE12AB56 ON connected_apps (created_by)');
        $this->addSql('CREATE TABLE user_app_access (id INT IDENTITY NOT NULL, notif_sent_at DATETIME2(6), granted_at DATETIME2(6) NOT NULL, user_id INT NOT NULL, application_id INT NOT NULL, created_by_id INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_USER_APP_ACCESS ON user_app_access (user_id, application_id)');
        $this->addSql('CREATE INDEX IDX_440D8038A76ED395 ON user_app_access (user_id)');
        $this->addSql('CREATE INDEX IDX_440D80383E030ACD ON user_app_access (application_id)');
        $this->addSql('CREATE INDEX IDX_440D8038B03A8386 ON user_app_access (created_by_id)');
        $this->addSql('ALTER TABLE connected_apps ADD CONSTRAINT FK_708FE41BDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE user_app_access ADD CONSTRAINT FK_440D8038A76ED395 FOREIGN KEY (user_id) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE user_app_access ADD CONSTRAINT FK_440D80383E030ACD FOREIGN KEY (application_id) REFERENCES connected_apps (id)');
        $this->addSql('ALTER TABLE user_app_access ADD CONSTRAINT FK_440D8038B03A8386 FOREIGN KEY (created_by_id) REFERENCES [user] (id)');
        $this->addSql('EXEC [sp_rename] N\'roles.uq_roles_name\', N\'UNIQ_B63E2EC75E237E06\', N\'INDEX\'');
        $this->addSql('EXEC [sp_rename] N\'roles.uq_roles_label\', N\'UNIQ_B63E2EC7EA750E8\', N\'INDEX\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE connected_apps DROP CONSTRAINT FK_708FE41BDE12AB56');
        $this->addSql('ALTER TABLE user_app_access DROP CONSTRAINT FK_440D8038A76ED395');
        $this->addSql('ALTER TABLE user_app_access DROP CONSTRAINT FK_440D80383E030ACD');
        $this->addSql('ALTER TABLE user_app_access DROP CONSTRAINT FK_440D8038B03A8386');
        $this->addSql('DROP INDEX UNIQ_USER_APP_ACCESS ON user_app_access');
        $this->addSql('ALTER TABLE user_app_access DROP COLUMN granted_at');
        $this->addSql('ALTER TABLE user_app_access ALTER COLUMN notif_sent_at DATETIME2(6) NOT NULL');
        $this->addSql('DROP TABLE connected_apps');
        $this->addSql('DROP TABLE user_app_access');
        $this->addSql('EXEC [sp_rename] N\'roles.uniq_b63e2ec7ea750e8\', N\'UQ_roles_label\', N\'INDEX\'');
        $this->addSql('EXEC [sp_rename] N\'roles.uniq_b63e2ec75e237e06\', N\'UQ_roles_name\', N\'INDEX\'');
    }
}
