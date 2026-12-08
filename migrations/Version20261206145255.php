<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206145255 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add a description field to the cursus table.';
    }

    public function up(Schema $schema): void
    {
        // Add the cursus description field.
        $this->addSql(
            'ALTER TABLE cursus ADD description LONGTEXT DEFAULT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        // Remove the cursus description field.
        $this->addSql(
            'ALTER TABLE cursus DROP description'
        );
    }
}