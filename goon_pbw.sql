-- Struktur database Go-On (tanpa data).
CREATE DATABASE IF NOT EXISTS `goon_pbw` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `goon_pbw`;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `event` (
  `event_id` int(11) NOT NULL AUTO_INCREMENT,
  `panitia_id` int(11) NOT NULL,
  `nama_event` varchar(255) NOT NULL,
  `deskripsi_event` text NOT NULL,
  `tanggal_mulai_event` date NOT NULL,
  `waktu_mulai_event` time NOT NULL,
  `tanggal_selesai_event` date NOT NULL,
  `waktu_selesai_event` time NOT NULL,
  `lokasi_event` varchar(255) NOT NULL,
  `kategori_event` varchar(100) DEFAULT NULL,
  `banner_path` varchar(255) DEFAULT NULL,
  `harga_tiket` decimal(10,2) DEFAULT 0.00,
  `kuota_peserta` int(11) DEFAULT NULL,
  `batas_pendaftaran` date DEFAULT NULL,
  `target_audiens` varchar(255) DEFAULT NULL,
  `pembicara` text DEFAULT NULL,
  `agenda` text DEFAULT NULL,
  `narahubung_nama` varchar(255) DEFAULT NULL,
  `narahubung_email` varchar(255) DEFAULT NULL,
  `narahubung_telepon` varchar(20) DEFAULT NULL,
  `status_event` enum('draft','dipublikasikan','berlangsung','selesai','dibatalkan') DEFAULT 'draft',
  `tanggal_dibuat` timestamp NOT NULL DEFAULT current_timestamp(),
  `tanggal_diupdate` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`event_id`),
  KEY `panitia_id` (`panitia_id`),
  CONSTRAINT `event_ibfk_1` FOREIGN KEY (`panitia_id`) REFERENCES `panitia` (`panitia_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `panitia` (
  `panitia_id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_panitia` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `foto_profil_path` varchar(255) DEFAULT NULL,
  `tanggal_registrasi` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`panitia_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pendaftaran_event` (
  `pendaftaran_id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `peserta_id` int(11) NOT NULL,
  `tanggal_pendaftaran` timestamp NOT NULL DEFAULT current_timestamp(),
  `status_pendaftaran` enum('menunggu_konfirmasi','terkonfirmasi','ditolak','dibatalkan_peserta','dibatalkan_panitia','hadir','tidak_hadir') DEFAULT 'menunggu_konfirmasi',
  PRIMARY KEY (`pendaftaran_id`),
  UNIQUE KEY `unique_pendaftaran` (`event_id`,`peserta_id`),
  KEY `peserta_id` (`peserta_id`),
  CONSTRAINT `pendaftaran_event_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `event` (`event_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `pendaftaran_event_ibfk_2` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`peserta_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `peserta` (
  `peserta_id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `foto_profil_path` varchar(255) DEFAULT NULL,
  `tanggal_registrasi` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`peserta_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sertifikat_digital` (
  `sertifikat_id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `peserta_id` int(11) NOT NULL,
  `nama_sertifikat` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `tanggal_terbit` date NOT NULL,
  `status_unduh` enum('siap_diunduh','sudah_diunduh_panitia_saja') DEFAULT 'siap_diunduh',
  PRIMARY KEY (`sertifikat_id`),
  UNIQUE KEY `unique_sertifikat` (`event_id`,`peserta_id`),
  KEY `peserta_id` (`peserta_id`),
  CONSTRAINT `sertifikat_digital_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `event` (`event_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `sertifikat_digital_ibfk_2` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`peserta_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ulasan_dan_rating` (
  `ulasan_id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `peserta_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `isi_ulasan` text DEFAULT NULL,
  `tanggal_ulasan` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ulasan_id`),
  UNIQUE KEY `unique_ulasan` (`event_id`,`peserta_id`),
  KEY `peserta_id` (`peserta_id`),
  CONSTRAINT `ulasan_dan_rating_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `event` (`event_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `ulasan_dan_rating_ibfk_2` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`peserta_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

