<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration to add the full_name column to the user table.
 */
final class Version20261129142207 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the full_name column to the user table';
    }

    public function up(Schema $schema): void
    {
        // Add the full name column without affecting existing users.
        $this->addSql('ALTER TABLE user ADD full_name VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Remove the full name column if the migration is rolled back.
        $this->addSql('ALTER TABLE user DROP full_name');
    }
}
