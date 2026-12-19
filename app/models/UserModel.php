<?php

class UserModel extends Model
{
  public $table = 'users';

  public const RESEARCHER_TYPES = ['Student', 'Student-Faculty', 'Faculty', 'Staff', 'External Researcher'];

  public const SCHOOLS = [
    'Abra High School',
    'Abra State Institute of Science and Technology',
    'Abra Valley Colleges',
    'Apayao State College',
    'Assumption Academy',
    'Baguio Achievers\' Academy',
    'Baguio Central University',
    'Baguio City Academy College',
    'Baguio City National High School',
    'Baguio City National Science High School',
    'Baguio College of Technology',
    'Baguio Patriotic High School',
    'Baguio Siloam Christian Academy',
    'Baguio Vision Christian Academy Foundation, Inc.',
    'Benguet State University - Bokod Campus',
    'Benguet State University - Buguias Campus',
    'Benguet State University - La Trinidad Campus',
    'Benguet State University - Secondary Laboratory School',
    'Berkeley School',
    'Bontoc Mountain Province National High School',
    'BVS College',
    'Cordillera A+ Computer Technology College',
    'Cordillera Career Development College',
    'Cordillera Regional Science High School',
    'Concordia College of Benguet, Inc.',
    'Data Center College of the Philippines',
    'Data Center College of the Philippines of Baguio City',
    'Divine Word College of Bangued',
    'Don Bosco High School',
    'Easter College',
    'Ifugao Provincial Science High School',
    'Ifugao State University',
    'International School of Asia and the Pacific - Kalinga Campus',
    'Kalinga State University',
    'King\'s College of the Philippines',
    'Mountain Province State Polytechnic College',
    'Mountain Province State University',
    'NorthPhil Polytechnic Institute, Inc.',
    'Northskills Polytechnic College, Inc.',
    'Philippine Military Academy',
    'Philippine Nazarene College',
    'Philippine Science High School - Cordillera Administrative Region Campus',
    'Pines City Colleges',
    'Saint Louis School, Inc. - Center High School Department',
    'Saint Louis University',
    'Saint Louis University Laboratory High School',
    'Saint Paul\'s Academy of Sayangan, Inc.',
    'Small World Christian School Foundation',
    'Star Colleges',
    'STI College - Baguio',
    'University of Baguio',
    'University of Baguio High School',
    'University of Baguio Science High School',
    'University of the Cordilleras',
    'University of the Cordilleras - Senior High School',
    'University of the Philippines Baguio',
  ];

  // Schools whose researchers must pay the clearance fee in person
  public const IN_PERSON_ONLY_SCHOOLS = [
    'Benguet State University - La Trinidad Campus',
    'Benguet State University - Secondary Laboratory School',
  ];

  public static function mustPayInPerson(?string $school): bool
  {
    return in_array(trim($school ?? ''), self::IN_PERSON_ONLY_SCHOOLS, true);
  }

  // ===== GETTING USERS =====

  // An email is unique within an account type ('researcher' or 'personnel'), so the same address can hold one of each
  public function getUserByEmail(string $email, string $accountType)
  {
    $stmt = $this->connection->prepare("SELECT * FROM $this->table WHERE email = ? AND account_type = ?");
    $stmt->bind_param('ss', $email, $accountType);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
  }

