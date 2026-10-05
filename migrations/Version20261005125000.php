<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261005125000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the default password flag to users.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE [user] ADD default_password BIT NOT NULL CONSTRAINT DF_user_default_password DEFAULT 0');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE [user] DROP CONSTRAINT DF_user_default_password');
        $this->addSql('ALTER TABLE [user] DROP COLUMN default_password');
    }
}
