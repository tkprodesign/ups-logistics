<?php
declare(strict_types=1);

function nfc_get_application(string $userId, bool $create = true): ?array
{
    $pdo = nfc_db();
    $stmt = $pdo->prepare('SELECT * FROM kyc_applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1');
    $stmt->execute([$userId]);
    $app = $stmt->fetch();

    if ($app && in_array($app['status'], ['draft', 'more_info_required'], true)) {
        return $app;
    }
    if (!$create) {
        return $app ?: null;
    }

    $id = nfc_uuid();
    $pdo->prepare("INSERT INTO kyc_applications (id, user_id, status, current_step) VALUES (?, ?, 'draft', 1)")->execute([$id, $userId]);
    return ['id' => $id, 'user_id' => $userId, 'status' => 'draft', 'current_step' => 1];
}

function nfc_save_kyc_step(string $userId, int $step, array $input): void
{
    if ($step < 1 || $step > 4) {
        throw new InvalidArgumentException('Invalid application step.');
    }
    $app = nfc_get_application($userId);
    if (!$app || !in_array($app['status'], ['draft', 'more_info_required'], true)) {
        throw new RuntimeException('This application is locked while it is being reviewed.');
    }

    $pdo = nfc_db();
    $id = $app['id'];
    if ($step === 1) {
        $legalName = trim((string) ($input['legal_name'] ?? ''));
        $dob = trim((string) ($input['date_of_birth'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        if ($legalName === '' || mb_strlen($legalName) > 255 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
            throw new InvalidArgumentException('Enter your full legal name and date of birth.');
        }
        $date = DateTime::createFromFormat('!Y-m-d', $dob);
        if (!$date || $date->format('Y-m-d') !== $dob || $date >= new DateTime('today')) {
            throw new InvalidArgumentException('Enter a valid date of birth in the past.');
        }
        $stmt = $pdo->prepare('INSERT INTO kyc_personal_details (application_id, legal_name, title, gender, postal_code, date_of_birth, phone) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE legal_name=VALUES(legal_name), title=VALUES(title), gender=VALUES(gender), postal_code=VALUES(postal_code), date_of_birth=VALUES(date_of_birth), phone=VALUES(phone)');
        $stmt->execute([$id, $legalName, trim((string) ($input['title'] ?? '')) ?: null, trim((string) ($input['gender'] ?? '')) ?: null, trim((string) ($input['postal_code'] ?? '')) ?: null, $dob, $phone ?: null]);
    } elseif ($step === 2) {
        $account = (string) ($input['account_type_code'] ?? '');
        $employment = (string) ($input['employment_type_code'] ?? '');
        $income = (string) ($input['annual_income_band'] ?? '');
        $allowedAccount = ['personal', 'business'];
        $allowedEmployment = ['employed', 'self_employed', 'student', 'retired', 'unemployed'];
        $allowedIncome = ['under_25000', '25000_49999', '50000_99999', '100000_249999', '250000_plus', 'prefer_not_to_say'];
        if (!in_array($account, $allowedAccount, true) || !in_array($employment, $allowedEmployment, true) || !in_array($income, $allowedIncome, true)) {
            throw new InvalidArgumentException('Choose a valid account type, employment status and income range.');
        }
        $stmt = $pdo->prepare('INSERT INTO kyc_employment_details (application_id, account_type_code, employment_type_code, annual_income_band) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE account_type_code=VALUES(account_type_code), employment_type_code=VALUES(employment_type_code), annual_income_band=VALUES(annual_income_band)');
        $stmt->execute([$id, $account, $employment, $income]);
    } elseif ($step === 3) {
        $line = trim((string) ($input['address_line'] ?? ''));
        $city = trim((string) ($input['city'] ?? ''));
        $state = trim((string) ($input['state_province'] ?? ''));
        $nationality = trim((string) ($input['nationality'] ?? ''));
        if ($line === '' || $city === '' || $state === '' || $nationality === '') {
            throw new InvalidArgumentException('Complete your residential address, city, state and nationality.');
        }
        $stmt = $pdo->prepare('INSERT INTO kyc_addresses (application_id, address_line, city, state_province, nationality) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE address_line=VALUES(address_line), city=VALUES(city), state_province=VALUES(state_province), nationality=VALUES(nationality)');
        $stmt->execute([$id, $line, $city, $state, $nationality]);
    } else {
        $name = trim((string) ($input['legal_name'] ?? ''));
        $relationship = trim((string) ($input['relationship'] ?? ''));
        $age = (int) ($input['age'] ?? 0);
        if ($name === '' || $relationship === '' || $age < 18 || $age > 120) {
            throw new InvalidArgumentException('Enter the next of kin full name, relationship and a valid age (18–120).');
        }
        $stmt = $pdo->prepare('INSERT INTO kyc_next_of_kin (application_id, legal_name, address, relationship, age) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE legal_name=VALUES(legal_name), address=VALUES(address), relationship=VALUES(relationship), age=VALUES(age)');
        $stmt->execute([$id, $name, trim((string) ($input['address'] ?? '')) ?: null, $relationship, $age]);
    }

    $pdo->prepare('UPDATE kyc_applications SET current_step = GREATEST(current_step, ?) WHERE id = ?')->execute([$step + 1, $id]);
}

function nfc_upload_kyc_document(string $userId, array $file, string $type): void
{
    $app = nfc_get_application($userId);
    if (!$app || !in_array($app['status'], ['draft', 'more_info_required'], true)) {
        throw new RuntimeException('This application is locked while it is being reviewed.');
    }
    if (!in_array($type, ['identity_document', 'proof_of_address'], true)) {
        throw new InvalidArgumentException('Choose a valid document category.');
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Choose a document to upload.');
    }

    $config = nfc_config();
    $max = max(1024, (int) ($config['upload_max_bytes'] ?? 5242880));
    $size = (int) ($file['size'] ?? 0);
    if ($size < 1 || $size > $max) {
        throw new InvalidArgumentException('Each document must be smaller than ' . (int) floor($max / 1048576) . ' MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($extensions[$mime])) {
        throw new InvalidArgumentException('Only PDF, JPEG and PNG documents are accepted.');
    }

    $storageDir = dirname(__DIR__) . '/storage/kyc';
    if (!is_dir($storageDir) && !mkdir($storageDir, 0700, true) && !is_dir($storageDir)) {
        throw new RuntimeException('Private document storage is not available.');
    }
    $id = nfc_uuid();
    $filename = $id . '.' . $extensions[$mime];
    $target = $storageDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('The document could not be saved.');
    }
    chmod($target, 0600);
    $hash = hash_file('sha256', $target);
    $original = basename((string) ($file['name'] ?? 'document'));
    $original = preg_replace('/[^A-Za-z0-9._ -]/', '_', $original);
    $original = substr($original, 0, 255);

    try {
        $stmt = nfc_db()->prepare("INSERT INTO kyc_documents (id, application_id, document_type, document_slot, storage_key, original_filename, mime_type, file_size_bytes, sha256_hash, verification_status) VALUES (?, ?, ?, 'primary', ?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$id, $app['id'], $type, $filename, $original, $mime, $size, $hash]);
    } catch (Throwable $e) {
        @unlink($target);
        throw $e;
    }
    nfc_db()->prepare('UPDATE kyc_applications SET current_step = 5 WHERE id = ?')->execute([$app['id']]);
}

function nfc_submit_kyc(string $userId): void
{
    $app = nfc_get_application($userId, false);
    if (!$app || !in_array($app['status'], ['draft', 'more_info_required'], true)) {
        throw new RuntimeException('There is no editable application to submit.');
    }
    $pdo = nfc_db();
    $id = $app['id'];

    foreach (['kyc_personal_details', 'kyc_employment_details', 'kyc_addresses', 'kyc_next_of_kin'] as $table) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE application_id = ?");
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() !== 1) {
            throw new RuntimeException('Complete all four information pages before submitting.');
        }
    }
    $stmt = $pdo->prepare("SELECT document_type, COUNT(*) AS total FROM kyc_documents WHERE application_id = ? GROUP BY document_type");
    $stmt->execute([$id]);
    $types = [];
    foreach ($stmt->fetchAll() as $row) {
        $types[$row['document_type']] = (int) $row['total'];
    }
    if (empty($types['identity_document']) || empty($types['proof_of_address'])) {
        throw new RuntimeException('Upload both an identity document and proof of address before submitting.');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE kyc_applications SET status = 'submitted', submitted_at = UTC_TIMESTAMP(), current_step = 5 WHERE id = ?")->execute([$id]);
        $pdo->prepare("INSERT INTO kyc_review_events (id, application_id, reviewer_id, event_type, from_status, to_status, reason) VALUES (?, ?, NULL, 'submitted', ?, 'submitted', 'Customer submitted the KYC application.')")->execute([nfc_uuid(), $id, $app['status']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function nfc_admin_applications(): array
{
    return nfc_db()->query("SELECT a.id, a.status, a.submitted_at, a.created_at, u.name, u.email FROM kyc_applications a JOIN users u ON u.id = a.user_id ORDER BY CASE a.status WHEN 'submitted' THEN 0 WHEN 'under_review' THEN 1 WHEN 'more_info_required' THEN 2 ELSE 3 END, a.submitted_at ASC")->fetchAll();
}

function nfc_admin_application(string $id): ?array
{
    $stmt = nfc_db()->prepare('SELECT a.*, u.name AS customer_name, u.email AS customer_email FROM kyc_applications a JOIN users u ON u.id = a.user_id WHERE a.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $app = $stmt->fetch();
    if (!$app) {
        return null;
    }
    foreach (['kyc_personal_details', 'kyc_employment_details', 'kyc_addresses', 'kyc_next_of_kin'] as $table) {
        $q = nfc_db()->prepare("SELECT * FROM {$table} WHERE application_id = ? LIMIT 1");
        $q->execute([$id]);
        $app[$table] = $q->fetch() ?: [];
    }
    $q = nfc_db()->prepare('SELECT * FROM kyc_documents WHERE application_id = ? ORDER BY uploaded_at');
    $q->execute([$id]);
    $app['documents'] = $q->fetchAll();
    $q = nfc_db()->prepare('SELECT e.*, u.name AS reviewer_name FROM kyc_review_events e LEFT JOIN users u ON u.id = e.reviewer_id WHERE e.application_id = ? ORDER BY e.created_at DESC');
    $q->execute([$id]);
    $app['events'] = $q->fetchAll();
    return $app;
}

function nfc_admin_set_document_status(string $documentId, string $status, string $reviewerId): void
{
    if (!in_array($status, ['verified', 'rejected', 'pending'], true)) {
        throw new InvalidArgumentException('Invalid document review status.');
    }

    $pdo = nfc_db();
    $stmt = $pdo->prepare('SELECT d.application_id, a.status FROM kyc_documents d JOIN kyc_applications a ON a.id = d.application_id WHERE d.id = ? LIMIT 1');
    $stmt->execute([$documentId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Document not found.');
    }
    if (!in_array($row['status'], ['submitted', 'under_review', 'more_info_required'], true)) {
        throw new RuntimeException('Documents can only be reviewed while the application is in the review queue.');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE kyc_documents SET verification_status = ? WHERE id = ?')->execute([$status, $documentId]);
        $pdo->prepare("INSERT INTO kyc_review_events (id, application_id, reviewer_id, event_type, from_status, to_status, reason) VALUES (?, ?, ?, 'document_review', ?, ?, ?)")
            ->execute([nfc_uuid(), $row['application_id'], $reviewerId, $row['status'], $row['status'], 'Document status changed to ' . $status . '.']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function nfc_admin_decide(string $applicationId, string $reviewerId, string $decision, string $reason): void
{
    $allowed = ['under_review', 'approved', 'rejected', 'more_info_required'];
    if (!in_array($decision, $allowed, true)) {
        throw new InvalidArgumentException('Choose a valid review decision.');
    }

    $pdo = nfc_db();
    $stmt = $pdo->prepare('SELECT status, user_id FROM kyc_applications WHERE id = ? LIMIT 1');
    $stmt->execute([$applicationId]);
    $current = $stmt->fetch();
    if (!$current || !in_array($current['status'], ['submitted', 'under_review', 'more_info_required'], true)) {
        throw new RuntimeException('This application is not available for review.');
    }
    if (in_array($decision, ['rejected', 'more_info_required'], true) && trim($reason) === '') {
        throw new InvalidArgumentException('Provide a reason for this decision.');
    }

    if ($decision === 'approved') {
        foreach (['identity_document', 'proof_of_address'] as $requiredType) {
            $q = $pdo->prepare("SELECT COUNT(*) FROM kyc_documents WHERE application_id = ? AND document_type = ? AND verification_status = 'verified'");
            $q->execute([$applicationId, $requiredType]);
            if ((int) $q->fetchColumn() < 1) {
                throw new RuntimeException('Verify an identity document and a proof-of-address document before approval.');
            }
        }
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE kyc_applications SET status = ?, reviewed_at = UTC_TIMESTAMP(), reviewed_by = ?, decision_reason = ? WHERE id = ?')
            ->execute([$decision, $reviewerId, trim($reason) ?: null, $applicationId]);

        if ($decision === 'approved') {
            $typeQuery = $pdo->prepare('SELECT account_type_code FROM kyc_employment_details WHERE application_id = ? LIMIT 1');
            $typeQuery->execute([$applicationId]);
            $accountType = $typeQuery->fetchColumn();
            if (in_array($accountType, ['personal', 'business'], true)) {
                $pdo->prepare('UPDATE users SET account_type = ? WHERE id = ?')->execute([$accountType, $current['user_id']]);
            }
        }

        $pdo->prepare('INSERT INTO kyc_review_events (id, application_id, reviewer_id, event_type, from_status, to_status, reason) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([nfc_uuid(), $applicationId, $reviewerId, 'decision', $current['status'], $decision, trim($reason) ?: null]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
