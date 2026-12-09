-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: si_career
-- ------------------------------------------------------
-- Server version	8.4.3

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
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `organizational_unit_id` bigint unsigned DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_name_unique` (`name`),
  UNIQUE KEY `departments_code_unique` (`code`),
  KEY `departments_organizational_unit_id_foreign` (`organizational_unit_id`),
  CONSTRAINT `departments_organizational_unit_id_foreign` FOREIGN KEY (`organizational_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,1,'Jurusan occaecati dolore','JESR','2026-12-06 21:04:00','2026-12-06 21:04:00'),(2,1,'Jurusan soluta sunt','JQIY','2026-12-06 21:04:00','2026-12-06 21:04:00'),(3,2,'Jurusan recusandae autem','JZAF','2026-12-06 21:04:00','2026-12-06 21:04:00'),(4,2,'Jurusan aut deleniti','JZWW','2026-12-06 21:04:00','2026-12-06 21:04:00'),(5,3,'Jurusan ipsam modi','JNIN','2026-12-06 21:04:00','2026-12-06 21:04:00'),(6,3,'Jurusan voluptatum voluptatem','JZHV','2026-12-06 21:04:00','2026-12-06 21:04:00'),(7,4,'Jurusan ipsum fuga','JQRF','2026-12-06 21:17:42','2026-12-06 21:17:42'),(8,4,'Jurusan non dolor','JBLG','2026-12-06 21:17:42','2026-12-06 21:17:42'),(9,5,'Jurusan consequatur doloremque','JHUY','2026-12-06 21:17:42','2026-12-06 21:17:42'),(10,5,'Jurusan ut esse','JWEQ','2026-12-06 21:17:42','2026-12-06 21:17:42'),(11,6,'Jurusan in facilis','JXDF','2026-12-06 21:17:42','2026-12-06 21:17:42'),(12,6,'Jurusan incidunt at','JRXS','2026-12-06 21:17:42','2026-12-06 21:17:42');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_change_flags`
--

DROP TABLE IF EXISTS `employee_change_flags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_change_flags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint unsigned NOT NULL,
  `import_batch_id` bigint unsigned NOT NULL,
  `field_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_value` text COLLATE utf8mb4_unicode_ci,
  `new_value` text COLLATE utf8mb4_unicode_ci,
  `affects_calculation` tinyint(1) NOT NULL DEFAULT '1',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `resolved_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `change_flags_batch_employee_field_unique` (`import_batch_id`,`employee_id`,`field_name`),
  KEY `employee_change_flags_employee_id_status_index` (`employee_id`,`status`),
  CONSTRAINT `employee_change_flags_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `employee_change_flags_import_batch_id_foreign` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_change_flags`
--

LOCK TABLES `employee_change_flags` WRITE;
/*!40000 ALTER TABLE `employee_change_flags` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_change_flags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_rank_histories`
--

