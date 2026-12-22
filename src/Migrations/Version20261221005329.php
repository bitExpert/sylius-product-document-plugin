<?php

/*
 * This file is part of the Sylius Product Document package.
 *
 * (c) bitExpert AG
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
declare(strict_types=1);

namespace BitExpertSyliusProductDocumentPlugin;

use Doctrine\DBAL\Schema\Schema;
use Sylius\Bundle\CoreBundle\Doctrine\Migrations\AbstractPostgreSQLMigration;

final class Version20261221005329 extends AbstractPostgreSQLMigration
{
    public function getDescription(): string
    {
        return 'Create plugin tables for document type, document type translation and product document (PostgreSQL)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE SEQUENCE bitexpert_sylius_document_type_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE bitexpert_sylius_document_type_translation_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE bitexpert_sylius_product_document_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE bitexpert_sylius_document_type (id INT NOT NULL, code VARCHAR(255) NOT NULL, position INT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B9424C577153098 ON bitexpert_sylius_document_type (code)');
        $this->addSql('CREATE TABLE bitexpert_sylius_document_type_translation (id INT NOT NULL, translatable_id INT NOT NULL, name VARCHAR(255) DEFAULT NULL, locale VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_5E83128A2C2AC5D3 ON bitexpert_sylius_document_type_translation (translatable_id)');
        $this->addSql('CREATE UNIQUE INDEX bitexpert_sylius_document_type_translation_uniq_trans ON bitexpert_sylius_document_type_translation (translatable_id, locale)');
        $this->addSql('CREATE TABLE bitexpert_sylius_product_document (id INT NOT NULL, document_type_id INT NOT NULL, product_id INT NOT NULL, path VARCHAR(255) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, document_visibility VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_8555EDC561232A4F ON bitexpert_sylius_product_document (document_type_id)');
        $this->addSql('CREATE INDEX IDX_8555EDC54584665A ON bitexpert_sylius_product_document (product_id)');
        $this->addSql('COMMENT ON COLUMN bitexpert_sylius_product_document.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN bitexpert_sylius_product_document.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE bitexpert_sylius_document_type_translation ADD CONSTRAINT FK_5E83128A2C2AC5D3 FOREIGN KEY (translatable_id) REFERENCES bitexpert_sylius_document_type (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE bitexpert_sylius_product_document ADD CONSTRAINT FK_8555EDC561232A4F FOREIGN KEY (document_type_id) REFERENCES bitexpert_sylius_document_type (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE bitexpert_sylius_product_document ADD CONSTRAINT FK_8555EDC54584665A FOREIGN KEY (product_id) REFERENCES sylius_product (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE bitexpert_sylius_document_type_translation DROP CONSTRAINT FK_5E83128A2C2AC5D3');
        $this->addSql('ALTER TABLE bitexpert_sylius_product_document DROP CONSTRAINT FK_8555EDC561232A4F');
        $this->addSql('ALTER TABLE bitexpert_sylius_product_document DROP CONSTRAINT FK_8555EDC54584665A');
        $this->addSql('DROP TABLE bitexpert_sylius_document_type');
        $this->addSql('DROP TABLE bitexpert_sylius_document_type_translation');
        $this->addSql('DROP TABLE bitexpert_sylius_product_document');
        $this->addSql('DROP SEQUENCE bitexpert_sylius_document_type_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE bitexpert_sylius_document_type_translation_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE bitexpert_sylius_product_document_id_seq CASCADE');
    }
}
