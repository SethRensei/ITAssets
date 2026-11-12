<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261112091441 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE economic_evaluation DROP CONSTRAINT FK_economic_evaluation_otc_otc_id');
        $this->addSql('ALTER TABLE evaluation_deadline DROP CONSTRAINT FK_evaluation_deadline_otc_otc_id');
        $this->addSql('ALTER TABLE otc DROP CONSTRAINT FK_otc_scope_work_scope_work_id');
        $this->addSql('ALTER TABLE otc_decision DROP CONSTRAINT FK_otc_decision_otc_otc_id');
        $this->addSql('ALTER TABLE otc_revision DROP CONSTRAINT FK_otc_revision_otc_decision_decision_id');
        $this->addSql('ALTER TABLE otc_revision DROP CONSTRAINT FK_otc_revision_otc_otc_id');
        $this->addSql('ALTER TABLE reference DROP CONSTRAINT FK_reference_scope_work');
        $this->addSql('ALTER TABLE scope_work DROP CONSTRAINT FK_scope_work_user_created_by');
        $this->addSql('ALTER TABLE scope_work_supplier DROP CONSTRAINT FK_scope_work_supplier_scope_work_scope_work_id');
        $this->addSql('ALTER TABLE technical_evaluation DROP CONSTRAINT FK_technical_evaluation_otc_otc_id');
        $this->addSql('ALTER TABLE technical_processing DROP CONSTRAINT FK_technical_processing_scope_work_scope_work_id');
        $this->addSql('DROP TABLE __EFMigrationsHistory');
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE economic_evaluation');
        $this->addSql('DROP TABLE evaluation_deadline');
        $this->addSql('DROP TABLE otc');
        $this->addSql('DROP TABLE otc_decision');
        $this->addSql('DROP TABLE otc_revision');
        $this->addSql('DROP TABLE reference');
        $this->addSql('DROP TABLE scope_work');
        $this->addSql('DROP TABLE scope_work_supplier');
        $this->addSql('DROP TABLE technical_evaluation');
        $this->addSql('DROP TABLE technical_processing');
        $this->addSql('ALTER TABLE [user] ADD email NVARCHAR(120)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649E7927C74 ON [user] (email) WHERE email IS NOT NULL');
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
        $this->addSql('CREATE TABLE __EFMigrationsHistory (MigrationId NVARCHAR(150) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, ProductVersion NVARCHAR(32) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, PRIMARY KEY (MigrationId))');
        $this->addSql('CREATE TABLE audit_log (id BIGINT IDENTITY NOT NULL, user_id INT, user_name NVARCHAR(256) COLLATE SQL_Latin1_General_CP1_CI_AS, action NVARCHAR(50) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, entity_type NVARCHAR(60) COLLATE SQL_Latin1_General_CP1_CI_AS, entity_id NVARCHAR(120) COLLATE SQL_Latin1_General_CP1_CI_AS, details NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, ip_address NVARCHAR(64) COLLATE SQL_Latin1_General_CP1_CI_AS, created_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE NONCLUSTERED INDEX IX_audit_log_created_at ON audit_log (created_at)');
        $this->addSql('CREATE NONCLUSTERED INDEX IX_audit_log_entity_type_entity_id ON audit_log (entity_type, entity_id)');
        $this->addSql('CREATE TABLE economic_evaluation (id INT IDENTITY NOT NULL, otc_id INT NOT NULL, otc_version INT NOT NULL, offer_amount NUMERIC(18, 2), budget_amount NUMERIC(18, 2), currency_code NVARCHAR(10) COLLATE SQL_Latin1_General_CP1_CI_AS, cost_analysis NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, comparison NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, score NUMERIC(5, 2), comments NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, status NVARCHAR(50) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, evaluated_by INT, submitted_at DATETIME2(6), approved_by INT, approved_at DATETIME2(6), created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6), PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE NONCLUSTERED INDEX IX_economic_evaluation_otc_id_otc_version ON economic_evaluation (otc_id, otc_version) WHERE otc_id IS NOT NULL AND otc_version IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_CE33278FF4A11EEC ON economic_evaluation (otc_id)');
        $this->addSql('CREATE TABLE evaluation_deadline (id INT IDENTITY NOT NULL, otc_id INT NOT NULL, otc_version INT NOT NULL, stage NVARCHAR(30) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, assigned_to INT, assigned_by INT, start_at DATETIME2(6) NOT NULL, due_at DATETIME2(6) NOT NULL, alert_sent_at DATETIME2(6), completed_at DATETIME2(6), extension_status NVARCHAR(30) COLLATE SQL_Latin1_General_CP1_CI_AS, extension_reason NVARCHAR(1000) COLLATE SQL_Latin1_General_CP1_CI_AS, extension_requested_due_at DATETIME2(6), extension_requested_by INT, extension_requested_at DATETIME2(6), extension_decided_by INT, extension_decided_at DATETIME2(6), created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6), PRIMARY KEY (id))');
        $this->addSql('CREATE NONCLUSTERED INDEX IX_evaluation_deadline_assigned_to ON evaluation_deadline (assigned_to)');
        $this->addSql('CREATE UNIQUE NONCLUSTERED INDEX IX_evaluation_deadline_otc_id_otc_version_stage ON evaluation_deadline (otc_id, otc_version, stage) WHERE otc_id IS NOT NULL AND otc_version IS NOT NULL AND stage IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_BA090DD4F4A11EEC ON evaluation_deadline (otc_id)');
        $this->addSql('CREATE TABLE otc (id INT IDENTITY NOT NULL, reference NVARCHAR(120) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, scope_work_id INT, contract_code NVARCHAR(120) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, supplier_code NVARCHAR(120) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, technical_offer NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, commercial_offer NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, version INT NOT NULL, status NVARCHAR(50) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6), amount NUMERIC(18, 2), currency_code NVARCHAR(10) COLLATE SQL_Latin1_General_CP1_CI_AS, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE NONCLUSTERED INDEX IX_otc_reference ON otc (reference) WHERE reference IS NOT NULL');
        $this->addSql('CREATE NONCLUSTERED INDEX IX_otc_scope_work_id ON otc (scope_work_id)');
        $this->addSql('CREATE TABLE otc_decision (id INT IDENTITY NOT NULL, otc_id INT NOT NULL, otc_version INT NOT NULL, stage NVARCHAR(30) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, decision NVARCHAR(30) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, reason NVARCHAR(60) COLLATE SQL_Latin1_General_CP1_CI_AS, comment NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, decided_by INT NOT NULL, decided_by_role NVARCHAR(50) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, decided_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE NONCLUSTERED INDEX IX_otc_decision_otc_id_decided_at ON otc_decision (otc_id, decided_at)');
        $this->addSql('CREATE INDEX IDX_195D4492F4A11EEC ON otc_decision (otc_id)');
        $this->addSql('CREATE TABLE otc_revision (id INT IDENTITY NOT NULL, otc_id INT NOT NULL, version_number INT NOT NULL, technical_offer NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, commercial_offer NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, submitted_at DATETIME2(6) NOT NULL, decision_id INT, archived_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE NONCLUSTERED INDEX IX_otc_revision_decision_id ON otc_revision (decision_id)');
        $this->addSql('CREATE UNIQUE NONCLUSTERED INDEX IX_otc_revision_otc_id_version_number ON otc_revision (otc_id, version_number) WHERE otc_id IS NOT NULL AND version_number IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_F092EF16F4A11EEC ON otc_revision (otc_id)');
        $this->addSql('CREATE TABLE reference (id INT IDENTITY NOT NULL, reference_code NVARCHAR(120) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, scope_work_id INT NOT NULL, supplier_code NVARCHAR(120) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, created_at DATETIME2(6) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE NONCLUSTERED INDEX UX_reference_reference_code ON reference (reference_code) WHERE reference_code IS NOT NULL');
        $this->addSql('CREATE UNIQUE NONCLUSTERED INDEX UX_reference_scope_supplier ON reference (scope_work_id, supplier_code) WHERE scope_work_id IS NOT NULL AND supplier_code IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_AEA34913DE49A672 ON reference (scope_work_id)');
        $this->addSql('ALTER TABLE reference ADD DEFAULT \'sysdatetime()\' FOR created_at');
        $this->addSql('CREATE TABLE scope_work (id INT IDENTITY NOT NULL, title NVARCHAR(120) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, specification NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, manager NVARCHAR(230) COLLATE SQL_Latin1_General_CP1_CI_AS, location NVARCHAR(120) COLLATE SQL_Latin1_General_CP1_CI_AS, file_link NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, remarks NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, status BIT, created_by INT NOT NULL, created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6), PRIMARY KEY (id))');
        $this->addSql('CREATE NONCLUSTERED INDEX IX_scope_work_created_by ON scope_work (created_by)');
        $this->addSql('ALTER TABLE scope_work ADD DEFAULT CURRENT_TIMESTAMP FOR created_at');
        $this->addSql('CREATE TABLE scope_work_supplier (scope_work_id INT NOT NULL, supplier_code NVARCHAR(120) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, PRIMARY KEY (scope_work_id, supplier_code))');
        $this->addSql('CREATE INDEX IDX_271108A3DE49A672 ON scope_work_supplier (scope_work_id)');
        $this->addSql('CREATE TABLE technical_evaluation (id INT IDENTITY NOT NULL, otc_id INT NOT NULL, otc_version INT NOT NULL, is_compliant BIT, compliance_analysis NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, comments NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, advantages NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, disadvantages NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, status NVARCHAR(50) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, evaluated_by INT, created_at DATETIME2(6) NOT NULL, updated_at DATETIME2(6), PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE NONCLUSTERED INDEX IX_technical_evaluation_otc_id_otc_version ON technical_evaluation (otc_id, otc_version) WHERE otc_id IS NOT NULL AND otc_version IS NOT NULL');
        $this->addSql('CREATE INDEX IDX_7BA57429F4A11EEC ON technical_evaluation (otc_id)');
        $this->addSql('CREATE TABLE technical_processing (id INT IDENTITY NOT NULL, technical_file NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, commercial_file NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, description NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS, receipt_date DATETIME2(6) NOT NULL, created_at DATETIME2(6) NOT NULL, scope_work_id INT NOT NULL, cost NUMERIC(18, 2) NOT NULL, created_by INT NOT NULL, contract_code NVARCHAR(-1) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE NONCLUSTERED INDEX IX_technical_processing_scope_work_id ON technical_processing (scope_work_id)');
        $this->addSql('ALTER TABLE technical_processing ADD DEFAULT \'N\'\'\'\'\' FOR contract_code');
        $this->addSql('ALTER TABLE economic_evaluation ADD CONSTRAINT FK_economic_evaluation_otc_otc_id FOREIGN KEY (otc_id) REFERENCES otc (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE evaluation_deadline ADD CONSTRAINT FK_evaluation_deadline_otc_otc_id FOREIGN KEY (otc_id) REFERENCES otc (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE otc ADD CONSTRAINT FK_otc_scope_work_scope_work_id FOREIGN KEY (scope_work_id) REFERENCES scope_work (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE otc_decision ADD CONSTRAINT FK_otc_decision_otc_otc_id FOREIGN KEY (otc_id) REFERENCES otc (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE otc_revision ADD CONSTRAINT FK_otc_revision_otc_decision_decision_id FOREIGN KEY (decision_id) REFERENCES otc_decision (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE otc_revision ADD CONSTRAINT FK_otc_revision_otc_otc_id FOREIGN KEY (otc_id) REFERENCES otc (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE reference ADD CONSTRAINT FK_reference_scope_work FOREIGN KEY (scope_work_id) REFERENCES scope_work (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE scope_work ADD CONSTRAINT FK_scope_work_user_created_by FOREIGN KEY (created_by) REFERENCES [user] (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE scope_work_supplier ADD CONSTRAINT FK_scope_work_supplier_scope_work_scope_work_id FOREIGN KEY (scope_work_id) REFERENCES scope_work (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE technical_evaluation ADD CONSTRAINT FK_technical_evaluation_otc_otc_id FOREIGN KEY (otc_id) REFERENCES otc (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE technical_processing ADD CONSTRAINT FK_technical_processing_scope_work_scope_work_id FOREIGN KEY (scope_work_id) REFERENCES scope_work (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('DROP INDEX UNIQ_8D93D649E7927C74 ON [user]');
        $this->addSql('ALTER TABLE [user] DROP COLUMN email');
    }
}
