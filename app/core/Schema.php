<?php

class Schema
{
    private mysqli $connection;
    private Seeder $seeder;

    // ===== SETUP =====
    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
        $this->seeder     = new Seeder($connection);
    }

    // ===== CREATE / UPDATE TABLES =====
    public function run(): void
    {
        $c = $this->connection;

        // ===== USERS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `users` (
                    `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `username` varchar(50) NOT NULL UNIQUE,
                    `first_name` varchar(100) NOT NULL,
                    `last_name` varchar(100) NOT NULL,
                    `email` varchar(100) NOT NULL,
                    `phone_number` varchar(20) DEFAULT NULL,
                    `password` varchar(255) NOT NULL,
                    `role` varchar(50) DEFAULT 'researcher',
                    `status` varchar(20) NOT NULL DEFAULT 'active',
                    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    `cert_path` varchar(255) DEFAULT NULL,
                    `cert_original_name` varchar(255) DEFAULT NULL,
                    `cert_uploaded_at` timestamp NULL DEFAULT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->ensureColumn('users', 'phone_number', "varchar(20) DEFAULT NULL AFTER `email`");
        $this->ensureColumn('users', 'email_verified', "tinyint(1) NOT NULL DEFAULT 0 AFTER `email`");
        $this->ensureColumn('users', 'email_notifications', "tinyint(1) NOT NULL DEFAULT 1 AFTER `email_verified`");
        $this->ensureColumn('users', 'email_provider_blocked', "tinyint(1) NOT NULL DEFAULT 0 AFTER `email_notifications`");
        $this->ensureColumn('users', 'school', "varchar(150) DEFAULT NULL AFTER `phone_number`");
        $this->ensureColumn('users', 'sex', "varchar(20) DEFAULT NULL AFTER `phone_number`");
        $this->ensureColumn('users', 'welcome_seen', "tinyint(1) NOT NULL DEFAULT 0 AFTER `status`");
        $this->ensureColumn('users', 'view_preferences', "text DEFAULT NULL AFTER `welcome_seen`");
        $this->ensureColumn('users', 'privacy_consent_at', "timestamp NULL DEFAULT NULL AFTER `welcome_seen`");
        $this->ensureColumn('users', 'account_type', "varchar(10) AS (IF(`role` = 'researcher', 'researcher', 'personnel')) STORED");
        $this->ensureIndex('users', 'unique_email_per_account_type', "(`email`, `account_type`)", true);
        $this->dropIndex('users', 'unique_email');
        $this->addCertVerification();
        $this->seeder->seedDefaultStaff();

        // ===== RECORDS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `records` (
                    `id`                     int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `reference_no`           varchar(20)  DEFAULT NULL UNIQUE,
                    `title_of_research`      text         NOT NULL,
                    `school`                 varchar(255) NOT NULL DEFAULT '',
                    `animals_used`           varchar(100) DEFAULT NULL,
                    `animal_type`            varchar(100) DEFAULT NULL,
                    `animal_count`           int(11)      DEFAULT NULL,
                    `principal_investigator` varchar(255) DEFAULT NULL,
                    `sex`                    varchar(20)  DEFAULT NULL,
                    `researcher_type`        varchar(50)  DEFAULT NULL,
                    `research_adviser`       varchar(255) DEFAULT NULL,
                    `veterinarian`           varchar(255) DEFAULT NULL,
                    `research_duration`      varchar(100) DEFAULT NULL,
                    `date_released`          date         DEFAULT NULL,
                    `received_by`            varchar(255) DEFAULT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->renameColumn('records', 'gender', 'sex', "varchar(20) DEFAULT NULL");
        $this->ensureColumn('records', 'research_duration_start', "date DEFAULT NULL AFTER `research_duration`");
        $this->ensureColumn('records', 'research_duration_end', "date DEFAULT NULL AFTER `research_duration_start`");
        $this->ensureColumn('records', 'user_id', "int(11) DEFAULT NULL AFTER `id`");
        $this->ensureIndex('records', 'idx_records_user_id', "(`user_id`)");
        $this->ensureColumn('records', 'protocol_id', "int(11) DEFAULT NULL AFTER `user_id`");
        $this->ensureColumn('records', 'ar_number', "varchar(50) DEFAULT NULL AFTER `reference_no`");
        $this->ensureIndex('records', 'idx_records_ar_number', "(`ar_number`)", true);
        $this->ensureIndex('records', 'idx_records_protocol_id', "(`protocol_id`)");
        $this->ensureColumn('records', 'file_path', "varchar(255) DEFAULT NULL");
        $this->ensureColumn('records', 'file_original_name', "varchar(255) DEFAULT NULL");
        $this->ensureColumn('records', 'status', "varchar(20) NOT NULL DEFAULT 'Ongoing'");
        $this->backfillRecordProtocolLinks();
        $this->backfillRecordUserLinks();
        $this->moveRecordArReferences();
        $this->migrateAdminRoleToStaff();

        // ===== PROTOCOLS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `protocols` (
                    `id`                   int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `reference_no`         varchar(30)  DEFAULT NULL UNIQUE,
                    `title`                varchar(255) NOT NULL DEFAULT 'Untitled Protocol',
                    `updated_at`           timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    `user_id`              int(11)      DEFAULT NULL,
                    `status`               varchar(30)  NOT NULL DEFAULT 'Under Review',
                    `submitted_at`         timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    `cert_path`            varchar(255) DEFAULT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->dropColumn('protocols', 'is_pi');
        $this->dropColumn('protocols', 'auth_path');

        $this->ensureColumn('protocols', 'previous_title', "varchar(255) DEFAULT NULL AFTER `title`");
        $this->ensureColumn('protocols', 'title_changed_by', "int(11) DEFAULT NULL AFTER `previous_title`");
        $this->ensureColumn('protocols', 'title_changed_by_name', "varchar(150) DEFAULT NULL AFTER `title_changed_by`");
        $this->ensureColumn('protocols', 'title_changed_by_role', "varchar(30) DEFAULT NULL AFTER `title_changed_by_name`");
        $this->ensureColumn('protocols', 'title_changed_at', "timestamp NULL DEFAULT NULL AFTER `title_changed_by_role`");
        $this->ensureColumn('protocols', 'title_change_seen_by', "int(11) DEFAULT NULL AFTER `title_changed_at`");
        $this->ensureColumn('protocols', 'deleted_at', "timestamp NULL DEFAULT NULL AFTER `title_change_seen_by`");
        $this->ensureColumn('protocols', 'discontinued_at', "timestamp NULL DEFAULT NULL AFTER `deleted_at`");
        $this->ensureColumn('protocols', 'discontinued_reason', "varchar(1000) DEFAULT NULL AFTER `discontinued_at`");
        $this->ensureColumn('protocols', 'discontinued_record_cancelled', "tinyint(1) NOT NULL DEFAULT 0 AFTER `discontinued_reason`");
        $this->ensureColumn('protocols', 'deleted_by', "int(11) DEFAULT NULL AFTER `deleted_at`");
        $this->ensureColumn('protocols', 'deleted_by_name', "varchar(150) DEFAULT NULL AFTER `deleted_by`");
        $this->ensureColumn('protocols', 'deletion_reason', "varchar(1000) DEFAULT NULL AFTER `deleted_by_name`");
        $this->ensureColumn('protocols', 'payment_status', "enum('unpaid','proof_submitted','rejected','paid') NOT NULL DEFAULT 'unpaid' AFTER `deletion_reason`");
        $this->ensureColumn('protocols', 'payment_method', "enum('in_person','online') DEFAULT NULL AFTER `payment_status`");
        $this->ensureColumn('protocols', 'payment_receipt_no', "varchar(50) DEFAULT NULL AFTER `payment_method`");
        $this->ensureColumn('protocols', 'paid_at', "timestamp NULL DEFAULT NULL AFTER `payment_method`");
        $this->ensureColumn('protocols', 'paid_by', "int(11) DEFAULT NULL AFTER `paid_at`");
        $this->ensureColumn('protocols', 'clearance_claimed_at', "timestamp NULL DEFAULT NULL AFTER `paid_by`");
        $this->ensureColumn('protocols', 'hard_copy_released_at', "timestamp NULL DEFAULT NULL AFTER `clearance_claimed_at`");
        $this->ensureColumn('protocols', 'hard_copy_released_by', "int(11) DEFAULT NULL AFTER `hard_copy_released_at`");
        $arNumberIsNew = $c->query("SHOW COLUMNS FROM `protocols` LIKE 'ar_number'")->num_rows === 0;
        foreach (['first_name' => 'varchar(100)', 'last_name' => 'varchar(100)', 'school' => 'varchar(150)', 'sex' => 'varchar(20)', 'researcher_type' => 'varchar(50)'] as $field => $type) {
            $this->ensureColumn('protocols', "submitter_$field", "$type DEFAULT NULL");
        }
        $this->ensureColumn('protocols', 'ar_number', "varchar(50) DEFAULT NULL AFTER `reference_no`");
        if ($arNumberIsNew) {
            $c->query("UPDATE `records` r JOIN `protocols` p ON p.id = r.protocol_id SET r.ar_number = p.reference_no, r.reference_no = NULL WHERE p.status IN ('Endorsed','Approved') AND p.reference_no IS NOT NULL");
            $c->query("UPDATE `protocols` SET ar_number = reference_no, reference_no = NULL WHERE status IN ('Endorsed','Approved') AND reference_no IS NOT NULL");
        }

        // ===== DUPLICATE REQUEST KEYS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `idempotency_keys` (
                    `id`          int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `user_id`     int(11)      NOT NULL,
                    `request_key` varchar(64)  NOT NULL,
                    `status_code` smallint(6)  DEFAULT NULL,
                    `response`    text         DEFAULT NULL,
                    `created_at`  timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    UNIQUE KEY `unique_user_key` (`user_id`, `request_key`),
                    INDEX `idx_idem_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        // ===== TITLE HISTORY TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `protocol_title_history` (
                    `id`              int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `protocol_id`     int(11)      NOT NULL,
                    `title`           varchar(255) NOT NULL,
                    `changed_by`      int(11)      DEFAULT NULL,
                    `changed_by_name` varchar(150) DEFAULT NULL,
                    `changed_by_role` varchar(30)  DEFAULT NULL,
                    `changed_at`      timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    INDEX `idx_pth_protocol` (`protocol_id`),
                    FOREIGN KEY (`protocol_id`) REFERENCES `protocols`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        // ===== PROTOCOL VERSIONS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `protocol_versions` (
                    `id`             int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `protocol_id`    int(11)      NOT NULL,
                    `version_number` int(11)      NOT NULL DEFAULT 1,
                    `file_path`      varchar(255) NOT NULL,
                    `original_name`  varchar(255) NOT NULL,
                    `file_type`      enum('protocol','cert','clearance') NOT NULL DEFAULT 'protocol',
                    `uploaded_by`    int(11)      NOT NULL,
                    `uploaded_at`    timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    UNIQUE KEY `unique_version` (`protocol_id`, `version_number`, `file_type`),
                    FOREIGN KEY (`protocol_id`) REFERENCES `protocols`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->purgeAuthVersions();

        $this->ensureEnumValues(
            'protocol_versions',
            'file_type',
            ['protocol', 'cert', 'clearance', 'payment_proof', 'signed_scan', 'amendment', 'endorsement_proof'],
            'protocol'
        );

        $this->ensureColumn('protocol_versions', 'note', "varchar(1000) DEFAULT NULL");

        // ===== ANNOTATIONS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `annotations` (
                `id`          int(11)  NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `version_id`  int(11)  NOT NULL,
                `page_number` int(11)  NOT NULL,
                `x`           float    NOT NULL,
                `y`           float    NOT NULL,
                `width`       float    NOT NULL,
                `height`      float    NOT NULL,
                `comment`     text     NOT NULL,
                `created_by`  int(11)  NOT NULL,
                `created_at`  timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                FOREIGN KEY (`version_id`) REFERENCES `protocol_versions`(`id`) ON DELETE CASCADE,
                FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        // ===== PASSWORD RESETS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `password_resets` (
                    `id`         int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `user_id`    int(11) NOT NULL,
                    `token`      varchar(64) NOT NULL UNIQUE,
                    `expires_at` datetime NOT NULL,
                    `used`       tinyint(1) NOT NULL DEFAULT 0,
                    INDEX (`token`),
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->ensureColumn('password_resets', 'created_at', "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP() AFTER `token`");

        // ===== EMAIL VERIFICATIONS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `email_verifications` (
                    `id`         int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `user_id`    int(11) NOT NULL,
                    `token`      varchar(64) NOT NULL UNIQUE,
                    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    `expires_at` datetime NOT NULL,
                    `used`       tinyint(1) NOT NULL DEFAULT 0,
                    INDEX (`token`),
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        // ===== CLEAN UP OLD TOKENS =====
        $c->query("DELETE FROM password_resets WHERE expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");
        $c->query("DELETE FROM email_verifications WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");

        // ===== AUDIT LOGS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `audit_logs` (
                    `id`          INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `user_id`     INT DEFAULT NULL,
                    `username`    VARCHAR(100) DEFAULT NULL,
                    `role`        VARCHAR(50) DEFAULT NULL,
                    `action`      VARCHAR(100) NOT NULL,
                    `target_type` VARCHAR(50) DEFAULT NULL,
                    `target_id`   INT DEFAULT NULL,
                    `details`     TEXT DEFAULT NULL,
                    `ip_address`  VARCHAR(45) DEFAULT NULL,
                    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    INDEX `idx_audit_created_at` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->ensureIndex('audit_logs', 'idx_audit_created_at', "(`created_at`)");
        $this->ensureIndex('audit_logs', 'idx_audit_user_action', "(`user_id`, `action`, `created_at`)");
        $this->ensureIndex('audit_logs', 'idx_audit_action_created', "(`action`, `created_at`)");
        $this->ensureIndex('audit_logs', 'idx_audit_target', "(`target_type`, `target_id`, `created_at`)");
        $this->ensureColumn('audit_logs', 'old_status', "varchar(30) DEFAULT NULL AFTER `details`");
        $this->ensureColumn('audit_logs', 'new_status', "varchar(30) DEFAULT NULL AFTER `old_status`");
        $this->addAccountLifecycle();
        $this->addRecordCreatedAt();

        $this->dropColumn('protocol_return_reasons', 'wrong_auth');

        // ===== LOGIN ATTEMPTS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `login_attempts` (
                    `id`           INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `identifier`   VARCHAR(255) NOT NULL,
                    `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    INDEX (`identifier`),
                    INDEX (`attempted_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        // ===== INVITE TOKENS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `invite_tokens` (
                    `id`         INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `token`      VARCHAR(128) NOT NULL UNIQUE,
                    `role`       VARCHAR(50) NOT NULL DEFAULT 'reviewer',
                    `used`       TINYINT(1) NOT NULL DEFAULT 0,
                    `used_by`    INT DEFAULT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    `expires_at` DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        // ===== NOTIFICATIONS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `notifications` (
                    `id`         int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `user_id`    int(11)      NOT NULL,
                    `type`       varchar(50)  NOT NULL,
                    `title`      varchar(255) NOT NULL,
                    `message`    text         DEFAULT NULL,
                    `link`       varchar(255) DEFAULT NULL,
                    `is_read`    tinyint(1)   NOT NULL DEFAULT 0,
                    `created_at` timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    INDEX `idx_notif_user` (`user_id`, `is_read`),
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $c->query("CREATE TABLE IF NOT EXISTS `notification_steps` (
                    `step_key` varchar(60) NOT NULL PRIMARY KEY,
                    `step`     text        NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->backfillStatusNotifications();
        $this->backfillChangedNextSteps();
        $this->backfillPersonnelApplicationNotifications();
        $this->backfillFirstSubmissionNotifications();
        $this->backfillBackupDownloadNotifications();
        $this->backfillProtocolArchivedWording();

        // ===== ANNOUNCEMENTS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `announcements` (
                    `id`         int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `title`      varchar(255) NOT NULL,
                    `body`       text         NOT NULL,
                    `image_path` varchar(255) DEFAULT NULL,
                    `posted_by`  int(11)      DEFAULT NULL,
                    `created_at` timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    `updated_at` timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (`posted_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->ensureColumn('announcements', 'image_path', "varchar(255) DEFAULT NULL AFTER `body`");

        // ===== SITE SETTINGS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `site_settings` (
                    `setting_key`   varchar(100) NOT NULL PRIMARY KEY,
                    `setting_value` text         DEFAULT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->seeder->seedSiteSettings();
        $this->seeder->migrateAboutText();
        $this->backfillAboutTextAgriculturalOrder();
        $this->backfillAboutTextCompliance();

        // ===== CONTACT OFFICES TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `contact_offices` (
                    `id`             int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `sort_order`     int(11)      NOT NULL DEFAULT 0,
                    `name`           varchar(255) NOT NULL,
                    `logo_path`      varchar(255) DEFAULT NULL,
                    `address`        text         DEFAULT NULL,
                    `phone`          text         DEFAULT NULL,
                    `email`          text         DEFAULT NULL,
                    `facebook_url`   varchar(500) DEFAULT NULL,
                    `facebook_label` varchar(255) DEFAULT NULL,
                    `director_name`  varchar(255) DEFAULT NULL,
                    `director_role`  varchar(255) DEFAULT NULL,
                    `director_email` varchar(255) DEFAULT NULL,
                    `created_at`     timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    `updated_at`     timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->ensureColumn('contact_offices', 'website_url', "varchar(500) DEFAULT NULL AFTER `facebook_label`");
        $this->ensureColumn('contact_offices', 'website_label', "varchar(255) DEFAULT NULL AFTER `website_url`");

        $this->seeder->seedContactOffices();
        $this->seeder->migrateContactOffices();
        $this->seeder->fixFacebookLabels();

        // ===== FAQS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `faqs` (
                    `id`         int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `sort_order` int(11)      NOT NULL DEFAULT 0,
                    `question`   varchar(500) NOT NULL,
                    `answer`     text         NOT NULL,
                    `created_at` timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    `updated_at` timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->seeder->seedFaqs();
        $this->backfillCertRejectedFaq();
        $this->backfillFaqAnswers();

        // ===== RETURN REASONS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `protocol_return_reasons` (
                    `id`           int(11)       NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `protocol_id`  int(11)       NOT NULL,
                    `reviewer_id`  int(11)       NOT NULL,
                    `wrong_cert`   tinyint(1)    NOT NULL DEFAULT 0,
                    `other_reason` tinyint(1)    NOT NULL DEFAULT 0,
                    `comment`      varchar(1000) NOT NULL DEFAULT '',
                    `created_at`   timestamp     NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    INDEX `idx_prr_protocol` (`protocol_id`),
                    FOREIGN KEY (`protocol_id`) REFERENCES `protocols`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`reviewer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->ensureColumn('protocol_return_reasons', 'version_id', "int(11) DEFAULT NULL AFTER `comment`");
        $this->ensureIndex('protocol_return_reasons', 'idx_prr_version', '(version_id)');
        $this->backfillReturnReasonVersions();

        // ===== STATUS HISTORY TABLE =====
        // One row per status change. Read by the history modal and the Records statistics,
        // so neither has to dig the same facts out of audit log text.
        $c->query("CREATE TABLE IF NOT EXISTS `protocol_status_history` (
                    `id`              int(11)       NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `protocol_id`     int(11)       NOT NULL,
                    `from_status`     varchar(30)   DEFAULT NULL,
                    `to_status`       varchar(30)   NOT NULL,
                    `changed_by`      int(11)       DEFAULT NULL,
                    `changed_by_name` varchar(150)  DEFAULT NULL,
                    `changed_by_role` varchar(30)   DEFAULT NULL,
                    `reason`          varchar(1000) DEFAULT NULL,
                    `created_at`      timestamp     NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    INDEX `idx_psh_protocol` (`protocol_id`, `created_at`),
                    INDEX `idx_psh_move` (`to_status`, `from_status`, `created_at`),
                    FOREIGN KEY (`protocol_id`) REFERENCES `protocols`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
        $this->backfillStatusHistory();

        $c->query("UPDATE `protocols` p JOIN `users` u ON u.id = p.user_id
                   SET p.submitter_first_name = u.first_name, p.submitter_last_name = u.last_name, p.submitter_school = u.school,
                       p.submitter_sex = u.sex, p.submitter_researcher_type = u.researcher_type
                   WHERE p.submitter_first_name IS NULL");

        $this->clearStaleReturnedRecords();
        $this->backfillMissingRecords();
        $this->backfillPendingRecordStatus();
        $this->backfillRecordDetails();
        $this->backfillDaOfficeName();

        // ===== PAYMENT PROOF REJECTIONS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `payment_proof_rejections` (
                    `id`           int(11)       NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `protocol_id`  int(11)       NOT NULL,
                    `reviewer_id`  int(11)       NOT NULL,
                    `comment`      varchar(1000) NOT NULL DEFAULT '',
                    `created_at`   timestamp     NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    INDEX `idx_ppr_protocol` (`protocol_id`),
                    FOREIGN KEY (`protocol_id`) REFERENCES `protocols`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`reviewer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        // ===== CLEARANCE POOL TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `clearance_pool` (
                    `id`             int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `file_path`      varchar(255) NOT NULL,
                    `original_name`  varchar(255) NOT NULL,
                    `uploaded_by`    int(11)      NOT NULL,
                    `uploaded_at`    timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP(),
                    `protocol_id`    int(11)      DEFAULT NULL,
                    `assigned_by`    int(11)      DEFAULT NULL,
                    `assigned_at`    timestamp    NULL DEFAULT NULL,
                    `version_id`     int(11)      DEFAULT NULL,
                    INDEX `idx_cp_protocol` (`protocol_id`),
                    FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`),
                    FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`),
                    FOREIGN KEY (`protocol_id`) REFERENCES `protocols`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->ensureColumn('clearance_pool', 'version_id', "int(11) DEFAULT NULL AFTER `assigned_at`");
        $this->ensureColumn('clearance_pool', 'ar_number', "varchar(50) DEFAULT NULL AFTER `original_name`");

        // ===== PROTOCOL DRAFTS TABLE =====
        $c->query("CREATE TABLE IF NOT EXISTS `protocol_drafts` (
                    `id`                  int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `user_id`             int(11)      NOT NULL UNIQUE,
                    `step`                tinyint(4)   NOT NULL DEFAULT 0,
                    `agreed_terms`        tinyint(1)   NOT NULL DEFAULT 0,
                    `agreed_privacy`      tinyint(1)   NOT NULL DEFAULT 0,
                    `title`               varchar(255) NOT NULL DEFAULT '',
                    `protocol_file_path`  varchar(255) DEFAULT NULL,
                    `protocol_file_name`  varchar(255) DEFAULT NULL,
                    `cert_file_path`      varchar(255) DEFAULT NULL,
                    `cert_file_name`      varchar(255) DEFAULT NULL,
                    `updated_at`          timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $this->ensureColumn('protocol_drafts', 'animal_type', "varchar(100) DEFAULT NULL AFTER `title`");
        $this->ensureColumn('protocol_drafts', 'animal_count', "int(11) DEFAULT NULL AFTER `animal_type`");
        $this->ensureColumn('protocol_drafts', 'research_adviser', "varchar(255) DEFAULT NULL AFTER `animal_count`");
        $this->ensureColumn('protocol_drafts', 'veterinarian', "varchar(255) DEFAULT NULL AFTER `research_adviser`");
        $this->ensureColumn('protocol_drafts', 'research_duration_start', "date DEFAULT NULL AFTER `veterinarian`");
        $this->ensureColumn('protocol_drafts', 'research_duration_end', "date DEFAULT NULL AFTER `research_duration_start`");

        $this->ensureColumn('protocols', 'animal_type', "varchar(100) DEFAULT NULL AFTER `title`");
        $this->ensureColumn('protocols', 'animal_count', "int(11) DEFAULT NULL AFTER `animal_type`");
        $this->ensureColumn('protocols', 'research_adviser', "varchar(255) DEFAULT NULL AFTER `animal_count`");
        $this->ensureColumn('protocols', 'veterinarian', "varchar(255) DEFAULT NULL AFTER `research_adviser`");
        $this->ensureColumn('protocols', 'research_duration_start', "date DEFAULT NULL AFTER `veterinarian`");
        $this->ensureColumn('protocols', 'research_duration_end', "date DEFAULT NULL AFTER `research_duration_start`");

        $this->ensureColumn('users', 'researcher_type', "varchar(50) DEFAULT NULL AFTER `sex`");

        foreach (['users', 'records'] as $table) {
            $this->connection->query("UPDATE `$table` SET researcher_type = 'External Researcher' WHERE researcher_type = 'Researcher'");
        }

        $this->cleanProtocolEmojiText();
        $this->backfillResearchTitleCapitalization();

        $this->dropColumn('protocol_drafts', 'is_pi');
        $this->dropColumn('protocol_drafts', 'auth_file_path');
        $this->dropColumn('protocol_drafts', 'auth_file_name');

        $this->dropForeignKey('protocols', 'deletion_requested_by');
        foreach (['deletion_requested_at', 'deletion_requested_by', 'deletion_requested_by_name', 'deletion_requested_by_role', 'deletion_request_reason', 'deletion_rejection_reason'] as $column) {
            $this->dropColumn('protocols', $column);
        }

        $this->addForeignKeys();
    }

    // ===== FOREIGN KEYS =====
    // Links that were plain int columns. audit_logs stays unlinked on purpose: it keeps its own username/role snapshot
    private function addForeignKeys(): void
    {
        foreach (['user_id', 'title_changed_by', 'title_change_seen_by', 'deleted_by', 'paid_by', 'hard_copy_released_by'] as $column) {
            $this->ensureForeignKey('protocols', $column, 'users', 'SET NULL');
        }

        $this->ensureForeignKey('records', 'user_id', 'users', 'SET NULL');
        $this->ensureForeignKey('records', 'protocol_id', 'protocols', 'SET NULL');
        $this->ensureForeignKey('protocol_title_history', 'changed_by', 'users', 'SET NULL');
        $this->ensureForeignKey('protocol_status_history', 'changed_by', 'users', 'SET NULL');
        $this->ensureForeignKey('protocol_return_reasons', 'version_id', 'protocol_versions', 'SET NULL');
        $this->ensureForeignKey('clearance_pool', 'version_id', 'protocol_versions', 'SET NULL');
        $this->ensureForeignKey('invite_tokens', 'used_by', 'users', 'SET NULL');
        $this->ensureForeignKey('users', 'cert_reviewed_by', 'users', 'SET NULL');
        $this->ensureForeignKey('idempotency_keys', 'user_id', 'users', 'CASCADE');
    }

    // Skips a column that already has a key. Rows pointing at a missing id are cleared first, since MySQL refuses the key otherwise
    private function ensureForeignKey(string $table, string $column, string $refTable, string $onDelete): void
    {
        $c = $this->connection;

        $exists = $c->query(
            "SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table'
               AND COLUMN_NAME = '$column' AND REFERENCED_TABLE_NAME IS NOT NULL"
        );
        if (! $exists || $exists->num_rows > 0) return;

        $orphans = "FROM `$table` t LEFT JOIN `$refTable` r ON r.id = t.`$column` WHERE t.`$column` IS NOT NULL AND r.id IS NULL";
        $c->query($onDelete === 'SET NULL'
            ? "UPDATE `$table` t LEFT JOIN `$refTable` r ON r.id = t.`$column` SET t.`$column` = NULL WHERE t.`$column` IS NOT NULL AND r.id IS NULL"
            : "DELETE t $orphans");

        if (! $c->query("ALTER TABLE `$table` ADD CONSTRAINT `fk_{$table}_{$column}` FOREIGN KEY (`$column`) REFERENCES `$refTable`(`id`) ON DELETE $onDelete")) {
            error_log("Schema: could not add foreign key `fk_{$table}_{$column}`: " . $c->error);
        }
    }

    private function dropForeignKey(string $table, string $column): void
    {
        $c = $this->connection;

        $exists = $c->query(
            "SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table'
               AND COLUMN_NAME = '$column' AND CONSTRAINT_NAME = 'fk_{$table}_{$column}'"
        );
        if ($exists && $exists->num_rows > 0) {
            $c->query("ALTER TABLE `$table` DROP FOREIGN KEY `fk_{$table}_{$column}`");
        }
    }

    // ===== SCHEMA HELPERS =====
    private function ensureColumn(string $table, string $column, string $definition): void
    {
        $c = $this->connection;

        $exists = $c->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        if ($exists && $exists->num_rows === 0) {
            $c->query("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
    }

    private function renameColumn(string $table, string $from, string $to, string $definition): void
    {
        $c = $this->connection;

        $oldExists = $c->query("SHOW COLUMNS FROM `$table` LIKE '$from'");
        $newExists = $c->query("SHOW COLUMNS FROM `$table` LIKE '$to'");
        if ($oldExists && $oldExists->num_rows > 0 && $newExists && $newExists->num_rows === 0) {
            $c->query("ALTER TABLE `$table` CHANGE COLUMN `$from` `$to` $definition");
        }
    }

    // Adds records.created_at. New rows get the timestamp from the column default, so the
    // INSERTs stay untouched. Existing rows are backfilled once from the day their protocol
    // was marked Reviewed; manual records with no such event stay NULL (unknown) instead of
    // all showing the migration date.
    private function addRecordCreatedAt(): void
    {
        $c = $this->connection;

        $exists = $c->query("SHOW COLUMNS FROM `records` LIKE 'created_at'");
        if (! $exists || $exists->num_rows > 0) return;

        $c->query("ALTER TABLE `records` ADD COLUMN `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP");
        $c->query(
            "UPDATE `records` r
             SET r.created_at = (
                 SELECT MIN(al.created_at) FROM `audit_logs` al
                 WHERE al.action = 'status_updated' AND al.target_type = 'protocol'
                   AND al.target_id = r.protocol_id
                   AND al.details = 'Status changed to: Reviewed')"
        );
    }

    // ===== TRAINING CERTIFICATE VERIFICATION =====
    private function addCertVerification(): void
    {
        $c = $this->connection;

        $c->query("CREATE TABLE IF NOT EXISTS `cert_history` (
                    `id`            int(11)      NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `user_id`       int(11)      NOT NULL,
                    `file_path`     varchar(255) NOT NULL,
                    `original_name` varchar(255) DEFAULT NULL,
                    `action`        enum('submitted','verified','rejected') NOT NULL,
                    `note`          varchar(500) DEFAULT NULL,
                    `actor_id`      int(11)      DEFAULT NULL,
                    `created_at`    timestamp    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    KEY `idx_cert_history_user` (`user_id`),
                    FOREIGN KEY (`user_id`)  REFERENCES `users`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`actor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

        $statusIsNew = $c->query("SHOW COLUMNS FROM `users` LIKE 'cert_status'")->num_rows === 0;

        $this->ensureColumn('users', 'cert_status', "enum('pending','verified','rejected') DEFAULT NULL AFTER `cert_uploaded_at`");
        $this->ensureColumn('users', 'cert_reviewed_by', "int(11) DEFAULT NULL AFTER `cert_status`");
        $this->ensureColumn('users', 'cert_reviewed_at', "timestamp NULL DEFAULT NULL AFTER `cert_reviewed_by`");
        $this->ensureColumn('users', 'expiry_warned_for', "date DEFAULT NULL");
        $this->ensureColumn('users', 'cert_note', "varchar(500) DEFAULT NULL AFTER `cert_reviewed_at`");

        if ($statusIsNew) {
            $c->query("UPDATE `users` SET cert_status = 'verified' WHERE cert_path IS NOT NULL");
            $c->query(
                "INSERT INTO `cert_history` (user_id, file_path, original_name, action, created_at)
                 SELECT id, cert_path, cert_original_name, 'submitted', COALESCE(cert_uploaded_at, NOW())
                 FROM `users` WHERE cert_path IS NOT NULL"
            );
        }
    }

    // ===== ACCOUNT LIFECYCLE: LAST LOGIN, WHEN AND WHY AN ACCOUNT WAS DEACTIVATED =====
    private function addAccountLifecycle(): void
    {
        $c = $this->connection;

        $loginIsNew = $c->query("SHOW COLUMNS FROM `users` LIKE 'last_login_at'")->num_rows === 0;

        $this->ensureColumn('users', 'last_login_at', "timestamp NULL DEFAULT NULL AFTER `welcome_seen`");
        $this->ensureColumn('users', 'deactivated_at', "timestamp NULL DEFAULT NULL AFTER `last_login_at`");
        $this->ensureColumn('users', 'deactivation_reason', "varchar(20) DEFAULT NULL AFTER `deactivated_at`");
        $this->ensureColumn('users', 'reactivated_at', "timestamp NULL DEFAULT NULL AFTER `deactivation_reason`");

        if ($loginIsNew) {
            // The dormancy clock starts at each account's real last login, or now when it has never logged one
            $c->query(
                "UPDATE `users` u
                 SET u.last_login_at = COALESCE(
                     (SELECT MAX(al.created_at) FROM `audit_logs` al WHERE al.user_id = u.id AND al.action = 'login_success'),
                     NOW()
                 )
                 WHERE u.status IN ('active', 'deactivated')"
            );
        }

        // Accounts deactivated before reasons were tracked: only the clearance expiry sweep ever deactivated anyone, and only researchers
        $c->query(
            "UPDATE `users`
             SET deactivation_reason = IF(role = 'researcher', 'expired', 'manual'),
                 deactivated_at = COALESCE(deactivated_at, NOW())
             WHERE status = 'deactivated' AND deactivation_reason IS NULL"
        );
    }

    // ===== ONE-TIME DATA MIGRATIONS =====
    private function backfillRecordProtocolLinks(): void
    {
        $this->connection->query(
            "UPDATE `records` r
             JOIN `protocols` p ON p.title = r.title_of_research
             SET r.protocol_id = p.id
             WHERE r.protocol_id IS NULL
               AND (SELECT COUNT(*) FROM `protocols` p2 WHERE p2.title = r.title_of_research) = 1
               AND (SELECT COUNT(*) FROM `records` r2 WHERE r2.title_of_research = r.title_of_research) = 1"
        );
    }

    private function backfillRecordUserLinks(): void
    {
        $this->connection->query(
            "UPDATE `records` r
             JOIN `protocols` p ON p.id = r.protocol_id
             SET r.user_id = p.user_id
             WHERE r.user_id IS NULL"
        );
    }

    private function moveRecordArReferences(): void
    {
        $this->connection->query(
            "UPDATE `records`
             SET ar_number = reference_no, reference_no = NULL
             WHERE reference_no LIKE 'AR%'
               AND (ar_number IS NULL OR ar_number = '')
               AND reference_no NOT IN (
                   SELECT used FROM (SELECT ar_number AS used FROM `records` WHERE ar_number IS NOT NULL) t
               )"
        );
    }

    private function cleanProtocolEmojiText(): void
    {
        $c = $this->connection;

        foreach (['protocols', 'protocol_drafts'] as $table) {
            foreach (['title', 'research_adviser', 'veterinarian'] as $column) {
                $update = $c->prepare("UPDATE `$table` SET `$column` = ? WHERE `id` = ?");
                $update->bind_param('si', $clean, $id);

                $rows = $c->query("SELECT `id`, `$column` AS `value` FROM `$table` WHERE `$column` <> ''");
                while ($row = $rows->fetch_assoc()) {
                    $clean = normalize_pasted_text($row['value']);
                    $id    = (int) $row['id'];
                    if ($clean !== $row['value']) {
                        $update->execute();
                    }
                }

                $update->close();
            }
        }
    }

    private function migrateAdminRoleToStaff(): void
    {
        $this->connection->query(
            "UPDATE `users` SET `role` = 'staff' WHERE `role` = 'admin'"
        );
        $this->connection->query(
            "UPDATE `invite_tokens` SET `role` = 'staff' WHERE `role` = 'admin'"
        );
    }

    private function backfillStatusNotifications(): void
    {
        $c       = $this->connection;
        $notices = Notifier::STATUS_NOTICES;

        $legacy = $c->prepare(
            "UPDATE `notifications`
             SET type = ?, message = CONCAT('Your protocol \"**', SUBSTRING(SUBSTRING_INDEX(message, '\" is now: ', 1), 16), '**\" is now: ', ?, '.')
             WHERE type = 'protocol_status_changed' AND message LIKE CONCAT('Your protocol \"%\" is now: ', ?, '.%')"
        );
        foreach (['Under Review', 'Needs Revision', 'Reviewed', 'Endorsed', 'Approved'] as $label) {
            $type = 'protocol_status_' . str_replace(' ', '_', strtolower($label));
            $legacy->bind_param('sss', $type, $label, $label);
            $legacy->execute();
        }

        $update = $c->prepare(
            "UPDATE `notifications`
             SET title = ?, message = CONCAT(SUBSTRING_INDEX(message, '**\" ', 1), '**\" ', ?)
             WHERE type = ? AND message LIKE '%**\" %' AND message NOT LIKE CONCAT('%', ?)"
        );
        foreach (['under review', 'needs revision', 'endorsed', 'approved'] as $status) {
            [$title, $nextStep] = $notices[$status];
            $type = 'protocol_status_' . str_replace(' ', '_', $status);
            $update->bind_param('ssss', $title, $nextStep, $type, $nextStep);
            $update->execute();
        }

        $reviewed = $c->prepare(
            "UPDATE `notifications` n
             LEFT JOIN `protocols` p ON p.id = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(n.link, 'highlight=', -1), '&', 1) AS UNSIGNED)
             SET n.title = IF(p.payment_status = 'paid', ?, ?),
                 n.message = CONCAT(SUBSTRING_INDEX(n.message, '**\" ', 1), '**\" ', IF(p.payment_status = 'paid', ?, ?))
             WHERE n.type = 'protocol_status_reviewed' AND n.message LIKE '%**\" %'
               AND n.message NOT LIKE CONCAT('%', IF(p.payment_status = 'paid', ?, ?))"
        );
        [$paidTitle, $paidStep]     = $notices['reviewed paid'];
        [$unpaidTitle, $unpaidStep] = $notices['reviewed'];
        $reviewed->bind_param('ssssss', $paidTitle, $unpaidTitle, $paidStep, $unpaidStep, $paidStep, $unpaidStep);
        $reviewed->execute();

        $retitled = $c->prepare(
            "UPDATE `notifications` SET title = ?
             WHERE type = 'protocol_status_reviewed' AND title = 'Review Passed: Payment Due'"
        );
        $retitled->bind_param('s', $unpaidTitle);
        $retitled->execute();

        $c->query("DELETE FROM `notifications` WHERE type = 'signed_scan_uploaded'");

        $appendStep = $c->prepare(
            "UPDATE `notifications` SET message = CONCAT(message, ' ', ?)
             WHERE type = ? AND message NOT LIKE CONCAT('%', ?)"
        );
        $insertStep = $c->prepare(
            "UPDATE `notifications`
             SET message = CONCAT(SUBSTRING_INDEX(message, ' Reason: ', 1), ' ', ?, ' Reason: ', SUBSTRING(message, LOCATE(' Reason: ', message) + 9))
             WHERE type = ? AND message LIKE '% Reason: %' AND message NOT LIKE CONCAT('%', ?, ' Reason: %')"
        );
        foreach (Notifier::NEXT_STEPS as $type => $step) {
            $statement = in_array($type, ['protocol_deleted'], true) ? $insertStep : $appendStep;
            $statement->bind_param('sss', $step, $type, $step);
            $statement->execute();
        }

        $verified = $c->prepare(
            "UPDATE `notifications` SET message = CONCAT(message, ' ', ?)
             WHERE type = 'payment_verified' AND message NOT LIKE CONCAT('%', ?)"
        );
        $step = Notifier::PAYMENT_VERIFIED_NEXT_STEP;
        $verified->bind_param('ss', $step, $step);
        $verified->execute();

        $rejected = $c->prepare(
            "UPDATE `notifications` SET message = REPLACE(message, 'Please resubmit.', ?)
             WHERE type = 'payment_proof_rejected' AND message LIKE '%Please resubmit.'"
        );
        $step = Notifier::PAYMENT_REJECTED_NEXT_STEP;
        $rejected->bind_param('s', $step);
        $rejected->execute();

        $certText = $c->prepare(
            "UPDATE `notifications` SET message = REPLACE(message, ?, '')
             WHERE type = 'cert_rejected' AND message LIKE CONCAT('%', ?)"
        );
        $legacyStep = ' If the protocol is still under review, you can attach a revised file too.';
        $certText->bind_param('ss', $legacyStep, $legacyStep);
        $certText->execute();

        $outcomeText = $c->prepare(
            "UPDATE `notifications` SET message = REPLACE(message, ?, ?)
             WHERE type = 'protocol_status_approved' AND message LIKE CONCAT('%', ?, '%')"
        );
        $legacyOutcome = 'press "Report as Completed" or "Report as Cancelled" on this protocol in ';
        $newOutcome    = 'choose "Report as Completed" or "Report as Cancelled" from the three dots menu of this protocol in ';
        $outcomeText->bind_param('sss', $legacyOutcome, $newOutcome, $legacyOutcome);
        $outcomeText->execute();

        $c->query(
            "UPDATE `notifications` SET link = 'submissions?open=cert'
             WHERE type = 'cert_rejected' AND link = 'submissions'"
        );
    }

    // Saved notifications follow any next-step text that is reworded in Notifier::stepTexts()
    private function backfillChangedNextSteps(): void
    {
        $c        = $this->connection;
        $saved    = array_column($c->query("SELECT step_key, step FROM `notification_steps`")->fetch_all(MYSQLI_ASSOC), 'step', 'step_key');
        $rewrite  = $c->prepare("UPDATE `notifications` SET message = REPLACE(message, ?, ?) WHERE type = ? AND message LIKE CONCAT('%', ?, '%')");
        $remember = $c->prepare("REPLACE INTO `notification_steps` (step_key, step) VALUES (?, ?)");

        foreach (Notifier::stepTexts() as $key => [$type, $step]) {
            if (($saved[$key] ?? null) === $step) {
                continue;
            }

            if (isset($saved[$key])) {
                $rewrite->bind_param('ssss', $saved[$key], $step, $type, $saved[$key]);
                $rewrite->execute();
            }

            $remember->bind_param('ss', $key, $step);
            $remember->execute();
        }
    }

    // Staff are told about personnel applications that were waiting before the notification existed
    private function backfillPersonnelApplicationNotifications(): void
    {
        $c = $this->connection;

        $applicants = $c->query("SELECT first_name, last_name, role, created_at FROM `users` WHERE role IN ('staff', 'reviewer') AND status = 'pending'");
        $staff      = $c->query("SELECT id FROM `users` WHERE role = 'staff' AND status = 'active'");
        if (! $applicants || ! $staff) {
            return;
        }

        $exists = $c->prepare("SELECT 1 FROM `notifications` WHERE user_id = ? AND type = 'personnel_application' AND message = ? LIMIT 1");
        $insert = $c->prepare(
            "INSERT INTO `notifications` (user_id, type, title, message, link, created_at)
             VALUES (?, 'personnel_application', 'New Personnel Application', ?, 'personnel/accounts?tab=accounts', ?)"
        );

        $staffIds = array_column($staff->fetch_all(MYSQLI_ASSOC), 'id');
        foreach ($applicants->fetch_all(MYSQLI_ASSOC) as $applicant) {
            $message = Notifier::personnelApplicationMessage($applicant['first_name'] . ' ' . $applicant['last_name'], $applicant['role']);

            foreach ($staffIds as $staffId) {
                $exists->bind_param('is', $staffId, $message);
                $exists->execute();
                if ($exists->get_result()->num_rows > 0) {
                    continue;
                }

                $insert->bind_param('iss', $staffId, $message, $applicant['created_at']);
                $insert->execute();
            }
        }
    }

    // First submissions whose certificate still waits for a decision now say to verify it
    private function backfillFirstSubmissionNotifications(): void
    {
        $update = $this->connection->prepare(
            "UPDATE `notifications` n
             JOIN `users` r ON r.id = n.user_id AND r.role = ?
             JOIN `protocols` p ON p.id = CAST(SUBSTRING_INDEX(n.link, '/', -1) AS UNSIGNED)
             JOIN `users` s ON s.id = p.user_id AND s.cert_status = 'pending'
             JOIN `notifications` c ON c.user_id = n.user_id AND c.type = 'cert_verification' AND c.link = n.link
                  AND ABS(TIMESTAMPDIFF(SECOND, n.created_at, c.created_at)) <= 60
             SET n.message = CONCAT(LEFT(n.message, CHAR_LENGTH(n.message) - CHAR_LENGTH(?)), ?)
             WHERE n.type = 'new_submission' AND n.message LIKE CONCAT('%', ?)"
        );

        foreach (Access::PERSONNEL_ROLES as $role) {
            $old = Notifier::NEXT_STEPS['new_submission_' . $role];
            $new = Notifier::NEXT_STEPS['first_submission_' . $role];
            $update->bind_param('ssss', $role, $old, $new, $old);
            $update->execute();
        }
    }

    private function backfillBackupDownloadNotifications(): void
    {
        $this->connection->query(
            "UPDATE `notifications` SET message = REPLACE(message, 'Press Save a copy on', 'Press Download on')
             WHERE type = 'backup_download'"
        );
    }

    private function backfillProtocolArchivedWording(): void
    {
        $c = $this->connection;
        $c->query(
            "UPDATE `notifications`
             SET title = 'Protocol Archived',
                 message = REPLACE(REPLACE(REPLACE(message, ' was **deleted** by ', ' was **archived** by '), ' was **removed** by ', ' was **archived** by '), '. No action needed. Reason: ', '. It is hidden from the portal but kept for record-keeping purposes. Reason: ')
             WHERE type = 'protocol_deleted' AND title IN ('Protocol Deleted', 'Protocol Removed')"
        );
        $c->query(
            "UPDATE `audit_logs`
             SET action = 'protocol_archived',
                 details = IF(details LIKE 'Deleted. Reason: %' OR details LIKE 'Removed. Reason: %', CONCAT('Archived. Reason: ', SUBSTRING(details, 18)), details)
             WHERE action IN ('protocol_deleted', 'protocol_removed')"
        );
    }

    private function backfillAboutTextAgriculturalOrder(): void
    {
        $this->connection->query(
            "UPDATE `site_settings` SET setting_value = REPLACE(setting_value, ', and [Department of Agriculture', ', and the requirements of [Department of Agriculture')
             WHERE setting_key = 'about_text'"
        );
    }

    private function backfillCertRejectedFaq(): void
    {
        $this->connection->query(
            "UPDATE `faqs` SET answer = REPLACE(answer, ' If your protocol is still under review, you can attach a revised file too.', '')
             WHERE question = 'What if my training certificate is rejected?'"
        );
    }

    private function backfillFaqAnswers(): void
    {
        $changes = [
            [
                'What are the requirements?',
                'Researchers (or Principal Investigators) must have prior IACUC training in order to apply for protocol review.',
                'Researchers (formally called Principal Investigators) must have prior IACUC training in order to apply for protocol review.',
            ],
            [
                'When working in groups, should each member apply for an IACUC protocol review?',
                'No, only the Principal Investigator (PI) may submit the IACUC protocol for the group.',
                'No, only the Principal Investigator (PI) may submit the IACUC protocol for the group. Multiple submissions of the same protocol will be rejected.',
            ],
            [
                'What kind of IACUC training is required?',
                'Everyone working with animals must receive lecture and laboratory animal handling training. Please refer to the announcements page or inquire at the CCARD office to be updated with the scheduled trainings.',
                'Everyone working with animals must receive lecture and laboratory animal handling training. The training does not have to be from CCARD. However, please refer to the announcements page or inquire at the CCARD office to be updated with the scheduled trainings.',
            ],
            [
                'What kind of IACUC training is required?',
                'Everyone working with animals must receive lecture and laboratory animal handling training. The training does not have to be from CCARD. Please refer to the announcements page or inquire at the CCARD office to be updated with the scheduled trainings.',
                'Everyone working with animals must receive lecture and laboratory animal handling training. The training does not have to be from CCARD. However, please refer to the announcements page or inquire at the CCARD office to be updated with the scheduled trainings.',
            ],
            [
                'Do I need an IACUC protocol to use dead animals or animal parts?',
                'If you are obtaining animals or tissue that were already dead (rat livers from another laboratory, steaks from the supermarket, tissues from a slaughterhouse) then you do not need an IACUC protocol. However, all work with wild mammal tissue need an approval from the Department of Environment and Natural Resources (DENR).',
                'If you are obtaining animals or tissue that were already dead (e.g., rat livers from another laboratory, steaks from the supermarket, and tissues from a slaughterhouse) then you do not need an IACUC protocol. However, all work with wild mammal tissue need an approval from the Department of Environment and Natural Resources (DENR).',
            ],
            [
                'What if I amend my IACUC protocol to add/change procedures / personnel / animals?',
                'All revision must be communicated with the IACUC through the portal. Please note that even the most minor changes must be revised and reviewed for approval.',
                'All revisions MUST be communicated with CCARD through the portal. Please note that even the most minor changes must be revised and reviewed for approval.',
            ],
            [
                'Who do I contact if I have questions regarding the animal care and use program or the IACUC?',
                'In BSU, you may visit the CCARD office. You may also refer to the contact page for additional contact information.',
                'Feel free to reach and inquire with us. You may contact ccard@bsu.edu.ph or refer to the contact page for more information.',
            ],
            [
                'Who do I contact if I have questions regarding the animal care and use program or the IACUC?',
                'Feel free to reach and inquire with us. You may contact ccard@bsu.edu.ph or refer to the contact page for more information.',
                'Feel free to reach and inquire with us. You may contact [ccard@bsu.edu.ph](https://mail.google.com/mail/?view=cm&fs=1&to=ccard%40bsu.edu.ph) or refer to the contact page for more information.',
            ],
            [
                'Who do I contact if I found an issue or have comments or suggestions about the portal?',
                'You may contact the developers at meryl.arnobit@gmail.com or malipe.sheldon01@gmail.com.',
                'You may contact the developers at [meryl.arnobit@gmail.com](https://mail.google.com/mail/?view=cm&fs=1&to=meryl.arnobit%40gmail.com) or [malipe.sheldon01@gmail.com](https://mail.google.com/mail/?view=cm&fs=1&to=malipe.sheldon01%40gmail.com).',
            ],
        ];

        $update = $this->connection->prepare("UPDATE `faqs` SET answer = ? WHERE question = ? AND answer = ?");
        if (! $update) return;
        foreach ($changes as [$question, $old, $new]) {
            $update->bind_param('sss', $new, $question, $old);
            $update->execute();
        }

        $question = 'Who do I contact if I found an issue or have comments or suggestions about the portal?';
        $answer   = 'You may contact the developers at [meryl.arnobit@gmail.com](https://mail.google.com/mail/?view=cm&fs=1&to=meryl.arnobit%40gmail.com) or [malipe.sheldon01@gmail.com](https://mail.google.com/mail/?view=cm&fs=1&to=malipe.sheldon01%40gmail.com).';
        $exists = $this->connection->prepare("SELECT 1 FROM `faqs` WHERE question = ?");
        if (! $exists) return;
        $exists->bind_param('s', $question);
        $exists->execute();
        if ($exists->get_result()->num_rows > 0) return;

        $insert = $this->connection->prepare(
            "INSERT INTO `faqs` (sort_order, question, answer) SELECT COALESCE(MAX(sort_order), -1) + 1, ?, ? FROM `faqs`"
        );
        if (! $insert) return;
        $insert->bind_param('ss', $question, $answer);
        $insert->execute();
    }

    private function backfillAboutTextCompliance(): void
    {
        $this->connection->query(
            "UPDATE `site_settings` SET setting_value = REPLACE(setting_value, 'Administrative Order No. 40, Series of 1998', 'Administrative Order No. 40, Series of 1999')
             WHERE setting_key = 'about_text'"
        );

        $clause     = Seeder::CHED_MEMO_CLAUSE;
        $separate   = "\n\n" . 'The Commission on Higher Education (CHED) has issued memoranda as part of its compliance with Department of Agriculture Administrative Order No. 40, Series of 1999, known as the Rules and Regulations on the Conduct of Scientific Procedures Using Animals, specifically the [CHED Memorandum dated April 23, 2015](https://www.facebook.com/bai.gov.ph/posts/commission-on-higher-education-ched-has-issued-memoranda-as-part-of-its-complian/400983116759988/).';
        $mergeCHED  = $this->connection->prepare(
            "UPDATE `site_settings` SET setting_value = REPLACE(REPLACE(setting_value, ?, ''), '(AO 40). Researchers', CONCAT('(AO 40)', ?, '. Researchers'))
             WHERE setting_key = 'about_text'"
        );
        if (! $mergeCHED) return;
        $mergeCHED->bind_param('ss', $separate, $clause);
        $mergeCHED->execute();
    }

    // Rebuilds status history from the audit log for protocols that have none yet, then runs
    // out of work: new protocols get their rows as they change. The last row always lands on
    // the protocol's real status, so protocols from before some audit actions existed get one
    // plain "moved to" row instead of a gap.
    private function backfillStatusHistory(): void
    {
        $c = $this->connection;

        $missing = $c->query(
            "SELECT p.id, p.user_id, p.status, p.submitted_at, p.updated_at,
                    TRIM(CONCAT(p.submitter_first_name, ' ', p.submitter_last_name)) AS submitter_name
             FROM `protocols` p
             WHERE NOT EXISTS (SELECT 1 FROM `protocol_status_history` h WHERE h.protocol_id = p.id)"
        );
        if (! $missing || $missing->num_rows === 0) return;

        $statuses = ['Under Review', 'Needs Revision', 'Reviewed', 'Endorsed', 'Approved'];

        $userIds = [];
        if ($users = $c->query("SELECT id FROM `users`")) {
            $userIds = array_flip(array_map('intval', array_column($users->fetch_all(MYSQLI_ASSOC), 'id')));
        }

        $eventsByProtocol = [];
        $events = $c->query(
            "SELECT target_id, action, user_id, username, role, details, old_status, new_status, created_at
             FROM `audit_logs`
             WHERE target_type = 'protocol'
               AND action IN ('status_updated', 'status_reverted', 'clearance_confirmed', 'protocol_returned', 'protocol_revised')
             ORDER BY created_at ASC, id ASC"
        );
        if ($events) {
            foreach ($events->fetch_all(MYSQLI_ASSOC) as $event) {
                $eventsByProtocol[(int) $event['target_id']][] = $event;
            }
        }

        $insert = $c->prepare(
            "INSERT INTO `protocol_status_history`
                (protocol_id, from_status, to_status, changed_by, changed_by_name, changed_by_role, reason, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        if (! $insert) return;

        $add = function (int $protocolId, ?string $from, string $to, ?int $by, ?string $name, ?string $role, ?string $reason, string $at) use ($insert, $userIds): void {
            $by = $by !== null && isset($userIds[$by]) ? $by : null;
            $insert->bind_param('ississss', $protocolId, $from, $to, $by, $name, $role, $reason, $at);
            $insert->execute();
        };

        foreach ($missing->fetch_all(MYSQLI_ASSOC) as $protocol) {
            $protocolId = (int) $protocol['id'];
            $current    = 'Under Review';

            // All of a protocol's rows or none, so a failure can't leave it half filled (and never retried)
            $c->begin_transaction();

            $add($protocolId, null, $current, $protocol['user_id'] !== null ? (int) $protocol['user_id'] : null, $protocol['submitter_name'] ?: null, 'researcher', null, $protocol['submitted_at']);

            foreach ($eventsByProtocol[$protocolId] ?? [] as $event) {
                $to = match ($event['action']) {
                    'clearance_confirmed' => 'Approved',
                    'protocol_returned'   => 'Needs Revision',
                    'protocol_revised'    => 'Under Review',
                    default               => $event['new_status']
                        ?: (preg_match('/^Status changed to: ([^.]+)/', (string) $event['details'], $m) ? trim($m[1]) : null),
                };
                if (! in_array($to, $statuses, true)) continue;

                $from = in_array($event['old_status'], $statuses, true) ? $event['old_status'] : $current;
                if ($from === $to) continue;

                $reason = null;
                if (preg_match('/\. Reason: (.*)$/s', (string) $event['details'], $m) || preg_match('/Comment: (.*)$/s', (string) $event['details'], $m)) {
                    $reason = mb_substr(trim($m[1]), 0, 1000) ?: null;
                }

                $add($protocolId, $from, $to, $event['user_id'] !== null ? (int) $event['user_id'] : null, $event['username'] ?: null, $event['role'] ?: null, $reason, $event['created_at']);
                $current = $to;
            }

            if ($current !== $protocol['status'] && in_array($protocol['status'], $statuses, true)) {
                $add($protocolId, $current, $protocol['status'], null, null, null, null, $protocol['updated_at']);
            }

            $c->commit();
        }
    }

    private function backfillReturnReasonVersions(): void
    {
        $this->connection->query(
            "UPDATE `protocol_return_reasons` r
             JOIN `protocol_versions` pv
                ON pv.protocol_id = r.protocol_id
               AND pv.file_type = 'protocol'
               AND pv.uploaded_at = (
                    SELECT MAX(pv2.uploaded_at)
                    FROM `protocol_versions` pv2
                    WHERE pv2.protocol_id = r.protocol_id
                      AND pv2.file_type = 'protocol'
                      AND pv2.uploaded_at <= r.created_at
               )
             SET r.version_id = pv.id
             WHERE r.version_id IS NULL"
        );
    }

    // Records default to Ongoing, but until the protocol is approved they are Pending
    private function backfillPendingRecordStatus(): void
    {
        $this->connection->query(
            "UPDATE `records` r
             JOIN `protocols` p ON p.id = r.protocol_id
             SET r.status = 'Pending'
             WHERE r.status = 'Ongoing' AND p.status <> 'Approved'"
        );
    }

    // ===== ONE-TIME BACKFILL: missing record details (demo data) =====
    // Fills blank details on records linked to a protocol with random values. Fields that already have a value are kept.
    // Sex and researcher type come from the submitting user first. Flag in site_settings, so it runs only once.
    private function backfillRecordDetails(): void
    {
        $c       = $this->connection;
        $flagKey = 'record_details_random_v1';

        $check = $c->prepare("SELECT 1 FROM `site_settings` WHERE setting_key = ?");
        if (! $check) return;
        $check->bind_param('s', $flagKey);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) return;

        $counts = [
            'Bats' => [5, 15],
            'Chickens' => [10, 30],
            'Ducks' => [10, 30],
            'Fish' => [20, 60],
            'Frogs' => [10, 30],
            'Fruit Flies' => [100, 300],
            'Goats' => [3, 8],
            'Guinea Pigs' => [8, 24],
            'Mice' => [12, 36],
            'Rabbits' => [4, 12],
            'Rats' => [12, 36],
        ];
        $advisers = ['Dr. Maria Santos', 'Dr. Ramon Dela Cruz', 'Dr. Elena Bautista', 'Prof. Carlos Mendoza', 'Dr. Angela Villanueva', 'Prof. Joseph Ramos'];
        $vets     = ['Dr. Jose Ramirez, DVM', 'Dr. Liza Fernandez, DVM', 'Dr. Mark Aquino, DVM', 'Dr. Patricia Navarro, DVM'];

        $result = $c->query(
            "SELECT r.id, r.animal_type, r.animal_count, r.sex, r.researcher_type, r.research_adviser, r.veterinarian,
                    r.research_duration_start, r.research_duration_end,
                    u.sex AS user_sex, u.researcher_type AS user_researcher_type
             FROM `records` r
             LEFT JOIN `users` u ON u.id = r.user_id
             WHERE r.protocol_id IS NOT NULL
               AND (r.animal_type IS NULL OR r.animal_type = '' OR r.animal_count IS NULL OR r.animal_count < 1
                    OR r.sex IS NULL OR r.sex = '' OR r.researcher_type IS NULL OR r.researcher_type = ''
                    OR r.research_adviser IS NULL OR r.research_adviser = ''
                    OR r.veterinarian IS NULL OR r.veterinarian = ''
                    OR r.research_duration_start IS NULL OR r.research_duration_end IS NULL)"
        );

        if ($result) {
            foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
                $changes = [];

                $type = $row['animal_type'];
                if ($type === null || $type === '') {
                    $type = RecordModel::ANIMAL_TYPES[array_rand(RecordModel::ANIMAL_TYPES)];
                    $changes['animal_type'] = $type;
                }
                if ($row['animal_count'] === null || (int) $row['animal_count'] < 1) {
                    [$min, $max] = $counts[$type] ?? [10, 30];
                    $changes['animal_count'] = random_int($min, $max);
                }
                if ($row['sex'] === null || $row['sex'] === '') {
                    $changes['sex'] = $row['user_sex'] ?: ['Male', 'Female'][random_int(0, 1)];
                }
                if ($row['researcher_type'] === null || $row['researcher_type'] === '') {
                    $changes['researcher_type'] = $row['user_researcher_type'] ?: UserModel::RESEARCHER_TYPES[array_rand(UserModel::RESEARCHER_TYPES)];
                }
                if ($row['research_adviser'] === null || $row['research_adviser'] === '') {
                    $changes['research_adviser'] = $advisers[array_rand($advisers)];
                }
                if ($row['veterinarian'] === null || $row['veterinarian'] === '') {
                    $changes['veterinarian'] = $vets[array_rand($vets)];
                }
                if ($row['research_duration_start'] === null && $row['research_duration_end'] === null) {
                    $start = new DateTimeImmutable('-' . random_int(7, 60) . ' days');
                    $changes['research_duration_start'] = $start->format('Y-m-d');
                    $changes['research_duration_end']   = $start->modify('+' . random_int(90, 180) . ' days')->format('Y-m-d');
                }
                if (! $changes) continue;

                $set    = implode(', ', array_map(fn($col) => "`$col` = ?", array_keys($changes)));
                $update = $c->prepare("UPDATE `records` SET $set WHERE id = ?");
                if (! $update) continue;

                $values   = array_values($changes);
                $values[] = $row['id'];
                $update->bind_param(str_repeat('s', count($values)), ...$values);
                $update->execute();
            }
        }

        $flagValue = '1';
        $flag      = $c->prepare("INSERT INTO `site_settings` (setting_key, setting_value) VALUES (?, ?)");
        if ($flag) {
            $flag->bind_param('ss', $flagKey, $flagValue);
            $flag->execute();
        }
    }

    // ===== ONE-TIME BACKFILL: DA regional office name =====
    // The office is now "Department of Agriculture - Regional Field Office - Cordillera Administrative Region (DA-RFO-CAR)" (plain hyphens, same as the other office names).
    // Rewrites every older spelling (DA-CARFU, DA-RFO CAR, "Field Unit" wording) already saved in the database.
    // Audit logs are left alone on purpose. Flag in site_settings, so later edits in Site Content are kept.
    private function backfillDaOfficeName(): void
    {
        $c       = $this->connection;
        $flagKey = 'da_office_name_v2';

        $check = $c->prepare("SELECT 1 FROM `site_settings` WHERE setting_key = ?");
        if (! $check) return;
        $check->bind_param('s', $flagKey);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) return;

        $full     = 'Department of Agriculture - Regional Field Office - Cordillera Administrative Region (DA-RFO-CAR)';
        $patterns = [
            // Long form, with or without "Regional Field Office" and with "Field Unit": any dash style
            '/Department of Agriculture\s*[-–—]\s*(?:Regional Field Office\s*(?:[-–—]\s*)?)?Cordillera Administrative Region(?:\s+Field Unit)?\s*\(\s*DA-(?:CARFU|RFO[\s-]CAR)\s*\)/u' => $full,
            // Short form on its own
            '/\bDA-CARFU\b/u'    => 'DA-RFO-CAR',
            '/\bDA-RFO CAR\b/u'  => 'DA-RFO-CAR',
        ];

        // table => [key column, text columns, whether to keep updated_at unchanged]
        $targets = [
            'contact_offices' => ['id',          ['name', 'facebook_label', 'director_role'], true],
            'site_settings'   => ['setting_key', ['setting_value'],                            false],
            'faqs'            => ['id',          ['question', 'answer'],                       true],
            'announcements'   => ['id',          ['title', 'body'],                            true],
            'notifications'   => ['id',          ['title', 'message'],                         false],
        ];

        $needles = ['%CARFU%', '%DA-RFO CAR%', '%Cordillera Administrative Region%'];

        foreach ($targets as $table => [$keyCol, $columns, $keepStamp]) {
            $where = [];
            foreach ($columns as $col) {
                foreach ($needles as $_) {
                    $where[] = "`$col` LIKE ?";
                }
            }
            $select = $c->prepare("SELECT `$keyCol`, " . implode(', ', array_map(fn($col) => "`$col`", $columns)) . " FROM `$table` WHERE " . implode(' OR ', $where));
            if (! $select) continue;

            $params = [];
            foreach ($columns as $_) {
                foreach ($needles as $needle) {
                    $params[] = $needle;
                }
            }
            $select->bind_param(str_repeat('s', count($params)), ...$params);
            $select->execute();
            $rows = $select->get_result()->fetch_all(MYSQLI_ASSOC);

            foreach ($rows as $row) {
                $changes = [];
                foreach ($columns as $col) {
                    $old = (string) ($row[$col] ?? '');
                    $new = $old;
                    foreach ($patterns as $pattern => $replacement) {
                        $new = preg_replace($pattern, $replacement, $new) ?? $new;
                    }
                    if ($new !== $old) {
                        $changes[$col] = $new;
                    }
                }
                if (! $changes) continue;

                $set = implode(', ', array_map(fn($col) => "`$col` = ?", array_keys($changes)));
                if ($keepStamp) {
                    $set .= ', `updated_at` = `updated_at`';
                }
                $update = $c->prepare("UPDATE `$table` SET $set WHERE `$keyCol` = ?");
                if (! $update) continue;

                $values   = array_values($changes);
                $values[] = $row[$keyCol];
                $update->bind_param(str_repeat('s', count($values)), ...$values);
                $update->execute();
            }
        }

        $flagValue = '1';
        $flag      = $c->prepare("INSERT INTO `site_settings` (setting_key, setting_value) VALUES (?, ?)");
        if ($flag) {
            $flag->bind_param('ss', $flagKey, $flagValue);
            $flag->execute();
        }
    }

    // ===== ONE-TIME BACKFILL: capitalize the first letter of research titles =====
    // New titles are already capitalized on save (capitalize_first_letter). This fixes the ones saved before that.
    // Protocols and records are updated together, so the title match used to link records to protocols still holds.
    // updated_at is kept unchanged. Flag in site_settings, so it runs only once.
    private function backfillResearchTitleCapitalization(): void
    {
        $c       = $this->connection;
        $flagKey = 'research_title_capitalized_v1';

        $check = $c->prepare("SELECT 1 FROM `site_settings` WHERE setting_key = ?");
        if (! $check) return;
        $check->bind_param('s', $flagKey);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) return;

        // table => [text column, whether the table has an updated_at to keep unchanged]
        $targets = [
            'protocols'              => [['title', 'previous_title'], true],
            'records'                => [['title_of_research'],       false],
            'protocol_drafts'        => [['title'],                   true],
            'protocol_title_history' => [['title'],                   false],
        ];

        foreach ($targets as $table => [$columns, $keepStamp]) {
            foreach ($columns as $col) {
                $set = "`$col` = CONCAT(UPPER(LEFT(`$col`, 1)), SUBSTRING(`$col`, 2))";
                if ($keepStamp) {
                    $set .= ', `updated_at` = `updated_at`';
                }
                // BINARY: the default collation ignores case, so compare the raw characters
                $c->query(
                    "UPDATE `$table` SET $set
                     WHERE `$col` IS NOT NULL AND `$col` <> ''
                       AND BINARY LEFT(`$col`, 1) <> BINARY UPPER(LEFT(`$col`, 1))"
                );
            }
        }

        $flagValue = '1';
        $flag      = $c->prepare("INSERT INTO `site_settings` (setting_key, setting_value) VALUES (?, ?)");
        if ($flag) {
            $flag->bind_param('ss', $flagKey, $flagValue);
            $flag->execute();
        }
    }

    // ===== ONE-TIME CLEANUP: records kept after Endorsed -> To Review -> Reviewed =====
    // Deleted here, then backfillMissingRecords() recreates them from the protocol. Flag in site_settings.
    private function clearStaleReturnedRecords(): void
    {
        $c       = $this->connection;
        $flagKey = 'stale_returned_records_cleared';

        $check = $c->prepare("SELECT 1 FROM `site_settings` WHERE setting_key = ?");
        if (! $check) return;
        $check->bind_param('s', $flagKey);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) return;

        $result = $c->query(
            "SELECT r.id
             FROM `records` r
             JOIN `protocols` p ON p.id = r.protocol_id
             WHERE p.deleted_at IS NULL
               AND p.status IN ('Reviewed', 'Endorsed', 'Approved')
               AND EXISTS (
                   SELECT 1 FROM `audit_logs` endorsed
                   JOIN `audit_logs` returned
                        ON returned.target_type = 'protocol' AND returned.target_id = endorsed.target_id
                       AND returned.id > endorsed.id
                       AND (returned.action = 'protocol_revised' OR returned.details LIKE 'Status changed to: Under Review%')
                   JOIN `audit_logs` reviewed
                        ON reviewed.target_type = 'protocol' AND reviewed.target_id = endorsed.target_id
                       AND reviewed.id > returned.id
                       AND reviewed.action = 'status_updated' AND reviewed.details = 'Status changed to: Reviewed'
                   WHERE endorsed.target_type = 'protocol' AND endorsed.target_id = p.id
                     AND endorsed.details = 'Status changed to: Endorsed'
               )"
        );
        if (! $result) return;

        $records = new RecordModel();
        foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
            $records->deleteWithFile((int) $row['id']);
        }

        $flagValue = '1';
        $flag      = $c->prepare("INSERT INTO `site_settings` (setting_key, setting_value) VALUES (?, ?)");
        if ($flag) {
            $flag->bind_param('ss', $flagKey, $flagValue);
            $flag->execute();
        }
    }

    // Adds a record for every Reviewed (or later) protocol that has none, e.g. when the
    // snapshot failed at review time. Reuses RecordModel so it matches the live behaviour.
    private function backfillMissingRecords(): void
    {
        $result = $this->connection->query(
            "SELECT p.id AS protocol_id, p.reference_no, p.ar_number, p.title AS research_title, p.user_id,
                    p.submitter_first_name, p.submitter_last_name, p.submitter_school, p.submitter_sex, p.submitter_researcher_type,
                    p.animal_type, p.animal_count, p.research_adviser, p.veterinarian,
                    p.research_duration_start, p.research_duration_end, p.status
             FROM `protocols` p
             JOIN `users` u ON u.id = p.user_id
             WHERE p.status IN ('Reviewed', 'Endorsed', 'Approved')
               AND p.deleted_at IS NULL
               AND NOT EXISTS (SELECT 1 FROM `records` r WHERE r.protocol_id = p.id)"
        );
        if (! $result) {
            return;
        }

        $records   = new RecordModel();
        $protocols = new ProtocolModel();

        foreach ($result->fetch_all(MYSQLI_ASSOC) as $protocol) {
            try {
                $version = $protocols->getLatestVersion((int) $protocol['protocol_id'], 'protocol');
                $records->snapshotFromProtocol($protocol, $version);

                if (!empty($protocol['ar_number'])) {
                    $records->setArNumberByProtocolId((int) $protocol['protocol_id'], $protocol['ar_number']);
                }
            } catch (Throwable $e) {
                error_log("Record backfill failed (protocol #{$protocol['protocol_id']}): " . $e->getMessage());
            }
        }
    }

    private function purgeAuthVersions(): void
    {
        $c = $this->connection;

        $exists = $c->query("SHOW COLUMNS FROM `protocol_versions` LIKE 'file_type'");
        if (! $exists || $exists->num_rows === 0) {
            return;
        }

        $result = $c->query("SELECT id, file_path FROM `protocol_versions` WHERE file_type = 'auth'");
        if (! $result || $result->num_rows === 0) {
            return;
        }

        $baseDir = dirname(__DIR__, 2) . '/storage/uploads/protocols/';
        while ($row = $result->fetch_assoc()) {
            $abs = $baseDir . $row['file_path'];
            if (is_file($abs)) {
                @unlink($abs);
            }
        }

        $c->query("DELETE FROM `protocol_versions` WHERE file_type = 'auth'");
    }

    // ===== SCHEMA HELPERS (DROP, ENUM, INDEX) =====
    private function dropColumn(string $table, string $column): void
    {
        $c = $this->connection;

        $exists = $c->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        if ($exists && $exists->num_rows > 0) {
            $c->query("ALTER TABLE `$table` DROP COLUMN `$column`");
        }
    }

    private function ensureEnumValues(string $table, string $column, array $values, string $default): void
    {
        $c = $this->connection;

        $result = $c->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        $row    = $result ? $result->fetch_assoc() : null;
        if (! $row) {
            return;
        }

        $target = "enum(" . implode(',', array_map(fn($v) => "'" . $c->real_escape_string($v) . "'", $values)) . ")";
        if ($row['Type'] !== $target) {
            $c->query("ALTER TABLE `$table` MODIFY COLUMN `$column` $target NOT NULL DEFAULT '$default'");
        }
    }

    private function dropIndex(string $table, string $indexName): void
    {
        $c = $this->connection;

        $exists = $c->query("SHOW INDEX FROM `$table` WHERE Key_name = '$indexName'");
        if ($exists && $exists->num_rows > 0 && !$c->query("ALTER TABLE `$table` DROP INDEX `$indexName`")) {
            error_log("Schema: could not drop index `$indexName` on `$table`: " . $c->error);
        }
    }

    private function ensureIndex(string $table, string $indexName, string $definition, bool $unique = false): void
    {
        $c = $this->connection;

        $exists = $c->query("SHOW INDEX FROM `$table` WHERE Key_name = '$indexName'");
        if ($exists && $exists->num_rows === 0) {
            $keyword = $unique ? 'UNIQUE INDEX' : 'INDEX';
            if (!$c->query("ALTER TABLE `$table` ADD $keyword `$indexName` $definition")) {
                error_log("Schema: could not add $keyword `$indexName` on `$table`: " . $c->error);
            }
        }
    }
}
