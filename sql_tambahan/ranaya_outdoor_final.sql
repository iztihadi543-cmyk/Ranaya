-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: ranaya_outdoor
-- ------------------------------------------------------
-- Server version	8.0.30

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `alokasi_unit`
--

DROP TABLE IF EXISTS `alokasi_unit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `alokasi_unit` (
  `id_alokasi` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_detail_pesanan` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_unit` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_alokasi` enum('ditahan','aktif','dibatalkan','selesai') COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_alokasi`),
  KEY `fk_alokasi_detail` (`id_detail_pesanan`),
  KEY `fk_alokasi_unit` (`id_unit`),
  CONSTRAINT `fk_alokasi_detail` FOREIGN KEY (`id_detail_pesanan`) REFERENCES `detail_pesanan` (`id_detail_pesanan`),
  CONSTRAINT `fk_alokasi_unit` FOREIGN KEY (`id_unit`) REFERENCES `unit_barang` (`id_unit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alokasi_unit`
--

LOCK TABLES `alokasi_unit` WRITE;
/*!40000 ALTER TABLE `alokasi_unit` DISABLE KEYS */;
INSERT INTO `alokasi_unit` VALUES ('967f86439355432f1bf9f08882593fe0','07f5518b617c9a6d9dc3274cac925883','bde1db128b3edad0e768525c8bb10f4d','ditahan','2026-12-11 09:35:51'),('9b92b9c4d922353509a19f0b078c2158','6be2985d476378dfeae1bd7a2af67ad9','f94c84cc40acb05095f9361fc7342ae4','ditahan','2026-12-11 09:35:51'),('a1d0580ae96e341350dca256aac66fe0','85e5eb67879d5fc93ae40546c344b68a','bde1db128b3edad0e768525c8bb10f4d','ditahan','2026-12-15 16:07:46'),('a895aec104d4f5a35f7b83e8b6dec4b7','07eff53de9209855aa42e93ec9b97a69','c9d3057ba8633b0ff53d5ea4a0935bb0','ditahan','2026-12-11 09:35:40'),('af2f5f194a2d9041df8724bc91f597c0','44dffcc379dc26fba4973fa746badf6a','c9d3057ba8633b0ff53d5ea4a0935bb0','ditahan','2026-12-15 16:07:46'),('edc8c8abf86b11f19a4184a938adbc69','edc8c889f86b11f19a4184a938adbc69','edc700e9f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8d819f86b11f19a4184a938adbc69','edc8d801f86b11f19a4184a938adbc69','edc6f87af86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8d91bf86b11f19a4184a938adbc69','edc8d90ff86b11f19a4184a938adbc69','edc70131f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8d991f86b11f19a4184a938adbc69','edc8d985f86b11f19a4184a938adbc69','edc6fce0f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8d9f8f86b11f19a4184a938adbc69','edc8d9ebf86b11f19a4184a938adbc69','edc6fda3f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8da64f86b11f19a4184a938adbc69','edc8da58f86b11f19a4184a938adbc69','edc6fe02f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8dae7f86b11f19a4184a938adbc69','edc8dac6f86b11f19a4184a938adbc69','edc6fe54f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8dba8f86b11f19a4184a938adbc69','edc8db9bf86b11f19a4184a938adbc69','edc6fe9ff86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8dc19f86b11f19a4184a938adbc69','edc8dc0df86b11f19a4184a938adbc69','edc6fef0f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8dc82f86b11f19a4184a938adbc69','edc8dc76f86b11f19a4184a938adbc69','edc6ff37f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8dce8f86b11f19a4184a938adbc69','edc8dcdbf86b11f19a4184a938adbc69','edc6ff7ff86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8dd47f86b11f19a4184a938adbc69','edc8dd3af86b11f19a4184a938adbc69','edc6ffc8f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8ddadf86b11f19a4184a938adbc69','edc8dda0f86b11f19a4184a938adbc69','edc70010f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8de12f86b11f19a4184a938adbc69','edc8de06f86b11f19a4184a938adbc69','edc70058f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05'),('edc8de77f86b11f19a4184a938adbc69','edc8de6af86b11f19a4184a938adbc69','edc700a1f86b11f19a4184a938adbc69','selesai','2026-12-15 16:43:05');
/*!40000 ALTER TABLE `alokasi_unit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `barang`
--

DROP TABLE IF EXISTS `barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `barang` (
  `id_barang` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kategori` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `harga_sewa_per_hari` int NOT NULL,
  `foto` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_barang` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_oleh` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `diperbarui_oleh` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_barang`),
  KEY `fk_barang_kategori` (`id_kategori`),
  KEY `fk_barang_dibuat` (`dibuat_oleh`),
  KEY `fk_barang_diperbarui` (`diperbarui_oleh`),
  CONSTRAINT `fk_barang_dibuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_barang_diperbarui` FOREIGN KEY (`diperbarui_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`),
  CONSTRAINT `chk_barang_harga_sewa_positif` CHECK ((`harga_sewa_per_hari` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `barang`
--

LOCK TABLES `barang` WRITE;
/*!40000 ALTER TABLE `barang` DISABLE KEYS */;
INSERT INTO `barang` VALUES ('21bc18e5cc48d164ac48094707020bd5','c7195667e2bd1b19b0ef239f3b518ee7','Lentera camping','Lentera untuk penerangan area perkemahan.',5000,'uploads/barang/lentera-camping.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('312cf242d6d62286a2a2e2ec7616b680','357059c47bfed6ba1bbffad5a721611b','Kursi lipat camping','Kursi lipat untuk digunakan di area perkemahan.',10000,'uploads/barang/kursi-lipat.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('3f3675d5f20dbd8f21377ee090c538fd','c7195667e2bd1b19b0ef239f3b518ee7','Headlamp','Lampu kepala untuk penerangan saat beraktivitas.',5000,'uploads/barang/headlamp.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('42e864b9aa8633b82f31c6bc374f554a','8ba9096e57021fc722c85a12ba303fc8','Kompor portable windproof','Kompor portabel dengan pelindung angin.',15000,'uploads/barang/kompor-windproof.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('6ccfdb4586b8d54593e6c556f5592621','357059c47bfed6ba1bbffad5a721611b','jas hujan','untuk saat hujan',7000,'uploads/barang/8ae2b130d4a033b313e2fb89.jpg','nonaktif','4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-11 09:46:49','2026-12-15 16:07:55'),('718561b4648285fe0f0c06f4ca73b5bf','bb754a5c272cd7d2aa4c00518e88e964','Kasur angin','Kasur angin untuk alas tidur saat berkemah.',25000,'uploads/barang/kasur-angin.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('721fc19505d695341dd4fe85eb97293e','282ac44f9022c8f03293c2ac3771a521','Tenda dome','Tenda dome untuk tempat berlindung saat berkemah.',35000,'uploads/barang/tenda-dome.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('841a0cb8944d4471b5732e672887d354','bb754a5c272cd7d2aa4c00518e88e964','Matras camping gulung','Matras camping yang dapat digulung untuk dibawa.',5000,'uploads/barang/matras-gulung.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('ca26c26dc0ce0cf5ee2ecb8b0218eb11','31c459ff124be6e875c310c7c7e6addc','Sepatu trekking','Sepatu untuk mendukung kegiatan trekking.',25000,'uploads/barang/sepatu-trekking.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('cd1831658c485a7d1146898bb8536d59','282ac44f9022c8f03293c2ac3771a521','Flysheet / shelter','Flysheet untuk perlindungan area berkemah.',10000,'uploads/barang/flysheet-shelter.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('ce5a5e89a2041ca2e2b62c6321550277','357059c47bfed6ba1bbffad5a721611b','jas hujan','untuk saat hujan',7000,'uploads/barang/1776db8e32021fe8dd13a400.jpg','nonaktif','4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-11 09:45:39','2026-12-15 16:07:56'),('d7e68b78a9df7a922622d89b3bf79b0a','bb754a5c272cd7d2aa4c00518e88e964','Matras foil aluminium','Matras berlapis permukaan reflektif untuk berkemah.',7000,'uploads/barang/matras-foil.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('e35ef0b2c6e2e26fad7189166dc13a7e','31c459ff124be6e875c310c7c7e6addc','Trekking pole','Tongkat untuk membantu keseimbangan saat trekking.',10000,'uploads/barang/trekking-pole.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('e9c3880f86f2e4b9ccec591689cd7c88','bb754a5c272cd7d2aa4c00518e88e964','Sleeping bag','Kantong tidur untuk beristirahat saat berkemah.',10000,'uploads/barang/sleeping-bag.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('f892d49b7e8adc3f6c555913b5e6c78b','49e3681456e86ffa2d218089d00c9b1c','Carrier 38L','Tas carrier berkapasitas 38 liter.',20000,'uploads/barang/carrier-38l.jpeg','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24');
/*!40000 ALTER TABLE `barang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_pesanan`
--

DROP TABLE IF EXISTS `detail_pesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_pesanan` (
  `id_detail_pesanan` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pesanan` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_barang` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` int NOT NULL,
  `harga_harian` int NOT NULL,
  `subtotal` int NOT NULL,
  PRIMARY KEY (`id_detail_pesanan`),
  KEY `fk_detail_pesanan` (`id_pesanan`),
  KEY `fk_detail_barang` (`id_barang`),
  CONSTRAINT `fk_detail_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`),
  CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`),
  CONSTRAINT `chk_detail_pesanan_harga_harian_positif` CHECK ((`harga_harian` > 0)),
  CONSTRAINT `chk_detail_pesanan_jumlah_positif` CHECK ((`jumlah` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_pesanan`
