<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260508113628 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE blood_alert (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, send_type VARCHAR(20) NOT NULL, message LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, resolved_at DATETIME DEFAULT NULL, health_center_id INT NOT NULL, blood_group_id INT NOT NULL, created_by_id INT DEFAULT NULL, INDEX IDX_710BE58168B458E5 (health_center_id), INDEX IDX_710BE5815F3AECE2 (blood_group_id), INDEX IDX_710BE581B03A8386 (created_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE blood_group (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(3) NOT NULL, label VARCHAR(50) DEFAULT NULL, UNIQUE INDEX UNIQ_BLOOD_GROUP_CODE (code), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE doctor (id INT AUTO_INCREMENT NOT NULL, license_number VARCHAR(100) DEFAULT NULL, is_active TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, health_center_id INT NOT NULL, UNIQUE INDEX UNIQ_1FC0F36AA76ED395 (user_id), INDEX IDX_1FC0F36A68B458E5 (health_center_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE donation (id INT AUTO_INCREMENT NOT NULL, donation_date DATE NOT NULL, created_at DATETIME NOT NULL, donor_profile_id INT NOT NULL, health_center_id INT NOT NULL, doctor_id INT DEFAULT NULL, INDEX IDX_31E581A075FF95AE (donor_profile_id), INDEX IDX_31E581A068B458E5 (health_center_id), INDEX IDX_31E581A087F4FB17 (doctor_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE donor_profile (id INT AUTO_INCREMENT NOT NULL, birth_date DATE NOT NULL, sex VARCHAR(10) NOT NULL, phone VARCHAR(30) NOT NULL, address VARCHAR(255) NOT NULL, last_donation_date DATE DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, user_id INT NOT NULL, blood_group_id INT NOT NULL, UNIQUE INDEX UNIQ_F7DE98B8A76ED395 (user_id), INDEX IDX_F7DE98B85F3AECE2 (blood_group_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE engagement (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, seen_at DATETIME DEFAULT NULL, donor_profile_id INT NOT NULL, blood_alert_id INT NOT NULL, INDEX IDX_D86F014175FF95AE (donor_profile_id), INDEX IDX_D86F0141326D6AD7 (blood_alert_id), UNIQUE INDEX UNIQ_ENGAGEMENT_DONOR_ALERT (donor_profile_id, blood_alert_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE health_center (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, address VARCHAR(255) NOT NULL, phone VARCHAR(30) DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, latitude DOUBLE PRECISION DEFAULT NULL, longitude DOUBLE PRECISION DEFAULT NULL, is_active TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(30) NOT NULL, title VARCHAR(150) NOT NULL, message LONGTEXT NOT NULL, is_read TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, read_at DATETIME DEFAULT NULL, recipient_id INT NOT NULL, blood_alert_id INT DEFAULT NULL, INDEX IDX_BF5476CAE92F8F78 (recipient_id), INDEX IDX_BF5476CA326D6AD7 (blood_alert_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE quiz_question (id INT AUTO_INCREMENT NOT NULL, question LONGTEXT NOT NULL, expected_answer TINYINT(1) NOT NULL, explanation LONGTEXT DEFAULT NULL, position INT NOT NULL, is_active TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, is_active TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_USER_EMAIL (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE blood_alert ADD CONSTRAINT FK_710BE58168B458E5 FOREIGN KEY (health_center_id) REFERENCES health_center (id)');
        $this->addSql('ALTER TABLE blood_alert ADD CONSTRAINT FK_710BE5815F3AECE2 FOREIGN KEY (blood_group_id) REFERENCES blood_group (id)');
        $this->addSql('ALTER TABLE blood_alert ADD CONSTRAINT FK_710BE581B03A8386 FOREIGN KEY (created_by_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE doctor ADD CONSTRAINT FK_1FC0F36AA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE doctor ADD CONSTRAINT FK_1FC0F36A68B458E5 FOREIGN KEY (health_center_id) REFERENCES health_center (id)');
        $this->addSql('ALTER TABLE donation ADD CONSTRAINT FK_31E581A075FF95AE FOREIGN KEY (donor_profile_id) REFERENCES donor_profile (id)');
        $this->addSql('ALTER TABLE donation ADD CONSTRAINT FK_31E581A068B458E5 FOREIGN KEY (health_center_id) REFERENCES health_center (id)');
        $this->addSql('ALTER TABLE donation ADD CONSTRAINT FK_31E581A087F4FB17 FOREIGN KEY (doctor_id) REFERENCES doctor (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE donor_profile ADD CONSTRAINT FK_F7DE98B8A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE donor_profile ADD CONSTRAINT FK_F7DE98B85F3AECE2 FOREIGN KEY (blood_group_id) REFERENCES blood_group (id)');
        $this->addSql('ALTER TABLE engagement ADD CONSTRAINT FK_D86F014175FF95AE FOREIGN KEY (donor_profile_id) REFERENCES donor_profile (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE engagement ADD CONSTRAINT FK_D86F0141326D6AD7 FOREIGN KEY (blood_alert_id) REFERENCES blood_alert (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAE92F8F78 FOREIGN KEY (recipient_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CA326D6AD7 FOREIGN KEY (blood_alert_id) REFERENCES blood_alert (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE blood_alert DROP FOREIGN KEY FK_710BE58168B458E5');
        $this->addSql('ALTER TABLE blood_alert DROP FOREIGN KEY FK_710BE5815F3AECE2');
        $this->addSql('ALTER TABLE blood_alert DROP FOREIGN KEY FK_710BE581B03A8386');
        $this->addSql('ALTER TABLE doctor DROP FOREIGN KEY FK_1FC0F36AA76ED395');
        $this->addSql('ALTER TABLE doctor DROP FOREIGN KEY FK_1FC0F36A68B458E5');
        $this->addSql('ALTER TABLE donation DROP FOREIGN KEY FK_31E581A075FF95AE');
        $this->addSql('ALTER TABLE donation DROP FOREIGN KEY FK_31E581A068B458E5');
        $this->addSql('ALTER TABLE donation DROP FOREIGN KEY FK_31E581A087F4FB17');
        $this->addSql('ALTER TABLE donor_profile DROP FOREIGN KEY FK_F7DE98B8A76ED395');
        $this->addSql('ALTER TABLE donor_profile DROP FOREIGN KEY FK_F7DE98B85F3AECE2');
        $this->addSql('ALTER TABLE engagement DROP FOREIGN KEY FK_D86F014175FF95AE');
        $this->addSql('ALTER TABLE engagement DROP FOREIGN KEY FK_D86F0141326D6AD7');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAE92F8F78');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CA326D6AD7');
        $this->addSql('DROP TABLE blood_alert');
        $this->addSql('DROP TABLE blood_group');
        $this->addSql('DROP TABLE doctor');
        $this->addSql('DROP TABLE donation');
        $this->addSql('DROP TABLE donor_profile');
        $this->addSql('DROP TABLE engagement');
        $this->addSql('DROP TABLE health_center');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE quiz_question');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
