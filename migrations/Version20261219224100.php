<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219224100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop unused is_main from product categories';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE catalog_product_categories DROP COLUMN IF EXISTS is_main');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE catalog_product_categories ADD is_main BOOLEAN DEFAULT FALSE NOT NULL');
        $this->addSql('ALTER TABLE catalog_product_categories ALTER is_main DROP DEFAULT');
    }
}
