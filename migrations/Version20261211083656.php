<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211083656 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE Note DROP FOREIGN KEY `Note_ibfk_1`');
        $this->addSql('DROP TABLE Note');
        $this->addSql('ALTER TABLE Classe CHANGE id_classe id_classe INT AUTO_INCREMENT NOT NULL, CHANGE nom_classe nom_classe VARCHAR(100) NOT NULL, CHANGE numero_tel numero_tel VARCHAR(20) NOT NULL');
        $this->addSql('ALTER TABLE Classe RENAME INDEX numero_tel TO IDX_882BBAA0C5602DB8');
        $this->addSql('ALTER TABLE Emploi_du_temps CHANGE id_emploi_du_temps id_emploi_du_temps INT AUTO_INCREMENT NOT NULL, CHANGE matiere matiere VARCHAR(100) NOT NULL, CHANGE jour jour VARCHAR(50) NOT NULL, CHANGE heure_debut heure_debut VARCHAR(20) NOT NULL, CHANGE heure_fin heure_fin VARCHAR(20) NOT NULL, CHANGE salle_de_cours salle_de_cours VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE Emploi_du_temps RENAME INDEX id_classe TO IDX_70AE0C5FA9B00A7B');
        $this->addSql('ALTER TABLE Message CHANGE contenu contenu LONGTEXT NOT NULL');
        $this->addSql('ALTER TABLE Message RENAME INDEX identifiant TO IDX_790009E3C90409EC');
        $this->addSql('ALTER TABLE Message RENAME INDEX id_classe TO IDX_790009E3A9B00A7B');
        $this->addSql('ALTER TABLE etablissement CHANGE numero_tel numero_tel VARCHAR(20) NOT NULL, CHANGE nom_etablissement nom_etablissement VARCHAR(255) NOT NULL, CHANGE ville ville VARCHAR(100) NOT NULL, CHANGE region region VARCHAR(100) NOT NULL, CHANGE academie academie VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE utilisateur RENAME INDEX id_classe TO IDX_1D1C63B3A9B00A7B');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE Note (id_note INT NOT NULL, valeur NUMERIC(4, 2) NOT NULL, coefficient NUMERIC(3, 1) NOT NULL, appreciation TEXT CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_uca1400_ai_ci`, matiere VARCHAR(60) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_uca1400_ai_ci`, date_evaluation DATE NOT NULL, identifiant VARCHAR(60) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_uca1400_ai_ci`, INDEX identifiant (identifiant), PRIMARY KEY (id_note)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_uca1400_ai_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE Note ADD CONSTRAINT `Note_ibfk_1` FOREIGN KEY (identifiant) REFERENCES utilisateur (identifiant)');
        $this->addSql('DROP TABLE messenger_messages');
        $this->addSql('ALTER TABLE Classe CHANGE id_classe id_classe INT NOT NULL, CHANGE nom_classe nom_classe VARCHAR(50) NOT NULL, CHANGE numero_tel numero_tel VARCHAR(15) NOT NULL');
        $this->addSql('ALTER TABLE Classe RENAME INDEX idx_882bbaa0c5602db8 TO numero_tel');
        $this->addSql('ALTER TABLE Emploi_du_temps CHANGE id_emploi_du_temps id_emploi_du_temps INT NOT NULL, CHANGE matiere matiere VARCHAR(60) NOT NULL, CHANGE jour jour VARCHAR(15) NOT NULL, CHANGE heure_debut heure_debut TIME NOT NULL, CHANGE heure_fin heure_fin TIME NOT NULL, CHANGE salle_de_cours salle_de_cours VARCHAR(30) NOT NULL');
        $this->addSql('ALTER TABLE Emploi_du_temps RENAME INDEX idx_70ae0c5fa9b00a7b TO id_classe');
        $this->addSql('ALTER TABLE etablissement CHANGE numero_tel numero_tel VARCHAR(15) NOT NULL, CHANGE nom_etablissement nom_etablissement VARCHAR(100) NOT NULL, CHANGE ville ville VARCHAR(80) NOT NULL, CHANGE region region VARCHAR(80) NOT NULL, CHANGE academie academie VARCHAR(80) NOT NULL');
        $this->addSql('ALTER TABLE Message CHANGE contenu contenu TEXT NOT NULL');
        $this->addSql('ALTER TABLE Message RENAME INDEX idx_790009e3c90409ec TO identifiant');
        $this->addSql('ALTER TABLE Message RENAME INDEX idx_790009e3a9b00a7b TO id_classe');
        $this->addSql('ALTER TABLE utilisateur RENAME INDEX idx_1d1c63b3a9b00a7b TO id_classe');
    }
}
