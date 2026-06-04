<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260604120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add seen_by_center flag to engagements';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->getTable('engagement')->hasColumn('seen_by_center')) {
            $this->addSql('ALTER TABLE engagement ADD seen_by_center TINYINT(1) DEFAULT 0 NOT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->getTable('engagement')->hasColumn('seen_by_center')) {
            $this->addSql('ALTER TABLE engagement DROP seen_by_center');
        }
    }
}
