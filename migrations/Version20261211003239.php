<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211003239 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE challenges (creator_id VARCHAR NOT NULL, conditions TEXT NOT NULL, reward INT NOT NULL, expires_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, execution_minutes INT NOT NULL, target_streamer_id VARCHAR DEFAULT NULL, status VARCHAR(32) NOT NULL, streamer_id VARCHAR DEFAULT NULL, stream_url VARCHAR(500) DEFAULT NULL, execution_deadline TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, review_deadline TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, dispute_deadline TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, id VARCHAR NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_7B5A7E07B00651C ON challenges (status)');
        $this->addSql('CREATE INDEX IDX_7B5A7E025F432AD ON challenges (streamer_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE challenges');
    }
}