DROP TABLE IF EXISTS `employee_rank_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_rank_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint unsigned NOT NULL,
  `rank_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `grade` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `effective_tmt` date NOT NULL,
  `promotion_record_id` bigint unsigned DEFAULT NULL,
  `origin` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'awal',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_rank_histories_employee_id_effective_tmt_index` (`employee_id`,`effective_tmt`),
  CONSTRAINT `employee_rank_histories_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_rank_histories`
--

LOCK TABLES `employee_rank_histories` WRITE;
/*!40000 ALTER TABLE `employee_rank_histories` DISABLE KEYS */;
INSERT INTO `employee_rank_histories` VALUES (1,1,'Penata Muda','III/a','2013-07-02',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(2,2,'Penata Muda','III/a','2005-08-15',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(3,3,'Penata Muda','III/a','2019-06-20',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(4,4,'Penata Muda','III/a','2016-07-23',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(5,5,'Penata Muda','III/a','2012-05-09',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(6,6,'Penata Muda','III/a','2021-12-01',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(7,7,'Penata Muda','III/a','2017-01-13',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(8,8,'Penata Muda','III/a','2007-12-02',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(9,9,'Penata Muda','III/a','2010-01-14',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(10,10,'Penata Muda','III/a','2022-04-08',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(11,11,'Penata Muda','III/a','2010-07-19',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(12,12,'Penata Muda','III/a','2013-03-28',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(13,13,'Penata Muda','III/a','2007-05-29',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(14,14,'Penata Muda','III/a','2009-07-19',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(15,15,'Penata Muda','III/a','2013-03-28',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(16,16,'Penata Muda','III/a','2007-07-14',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(17,17,'Penata Muda','III/a','2021-03-04',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(18,18,'Penata Muda','III/a','2011-09-09',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(19,19,'Penata Muda','III/a','2005-01-24',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(20,20,'Penata Muda','III/a','2019-04-29',NULL,'awal','2026-12-06 21:04:00','2026-12-06 21:04:00'),(21,21,'Penata Muda','III/a','2010-04-26',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(22,22,'Penata Muda','III/a','2018-10-28',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(23,23,'Penata Muda','III/a','2018-08-19',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(24,24,'Penata Muda','III/a','2011-11-04',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(25,25,'Penata Muda','III/a','2019-06-18',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(26,26,'Penata Muda','III/a','2012-01-20',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(27,27,'Penata Muda','III/a','2015-03-05',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(28,28,'Penata Muda','III/a','2008-03-13',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(29,29,'Penata Muda','III/a','2020-02-29',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(30,30,'Penata Muda','III/a','2011-11-02',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(31,31,'Penata Muda','III/a','2020-05-20',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(32,32,'Penata Muda','III/a','2014-02-27',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(33,33,'Penata Muda','III/a','2008-02-19',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(34,34,'Penata Muda','III/a','2022-08-31',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(35,35,'Penata Muda','III/a','2014-08-17',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(36,36,'Penata Muda','III/a','2014-08-02',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(37,37,'Penata Muda','III/a','2014-12-17',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(38,38,'Penata Muda','III/a','2006-12-23',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(39,39,'Penata Muda','III/a','2006-02-04',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42'),(40,40,'Penata Muda','III/a','2011-05-30',NULL,'awal','2026-12-06 21:17:42','2026-12-06 21:17:42');
/*!40000 ALTER TABLE `employee_rank_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employees` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nip` char(18) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `birth_place` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `cpns_tmt` date DEFAULT NULL,
  `pns_tmt` date DEFAULT NULL,
  `rank_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `grade` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rank_tmt` date DEFAULT NULL,
  `service_years` tinyint unsigned DEFAULT NULL,
  `service_months` tinyint unsigned DEFAULT NULL,
  `organizational_unit_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `position_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `position_level` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employment_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `retirement_date` date DEFAULT NULL,
  `source` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `last_import_batch_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employees_nip_unique` (`nip`),
  KEY `employees_organizational_unit_id_foreign` (`organizational_unit_id`),
  KEY `employees_department_id_foreign` (`department_id`),
  KEY `employees_full_name_index` (`full_name`),
  KEY `employees_pns_tmt_index` (`pns_tmt`),
  KEY `employees_grade_index` (`grade`),
  KEY `employees_employment_status_index` (`employment_status`),
  KEY `employees_last_import_batch_id_foreign` (`last_import_batch_id`),
  CONSTRAINT `employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_last_import_batch_id_foreign` FOREIGN KEY (`last_import_batch_id`) REFERENCES `import_batches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_organizational_unit_id_foreign` FOREIGN KEY (`organizational_unit_id`) REFERENCES `organizational_units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES (1,'204434588959776693','Ms. Lacy Lowe Sr.','Moenton','1980-11-20','2012-07-02','2013-07-02','Penata Muda','III/a','2013-07-02',NULL,NULL,1,2,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(2,'286336685625852980','Duane Monahan','West Wilburnhaven','1989-10-02','2004-08-15','2005-08-15','Penata Muda','III/a','2005-08-15',NULL,NULL,3,5,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(3,'336979563670371886','Kamryn Koss Sr.','New Mohammadland','1990-07-07','2018-06-20','2019-06-20','Penata Muda','III/a','2019-06-20',NULL,NULL,1,2,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(4,'870932246451421469','Miss Jeanie Kulas','Troyberg','1982-01-22','2015-07-23','2016-07-23','Penata Muda','III/a','2016-07-23',NULL,NULL,2,4,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(5,'451103505619978149','Darwin Stoltenberg','Dareville','1995-04-22','2011-05-09','2012-05-09','Penata Muda','III/a','2012-05-09',NULL,NULL,2,4,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(6,'697880435788483946','Allie Lang','Lake Sunny','1976-05-02','2020-12-01','2021-12-01','Penata Muda','III/a','2021-12-01',NULL,NULL,1,2,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(7,'414150740137377054','Kamille Ferry','Blandaport','1985-12-24','2016-01-13','2017-01-13','Penata Muda','III/a','2017-01-13',NULL,NULL,3,5,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(8,'424045543774087178','Jovani Sipes DDS','North Hettieside','1968-11-20','2006-12-02','2007-12-02','Penata Muda','III/a','2007-12-02',NULL,NULL,3,5,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(9,'357902539889784940','Adrianna Goyette','Karlishire','1989-07-19','2009-01-14','2010-01-14','Penata Muda','III/a','2010-01-14',NULL,NULL,2,3,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(10,'473409330089083884','Sanford Connelly','New Imelda','1986-12-03','2021-04-08','2022-04-08','Penata Muda','III/a','2022-04-08',NULL,NULL,3,5,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(11,'614264297356572311','Rosalind Jenkins','Beatriceport','1974-01-01','2009-07-19','2010-07-19','Penata Muda','III/a','2010-07-19',NULL,NULL,3,5,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(12,'253337261795904470','Dr. Kristofer Mante','Ameliaborough','1987-05-26','2012-03-28','2013-03-28','Penata Muda','III/a','2013-03-28',NULL,NULL,3,5,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(13,'339506589048475855','Raleigh Bailey','Lake Marcport','1985-12-04','2006-05-29','2007-05-29','Penata Muda','III/a','2007-05-29',NULL,NULL,1,1,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(14,'614856037096325914','Margaret Schultz','Kundeberg','1979-11-24','2008-07-19','2009-07-19','Penata Muda','III/a','2009-07-19',NULL,NULL,2,4,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(15,'270883136774462136','Elliot Runolfsdottir','Hipolitoshire','1974-01-16','2012-03-28','2013-03-28','Penata Muda','III/a','2013-03-28',NULL,NULL,2,4,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(16,'174224504540397392','Leonardo Lueilwitz','Lake Marjorieshire','1967-02-01','2006-07-14','2007-07-14','Penata Muda','III/a','2007-07-14',NULL,NULL,2,3,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(17,'478286212979259193','Jaydon Jenkins','South Jordystad','1986-03-12','2020-03-04','2021-03-04','Penata Muda','III/a','2021-03-04',NULL,NULL,1,2,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(18,'070046391988326142','Dr. Elvis Windler','South Marisa','1982-07-14','2010-09-09','2011-09-09','Penata Muda','III/a','2011-09-09',NULL,NULL,1,2,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(19,'310604080038826659','Flossie Fay','Lake Frankie','1997-03-11','2004-01-24','2005-01-24','Penata Muda','III/a','2005-01-24',NULL,NULL,3,5,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(20,'231851869305575415','Gracie Fisher','Jacquelynhaven','1972-05-05','2018-04-29','2019-04-29','Penata Muda','III/a','2019-04-29',NULL,NULL,2,4,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:04:00','2026-12-06 21:04:00'),(21,'143667468405332496','Mr. Clinton Kohler','Mantetown','1992-03-01','2009-04-26','2010-04-26','Penata Muda','III/a','2010-04-26',NULL,NULL,4,8,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(22,'665028882860517832','Jeff Von','Stammton','1995-01-27','2017-10-28','2018-10-28','Penata Muda','III/a','2018-10-28',NULL,NULL,5,9,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(23,'871104989309214510','Eliane Mann Sr.','Lake Jaleelshire','1969-02-24','2017-08-19','2018-08-19','Penata Muda','III/a','2018-08-19',NULL,NULL,6,12,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(24,'070861701954612004','Connie Strosin','Omaside','1967-06-23','2010-11-04','2011-11-04','Penata Muda','III/a','2011-11-04',NULL,NULL,5,10,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(25,'835229258800996875','Prudence Stracke','West Laronmouth','1978-02-11','2018-06-18','2019-06-18','Penata Muda','III/a','2019-06-18',NULL,NULL,5,9,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(26,'295537597916604007','Francesco Sipes','Joview','1982-08-10','2011-01-20','2012-01-20','Penata Muda','III/a','2012-01-20',NULL,NULL,4,7,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(27,'655084124502556184','Bill Koelpin','Mateoshire','1988-06-17','2014-03-05','2015-03-05','Penata Muda','III/a','2015-03-05',NULL,NULL,5,10,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(28,'756846876505131815','Dr. Garfield Rosenbaum V','South Harrytown','1966-10-14','2007-03-13','2008-03-13','Penata Muda','III/a','2008-03-13',NULL,NULL,4,7,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(29,'616918140739713221','Mr. Glen Shields','Hintzville','1984-06-02','2019-03-01','2020-02-29','Penata Muda','III/a','2020-02-29',NULL,NULL,6,11,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(30,'452039681769474263','Prof. Tressa Yundt II','North Lesly','1971-06-02','2010-11-02','2011-11-02','Penata Muda','III/a','2011-11-02',NULL,NULL,4,7,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(31,'686095286434934920','Imelda Hirthe','North Kareem','1971-09-14','2019-05-20','2020-05-20','Penata Muda','III/a','2020-05-20',NULL,NULL,5,9,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(32,'151489376590772076','Ramona Kuhn','North Lucious','1983-04-06','2013-02-27','2014-02-27','Penata Muda','III/a','2014-02-27',NULL,NULL,6,11,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(33,'020204929684753626','Shania Mayer','Tateberg','1974-07-09','2007-02-19','2008-02-19','Penata Muda','III/a','2008-02-19',NULL,NULL,5,10,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(34,'788720831074576934','Dr. Antonietta Bednar','Beahanborough','1998-05-10','2021-08-31','2022-08-31','Penata Muda','III/a','2022-08-31',NULL,NULL,6,12,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(35,'593928345769509424','Clarissa Schulist','New Rockyton','1987-09-05','2013-08-17','2014-08-17','Penata Muda','III/a','2014-08-17',NULL,NULL,4,7,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(36,'442334958369739156','Desiree Goodwin','Drewhaven','1996-10-23','2013-08-02','2014-08-02','Penata Muda','III/a','2014-08-02',NULL,NULL,6,11,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(37,'637124704166683824','Mr. King Ondricka DDS','Lake Liamville','1972-09-08','2013-12-17','2014-12-17','Penata Muda','III/a','2014-12-17',NULL,NULL,5,10,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(38,'265800416003843486','Dr. Ethan Weimann DDS','Hermanfurt','1981-10-27','2005-12-23','2006-12-23','Penata Muda','III/a','2006-12-23',NULL,NULL,5,10,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(39,'716786511811299483','Prof. Mose Jacobs IV','East Karlie','1978-02-12','2005-02-04','2006-02-04','Penata Muda','III/a','2006-02-04',NULL,NULL,6,12,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42'),(40,'569705516924119012','Ciara Gulgowski','Lake Saul','1975-09-10','2010-05-30','2011-05-30','Penata Muda','III/a','2011-05-30',NULL,NULL,5,10,'Dosen','Asisten Ahli','aktif',NULL,'manual',NULL,'2026-12-06 21:17:42','2026-12-06 21:17:42');
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `import_batches`
--

DROP TABLE IF EXISTS `import_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `import_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `header_row` smallint unsigned NOT NULL DEFAULT '1',
  `column_mapping` json DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'preview',
  `total_rows` int unsigned NOT NULL DEFAULT '0',
  `new_rows` int unsigned NOT NULL DEFAULT '0',
  `changed_rows` int unsigned NOT NULL DEFAULT '0',
  `unchanged_rows` int unsigned NOT NULL DEFAULT '0',
  `error_rows` int unsigned NOT NULL DEFAULT '0',
  `summary` json DEFAULT NULL,
  `synced_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `import_batches_file_hash_index` (`file_hash`),
  KEY `import_batches_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `import_batches`
--

LOCK TABLES `import_batches` WRITE;
/*!40000 ALTER TABLE `import_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `import_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `import_staging_rows`
--

DROP TABLE IF EXISTS `import_staging_rows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `import_staging_rows` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `import_batch_id` bigint unsigned NOT NULL,
  `row_number` int unsigned NOT NULL,
  `raw_data` json NOT NULL,
  `normalized_data` json DEFAULT NULL,
  `nip` char(18) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employee_id` bigint unsigned DEFAULT NULL,
  `result` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum',
  `errors` json DEFAULT NULL,
  `changes` json DEFAULT NULL,
  `warnings` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `import_staging_rows_import_batch_id_row_number_unique` (`import_batch_id`,`row_number`),
  KEY `import_staging_rows_employee_id_foreign` (`employee_id`),
  KEY `import_staging_rows_nip_index` (`nip`),
  KEY `import_staging_rows_import_batch_id_result_index` (`import_batch_id`,`result`),
  CONSTRAINT `import_staging_rows_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `import_staging_rows_import_batch_id_foreign` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `import_staging_rows`
