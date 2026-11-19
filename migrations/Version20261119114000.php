<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261119114000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create roles and user_role, then migrate legacy user.roles JSON without deleting it.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
IF EXISTS (SELECT 1 FROM [user] WHERE ISJSON(roles) <> 1)
BEGIN
    THROW 50000, 'Migration des roles impossible: une valeur user.roles ne contient pas un JSON valide.', 1;
END
SQL);
        $this->addSql(<<<'SQL'
IF EXISTS (
    SELECT 1
    FROM [user] u
    CROSS APPLY OPENJSON(u.roles) role_item
    WHERE role_item.[type] <> 1
       OR LEN(role_item.[value]) < 6
       OR LEN(role_item.[value]) > 120
       OR LEFT(role_item.[value], 5) COLLATE Latin1_General_100_BIN2 <> 'ROLE_'
       OR PATINDEX('%[^A-Z0-9_]%', SUBSTRING(role_item.[value], 6, 120) COLLATE Latin1_General_100_BIN2) > 0
)
BEGIN
    THROW 50000, 'Migration des roles impossible: un role existant ne respecte pas le format ROLE_ suivi de majuscules, chiffres ou underscores.', 1;
END
SQL);
        $this->addSql(<<<'SQL'
CREATE TABLE roles (
    id INT NOT NULL,
    name NVARCHAR(120) NOT NULL,
    label NVARCHAR(120) NOT NULL,
    bg_color VARCHAR(7) NULL,
    tx_color VARCHAR(7) NULL,
    CONSTRAINT PK_roles PRIMARY KEY (id),
    CONSTRAINT UQ_roles_name UNIQUE (name),
    CONSTRAINT UQ_roles_label UNIQUE (label),
    CONSTRAINT CK_roles_id_positive CHECK (id > 0),
    CONSTRAINT CK_roles_name_prefix CHECK (LEFT(name, 5) COLLATE Latin1_General_100_BIN2 = 'ROLE_' AND LEN(name) > 5)
)
SQL);
        $this->addSql(<<<'SQL'
CREATE TABLE user_role (
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    CONSTRAINT PK_user_role PRIMARY KEY (user_id, role_id),
    CONSTRAINT FK_user_role_user FOREIGN KEY (user_id) REFERENCES [user] (id) ON DELETE CASCADE,
    CONSTRAINT FK_user_role_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
)
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO roles (id, name, label, bg_color, tx_color)
VALUES
    (99, 'ROLE_IT_ADMIN', N'Administrateur IT', '#FECACA', '#991B1B'),
    (15, 'ROLE_ASSET_MANAGER', N'Asset Manager', '#FBBF24', '#78350F'),
    (10, 'ROLE_EMPLOYEE', N'Employé', '#93C5FD', '#1E3A8A'),
    (25, 'ROLE_OPERATOR', N'Opérateur', '#047857', '#FFFFFF'),
    (30, 'ROLE_SERVICE_MANAGER', N'Responsable Service', '#D1FAE5', '#065F46')
SQL);
        $this->addSql(<<<'SQL'
WITH old_roles AS (
    SELECT DISTINCT role_item.[value] AS name
    FROM [user] u
    CROSS APPLY OPENJSON(u.roles) role_item
    WHERE role_item.[value] NOT IN (
        'ROLE_IT_ADMIN',
        'ROLE_ASSET_MANAGER',
        'ROLE_EMPLOYEE',
        'ROLE_OPERATOR',
        'ROLE_SERVICE_MANAGER'
    )
),
numbered_roles AS (
    SELECT name, ROW_NUMBER() OVER (ORDER BY name) + 99 AS role_id
    FROM old_roles
)
INSERT INTO roles (id, name, label, bg_color, tx_color)
SELECT role_id, name, name, NULL, NULL
FROM numbered_roles
SQL);
        $this->addSql(<<<'SQL'
INSERT INTO user_role (user_id, role_id)
SELECT DISTINCT u.id, r.id
FROM [user] u
CROSS APPLY OPENJSON(u.roles) role_item
INNER JOIN roles r ON r.name = role_item.[value]
SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE user_role');
        $this->addSql('DROP TABLE roles');
    }
}
