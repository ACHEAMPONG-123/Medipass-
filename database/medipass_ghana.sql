-- =============================================================================
-- MediPass Ghana — Digital Health Passport System
-- Database Schema v1.0.0
-- Engine : MySQL 8.0+
-- Charset: utf8mb4 (full Unicode + emoji support)
-- Collation: utf8mb4_unicode_ci
--
-- Author  : MediPass Ghana Engineering Team
-- Created : 2026-07-13
--
-- INSTRUCTIONS (phpMyAdmin):
--   1. Create a new database named `medipass_ghana` (utf8mb4 / utf8mb4_unicode_ci)
--   2. Select that database
--   3. Click Import → choose this file → Execute
--
-- TABLE CREATION ORDER (respects FK dependencies):
--   01. regions
--   02. facilities
--   03. departments
--   04. roles
--   05. permissions
--   06. role_permissions
--   07. users
--   08. doctors
--   09. patients
--   10. allergies
--   11. vaccinations
--   12. medical_records
--   13. diagnoses
--   14. laboratory_results
--   15. prescriptions
--   16. prescription_items
--   17. access_requests
--   18. access_logs
--   19. qr_tokens
--   20. notifications
--   21. audit_logs
--   22. patient_consents
--   23. tokens
-- =============================================================================

-- ─── Safety Guards ───────────────────────────────────────────────────────────
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET collation_connection = 'utf8mb4_unicode_ci';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- ─── Database ─────────────────────────────────────────────────────────────────
DROP DATABASE IF EXISTS `medipass_ghana`;
CREATE DATABASE `medipass_ghana`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE `medipass_ghana`;


-- =============================================================================
-- 01. REGIONS
--     Reference table: Ghana's 16 administrative regions
-- =============================================================================
CREATE TABLE `regions` (
    `id`         TINYINT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100)        NOT NULL,
    `code`       CHAR(3)             NOT NULL,   -- e.g. 'ACC', 'ASH'
    `capital`    VARCHAR(100)        NOT NULL,
    `created_at` TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_regions_code` (`code`),
    UNIQUE KEY `uq_regions_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Ghana administrative regions reference data';


