/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_accommodation_allotted_by` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_accommodation_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_attendance` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned DEFAULT NULL,
  `employeeName` varchar(200) DEFAULT NULL,
  `employeeTitle` varchar(150) DEFAULT NULL,
  `wing` varchar(150) DEFAULT NULL,
  `attendanceDate` date NOT NULL,
  `checkInTime` time DEFAULT NULL,
  `checkOutTime` time DEFAULT NULL,
  `totalHours` decimal(5,2) DEFAULT NULL,
  `attendanceTypeId` bigint(20) unsigned NOT NULL,
  `checkInNote` text DEFAULT NULL,
  `checkOutNote` text DEFAULT NULL,
  `markedBy` int(11) DEFAULT NULL COMMENT 'login.loginId when HR marks manually',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_attendance_markedby_foreign` (`markedBy`),
  KEY `hrms_attendance_employeeid_foreign` (`employeeId`),
  KEY `hrms_attendance_attendancetypeid_foreign` (`attendanceTypeId`),
  CONSTRAINT `hrms_attendance_attendancetypeid_foreign` FOREIGN KEY (`attendanceTypeId`) REFERENCES `hrms_attendance_types` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_attendance_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_attendance_markedby_foreign` FOREIGN KEY (`markedBy`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=83 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_attendance_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_attendance_types_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_budgets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category` enum('medical','house') NOT NULL,
  `startDate` date DEFAULT NULL,
  `endDate` date DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `isActive` tinyint(1) NOT NULL DEFAULT 0,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_fy_budgets_category_active_idx` (`category`,`isActive`),
  KEY `hrms_fy_budgets_category_effective_idx` (`category`,`startDate`),
  KEY `hrms_fy_budgets_category_effective_to_idx` (`category`,`endDate`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_budget_reappropriations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `hrmsBudgetId` bigint(20) unsigned NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `startDate` date DEFAULT NULL,
  `remarks` varchar(500) DEFAULT NULL,
  `createdByUserId` bigint(20) unsigned DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_fy_budget_reapp_budget_idx` (`hrmsBudgetId`),
  CONSTRAINT `hrms_budget_reapp_budget_fk` FOREIGN KEY (`hrmsBudgetId`) REFERENCES `hrms_budgets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_charge_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `positionRule` varchar(20) NOT NULL DEFAULT 'current',
  `autoFilledDate` enum('yes','no') NOT NULL DEFAULT 'no',
  `days` int(10) unsigned NOT NULL DEFAULT 0,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_death_cause` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_deputation_out` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `borrowingDepartment` varchar(255) DEFAULT NULL,
  `payScale` varchar(100) DEFAULT NULL,
  `designation` varchar(255) DEFAULT NULL,
  `deputationPeriodYears` tinyint(3) unsigned DEFAULT NULL,
  `startDate` date DEFAULT NULL,
  `endDate` date DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'active',
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_deputations_employeeid_status_index` (`employeeId`,`status`),
  CONSTRAINT `hrms_deputations_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_designations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeTypeId` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `payScaleId` bigint(20) unsigned DEFAULT NULL,
  `projectId` bigint(20) unsigned DEFAULT NULL,
  `orgTypeId` bigint(20) unsigned DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_designations_projectid_foreign` (`projectId`),
  KEY `hrms_designations_employeetypeid_foreign` (`employeeTypeId`),
  KEY `hrms_designations_payscaleid_foreign` (`payScaleId`),
  KEY `hrms_designations_orgtypeid_foreign` (`orgTypeId`),
  CONSTRAINT `hrms_designations_employeetypeid_foreign` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_designations_orgtypeid_foreign` FOREIGN KEY (`orgTypeId`) REFERENCES `hrms_org_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_designations_payscaleid_foreign` FOREIGN KEY (`payScaleId`) REFERENCES `hrms_pay_scales` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_designations_projectid_foreign` FOREIGN KEY (`projectId`) REFERENCES `hrms_projects` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=303 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_designation_employee_types` (
  `designationId` bigint(20) unsigned NOT NULL,
  `employeeTypeId` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`designationId`,`employeeTypeId`),
  KEY `hrms_designation_employee_types_employeetypeid_foreign` (`employeeTypeId`),
  CONSTRAINT `hrms_designation_employee_types_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_designation_employee_types_employeetypeid_foreign` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empNumber` varchar(50) DEFAULT NULL COMMENT 'Official emp # if different from employeeCode',
  `employeeCode` varchar(20) NOT NULL,
  `fullName` varchar(200) DEFAULT NULL,
  `fatherName` varchar(150) DEFAULT NULL,
  `maritalStatus` enum('single','married') DEFAULT NULL,
  `spouseName` varchar(150) DEFAULT NULL,
  `spouseInService` enum('yes','no') DEFAULT NULL,
  `spouseDepartment` varchar(150) DEFAULT NULL,
  `spouseCity` varchar(100) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `officialEmail` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `officePhone` varchar(20) DEFAULT NULL,
  `emergencyContactNumber` varchar(20) DEFAULT NULL,
  `emergencyContactName` varchar(150) DEFAULT NULL,
  `emergencyContactRelationship` varchar(100) DEFAULT NULL,
  `dualNationality` enum('yes','no') DEFAULT NULL,
  `dualNationalityCountry` varchar(100) DEFAULT NULL,
  `cnic` varchar(20) DEFAULT NULL,
  `passportNo` varchar(50) DEFAULT NULL,
  `dateOfBirth` date DEFAULT NULL,
  `gender` int(10) unsigned DEFAULT NULL,
  `bloodGroup` varchar(10) DEFAULT NULL,
  `chronicDisease` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `permanentAddress` text DEFAULT NULL,
  `bankBranchName` varchar(255) DEFAULT NULL,
  `accountTitle` varchar(150) DEFAULT NULL,
  `accountNumberIban` varchar(50) DEFAULT NULL,
  `profilePhoto` varchar(255) DEFAULT NULL,
  `orgHeadId` bigint(20) unsigned DEFAULT NULL,
  `orgRegionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgSubOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgWingId` bigint(20) unsigned DEFAULT NULL,
  `directorId` bigint(20) unsigned DEFAULT NULL,
  `deputyDirectorId` bigint(20) unsigned DEFAULT NULL,
  `assistantDirectorId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `employeeTypeId` bigint(20) unsigned NOT NULL,
  `joiningDate` date NOT NULL,
  `status` enum('active','inactive','suspended','resigned') NOT NULL DEFAULT 'active',
  `inactiveReason` text DEFAULT NULL,
  `inactiveDate` date DEFAULT NULL,
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `specialization` varchar(255) DEFAULT NULL,
  `domicileProvinceId` int(11) DEFAULT NULL,
  `domicileDistrictId` int(11) DEFAULT NULL,
  `placeOfBirth` varchar(150) DEFAULT NULL,
  `qualificationId` int(11) DEFAULT NULL,
  `technicalQualification` varchar(500) DEFAULT NULL,
  `degreeName` varchar(255) DEFAULT NULL,
  `uid` int(11) DEFAULT NULL COMMENT 'login.loginId',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employees_employeecode_unique` (`employeeCode`),
  UNIQUE KEY `hrms_employees_email_unique` (`email`),
  UNIQUE KEY `hrms_employees_empNumber_unique` (`empNumber`),
  KEY `hrms_employees_designationid_foreign` (`designationId`),
  KEY `hrms_employees_domicileprovinceid_foreign` (`domicileProvinceId`),
  KEY `hrms_employees_qualificationid_foreign` (`qualificationId`),
  KEY `hrms_employees_employeetypeid_foreign` (`employeeTypeId`),
  KEY `hrms_employees_orgheadid_foreign` (`orgHeadId`),
  KEY `hrms_employees_orgwingid_foreign` (`orgWingId`),
  KEY `hrms_employees_orgsectionid_foreign` (`directorId`),
  KEY `hrms_employees_orgsubsection1id_foreign` (`deputyDirectorId`),
  KEY `hrms_employees_orgsubsection2id_foreign` (`assistantDirectorId`),
  KEY `hrms_employees_domiciledistrictid_foreign` (`domicileDistrictId`),
  KEY `hrms_employees_uid_foreign` (`uid`),
  CONSTRAINT `hrms_employees_assistantdirectorid_foreign` FOREIGN KEY (`assistantDirectorId`) REFERENCES `hrms_org_assistant_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_deputydirectorid_foreign` FOREIGN KEY (`deputyDirectorId`) REFERENCES `hrms_org_deputy_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_directorid_foreign` FOREIGN KEY (`directorId`) REFERENCES `hrms_org_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_domiciledistrictid_foreign` FOREIGN KEY (`domicileDistrictId`) REFERENCES `tbl_ref_district` (`districtId`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_domicileprovinceid_foreign` FOREIGN KEY (`domicileProvinceId`) REFERENCES `tbl_ref_province` (`provinceId`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_employeetypeid_foreign` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_orgheadid_foreign` FOREIGN KEY (`orgHeadId`) REFERENCES `hrms_org_heads` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_orgwingid_foreign` FOREIGN KEY (`orgWingId`) REFERENCES `hrms_org_wings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_qualificationid_foreign` FOREIGN KEY (`qualificationId`) REFERENCES `hrms_qualifications` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_uid_foreign` FOREIGN KEY (`uid`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_charges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `chargeTypeId` bigint(20) unsigned NOT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `officeScope` varchar(40) DEFAULT NULL,
  `placeOfPostingId` bigint(20) unsigned DEFAULT NULL,
  `orgHeadId` bigint(20) unsigned DEFAULT NULL,
  `orgRegionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgSubOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgWingId` bigint(20) unsigned DEFAULT NULL,
  `directorId` bigint(20) unsigned DEFAULT NULL,
  `deputyDirectorId` bigint(20) unsigned DEFAULT NULL,
  `assistantDirectorId` bigint(20) unsigned DEFAULT NULL,
  `startDate` date NOT NULL,
  `endDate` date DEFAULT NULL,
  `durationDays` int(10) unsigned DEFAULT NULL,
  `status` enum('active','completed','cancelled') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_employee_charges_chargetypeid_foreign` (`chargeTypeId`),
  KEY `hrms_employee_charges_designationid_foreign` (`designationId`),
  KEY `hrms_employee_charges_employeeid_status_index` (`employeeId`,`status`),
  KEY `hrms_employee_charges_employeeid_enddate_index` (`employeeId`,`endDate`),
  CONSTRAINT `hrms_employee_charges_chargetypeid_foreign` FOREIGN KEY (`chargeTypeId`) REFERENCES `hrms_charge_types` (`id`),
  CONSTRAINT `hrms_employee_charges_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hrms_employee_charges_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_contract_psdp` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `projectId` bigint(20) unsigned DEFAULT NULL,
  `initialContractPeriodMonths` int(10) unsigned DEFAULT NULL,
  `contractInitialExpiryDate` date DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employee_contract_psdp_employeeid_unique` (`employeeId`),
  KEY `hrms_employee_contract_psdp_projectid_foreign` (`projectId`),
  CONSTRAINT `hrms_employee_contract_psdp_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_contract_psdp_projectid_foreign` FOREIGN KEY (`projectId`) REFERENCES `hrms_projects` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_contract_spps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `initialContractPeriodMonths` int(10) unsigned DEFAULT NULL,
  `contractInitialExpiryDate` date DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employee_contract_spps_employeeid_unique` (`employeeId`),
  CONSTRAINT `hrms_employee_contract_spps_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_death_cases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `dateOfDeath` date NOT NULL,
  `placeOfDeath` varchar(255) DEFAULT NULL,
  `deathCauseId` bigint(20) unsigned DEFAULT NULL,
  `deathCertificateNo` varchar(100) DEFAULT NULL,
  `intimationDate` date DEFAULT NULL,
  `caseReference` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `documentPath` varchar(500) DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_death_case_emp_date_idx` (`employeeId`,`dateOfDeath`),
  KEY `hrms_employee_death_cases_deathcauseid_foreign` (`deathCauseId`),
  CONSTRAINT `hrms_employee_death_cases_deathcauseid_foreign` FOREIGN KEY (`deathCauseId`) REFERENCES `hrms_death_cause` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_death_cases_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_deputation_in` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `parentOffice` varchar(255) DEFAULT NULL,
  `parentOfficeDesignation` varchar(255) DEFAULT NULL,
  `parentOfficePayScale` varchar(100) DEFAULT NULL,
  `occupationalGroupCtp` varchar(255) DEFAULT NULL,
  `governmentServiceEntryDate` date DEFAULT NULL,
  `dateOfRetirement` date DEFAULT NULL,
  `initialDeputationPeriodYears` int(10) unsigned DEFAULT NULL,
  `deputationCompletionDate` date DEFAULT NULL,
  `payScaleInNavttc` varchar(100) DEFAULT NULL,
  `firstTimePostingInNavttc` varchar(10) DEFAULT NULL,
  `deputationTermNumber` varchar(20) DEFAULT NULL,
  `deputationFileNo` varchar(100) DEFAULT NULL,
  `extensionFurtherPeriodYears` int(10) unsigned DEFAULT NULL,
  `extendedWithEffectFrom` date DEFAULT NULL,
  `dateOfExpiryOfDeputation` date DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employee_deputation_in_employeeid_unique` (`employeeId`),
  CONSTRAINT `hrms_employee_deputation_in_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_disciplinary_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `penaltyTypeId` bigint(20) unsigned DEFAULT NULL,
  `penaltyId` bigint(20) unsigned DEFAULT NULL,
  `actionType` varchar(100) NOT NULL,
  `actionDate` date DEFAULT NULL,
  `authority` varchar(255) DEFAULT NULL,
  `severity` varchar(50) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_employee_disciplinary_actions_employeeid_foreign` (`employeeId`),
  KEY `hrms_employee_disciplinary_actions_penaltytypeid_foreign` (`penaltyTypeId`),
  KEY `hrms_employee_disciplinary_actions_penaltyid_foreign` (`penaltyId`),
  CONSTRAINT `hrms_employee_disciplinary_actions_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_disciplinary_actions_penaltyid_foreign` FOREIGN KEY (`penaltyId`) REFERENCES `hrms_penalties` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_disciplinary_actions_penaltytypeid_foreign` FOREIGN KEY (`penaltyTypeId`) REFERENCES `hrms_penalty_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `documentType` varchar(100) NOT NULL,
  `fileName` varchar(255) NOT NULL,
  `filePath` varchar(500) NOT NULL,
  `uploadedBy` int(11) DEFAULT NULL COMMENT 'login.loginId',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_employee_documents_employeeid_foreign` (`employeeId`),
  KEY `hrms_employee_documents_uploadedby_foreign` (`uploadedBy`),
  CONSTRAINT `hrms_employee_documents_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_documents_uploadedby_foreign` FOREIGN KEY (`uploadedBy`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_educations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `qualificationId` int(11) DEFAULT NULL,
  `degreeName` varchar(255) DEFAULT NULL,
  `specialization` varchar(255) DEFAULT NULL,
  `technicalQualification` varchar(500) DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_employee_educations_employeeid_index` (`employeeId`),
  KEY `hrms_employee_educations_qualificationid_index` (`qualificationId`),
  CONSTRAINT `hrms_employee_educations_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_education_specializations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `educationId` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_edu_spec_edu_sort_idx` (`educationId`,`sortOrder`),
  CONSTRAINT `hrms_edu_spec_edu_fk` FOREIGN KEY (`educationId`) REFERENCES `hrms_employee_educations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_education_technical_qualifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `educationId` bigint(20) unsigned NOT NULL,
  `name` varchar(500) NOT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_edu_tech_edu_sort_idx` (`educationId`,`sortOrder`),
  CONSTRAINT `hrms_edu_tech_edu_fk` FOREIGN KEY (`educationId`) REFERENCES `hrms_employee_educations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_extensions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `employeeTypeId` bigint(20) unsigned DEFAULT NULL,
  `extensionFrom` date DEFAULT NULL,
  `extensionTo` date DEFAULT NULL,
  `extensionMonths` smallint(5) unsigned DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_emp_appt_periods_employee_fk` (`employeeId`),
  KEY `hrms_emp_appt_periods_emptype_fk` (`employeeTypeId`),
  CONSTRAINT `hrms_emp_appt_periods_employee_fk` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_emp_appt_periods_emptype_fk` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_family_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `dateOfBirth` date DEFAULT NULL,
  `gender` int(10) unsigned DEFAULT NULL,
  `relationship` int(10) unsigned DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_employee_family_members_employeeid_sortorder_index` (`employeeId`,`sortOrder`),
  CONSTRAINT `hrms_employee_family_members_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_house_requisitions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `remainingPeriodOfDeputationService` varchar(100) DEFAULT NULL,
  `typeOfAccommodation` varchar(30) NOT NULL,
  `accommodationAllottedBy` varchar(50) DEFAULT NULL,
  `allottedAccommodationAddress` varchar(500) DEFAULT NULL,
  `standardRentRatePerMonth` decimal(12,2) DEFAULT NULL,
  `paidFromDate` date DEFAULT NULL,
  `paidToDate` date DEFAULT NULL,
  `standardRentPaidPeriod` varchar(100) DEFAULT NULL,
  `hiringType` varchar(50) DEFAULT NULL,
  `nameOfOwner` varchar(255) DEFAULT NULL,
  `hiredHouseAddress` varchar(500) DEFAULT NULL,
  `periodOfLeaseAgreementYears` tinyint(3) unsigned DEFAULT NULL,
  `startDateOfLeaseAgreement` date DEFAULT NULL,
  `endDateOfLeaseAgreement` date DEFAULT NULL,
  `hiringRate` decimal(12,2) DEFAULT NULL,
  `hiringPaidFromDate` date DEFAULT NULL,
  `hiringPaidToDate` date DEFAULT NULL,
  `amountPaidForThePeriod` decimal(12,2) DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_house_req_emp_type_idx` (`employeeId`,`typeOfAccommodation`),
  CONSTRAINT `hrms_employee_house_requisitions_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_medical_reimbursements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `reimbursementAmount` decimal(12,2) NOT NULL,
  `dateOfLatter` date DEFAULT NULL,
  `natureOfTreatment` varchar(30) DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_med_reimb_emp_date_idx` (`employeeId`,`dateOfLatter`),
  CONSTRAINT `hrms_employee_medical_reimbursements_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_postings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `employeeTypeId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `orgHeadId` bigint(20) unsigned DEFAULT NULL,
  `orgRegionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgSubOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgWingId` bigint(20) unsigned DEFAULT NULL,
  `directorId` bigint(20) unsigned DEFAULT NULL,
  `deputyDirectorId` bigint(20) unsigned DEFAULT NULL,
  `assistantDirectorId` bigint(20) unsigned DEFAULT NULL,
  `reportingSeatId` bigint(20) unsigned DEFAULT NULL,
  `placeOfPostingId` bigint(20) unsigned DEFAULT NULL,
  `dateFrom` date DEFAULT NULL,
  `dateTo` date DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `opsEnabled` tinyint(1) NOT NULL DEFAULT 0,
  `opsDesignationId` bigint(20) unsigned DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `isCurrent` tinyint(1) NOT NULL DEFAULT 0,
  `postedBy` int(11) DEFAULT NULL COMMENT 'login.loginId',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_employee_postings_employeeid_foreign` (`employeeId`),
  KEY `hrms_employee_postings_designationid_foreign` (`designationId`),
  KEY `hrms_employee_postings_orgsectionid_foreign` (`directorId`),
  KEY `hrms_employee_postings_orgheadid_foreign` (`orgHeadId`),
  KEY `hrms_employee_postings_orgregionalofficeid_foreign` (`orgRegionalOfficeId`),
  KEY `hrms_employee_postings_orgsubofficeid_foreign` (`orgSubOfficeId`),
  KEY `hrms_employee_postings_orgwingid_foreign` (`orgWingId`),
  KEY `hrms_employee_postings_orgsubsection1id_foreign` (`deputyDirectorId`),
  KEY `hrms_employee_postings_orgsubsection2id_foreign` (`assistantDirectorId`),
  KEY `hrms_employee_postings_centreid_foreign` (`placeOfPostingId`),
  KEY `hrms_employee_postings_opsdesignationid_foreign` (`opsDesignationId`),
  KEY `hrms_employee_postings_employeetypeid_foreign` (`employeeTypeId`),
  KEY `hrms_employee_postings_postedby_foreign` (`postedBy`),
  CONSTRAINT `hrms_employee_postings_assistantdirectorid_foreign` FOREIGN KEY (`assistantDirectorId`) REFERENCES `hrms_org_assistant_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_deputydirectorid_foreign` FOREIGN KEY (`deputyDirectorId`) REFERENCES `hrms_org_deputy_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_directorid_foreign` FOREIGN KEY (`directorId`) REFERENCES `hrms_org_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_employeetypeid_foreign` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_opsdesignationid_foreign` FOREIGN KEY (`opsDesignationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_orgheadid_foreign` FOREIGN KEY (`orgHeadId`) REFERENCES `hrms_org_heads` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_orgregionalofficeid_foreign` FOREIGN KEY (`orgRegionalOfficeId`) REFERENCES `hrms_org_regional_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_orgsubofficeid_foreign` FOREIGN KEY (`orgSubOfficeId`) REFERENCES `hrms_org_sub_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_orgwingid_foreign` FOREIGN KEY (`orgWingId`) REFERENCES `hrms_org_wings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_placeofpostingid_foreign` FOREIGN KEY (`placeOfPostingId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_postedby_foreign` FOREIGN KEY (`postedBy`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_regular` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `governmentServiceEntryDate` date DEFAULT NULL,
  `quotaId` bigint(20) unsigned DEFAULT NULL,
  `dateOfRetirement` date DEFAULT NULL,
  `previousDepartmentName` varchar(255) DEFAULT NULL,
  `previousDesignationWithBps` varchar(255) DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employee_regular_employeeid_unique` (`employeeId`),
  KEY `hrms_employee_regular_quotaid_foreign` (`quotaId`),
  CONSTRAINT `hrms_employee_regular_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_regular_quotaid_foreign` FOREIGN KEY (`quotaId`) REFERENCES `hrms_quotas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_resource_person` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `termDays` int(10) unsigned DEFAULT NULL,
  `expiryDate` date DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employee_resource_person_employeeid_unique` (`employeeId`),
  CONSTRAINT `hrms_employee_resource_person_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_service_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `sanctionedDesignation` varchar(255) DEFAULT NULL,
  `workingAsDesignation` varchar(255) DEFAULT NULL,
  `dateFrom` date DEFAULT NULL,
  `dateTo` date DEFAULT NULL,
  `isCurrent` tinyint(1) NOT NULL DEFAULT 0,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_employee_service_records_employeeid_iscurrent_index` (`employeeId`,`isCurrent`),
  CONSTRAINT `hrms_employee_service_records_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_short_term` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `projectId` bigint(20) unsigned DEFAULT NULL,
  `termDays` int(10) unsigned DEFAULT NULL,
  `expiryDate` date DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employee_short_term_employeeid_unique` (`employeeId`),
  KEY `hrms_employee_short_term_projectid_foreign` (`projectId`),
  CONSTRAINT `hrms_employee_short_term_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_short_term_projectid_foreign` FOREIGN KEY (`projectId`) REFERENCES `hrms_projects` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_trainings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `locationType` varchar(20) DEFAULT NULL COMMENT 'local or foreign',
  `organizedBy` varchar(255) DEFAULT NULL,
  `countryCity` varchar(255) DEFAULT NULL,
  `dateFrom` date DEFAULT NULL,
  `dateTo` date DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_employee_trainings_employeeid_datefrom_index` (`employeeId`,`dateFrom`),
  CONSTRAINT `hrms_employee_trainings_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_employee_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `calculationBasis` varchar(40) DEFAULT NULL COMMENT 'dob_retirement_age | joining_duration',
  `retirementAgeYears` tinyint(3) unsigned DEFAULT NULL,
  `durationDays` smallint(5) unsigned DEFAULT NULL,
  `durationMonths` smallint(5) unsigned DEFAULT NULL,
  `durationYears` smallint(5) unsigned DEFAULT NULL,
  `maxExtensionYears` smallint(5) unsigned DEFAULT NULL,
  `isExtendable` tinyint(1) NOT NULL DEFAULT 0,
  `durationLabel` varchar(255) DEFAULT NULL,
  `employeeTypeNotes` text DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employee_types_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_hiring_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_inactive_reasons` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `requiresOtherDetail` tinyint(1) NOT NULL DEFAULT 0,
  `requiresDeputation` tinyint(1) NOT NULL DEFAULT 0,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_inactive_reasons_name_unique` (`name`),
  KEY `hrms_inactive_reasons_status_sortorder_index` (`status`,`sortOrder`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `jobCode` varchar(40) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `bps` varchar(20) DEFAULT NULL,
  `orgWingId` bigint(20) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `responsibilities` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `qualifications` text DEFAULT NULL,
  `preferredSkills` text DEFAULT NULL,
  `benefits` text DEFAULT NULL,
  `applicationInstructions` text DEFAULT NULL,
  `applicationEmail` varchar(150) DEFAULT NULL,
  `publishChannelJobPortal` tinyint(1) NOT NULL DEFAULT 0,
  `publishChannelNavttc` tinyint(1) NOT NULL DEFAULT 0,
  `publishChannelMedia` tinyint(1) NOT NULL DEFAULT 0,
  `location` varchar(150) DEFAULT NULL,
  `appointmentModeId` bigint(20) unsigned DEFAULT NULL,
  `experienceLevelId` bigint(20) unsigned DEFAULT NULL,
  `minimumExperienceYears` tinyint(3) unsigned DEFAULT NULL,
  `closesAt` date DEFAULT NULL,
  `positionsCount` int(10) unsigned NOT NULL DEFAULT 1,
  `status` enum('draft','open') NOT NULL DEFAULT 'draft',
  `publishedAt` timestamp NULL DEFAULT NULL,
  `postedBy` int(11) DEFAULT NULL COMMENT 'login.loginId',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_jobs_jobcode_unique` (`jobCode`),
  KEY `hrms_jobs_postedby_foreign` (`postedBy`),
  KEY `hrms_jobs_orgwingid_foreign` (`orgWingId`),
  KEY `hrms_jobs_appointmentmodeid_foreign` (`appointmentModeId`),
  KEY `hrms_jobs_experiencelevelid_foreign` (`experienceLevelId`),
  CONSTRAINT `hrms_jobs_appointmentmodeid_foreign` FOREIGN KEY (`appointmentModeId`) REFERENCES `hrms_job_appointment_modes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hrms_jobs_experiencelevelid_foreign` FOREIGN KEY (`experienceLevelId`) REFERENCES `hrms_job_experience_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hrms_jobs_orgwingid_foreign` FOREIGN KEY (`orgWingId`) REFERENCES `hrms_org_wings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_jobs_postedby_foreign` FOREIGN KEY (`postedBy`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_job_appointment_modes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_job_appointment_modes_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_job_experience_levels` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_job_experience_levels_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_knowledge_articles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `categoryId` bigint(20) unsigned DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `body` longtext NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'draft',
  `publishedAt` timestamp NULL DEFAULT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `createdByUserId` bigint(20) unsigned DEFAULT NULL,
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attachments`)),
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_knowledge_articles_status_publishedat_index` (`status`,`publishedAt`),
  KEY `hrms_knowledge_articles_categoryid_foreign` (`categoryId`),
  CONSTRAINT `hrms_knowledge_articles_categoryid_foreign` FOREIGN KEY (`categoryId`) REFERENCES `hrms_knowledge_articles_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_knowledge_articles_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_knowledge_articles_categories_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_leave_balances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `leaveTypeId` bigint(20) unsigned NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `totalDays` smallint(5) unsigned NOT NULL,
  `usedDays` smallint(5) unsigned NOT NULL DEFAULT 0,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `remainingDays` int(11) GENERATED ALWAYS AS (`totalDays` - `usedDays`) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_leave_balances_emp_type_year_unique` (`employeeId`,`leaveTypeId`,`year`),
  KEY `hrms_leave_balances_leavetypeid_foreign` (`leaveTypeId`),
  CONSTRAINT `hrms_leave_balances_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_leave_balances_leavetypeid_foreign` FOREIGN KEY (`leaveTypeId`) REFERENCES `hrms_leave_types` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=92 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_leave_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `leaveTypeId` bigint(20) unsigned NOT NULL,
  `lfpSubType` varchar(32) DEFAULT NULL,
  `lfpOtherDetail` text DEFAULT NULL,
  `exPakistanPurpose` text DEFAULT NULL,
  `startDate` date NOT NULL,
  `endDate` date NOT NULL,
  `totalDays` smallint(5) unsigned NOT NULL,
  `reason` text DEFAULT NULL,
  `attachmentFileName` varchar(255) DEFAULT NULL,
  `attachmentFilePath` varchar(500) DEFAULT NULL,
  `recordedByName` varchar(150) DEFAULT NULL,
  `entrySource` varchar(20) NOT NULL DEFAULT 'request',
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `approvedBy` int(11) DEFAULT NULL COMMENT 'login.loginId',
  `approvalNote` text DEFAULT NULL,
  `approvedAt` timestamp NULL DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_leave_requests_employeeid_foreign` (`employeeId`),
  KEY `hrms_leave_requests_leavetypeid_foreign` (`leaveTypeId`),
  KEY `hrms_leave_requests_approvedby_foreign` (`approvedBy`),
  CONSTRAINT `hrms_leave_requests_approvedby_foreign` FOREIGN KEY (`approvedBy`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_leave_requests_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_leave_requests_leavetypeid_foreign` FOREIGN KEY (`leaveTypeId`) REFERENCES `hrms_leave_types` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_leave_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `maxDays` smallint(5) unsigned NOT NULL,
  `isPaid` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_leave_types_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_offices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `type` varchar(50) DEFAULT NULL COMMENT 'HQ, RO, sub-office',
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_assistant_directors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `deputyDirectorId` bigint(20) unsigned NOT NULL,
  `officeId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `departmentId` bigint(20) unsigned DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_org_assistant_directors_officeid_foreign` (`officeId`),
  KEY `hrms_org_assistant_directors_designationid_foreign` (`designationId`),
  KEY `hrms_org_assistant_directors_departmentid_foreign` (`departmentId`),
  KEY `hrms_org_assistant_directors_deputydirectorid_status_index` (`deputyDirectorId`,`status`),
  CONSTRAINT `hrms_org_assistant_directors_departmentid_foreign` FOREIGN KEY (`departmentId`) REFERENCES `hrms_org_departements` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_assistant_directors_deputydirectorid_foreign` FOREIGN KEY (`deputyDirectorId`) REFERENCES `hrms_org_deputy_directors` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_assistant_directors_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_assistant_directors_officeid_foreign` FOREIGN KEY (`officeId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_departements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_org_departements_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_deputy_directors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `directorId` bigint(20) unsigned NOT NULL,
  `officeId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `departmentId` bigint(20) unsigned DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_org_deputy_directors_officeid_foreign` (`officeId`),
  KEY `hrms_org_deputy_directors_designationid_foreign` (`designationId`),
  KEY `hrms_org_deputy_directors_departmentid_foreign` (`departmentId`),
  KEY `hrms_org_deputy_directors_directorid_status_index` (`directorId`,`status`),
  CONSTRAINT `hrms_org_deputy_directors_departmentid_foreign` FOREIGN KEY (`departmentId`) REFERENCES `hrms_org_departements` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_deputy_directors_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_deputy_directors_directorid_foreign` FOREIGN KEY (`directorId`) REFERENCES `hrms_org_directors` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_deputy_directors_officeid_foreign` FOREIGN KEY (`officeId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_directors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `wingId` bigint(20) unsigned NOT NULL,
  `officeId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `departmentId` bigint(20) unsigned DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_org_sections_wingid_status_index` (`wingId`,`status`),
  KEY `hrms_org_directors_officeid_foreign` (`officeId`),
  KEY `hrms_org_directors_designationid_foreign` (`designationId`),
  KEY `hrms_org_directors_departmentid_foreign` (`departmentId`),
  CONSTRAINT `hrms_org_directors_departmentid_foreign` FOREIGN KEY (`departmentId`) REFERENCES `hrms_org_departements` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_directors_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_directors_officeid_foreign` FOREIGN KEY (`officeId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hrms_org_sections_wingid_foreign` FOREIGN KEY (`wingId`) REFERENCES `hrms_org_wings` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_heads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `departmentId` bigint(20) unsigned DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_org_heads_designationid_foreign` (`designationId`),
  KEY `hrms_org_heads_departmentid_foreign` (`departmentId`),
  CONSTRAINT `hrms_org_heads_departmentid_foreign` FOREIGN KEY (`departmentId`) REFERENCES `hrms_org_departements` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_heads_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_regional_offices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_org_regional_offices_name_unique` (`name`),
  KEY `hrms_org_regional_offices_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_sub_offices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `regionalOfficeId` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_org_sub_offices_regionalofficeid_name_unique` (`regionalOfficeId`,`name`),
  KEY `hrms_org_sub_offices_regionalofficeid_status_index` (`regionalOfficeId`,`status`),
  CONSTRAINT `hrms_org_sub_offices_regionalofficeid_foreign` FOREIGN KEY (`regionalOfficeId`) REFERENCES `hrms_org_regional_offices` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_org_types_name_unique` (`name`),
  KEY `hrms_org_types_status_sort_idx` (`status`,`sortOrder`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_units` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `externalId` varchar(64) NOT NULL,
  `level` enum('head','regional_office','sub_office','wing','section','sub_section_1','sub_section_2') NOT NULL,
  `officeId` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `parentId` bigint(20) unsigned DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_org_units_externalid_unique` (`externalId`),
  KEY `hrms_org_units_parentid_level_status_index` (`parentId`,`level`,`status`),
  KEY `hrms_org_units_officeid_foreign` (`officeId`),
  CONSTRAINT `hrms_org_units_officeid_foreign` FOREIGN KEY (`officeId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hrms_org_units_parentid_foreign` FOREIGN KEY (`parentId`) REFERENCES `hrms_org_units` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=977 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_unit_tier_map` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `orgUnitId` bigint(20) unsigned NOT NULL,
  `level` enum('head','regional_office','sub_office','wing','section','sub_section_1','sub_section_2') NOT NULL,
  `tierId` bigint(20) unsigned NOT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_org_unit_tier_map_orgunitid_unique` (`orgUnitId`),
  KEY `hrms_org_unit_tier_map_level_tierid_index` (`level`,`tierId`)
) ENGINE=InnoDB AUTO_INCREMENT=977 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_org_wings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `headId` bigint(20) unsigned DEFAULT NULL,
  `regionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `subOfficeId` bigint(20) unsigned DEFAULT NULL,
  `officeId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `departmentId` bigint(20) unsigned DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_org_wings_headid_status_index` (`headId`,`status`),
  KEY `hrms_org_wings_regionalofficeid_foreign` (`regionalOfficeId`),
  KEY `hrms_org_wings_subofficeid_foreign` (`subOfficeId`),
  KEY `hrms_org_wings_designationid_foreign` (`designationId`),
  KEY `hrms_org_wings_departmentid_foreign` (`departmentId`),
  KEY `hrms_org_wings_officeid_index` (`officeId`),
  CONSTRAINT `hrms_org_wings_departmentid_foreign` FOREIGN KEY (`departmentId`) REFERENCES `hrms_org_departements` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_wings_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_wings_headid_foreign` FOREIGN KEY (`headId`) REFERENCES `hrms_org_heads` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_wings_officeid_foreign` FOREIGN KEY (`officeId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hrms_org_wings_regionalofficeid_foreign` FOREIGN KEY (`regionalOfficeId`) REFERENCES `hrms_org_regional_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_wings_subofficeid_foreign` FOREIGN KEY (`subOfficeId`) REFERENCES `hrms_org_sub_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_pay_scales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeTypeId` bigint(20) unsigned NOT NULL,
  `name` varchar(50) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_pay_scales_type_name_unique` (`employeeTypeId`,`name`),
  KEY `hrms_pay_scales_type_status_sort_idx` (`employeeTypeId`,`status`,`sortOrder`),
  CONSTRAINT `hrms_pay_scales_employeetypeid_foreign` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_penalties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `penaltyTypeId` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_penalties_penaltytypeid_foreign` (`penaltyTypeId`),
  CONSTRAINT `hrms_penalties_penaltytypeid_foreign` FOREIGN KEY (`penaltyTypeId`) REFERENCES `hrms_penalty_types` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_penalty_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_period_expiry_notification_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `endDate` date NOT NULL,
  `milestoneDays` smallint(5) unsigned NOT NULL,
  `periodKind` varchar(32) NOT NULL,
  `audience` varchar(16) NOT NULL DEFAULT 'all',
  `sentAt` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_period_expiry_unique` (`employeeId`,`endDate`,`milestoneDays`,`audience`),
  KEY `hrms_period_expiry_notification_logs_employeeid_index` (`employeeId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_posts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `postCode` varchar(50) DEFAULT NULL,
  `designationId` bigint(20) unsigned NOT NULL,
  `sanctionedStrengthId` bigint(20) unsigned DEFAULT NULL,
  `payScaleGrade` varchar(50) DEFAULT NULL,
  `centreId` bigint(20) unsigned DEFAULT NULL,
  `orgHeadId` bigint(20) unsigned DEFAULT NULL,
  `orgRegionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgSubOfficeId` bigint(20) unsigned DEFAULT NULL,
  `sectionId` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `quotaType` varchar(50) DEFAULT NULL,
  `sanctionedDate` date DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_posts_designationid_foreign` (`designationId`),
  KEY `hrms_posts_sectionid_foreign` (`sectionId`),
  KEY `hrms_posts_orgheadid_foreign` (`orgHeadId`),
  KEY `hrms_posts_orgregionalofficeid_foreign` (`orgRegionalOfficeId`),
  KEY `hrms_posts_orgsubofficeid_foreign` (`orgSubOfficeId`),
  KEY `hrms_posts_centreid_foreign` (`centreId`),
  KEY `hrms_posts_ss_id_idx` (`sanctionedStrengthId`),
  CONSTRAINT `hrms_posts_centreid_foreign` FOREIGN KEY (`centreId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_posts_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_posts_orgheadid_foreign` FOREIGN KEY (`orgHeadId`) REFERENCES `hrms_org_heads` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_posts_orgregionalofficeid_foreign` FOREIGN KEY (`orgRegionalOfficeId`) REFERENCES `hrms_org_regional_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_posts_orgsubofficeid_foreign` FOREIGN KEY (`orgSubOfficeId`) REFERENCES `hrms_org_sub_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_posts_ss_fk` FOREIGN KEY (`sanctionedStrengthId`) REFERENCES `hrms_sanctioned_strengths` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1132 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_projects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_qualifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `index_no` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1 COMMENT '0=inactive 1=active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_quotas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_quotas_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_relationship` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_relationship_name_unique` (`name`),
  KEY `hrms_relationship_isactive_sortorder_index` (`isActive`,`sortOrder`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_sanctioned_strengths` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeTypeId` bigint(20) unsigned DEFAULT NULL,
  `projectId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned NOT NULL,
  `sanctioned` int(10) unsigned NOT NULL DEFAULT 0,
  `remarks` text DEFAULT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_ss_status_sort_idx` (`status`,`sortOrder`),
  KEY `hrms_ss_designation_fk` (`designationId`),
  KEY `hrms_ss_project_fk` (`projectId`),
  KEY `hrms_ss_type_designation_project_idx` (`employeeTypeId`,`designationId`,`projectId`),
  KEY `hrms_ss_type_status_sort_idx` (`employeeTypeId`,`status`,`sortOrder`),
  CONSTRAINT `hrms_ss_designation_fk` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_ss_employee_type_fk` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_ss_project_fk` FOREIGN KEY (`projectId`) REFERENCES `hrms_projects` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_sanctioned_strength_allocations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sanctionedStrengthId` bigint(20) unsigned NOT NULL,
  `officeScope` varchar(40) NOT NULL,
  `orgHeadId` bigint(20) unsigned DEFAULT NULL,
  `orgRegionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgSubOfficeId` bigint(20) unsigned DEFAULT NULL,
  `seats` int(10) unsigned NOT NULL DEFAULT 0,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_ss_alloc_parent_sort_idx` (`sanctionedStrengthId`,`sortOrder`),
  KEY `hrms_ss_alloc_head_fk` (`orgHeadId`),
  KEY `hrms_ss_alloc_ro_fk` (`orgRegionalOfficeId`),
  KEY `hrms_ss_alloc_so_fk` (`orgSubOfficeId`),
  CONSTRAINT `hrms_ss_alloc_head_fk` FOREIGN KEY (`orgHeadId`) REFERENCES `hrms_org_heads` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_ss_alloc_parent_fk` FOREIGN KEY (`sanctionedStrengthId`) REFERENCES `hrms_sanctioned_strengths` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_ss_alloc_ro_fk` FOREIGN KEY (`orgRegionalOfficeId`) REFERENCES `hrms_org_regional_offices` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_ss_alloc_so_fk` FOREIGN KEY (`orgSubOfficeId`) REFERENCES `hrms_org_sub_offices` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hrms_sanctioned_strength_footnotes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `body` text NOT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_ss_fn_status_sort_idx` (`status`,`sortOrder`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_ref_province` (
  `provinceId` int(11) NOT NULL AUTO_INCREMENT,
  `provinceName` varchar(255) DEFAULT NULL,
  `provAbbr` varchar(255) DEFAULT NULL,
  `isActive` int(11) DEFAULT 1,
  `createdAt` timestamp NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`provinceId`)
) ENGINE=InnoDB AUTO_INCREMENT=524 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_ref_district` (
  `districtId` int(11) NOT NULL AUTO_INCREMENT,
  `districtName` varchar(50) DEFAULT NULL,
  `population` int(11) DEFAULT NULL,
  `male_pop` int(11) DEFAULT NULL,
  `female_pop` int(11) DEFAULT NULL,
  `regionId` int(11) DEFAULT NULL,
  `provinceId` int(11) DEFAULT NULL,
  `longitute` varchar(255) DEFAULT NULL,
  `latitute` varchar(255) DEFAULT NULL,
  `divisionId` int(11) DEFAULT NULL,
  `isActive` int(11) DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`districtId`),
  KEY `districtId` (`districtId`),
  KEY `provinceId` (`provinceId`)
) ENGINE=InnoDB AUTO_INCREMENT=1297 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `email_activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue_job_uuid` varchar(80) NOT NULL,
  `email_type` varchar(64) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `from_address` varchar(255) DEFAULT NULL,
  `from_name` varchar(255) DEFAULT NULL,
  `to_address` varchar(255) NOT NULL,
  `recipients_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`recipients_json`)),
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `queued_at` timestamp NULL DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `failed_at` timestamp NULL DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `mailable_class` varchar(255) DEFAULT NULL,
  `job_class` varchar(255) DEFAULT NULL,
  `related_type` varchar(255) DEFAULT NULL,
  `related_id` bigint(20) unsigned DEFAULT NULL,
  `institute_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_activity_logs_queue_job_uuid_unique` (`queue_job_uuid`),
  KEY `email_activity_logs_related_type_related_id_index` (`related_type`,`related_id`),
  KEY `email_activity_logs_status_index` (`status`),
  KEY `email_activity_logs_sent_at_index` (`sent_at`),
  KEY `email_activity_logs_email_type_index` (`email_type`),
  KEY `email_activity_logs_institute_id_index` (`institute_id`)
) ENGINE=InnoDB AUTO_INCREMENT=265 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB AUTO_INCREMENT=1410 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB AUTO_INCREMENT=2006 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
