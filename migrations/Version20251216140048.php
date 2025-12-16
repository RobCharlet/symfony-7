<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251216140048 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Set thumbnail_file and rename createdBy column to user.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE recipe DROP CONSTRAINT fk_da88b137b03a8386');
        $this->addSql('DROP INDEX idx_da88b137b03a8386');
        $this->addSql('ALTER TABLE recipe ADD thumbnail_file VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE recipe RENAME COLUMN created_by_id TO user_id');
        $this->addSql('ALTER TABLE recipe ADD CONSTRAINT FK_DA88B137A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id)');
        $this->addSql('CREATE INDEX IDX_DA88B137A76ED395 ON recipe (user_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE recipe DROP CONSTRAINT FK_DA88B137A76ED395');
        $this->addSql('DROP INDEX IDX_DA88B137A76ED395');
        $this->addSql('ALTER TABLE recipe DROP thumbnail_file');
        $this->addSql('ALTER TABLE recipe RENAME COLUMN user_id TO created_by_id');
        $this->addSql('ALTER TABLE recipe ADD CONSTRAINT fk_da88b137b03a8386 FOREIGN KEY (created_by_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_da88b137b03a8386 ON recipe (created_by_id)');
    }
}