-- =============================================================================
-- 02. FACILITIES
--     Hospitals, clinics, laboratories, pharmacies registered on the platform
-- =============================================================================
CREATE TABLE `facilities` (
    `id`                INT UNSIGNED        NOT NULL AUTO_INCREMENT,
    `region_id`         TINYINT UNSIGNED    NOT NULL,
    `name`              VARCHAR(200)        NOT NULL,
    `type`              ENUM(
                            'hospital',
                            'clinic',
                            'polyclinic',
                            'laboratory',
                            'pharmacy',
                            'health_center',
                            'other'
                        )                   NOT NULL,
    `district`          VARCHAR(120)        NOT NULL,
    `address`           TEXT                NOT NULL,
    `gps_location`      VARCHAR(30)         NULL DEFAULT NULL,  -- Ghana Post GPS code
    `phone_primary`     VARCHAR(20)         NOT NULL,
    `phone_secondary`   VARCHAR(20)         NULL DEFAULT NULL,
    `email`             VARCHAR(150)        NULL DEFAULT NULL,
    `website`           VARCHAR(255)        NULL DEFAULT NULL,
    `accreditation_no`  VARCHAR(60)         NOT NULL,           -- GHS / NCA accreditation
    `nhia_registered`   TINYINT(1)          NOT NULL DEFAULT 0, -- NHIA-listed facility
    `is_active`         TINYINT(1)          NOT NULL DEFAULT 1,
    `created_at`        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_facilities_accreditation` (`accreditation_no`),
    KEY `idx_facilities_region`  (`region_id`),
    KEY `idx_facilities_type`    (`type`),
    KEY `idx_facilities_active`  (`is_active`),
    CONSTRAINT `fk_facilities_region`
        FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='All healthcare facilities registered on MediPass Ghana';


-- =============================================================================
-- 03. DEPARTMENTS
--     Clinical departments within a facility
-- =============================================================================
CREATE TABLE `departments` (
    `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `facility_id` INT UNSIGNED    NOT NULL,
    `name`        VARCHAR(150)    NOT NULL,
    `code`        VARCHAR(20)     NOT NULL,   -- e.g. 'OPD', 'ICU', 'PAEDS'
    `head_name`   VARCHAR(200)    NULL DEFAULT NULL,
    `phone`       VARCHAR(20)     NULL DEFAULT NULL,
    `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
    `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_dept_facility_code` (`facility_id`, `code`),
    KEY `idx_departments_facility` (`facility_id`),
    CONSTRAINT `fk_departments_facility`
        FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Departments within each registered facility';


-- =============================================================================
-- 04. ROLES
--     Six fixed system roles — managed by system admin only
-- =============================================================================
CREATE TABLE `roles` (
    `id`           TINYINT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `name`         VARCHAR(50)         NOT NULL,  -- slug: 'doctor', 'patient' etc.
    `display_name` VARCHAR(80)         NOT NULL,
    `description`  TEXT                NULL DEFAULT NULL,
    `created_at`   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='System roles for RBAC';


-- =============================================================================
-- 05. PERMISSIONS
--     Granular resource-action pairs
-- =============================================================================
CREATE TABLE `permissions` (
    `id`          SMALLINT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `resource`    VARCHAR(80)         NOT NULL,   -- e.g. 'medical_record'
    `action`      ENUM(
                      'create',
                      'read',
                      'update',
                      'delete',
                      'export',
                      'approve',
                      'dispense',
                      'verify'
                  )                   NOT NULL,
    `description` VARCHAR(255)        NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_permissions_resource_action` (`resource`, `action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='All available permissions in the system';


-- =============================================================================
-- 06. ROLE_PERMISSIONS (Junction)
--     Many-to-many: role ↔ permission
-- =============================================================================
CREATE TABLE `role_permissions` (
    `role_id`       TINYINT UNSIGNED    NOT NULL,
    `permission_id` SMALLINT UNSIGNED   NOT NULL,
    `granted_at`    TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`role_id`, `permission_id`),
    KEY `idx_rp_permission` (`permission_id`),
    CONSTRAINT `fk_rp_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_rp_permission`
        FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Role to permission assignments';


-- =============================================================================
-- 07. USERS
--     Master authentication table for all system actors
-- =============================================================================
CREATE TABLE `users` (
    `id`                BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `role_id`           TINYINT UNSIGNED    NOT NULL,
    `facility_id`       INT UNSIGNED        NULL DEFAULT NULL,  -- NULL for patients
    `medipass_id`       VARCHAR(20)         NOT NULL,           -- MED-XXXXXXXX
    `first_name`        VARCHAR(80)         NOT NULL,
    `middle_name`       VARCHAR(80)         NULL DEFAULT NULL,
    `last_name`         VARCHAR(80)         NOT NULL,
    `email`             VARCHAR(150)        NOT NULL,
    `phone`             VARCHAR(20)         NOT NULL,
    `password_hash`     VARCHAR(255)        NOT NULL,
    `mfa_enabled`       TINYINT(1)          NOT NULL DEFAULT 0,
    `mfa_secret`        VARCHAR(200)        NULL DEFAULT NULL,  -- AES-256 encrypted
    `is_active`         TINYINT(1)          NOT NULL DEFAULT 1,
    `is_verified`       TINYINT(1)          NOT NULL DEFAULT 0,
    `email_verified_at` TIMESTAMP           NULL DEFAULT NULL,
    `last_login_at`     TIMESTAMP           NULL DEFAULT NULL,
    `last_login_ip`     VARCHAR(45)         NULL DEFAULT NULL,
    `failed_attempts`   TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    `locked_until`      TIMESTAMP           NULL DEFAULT NULL,
    `profile_photo`     VARCHAR(400)        NULL DEFAULT NULL,  -- encrypted storage path
    `created_at`        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at`        TIMESTAMP           NULL DEFAULT NULL,  -- soft delete

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_medipass_id`  (`medipass_id`),
    UNIQUE KEY `uq_users_email`        (`email`),
    UNIQUE KEY `uq_users_phone`        (`phone`),
    KEY `idx_users_role`               (`role_id`),
    KEY `idx_users_facility`           (`facility_id`),
    KEY `idx_users_active`             (`is_active`, `deleted_at`),
    CONSTRAINT `fk_users_role`
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_users_facility`
        FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Master user accounts for all roles';


-- =============================================================================
-- 08. DOCTORS
--     Extended profile for users with role = doctor
-- =============================================================================
CREATE TABLE `doctors` (
    `id`                  BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `user_id`             BIGINT UNSIGNED     NOT NULL,
    `department_id`       INT UNSIGNED        NULL DEFAULT NULL,
    `medical_license_no`  VARCHAR(60)         NOT NULL,          -- Ghana Medical & Dental Council
    `specialty`           VARCHAR(150)        NOT NULL,
    `sub_specialty`       VARCHAR(150)        NULL DEFAULT NULL,
    `qualification`       VARCHAR(300)        NOT NULL,           -- e.g. 'MBChB, FGCP'
    `years_experience`    TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    `consultation_fee`    DECIMAL(10,2)       NULL DEFAULT NULL,
    `available_days`      SET(
                              'Monday','Tuesday','Wednesday',
                              'Thursday','Friday','Saturday','Sunday'
                          )                   NULL DEFAULT NULL,
    `bio`                 TEXT                NULL DEFAULT NULL,
    `is_accepting_patients` TINYINT(1)        NOT NULL DEFAULT 1,
    `created_at`          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_doctors_user`           (`user_id`),
    UNIQUE KEY `uq_doctors_license`        (`medical_license_no`),
    KEY `idx_doctors_department`           (`department_id`),
    KEY `idx_doctors_specialty`            (`specialty`(50)),
    CONSTRAINT `fk_doctors_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_doctors_department`
        FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Extended profiles for doctors';


-- =============================================================================
-- 09. PATIENTS
--     Extended profile for users with role = patient
-- =============================================================================
CREATE TABLE `patients` (
    `id`                BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `user_id`           BIGINT UNSIGNED     NOT NULL,
    `national_id`       VARCHAR(30)         NULL DEFAULT NULL,  -- Ghana Card number
    `nhis_number`       VARCHAR(30)         NULL DEFAULT NULL,  -- NHIA membership
    `nhis_expiry`       DATE                NULL DEFAULT NULL,
    `date_of_birth`     DATE                NOT NULL,
    `gender`            ENUM(
                            'male',
                            'female',
                            'other',
                            'prefer_not_to_say'
                        )                   NOT NULL,
    `blood_type`        ENUM(
                            'A+','A-','B+','B-',
                            'AB+','AB-','O+','O-','unknown'
                        )                   NOT NULL DEFAULT 'unknown',
    `marital_status`    ENUM(
                            'single','married',
                            'divorced','widowed','separated'
                        )                   NULL DEFAULT NULL,
    `occupation`        VARCHAR(150)        NULL DEFAULT NULL,
    `religion`          VARCHAR(80)         NULL DEFAULT NULL,
    `address`           TEXT                NULL DEFAULT NULL,
    `region_id`         TINYINT UNSIGNED    NULL DEFAULT NULL,
    `district`          VARCHAR(120)        NULL DEFAULT NULL,
    `digital_address`   VARCHAR(20)         NULL DEFAULT NULL,  -- GhanaPost GPS
    `emergency_contact` JSON                NULL DEFAULT NULL,
    -- JSON schema: {"name":"","phone":"","relationship":"","address":""}
    `primary_facility_id` INT UNSIGNED      NULL DEFAULT NULL,
    `created_at`        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_patients_user`          (`user_id`),
    UNIQUE KEY `uq_patients_national_id`   (`national_id`),
    UNIQUE KEY `uq_patients_nhis`          (`nhis_number`),
    KEY `idx_patients_region`              (`region_id`),
    KEY `idx_patients_dob`                 (`date_of_birth`),
    KEY `idx_patients_blood_type`          (`blood_type`),
    KEY `idx_patients_primary_facility`    (`primary_facility_id`),
    CONSTRAINT `fk_patients_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_patients_region`
        FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_patients_facility`
        FOREIGN KEY (`primary_facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Extended health passport profiles for patients';


-- =============================================================================
-- 10. ALLERGIES
--     Patient allergy records — critical safety data
-- =============================================================================
CREATE TABLE `allergies` (
    `id`              BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `patient_id`      BIGINT UNSIGNED     NOT NULL,
    `recorded_by`     BIGINT UNSIGNED     NOT NULL,  -- FK → users.id (doctor)
    `allergen_type`   ENUM(
                          'drug',
                          'food',
                          'environmental',
                          'latex',
                          'contrast_media',
                          'insect',
                          'other'
                      )                   NOT NULL,
    `allergen_name`   VARCHAR(200)        NOT NULL,
    `reaction`        VARCHAR(300)        NOT NULL,  -- e.g. 'Anaphylaxis', 'Urticaria'
    `severity`        ENUM(
                          'mild',
                          'moderate',
                          'severe',
                          'life_threatening'
                      )                   NOT NULL,
    `onset_date`      DATE                NULL DEFAULT NULL,
    `is_active`       TINYINT(1)          NOT NULL DEFAULT 1,  -- 0 = resolved/outgrown
    `notes`           TEXT                NULL DEFAULT NULL,
    `created_at`      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_allergies_patient`   (`patient_id`),
    KEY `idx_allergies_active`    (`patient_id`, `is_active`),
    KEY `idx_allergies_severity`  (`severity`),
    CONSTRAINT `fk_allergies_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_allergies_recorded_by`
        FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Patient allergy records — critical for prescription safety checks';


-- =============================================================================
-- 11. VACCINATIONS
--     Patient immunization history
-- =============================================================================
CREATE TABLE `vaccinations` (
    `id`                BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `patient_id`        BIGINT UNSIGNED     NOT NULL,
    `administered_by`   BIGINT UNSIGNED     NOT NULL,  -- FK → users.id
    `facility_id`       INT UNSIGNED        NOT NULL,
    `vaccine_name`      VARCHAR(200)        NOT NULL,
    `vaccine_code`      VARCHAR(50)         NULL DEFAULT NULL,  -- WHO/GHS code
    `disease_targeted`  VARCHAR(150)        NOT NULL,
    `dose_number`       TINYINT UNSIGNED    NOT NULL DEFAULT 1,  -- 1st, 2nd, booster
    `total_doses`       TINYINT UNSIGNED    NOT NULL DEFAULT 1,
    `batch_number`      VARCHAR(80)         NULL DEFAULT NULL,
    `manufacturer`      VARCHAR(150)        NULL DEFAULT NULL,
    `administered_date` DATE                NOT NULL,
    `next_due_date`     DATE                NULL DEFAULT NULL,
    `route`             ENUM(
                            'intramuscular',
                            'subcutaneous',
                            'intradermal',
                            'oral',
                            'intranasal',
                            'other'
                        )                   NOT NULL DEFAULT 'intramuscular',
    `site`              VARCHAR(80)         NULL DEFAULT NULL,  -- e.g. 'Left deltoid'
    `notes`             TEXT                NULL DEFAULT NULL,
    `created_at`        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_vaccinations_patient`         (`patient_id`),
    KEY `idx_vaccinations_date`            (`administered_date`),
    KEY `idx_vaccinations_next_due`        (`next_due_date`),
    KEY `idx_vaccinations_vaccine`         (`vaccine_name`(50)),
    CONSTRAINT `fk_vaccinations_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_vaccinations_admin_by`
        FOREIGN KEY (`administered_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_vaccinations_facility`
        FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Patient immunization records';


-- =============================================================================
-- 12. MEDICAL_RECORDS
--     Clinical encounter / visit records
-- =============================================================================
CREATE TABLE `medical_records` (
    `id`                  BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `patient_id`          BIGINT UNSIGNED     NOT NULL,
    `doctor_id`           BIGINT UNSIGNED     NOT NULL,   -- FK → users.id
    `facility_id`         INT UNSIGNED        NOT NULL,
    `department_id`       INT UNSIGNED        NULL DEFAULT NULL,
    `visit_reference`     VARCHAR(30)         NOT NULL,   -- e.g. 'VIS-20260713-00001'
    `visit_date`          DATE                NOT NULL,
    `visit_type`          ENUM(
                              'outpatient',
                              'inpatient',
                              'emergency',
                              'telemedicine',
                              'follow_up',
                              'pre_operative',
                              'post_operative'
                          )                   NOT NULL,
    `chief_complaint`     TEXT                NOT NULL,
    `history_of_illness`  TEXT                NULL DEFAULT NULL,
    `review_of_systems`   TEXT                NULL DEFAULT NULL,  -- encrypted at app layer
    `examination_notes`   TEXT                NULL DEFAULT NULL,  -- encrypted at app layer
    `vital_signs`         JSON                NULL DEFAULT NULL,
    -- JSON: {"bp_systolic":120,"bp_diastolic":80,"pulse":72,"temp_c":36.8,
    --        "spo2":98,"weight_kg":70,"height_cm":172,"bmi":23.6,"rr":16}
    `clinical_notes`      TEXT                NULL DEFAULT NULL,  -- encrypted
    `treatment_plan`      TEXT                NULL DEFAULT NULL,  -- encrypted
    `follow_up_date`      DATE                NULL DEFAULT NULL,
    `follow_up_notes`     VARCHAR(500)        NULL DEFAULT NULL,
    `admission_date`      DATE                NULL DEFAULT NULL,
    `discharge_date`      DATE                NULL DEFAULT NULL,
    `referral_facility_id` INT UNSIGNED       NULL DEFAULT NULL,
    `referral_notes`      TEXT                NULL DEFAULT NULL,
    `record_status`       ENUM(
                              'draft',
                              'finalized',
                              'amended',
                              'cancelled'
                          )                   NOT NULL DEFAULT 'draft',
    `version`             TINYINT UNSIGNED    NOT NULL DEFAULT 1,
    `amended_from_id`     BIGINT UNSIGNED     NULL DEFAULT NULL,  -- self-reference
    `amendment_reason`    TEXT                NULL DEFAULT NULL,
    `created_at`          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_medical_records_ref`         (`visit_reference`),
    KEY `idx_mr_patient`                        (`patient_id`),
    KEY `idx_mr_doctor`                         (`doctor_id`),
    KEY `idx_mr_facility`                       (`facility_id`),
    KEY `idx_mr_visit_date`                     (`visit_date`),
    KEY `idx_mr_patient_date`                   (`patient_id`, `visit_date`),
    KEY `idx_mr_status`                         (`record_status`),
    KEY `idx_mr_amended_from`                   (`amended_from_id`),
    CONSTRAINT `fk_mr_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_mr_doctor`
        FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_mr_facility`
        FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_mr_department`
        FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_mr_referral`
        FOREIGN KEY (`referral_facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_mr_amended_from`
        FOREIGN KEY (`amended_from_id`) REFERENCES `medical_records` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Clinical encounter records — core of the health passport';


-- =============================================================================
-- 13. DIAGNOSES
--     ICD-10 coded diagnoses linked to medical records
-- =============================================================================
CREATE TABLE `diagnoses` (
    `id`              BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `record_id`       BIGINT UNSIGNED     NOT NULL,
    `patient_id`      BIGINT UNSIGNED     NOT NULL,  -- denormalized for fast query
    `icd10_code`      VARCHAR(10)         NOT NULL,  -- e.g. 'J18.9'
    `icd10_description` VARCHAR(300)      NOT NULL,
    `diagnosis_type`  ENUM(
                          'primary',
                          'secondary',
                          'comorbidity',
                          'differential',
                          'provisional',
                          'confirmed'
                      )                   NOT NULL DEFAULT 'primary',
    `onset_date`      DATE                NULL DEFAULT NULL,
    `resolution_date` DATE                NULL DEFAULT NULL,
    `is_chronic`      TINYINT(1)          NOT NULL DEFAULT 0,
    `is_active`       TINYINT(1)          NOT NULL DEFAULT 1,
    `notes`           TEXT                NULL DEFAULT NULL,
    `created_at`      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_diagnoses_record`    (`record_id`),
    KEY `idx_diagnoses_patient`   (`patient_id`),
    KEY `idx_diagnoses_icd10`     (`icd10_code`),
    KEY `idx_diagnoses_chronic`   (`patient_id`, `is_chronic`, `is_active`),
    CONSTRAINT `fk_diagnoses_record`
        FOREIGN KEY (`record_id`) REFERENCES `medical_records` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_diagnoses_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ICD-10 coded diagnoses per medical record';


-- =============================================================================
-- 14. LABORATORY_RESULTS
--     Lab orders and their results (unified table with order + result lifecycle)
-- =============================================================================
CREATE TABLE `laboratory_results` (
    `id`                BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `patient_id`        BIGINT UNSIGNED     NOT NULL,
    `record_id`         BIGINT UNSIGNED     NULL DEFAULT NULL,   -- linked visit
    `ordering_doctor_id` BIGINT UNSIGNED   NOT NULL,
    `lab_facility_id`   INT UNSIGNED        NOT NULL,
    `order_reference`   VARCHAR(30)         NOT NULL,            -- LAB-20260713-00001
    `order_date`        DATETIME            NOT NULL,
    `priority`          ENUM(
                            'routine',
                            'urgent',
                            'stat'
                        )                   NOT NULL DEFAULT 'routine',
    `order_status`      ENUM(
                            'pending',
                            'specimen_collected',
                            'processing',
                            'resulted',
                            'verified',
                            'cancelled'
                        )                   NOT NULL DEFAULT 'pending',
    `test_code`         VARCHAR(50)         NOT NULL,            -- LOINC / local code
    `test_name`         VARCHAR(200)        NOT NULL,
    `test_category`     VARCHAR(100)        NULL DEFAULT NULL,   -- 'Haematology', 'Biochemistry' etc.
    `specimen_type`     VARCHAR(80)         NULL DEFAULT NULL,   -- 'Blood (EDTA)', 'Urine'
    `specimen_collected_at` DATETIME        NULL DEFAULT NULL,
    `result_value`      TEXT                NULL DEFAULT NULL,   -- encrypted at app layer
    `result_unit`       VARCHAR(50)         NULL DEFAULT NULL,
    `reference_range`   VARCHAR(150)        NULL DEFAULT NULL,   -- e.g. '3.8 - 5.0 mmol/L'
    `interpretation`    ENUM(
                            'normal',
                            'low',
                            'high',
                            'critical_low',
                            'critical_high',
                            'abnormal',
                            'inconclusive'
                        )                   NULL DEFAULT NULL,
    `result_notes`      TEXT                NULL DEFAULT NULL,   -- encrypted
    `clinical_notes`    TEXT                NULL DEFAULT NULL,   -- from ordering doctor, encrypted
    `performed_by`      BIGINT UNSIGNED     NULL DEFAULT NULL,   -- lab staff user_id
    `verified_by`       BIGINT UNSIGNED     NULL DEFAULT NULL,   -- senior lab staff
    `result_date`       DATETIME            NULL DEFAULT NULL,
    `report_file_path`  VARCHAR(400)        NULL DEFAULT NULL,   -- encrypted PDF path
    `created_at`        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_lab_order_reference`     (`order_reference`),
    KEY `idx_lab_patient`                   (`patient_id`),
    KEY `idx_lab_record`                    (`record_id`),
    KEY `idx_lab_doctor`                    (`ordering_doctor_id`),
    KEY `idx_lab_facility`                  (`lab_facility_id`),
    KEY `idx_lab_status`                    (`order_status`),
    KEY `idx_lab_priority`                  (`priority`, `order_status`),
    KEY `idx_lab_order_date`                (`order_date`),
    KEY `idx_lab_interpretation`            (`interpretation`),
    CONSTRAINT `fk_lab_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_lab_record`
        FOREIGN KEY (`record_id`) REFERENCES `medical_records` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_lab_ordering_doctor`
        FOREIGN KEY (`ordering_doctor_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_lab_facility`
        FOREIGN KEY (`lab_facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_lab_performed_by`
        FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_lab_verified_by`
        FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Lab test orders and results in a single lifecycle table';


-- =============================================================================
-- 15. PRESCRIPTIONS
--     Prescription header — one prescription per visit/encounter
-- =============================================================================
CREATE TABLE `prescriptions` (
    `id`                  BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `patient_id`          BIGINT UNSIGNED     NOT NULL,
    `prescriber_id`       BIGINT UNSIGNED     NOT NULL,   -- FK → users.id (doctor)
    `record_id`           BIGINT UNSIGNED     NULL DEFAULT NULL,
    `facility_id`         INT UNSIGNED        NOT NULL,
    `rx_reference`        VARCHAR(30)         NOT NULL,   -- RX-20260713-00001
    `prescribed_date`     DATE                NOT NULL,
    `valid_until`         DATE                NOT NULL,   -- typically 30-90 days
    `status`              ENUM(
                              'active',
                              'partially_dispensed',
                              'fully_dispensed',
                              'cancelled',
                              'expired'
                          )                   NOT NULL DEFAULT 'active',
    `diagnosis_summary`   VARCHAR(300)        NULL DEFAULT NULL,
    `special_instructions` TEXT               NULL DEFAULT NULL,
    `dispensed_by`        BIGINT UNSIGNED     NULL DEFAULT NULL,  -- pharmacist
    `dispensed_at`        DATETIME            NULL DEFAULT NULL,
    `dispense_facility_id` INT UNSIGNED       NULL DEFAULT NULL,
    `cancelled_by`        BIGINT UNSIGNED     NULL DEFAULT NULL,
    `cancelled_at`        DATETIME            NULL DEFAULT NULL,
    `cancellation_reason` VARCHAR(300)        NULL DEFAULT NULL,
    `created_at`          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rx_reference`                (`rx_reference`),
    KEY `idx_rx_patient`                        (`patient_id`),
    KEY `idx_rx_prescriber`                     (`prescriber_id`),
    KEY `idx_rx_facility`                       (`facility_id`),
    KEY `idx_rx_status`                         (`status`),
    KEY `idx_rx_patient_status`                 (`patient_id`, `status`),
    KEY `idx_rx_valid_until`                    (`valid_until`),
    CONSTRAINT `fk_rx_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_rx_prescriber`
        FOREIGN KEY (`prescriber_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_rx_record`
        FOREIGN KEY (`record_id`) REFERENCES `medical_records` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_rx_facility`
        FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_rx_dispensed_by`
        FOREIGN KEY (`dispensed_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_rx_dispense_facility`
        FOREIGN KEY (`dispense_facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_rx_cancelled_by`
        FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Prescription headers — each row is one prescription slip';


-- =============================================================================
-- 16. PRESCRIPTION_ITEMS
--     Individual drug line items on a prescription
-- =============================================================================
CREATE TABLE `prescription_items` (
    `id`                    BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `prescription_id`       BIGINT UNSIGNED     NOT NULL,
    `drug_name`             VARCHAR(200)        NOT NULL,
    `drug_code`             VARCHAR(60)         NULL DEFAULT NULL,  -- Ghana Essential Medicines List code
    `brand_name`            VARCHAR(150)        NULL DEFAULT NULL,
    `strength`              VARCHAR(80)         NOT NULL,           -- e.g. '500mg'
    `dosage_form`           ENUM(
                                'tablet','capsule','syrup','injection',
                                'cream','ointment','drops','inhaler',
                                'suppository','patch','suspension','other'
                            )                   NOT NULL DEFAULT 'tablet',
    `route`                 ENUM(
                                'oral','topical','intravenous','intramuscular',
                                'subcutaneous','inhalation','rectal',
                                'sublingual','ophthalmic','otic','other'
                            )                   NOT NULL DEFAULT 'oral',
    `dose`                  VARCHAR(80)         NOT NULL,           -- e.g. '1 tablet'
    `frequency`             VARCHAR(100)        NOT NULL,           -- e.g. 'Twice daily (BD)'
    `duration_days`         SMALLINT UNSIGNED   NOT NULL,
    `quantity_prescribed`   SMALLINT UNSIGNED   NOT NULL,
    `quantity_dispensed`    SMALLINT UNSIGNED   NOT NULL DEFAULT 0,
    `refills_allowed`       TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    `refills_used`          TINYINT UNSIGNED    NOT NULL DEFAULT 0,
    `special_instructions`  TEXT                NULL DEFAULT NULL,
    `is_controlled`         TINYINT(1)          NOT NULL DEFAULT 0,  -- Schedule I-V
    `created_at`            TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_rx_items_prescription` (`prescription_id`),
    KEY `idx_rx_items_drug`         (`drug_name`(50)),
    CONSTRAINT `fk_rx_items_prescription`
        FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `chk_rx_qty_dispensed`
        CHECK (`quantity_dispensed` <= `quantity_prescribed`),
    CONSTRAINT `chk_rx_refills_used`
        CHECK (`refills_used` <= `refills_allowed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Individual drug line items per prescription';


-- =============================================================================
-- 17. ACCESS_REQUESTS
--     Consent requests from providers to access patient records
-- =============================================================================
CREATE TABLE `access_requests` (
    `id`              BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `patient_id`      BIGINT UNSIGNED     NOT NULL,
    `requested_by`    BIGINT UNSIGNED     NOT NULL,   -- provider user_id
    `facility_id`     INT UNSIGNED        NOT NULL,
    `request_type`    ENUM(
                          'full_record',
                          'medical_records',
                          'lab_results',
                          'prescriptions',
                          'vaccinations',
                          'emergency_only'
                      )                   NOT NULL,
    `purpose`         VARCHAR(500)        NOT NULL,
    `status`          ENUM(
                          'pending',
                          'approved',
                          'rejected',
                          'expired',
                          'revoked'
                      )                   NOT NULL DEFAULT 'pending',
    `access_duration_hours` SMALLINT UNSIGNED NOT NULL DEFAULT 24,
    `expires_at`      TIMESTAMP           NULL DEFAULT NULL,
    `responded_at`    TIMESTAMP           NULL DEFAULT NULL,
    `response_note`   VARCHAR(500)        NULL DEFAULT NULL,
    `created_at`      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_ar_patient`          (`patient_id`),
    KEY `idx_ar_requested_by`     (`requested_by`),
    KEY `idx_ar_status`           (`status`),
    KEY `idx_ar_patient_status`   (`patient_id`, `status`),
    CONSTRAINT `fk_ar_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_ar_requested_by`
        FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_ar_facility`
        FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Patient data access consent requests from providers';


-- =============================================================================
-- 18. ACCESS_LOGS
--     Immutable log of every record access event
-- =============================================================================
CREATE TABLE `access_logs` (
    `id`              BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `user_id`         BIGINT UNSIGNED     NOT NULL,
    `patient_id`      BIGINT UNSIGNED     NOT NULL,
    `access_request_id` BIGINT UNSIGNED   NULL DEFAULT NULL,  -- linked consent
    `resource_type`   ENUM(
                          'medical_record',
                          'lab_result',
                          'prescription',
                          'vaccination',
                          'allergy',
                          'full_profile',
                          'qr_scan'
                      )                   NOT NULL,
    `resource_id`     BIGINT UNSIGNED     NULL DEFAULT NULL,
    `action`          ENUM(
                          'view',
                          'download',
                          'print',
                          'export'
                      )                   NOT NULL DEFAULT 'view',
    `access_method`   ENUM(
                          'portal',
                          'api',
                          'qr_scan',
                          'emergency'
                      )                   NOT NULL DEFAULT 'portal',
    `ip_address`      VARCHAR(45)         NOT NULL,
    `user_agent`      VARCHAR(500)        NULL DEFAULT NULL,
    `created_at`      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_al_user`             (`user_id`),
    KEY `idx_al_patient`          (`patient_id`),
    KEY `idx_al_patient_date`     (`patient_id`, `created_at`),
    KEY `idx_al_resource`         (`resource_type`, `resource_id`),
    CONSTRAINT `fk_al_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_al_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_al_access_request`
        FOREIGN KEY (`access_request_id`) REFERENCES `access_requests` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Immutable record of every patient data access event';


-- =============================================================================
-- 19. QR_TOKENS
--     HMAC-signed QR tokens for patient identification
-- =============================================================================
CREATE TABLE `qr_tokens` (
    `id`            BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `patient_id`    BIGINT UNSIGNED     NOT NULL,
    `token`         VARCHAR(128)        NOT NULL,           -- HMAC-SHA256 signed token
    `token_hash`    CHAR(64)            NOT NULL,           -- SHA-256 of token for lookup
    `purpose`       ENUM(
                        'identification',
                        'emergency_access',
                        'facility_checkin',
                        'appointment'
                    )                   NOT NULL DEFAULT 'identification',
    `is_active`     TINYINT(1)          NOT NULL DEFAULT 1,
    `scan_count`    INT UNSIGNED        NOT NULL DEFAULT 0,
    `max_scans`     INT UNSIGNED        NULL DEFAULT NULL,  -- NULL = unlimited
    `expires_at`    TIMESTAMP           NOT NULL,
    `last_scanned_at` TIMESTAMP         NULL DEFAULT NULL,
    `last_scanned_by` BIGINT UNSIGNED   NULL DEFAULT NULL,
    `created_at`    TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_qr_token_hash`   (`token_hash`),
    KEY `idx_qr_patient`            (`patient_id`),
    KEY `idx_qr_active`             (`patient_id`, `is_active`, `expires_at`),
    CONSTRAINT `fk_qr_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_qr_last_scanned_by`
        FOREIGN KEY (`last_scanned_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='QR code tokens for patient identification and emergency access';


-- =============================================================================
-- 20. NOTIFICATIONS
--     In-app and push/SMS/email notification queue
-- =============================================================================
CREATE TABLE `notifications` (
    `id`              BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `user_id`         BIGINT UNSIGNED     NOT NULL,  -- recipient
    `triggered_by`    BIGINT UNSIGNED     NULL DEFAULT NULL,  -- actor (system = NULL)
    `type`            ENUM(
                          'appointment_reminder',
                          'lab_result_ready',
                          'prescription_ready',
                          'access_request',
                          'access_granted',
                          'access_revoked',
                          'record_created',
                          'qr_scanned',
                          'account_alert',
                          'system_message',
                          'vaccination_due'
                      )                   NOT NULL,
    `channel`         ENUM(
                          'in_app',
                          'email',
                          'sms',
                          'push'
                      )                   NOT NULL DEFAULT 'in_app',
    `title`           VARCHAR(200)        NOT NULL,
    `body`            TEXT                NOT NULL,
    `data`            JSON                NULL DEFAULT NULL,  -- contextual payload
    `is_read`         TINYINT(1)          NOT NULL DEFAULT 0,
    `read_at`         TIMESTAMP           NULL DEFAULT NULL,
    `sent_at`         TIMESTAMP           NULL DEFAULT NULL,
    `failed_at`       TIMESTAMP           NULL DEFAULT NULL,
    `failure_reason`  VARCHAR(300)        NULL DEFAULT NULL,
    `created_at`      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_notif_user`          (`user_id`),
    KEY `idx_notif_unread`        (`user_id`, `is_read`, `created_at`),
    KEY `idx_notif_type`          (`type`),
    CONSTRAINT `fk_notif_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_notif_triggered_by`
        FOREIGN KEY (`triggered_by`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='System and user notifications queue';


-- =============================================================================
-- 21. AUDIT_LOGS
--     Immutable system-wide audit trail — APPEND ONLY, never delete
-- =============================================================================
CREATE TABLE `audit_logs` (
    `id`              BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `user_id`         BIGINT UNSIGNED     NULL DEFAULT NULL,  -- NULL for system events
    `patient_id`      BIGINT UNSIGNED     NULL DEFAULT NULL,
    `session_id`      VARCHAR(64)         NULL DEFAULT NULL,
    `action`          VARCHAR(100)        NOT NULL,
    -- Action verbs: CREATE_RECORD, VIEW_RECORD, AMEND_RECORD, DELETE_USER,
    -- LOGIN_SUCCESS, LOGIN_FAILED, LOGOUT, CHANGE_PASSWORD, GRANT_ACCESS,
    -- REVOKE_ACCESS, DISPENSE_RX, SUBMIT_LAB_RESULT, etc.
    `resource_type`   VARCHAR(80)         NULL DEFAULT NULL,
    `resource_id`     BIGINT              NULL DEFAULT NULL,
    `old_value`       JSON                NULL DEFAULT NULL,  -- before state (sensitive fields masked)
    `new_value`       JSON                NULL DEFAULT NULL,  -- after state
    `ip_address`      VARCHAR(45)         NOT NULL DEFAULT '0.0.0.0',
    `user_agent`      VARCHAR(500)        NULL DEFAULT NULL,
    `request_method`  CHAR(7)             NULL DEFAULT NULL,
    `endpoint`        VARCHAR(300)        NULL DEFAULT NULL,
    `http_status`     SMALLINT UNSIGNED   NULL DEFAULT NULL,
    `metadata`        JSON                NULL DEFAULT NULL,  -- additional context
    `severity`        ENUM(
                          'info',
                          'warning',
                          'critical',
                          'security'
                      )                   NOT NULL DEFAULT 'info',
    `created_at`      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    KEY `idx_al2_user`             (`user_id`, `created_at`),
    KEY `idx_al2_patient`          (`patient_id`, `created_at`),
    KEY `idx_al2_action`           (`action`),
    KEY `idx_al2_severity`         (`severity`, `created_at`),
    KEY `idx_al2_resource`         (`resource_type`, `resource_id`),
    CONSTRAINT `fk_al2_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_al2_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Immutable system-wide audit trail — never truncate or delete rows';


-- =============================================================================
-- 22. PATIENT_CONSENTS
--     Explicit patient consent records for data sharing
-- =============================================================================
CREATE TABLE `patient_consents` (
    `id`                BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `patient_id`        BIGINT UNSIGNED     NOT NULL,
    `granted_to_user_id` BIGINT UNSIGNED   NULL DEFAULT NULL,  -- specific provider
    `granted_to_role_id` TINYINT UNSIGNED  NULL DEFAULT NULL,  -- entire role class
    `facility_id`       INT UNSIGNED        NULL DEFAULT NULL,
    `scope`             JSON                NOT NULL,
    -- Array: ["medical_records","lab_results","prescriptions","vaccinations","allergies"]
    `purpose`           VARCHAR(500)        NOT NULL,
    `is_active`         TINYINT(1)          NOT NULL DEFAULT 1,
    `granted_at`        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at`        TIMESTAMP           NULL DEFAULT NULL,
    `revoked_at`        TIMESTAMP           NULL DEFAULT NULL,
    `revoke_reason`     VARCHAR(300)        NULL DEFAULT NULL,

    PRIMARY KEY (`id`),
    KEY `idx_pc_patient`          (`patient_id`),
    KEY `idx_pc_user`             (`granted_to_user_id`),
    KEY `idx_pc_active`           (`patient_id`, `is_active`, `expires_at`),
    CONSTRAINT `fk_pc_patient`
        FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_pc_granted_to_user`
        FOREIGN KEY (`granted_to_user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_pc_granted_to_role`
        FOREIGN KEY (`granted_to_role_id`) REFERENCES `roles` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_pc_facility`
        FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `chk_pc_grantor`
        CHECK (
            `granted_to_user_id` IS NOT NULL
            OR `granted_to_role_id` IS NOT NULL
            OR `facility_id` IS NOT NULL
        )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Patient data sharing consents — governs provider access';


-- =============================================================================
-- 23. TOKENS
--     Auth tokens: refresh, password-reset, email-verify
-- =============================================================================
CREATE TABLE `tokens` (
    `id`          BIGINT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `user_id`     BIGINT UNSIGNED     NOT NULL,
    `token_hash`  CHAR(64)            NOT NULL,  -- SHA-256 of raw token
    `type`        ENUM(
                      'refresh',
                      'password_reset',
                      'email_verify',
                      'mfa_backup'
                  )                   NOT NULL,
    `expires_at`  TIMESTAMP           NOT NULL,
    `used_at`     TIMESTAMP           NULL DEFAULT NULL,
    `revoked_at`  TIMESTAMP           NULL DEFAULT NULL,
    `ip_address`  VARCHAR(45)         NULL DEFAULT NULL,
    `user_agent`  VARCHAR(500)        NULL DEFAULT NULL,
    `created_at`  TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tokens_hash`     (`token_hash`),
    KEY `idx_tokens_user_type`      (`user_id`, `type`),
    KEY `idx_tokens_expires`        (`expires_at`),
    CONSTRAINT `fk_tokens_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Auth token store: refresh, password-reset, email-verification';


-- =============================================================================
-- RESTORE FK CHECKS
-- =============================================================================
SET FOREIGN_KEY_CHECKS = 1;


-- =============================================================================
-- =============================================================================
-- SEED DATA
-- =============================================================================
-- =============================================================================


-- ─── Regions ─────────────────────────────────────────────────────────────────
INSERT INTO `regions` (`name`, `code`, `capital`) VALUES
('Greater Accra',       'GAR', 'Accra'),
('Ashanti',             'ASH', 'Kumasi'),
('Western',             'WES', 'Sekondi-Takoradi'),
('Central',             'CEN', 'Cape Coast'),
('Eastern',             'EAS', 'Koforidua'),
('Volta',               'VOL', 'Ho'),
('Northern',            'NOR', 'Tamale'),
('Upper East',          'UPE', 'Bolgatanga'),
('Upper West',          'UPW', 'Wa'),
('Brong-Ahafo',         'BAH', 'Sunyani'),
('Bono East',           'BOE', 'Techiman'),
('Ahafo',               'AHF', 'Goaso'),
('Western North',       'WEN', 'Sefwi Wiawso'),
('Oti',                 'OTI', 'Dambai'),
('Savannah',            'SAV', 'Damongo'),
('North East',          'NOE', 'Nalerigu');


-- ─── Roles ───────────────────────────────────────────────────────────────────
INSERT INTO `roles` (`id`, `name`, `display_name`, `description`) VALUES
(1, 'patient',         'Patient',                'Registered patients accessing their own health passport'),
(2, 'doctor',          'Doctor / Clinician',     'Licensed physicians who create and manage clinical records'),
(3, 'lab_staff',       'Laboratory Staff',       'Lab technicians who process orders and enter results'),
(4, 'pharmacist',      'Pharmacist',             'Licensed pharmacists who verify and dispense prescriptions'),
(5, 'hospital_admin',  'Hospital Administrator', 'Facility-level administrators managing staff and reports'),
(6, 'system_admin',    'System Administrator',   'Platform-wide superuser for MediPass Ghana operations');


-- ─── Permissions ─────────────────────────────────────────────────────────────
INSERT INTO `permissions` (`resource`, `action`, `description`) VALUES
-- Medical Records
('medical_record',  'create',  'Create a new clinical record'),
('medical_record',  'read',    'View a clinical record'),
('medical_record',  'update',  'Amend/update a clinical record'),
('medical_record',  'delete',  'Soft-delete a draft record'),
('medical_record',  'export',  'Export record as PDF'),
-- Diagnoses
('diagnosis',       'create',  'Add a diagnosis to a record'),
('diagnosis',       'read',    'View diagnoses'),
('diagnosis',       'update',  'Edit a diagnosis'),
-- Lab Results
('lab_result',      'create',  'Submit a lab result'),
('lab_result',      'read',    'View lab results'),
('lab_result',      'verify',  'Verify/sign off a lab result'),
('lab_result',      'export',  'Export lab results as PDF'),
-- Prescriptions
('prescription',    'create',  'Issue a new prescription'),
('prescription',    'read',    'View a prescription'),
('prescription',    'update',  'Amend a prescription'),
('prescription',    'dispense','Mark prescription as dispensed'),
-- Allergies
('allergy',         'create',  'Record a new allergy'),
('allergy',         'read',    'View allergies'),
('allergy',         'update',  'Update allergy status'),
-- Vaccinations
('vaccination',     'create',  'Record vaccination'),
('vaccination',     'read',    'View vaccination history'),
-- Patient Profile
('patient_profile', 'read',    'View patient profile'),
('patient_profile', 'update',  'Update patient profile'),
-- Consents
('consent',         'create',  'Grant data access consent'),
('consent',         'read',    'View consent records'),
('consent',         'delete',  'Revoke a consent'),
-- User Management
('user',            'create',  'Create user accounts'),
('user',            'read',    'View user accounts'),
('user',            'update',  'Update user accounts'),
('user',            'delete',  'Deactivate user accounts'),
-- Facility Management
('facility',        'create',  'Register a new facility'),
('facility',        'read',    'View facility information'),
('facility',        'update',  'Update facility details'),
-- Audit Logs
('audit_log',       'read',    'View audit log entries'),
('audit_log',       'export',  'Export audit logs'),
-- System Stats
('system_stats',    'read',    'View system-wide statistics'),
-- QR Tokens
('qr_token',        'create',  'Generate a QR token'),
('qr_token',        'read',    'Scan / validate a QR token');


-- ─── Role → Permission Matrix ─────────────────────────────────────────────────
-- PATIENT (role_id=1)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `id` FROM `permissions`
WHERE (`resource`, `action`) IN (
    ('medical_record',  'read'),
    ('medical_record',  'export'),
    ('diagnosis',       'read'),
    ('lab_result',      'read'),
    ('lab_result',      'export'),
    ('prescription',    'read'),
    ('allergy',         'read'),
    ('vaccination',     'read'),
    ('patient_profile', 'read'),
    ('patient_profile', 'update'),
    ('consent',         'create'),
    ('consent',         'read'),
    ('consent',         'delete'),
    ('qr_token',        'create')
);

-- DOCTOR (role_id=2)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, `id` FROM `permissions`
WHERE (`resource`, `action`) IN (
    ('medical_record',  'create'),
    ('medical_record',  'read'),
    ('medical_record',  'update'),
    ('medical_record',  'export'),
    ('diagnosis',       'create'),
    ('diagnosis',       'read'),
    ('diagnosis',       'update'),
    ('lab_result',      'read'),
    ('lab_result',      'export'),
    ('prescription',    'create'),
    ('prescription',    'read'),
    ('prescription',    'update'),
    ('allergy',         'create'),
    ('allergy',         'read'),
    ('allergy',         'update'),
    ('vaccination',     'create'),
    ('vaccination',     'read'),
    ('patient_profile', 'read'),
    ('qr_token',        'read')
);

-- LAB STAFF (role_id=3)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, `id` FROM `permissions`
WHERE (`resource`, `action`) IN (
    ('lab_result',      'create'),
    ('lab_result',      'read'),
    ('lab_result',      'verify'),
    ('lab_result',      'export'),
    ('patient_profile', 'read'),
    ('qr_token',        'read')
);

-- PHARMACIST (role_id=4)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 4, `id` FROM `permissions`
WHERE (`resource`, `action`) IN (
    ('prescription',    'read'),
    ('prescription',    'dispense'),
    ('allergy',         'read'),
    ('patient_profile', 'read'),
    ('qr_token',        'read')
);

-- HOSPITAL ADMIN (role_id=5)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 5, `id` FROM `permissions`
WHERE (`resource`, `action`) IN (
    ('user',            'create'),
    ('user',            'read'),
    ('user',            'update'),
    ('user',            'delete'),
    ('patient_profile', 'read'),
    ('facility',        'read'),
    ('facility',        'update'),
    ('audit_log',       'read'),
    ('audit_log',       'export'),
    ('medical_record',  'read'),
    ('lab_result',      'read'),
    ('prescription',    'read')
);

-- SYSTEM ADMIN (role_id=6) — all permissions
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 6, `id` FROM `permissions`;


-- ─── Facilities (5 sample facilities) ────────────────────────────────────────
INSERT INTO `facilities`
    (`region_id`,`name`,`type`,`district`,`address`,`gps_location`,
     `phone_primary`,`email`,`accreditation_no`,`nhia_registered`,`is_active`)
VALUES
(1, 'Korle Bu Teaching Hospital',        'hospital',    'Accra Metropolitan',
    'Guggisberg Avenue, Korle Bu, Accra',  'GA-184-9921',
    '+233302665401', 'info@kbth.gov.gh',    'GHS-H-001-2005', 1, 1),

(2, 'Komfo Anokye Teaching Hospital',    'hospital',    'Kumasi Metropolitan',
    'Hospital Road, Kumasi',               'AK-039-4124',
    '+233322022301', 'info@kath.gov.gh',    'GHS-H-002-2005', 1, 1),

(3, 'Ridge Hospital',                    'hospital',    'Accra Metropolitan',
    'Castle Road, Ridge, Accra',           'GA-144-1001',
    '+233302684900', 'ridge@ghsmail.org',   'GHS-H-003-2007', 1, 1),

(1, 'MediPath Diagnostics Lab',          'laboratory',  'Tema Metropolitan',
    '14 Meridian Avenue, Community 1, Tema','GA-391-5577',
    '+233303306220', 'lab@medipath.com.gh', 'GHS-L-101-2018', 1, 1),

(2, 'PharmaPlus Community Pharmacy',     'pharmacy',    'Oforikrom',
    'Santasi Road, Kumasi',               'AK-117-7832',
    '+233322048770', 'info@pharmaplus.gh', 'GHS-P-201-2020', 1, 1);


-- ─── Departments ─────────────────────────────────────────────────────────────
INSERT INTO `departments` (`facility_id`,`name`,`code`,`is_active`) VALUES
(1,'Outpatient Department',         'OPD',   1),
(1,'Accident & Emergency',          'A&E',   1),
(1,'Internal Medicine',             'IM',    1),
(1,'Obstetrics & Gynaecology',      'OBG',   1),
(1,'Paediatrics',                   'PAEDS', 1),
(1,'Cardiology',                    'CARD',  1),
(2,'Outpatient Department',         'OPD',   1),
(2,'Orthopaedics & Trauma',         'ORTH',  1),
(2,'Urology',                       'URO',   1),
(3,'General Practice',              'GP',    1),
(3,'Maternal & Child Health',       'MCH',   1);


-- ─── Users (1 per role + patients) ───────────────────────────────────────────
-- Passwords are all: MediPass@2026!
-- bcrypt hash (cost 12) of 'MediPass@2026!'
-- Generated with: password_hash('MediPass@2026!', PASSWORD_BCRYPT, ['cost'=>12])
SET @pw = '$2y$12$9zHMiUHb4Wr4JM6xOkdXtOVFl2RPCM0t8kEpTq3KqX4IFg0rLmSHe';

INSERT INTO `users`
    (`role_id`,`facility_id`,`medipass_id`,`first_name`,`last_name`,
     `email`,`phone`,`password_hash`,`is_active`,`is_verified`,`email_verified_at`)
VALUES
-- System Admin
(6, NULL, 'MED-SA-000001', 'Kwame',   'Mensah',    'admin@medipass.gh',          '+233244000001', @pw, 1, 1, NOW()),
-- Hospital Admin (Korle Bu)
(5, 1,    'MED-HA-000002', 'Abena',   'Boateng',   'habena@korlebu.gh',          '+233244000002', @pw, 1, 1, NOW()),
-- Doctor 1 (Korle Bu)
(2, 1,    'MED-DR-000003', 'Kofi',    'Asante',    'dr.asante@korlebu.gh',       '+233244000003', @pw, 1, 1, NOW()),
-- Doctor 2 (KATH)
(2, 2,    'MED-DR-000004', 'Ama',     'Owusu',     'dr.owusu@kath.gh',           '+233244000004', @pw, 1, 1, NOW()),
-- Lab Staff (MediPath)
(3, 4,    'MED-LS-000005', 'Yaw',     'Darko',     'yaw.darko@medipath.com.gh',  '+233244000005', @pw, 1, 1, NOW()),
-- Pharmacist (PharmaPlus)
(4, 5,    'MED-PH-000006', 'Akosua',  'Frimpong',  'akosua@pharmaplus.gh',       '+233244000006', @pw, 1, 1, NOW()),
-- Patient 1
(1, NULL, 'MED-PT-000007', 'Kweku',   'Adjei',     'kweku.adjei@gmail.com',      '+233244000007', @pw, 1, 1, NOW()),
-- Patient 2
(1, NULL, 'MED-PT-000008', 'Adwoa',   'Nyarko',    'adwoa.nyarko@yahoo.com',     '+233244000008', @pw, 1, 1, NOW()),
-- Patient 3
(1, NULL, 'MED-PT-000009', 'Fiifi',   'Barimah',   'fiifi.b@hotmail.com',        '+233244000009', @pw, 1, 1, NOW());


-- ─── Doctors ─────────────────────────────────────────────────────────────────
INSERT INTO `doctors`
    (`user_id`,`department_id`,`medical_license_no`,`specialty`,`sub_specialty`,
     `qualification`,`years_experience`,`is_accepting_patients`)
VALUES
(3, 3, 'GMDC-DR-2018-4421', 'Internal Medicine', 'Endocrinology',
    'MBChB (UG), FGCP', 8, 1),
(4, 7, 'GMDC-DR-2015-3190', 'General Practice',  NULL,
    'MBChB (KNUST)', 11, 1);


-- ─── Patients ─────────────────────────────────────────────────────────────────
INSERT INTO `patients`
    (`user_id`,`national_id`,`nhis_number`,`nhis_expiry`,`date_of_birth`,`gender`,
     `blood_type`,`marital_status`,`occupation`,`address`,`region_id`,`district`,
     `primary_facility_id`,`emergency_contact`)
VALUES
(7, 'GHA-200190123-4',  'NHIS-AC-01-2345678', '2027-06-30',
    '1990-03-15', 'male',   'O+',  'married',  'Teacher',
    '12 Achimota Close, Accra', 1, 'Accra Metropolitan', 1,
    '{"name":"Esi Adjei","phone":"+233244111001","relationship":"Spouse","address":"Same"}'),

(8, 'GHA-199508876-2',  'NHIS-ASH-02-7654321', '2026-12-31',
    '1995-11-22', 'female', 'A+',  'single',   'Nurse',
    '5 Adum Road, Kumasi', 2, 'Kumasi Metropolitan', 2,
    '{"name":"Kofi Nyarko","phone":"+233244222002","relationship":"Father","address":"Same"}'),

(9, 'GHA-198702345-6',  'NHIS-WES-03-1122334', '2027-03-31',
    '1987-07-08', 'male',   'B+',  'married',  'Accountant',
    '7 Harbour Road, Takoradi', 3, 'Sekondi-Takoradi Metropolitan', 3,
    '{"name":"Ama Barimah","phone":"+233244333003","relationship":"Wife","address":"Same"}');


-- ─── Allergies ───────────────────────────────────────────────────────────────
INSERT INTO `allergies`
    (`patient_id`,`recorded_by`,`allergen_type`,`allergen_name`,`reaction`,
     `severity`,`onset_date`,`is_active`)
VALUES
(1, 3, 'drug',  'Penicillin',   'Urticaria and angioedema',   'severe',          '2015-04-10', 1),
(1, 3, 'food',  'Shellfish',    'Oral itching, mild hives',   'mild',            '2019-08-01', 1),
(2, 4, 'drug',  'Sulfonamides', 'Maculopapular rash',         'moderate',        '2020-01-15', 1),
(3, 3, 'latex', 'Latex rubber', 'Contact urticaria',          'moderate',        '2021-06-20', 1);


-- ─── Vaccinations ────────────────────────────────────────────────────────────
INSERT INTO `vaccinations`
    (`patient_id`,`administered_by`,`facility_id`,`vaccine_name`,`disease_targeted`,
     `dose_number`,`total_doses`,`batch_number`,`manufacturer`,`administered_date`,
     `next_due_date`,`route`,`site`)
VALUES
(1, 3, 1, 'COVID-19 Vaccine (AstraZeneca)', 'COVID-19',     1, 2, 'AZ-GHA-20210915', 'AstraZeneca',
    '2021-09-15', '2021-10-27', 'intramuscular', 'Left deltoid'),
(1, 3, 1, 'COVID-19 Vaccine (AstraZeneca)', 'COVID-19',     2, 2, 'AZ-GHA-20211027', 'AstraZeneca',
    '2021-10-27', NULL,         'intramuscular', 'Left deltoid'),
(2, 4, 2, 'Yellow Fever Vaccine',           'Yellow Fever', 1, 1, 'YF-GHS-20220310', 'Sanofi Pasteur',
    '2022-03-10', NULL,         'subcutaneous',  'Right upper arm'),
(3, 3, 1, 'Hepatitis B Vaccine',            'Hepatitis B',  3, 3, 'HBV-GHA-20230601','GlaxoSmithKline',
    '2023-06-01', NULL,         'intramuscular', 'Right deltoid');


-- ─── Medical Records ─────────────────────────────────────────────────────────
INSERT INTO `medical_records`
    (`patient_id`,`doctor_id`,`facility_id`,`department_id`,`visit_reference`,
     `visit_date`,`visit_type`,`chief_complaint`,`history_of_illness`,
     `vital_signs`,`clinical_notes`,`treatment_plan`,`record_status`,`follow_up_date`)
VALUES
(1, 3, 1, 3, 'VIS-20260601-00001',
    '2026-06-01', 'outpatient',
    'Persistent fatigue, increased thirst and urination for 3 weeks',
    'Patient reports 3-week history of polyuria, polydipsia and generalised fatigue. Family history of T2DM (father).',
    '{"bp_systolic":138,"bp_diastolic":86,"pulse":82,"temp_c":36.9,"spo2":99,"weight_kg":89,"height_cm":175,"bmi":29.1,"rr":17}',
    'Presentation consistent with possible new-onset Type 2 Diabetes Mellitus. Awaiting FBS and HbA1c.',
    'FBS, HbA1c, lipid profile, urinalysis ordered. Dietary counselling initiated. Review with results in 1 week.',
    'finalized', '2026-06-08'),

(2, 4, 2, 7, 'VIS-20260610-00002',
    '2026-06-10', 'outpatient',
    'Cough, mild fever and throat pain for 5 days',
    'Productive cough with yellowish sputum for 5 days. Fever measured at 38.1°C at home. Mild odynophagia.',
    '{"bp_systolic":118,"bp_diastolic":74,"pulse":94,"temp_c":38.2,"spo2":97,"weight_kg":63,"height_cm":165,"bmi":23.1,"rr":19}',
    'Clinical picture consistent with acute bacterial tonsillitis. No penicillin allergy noted (confirmed). Throat swab ordered.',
    'Prescribed Amoxicillin 500mg TDS x 7 days. Paracetamol 1g TDS PRN fever. Rest advised. Return if not improving.',
    'finalized', '2026-06-17'),

(1, 3, 1, 3, 'VIS-20260608-00003',
    '2026-06-08', 'follow_up',
    'Follow-up for suspected T2DM — lab results review',
    'Patient returns with lab results. FBS = 9.2 mmol/L, HbA1c = 7.8%. Asymptomatic since last visit.',
    '{"bp_systolic":136,"bp_diastolic":84,"pulse":78,"temp_c":36.7,"spo2":99,"weight_kg":89,"height_cm":175,"bmi":29.1,"rr":16}',
    'Lab results confirm Type 2 Diabetes Mellitus. BP borderline elevated — monitor closely. Counselled on lifestyle modification.',
    'Started Metformin 500mg BD with meals. Target HbA1c <7%. Follow-up in 3 months with repeat HbA1c and renal panel.',
    'finalized', '2026-09-08');


-- ─── Diagnoses ───────────────────────────────────────────────────────────────
INSERT INTO `diagnoses`
    (`record_id`,`patient_id`,`icd10_code`,`icd10_description`,
     `diagnosis_type`,`is_chronic`,`is_active`)
VALUES
(1, 1, 'R73.09', 'Other abnormal glucose',                       'provisional', 0, 1),
(2, 2, 'J03.90', 'Acute tonsillitis, unspecified',               'primary',     0, 1),
(3, 1, 'E11.9',  'Type 2 diabetes mellitus without complications','confirmed',   1, 1),
(3, 1, 'I10',    'Essential (primary) hypertension',             'secondary',   1, 1);


-- ─── Laboratory Results ───────────────────────────────────────────────────────
INSERT INTO `laboratory_results`
    (`patient_id`,`record_id`,`ordering_doctor_id`,`lab_facility_id`,
     `order_reference`,`order_date`,`priority`,`order_status`,
     `test_code`,`test_name`,`test_category`,`specimen_type`,
     `specimen_collected_at`,`result_value`,`result_unit`,`reference_range`,
     `interpretation`,`performed_by`,`verified_by`,`result_date`)
VALUES
-- FBS for patient 1
(1, 1, 3, 4, 'LAB-20260601-00001', '2026-06-01 10:30:00', 'routine', 'verified',
    'LOINC-1558-6', 'Fasting Blood Sugar (FBS)', 'Biochemistry', 'Blood (fluoride)',
    '2026-06-02 08:00:00', '9.2', 'mmol/L', '3.9 - 5.5',
    'high', 5, 5, '2026-06-02 13:45:00'),

-- HbA1c for patient 1
(1, 1, 3, 4, 'LAB-20260601-00002', '2026-06-01 10:30:00', 'routine', 'verified',
    'LOINC-4548-4', 'Glycated Haemoglobin (HbA1c)', 'Biochemistry', 'Blood (EDTA)',
    '2026-06-02 08:00:00', '7.8', '%', '< 5.7',
    'high', 5, 5, '2026-06-03 09:00:00'),

-- Lipid Profile for patient 1
(1, 1, 3, 4, 'LAB-20260601-00003', '2026-06-01 10:30:00', 'routine', 'verified',
    'LOINC-2093-3', 'Total Cholesterol', 'Biochemistry', 'Blood (serum)',
    '2026-06-02 08:00:00', '5.3', 'mmol/L', '< 5.2',
    'high', 5, 5, '2026-06-03 10:30:00'),

-- Throat swab for patient 2
(2, 2, 4, 4, 'LAB-20260610-00004', '2026-06-10 11:00:00', 'urgent', 'resulted',
    'LOCAL-THROATSWAB', 'Throat Swab Culture & Sensitivity', 'Microbiology', 'Throat swab',
    '2026-06-10 11:30:00', 'Group A Streptococcus pyogenes isolated. Sensitive to Amoxicillin, Erythromycin.',
    NULL, 'N/A',
    'abnormal', 5, NULL, '2026-06-13 08:00:00');


-- ─── Prescriptions ───────────────────────────────────────────────────────────
INSERT INTO `prescriptions`
    (`patient_id`,`prescriber_id`,`record_id`,`facility_id`,`rx_reference`,
     `prescribed_date`,`valid_until`,`status`,`diagnosis_summary`)
VALUES
(2, 4, 2, 2, 'RX-20260610-00001',
    '2026-06-10', '2026-07-10', 'fully_dispensed',
    'Acute tonsillitis (J03.90)'),

(1, 3, 3, 1, 'RX-20260608-00002',
    '2026-06-08', '2026-09-08', 'active',
    'Type 2 Diabetes Mellitus (E11.9)');


-- ─── Prescription Items ───────────────────────────────────────────────────────
INSERT INTO `prescription_items`
    (`prescription_id`,`drug_name`,`strength`,`dosage_form`,`route`,
     `dose`,`frequency`,`duration_days`,`quantity_prescribed`,`quantity_dispensed`,
     `special_instructions`,`is_controlled`)
VALUES
-- Rx for tonsillitis
(1, 'Amoxicillin',  '500mg',  'capsule', 'oral', '1 capsule', 'Three times daily (TDS)', 7, 21, 21,
    'Take with food. Complete the full course.', 0),
(1, 'Paracetamol',  '1000mg', 'tablet',  'oral', '1 tablet',  'Three times daily when required (TDS PRN)', 7, 21, 21,
    'Do not exceed 4g in 24 hours.', 0),

-- Rx for T2DM
(2, 'Metformin Hydrochloride', '500mg', 'tablet', 'oral', '1 tablet', 'Twice daily (BD) with meals', 90, 180, 0,
    'Take with breakfast and dinner. Monitor for GI side effects in the first 2 weeks.', 0);


-- ─── QR Tokens ───────────────────────────────────────────────────────────────
-- In production these would be HMAC-SHA256 generated tokens; sample static values used here
INSERT INTO `qr_tokens`
    (`patient_id`,`token`,`token_hash`,`purpose`,`is_active`,`expires_at`)
VALUES
(1,
    'medipass.qr.v1.eyJwYXRpZW50IjoxLCJleHAiOjE3ODMwMDAwMDAsInB1ciI6ImlkZW50aWZpY2F0aW9uIn0.dummyhash1',
    SHA2('medipass.qr.v1.patient1.identification.seed1', 256),
    'identification', 1, '2027-01-01 00:00:00'),

(2,
    'medipass.qr.v1.eyJwYXRpZW50IjoyLCJleHAiOjE3ODMwMDAwMDAsInB1ciI6ImlkZW50aWZpY2F0aW9uIn0.dummyhash2',
    SHA2('medipass.qr.v1.patient2.identification.seed2', 256),
    'identification', 1, '2027-01-01 00:00:00'),

(3,
    'medipass.qr.v1.eyJwYXRpZW50IjozLCJleHAiOjE3ODMwMDAwMDAsInB1ciI6ImVtZXJnZW5jeSJ9.dummyhash3',
    SHA2('medipass.qr.v1.patient3.emergency.seed3', 256),
    'emergency_access', 1, '2026-12-31 23:59:59');


-- ─── Access Requests ─────────────────────────────────────────────────────────
INSERT INTO `access_requests`
    (`patient_id`,`requested_by`,`facility_id`,`request_type`,`purpose`,
     `status`,`access_duration_hours`,`expires_at`,`responded_at`)
VALUES
(1, 4, 2, 'medical_records',
    'Patient presenting at KATH for second opinion on diabetes management.',
    'approved', 48, DATE_ADD(NOW(), INTERVAL 48 HOUR), NOW()),

(3, 5, 1, 'full_record',
    'Patient admitted for emergency; need access to allergy and medication history.',
    'approved', 24, DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW());


-- ─── Patient Consents ─────────────────────────────────────────────────────────
INSERT INTO `patient_consents`
    (`patient_id`,`granted_to_user_id`,`granted_to_role_id`,`facility_id`,
     `scope`,`purpose`,`is_active`,`expires_at`)
VALUES
-- Patient 1 grants Doctor Asante access
(1, 3, NULL, 1,
    '["medical_records","lab_results","prescriptions","allergies","vaccinations"]',
    'Primary care physician at Korle Bu — ongoing care',
    1, '2027-06-30 23:59:59'),

-- Patient 1 grants KATH access for second opinion
(1, NULL, NULL, 2,
    '["medical_records","lab_results"]',
    'Second opinion consultation at KATH',
    1, DATE_ADD(NOW(), INTERVAL 48 HOUR)),

-- Patient 3 grants emergency access to all doctors
(3, NULL, 2, NULL,
    '["allergies","medical_records","vaccinations"]',
    'Emergency access consent — standing order',
    1, '2027-12-31 23:59:59');


-- ─── Notifications ────────────────────────────────────────────────────────────
INSERT INTO `notifications`
    (`user_id`,`triggered_by`,`type`,`channel`,`title`,`body`,`is_read`)
VALUES
-- Notify patient 1 that lab results are ready
(7, NULL, 'lab_result_ready', 'in_app',
    'Lab Results Available',
    'Your Fasting Blood Sugar and HbA1c results from MediPath Diagnostics are now available. Please log in to view them.',
    0),

-- Notify patient 1 of access request from KATH
(7, 4, 'access_request', 'in_app',
    'Access Request from KATH',
    'Dr. Ama Owusu at Komfo Anokye Teaching Hospital has requested access to your medical records for a consultation.',
    1),

-- Notify patient 2 of prescription ready
(8, NULL, 'prescription_ready', 'in_app',
    'Prescription Dispensed',
    'Your prescription RX-20260610-00001 has been fully dispensed at PharmaPlus Community Pharmacy.',
    1),

-- Notify doctor of critical lab result
(3, NULL, 'lab_result_ready', 'in_app',
    'Critical: Lab Results Ready for Review',
    'Lab results for patient Kweku Adjei (MED-PT-000007) require your review. Total Cholesterol is borderline elevated.',
    0);


-- ─── Audit Logs (sample security & access events) ─────────────────────────────
INSERT INTO `audit_logs`
    (`user_id`,`patient_id`,`action`,`resource_type`,`resource_id`,
     `ip_address`,`request_method`,`endpoint`,`http_status`,`severity`)
VALUES
(1,  NULL, 'LOGIN_SUCCESS',      NULL, NULL, '196.216.24.1',  'POST', '/api/v1/auth/login',                     200, 'info'),
(3,  NULL, 'LOGIN_SUCCESS',      NULL, NULL, '41.66.3.102',   'POST', '/api/v1/auth/login',                     200, 'info'),
(3,  1,    'VIEW_MEDICAL_RECORD','medical_record', 1, '41.66.3.102', 'GET', '/api/v1/patients/1/records',       200, 'info'),
(3,  1,    'CREATE_LAB_ORDER',   'lab_result',     1, '41.66.3.102', 'POST','/api/v1/patients/1/lab-orders',    201, 'info'),
(5,  1,    'SUBMIT_LAB_RESULT',  'lab_result',     1, '41.203.18.5','POST', '/api/v1/lab/orders/1/results',     201, 'info'),
(4,  2,    'CREATE_PRESCRIPTION','prescription',   2, '197.255.62.3','POST','/api/v1/patients/2/prescriptions', 201, 'info'),
(6,  3,    'DISPENSE_RX',        'prescription',   1, '197.255.62.3','POST','/api/v1/pharmacy/prescriptions/1/dispense', 200, 'info'),
(2,  NULL, 'LOGIN_FAILED',       NULL, NULL, '196.1.10.99',   'POST', '/api/v1/auth/login',                     401, 'warning'),
(1,  NULL, 'USER_DEACTIVATED',   'user',           NULL,'196.216.24.1','PUT','/api/v1/admin/users/3/status',    200, 'critical');


-- =============================================================================
-- UTILITY: VIEWS
-- Pre-built views for common queries used by the application layer
-- =============================================================================

-- Active patients with key health summary
CREATE OR REPLACE VIEW `vw_patient_summary` AS
    SELECT
        p.id                AS patient_id,
        u.medipass_id,
        u.first_name,
        u.last_name,
        u.email,
        u.phone,
        p.nhis_number,
        p.date_of_birth,
        TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) AS age_years,
        p.gender,
        p.blood_type,
        r.name              AS region_name,
        p.district,
        f.name              AS primary_facility_name,
        (SELECT COUNT(*) FROM `medical_records` mr WHERE mr.patient_id = p.id)          AS total_records,
        (SELECT COUNT(*) FROM `allergies`       al WHERE al.patient_id = p.id AND al.is_active = 1) AS active_allergies,
        (SELECT COUNT(*) FROM `prescriptions`   rx WHERE rx.patient_id = p.id AND rx.status = 'active') AS active_prescriptions
    FROM `patients` p
    INNER JOIN `users`   u ON u.id = p.user_id
    LEFT  JOIN `regions` r ON r.id = p.region_id
    LEFT  JOIN `facilities` f ON f.id = p.primary_facility_id
    WHERE u.is_active = 1 AND u.deleted_at IS NULL;


-- Pending lab orders queue for lab staff
CREATE OR REPLACE VIEW `vw_lab_queue` AS
    SELECT
        lr.id               AS order_id,
        lr.order_reference,
        lr.order_date,
        lr.priority,
        lr.order_status,
        lr.test_code,
        lr.test_name,
        lr.test_category,
        lr.specimen_type,
        u.first_name        AS patient_first,
        u.last_name         AS patient_last,
        p.nhis_number,
        p.blood_type,
        CONCAT(du.first_name,' ',du.last_name) AS ordering_doctor,
        f.name              AS lab_facility
    FROM `laboratory_results` lr
    INNER JOIN `patients`    p  ON p.id  = lr.patient_id
    INNER JOIN `users`       u  ON u.id  = p.user_id
    INNER JOIN `users`       du ON du.id = lr.ordering_doctor_id
    INNER JOIN `facilities`  f  ON f.id  = lr.lab_facility_id
    WHERE lr.order_status IN ('pending','specimen_collected','processing')
    ORDER BY
        FIELD(lr.priority, 'stat','urgent','routine'),
        lr.order_date ASC;


-- Active prescriptions queue for pharmacists
CREATE OR REPLACE VIEW `vw_pharmacy_queue` AS
    SELECT
        rx.id               AS prescription_id,
        rx.rx_reference,
        rx.prescribed_date,
        rx.valid_until,
        rx.status,
        rx.diagnosis_summary,
        u.first_name        AS patient_first,
        u.last_name         AS patient_last,
        p.nhis_number,
        p.blood_type,
        CONCAT(du.first_name,' ',du.last_name) AS prescriber,
        f.name              AS prescribing_facility,
        (SELECT COUNT(*) FROM `prescription_items` pi WHERE pi.prescription_id = rx.id) AS item_count
    FROM `prescriptions` rx
    INNER JOIN `patients`   p  ON p.id  = rx.patient_id
    INNER JOIN `users`      u  ON u.id  = p.user_id
    INNER JOIN `users`      du ON du.id = rx.prescriber_id
    INNER JOIN `facilities` f  ON f.id  = rx.facility_id
    WHERE rx.status IN ('active','partially_dispensed')
    AND rx.valid_until >= CURDATE()
    ORDER BY rx.prescribed_date DESC;


-- =============================================================================
-- UTILITY: STORED PROCEDURES
-- =============================================================================

DELIMITER $$

-- Procedure: Get full patient health passport (used by doctor portal)
CREATE PROCEDURE `sp_get_patient_passport`(IN p_patient_id BIGINT UNSIGNED)
BEGIN
    -- Basic profile
    SELECT
        p.id, u.medipass_id, u.first_name, u.middle_name, u.last_name,
        u.email, u.phone, p.national_id, p.nhis_number, p.nhis_expiry,
        p.date_of_birth, TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) AS age,
        p.gender, p.blood_type, p.marital_status, p.occupation,
        p.address, r.name AS region, p.district, p.emergency_contact,
        f.name AS primary_facility
    FROM patients p
    JOIN users u ON u.id = p.user_id
    LEFT JOIN regions r ON r.id = p.region_id
    LEFT JOIN facilities f ON f.id = p.primary_facility_id
    WHERE p.id = p_patient_id;

    -- Active allergies
    SELECT allergen_type, allergen_name, reaction, severity, onset_date
    FROM allergies
    WHERE patient_id = p_patient_id AND is_active = 1
    ORDER BY severity DESC;

    -- Vaccinations
    SELECT vaccine_name, disease_targeted, dose_number, total_doses,
           administered_date, next_due_date, batch_number
    FROM vaccinations
    WHERE patient_id = p_patient_id
    ORDER BY administered_date DESC;

    -- Recent medical records (last 10)
    SELECT id, visit_reference, visit_date, visit_type, chief_complaint, record_status
    FROM medical_records
    WHERE patient_id = p_patient_id AND record_status != 'cancelled'
    ORDER BY visit_date DESC
    LIMIT 10;

    -- Active prescriptions
    SELECT rx.rx_reference, rx.prescribed_date, rx.valid_until,
           CONCAT(u.first_name,' ',u.last_name) AS prescriber
    FROM prescriptions rx
    JOIN users u ON u.id = rx.prescriber_id
    WHERE rx.patient_id = p_patient_id AND rx.status IN ('active','partially_dispensed')
    AND rx.valid_until >= CURDATE();
END$$


-- Procedure: Soft-expire QR tokens past their expiry date
CREATE PROCEDURE `sp_expire_qr_tokens`()
BEGIN
    UPDATE qr_tokens
    SET is_active = 0
    WHERE is_active = 1
    AND expires_at < NOW();
    SELECT ROW_COUNT() AS tokens_expired;
END$$


-- Procedure: Expire prescriptions past valid_until date
CREATE PROCEDURE `sp_expire_prescriptions`()
BEGIN
    UPDATE prescriptions
    SET status = 'expired'
    WHERE status IN ('active','partially_dispensed')
    AND valid_until < CURDATE();
    SELECT ROW_COUNT() AS prescriptions_expired;
END$$

DELIMITER ;


-- =============================================================================
-- UTILITY: TRIGGERS
-- =============================================================================

DELIMITER $$

-- Auto-write audit log on medical record finalization
CREATE TRIGGER `trg_mr_finalized_audit`
AFTER UPDATE ON `medical_records`
FOR EACH ROW
BEGIN
    IF OLD.record_status != 'finalized' AND NEW.record_status = 'finalized' THEN
        INSERT INTO `audit_logs`
            (`user_id`, `patient_id`, `action`, `resource_type`, `resource_id`,
             `ip_address`, `severity`)
        VALUES
            (NEW.doctor_id, NEW.patient_id, 'RECORD_FINALIZED',
             'medical_record', NEW.id, '127.0.0.1', 'info');
    END IF;
END$$


-- Auto-mark prescription as expired if valid_until is in the past on read
-- (handled via stored procedure sp_expire_prescriptions — run via cron)

-- Prevent deletion from audit_logs
CREATE TRIGGER `trg_audit_logs_no_delete`
BEFORE DELETE ON `audit_logs`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'SECURITY: Deletion from audit_logs is not permitted.';
END$$


-- Prevent deletion from access_logs
CREATE TRIGGER `trg_access_logs_no_delete`
BEFORE DELETE ON `access_logs`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'SECURITY: Deletion from access_logs is not permitted.';
END$$

DELIMITER ;


-- =============================================================================
-- FINAL CHECK — Summary of created objects
-- =============================================================================
SELECT
    'Tables'      AS object_type,
    COUNT(*)      AS count
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'medipass_ghana' AND TABLE_TYPE = 'BASE TABLE'

UNION ALL

SELECT 'Views', COUNT(*)
FROM information_schema.VIEWS
WHERE TABLE_SCHEMA = 'medipass_ghana'

UNION ALL

SELECT 'Triggers', COUNT(*)
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA = 'medipass_ghana'

UNION ALL

SELECT 'Procedures', COUNT(*)
FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = 'medipass_ghana' AND ROUTINE_TYPE = 'PROCEDURE';

-- =============================================================================
-- END OF SCHEMA — medipass_ghana.sql
-- MediPass Ghana © 2026 — All Rights Reserved
-- =============================================================================
