<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Update Stripe session constraints for multiple purchases.
 */
final class Version20261206075256 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow multiple purchases within the same Stripe checkout session.';
    }

    public function up(Schema $schema): void
    {
        // Remove the previous unique Stripe session constraint.
        $this->addSql('DROP INDEX UNIQ_6117D13B1A314A57 ON purchase');

        // Prevent duplicate cursus purchases within the same Stripe session.
        $this->addSql('CREATE UNIQUE INDEX unique_stripe_cursus ON purchase (stripe_session_id, cursus_id)');

        // Prevent duplicate lesson purchases within the same Stripe session.
        $this->addSql('CREATE UNIQUE INDEX unique_stripe_lesson ON purchase (stripe_session_id, lesson_id)');
    }

    public function down(Schema $schema): void
    {
        // Remove the new composite unique constraints.
        $this->addSql('DROP INDEX unique_stripe_cursus ON purchase');
        $this->addSql('DROP INDEX unique_stripe_lesson ON purchase');

        // Restore the previous unique Stripe session constraint.
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6117D13B1A314A57 ON purchase (stripe_session_id)');
    }
}