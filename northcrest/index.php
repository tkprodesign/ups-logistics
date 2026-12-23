<?php
declare(strict_types=1);

// Northcrest staging entry-point verified.

// Northcrest staging entry-point re-sync.

require_once __DIR__ . '/app/Support.php';
require_once __DIR__ . '/app/AuthService.php';
require_once __DIR__ . '/app/KycService.php';

nfc_start_session();

function nfc_input(string $name, string $label, string $value = '', string $type = 'text', bool $required = false): string
{
    return '<div class="field"><label for="' . nfc_e($name) . '">' . nfc_e($label) . '</label><input id="' . nfc_e($name) . '" name="' . nfc_e($name) . '" type="' . nfc_e($type) . '" value="' . nfc_e($value) . '"' . ($required ? ' required' : '') . '></div>';
}

function nfc_select(string $name, string $label, array $options, string $value = ''): string
{
    $html = '<div class="field"><label for="' . nfc_e($name) . '">' . nfc_e($label) . '</label><select id="' . nfc_e($name) . '" name="' . nfc_e($name) . '" required><option value="">Choose one</option>';
    foreach ($options as $key => $labelText) {
        $html .= '<option value="' . nfc_e($key) . '"' . ($value === (string) $key ? ' selected' : '') . '>' . nfc_e($labelText) . '</option>';
    }
    return $html . '</select></div>';
}

function nfc_section(string $table, string $applicationId): array
{
    $stmt = nfc_db()->prepare("SELECT * FROM {$table} WHERE application_id = ? LIMIT 1");
    $stmt->execute([$applicationId]);
    return $stmt->fetch() ?: [];
}

