
--
-- Host: localhost    Database: smart_healthcare
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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

--
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appointments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `consultation_type` varchar(50) DEFAULT 'In-Clinic',
  `payment_mode` varchar(50) DEFAULT 'Pay at Clinic',
  `payment_status` varchar(50) DEFAULT 'Pending',
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  KEY `doctor_id` (`doctor_id`),
  CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointments`
--

LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
INSERT INTO `appointments` VALUES (1,1,1,'2026-09-30','10:00:00','Quarterly wellness review & seasonal allergy consultation','confirmed','2026-09-27 06:10:04'),(2,1,2,'2026-10-05','14:00:00','Preventive cardiac screening and ECG evaluation','pending','2026-09-27 06:10:04'),(3,1,3,'2026-08-20','11:00:00','Contact dermatitis and skin allergy follow-up','completed','2026-09-27 06:10:04'),(4,1,1,'2026-07-12','09:00:00','Viral fever and acute throat irritation','completed','2026-09-27 06:10:04'),(5,1,4,'2026-06-04','15:00:00','Ankle sprain evaluation (patient rescheduled)','cancelled','2026-09-27 06:10:04');
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `doctor_availability`
--

DROP TABLE IF EXISTS `doctor_availability`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `doctor_availability` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `doctor_id` int(11) NOT NULL,
  `day_of_week` varchar(20) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  PRIMARY KEY (`id`),
  KEY `doctor_id` (`doctor_id`),
  CONSTRAINT `doctor_availability_ibfk_1` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `doctor_availability`
--

LOCK TABLES `doctor_availability` WRITE;
/*!40000 ALTER TABLE `doctor_availability` DISABLE KEYS */;
INSERT INTO `doctor_availability` VALUES (1,1,'Monday-Friday','09:00:00','10:00:00'),(2,1,'Monday-Friday','10:00:00','11:00:00'),(3,1,'Monday-Friday','11:00:00','12:00:00'),(4,1,'Monday-Friday','14:00:00','15:00:00'),(5,1,'Monday-Friday','15:00:00','16:00:00'),(6,1,'Monday-Friday','16:00:00','17:00:00'),(7,2,'Monday-Friday','09:00:00','10:00:00'),(8,2,'Monday-Friday','10:00:00','11:00:00'),(9,2,'Monday-Friday','14:00:00','15:00:00'),(10,2,'Monday-Friday','15:00:00','16:00:00'),(11,2,'Monday-Friday','16:00:00','17:00:00'),(12,3,'Monday-Friday','10:00:00','11:00:00'),(13,3,'Monday-Friday','11:00:00','12:00:00'),(14,3,'Monday-Friday','14:00:00','15:00:00'),(15,3,'Monday-Friday','15:00:00','16:00:00'),(16,3,'Monday-Friday','16:00:00','17:00:00'),(17,4,'Monday-Friday','09:00:00','10:00:00'),(18,4,'Monday-Friday','11:00:00','12:00:00'),(19,4,'Monday-Friday','15:00:00','16:00:00'),(20,5,'Monday-Friday','09:00:00','10:00:00'),(21,5,'Monday-Friday','10:00:00','11:00:00'),(22,5,'Monday-Friday','11:00:00','12:00:00'),(23,5,'Monday-Friday','14:00:00','15:00:00'),(24,5,'Monday-Friday','16:00:00','17:00:00'),(25,6,'Monday-Friday','09:00:00','10:00:00'),(26,6,'Monday-Friday','10:00:00','11:00:00'),(27,6,'Monday-Friday','14:00:00','15:00:00'),(28,6,'Monday-Friday','15:00:00','16:00:00'),(29,7,'Monday-Friday','09:00:00','10:00:00'),(30,7,'Monday-Friday','10:00:00','11:00:00'),(31,7,'Monday-Friday','11:00:00','12:00:00'),(32,7,'Monday-Friday','14:00:00','15:00:00'),(33,7,'Monday-Friday','15:00:00','16:00:00'),(34,8,'Monday-Friday','10:00:00','11:00:00'),(35,8,'Monday-Friday','11:00:00','12:00:00'),(36,8,'Monday-Friday','15:00:00','16:00:00'),(37,8,'Monday-Friday','16:00:00','17:00:00');
/*!40000 ALTER TABLE `doctor_availability` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `doctors`
--

DROP TABLE IF EXISTS `doctors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `doctors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `specialization` varchar(100) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `experience` int(11) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `consultation_fee` decimal(10,2) DEFAULT NULL,
  `rating` decimal(2,1) DEFAULT 0.0,
  `available` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `doctors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `doctors`
