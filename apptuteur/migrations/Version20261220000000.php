<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration initiale : crée la table `profil` avant `coeur` et `blocage`.
 */
final class Version20261220000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table profil';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE IF NOT EXISTS profil (id INT AUTO_INCREMENT NOT NULL, pseudo VARCHAR(50) NOT NULL, date_naissance DATE NOT NULL, ville VARCHAR(100) NOT NULL, description LONGTEXT NOT NULL, date_inscription DATETIME NOT NULL, actif TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_E6D6B29786CC499D (pseudo), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS profil');
    }
}