function nfc_application_page(array $user): void
{
    $app = nfc_get_application($user['id']);
    $step = max(1, min(5, (int) ($_GET['step'] ?? ($app['current_step'] ?? 1))));
    $id = $app['id'];
    $personal = nfc_section('kyc_personal_details', $id);
    $employment = nfc_section('kyc_employment_details', $id);
    $address = nfc_section('kyc_addresses', $id);
    $kin = nfc_section('kyc_next_of_kin', $id);
    $q = nfc_db()->prepare('SELECT * FROM kyc_documents WHERE application_id = ? ORDER BY uploaded_at DESC');
    $q->execute([$id]);
    $documents = $q->fetchAll();

    $content = '<div class="eyebrow">Customer onboarding</div><h1 class="page-title">Your account application</h1><p class="muted">Complete the five information pages. You can save your progress and return later.</p>';
    if (!in_array($app['status'], ['draft', 'more_info_required'], true)) {
        $content .= '<section class="panel"><h2>Application status</h2><p><span class="status ' . nfc_e($app['status']) . '">' . nfc_e(str_replace('_', ' ', $app['status'])) . '</span></p><p class="muted">Submitted: ' . nfc_e($app['submitted_at'] ?? '—') . '</p><p>' . nfc_e($app['decision_reason'] ?? 'Your application is being processed. You will be contacted if further information is required.') . '</p></section>';
        nfc_render('Application status', $content);
        return;
    }

    $content .= '<div class="steps">';
    $labels = [1 => 'Personal', 2 => 'Employment', 3 => 'Address', 4 => 'Next of kin', 5 => 'Documents'];
    foreach ($labels as $number => $label) {
        $class = $number === $step ? 'active' : ($number < (int) $app['current_step'] ? 'done' : '');
        $content .= '<a class="step ' . $class . '" href="?r=onboarding&step=' . $number . '">' . $number . '. ' . $label . '</a>';
    }
    $content .= '</div><section class="panel"><form method="post" action="?r=save-step">' . nfc_csrf_field() . '<input type="hidden" name="step" value="' . $step . '">';

    if ($step === 1) {
        $content .= '<h2>Personal information</h2><p class="muted">Use the name shown on your identity document.</p><div class="grid">';
        $content .= nfc_input('legal_name', 'Full legal name', $personal['legal_name'] ?? '', 'text', true);
        $content .= nfc_input('date_of_birth', 'Date of birth', $personal['date_of_birth'] ?? '', 'date', true);
        $content .= nfc_input('phone', 'Phone number', $personal['phone'] ?? '', 'tel');
        $content .= nfc_input('postal_code', 'Postal / ZIP code', $personal['postal_code'] ?? '');
        $content .= nfc_select('title', 'Title', ['Mr' => 'Mr', 'Mrs' => 'Mrs', 'Ms' => 'Ms', 'Mx' => 'Mx', 'Dr' => 'Dr', 'Other' => 'Other'], $personal['title'] ?? '');
        $content .= nfc_select('gender', 'Gender (optional)', ['female' => 'Female', 'male' => 'Male', 'non_binary' => 'Non-binary', 'prefer_not_to_say' => 'Prefer not to say'], $personal['gender'] ?? '');
        $content .= '</div>';
    } elseif ($step === 2) {
        $content .= '<h2>Employment and account details</h2><p class="muted">This information helps us understand the account you are applying for.</p>';
        $content .= nfc_select('account_type_code', 'Account type', ['personal' => 'Personal', 'business' => 'Business'], $employment['account_type_code'] ?? '');
        $content .= nfc_select('employment_type_code', 'Employment status', ['employed' => 'Employed', 'self_employed' => 'Self-employed', 'student' => 'Student', 'retired' => 'Retired', 'unemployed' => 'Not currently employed'], $employment['employment_type_code'] ?? '');
        $content .= nfc_select('annual_income_band', 'Annual income range', ['under_25000' => 'Under 25,000', '25000_49999' => '25,000–49,999', '50000_99999' => '50,000–99,999', '100000_249999' => '100,000–249,999', '250000_plus' => '250,000 or more', 'prefer_not_to_say' => 'Prefer not to say'], $employment['annual_income_band'] ?? '');
    } elseif ($step === 3) {
        $content .= '<h2>Residential address</h2><p class="muted">Provide your current residential address.</p>';
        $content .= nfc_input('address_line', 'Street address', $address['address_line'] ?? '', 'text', true);
        $content .= '<div class="grid">' . nfc_input('city', 'City / town', $address['city'] ?? '', 'text', true) . nfc_input('state_province', 'State / province', $address['state_province'] ?? '', 'text', true) . nfc_input('nationality', 'Nationality', $address['nationality'] ?? '', 'text', true) . '</div>';
    } elseif ($step === 4) {
        $content .= '<h2>Next of kin</h2><p class="muted">Provide a person we may contact if necessary.</p>';
        $content .= nfc_input('legal_name', 'Full name', $kin['legal_name'] ?? '', 'text', true);
        $content .= '<div class="grid">' . nfc_input('relationship', 'Relationship', $kin['relationship'] ?? '', 'text', true) . nfc_input('age', 'Age', (string) ($kin['age'] ?? ''), 'number', true) . '</div>';
        $content .= nfc_input('address', 'Address (optional)', $kin['address'] ?? '');
    } else {
        $content .= '<h2>Identity and address documents</h2><p class="muted">Upload clear PDF, JPEG or PNG copies. Maximum file size: 5 MB each.</p>';
        $content .= '<div class="field"><label>Identity document</label><input type="file" name="identity_document" accept=".pdf,.jpg,.jpeg,.png" form="identity-upload" required></div>';
        $content .= '<div class="field"><label>Proof of address</label><input type="file" name="proof_of_address" accept=".pdf,.jpg,.jpeg,.png" form="address-upload" required></div>';
        $content .= '<div class="document"><span>Identity documents uploaded: ' . count(array_filter($documents, fn($d) => $d['document_type'] === 'identity_document')) . '</span></div>';
        $content .= '<div class="document"><span>Address documents uploaded: ' . count(array_filter($documents, fn($d) => $d['document_type'] === 'proof_of_address')) . '</span></div>';
        foreach ($documents as $doc) {
            $content .= '<div class="document"><span>' . nfc_e(str_replace('_', ' ', $doc['document_type'])) . ' · ' . nfc_e($doc['original_filename']) . '</span><span class="status">' . nfc_e($doc['verification_status']) . '</span></div>';
        }
        $content .= '</form><div class="actions"><form id="identity-upload" method="post" enctype="multipart/form-data" action="?r=upload-document">' . nfc_csrf_field() . '<input type="hidden" name="document_type" value="identity_document"><button class="button secondary">Upload identity document</button></form><form id="address-upload" method="post" enctype="multipart/form-data" action="?r=upload-document">' . nfc_csrf_field() . '<input type="hidden" name="document_type" value="proof_of_address"><button class="button secondary">Upload proof of address</button></form></div><form method="post" action="?r=submit-application">' . nfc_csrf_field() . '<button class="button">Submit application</button></form>';
        nfc_render('KYC documents', $content);
        return;
    }

    $content .= '<div class="actions"><button class="button">Save and continue</button><a class="button secondary" href="?r=onboarding&step=' . min(5, $step + 1) . '">Next page</a></div></form></section>';
    nfc_render('Application page ' . $step, $content);
}