--

LOCK TABLES `doctors` WRITE;
/*!40000 ALTER TABLE `doctors` DISABLE KEYS */;
INSERT INTO `doctors` VALUES (1,3,'General Physician','General Medicine',12,'Chennai',500.00,4.8,1),(2,4,'Cardiologist','Cardiology',18,'Bangalore',1200.00,4.9,1),(3,5,'Dermatologist','Dermatology',8,'Chennai',800.00,4.7,1),(4,6,'Orthopedic Surgeon','Orthopedics',22,'Hyderabad',1500.00,4.9,0),(5,7,'Pediatrician','Pediatrics',14,'Mumbai',700.00,4.8,1),(6,8,'Neurologist','Neurology',16,'Bangalore',1100.00,4.6,1),(7,9,'Gynecologist','Gynecology',20,'Chennai',900.00,4.9,1),(8,10,'Psychiatrist','Psychiatry',11,'Delhi',1000.00,4.7,0);
/*!40000 ALTER TABLE `doctors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medical_records`
--

DROP TABLE IF EXISTS `medical_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `medical_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `visit_date` date NOT NULL,
  `diagnosis` varchar(255) DEFAULT NULL,
  `symptoms` text DEFAULT NULL,
  `treatment` text DEFAULT NULL,
  `blood_pressure` varchar(20) DEFAULT NULL,
  `heart_rate` int(11) DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  KEY `doctor_id` (`doctor_id`),
  CONSTRAINT `medical_records_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `medical_records_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medical_records`
--

LOCK TABLES `medical_records` WRITE;
/*!40000 ALTER TABLE `medical_records` DISABLE KEYS */;
INSERT INTO `medical_records` VALUES (1,1,3,'2026-08-20','Subacute Contact Dermatitis (Forearms)','Mild erythema, pruritus after handling cleaning solvent.','Topical corticosteroid lotion for 10 days, oral antihistamine at bedtime.','120/80',74,98.4,71.00,'Follow up in 2 weeks if symptoms persist.'),(2,1,1,'2026-07-12','Acute Viral Pharyngitis with Mild Dehydration','High fever, sore throat, generalized body ache for 2 days.','Paracetamol 650mg TDS, warm saline gargles thrice daily, ORS hydration.','118/76',82,100.8,70.50,'Complete recovery achieved within 5 days.');
/*!40000 ALTER TABLE `medical_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patients`
--

DROP TABLE IF EXISTS `patients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `patients_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patients`
--

LOCK TABLES `patients` WRITE;
/*!40000 ALTER TABLE `patients` DISABLE KEYS */;
INSERT INTO `patients` VALUES (1,2,29,'Male','O+','1997-04-15','Flat 402, Green Glen Layout, Bellandur, Bangalore - 560103');
/*!40000 ALTER TABLE `patients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prescriptions`
--

DROP TABLE IF EXISTS `prescriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `prescriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `medical_record_id` int(11) DEFAULT NULL,
  `medicine_name` varchar(150) NOT NULL,
  `dosage` varchar(100) DEFAULT NULL,
  `frequency` varchar(100) DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `prescribed_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  KEY `doctor_id` (`doctor_id`),
  KEY `medical_record_id` (`medical_record_id`),
  CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  CONSTRAINT `prescriptions_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`),
  CONSTRAINT `prescriptions_ibfk_3` FOREIGN KEY (`medical_record_id`) REFERENCES `medical_records` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prescriptions`
--

LOCK TABLES `prescriptions` WRITE;
/*!40000 ALTER TABLE `prescriptions` DISABLE KEYS */;
INSERT INTO `prescriptions` VALUES (1,1,3,1,'Mometasone Furoate 0.1% Cream','Apply thin film','Twice daily','10 Days','External use only. Avoid contact with eyes.','2026-08-20'),(2,1,3,1,'Levocetirizine 5mg Tablets','1 Tablet','Once at bedtime','7 Days','May cause mild drowsiness.','2026-08-20'),(3,1,1,2,'Paracetamol 650mg','1 Tablet','Thrice daily after food','5 Days','Take when temperature exceeds 99.5 F.','2026-07-12');
/*!40000 ALTER TABLE `prescriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('patient','doctor','admin') DEFAULT 'patient',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'System Administrator','admin@healthcare.com','9999999999','$2y$10$GqQL4NTn8k05Q1O0Cx944eh6WHsSi5h1J4TEIaV4eknPt6.B1fT.C','admin','2026-09-27 06:10:04'),(2,'Rahul Sharma','rahul.sharma@example.com','9876543210','$2y$10$oeKrupMo.LgIT1FD0KcQyeyKEBoM1P3d0qcb1dD1yNb84JWSNf66y','patient','2026-09-27 06:10:04'),(3,'Dr. Priya Sharma','priya.sharma@healthcare.com','9845011111','$2y$10$y7NmPGj4x6b0Uenb9K4DKOAGyJmXS3gcTOr3aE7JSBRL6vv1xPFgO','doctor','2026-09-27 06:10:04'),(4,'Dr. Arun Kumar','arun.kumar@healthcare.com','9845022222','$2y$10$y7NmPGj4x6b0Uenb9K4DKOAGyJmXS3gcTOr3aE7JSBRL6vv1xPFgO','doctor','2026-09-27 06:10:04'),(5,'Dr. Sneha R','sneha.r@healthcare.com','9845033333','$2y$10$y7NmPGj4x6b0Uenb9K4DKOAGyJmXS3gcTOr3aE7JSBRL6vv1xPFgO','doctor','2026-09-27 06:10:04'),(6,'Dr. Rajesh Menon','rajesh.menon@healthcare.com','9845044444','$2y$10$y7NmPGj4x6b0Uenb9K4DKOAGyJmXS3gcTOr3aE7JSBRL6vv1xPFgO','doctor','2026-09-27 06:10:04'),(7,'Dr. Kavitha Nair','kavitha.nair@healthcare.com','9845055555','$2y$10$y7NmPGj4x6b0Uenb9K4DKOAGyJmXS3gcTOr3aE7JSBRL6vv1xPFgO','doctor','2026-09-27 06:10:04'),(8,'Dr. Suresh Babu','suresh.babu@healthcare.com','9845066666','$2y$10$y7NmPGj4x6b0Uenb9K4DKOAGyJmXS3gcTOr3aE7JSBRL6vv1xPFgO','doctor','2026-09-27 06:10:04'),(9,'Dr. Meena Krishnan','meena.krishnan@healthcare.com','9845077777','$2y$10$y7NmPGj4x6b0Uenb9K4DKOAGyJmXS3gcTOr3aE7JSBRL6vv1xPFgO','doctor','2026-09-27 06:10:04'),(10,'Dr. Vikram Singh','vikram.singh@healthcare.com','9845088888','$2y$10$y7NmPGj4x6b0Uenb9K4DKOAGyJmXS3gcTOr3aE7JSBRL6vv1xPFgO','doctor','2026-09-27 06:10:04');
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

-- Dump completed on 2026-09-27 11:40:28