  // Every account that uses this address (for events that concern the address itself)
  public function getUsersByEmail(string $email): array
  {
    $stmt = $this->connection->prepare("SELECT * FROM $this->table WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  }

  // True when another account of the same type already uses this email
  public function isEmailTakenByAnother(string $email, int $excludeId): bool
  {
    $stmt = $this->connection->prepare("SELECT 1 FROM $this->table WHERE email = ? AND id != ? AND account_type = (SELECT account_type FROM $this->table WHERE id = ?) LIMIT 1");
    $stmt->bind_param('sii', $email, $excludeId, $excludeId);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
  }

  public function getUserByUsername($username)
  {
    $stmt = $this->connection->prepare("SELECT * FROM $this->table WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
  }

  public function getUser($id)
  {
    $stmt = $this->connection->prepare("SELECT * FROM $this->table WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
  }

  // ===== AUDIT LOGS =====

  public function getAuditLogDateRange(): array
  {
    $result = $this->connection->query(
      "SELECT MIN(DATE(created_at)) AS earliest, MAX(DATE(created_at)) AS latest FROM audit_logs"
    );
    return $result->fetch_assoc() ?: ['earliest' => null, 'latest' => null];
  }

  private function buildAuditLogFilters(?string $fromDate, ?string $toDate): array
  {
    $conditions = [];
    $types      = '';
    $params     = [];

    if ($fromDate !== null && $fromDate !== '') {
      $conditions[] = 'created_at >= ?';
      $types       .= 's';
      $params[]     = $fromDate . ' 00:00:00';
    }

    if ($toDate !== null && $toDate !== '') {
      $conditions[] = 'created_at <= ?';
      $types       .= 's';
      $params[]     = $toDate . ' 23:59:59';
    }

    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    return [$where, $params, $types];
  }

  public function getAuditLogs(?string $fromDate = null, ?string $toDate = null, ?int $limit = null, int $offset = 0): array
  {
    [$where, $params, $types] = $this->buildAuditLogFilters($fromDate, $toDate);

    $sql = "SELECT created_at, username, role, action, target_type, target_id, details, ip_address
      FROM audit_logs$where ORDER BY created_at DESC";

    if ($limit !== null) {
      $sql     .= ' LIMIT ? OFFSET ?';
      $types   .= 'ii';
      $params[] = $limit;
      $params[] = $offset;
    }

    $stmt = $this->connection->prepare($sql);

    if (!empty($params)) {
      $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  }

  public function countAuditLogs(?string $fromDate = null, ?string $toDate = null): int
  {
    [$where, $params, $types] = $this->buildAuditLogFilters($fromDate, $toDate);

    $stmt = $this->connection->prepare("SELECT COUNT(*) FROM audit_logs$where");

    if (!empty($params)) {
      $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0];
  }

  // ===== IACUC TRAINING CERTIFICATE =====

  public function getCert(int $userId): ?array
  {
    $stmt = $this->connection->prepare(
      "SELECT u.cert_path, u.cert_original_name, u.cert_uploaded_at, u.cert_status, u.cert_reviewed_by, u.cert_reviewed_at, u.cert_note,
        NULLIF(TRIM(CONCAT(r.first_name, ' ', r.last_name)), '') AS cert_reviewer_name, r.role AS cert_reviewer_role
      FROM $this->table u LEFT JOIN $this->table r ON r.id = u.cert_reviewed_by
      WHERE u.id = ? AND u.cert_path IS NOT NULL"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
  }

  public function hasCert(int $userId): bool
  {
    return $this->getCert($userId) !== null;
  }

  public function saveCert(int $userId, string $relPath, string $originalName): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE $this->table
      SET cert_path = ?, cert_original_name = ?, cert_uploaded_at = NOW(),
          cert_status = 'pending', cert_reviewed_by = NULL, cert_reviewed_at = NULL, cert_note = NULL
      WHERE id = ?"
    );
    $stmt->bind_param('ssi', $relPath, $originalName, $userId);

    return $stmt->execute() && $this->addCertHistory($userId, 'submitted', $userId);
  }

  public function setCertStatus(int $userId, string $status, ?int $actorId = null, ?string $note = null): bool
  {
    if (!in_array($status, ['pending', 'verified', 'rejected'], true)) return false;

    $reviewedBy = $status === 'pending' ? null : $actorId;
    $note       = $status === 'rejected' ? $note : null;
    $guard      = $status === 'pending' ? '' : " AND cert_status = 'pending'";

    $stmt = $this->connection->prepare(
      "UPDATE $this->table
      SET cert_status = ?, cert_reviewed_by = ?, cert_reviewed_at = IF(? = 'pending', NULL, NOW()), cert_note = ?
      WHERE id = ?$guard"
    );
    $stmt->bind_param('sissi', $status, $reviewedBy, $status, $note, $userId);
    $stmt->execute();

    return $stmt->affected_rows > 0;
  }

  public function addCertHistory(int $userId, string $action, ?int $actorId = null, ?string $note = null): bool
  {
    $stmt = $this->connection->prepare(
      "INSERT INTO cert_history (user_id, file_path, original_name, action, note, actor_id)
      SELECT id, cert_path, cert_original_name, ?, ?, ? FROM $this->table WHERE id = ? AND cert_path IS NOT NULL"
    );
    $stmt->bind_param('ssii', $action, $note, $actorId, $userId);
    return $stmt->execute();
  }

  public function getCertHistory(int $userId): array
  {
    $stmt = $this->connection->prepare(
      "SELECT h.id, h.action, h.note, h.file_path, h.original_name, h.created_at, h.actor_id, CONCAT(u.first_name, ' ', u.last_name) AS actor_name, u.role AS actor_role
      FROM cert_history h LEFT JOIN $this->table u ON u.id = h.actor_id
      WHERE h.user_id = ? ORDER BY h.id DESC"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  }

  public function getCertHistoryEntry(int $historyId): ?array
  {
    $stmt = $this->connection->prepare("SELECT file_path, original_name FROM cert_history WHERE id = ?");
    $stmt->bind_param('i', $historyId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
  }

  // ===== WELCOME POPUP =====
  public function markWelcomeSeen(int $id): bool
  {
    $stmt = $this->connection->prepare("UPDATE $this->table SET welcome_seen = 1 WHERE id = ?");
    $stmt->bind_param('i', $id);
    return $stmt->execute();
  }

  // ===== SAVED VIEW (sort and status filter, kept on the account so every device matches) =====
  private const SORT_PATTERN = '/^(updated|submitted|title|status)_(asc|desc)$/';
  private const STATUS_PATTERN = '/^(to-review|returned-for-revision|reviewed|endorsed|approved)?$/';

  private const VIEW_PREFERENCES = [
    'protocolsSort'   => self::SORT_PATTERN,
    'inboxSort'       => self::SORT_PATTERN,
    'inboxStatus'     => self::STATUS_PATTERN,
    'protocolsStatus' => self::STATUS_PATTERN,
  ];

  public function saveViewPreference(int $id, string $key, string $value): bool
  {
    if (!isset(self::VIEW_PREFERENCES[$key]) || !preg_match(self::VIEW_PREFERENCES[$key], $value)) {
      return false;
    }

    $saved = json_decode($this->getUser($id)['view_preferences'] ?? '', true) ?: [];
    $saved[$key] = $value;
    $json = json_encode($saved);

    $stmt = $this->connection->prepare("UPDATE $this->table SET view_preferences = ? WHERE id = ?");
    $stmt->bind_param('si', $json, $id);
    return $stmt->execute();
  }

  // ===== CREATE UPDATE DELETE =====

  public function insertUser(
    string $username,
    string $first_name,
    string $last_name,
    string $email,
    string $passwordHash,
    string $role = 'researcher',
    string $status = 'active',
    ?string $phone_number = null,
    ?string $school = null,
    ?string $sex = null,
    ?string $researcher_type = null,
    bool $consented = false
  ): bool {
    $stmt = $this->connection->prepare(
      "INSERT INTO `$this->table`
      (username, first_name, last_name, email, phone_number, school, sex, researcher_type, password, role, status, privacy_consent_at)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, IF(?, NOW(), NULL))"
    );

    $consent = (int) $consented;
    $stmt->bind_param('sssssssssssi', $username, $first_name, $last_name, $email, $phone_number, $school, $sex, $researcher_type, $passwordHash, $role, $status, $consent);
    return $stmt->execute();
  }

  public function updateUser(int $id, array $input): bool
  {
    $username     = $input['username'];
    $first_name   = $input['first_name'];
    $last_name    = $input['last_name'];
    $email        = $input['email'];
    $phone_number = $input['phone_number'] ?: null;
    $school       = $input['school'] ?? null;
    $sex          = $input['sex'] ?? null;
    $researcher_type = ($input['researcher_type'] ?? '') ?: null;
    $role         = $input['role'];

    if (!empty($input['password'])) {
      $password = $input['password'];
      $stmt = $this->connection->prepare(
        "UPDATE $this->table 
          SET username=?, first_name=?, last_name=?, email=?, phone_number=?, school=?, sex=?, researcher_type=?, role=?, password=? 
          WHERE id=?"
      );

      $stmt->bind_param('ssssssssssi', $username, $first_name, $last_name, $email, $phone_number, $school, $sex, $researcher_type, $role, $password, $id);
    } else {
      $stmt = $this->connection->prepare(
        "UPDATE $this->table 
          SET username=?, first_name=?, last_name=?, email=?, phone_number=?, school=?, sex=?, researcher_type=?, role=? 
          WHERE id=?"
      );
      $stmt->bind_param('sssssssssi', $username, $first_name, $last_name, $email, $phone_number, $school, $sex, $researcher_type, $role, $id);
    }

    return $stmt->execute();
  }

  // ===== EMAIL NOTIFICATION SETTINGS =====
  public function updateEmailNotifications(int $id, bool $enabled): bool
  {
    $val = $enabled ? 1 : 0;
    $stmt = $this->connection->prepare("UPDATE $this->table SET email_notifications = ? WHERE id = ?");
    $stmt->bind_param('ii', $val, $id);
    return $stmt->execute();
  }

  public function updateEmailProviderBlocked(int $id, bool $blocked): bool
  {
    $val = $blocked ? 1 : 0;
    $stmt = $this->connection->prepare("UPDATE $this->table SET email_provider_blocked = ? WHERE id = ?");
    $stmt->bind_param('ii', $val, $id);
    return $stmt->execute();
  }

  public function markEmailProviderUnsubscribed(int $id): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE $this->table SET email_notifications = 0, email_provider_blocked = 1 WHERE id = ?"
    );
    $stmt->bind_param('i', $id);
    return $stmt->execute();
  }

  // ===== DELETE / DEACTIVATE ACCOUNT =====
  public function getCertFiles(int $id): array
  {
    $stmt = $this->connection->prepare("SELECT file_path FROM cert_history WHERE user_id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'file_path');
  }

  public function removeCertFiles(array $certFiles): void
  {
    foreach ($certFiles as $certFile) {
      @unlink(dirname(__DIR__, 2) . '/storage/uploads/protocols/' . $certFile);
    }
  }

  public function deleteUser(int $id): bool
  {
    $anonUsername   = 'deleted_user_' . $id . '_' . bin2hex(random_bytes(3));
    $anonEmail      = $anonUsername . '@deleted.local';
    $randomPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

    $stmt = $this->connection->prepare(
      "UPDATE $this->table
          SET username = ?, first_name = 'Deleted', last_name = 'User',
              email = ?, phone_number = NULL, school = NULL, sex = NULL, researcher_type = NULL,
              password = ?, status = 'deleted',
              cert_path = NULL, cert_original_name = NULL, cert_uploaded_at = NULL,
              cert_status = NULL, cert_reviewed_by = NULL, cert_reviewed_at = NULL, cert_note = NULL
        WHERE id = ?"
    );
    $stmt->bind_param('sssi', $anonUsername, $anonEmail, $randomPassword, $id);
    $ok = $stmt->execute();

    if ($ok) {
      $stmt = $this->connection->prepare("DELETE FROM cert_history WHERE user_id = ?");
      $stmt->bind_param('i', $id);
      $ok = $stmt->execute();
    }

    return $ok;
  }

  public function isLastActiveStaff(int $id): bool
  {
    $stmt = $this->connection->prepare(
      "SELECT COUNT(*) FROM $this->table WHERE role = 'staff' AND status = 'active' AND id != ?"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0] === 0;
  }

  // Only an active account can be deactivated, so a pending or deleted one can never be revived by accident
  public function deactivateUser(int $id, string $reason): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE $this->table SET status = 'deactivated', deactivated_at = NOW(), deactivation_reason = ? WHERE id = ? AND status = 'active'"
    );
    $stmt->bind_param('si', $reason, $id);
    return $stmt->execute() && $stmt->affected_rows > 0;
  }

  public function markExpiryWarned(int $id, string $expiryDate): bool
  {
    $stmt = $this->connection->prepare("UPDATE $this->table SET expiry_warned_for = ? WHERE id = ?");
    $stmt->bind_param('si', $expiryDate, $id);
    return $stmt->execute();
  }

  // Restarts the dormancy clock too, and stamps reactivated_at so the clearance expiry sweep leaves the account alone
  // until a clearance that ends AFTER this moment expires (see RecordModel::getUsersWithExpiredClearances)
  public function reactivateUser(int $id): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE $this->table SET status = 'active', deactivated_at = NULL, deactivation_reason = NULL, reactivated_at = NOW(), last_login_at = NOW()
       WHERE id = ? AND status = 'deactivated'"
    );
    $stmt->bind_param('i', $id);
    return $stmt->execute() && $stmt->affected_rows > 0;
  }

  public function touchLastLogin(int $id): bool
  {
    $stmt = $this->connection->prepare("UPDATE $this->table SET last_login_at = NOW() WHERE id = ?");
    $stmt->bind_param('i', $id);
    return $stmt->execute();
  }

  // Active personnel who have not signed in for $months months (never-signed-in accounts count from when they were created)
  // Pass $onlyId to check a single account instead of everyone
  public function getDormantPersonnelIds(int $months, int $exceptId = 0, int $onlyId = 0): array
  {
    $stmt = $this->connection->prepare(
      "SELECT id FROM $this->table
       WHERE role IN ('staff', 'reviewer') AND status = 'active' AND id != ? AND (? = 0 OR id = ?)
         AND COALESCE(last_login_at, created_at) < DATE_SUB(NOW(), INTERVAL ? MONTH)"
    );
    $stmt->bind_param('iiii', $exceptId, $onlyId, $onlyId, $months);
    $stmt->execute();
    return array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id'));
  }

  // ===== OTHER =====

  public function getPendingUsers(): array
  {
    $stmt = $this->connection->prepare(
      "SELECT id, username, first_name, last_name, email, role, created_at
      FROM $this->table WHERE status = 'pending' ORDER BY created_at ASC"
    );
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  }

  public function approveUser(int $id): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE $this->table SET status = 'active', last_login_at = NOW() WHERE id = ? AND status = 'pending'"
    );
    $stmt->bind_param('i', $id);
    return $stmt->execute();
  }

  public function rejectUser(int $id): bool
  {
    $stmt = $this->connection->prepare(
      "DELETE FROM $this->table WHERE id = ? AND status = 'pending'"
    );
    $stmt->bind_param('i', $id);
    return $stmt->execute();
  }

  // ===== PERSONNEL MANAGEMENT =====

  public function getPersonnelAccounts(): array
  {
    $stmt = $this->connection->prepare(
      "SELECT id, username, first_name, last_name, email, role, status, last_login_at, deactivated_at, deactivation_reason
      FROM $this->table
      WHERE role IN ('staff', 'reviewer') AND status NOT IN ('pending', 'deleted')
      ORDER BY FIELD(role, 'staff', 'reviewer'), first_name, last_name"
    );
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  }

  public function updateUserRole(int $id, string $role): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE $this->table SET role = ? WHERE id = ? AND role IN ('staff', 'reviewer')"
    );
    $stmt->bind_param('si', $role, $id);
    return $stmt->execute();
  }

  // ===== FORGOT PASSWORD =====

  public function createPasswordReset(int $user_id, string $token): bool
  {
    $stmt = $this->connection->prepare(
      "DELETE FROM password_resets WHERE user_id = ? AND (used = 1 OR expires_at <= NOW())"
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();

    $stmt = $this->connection->prepare(
      "INSERT INTO password_resets (user_id, token, expires_at)
        VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))"
    );
    $hash = hash('sha256', $token);
    $stmt->bind_param('is', $user_id, $hash);
    return $stmt->execute();
  }

  public function getPasswordReset(string $token): ?array
  {
    $stmt = $this->connection->prepare(
      "SELECT * FROM password_resets
        WHERE token = ? AND used = 0 AND expires_at > NOW()"
    );
    $hash = hash('sha256', $token);
    $stmt->bind_param('s', $hash);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
  }

  public function secondsSinceLastPasswordReset(int $user_id): ?int
  {
    return $this->secondsSinceLatestToken('password_resets', $user_id);
  }

  public function markResetsUsed(int $user_id): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE password_resets SET used = 1 WHERE user_id = ?"
    );
    $stmt->bind_param('i', $user_id);
    return $stmt->execute();
  }

  public function updatePassword(int $id, string $hash): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE users SET password = ? WHERE id = ?"
    );
    $stmt->bind_param('si', $hash, $id);
    return $stmt->execute();
  }

  // ===== EMAIL VERIFICATION =====

  public function createEmailVerification(int $user_id, string $token): bool
  {
    $stmt = $this->connection->prepare(
      "DELETE FROM email_verifications WHERE user_id = ?"
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();

    $stmt = $this->connection->prepare(
      "INSERT INTO email_verifications (user_id, token, expires_at)
        VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))"
    );
    $stmt->bind_param('is', $user_id, $token);
    return $stmt->execute();
  }

  public function getEmailVerification(string $token): ?array
  {
    $stmt = $this->connection->prepare(
      "SELECT * FROM email_verifications
        WHERE token = ? AND used = 0 AND expires_at > NOW()"
    );
    $stmt->bind_param('s', $token);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
  }

  public function markEmailVerificationUsed(string $token): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE email_verifications SET used = 1 WHERE token = ?"
    );
    $stmt->bind_param('s', $token);
    return $stmt->execute();
  }

  public function markEmailVerified(int $user_id): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE $this->table SET email_verified = 1 WHERE id = ?"
    );
    $stmt->bind_param('i', $user_id);
    return $stmt->execute();
  }

  public function updateEmail(int $user_id, string $email): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE $this->table SET email = ?, email_verified = 0 WHERE id = ?"
    );
    $stmt->bind_param('si', $email, $user_id);
    return $stmt->execute();
  }

  public function markEmailUnverified(int $user_id): bool
  {
    $stmt = $this->connection->prepare(
      "UPDATE $this->table SET email_verified = 0 WHERE id = ?"
    );
    $stmt->bind_param('i', $user_id);
    return $stmt->execute();
  }

  public function secondsSinceLastVerificationEmail(int $user_id): ?int
  {
    return $this->secondsSinceLatestToken('email_verifications', $user_id);
  }

  private function secondsSinceLatestToken(string $table, int $user_id): ?int
  {
    $stmt = $this->connection->prepare(
      "SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS elapsed
        FROM $table WHERE user_id = ?
        ORDER BY created_at DESC LIMIT 1"
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? (int) $row['elapsed'] : null;
  }

  // ===== LOGIN ATTEMPTS =====

  public function countRecentAttempts(string $identifier, int $windowSeconds = 900): int
  {
    $stmt = $this->connection->prepare(
      "SELECT COUNT(*) AS cnt FROM login_attempts
        WHERE identifier = ?
        AND attempted_at > DATE_SUB(NOW(), INTERVAL ? SECOND)"
    );
    $stmt->bind_param('si', $identifier, $windowSeconds);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_assoc()['cnt'];
  }

  public function recordLoginAttempt(string $identifier): void
  {
    $stmt = $this->connection->prepare(
      "INSERT INTO login_attempts (identifier) VALUES (?)"
    );
    $stmt->bind_param('s', $identifier);
    $stmt->execute();
  }

  public function clearLoginAttempts(string $identifier): void
  {
    $stmt = $this->connection->prepare(
      "DELETE FROM login_attempts WHERE identifier = ?"
    );
    $stmt->bind_param('s', $identifier);
    $stmt->execute();
  }

  // ===== STAFF INVITE TOKENS =====

  public function createInviteToken(string $role = 'reviewer', int $hoursValid = 48): string
  {
    $token = bin2hex(random_bytes(32));

    $stmt = $this->connection->prepare(
      "INSERT INTO invite_tokens (token, role, expires_at)
        VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR))"
    );
    $stmt->bind_param('ssi', $token, $role, $hoursValid);
    $stmt->execute();

    return $token;
  }

  public function getValidInviteToken(string $token): ?array
  {
    $stmt = $this->connection->prepare(
      "SELECT * FROM invite_tokens
        WHERE token = ? AND used = 0 AND expires_at > NOW()"
    );
    $stmt->bind_param('s', $token);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
  }

  public function consumeInviteToken(string $token, int $userId): void
  {
    $stmt = $this->connection->prepare(
      "UPDATE invite_tokens SET used = 1, used_by = ? WHERE token = ?"
    );
    $stmt->bind_param('is', $userId, $token);
    $stmt->execute();
  }
}