try {
    nfc_config();
    $route = (string) ($_GET['r'] ?? 'home');

    if ($route === 'home') {
        $content = '<section class="panel narrow"><div class="eyebrow">A clearer perspective</div><h1 class="page-title">Welcome to Northcrest.</h1><p class="muted">Use this secure portal to register, complete your identity application and track its review.</p><div class="actions"><a class="button" href="?r=signup">Start an application</a><a class="button secondary" href="?r=login">Sign in</a></div></section>';
        nfc_render('Welcome', $content);
    } elseif ($route === 'signup') {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            nfc_verify_csrf();
            nfc_register((string) ($_POST['name'] ?? ''), (string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''), (string) ($_POST['password_confirmation'] ?? ''));
            nfc_flash('success', 'Your account was created. Enter the verification code sent to your email.');
            nfc_redirect('verify-email');
        }
        $content = '<section class="panel narrow"><div class="eyebrow">Customer registration</div><h1 class="page-title">Create your application login</h1><p class="muted">Your email address will be verified before you can continue.</p><form method="post">' . nfc_csrf_field() . nfc_input('name', 'Full name', '', 'text', true) . nfc_input('email', 'Email address', '', 'email', true) . nfc_input('password', 'Password (minimum 12 characters)', '', 'password', true) . nfc_input('password_confirmation', 'Confirm password', '', 'password', true) . '<button class="button">Create account</button></form></section>';
        nfc_render('Create account', $content);
    } elseif ($route === 'resend-verification') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); throw new RuntimeException('Method not allowed.'); }
        nfc_verify_csrf();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $q = nfc_db()->prepare('SELECT id FROM users WHERE email = ? AND email_verified = 0 LIMIT 1');
        $q->execute([$email]);
        $pending = $q->fetch();
        if ($pending) {
            nfc_issue_verification_code($pending['id'], $email);
        }
        nfc_flash('success', 'If the address has an unverified Northcrest account, a fresh code has been sent.');
        nfc_redirect('verify-email');
    } elseif ($route === 'verify-email') {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            nfc_verify_csrf();
            nfc_verify_email((string) ($_POST['email'] ?? ''), (string) ($_POST['code'] ?? ''));
            nfc_flash('success', 'Email verified. You can now sign in.');
            nfc_redirect('login');
        }
        $email = (string) ($_SESSION['pending_verification_email'] ?? '');
        $content = '<section class="panel narrow"><h1 class="page-title">Verify your email</h1><p class="muted">Enter the six-digit code sent to your email address.</p><form method="post">' . nfc_csrf_field() . nfc_input('email', 'Email address', $email, 'email', true) . nfc_input('code', 'Six-digit code', '', 'text', true) . '<button class="button">Verify email</button></form><form method="post" action="?r=resend-verification">' . nfc_csrf_field() . '<input type="hidden" name="email" value="' . nfc_e($email) . '"><button class="button secondary">Send a new code</button></form></section>';
        nfc_render('Verify email', $content);
    } elseif ($route === 'login') {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            nfc_verify_csrf();
            nfc_login((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''));
            nfc_redirect('dashboard');
        }
        $content = '<section class="panel narrow"><h1 class="page-title">Sign in</h1><form method="post">' . nfc_csrf_field() . nfc_input('email', 'Email address', '', 'email', true) . nfc_input('password', 'Password', '', 'password', true) . '<button class="button">Sign in</button></form><p class="muted">New to Northcrest? <a href="?r=signup">Create an application login</a>.</p></section>';
        nfc_render('Sign in', $content);
    } elseif ($route === 'logout') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            throw new RuntimeException('Method not allowed.');
        }
        nfc_verify_csrf();
        nfc_logout();
        header('Location: ?r=home', true, 303);
        exit;
    } elseif ($route === 'dashboard') {
        $user = nfc_require_auth();
        $app = nfc_get_application($user['id'], false);
        $status = $app ? '<span class="status ' . nfc_e($app['status']) . '">' . nfc_e(str_replace('_', ' ', $app['status'])) . '</span>' : '<span class="status">Not started</span>';
        $content = '<section class="panel"><div class="eyebrow">Customer dashboard</div><h1 class="page-title">Welcome, ' . nfc_e($user['name']) . '.</h1><p class="muted">Your application status: ' . $status . '</p><div class="actions"><a class="button" href="?r=onboarding">' . ($app ? 'Continue application' : 'Start KYC application') . '</a></div></section>';
        nfc_render('Dashboard', $content);
    } elseif ($route === 'onboarding') {
        nfc_application_page(nfc_require_auth());
    } elseif ($route === 'save-step') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); throw new RuntimeException('Method not allowed.'); }
        nfc_verify_csrf();
        $user = nfc_require_auth();
        nfc_save_kyc_step($user['id'], (int) ($_POST['step'] ?? 0), $_POST);
        nfc_flash('success', 'Your information was saved.');
        nfc_redirect('onboarding&step=' . min(5, (int) ($_POST['step'] ?? 1) + 1));
    } elseif ($route === 'upload-document') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); throw new RuntimeException('Method not allowed.'); }
        nfc_verify_csrf();
        $user = nfc_require_auth();
        $type = (string) ($_POST['document_type'] ?? '');
        $file = $type === 'identity_document' ? ($_FILES['identity_document'] ?? []) : ($_FILES['proof_of_address'] ?? []);
        nfc_upload_kyc_document($user['id'], $file, $type);
        nfc_flash('success', 'Document uploaded securely.');
        nfc_redirect('onboarding&step=5');
    } elseif ($route === 'submit-application') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); throw new RuntimeException('Method not allowed.'); }
        nfc_verify_csrf();
        $user = nfc_require_auth();
        nfc_submit_kyc($user['id']);
        nfc_flash('success', 'Your KYC application has been submitted for review.');
        nfc_redirect('dashboard');
    } elseif ($route === 'admin') {
        nfc_require_admin();
        $rows = nfc_admin_applications();
        $content = '<section class="panel"><div class="eyebrow">Operations</div><h1 class="page-title">KYC review queue</h1><div class="table-wrap"><table><thead><tr><th>Applicant</th><th>Email</th><th>Status</th><th>Submitted</th><th></th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $content .= '<tr><td>' . nfc_e($row['name']) . '</td><td>' . nfc_e($row['email']) . '</td><td><span class="status ' . nfc_e($row['status']) . '">' . nfc_e(str_replace('_', ' ', $row['status'])) . '</span></td><td>' . nfc_e($row['submitted_at'] ?? '—') . '</td><td><a href="?r=admin-view&id=' . rawurlencode($row['id']) . '">Review</a></td></tr>';
        }
        $content .= '</tbody></table></div></section>';
        if (!$rows) { $content = '<section class="panel"><h1 class="page-title">KYC review queue</h1><div class="empty">No applications have been submitted.</div></section>'; }
        nfc_render('KYC review', $content);
    } elseif ($route === 'admin-view') {
        nfc_require_admin();
        $app = nfc_admin_application((string) ($_GET['id'] ?? ''));
        if (!$app) { http_response_code(404); throw new RuntimeException('Application not found.'); }
        $content = '<section class="panel"><div class="eyebrow">Application review</div><h1 class="page-title">' . nfc_e($app['customer_name']) . '</h1><p>' . nfc_e($app['customer_email']) . ' · <span class="status ' . nfc_e($app['status']) . '">' . nfc_e(str_replace('_', ' ', $app['status'])) . '</span></p><div class="details-grid">';
        $sections = ['kyc_personal_details' => 'Personal details', 'kyc_employment_details' => 'Employment details', 'kyc_addresses' => 'Address', 'kyc_next_of_kin' => 'Next of kin'];
        foreach ($sections as $key => $label) {
            $content .= '<div class="detail"><small>' . nfc_e($label) . '</small><strong>' . nfc_e(json_encode($app[$key], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '</strong></div>';
        }
        $content .= '</div><h2>Documents</h2>';
        foreach ($app['documents'] as $doc) {
            $content .= '<div class="document"><div><strong>' . nfc_e($doc['document_type']) . '</strong><br><small>' . nfc_e($doc['original_filename']) . ' · ' . number_format((int) $doc['file_size_bytes']) . ' bytes · ' . nfc_e($doc['mime_type']) . '</small><br><a href="?r=admin-document&id=' . rawurlencode($doc['id']) . '">Download document</a></div><div><span class="status">' . nfc_e($doc['verification_status']) . '</span><form method="post" action="?r=admin-document-status">' . nfc_csrf_field() . '<input type="hidden" name="document_id" value="' . nfc_e($doc['id']) . '">' . nfc_select('status', 'Review status', ['verified' => 'Verified', 'rejected' => 'Rejected', 'pending' => 'Pending'], $doc['verification_status']) . '<button class="button secondary">Save status</button></form></div></div>';
        }
        $content .= '<h2>Record decision</h2><form method="post" action="?r=admin-decision">' . nfc_csrf_field() . '<input type="hidden" name="application_id" value="' . nfc_e($app['id']) . '">' . nfc_select('decision', 'Decision', ['under_review' => 'Mark under review', 'approved' => 'Approve', 'rejected' => 'Reject', 'more_info_required' => 'Request more information'], '') . '<div class="field"><label for="reason">Decision reason / notes</label><textarea id="reason" name="reason"></textarea></div><button class="button">Save decision</button></form><h2>Review history</h2>';
        foreach ($app['events'] as $event) {
            $content .= '<div class="document"><span>' . nfc_e($event['event_type']) . ' · ' . nfc_e($event['from_status'] ?? '') . ' → ' . nfc_e($event['to_status'] ?? '') . '<br><small>' . nfc_e($event['created_at']) . ' · ' . nfc_e($event['reviewer_name'] ?? 'Customer') . '</small></span><span>' . nfc_e($event['reason'] ?? '') . '</span></div>';
        }
        $content .= '</section>';
        nfc_render('Review application', $content);
    } elseif ($route === 'admin-document-status') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); throw new RuntimeException('Method not allowed.'); }
        nfc_verify_csrf();
        $admin = nfc_require_admin();
        nfc_admin_set_document_status((string) ($_POST['document_id'] ?? ''), (string) ($_POST['status'] ?? ''), $admin['id']);
        nfc_flash('success', 'Document review status saved.');
        nfc_redirect('admin');
    } elseif ($route === 'admin-decision') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); throw new RuntimeException('Method not allowed.'); }
        nfc_verify_csrf();
        $admin = nfc_require_admin();
        nfc_admin_decide((string) ($_POST['application_id'] ?? ''), $admin['id'], (string) ($_POST['decision'] ?? ''), (string) ($_POST['reason'] ?? ''));
        nfc_flash('success', 'Application decision saved.');
        nfc_redirect('admin');
    } elseif ($route === 'admin-document') {
        nfc_require_admin();
        $stmt = nfc_db()->prepare('SELECT storage_key, mime_type, original_filename FROM kyc_documents WHERE id = ? LIMIT 1');
        $stmt->execute([(string) ($_GET['id'] ?? '')]);
        $doc = $stmt->fetch();
        if (!$doc) { http_response_code(404); throw new RuntimeException('Document not found.'); }
        $key = basename((string) $doc['storage_key']);
        $path = __DIR__ . '/storage/kyc/' . $key;
        if (!is_file($path)) { http_response_code(404); throw new RuntimeException('Stored document is unavailable.'); }
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $doc['mime_type']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', basename($doc['original_filename'])) . '"');
        readfile($path);
        exit;
    } else {
        http_response_code(404);
        throw new RuntimeException('Page not found.');
    }
} catch (Throwable $e) {
    if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST'], true) && session_status() === PHP_SESSION_ACTIVE) {
        nfc_flash('error', $e->getMessage());
        $currentRoute = (string) ($_GET['r'] ?? 'home');
        if (isset($_POST['application_id'])) {
            $fallback = 'admin-view&id=' . rawurlencode((string) $_POST['application_id']);
        } elseif (isset($_POST['step'])) {
            $fallback = 'onboarding&step=' . (int) $_POST['step'];
        } elseif ($currentRoute === 'login' && !empty($_SESSION['pending_verification_email'])) {
            $fallback = 'verify-email';
        } elseif (in_array($currentRoute, ['signup', 'login', 'verify-email', 'resend-verification'], true)) {
            $fallback = in_array($currentRoute, ['signup', 'resend-verification'], true) ? 'verify-email' : $currentRoute;
        } elseif (in_array($currentRoute, ['upload-document'], true)) {
            $fallback = 'onboarding&step=5';
        } elseif (in_array($currentRoute, ['submit-application', 'admin-document-status', 'admin-decision'], true)) {
            $fallback = $currentRoute === 'submit-application' ? 'dashboard' : 'admin';
        } else {
            $fallback = 'home';
        }
        nfc_redirect($fallback);
    }
    http_response_code(http_response_code() >= 400 ? http_response_code() : 503);
    $message = $e instanceof RuntimeException || $e instanceof InvalidArgumentException ? $e->getMessage() : 'The application is temporarily unavailable. Check the private server configuration and error log.';
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Northcrest portal</title><body style="font:16px system-ui;max-width:680px;margin:10vh auto;padding:24px;color:#172638"><h1>Northcrest application portal</h1><p>' . nfc_e($message) . '</p><p>For security, configuration and database errors are not exposed in this page.</p></body></html>';
}