--

LOCK TABLES `import_staging_rows` WRITE;
/*!40000 ALTER TABLE `import_staging_rows` DISABLE KEYS */;
/*!40000 ALTER TABLE `import_staging_rows` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_07_035438_create_organizational_units_table',2),(5,'2026_12_07_035439_create_departments_table',2),(6,'2026_12_07_035440_create_employees_table',2),(7,'2026_12_07_035441_create_employee_rank_histories_table',2),(8,'2026_12_07_071014_create_import_batches_table',3),(9,'2026_12_07_071015_create_import_staging_rows_table',3),(10,'2026_12_08_004244_add_validation_columns_to_import_staging_rows_table',4),(11,'2026_12_08_081219_create_employee_change_flags_table',5),(12,'2026_12_08_081224_add_summary_to_import_batches_table',5);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `organizational_units`
--

DROP TABLE IF EXISTS `organizational_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `organizational_units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `organizational_units_name_unique` (`name`),
  UNIQUE KEY `organizational_units_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `organizational_units`
--

LOCK TABLES `organizational_units` WRITE;
/*!40000 ALTER TABLE `organizational_units` DISABLE KEYS */;
INSERT INTO `organizational_units` VALUES (1,'Unit animi libero','UXPE','2026-12-06 21:04:00','2026-12-06 21:04:00'),(2,'Unit assumenda quae','UWLW','2026-12-06 21:04:00','2026-12-06 21:04:00'),(3,'Unit cum omnis','UILK','2026-12-06 21:04:00','2026-12-06 21:04:00'),(4,'Unit vero iure','UYON','2026-12-06 21:17:42','2026-12-06 21:17:42'),(5,'Unit occaecati cupiditate','UNYE','2026-12-06 21:17:42','2026-12-06 21:17:42'),(6,'Unit vel similique','UYGQ','2026-12-06 21:17:42','2026-12-06 21:17:42');
/*!40000 ALTER TABLE `organizational_units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('bBHf4rh47KGDykY4QGOthluQcyITqIvU3PQMj2ko',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','eyJfdG9rZW4iOiJpSTE2aDd4UGZpTzRvR2NUeHBDck5meUZZVkJ5ZU1JM2tRS0pPaXV2IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL3BlZ2F3YWkifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9wZWdhd2FpIiwicm91dGUiOiJlbXBsb3llZXMuaW5kZXgifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1796630459),('FVOZWsDJa9nDJTmzlFtB2UrY5jDJNS2zr9rRblnj',3,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','eyJfdG9rZW4iOiIyWlpNT0F2bGpkVVBMc3hZOTRwMmFwdzRONDVzTTI2aEkzQ0tOeXI4IiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9pbXBvci1wZWdhd2FpIiwicm91dGUiOiJpbXBvcnRzLmluZGV4In0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjMsInBhc3N3b3JkX2hhc2hfd2ViIjoiNzFhNTJjN2NlYjhiNGUzY2FiMjY0ZjEwYTQzNjk3YWU4YTEwMGZlNTZlNjhiODQ2NWZmNTQxYzE4ZmQ0M2RmZSJ9',1796697349),('ku6P02H4xEEHDujxCA95GamCeOoyXtoOV9Wdi6Ri',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','eyJfdG9rZW4iOiJKNktReHlycDlzSXFNZ1A5M2ZUdEV4ZVI0TUVIVzZmeW5oQXBaQm9TIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9fQ==',1796632020),('lfPCEKQz1q2mM68D7C8rUgnF5dbdjbDEXMsSRwx3',3,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','eyJfdG9rZW4iOiIwOHJoRFNpVTlzUUFuYUV6NHRQTkU1MFJPUFdZQnB6TFZtQWRJZGN1IiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9wZWdhd2FpIiwicm91dGUiOiJlbXBsb3llZXMuaW5kZXgifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MywicGFzc3dvcmRfaGFzaF93ZWIiOiI3MWE1MmM3Y2ViOGI0ZTNjYWIyNjRmMTBhNDM2OTdhZThhMTAwZmU1NmU2OGI4NDY1ZmY1NDFjMThmZDQzZGZlIn0=',1796618656),('uD0yDSyKevBiDe56Cl29zYJGclG8Yrr4lu0fEuJU',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','eyJfdG9rZW4iOiJhZ2ZBbmlqdEpIdUxsNjNtbVJXWENLVUhQT3UyVEdLZmNjSEhPT2Y2IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1796630460);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Test User','test@example.com','2026-12-06 19:59:31','$2y$12$wnkqEKvWSuR9apMD29kgkeJf4xTBTXjcdvpJMgyuD1re.2qj6lDPG','dWuobBMI1x','2026-12-06 19:59:31','2026-12-06 20:18:58'),(3,'Administrator','politaniarifaji@gmail.com',NULL,'$2y$12$XjrItdm6QlUBGgteCqLlF.1xg9uNUi4n8FS.gVhZEu7oFHKNPpgzG',NULL,'2026-12-07 03:32:30','2026-12-06 20:33:28');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-09  8:39:31
