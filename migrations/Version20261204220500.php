<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204220500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Several categories per product, ordered by priority';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE catalog_product_categories DROP CONSTRAINT catalog_product_categories_pkey');
        $this->addSql('ALTER TABLE catalog_product_categories ADD priority INT DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE catalog_product_categories ALTER priority DROP DEFAULT');
        $this->addSql('ALTER TABLE catalog_product_categories ADD PRIMARY KEY (product_id, category_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE catalog_product_categories DROP CONSTRAINT catalog_product_categories_pkey');
        $this->addSql('ALTER TABLE catalog_product_categories DROP COLUMN priority');
        $this->addSql('ALTER TABLE catalog_product_categories ADD PRIMARY KEY (product_id)');
    }
}
