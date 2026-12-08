<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208110215 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add administrative account activation status to users.';
    }

    public function up(Schema $schema): void
    {
        // Add the administrative activation status to user accounts.
        $this->addSql('ALTER TABLE user ADD is_active TINYINT DEFAULT 1 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // Remove the administrative activation status.
        $this->addSql('ALTER TABLE user DROP is_active');
    }
}