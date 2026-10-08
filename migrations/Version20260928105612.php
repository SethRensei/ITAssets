<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260928105612 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE asset (id INT IDENTITY NOT NULL, name NVARCHAR(150), serial_number NVARCHAR(35), state NVARCHAR(30) NOT NULL, acquired_at DATE, tag NVARCHAR(50), location NVARCHAR(120), created_at DATETIME2(6) NOT NULL, status_id INT NOT NULL, model_id INT, created_by INT, service_id INT, supplier_id INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_2AF5A5C6BF700BD ON asset (status_id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5C7975B7E7 ON asset (model_id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5CDE12AB56 ON asset (created_by)');
        $this->addSql('CREATE INDEX IDX_2AF5A5CED5CA9E6 ON asset (service_id)');
        $this->addSql('CREATE INDEX IDX_2AF5A5C2ADD6D8C ON asset (supplier_id)');
        $this->addSql('ALTER TABLE asset ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE asset_type (id INT IDENTITY NOT NULL, name NVARCHAR(120) NOT NULL, description VARCHAR(MAX), created_at DATETIME2(6) NOT NULL, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_68BA92E15E237E06 ON asset_type (name) WHERE name IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_68BA92E1DE12AB56 ON asset_type (created_by)');
        $this->addSql('ALTER TABLE asset_type ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE assignment (id INT IDENTITY NOT NULL, assigned_to NVARCHAR(255) NOT NULL, department NVARCHAR(150), assigned_at DATE NOT NULL, returned_at DATE, comment VARCHAR(MAX), accessories VARCHAR(MAX), workflow_id INT, return_condition NVARCHAR(50), created_at DATETIME2(6) NOT NULL, delivery_mode NVARCHAR(255) NOT NULL, valid_token NVARCHAR(100), token_expire_at DATETIME2(6), confirmed_at DATETIME2(6), recipient_email NVARCHAR(255), is_confirmed BIT, confirm_ip_address NVARCHAR(50), recipient_signature NVARCHAR(255), asset_id INT, sim_card_id INT, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_30C544BA5DA1941 ON assignment (asset_id)');
        $this->addSql('CREATE INDEX IDX_30C544BAD73F6863 ON assignment (sim_card_id)');
        $this->addSql('CREATE INDEX IDX_30C544BADE12AB56 ON assignment (created_by)');
        $this->addSql('ALTER TABLE assignment ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE brand (id INT IDENTITY NOT NULL, name NVARCHAR(255) NOT NULL, description VARCHAR(MAX), created_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1C52F9585E237E06 ON brand (name) WHERE name IS NOT NULL');
        $this->addSql('ALTER TABLE brand ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE contract (id INT IDENTITY NOT NULL, code NVARCHAR(130) NOT NULL, type NVARCHAR(15), start_date DATE NOT NULL, end_date DATE, target_value NUMERIC(18, 2), actual_value NUMERIC(18, 2), open_value NUMERIC(18, 2), currency NVARCHAR(20) NOT NULL, currency_rate NUMERIC(18, 2), department NVARCHAR(255) NOT NULL, cost_center NVARCHAR(85), created_at DATETIME2(6) NOT NULL, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E98F285977153098 ON contract (code) WHERE code IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_E98F2859DE12AB56 ON contract (created_by)');
        $this->addSql('ALTER TABLE contract ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE contract_supplier (contract_id INT NOT NULL, supplier_id INT NOT NULL, PRIMARY KEY (contract_id, supplier_id))');
        $this->addSql('CREATE INDEX IDX_E9D77812576E0FD ON contract_supplier (contract_id)');
        $this->addSql('CREATE INDEX IDX_E9D77812ADD6D8C ON contract_supplier (supplier_id)');
        $this->addSql('CREATE TABLE import_file (id INT IDENTITY NOT NULL, file_name NVARCHAR(255) NOT NULL, original_name NVARCHAR(255) NOT NULL, file_type NVARCHAR(20) NOT NULL, file_path NVARCHAR(500), file_size INT, year INT NOT NULL, month INT NOT NULL, status NVARCHAR(20) NOT NULL, rows_count INT NOT NULL, error_message VARCHAR(MAX), created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE location_stat (id INT IDENTITY NOT NULL, location_id INT NOT NULL, year INT NOT NULL, month INT NOT NULL, total_impressions INT NOT NULL, eni_total_month INT NOT NULL, percentage DOUBLE PRECISION NOT NULL, printer_count INT NOT NULL, created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_location_stat_period ON location_stat (location_id, year, month) WHERE location_id IS NOT NULL AND year IS NOT NULL AND month IS NOT NULL');
        $this->addSql('CREATE TABLE model (id INT IDENTITY NOT NULL, name NVARCHAR(100) NOT NULL, description VARCHAR(MAX), created_at DATETIME2(6) NOT NULL, brand_id INT NOT NULL, created_by INT, asset_type_id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_D79572D944F5D008 ON model (brand_id)');
        $this->addSql('CREATE INDEX IDX_D79572D9DE12AB56 ON model (created_by)');
        $this->addSql('CREATE INDEX IDX_D79572D9A6A2CDC5 ON model (asset_type_id)');
        $this->addSql('ALTER TABLE model ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE monthly_usage (id INT IDENTITY NOT NULL, billing_period DATETIME2(6) NOT NULL, bundle_cost NUMERIC(10, 2), other_cost NUMERIC(10, 2), phone_number NVARCHAR(20), offer_name NVARCHAR(100), reconciliation_status NVARCHAR(255) NOT NULL, created_at DATETIME2(6) NOT NULL, sim_card_id INT, supplier_id INT, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_137387F8D73F6863 ON monthly_usage (sim_card_id)');
        $this->addSql('CREATE INDEX IDX_137387F82ADD6D8C ON monthly_usage (supplier_id)');
        $this->addSql('CREATE INDEX IDX_137387F8DE12AB56 ON monthly_usage (created_by)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_137387F8D73F686380623D9E ON monthly_usage (sim_card_id, billing_period) WHERE sim_card_id IS NOT NULL AND billing_period IS NOT NULL');
        $this->addSql('ALTER TABLE monthly_usage ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE printer (id INT IDENTITY NOT NULL, name NVARCHAR(170), ip_address NVARCHAR(170), model NVARCHAR(170), location_id INT, location_name NVARCHAR(170), location_snapshot NVARCHAR(170), status BIT, counter_total INT, created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6) NOT NULL, serial_number NVARCHAR(200), dept_id INT, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE printer_stat (id INT IDENTITY NOT NULL, year INT, month INT, bw_impressions INT, color_impressions INT, total_impressions INT, source_type NVARCHAR(50), created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6) NOT NULL, printer_id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_4C43F1E046EC494A ON printer_stat (printer_id)');
        $this->addSql('CREATE TABLE report (id INT IDENTITY NOT NULL, name NVARCHAR(170) NOT NULL, type NVARCHAR(50) NOT NULL, month INT NOT NULL, year INT NOT NULL, file_path NVARCHAR(255), status NVARCHAR(50) NOT NULL, generated_at DATETIME2(6) NOT NULL, created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE reporting_period (id INT IDENTITY NOT NULL, year INT NOT NULL, month INT, status NVARCHAR(50) NOT NULL, validated_at DATETIME2(6), PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE service (id INT NOT NULL, name NVARCHAR(100) NOT NULL, acronym NVARCHAR(20), created_at DATETIME2(6) NOT NULL, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E19D9AD25E237E06 ON service (name) WHERE name IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_E19D9AD2DE12AB56 ON service (created_by)');
        $this->addSql('ALTER TABLE service ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE sim_bundle (id INT IDENTITY NOT NULL, name NVARCHAR(100) NOT NULL, type NVARCHAR(255) NOT NULL, price NUMERIC(18, 2) NOT NULL, status BIT, description NVARCHAR(255), created_at DATETIME2(6) NOT NULL, created_by INT, operator INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_84FEDE78DE12AB56 ON sim_bundle (created_by)');
        $this->addSql('CREATE INDEX IDX_84FEDE78D7A6A781 ON sim_bundle (operator)');
        $this->addSql('ALTER TABLE sim_bundle ADD DEFAULT 1 FOR status');
        $this->addSql('ALTER TABLE sim_bundle ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE sim_bundle_sim_card (sim_bundle_id INT NOT NULL, sim_card_id INT NOT NULL, PRIMARY KEY (sim_bundle_id, sim_card_id))');
        $this->addSql('CREATE INDEX IDX_A7E614B4791DCBD6 ON sim_bundle_sim_card (sim_bundle_id)');
        $this->addSql('CREATE INDEX IDX_A7E614B4D73F6863 ON sim_bundle_sim_card (sim_card_id)');
        $this->addSql('CREATE TABLE sim_card (id INT IDENTITY NOT NULL, phone NVARCHAR(25) NOT NULL, sim_status NVARCHAR(255) NOT NULL, activate_at DATE, notes NVARCHAR(255), created_at DATETIME2(6) NOT NULL, status_id INT, service_id INT, operator INT, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_60AA437D444F97DD ON sim_card (phone) WHERE phone IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_60AA437D6BF700BD ON sim_card (status_id)');
        $this->addSql('CREATE INDEX IDX_60AA437DED5CA9E6 ON sim_card (service_id)');
        $this->addSql('CREATE INDEX IDX_60AA437DD7A6A781 ON sim_card (operator)');
        $this->addSql('CREATE INDEX IDX_60AA437DDE12AB56 ON sim_card (created_by)');
        $this->addSql('ALTER TABLE sim_card ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE status (id INT IDENTITY NOT NULL, code NVARCHAR(8) NOT NULL, label NVARCHAR(50) NOT NULL, description VARCHAR(MAX), created_at DATETIME2(6) NOT NULL, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_7B00651C77153098 ON status (code) WHERE code IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_7B00651CDE12AB56 ON status (created_by)');
        $this->addSql('ALTER TABLE status ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE supplier (id INT IDENTITY NOT NULL, code NVARCHAR(120) NOT NULL, name NVARCHAR(200) NOT NULL, email NVARCHAR(120) NOT NULL, phone NVARCHAR(25), address NVARCHAR(200), contact_name NVARCHAR(150) NOT NULL, alt_email NVARCHAR(120), alt_contact NVARCHAR(150), status BIT NOT NULL, created_at DATETIME2(6) NOT NULL, created_by INT, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9B2A6C7E77153098 ON supplier (code) WHERE code IS NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9B2A6C7EE7927C74 ON supplier (email) WHERE email IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_9B2A6C7EDE12AB56 ON supplier (created_by)');
        $this->addSql('ALTER TABLE supplier ADD DEFAULT 1 FOR status');
        $this->addSql('ALTER TABLE supplier ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE [user] (id INT IDENTITY NOT NULL, username NVARCHAR(180) NOT NULL, fullname NVARCHAR(255) NOT NULL, roles VARCHAR(MAX) NOT NULL, tag NVARCHAR(50), password NVARCHAR(255) NOT NULL, status BIT NOT NULL, created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6) NOT NULL, service_id INT, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_8D93D649ED5CA9E6 ON [user] (service_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_USERNAME ON [user] (username) WHERE username IS NOT NULL');
        $this->addSql('ALTER TABLE [user] ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('ALTER TABLE [user] ADD DEFAULT CURRENT_TIMESTAMP FOR updated_at');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT IDENTITY NOT NULL, body VARCHAR(MAX) NOT NULL, headers VARCHAR(MAX) NOT NULL, queue_name NVARCHAR(190) NOT NULL, created_at DATETIME2(6) NOT NULL, available_at DATETIME2(6) NOT NULL, delivered_at DATETIME2(6), PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages (queue_name, available_at, delivered_at, id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5C6BF700BD FOREIGN KEY (status_id) REFERENCES status (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5C7975B7E7 FOREIGN KEY (model_id) REFERENCES model (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5CED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('ALTER TABLE asset ADD CONSTRAINT FK_2AF5A5C2ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id)');
        $this->addSql('ALTER TABLE asset_type ADD CONSTRAINT FK_68BA92E1DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE assignment ADD CONSTRAINT FK_30C544BA5DA1941 FOREIGN KEY (asset_id) REFERENCES asset (id)');
        $this->addSql('ALTER TABLE assignment ADD CONSTRAINT FK_30C544BAD73F6863 FOREIGN KEY (sim_card_id) REFERENCES sim_card (id)');
        $this->addSql('ALTER TABLE assignment ADD CONSTRAINT FK_30C544BADE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE contract ADD CONSTRAINT FK_E98F2859DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE contract_supplier ADD CONSTRAINT FK_E9D77812576E0FD FOREIGN KEY (contract_id) REFERENCES contract (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE contract_supplier ADD CONSTRAINT FK_E9D77812ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE model ADD CONSTRAINT FK_D79572D944F5D008 FOREIGN KEY (brand_id) REFERENCES brand (id)');
        $this->addSql('ALTER TABLE model ADD CONSTRAINT FK_D79572D9DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE model ADD CONSTRAINT FK_D79572D9A6A2CDC5 FOREIGN KEY (asset_type_id) REFERENCES asset_type (id)');
        $this->addSql('ALTER TABLE monthly_usage ADD CONSTRAINT FK_137387F8D73F6863 FOREIGN KEY (sim_card_id) REFERENCES sim_card (id)');
        $this->addSql('ALTER TABLE monthly_usage ADD CONSTRAINT FK_137387F82ADD6D8C FOREIGN KEY (supplier_id) REFERENCES supplier (id)');
        $this->addSql('ALTER TABLE monthly_usage ADD CONSTRAINT FK_137387F8DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE printer_stat ADD CONSTRAINT FK_4C43F1E046EC494A FOREIGN KEY (printer_id) REFERENCES printer (id)');
        $this->addSql('ALTER TABLE service ADD CONSTRAINT FK_E19D9AD2DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE sim_bundle ADD CONSTRAINT FK_84FEDE78DE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE sim_bundle ADD CONSTRAINT FK_84FEDE78D7A6A781 FOREIGN KEY (operator) REFERENCES supplier (id)');
        $this->addSql('ALTER TABLE sim_bundle_sim_card ADD CONSTRAINT FK_A7E614B4791DCBD6 FOREIGN KEY (sim_bundle_id) REFERENCES sim_bundle (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE sim_bundle_sim_card ADD CONSTRAINT FK_A7E614B4D73F6863 FOREIGN KEY (sim_card_id) REFERENCES sim_card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE sim_card ADD CONSTRAINT FK_60AA437D6BF700BD FOREIGN KEY (status_id) REFERENCES status (id)');
        $this->addSql('ALTER TABLE sim_card ADD CONSTRAINT FK_60AA437DED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('ALTER TABLE sim_card ADD CONSTRAINT FK_60AA437DD7A6A781 FOREIGN KEY (operator) REFERENCES supplier (id)');
        $this->addSql('ALTER TABLE sim_card ADD CONSTRAINT FK_60AA437DDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE status ADD CONSTRAINT FK_7B00651CDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE supplier ADD CONSTRAINT FK_9B2A6C7EDE12AB56 FOREIGN KEY (created_by) REFERENCES [user] (id)');
        $this->addSql('ALTER TABLE [user] ADD CONSTRAINT FK_8D93D649ED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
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
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CDE12AB56');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5CED5CA9E6');
        $this->addSql('ALTER TABLE asset DROP CONSTRAINT FK_2AF5A5C2ADD6D8C');
        $this->addSql('ALTER TABLE asset_type DROP CONSTRAINT FK_68BA92E1DE12AB56');
        $this->addSql('ALTER TABLE assignment DROP CONSTRAINT FK_30C544BA5DA1941');
        $this->addSql('ALTER TABLE assignment DROP CONSTRAINT FK_30C544BAD73F6863');
        $this->addSql('ALTER TABLE assignment DROP CONSTRAINT FK_30C544BADE12AB56');
        $this->addSql('ALTER TABLE contract DROP CONSTRAINT FK_E98F2859DE12AB56');
        $this->addSql('ALTER TABLE contract_supplier DROP CONSTRAINT FK_E9D77812576E0FD');
        $this->addSql('ALTER TABLE contract_supplier DROP CONSTRAINT FK_E9D77812ADD6D8C');
        $this->addSql('ALTER TABLE model DROP CONSTRAINT FK_D79572D944F5D008');
        $this->addSql('ALTER TABLE model DROP CONSTRAINT FK_D79572D9DE12AB56');
        $this->addSql('ALTER TABLE model DROP CONSTRAINT FK_D79572D9A6A2CDC5');
        $this->addSql('ALTER TABLE monthly_usage DROP CONSTRAINT FK_137387F8D73F6863');
        $this->addSql('ALTER TABLE monthly_usage DROP CONSTRAINT FK_137387F82ADD6D8C');
        $this->addSql('ALTER TABLE monthly_usage DROP CONSTRAINT FK_137387F8DE12AB56');
        $this->addSql('ALTER TABLE printer_stat DROP CONSTRAINT FK_4C43F1E046EC494A');
        $this->addSql('ALTER TABLE service DROP CONSTRAINT FK_E19D9AD2DE12AB56');
        $this->addSql('ALTER TABLE sim_bundle DROP CONSTRAINT FK_84FEDE78DE12AB56');
        $this->addSql('ALTER TABLE sim_bundle DROP CONSTRAINT FK_84FEDE78D7A6A781');
        $this->addSql('ALTER TABLE sim_bundle_sim_card DROP CONSTRAINT FK_A7E614B4791DCBD6');
        $this->addSql('ALTER TABLE sim_bundle_sim_card DROP CONSTRAINT FK_A7E614B4D73F6863');
        $this->addSql('ALTER TABLE sim_card DROP CONSTRAINT FK_60AA437D6BF700BD');
        $this->addSql('ALTER TABLE sim_card DROP CONSTRAINT FK_60AA437DED5CA9E6');
        $this->addSql('ALTER TABLE sim_card DROP CONSTRAINT FK_60AA437DD7A6A781');
        $this->addSql('ALTER TABLE sim_card DROP CONSTRAINT FK_60AA437DDE12AB56');
        $this->addSql('ALTER TABLE status DROP CONSTRAINT FK_7B00651CDE12AB56');
        $this->addSql('ALTER TABLE supplier DROP CONSTRAINT FK_9B2A6C7EDE12AB56');
        $this->addSql('ALTER TABLE [user] DROP CONSTRAINT FK_8D93D649ED5CA9E6');
        $this->addSql('DROP TABLE asset');
        $this->addSql('DROP TABLE asset_type');
        $this->addSql('DROP TABLE assignment');
        $this->addSql('DROP TABLE brand');
        $this->addSql('DROP TABLE contract');
        $this->addSql('DROP TABLE contract_supplier');
        $this->addSql('DROP TABLE import_file');
        $this->addSql('DROP TABLE location_stat');
        $this->addSql('DROP TABLE model');
        $this->addSql('DROP TABLE monthly_usage');
        $this->addSql('DROP TABLE printer');
        $this->addSql('DROP TABLE printer_stat');
        $this->addSql('DROP TABLE report');
        $this->addSql('DROP TABLE reporting_period');
        $this->addSql('DROP TABLE service');
        $this->addSql('DROP TABLE sim_bundle');
        $this->addSql('DROP TABLE sim_bundle_sim_card');
        $this->addSql('DROP TABLE sim_card');
        $this->addSql('DROP TABLE status');
        $this->addSql('DROP TABLE supplier');
        $this->addSql('DROP TABLE [user]');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