--

LOCK TABLES `detail_pesanan` WRITE;
/*!40000 ALTER TABLE `detail_pesanan` DISABLE KEYS */;
INSERT INTO `detail_pesanan` VALUES ('07eff53de9209855aa42e93ec9b97a69','761786635764aa55ef08fd33117a2d13','721fc19505d695341dd4fe85eb97293e',1,35000,70000),('07f5518b617c9a6d9dc3274cac925883','89f5a3d2822a1130bd30ab642fa04087','f892d49b7e8adc3f6c555913b5e6c78b',1,20000,40000),('44dffcc379dc26fba4973fa746badf6a','e5d7f30d53e5af473b28a1c13711c973','721fc19505d695341dd4fe85eb97293e',1,35000,70000),('6be2985d476378dfeae1bd7a2af67ad9','89f5a3d2822a1130bd30ab642fa04087','ca26c26dc0ce0cf5ee2ecb8b0218eb11',1,25000,50000),('85e5eb67879d5fc93ae40546c344b68a','e5d7f30d53e5af473b28a1c13711c973','f892d49b7e8adc3f6c555913b5e6c78b',1,20000,40000),('edc8c889f86b11f19a4184a938adbc69','edc8c83ef86b11f19a4184a938adbc69','e9c3880f86f2e4b9ccec591689cd7c88',1,10000,30000),('edc8d801f86b11f19a4184a938adbc69','edc8d7d8f86b11f19a4184a938adbc69','21bc18e5cc48d164ac48094707020bd5',1,5000,15000),('edc8d90ff86b11f19a4184a938adbc69','edc8d906f86b11f19a4184a938adbc69','f892d49b7e8adc3f6c555913b5e6c78b',1,20000,60000),('edc8d985f86b11f19a4184a938adbc69','edc8d97df86b11f19a4184a938adbc69','312cf242d6d62286a2a2e2ec7616b680',1,10000,30000),('edc8d9ebf86b11f19a4184a938adbc69','edc8d9e3f86b11f19a4184a938adbc69','3f3675d5f20dbd8f21377ee090c538fd',1,5000,15000),('edc8da58f86b11f19a4184a938adbc69','edc8da4ff86b11f19a4184a938adbc69','42e864b9aa8633b82f31c6bc374f554a',1,15000,45000),('edc8dac6f86b11f19a4184a938adbc69','edc8dab3f86b11f19a4184a938adbc69','6ccfdb4586b8d54593e6c556f5592621',1,7000,21000),('edc8db9bf86b11f19a4184a938adbc69','edc8db92f86b11f19a4184a938adbc69','718561b4648285fe0f0c06f4ca73b5bf',1,25000,75000),('edc8dc0df86b11f19a4184a938adbc69','edc8dc05f86b11f19a4184a938adbc69','721fc19505d695341dd4fe85eb97293e',1,35000,105000),('edc8dc76f86b11f19a4184a938adbc69','edc8dc6ef86b11f19a4184a938adbc69','841a0cb8944d4471b5732e672887d354',1,5000,15000),('edc8dcdbf86b11f19a4184a938adbc69','edc8dcd3f86b11f19a4184a938adbc69','ca26c26dc0ce0cf5ee2ecb8b0218eb11',1,25000,75000),('edc8dd3af86b11f19a4184a938adbc69','edc8dd32f86b11f19a4184a938adbc69','cd1831658c485a7d1146898bb8536d59',1,10000,30000),('edc8dda0f86b11f19a4184a938adbc69','edc8dd99f86b11f19a4184a938adbc69','ce5a5e89a2041ca2e2b62c6321550277',1,7000,21000),('edc8de06f86b11f19a4184a938adbc69','edc8ddfef86b11f19a4184a938adbc69','d7e68b78a9df7a922622d89b3bf79b0a',1,7000,21000),('edc8de6af86b11f19a4184a938adbc69','edc8de61f86b11f19a4184a938adbc69','e35ef0b2c6e2e26fad7189166dc13a7e',1,10000,30000),('edc951d1f86b11f19a4184a938adbc69','edc9519ff86b11f19a4184a938adbc69','ca26c26dc0ce0cf5ee2ecb8b0218eb11',1,25000,75000),('edc958def86b11f19a4184a938adbc69','edc958bef86b11f19a4184a938adbc69','cd1831658c485a7d1146898bb8536d59',1,10000,30000),('edc959d8f86b11f19a4184a938adbc69','edc959caf86b11f19a4184a938adbc69','ce5a5e89a2041ca2e2b62c6321550277',1,7000,21000),('edc95a62f86b11f19a4184a938adbc69','edc95a53f86b11f19a4184a938adbc69','d7e68b78a9df7a922622d89b3bf79b0a',1,7000,21000),('edc95af3f86b11f19a4184a938adbc69','edc95ae6f86b11f19a4184a938adbc69','e35ef0b2c6e2e26fad7189166dc13a7e',1,10000,30000),('edc95b7bf86b11f19a4184a938adbc69','edc95b6df86b11f19a4184a938adbc69','e9c3880f86f2e4b9ccec591689cd7c88',1,10000,30000),('edc95c0ef86b11f19a4184a938adbc69','edc95bfef86b11f19a4184a938adbc69','21bc18e5cc48d164ac48094707020bd5',1,5000,15000),('edc95ca4f86b11f19a4184a938adbc69','edc95c96f86b11f19a4184a938adbc69','f892d49b7e8adc3f6c555913b5e6c78b',1,20000,60000),('edc95d33f86b11f19a4184a938adbc69','edc95d24f86b11f19a4184a938adbc69','312cf242d6d62286a2a2e2ec7616b680',1,10000,30000),('edc95dcaf86b11f19a4184a938adbc69','edc95dbaf86b11f19a4184a938adbc69','3f3675d5f20dbd8f21377ee090c538fd',1,5000,15000),('edc95e58f86b11f19a4184a938adbc69','edc95e49f86b11f19a4184a938adbc69','42e864b9aa8633b82f31c6bc374f554a',1,15000,45000),('edc95ee7f86b11f19a4184a938adbc69','edc95ed7f86b11f19a4184a938adbc69','6ccfdb4586b8d54593e6c556f5592621',1,7000,21000),('edc95f65f86b11f19a4184a938adbc69','edc95f59f86b11f19a4184a938adbc69','718561b4648285fe0f0c06f4ca73b5bf',1,25000,75000),('edc95fe3f86b11f19a4184a938adbc69','edc95fd5f86b11f19a4184a938adbc69','721fc19505d695341dd4fe85eb97293e',1,35000,105000),('edc9606df86b11f19a4184a938adbc69','edc96060f86b11f19a4184a938adbc69','841a0cb8944d4471b5732e672887d354',1,5000,15000);
/*!40000 ALTER TABLE `detail_pesanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kategori`
--

DROP TABLE IF EXISTS `kategori`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kategori` (
  `id_kategori` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_kategori` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_kategori` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_oleh` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `diperbarui_oleh` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `nama_kategori` (`nama_kategori`),
  KEY `fk_kategori_dibuat` (`dibuat_oleh`),
  KEY `fk_kategori_diperbarui` (`diperbarui_oleh`),
  CONSTRAINT `fk_kategori_dibuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_kategori_diperbarui` FOREIGN KEY (`diperbarui_oleh`) REFERENCES `pengguna` (`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kategori`
--

LOCK TABLES `kategori` WRITE;
/*!40000 ALTER TABLE `kategori` DISABLE KEYS */;
INSERT INTO `kategori` VALUES ('282ac44f9022c8f03293c2ac3771a521','Tenda & Shelter','Tenda dan perlindungan dari cuaca untuk kegiatan luar ruang.','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('31c459ff124be6e875c310c7c7e6addc','Trekking','Perlengkapan pendukung perjalanan trekking.','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('357059c47bfed6ba1bbffad5a721611b','Perlengkapan Camp','Perlengkapan tambahan untuk kenyamanan di area perkemahan.','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('49e3681456e86ffa2d218089d00c9b1c','Tas Carrier','Tas untuk membawa perlengkapan perjalanan dan pendakian.','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('8ba9096e57021fc722c85a12ba303fc8','Peralatan Masak','Peralatan memasak portabel untuk kegiatan berkemah.','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('bb754a5c272cd7d2aa4c00518e88e964','Peralatan Tidur','Kasur, matras, dan sleeping bag untuk beristirahat.','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('c7195667e2bd1b19b0ef239f3b518ee7','Penerangan','Lentera dan lampu kepala untuk penerangan saat berkemah.','aktif','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('edc5d476f86b11f19a4184a938adbc69','Kategori UAS 08','Kategori tambahan untuk data UAS','aktif','4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc5d94cf86b11f19a4184a938adbc69','Kategori UAS 09','Kategori tambahan untuk data UAS','aktif','4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc5d9ecf86b11f19a4184a938adbc69','Kategori UAS 10','Kategori tambahan untuk data UAS','aktif','4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc5da42f86b11f19a4184a938adbc69','Kategori UAS 11','Kategori tambahan untuk data UAS','aktif','4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc5da8df86b11f19a4184a938adbc69','Kategori UAS 12','Kategori tambahan untuk data UAS','aktif','4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc5dadef86b11f19a4184a938adbc69','Kategori UAS 13','Kategori tambahan untuk data UAS','aktif','4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc5db2bf86b11f19a4184a938adbc69','Kategori UAS 14','Kategori tambahan untuk data UAS','aktif','4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc5db70f86b11f19a4184a938adbc69','Kategori UAS 15','Kategori tambahan untuk data UAS','aktif','4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05');
/*!40000 ALTER TABLE `kategori` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_status_unit`
--

DROP TABLE IF EXISTS `log_status_unit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_status_unit` (
  `id_log` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_unit` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_lama` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_baru` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu_ubah` datetime NOT NULL,
  PRIMARY KEY (`id_log`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_status_unit`
--

LOCK TABLES `log_status_unit` WRITE;
/*!40000 ALTER TABLE `log_status_unit` DISABLE KEYS */;
INSERT INTO `log_status_unit` VALUES ('0990f0b5f86c11f19a4184a938adbc69','edc70177f86b11f19a4184a938adbc69','tersedia','perawatan','2026-12-15 16:43:52'),('129420b9f86c11f19a4184a938adbc69','77deef562643f1b378204a9642ad1db2','tersedia','disewa','2026-12-15 16:44:07'),('1294ab70f86c11f19a4184a938adbc69','0d4489dc261eaf8f7da8d542726d080e','tersedia','disewa','2026-12-15 16:44:07'),('12957459f86c11f19a4184a938adbc69','77deef562643f1b378204a9642ad1db2','disewa','perawatan','2026-12-15 16:44:07'),('1295f159f86c11f19a4184a938adbc69','0d4489dc261eaf8f7da8d542726d080e','disewa','tersedia','2026-12-15 16:44:07');
/*!40000 ALTER TABLE `log_status_unit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pembatalan`
--

DROP TABLE IF EXISTS `pembatalan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembatalan` (
  `id_pembatalan` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pesanan` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pengguna` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alasan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_pembatalan` enum('diajukan','disetujui','ditolak','selesai') COLLATE utf8mb4_unicode_ci NOT NULL,
  `diajukan_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  `diproses_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id_pembatalan`),
  UNIQUE KEY `id_pesanan` (`id_pesanan`),
  KEY `fk_pembatalan_pengguna` (`id_pengguna`),
  KEY `fk_pembatalan_admin` (`id_admin`),
  CONSTRAINT `fk_pembatalan_admin` FOREIGN KEY (`id_admin`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_pembatalan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_pembatalan_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pembatalan`
--

LOCK TABLES `pembatalan` WRITE;
/*!40000 ALTER TABLE `pembatalan` DISABLE KEYS */;
INSERT INTO `pembatalan` VALUES ('edc951fbf86b11f19a4184a938adbc69','edc9519ff86b11f19a4184a938adbc69','31036a8708cfebfd60c4c7650487147b','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc958fff86b11f19a4184a938adbc69','edc958bef86b11f19a4184a938adbc69','9b9a964ac66769f4781e3de274a4fa51','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc959ecf86b11f19a4184a938adbc69','edc959caf86b11f19a4184a938adbc69','9fe62f35753d581c0dd9c297af7cf2f6','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95a7af86b11f19a4184a938adbc69','edc95a53f86b11f19a4184a938adbc69','edb1311ff0e26b101897daca8aa08b1a','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95b09f86b11f19a4184a938adbc69','edc95ae6f86b11f19a4184a938adbc69','edc4ec78f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95b93f86b11f19a4184a938adbc69','edc95b6df86b11f19a4184a938adbc69','edc4f157f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95c26f86b11f19a4184a938adbc69','edc95bfef86b11f19a4184a938adbc69','edc4f157f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95cbbf86b11f19a4184a938adbc69','edc95c96f86b11f19a4184a938adbc69','edc4f1b7f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95d4ef86b11f19a4184a938adbc69','edc95d24f86b11f19a4184a938adbc69','edc4f1b7f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95de2f86b11f19a4184a938adbc69','edc95dbaf86b11f19a4184a938adbc69','edc4f1e3f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95e72f86b11f19a4184a938adbc69','edc95e49f86b11f19a4184a938adbc69','edc4f209f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95efbf86b11f19a4184a938adbc69','edc95ed7f86b11f19a4184a938adbc69','edc4f22df86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95f7af86b11f19a4184a938adbc69','edc95f59f86b11f19a4184a938adbc69','edc4f24ff86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95ffaf86b11f19a4184a938adbc69','edc95fd5f86b11f19a4184a938adbc69','edc4f271f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc96087f86b11f19a4184a938adbc69','edc96060f86b11f19a4184a938adbc69','efe72e739ae1a97c694b284900bd655d','4401468c6230748fa67796c01c45c9e1','Pembatalan seed UAS sebelum tanggal sewa','disetujui','2026-12-15 16:43:06','2026-12-15 16:43:06');
/*!40000 ALTER TABLE `pembatalan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pembayaran`
--

DROP TABLE IF EXISTS `pembayaran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembayaran` (
  `id_pembayaran` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pesanan` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metode` enum('QRIS','transfer_bank') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nominal` int NOT NULL,
  `bukti_pembayaran` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_pembayaran` enum('menunggu_verifikasi','berhasil','ditolak','kedaluwarsa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu_verifikasi',
  `id_admin` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan_admin` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  `batas_pembayaran` datetime NOT NULL,
  `dibayar_pada` datetime DEFAULT NULL,
  `diperbarui_pada` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pembayaran`),
  KEY `fk_pembayaran_pesanan` (`id_pesanan`),
  KEY `fk_pembayaran_admin` (`id_admin`),
  CONSTRAINT `fk_pembayaran_admin` FOREIGN KEY (`id_admin`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`),
  CONSTRAINT `chk_pembayaran_nominal_positif` CHECK ((`nominal` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pembayaran`
--

LOCK TABLES `pembayaran` WRITE;
/*!40000 ALTER TABLE `pembayaran` DISABLE KEYS */;
INSERT INTO `pembayaran` VALUES ('b733cf1747a906223e3cc17c68ea244f','761786635764aa55ef08fd33117a2d13','QRIS',70000,'uploads/bukti/0f130a37dc512e15fff17d32.jpg','berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-11 09:13:54','2026-12-11 09:27:57','2026-12-11 09:35:40','2026-12-11 09:35:40'),('d46c6c0ebc5dec6d94855974aafd569f','e5d7f30d53e5af473b28a1c13711c973','QRIS',110000,'uploads/bukti/10e4182c7edc8f051037c73c.jpg','berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-04 20:16:13','2026-12-04 20:30:42','2026-12-15 16:07:46','2026-12-15 16:07:46'),('edc8c89bf86b11f19a4184a938adbc69','edc8c83ef86b11f19a4184a938adbc69','QRIS',30000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-06-07 00:00:00','2026-06-06 00:00:00','2026-12-15 16:43:05'),('edc8d80df86b11f19a4184a938adbc69','edc8d7d8f86b11f19a4184a938adbc69','transfer_bank',15000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-08-11 00:00:00','2026-08-10 00:00:00','2026-12-15 16:43:05'),('edc8d915f86b11f19a4184a938adbc69','edc8d906f86b11f19a4184a938adbc69','transfer_bank',60000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-06-02 00:00:00','2026-06-01 00:00:00','2026-12-15 16:43:05'),('edc8d98bf86b11f19a4184a938adbc69','edc8d97df86b11f19a4184a938adbc69','QRIS',30000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-08-06 00:00:00','2026-08-05 00:00:00','2026-12-15 16:43:05'),('edc8d9f2f86b11f19a4184a938adbc69','edc8d9e3f86b11f19a4184a938adbc69','transfer_bank',15000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-08-01 00:00:00','2026-07-31 00:00:00','2026-12-15 16:43:05'),('edc8da5ef86b11f19a4184a938adbc69','edc8da4ff86b11f19a4184a938adbc69','QRIS',45000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-07-27 00:00:00','2026-07-26 00:00:00','2026-12-15 16:43:05'),('edc8dad5f86b11f19a4184a938adbc69','edc8dab3f86b11f19a4184a938adbc69','transfer_bank',21000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-07-22 00:00:00','2026-07-21 00:00:00','2026-12-15 16:43:05'),('edc8dba2f86b11f19a4184a938adbc69','edc8db92f86b11f19a4184a938adbc69','QRIS',75000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-07-17 00:00:00','2026-07-16 00:00:00','2026-12-15 16:43:05'),('edc8dc13f86b11f19a4184a938adbc69','edc8dc05f86b11f19a4184a938adbc69','transfer_bank',105000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-07-12 00:00:00','2026-07-11 00:00:00','2026-12-15 16:43:05'),('edc8dc7cf86b11f19a4184a938adbc69','edc8dc6ef86b11f19a4184a938adbc69','QRIS',15000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-07-07 00:00:00','2026-07-06 00:00:00','2026-12-15 16:43:05'),('edc8dce2f86b11f19a4184a938adbc69','edc8dcd3f86b11f19a4184a938adbc69','transfer_bank',75000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-07-02 00:00:00','2026-07-01 00:00:00','2026-12-15 16:43:05'),('edc8dd41f86b11f19a4184a938adbc69','edc8dd32f86b11f19a4184a938adbc69','QRIS',30000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-06-27 00:00:00','2026-06-26 00:00:00','2026-12-15 16:43:05'),('edc8dda7f86b11f19a4184a938adbc69','edc8dd99f86b11f19a4184a938adbc69','transfer_bank',21000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-06-22 00:00:00','2026-06-21 00:00:00','2026-12-15 16:43:05'),('edc8de0cf86b11f19a4184a938adbc69','edc8ddfef86b11f19a4184a938adbc69','QRIS',21000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-06-17 00:00:00','2026-06-16 00:00:00','2026-12-15 16:43:05'),('edc8de70f86b11f19a4184a938adbc69','edc8de61f86b11f19a4184a938adbc69','transfer_bank',30000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:05','2026-06-12 00:00:00','2026-06-11 00:00:00','2026-12-15 16:43:05'),('edc951e7f86b11f19a4184a938adbc69','edc9519ff86b11f19a4184a938adbc69','transfer_bank',75000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc958ecf86b11f19a4184a938adbc69','edc958bef86b11f19a4184a938adbc69','QRIS',30000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc959e2f86b11f19a4184a938adbc69','edc959caf86b11f19a4184a938adbc69','transfer_bank',21000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95a6ef86b11f19a4184a938adbc69','edc95a53f86b11f19a4184a938adbc69','QRIS',21000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95afef86b11f19a4184a938adbc69','edc95ae6f86b11f19a4184a938adbc69','transfer_bank',30000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95b87f86b11f19a4184a938adbc69','edc95b6df86b11f19a4184a938adbc69','QRIS',30000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95c1af86b11f19a4184a938adbc69','edc95bfef86b11f19a4184a938adbc69','transfer_bank',15000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95cb0f86b11f19a4184a938adbc69','edc95c96f86b11f19a4184a938adbc69','transfer_bank',60000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95d40f86b11f19a4184a938adbc69','edc95d24f86b11f19a4184a938adbc69','QRIS',30000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95dd6f86b11f19a4184a938adbc69','edc95dbaf86b11f19a4184a938adbc69','transfer_bank',15000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95e65f86b11f19a4184a938adbc69','edc95e49f86b11f19a4184a938adbc69','QRIS',45000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95ef1f86b11f19a4184a938adbc69','edc95ed7f86b11f19a4184a938adbc69','transfer_bank',21000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95f6ff86b11f19a4184a938adbc69','edc95f59f86b11f19a4184a938adbc69','QRIS',75000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95feff86b11f19a4184a938adbc69','edc95fd5f86b11f19a4184a938adbc69','transfer_bank',105000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc9607af86b11f19a4184a938adbc69','edc96060f86b11f19a4184a938adbc69','QRIS',15000,NULL,'berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-15 16:43:06','2026-12-15 16:58:06','2026-12-15 16:43:06','2026-12-15 16:43:06'),('f0933a6d94ca5ebc3008bb558ef4ba7a','89f5a3d2822a1130bd30ab642fa04087','QRIS',90000,'uploads/bukti/88aebed4e695ad5541351c8c.jpg','berhasil','4401468c6230748fa67796c01c45c9e1',NULL,'2026-12-11 09:34:51','2026-12-11 09:49:32','2026-12-11 09:35:51','2026-12-11 09:35:51');
/*!40000 ALTER TABLE `pembayaran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengambilan`
--

DROP TABLE IF EXISTS `pengambilan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengambilan` (
  `id_pengambilan` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_alokasi` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `identitas_diperiksa` tinyint(1) NOT NULL,
  `waktu_pengambilan` datetime NOT NULL,
  `kondisi_keluar` enum('baik','rusak','perlu_perawatan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_pengambilan`),
  UNIQUE KEY `id_alokasi` (`id_alokasi`),
  KEY `fk_pengambilan_admin` (`id_admin`),
  CONSTRAINT `fk_pengambilan_admin` FOREIGN KEY (`id_admin`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_pengambilan_alokasi` FOREIGN KEY (`id_alokasi`) REFERENCES `alokasi_unit` (`id_alokasi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengambilan`
--

LOCK TABLES `pengambilan` WRITE;
/*!40000 ALTER TABLE `pengambilan` DISABLE KEYS */;
INSERT INTO `pengambilan` VALUES ('edc8c8b9f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8c8abf86b11f19a4184a938adbc69',1,'2026-06-08 08:00:00','baik',NULL),('edc8d828f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8d819f86b11f19a4184a938adbc69',1,'2026-08-12 08:00:00','baik',NULL),('edc8d921f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8d91bf86b11f19a4184a938adbc69',1,'2026-06-03 08:00:00','baik',NULL),('edc8d998f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8d991f86b11f19a4184a938adbc69',1,'2026-08-07 08:00:00','baik',NULL),('edc8d9fef86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8d9f8f86b11f19a4184a938adbc69',1,'2026-08-02 08:00:00','baik',NULL),('edc8da6af86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8da64f86b11f19a4184a938adbc69',1,'2026-07-28 08:00:00','baik',NULL),('edc8daf7f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dae7f86b11f19a4184a938adbc69',1,'2026-07-23 08:00:00','baik',NULL),('edc8dbaef86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dba8f86b11f19a4184a938adbc69',1,'2026-07-18 08:00:00','baik',NULL),('edc8dc1ff86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dc19f86b11f19a4184a938adbc69',1,'2026-07-13 08:00:00','baik',NULL),('edc8dc88f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dc82f86b11f19a4184a938adbc69',1,'2026-07-08 08:00:00','baik',NULL),('edc8dceef86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dce8f86b11f19a4184a938adbc69',1,'2026-07-03 08:00:00','baik',NULL),('edc8dd4df86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dd47f86b11f19a4184a938adbc69',1,'2026-06-28 08:00:00','baik',NULL),('edc8ddb3f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8ddadf86b11f19a4184a938adbc69',1,'2026-06-23 08:00:00','baik',NULL),('edc8de18f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8de12f86b11f19a4184a938adbc69',1,'2026-06-18 08:00:00','baik',NULL),('edc8de7df86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8de77f86b11f19a4184a938adbc69',1,'2026-06-13 08:00:00','baik',NULL);
/*!40000 ALTER TABLE `pengambilan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengembalian`
--

DROP TABLE IF EXISTS `pengembalian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengembalian` (
  `id_pengembalian` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_admin` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_alokasi` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu_dikembalikan` datetime NOT NULL,
  `kondisi_kembali` enum('baik','rusak','perlu_perawatan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan_kondisi` text COLLATE utf8mb4_unicode_ci,
  `jam_terlambat` int NOT NULL,
  `tarif_per_jam` int NOT NULL,
  `total_denda` int NOT NULL,
  `status_denda` enum('belum_dibayar','dibayar','dibebaskan') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_pengembalian`),
  UNIQUE KEY `id_alokasi` (`id_alokasi`),
  KEY `fk_pengembalian_admin` (`id_admin`),
  CONSTRAINT `fk_pengembalian_admin` FOREIGN KEY (`id_admin`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_pengembalian_alokasi` FOREIGN KEY (`id_alokasi`) REFERENCES `alokasi_unit` (`id_alokasi`),
  CONSTRAINT `chk_pengembalian_jam_terlambat_nonnegatif` CHECK ((`jam_terlambat` >= 0)),
  CONSTRAINT `chk_pengembalian_total_denda_nonnegatif` CHECK ((`total_denda` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengembalian`
--

LOCK TABLES `pengembalian` WRITE;
/*!40000 ALTER TABLE `pengembalian` DISABLE KEYS */;
INSERT INTO `pengembalian` VALUES ('edc8c8c3f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8c8abf86b11f19a4184a938adbc69','2026-06-11 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8d82ff86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8d819f86b11f19a4184a938adbc69','2026-08-15 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8d928f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8d91bf86b11f19a4184a938adbc69','2026-06-06 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8d99ef86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8d991f86b11f19a4184a938adbc69','2026-08-10 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8da04f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8d9f8f86b11f19a4184a938adbc69','2026-08-05 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8da71f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8da64f86b11f19a4184a938adbc69','2026-07-31 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8db05f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dae7f86b11f19a4184a938adbc69','2026-07-26 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8dbb5f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dba8f86b11f19a4184a938adbc69','2026-07-21 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8dc26f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dc19f86b11f19a4184a938adbc69','2026-07-16 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8dc8ef86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dc82f86b11f19a4184a938adbc69','2026-07-11 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8dcf4f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dce8f86b11f19a4184a938adbc69','2026-07-06 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8dd53f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8dd47f86b11f19a4184a938adbc69','2026-07-01 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8ddb9f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8ddadf86b11f19a4184a938adbc69','2026-06-26 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8de1ef86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8de12f86b11f19a4184a938adbc69','2026-06-21 20:00:00','baik',NULL,0,10000,0,'dibebaskan'),('edc8de83f86b11f19a4184a938adbc69','4401468c6230748fa67796c01c45c9e1','edc8de77f86b11f19a4184a938adbc69','2026-06-16 20:00:00','baik',NULL,0,10000,0,'dibebaskan');
/*!40000 ALTER TABLE `pengembalian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengguna`
--

DROP TABLE IF EXISTS `pengguna`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengguna` (
  `id_pengguna` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_telepon` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `peran` enum('penyewa','admin','superadmin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_akun` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `no_telepon` (`no_telepon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengguna`
--

LOCK TABLES `pengguna` WRITE;
/*!40000 ALTER TABLE `pengguna` DISABLE KEYS */;
INSERT INTO `pengguna` VALUES ('31036a8708cfebfd60c4c7650487147b','Safira putri','safiraputri21297@gmail.com','0853563116753','$2y$12$wME/aOSyITkgEnYAqF5iXO.GgnTKwVCTftRL.fUWmuuUnL2GJkiHm','penyewa','aktif','2026-12-11 09:10:45','2026-12-11 09:10:45'),('4401468c6230748fa67796c01c45c9e1','Admin Operasional','admin@ranaya.id','081100000002','$2y$12$5nICx02uLloh.khHXlg3YedkniqydM6i..FTv6QW/pIYFNPCGi2ES','admin','aktif','2026-11-25 11:43:43','2026-11-25 11:43:43'),('9b9a964ac66769f4781e3de274a4fa51','jauza','jauza123@gmail.com','0821752026216','$2y$12$j/r1B8Lth3WMqBhuLVVD1eFQTP.mrwpMetRo4wHJyuJbNiFv89OjO','penyewa','aktif','2026-11-13 20:32:56','2026-11-13 20:32:56'),('9fe62f35753d581c0dd9c297af7cf2f6','arief','arief123@gmail.com','087822983448','$2y$12$Vzt3/f81LAKrfw6hd.YwBuS4JIiHP9MZGkteP9LDCMbBvYsYvNTMO','penyewa','aktif','2026-12-04 20:14:40','2026-12-04 20:14:40'),('af382cf60c670e5b2b57e9fbd054d9f2','Superadmin Ranaya','superadmin@ranaya.id','081100000001','$2y$12$YpllvsuA4RDED0iynJLODughWL2ro9699HgS4eEIfjeXnARixFtMi','superadmin','aktif','2026-11-25 11:43:43','2026-11-25 11:43:43'),('edb1311ff0e26b101897daca8aa08b1a','hadi','hadi123@gmail.com','082175202615','$2y$12$uygT6FDL37LqaxC936aVq.I23.C73V/lWRJ/M/gvRb0UjX1itxQYK','penyewa','aktif','2026-11-13 21:05:40','2026-11-13 21:05:40'),('edc4ec78f86b11f19a4184a938adbc69','Penyewa UAS 01','penyewa.uas.01@ranaya.test','089600000001','$2y$12$zmEq0gvNYb9B63O8ZzskpenxNT1cfjydsyBzNX69Xk7BDqPCu3Th6','penyewa','aktif','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc4f157f86b11f19a4184a938adbc69','Penyewa UAS 02','penyewa.uas.02@ranaya.test','089600000002','$2y$12$zmEq0gvNYb9B63O8ZzskpenxNT1cfjydsyBzNX69Xk7BDqPCu3Th6','penyewa','aktif','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc4f1b7f86b11f19a4184a938adbc69','Penyewa UAS 03','penyewa.uas.03@ranaya.test','089600000003','$2y$12$zmEq0gvNYb9B63O8ZzskpenxNT1cfjydsyBzNX69Xk7BDqPCu3Th6','penyewa','aktif','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc4f1e3f86b11f19a4184a938adbc69','Penyewa UAS 04','penyewa.uas.04@ranaya.test','089600000004','$2y$12$zmEq0gvNYb9B63O8ZzskpenxNT1cfjydsyBzNX69Xk7BDqPCu3Th6','penyewa','aktif','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc4f209f86b11f19a4184a938adbc69','Penyewa UAS 05','penyewa.uas.05@ranaya.test','089600000005','$2y$12$zmEq0gvNYb9B63O8ZzskpenxNT1cfjydsyBzNX69Xk7BDqPCu3Th6','penyewa','aktif','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc4f22df86b11f19a4184a938adbc69','Penyewa UAS 06','penyewa.uas.06@ranaya.test','089600000006','$2y$12$zmEq0gvNYb9B63O8ZzskpenxNT1cfjydsyBzNX69Xk7BDqPCu3Th6','penyewa','aktif','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc4f24ff86b11f19a4184a938adbc69','Penyewa UAS 07','penyewa.uas.07@ranaya.test','089600000007','$2y$12$zmEq0gvNYb9B63O8ZzskpenxNT1cfjydsyBzNX69Xk7BDqPCu3Th6','penyewa','aktif','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc4f271f86b11f19a4184a938adbc69','Penyewa UAS 08','penyewa.uas.08@ranaya.test','089600000008','$2y$12$zmEq0gvNYb9B63O8ZzskpenxNT1cfjydsyBzNX69Xk7BDqPCu3Th6','penyewa','aktif','2026-12-15 16:43:05','2026-12-15 16:43:05'),('efe72e739ae1a97c694b284900bd655d','hadi','iztihadi543@gmail.com','087822983447','$2y$12$XNu8Zaf7YA1uRhCLkN/wWO5oAJvp5qTLdCKBCY.gLDLEyiRt9VCjO','penyewa','aktif','2026-11-13 18:37:31','2026-11-13 18:37:31');
/*!40000 ALTER TABLE `pengguna` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pesanan`
--

DROP TABLE IF EXISTS `pesanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pesanan` (
  `id_pesanan` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_pesanan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pengguna` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `durasi_hari` int NOT NULL,
  `status_pesanan` enum('menunggu_pembayaran','menunggu_persiapan','siap_diambil','sedang_disewa','menunggu_pembatalan','dibatalkan','selesai','kedaluwarsa') COLLATE utf8mb4_unicode_ci NOT NULL,
  `batas_pembayaran` datetime NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pesanan`),
  UNIQUE KEY `kode_pesanan` (`kode_pesanan`),
  KEY `fk_pesanan_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_pesanan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `chk_pesanan_durasi_hari_positif` CHECK ((`durasi_hari` > 0)),
  CONSTRAINT `chk_pesanan_tanggal_valid` CHECK ((`tanggal_selesai` >= `tanggal_mulai`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pesanan`
--

LOCK TABLES `pesanan` WRITE;
/*!40000 ALTER TABLE `pesanan` DISABLE KEYS */;
INSERT INTO `pesanan` VALUES ('761786635764aa55ef08fd33117a2d13','RN-261211-59D1C4','31036a8708cfebfd60c4c7650487147b','2026-12-12','2026-12-14',2,'menunggu_persiapan','2026-12-11 09:27:57',NULL,'2026-12-11 09:12:57','2026-12-11 09:35:40'),('89f5a3d2822a1130bd30ab642fa04087','RN-261211-6B6869','31036a8708cfebfd60c4c7650487147b','2026-12-12','2026-12-14',2,'menunggu_persiapan','2026-12-11 09:49:32',NULL,'2026-12-11 09:34:32','2026-12-11 09:35:51'),('e5d7f30d53e5af473b28a1c13711c973','RN-261204-4C2150','9fe62f35753d581c0dd9c297af7cf2f6','2026-12-05','2026-12-07',2,'menunggu_persiapan','2026-12-04 20:30:42',NULL,'2026-12-04 20:15:42','2026-12-15 16:07:46'),('edc8c83ef86b11f19a4184a938adbc69','UAS-SELESAI-014','31036a8708cfebfd60c4c7650487147b','2026-06-08','2026-06-11',3,'selesai','2026-06-07 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8d7d8f86b11f19a4184a938adbc69','UAS-SELESAI-001','31036a8708cfebfd60c4c7650487147b','2026-08-12','2026-08-15',3,'selesai','2026-08-11 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8d906f86b11f19a4184a938adbc69','UAS-SELESAI-015','9b9a964ac66769f4781e3de274a4fa51','2026-06-03','2026-06-06',3,'selesai','2026-06-02 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8d97df86b11f19a4184a938adbc69','UAS-SELESAI-002','9b9a964ac66769f4781e3de274a4fa51','2026-08-07','2026-08-10',3,'selesai','2026-08-06 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8d9e3f86b11f19a4184a938adbc69','UAS-SELESAI-003','9fe62f35753d581c0dd9c297af7cf2f6','2026-08-02','2026-08-05',3,'selesai','2026-08-01 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8da4ff86b11f19a4184a938adbc69','UAS-SELESAI-004','edb1311ff0e26b101897daca8aa08b1a','2026-07-28','2026-07-31',3,'selesai','2026-07-27 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8dab3f86b11f19a4184a938adbc69','UAS-SELESAI-005','edc4ec78f86b11f19a4184a938adbc69','2026-07-23','2026-07-26',3,'selesai','2026-07-22 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8db92f86b11f19a4184a938adbc69','UAS-SELESAI-006','edc4f157f86b11f19a4184a938adbc69','2026-07-18','2026-07-21',3,'selesai','2026-07-17 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8dc05f86b11f19a4184a938adbc69','UAS-SELESAI-007','edc4f1b7f86b11f19a4184a938adbc69','2026-07-13','2026-07-16',3,'selesai','2026-07-12 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8dc6ef86b11f19a4184a938adbc69','UAS-SELESAI-008','edc4f1e3f86b11f19a4184a938adbc69','2026-07-08','2026-07-11',3,'selesai','2026-07-07 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8dcd3f86b11f19a4184a938adbc69','UAS-SELESAI-009','edc4f209f86b11f19a4184a938adbc69','2026-07-03','2026-07-06',3,'selesai','2026-07-02 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8dd32f86b11f19a4184a938adbc69','UAS-SELESAI-010','edc4f22df86b11f19a4184a938adbc69','2026-06-28','2026-07-01',3,'selesai','2026-06-27 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8dd99f86b11f19a4184a938adbc69','UAS-SELESAI-011','edc4f24ff86b11f19a4184a938adbc69','2026-06-23','2026-06-26',3,'selesai','2026-06-22 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8ddfef86b11f19a4184a938adbc69','UAS-SELESAI-012','edc4f271f86b11f19a4184a938adbc69','2026-06-18','2026-06-21',3,'selesai','2026-06-17 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc8de61f86b11f19a4184a938adbc69','UAS-SELESAI-013','efe72e739ae1a97c694b284900bd655d','2026-06-13','2026-06-16',3,'selesai','2026-06-12 00:00:00','Data seed UAS: sewa selesai dan dikembalikan','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc9519ff86b11f19a4184a938adbc69','UAS-BATAL-009','31036a8708cfebfd60c4c7650487147b','2027-01-22','2027-01-25',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc958bef86b11f19a4184a938adbc69','UAS-BATAL-010','9b9a964ac66769f4781e3de274a4fa51','2027-01-24','2027-01-27',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc959caf86b11f19a4184a938adbc69','UAS-BATAL-011','9fe62f35753d581c0dd9c297af7cf2f6','2027-01-26','2027-01-29',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95a53f86b11f19a4184a938adbc69','UAS-BATAL-012','edb1311ff0e26b101897daca8aa08b1a','2027-01-28','2027-01-31',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95ae6f86b11f19a4184a938adbc69','UAS-BATAL-013','edc4ec78f86b11f19a4184a938adbc69','2027-01-30','2027-02-02',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95b6df86b11f19a4184a938adbc69','UAS-BATAL-014','edc4f157f86b11f19a4184a938adbc69','2027-02-01','2027-02-04',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95bfef86b11f19a4184a938adbc69','UAS-BATAL-001','edc4f157f86b11f19a4184a938adbc69','2027-01-06','2027-01-09',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95c96f86b11f19a4184a938adbc69','UAS-BATAL-015','edc4f1b7f86b11f19a4184a938adbc69','2027-02-03','2027-02-06',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95d24f86b11f19a4184a938adbc69','UAS-BATAL-002','edc4f1b7f86b11f19a4184a938adbc69','2027-01-08','2027-01-11',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95dbaf86b11f19a4184a938adbc69','UAS-BATAL-003','edc4f1e3f86b11f19a4184a938adbc69','2027-01-10','2027-01-13',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95e49f86b11f19a4184a938adbc69','UAS-BATAL-004','edc4f209f86b11f19a4184a938adbc69','2027-01-12','2027-01-15',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95ed7f86b11f19a4184a938adbc69','UAS-BATAL-005','edc4f22df86b11f19a4184a938adbc69','2027-01-14','2027-01-17',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95f59f86b11f19a4184a938adbc69','UAS-BATAL-006','edc4f24ff86b11f19a4184a938adbc69','2027-01-16','2027-01-19',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc95fd5f86b11f19a4184a938adbc69','UAS-BATAL-007','edc4f271f86b11f19a4184a938adbc69','2027-01-18','2027-01-21',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc96060f86b11f19a4184a938adbc69','UAS-BATAL-008','efe72e739ae1a97c694b284900bd655d','2027-01-20','2027-01-23',3,'dibatalkan','2026-12-15 16:58:05','Data seed UAS: pesanan dibatalkan sebelum masa sewa','2026-12-15 16:43:05','2026-12-15 16:43:05');
/*!40000 ALTER TABLE `pesanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `refund`
--

DROP TABLE IF EXISTS `refund`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `refund` (
  `id_refund` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pembatalan` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pembayaran` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nominal_dasar` int NOT NULL,
  `persentase_potongan` int NOT NULL,
  `nominal_potongan` int NOT NULL,
  `nominal_refund` int NOT NULL,
  `id_admin` char(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_refund` enum('menunggu','diproses','berhasil','gagal') COLLATE utf8mb4_unicode_ci NOT NULL,
  `diproses_pada` datetime DEFAULT NULL,
  `dibuat_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_refund`),
  UNIQUE KEY `id_pembatalan` (`id_pembatalan`),
  UNIQUE KEY `id_pembayaran` (`id_pembayaran`),
  KEY `fk_refund_admin` (`id_admin`),
  CONSTRAINT `fk_refund_admin` FOREIGN KEY (`id_admin`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_refund_pembatalan` FOREIGN KEY (`id_pembatalan`) REFERENCES `pembatalan` (`id_pembatalan`),
  CONSTRAINT `fk_refund_pembayaran` FOREIGN KEY (`id_pembayaran`) REFERENCES `pembayaran` (`id_pembayaran`),
  CONSTRAINT `chk_refund_nominal_dasar_nonnegatif` CHECK ((`nominal_dasar` >= 0)),
  CONSTRAINT `chk_refund_nominal_refund_nonnegatif` CHECK ((`nominal_refund` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `refund`
--

LOCK TABLES `refund` WRITE;
/*!40000 ALTER TABLE `refund` DISABLE KEYS */;
INSERT INTO `refund` VALUES ('edc9520ff86b11f19a4184a938adbc69','edc951fbf86b11f19a4184a938adbc69','edc951e7f86b11f19a4184a938adbc69',75000,0,0,75000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc9590ff86b11f19a4184a938adbc69','edc958fff86b11f19a4184a938adbc69','edc958ecf86b11f19a4184a938adbc69',30000,0,0,30000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc959f6f86b11f19a4184a938adbc69','edc959ecf86b11f19a4184a938adbc69','edc959e2f86b11f19a4184a938adbc69',21000,0,0,21000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95a85f86b11f19a4184a938adbc69','edc95a7af86b11f19a4184a938adbc69','edc95a6ef86b11f19a4184a938adbc69',21000,0,0,21000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95b14f86b11f19a4184a938adbc69','edc95b09f86b11f19a4184a938adbc69','edc95afef86b11f19a4184a938adbc69',30000,0,0,30000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95b9ff86b11f19a4184a938adbc69','edc95b93f86b11f19a4184a938adbc69','edc95b87f86b11f19a4184a938adbc69',30000,0,0,30000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95c31f86b11f19a4184a938adbc69','edc95c26f86b11f19a4184a938adbc69','edc95c1af86b11f19a4184a938adbc69',15000,0,0,15000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95cc7f86b11f19a4184a938adbc69','edc95cbbf86b11f19a4184a938adbc69','edc95cb0f86b11f19a4184a938adbc69',60000,0,0,60000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95d5bf86b11f19a4184a938adbc69','edc95d4ef86b11f19a4184a938adbc69','edc95d40f86b11f19a4184a938adbc69',30000,0,0,30000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95deff86b11f19a4184a938adbc69','edc95de2f86b11f19a4184a938adbc69','edc95dd6f86b11f19a4184a938adbc69',15000,0,0,15000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95e7ff86b11f19a4184a938adbc69','edc95e72f86b11f19a4184a938adbc69','edc95e65f86b11f19a4184a938adbc69',45000,0,0,45000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95f06f86b11f19a4184a938adbc69','edc95efbf86b11f19a4184a938adbc69','edc95ef1f86b11f19a4184a938adbc69',21000,0,0,21000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc95f85f86b11f19a4184a938adbc69','edc95f7af86b11f19a4184a938adbc69','edc95f6ff86b11f19a4184a938adbc69',75000,0,0,75000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc96005f86b11f19a4184a938adbc69','edc95ffaf86b11f19a4184a938adbc69','edc95feff86b11f19a4184a938adbc69',105000,0,0,105000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06'),('edc96093f86b11f19a4184a938adbc69','edc96087f86b11f19a4184a938adbc69','edc9607af86b11f19a4184a938adbc69',15000,0,0,15000,'4401468c6230748fa67796c01c45c9e1','berhasil','2026-12-15 16:43:06','2026-12-15 16:43:06');
/*!40000 ALTER TABLE `refund` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `unit_barang`
--

DROP TABLE IF EXISTS `unit_barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `unit_barang` (
  `id_unit` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_barang` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_unit` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kondisi` enum('baik','rusak','perlu_perawatan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_unit` enum('tersedia','disewa','perawatan','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan_kondisi` text COLLATE utf8mb4_unicode_ci,
  `dibuat_oleh` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `diperbarui_oleh` char(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_unit`),
  UNIQUE KEY `kode_unit` (`kode_unit`),
  KEY `fk_unit_barang` (`id_barang`),
  KEY `fk_unit_dibuat` (`dibuat_oleh`),
  KEY `fk_unit_diperbarui` (`diperbarui_oleh`),
  CONSTRAINT `fk_unit_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`),
  CONSTRAINT `fk_unit_dibuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `fk_unit_diperbarui` FOREIGN KEY (`diperbarui_oleh`) REFERENCES `pengguna` (`id_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `unit_barang`
--

LOCK TABLES `unit_barang` WRITE;
/*!40000 ALTER TABLE `unit_barang` DISABLE KEYS */;
INSERT INTO `unit_barang` VALUES ('3629f5aeab8e9c046523228ca4aaf1b9','841a0cb8944d4471b5732e672887d354','MTG-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('4a1230f8d297fc9ae147c56e50191282','cd1831658c485a7d1146898bb8536d59','FLY-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('5b39323d6ccedf9060712d46a3df46d4','e35ef0b2c6e2e26fad7189166dc13a7e','TPK-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('5e0fce5fbfc5ad7d4d5e48d8d0564627','21bc18e5cc48d164ac48094707020bd5','LNT-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('67a0424f7bb6b84d934533fbee1b3b0d','d7e68b78a9df7a922622d89b3bf79b0a','MTF-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('7c6a5f8f3e3a9493fcf6bd2a8d32dbc1','42e864b9aa8633b82f31c6bc374f554a','KMP-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('903a6cf79a98876aa423aa2adf41920f','718561b4648285fe0f0c06f4ca73b5bf','KAS-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('a6247a404a48ff9d453804457616a513','e9c3880f86f2e4b9ccec591689cd7c88','SBG-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('bde1db128b3edad0e768525c8bb10f4d','f892d49b7e8adc3f6c555913b5e6c78b','CAR-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('c9d3057ba8633b0ff53d5ea4a0935bb0','721fc19505d695341dd4fe85eb97293e','TND-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('d6c598f0dd19ddd5661f4c878c7006e5','3f3675d5f20dbd8f21377ee090c538fd','HDP-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('e52a3e1e0aff172d89fe573de004bd49','312cf242d6d62286a2a2e2ec7616b680','KRS-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24'),('edc6f87af86b11f19a4184a938adbc69','21bc18e5cc48d164ac48094707020bd5','UAS-0001','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc6fce0f86b11f19a4184a938adbc69','312cf242d6d62286a2a2e2ec7616b680','UAS-0002','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc6fda3f86b11f19a4184a938adbc69','3f3675d5f20dbd8f21377ee090c538fd','UAS-0003','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc6fe02f86b11f19a4184a938adbc69','42e864b9aa8633b82f31c6bc374f554a','UAS-0004','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc6fe54f86b11f19a4184a938adbc69','6ccfdb4586b8d54593e6c556f5592621','UAS-0005','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc6fe9ff86b11f19a4184a938adbc69','718561b4648285fe0f0c06f4ca73b5bf','UAS-0006','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc6fef0f86b11f19a4184a938adbc69','721fc19505d695341dd4fe85eb97293e','UAS-0007','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc6ff37f86b11f19a4184a938adbc69','841a0cb8944d4471b5732e672887d354','UAS-0008','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc6ff7ff86b11f19a4184a938adbc69','ca26c26dc0ce0cf5ee2ecb8b0218eb11','UAS-0009','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc6ffc8f86b11f19a4184a938adbc69','cd1831658c485a7d1146898bb8536d59','UAS-0010','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc70010f86b11f19a4184a938adbc69','ce5a5e89a2041ca2e2b62c6321550277','UAS-0011','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc70058f86b11f19a4184a938adbc69','d7e68b78a9df7a922622d89b3bf79b0a','UAS-0012','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc700a1f86b11f19a4184a938adbc69','e35ef0b2c6e2e26fad7189166dc13a7e','UAS-0013','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc700e9f86b11f19a4184a938adbc69','e9c3880f86f2e4b9ccec591689cd7c88','UAS-0014','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc70131f86b11f19a4184a938adbc69','f892d49b7e8adc3f6c555913b5e6c78b','UAS-0015','baik','tersedia',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:05'),('edc70177f86b11f19a4184a938adbc69','21bc18e5cc48d164ac48094707020bd5','UAS-0016','baik','perawatan',NULL,'4401468c6230748fa67796c01c45c9e1','4401468c6230748fa67796c01c45c9e1','2026-12-15 16:43:05','2026-12-15 16:43:52'),('f94c84cc40acb05095f9361fc7342ae4','ca26c26dc0ce0cf5ee2ecb8b0218eb11','SPT-0001','baik','tersedia','Kondisi awal belum diperiksa secara fisik.','af382cf60c670e5b2b57e9fbd054d9f2','af382cf60c670e5b2b57e9fbd054d9f2','2026-12-04 20:08:24','2026-12-04 20:08:24');
/*!40000 ALTER TABLE `unit_barang` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_unit_barang_audit_status` AFTER UPDATE ON `unit_barang` FOR EACH ROW BEGIN
    IF NOT (OLD.status_unit <=> NEW.status_unit) THEN
        INSERT INTO log_status_unit
            (id_log, id_unit, status_lama, status_baru, waktu_ubah)
        VALUES
            (REPLACE(UUID(), '-', ''), OLD.id_unit, OLD.status_unit, NEW.status_unit, NOW());
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Temporary view structure for view `v_ketersediaan_unit`
--

DROP TABLE IF EXISTS `v_ketersediaan_unit`;
/*!50001 DROP VIEW IF EXISTS `v_ketersediaan_unit`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_ketersediaan_unit` AS SELECT 
 1 AS `id_unit`,
 1 AS `kode_unit`,
 1 AS `nama_barang`,
 1 AS `nama_kategori`,
 1 AS `kondisi`,
 1 AS `status_unit`,
 1 AS `ketersediaan`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_ringkasan_pesanan`
--

DROP TABLE IF EXISTS `v_ringkasan_pesanan`;
/*!50001 DROP VIEW IF EXISTS `v_ringkasan_pesanan`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_ringkasan_pesanan` AS SELECT 
 1 AS `id_pesanan`,
 1 AS `kode_pesanan`,
 1 AS `nama_penyewa`,
 1 AS `tanggal_mulai`,
 1 AS `tanggal_selesai`,
 1 AS `durasi_hari`,
 1 AS `status_pesanan`,
 1 AS `nama_barang`,
 1 AS `jumlah`,
 1 AS `harga_harian`,
 1 AS `subtotal`*/;
SET character_set_client = @saved_cs_client;

--
-- Dumping routines for database 'ranaya_outdoor'
--

--
-- Final view structure for view `v_ketersediaan_unit`
--

/*!50001 DROP VIEW IF EXISTS `v_ketersediaan_unit`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = cp850 */;
/*!50001 SET character_set_results     = cp850 */;
/*!50001 SET collation_connection      = cp850_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_ketersediaan_unit` AS select `ub`.`id_unit` AS `id_unit`,`ub`.`kode_unit` AS `kode_unit`,`b`.`nama_barang` AS `nama_barang`,`k`.`nama_kategori` AS `nama_kategori`,`ub`.`kondisi` AS `kondisi`,`ub`.`status_unit` AS `status_unit`,(case when ((`ub`.`status_unit` = 'tersedia') and (`au`.`id_alokasi` is null)) then 'tersedia' else 'tidak tersedia' end) AS `ketersediaan` from (((`unit_barang` `ub` join `barang` `b` on((`b`.`id_barang` = `ub`.`id_barang`))) join `kategori` `k` on((`k`.`id_kategori` = `b`.`id_kategori`))) left join `alokasi_unit` `au` on(((`au`.`id_unit` = `ub`.`id_unit`) and (`au`.`status_alokasi` in ('ditahan','aktif'))))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_ringkasan_pesanan`
--

/*!50001 DROP VIEW IF EXISTS `v_ringkasan_pesanan`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = cp850 */;
/*!50001 SET character_set_results     = cp850 */;
/*!50001 SET collation_connection      = cp850_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_ringkasan_pesanan` AS select `p`.`id_pesanan` AS `id_pesanan`,`p`.`kode_pesanan` AS `kode_pesanan`,`u`.`nama` AS `nama_penyewa`,`p`.`tanggal_mulai` AS `tanggal_mulai`,`p`.`tanggal_selesai` AS `tanggal_selesai`,`p`.`durasi_hari` AS `durasi_hari`,`p`.`status_pesanan` AS `status_pesanan`,`b`.`nama_barang` AS `nama_barang`,`d`.`jumlah` AS `jumlah`,`d`.`harga_harian` AS `harga_harian`,`d`.`subtotal` AS `subtotal` from (((`pesanan` `p` join `pengguna` `u` on((`u`.`id_pengguna` = `p`.`id_pengguna`))) join `detail_pesanan` `d` on((`d`.`id_pesanan` = `p`.`id_pesanan`))) join `barang` `b` on((`b`.`id_barang` = `d`.`id_barang`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-15 16:44:16
