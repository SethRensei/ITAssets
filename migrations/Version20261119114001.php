<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261119114001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop legacy user.roles only after its values have been migrated to user_role.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE [user] DROP COLUMN roles');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE [user] ADD roles VARCHAR(MAX) NULL');
        $this->addSql(<<<'SQL'
UPDATE u
SET roles = COALESCE(
    '[' + STUFF((
        SELECT ',"' + r.name + '"'
        FROM user_role ur
        INNER JOIN roles r ON r.id = ur.role_id
        WHERE ur.user_id = u.id
        ORDER BY r.name
        FOR XML PATH(''), TYPE
    ).value('.', 'NVARCHAR(MAX)'), 1, 1, '') + ']',
    '[]'
)
FROM [user] u
SQL);
        $this->addSql('ALTER TABLE [user] ALTER COLUMN roles VARCHAR(MAX) NOT NULL');
    }
}
