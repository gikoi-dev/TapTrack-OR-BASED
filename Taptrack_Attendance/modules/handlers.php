<?php
/**
 * Action and AJAX Handlers
 */

// Include face recognition module
require_once __DIR__ . '/../includes/FaceRecognition.php';

function handleAction($pdo, $action) {
    global $ADMIN_USER, $ADMIN_PASS;

    switch ($action) {
        case 'unified_login':
            // Unified login for admin, organizer, and students
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if (!$email || !$password) {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Email and password required.'];
                break;
            }

            // Check if admin credentials match (admin@feuroosevelt.edu.ph)
            if ($email === $ADMIN_USER && $password === $ADMIN_PASS) {
                $_SESSION['user_id'] = 'admin-1';
                $_SESSION['user_role'] = 'admin';
                $_SESSION['user_name'] = 'Administrator';
                $_SESSION['username'] = 'Administrator';
                header('Location: ?page=admin');
                exit;
            }

            // Check users table (Admins and Organizers created in the system)
            try {
                $stmt = $pdo->prepare("
                    SELECT u.id, u.username, u.password, u.email, u.first_name, u.last_name, u.is_active, r.name as role
                    FROM users u
                    JOIN roles r ON u.role_id = r.id
                    WHERE u.email = ? AND u.is_active = 1
                ");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    
                    // Redirect based on role
                    if ($user['role'] === 'admin') {
                        header('Location: ?page=admin');
                    } elseif ($user['role'] === 'organizer') {
                        header('Location: ?page=organizer');
                    } else {
                        header('Location: ?page=login');
                    }
                    exit;
                }
            } catch (Exception $e) {
                error_log("Error checking users table: " . $e->getMessage());
            }

            // Check student table
            if (preg_match('/^R\d{8,}@feuroosevelt\.edu\.ph$/i', $email)) {
                $stmt = $pdo->prepare("SELECT * FROM students WHERE email = ?");
                $stmt->execute([$email]);
                $student = $stmt->fetch();
                
                if ($student && $student['password'] === $password) {
                    $_SESSION['user_id'] = $student['id'];
                    $_SESSION['user_role'] = 'student';
                    $_SESSION['user_name'] = $student['first_name'] . ' ' . $student['last_name'];
                    header('Location: ?page=student');
                    exit;
                }
            }

            // User not found or password incorrect
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Invalid email or password.'];
            break;

        case 'student_login':
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            if (!preg_match('/^R\d{8,}@feuroosevelt\.edu\.ph$/i', $email)) {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Invalid email format. Use R[Number]@feuroosevelt.edu.ph'];
                break;
            }
            $stmt = $pdo->prepare("SELECT * FROM students WHERE email = ?");
            $stmt->execute([$email]);
            $student = $stmt->fetch();
            if (!$student) {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'No account found. Please register first.'];
                break;
            }
            if ($student['password'] !== $password) {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Wrong password.'];
                break;
            }
            $_SESSION['user_id'] = $student['id'];
            $_SESSION['user_role'] = 'student';
            $_SESSION['user_name'] = $student['first_name'] . ' ' . $student['last_name'];
            header('Location: ?page=student');
            exit;

        case 'student_register':
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $first_name = trim($_POST['first_name'] ?? '');
            $last_name = trim($_POST['last_name'] ?? '');
            $course = $_POST['course'] ?? '';
            $year_level = $_POST['year_level'] ?? '';

            if (!preg_match('/^R\d{8,}@feuroosevelt\.edu\.ph$/i', $email)) {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Invalid email format.'];
                break;
            }
            if (!$first_name || !$last_name || !$course || !$year_level || !$password) {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Please fill in all fields.'];
                break;
            }
            $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Email already registered. Please log in.'];
                break;
            }
            $student_number = explode('@', $email)[0];
            $id = generateUUID();
            $stmt = $pdo->prepare("INSERT INTO students (id, email, first_name, last_name, student_number, course, year_level, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id, $email, $first_name, $last_name, $student_number, $course, $year_level, $password]);
            $_SESSION['face_reg_student_id'] = $id;
            $_SESSION['user_name'] = "$first_name $last_name";
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Account created! Now register your face to complete setup.'];
            header('Location: ?page=face_register');
            exit;

        case 'skip_face_reg':
            $student_id = $_SESSION['face_reg_student_id'] ?? '';
            if ($student_id) {
                $_SESSION['user_id'] = $student_id;
                $_SESSION['user_role'] = 'student';
                unset($_SESSION['face_reg_student_id']);
                header('Location: ?page=student');
                exit;
            }
            header('Location: ?page=login');
            exit;

        case 'admin_login':
            $user = $_POST['username'] ?? '';
            $pass = $_POST['password'] ?? '';
            if ($user === $ADMIN_USER && $pass === $ADMIN_PASS) {
                $_SESSION['user_id'] = 'admin-1';
                $_SESSION['user_role'] = 'admin';
                $_SESSION['user_name'] = 'Admin';
                header('Location: ?page=admin');
                exit;
            }
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Invalid credentials. Use admin / admin123'];
            break;

        case 'logout':
            session_destroy();
            header('Location: ?page=login');
            exit;

        case 'add_event':
            requireAdmin();
            $name = trim($_POST['name'] ?? '');
            $date = $_POST['date'] ?? '';
            $location = trim($_POST['location'] ?? '');
            $description = trim($_POST['description'] ?? '') ?: null;
            
            // MODIFIED: Handle program restrictions
            $program_restriction = $_POST['program_restriction'] ?? 'ALL';
            $programs = ['ALL'];
            
            if ($program_restriction === 'SPECIFIC') {
                $selected_programs = $_POST['programs'] ?? [];
                if (!empty($selected_programs)) {
                    $programs = array_values(array_map('trim', $selected_programs));
                } else {
                    // If specific was selected but no programs chosen, default to ALL
                    $programs = ['ALL'];
                }
            }
            
            if (!$name || !$date || !$location) {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Please fill in name, date, and location.'];
                header('Location: ?page=admin_events');
                exit;
            }
            
            // Generate event ID and QR token
            $id = generateUUID();
            require_once __DIR__ . '/../database/migrations/002_add_program_support.php';
            $qr_token = generateQRToken();
            
            // Ensure uniqueness of QR token
            while (true) {
                $check = $pdo->prepare("SELECT id FROM events WHERE QR_token = ?");
                $check->execute([$qr_token]);
                if (!$check->fetch()) {
                    break;
                }
                $qr_token = generateQRToken();
            }
            
            // Store programs as JSON
            $programs_json = json_encode($programs);
            
            // MODIFIED: Include programs and QR_token in INSERT
            $stmt = $pdo->prepare("INSERT INTO events (id, name, date, location, description, programs, QR_token, archived) VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
            $stmt->execute([$id, $name, $date, $location, $description, $programs_json, $qr_token]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => "Event \"$name\" created with program restrictions."];
            header('Location: ?page=admin_events');
            exit;

        case 'archive_event':
            requireAdmin();
            $id = $_POST['event_id'] ?? '';
            $pdo->prepare("UPDATE events SET archived = 1 WHERE id = ?")->execute([$id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Event archived.'];
            header('Location: ?page=admin_events');
            exit;

        case 'record_attendance':
            requireAdmin();
            $student_id = $_POST['student_id'] ?? '';
            $event_id = $_POST['event_id'] ?? '';
            $stmt = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND event_id = ?");
            $stmt->execute([$student_id, $event_id]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Already recorded']);
                exit;
            }
            $id = generateUUID();
            $pdo->prepare("INSERT INTO attendance (id, student_id, event_id) VALUES (?, ?, ?)")->execute([$id, $student_id, $event_id]);
            $stmt = $pdo->prepare("SELECT first_name, last_name FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            $stu = $stmt->fetch();
            echo json_encode(['success' => true, 'message' => ($stu ? $stu['first_name'] . ' ' . $stu['last_name'] : 'Student') . ' — Attendance recorded!']);
            exit;
    }
}

function handleAjax($pdo, $type) {
    switch ($type) {
        case 'scan_qr':
            // =========================== ENHANCED QR ATTENDANCE SYSTEM ===========================
            // Features: Time-in/Time-out tracking, cooldown, event timing validation, secure tokens
            
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                logScanAudit($pdo, null, null, null, 'attempt', false, 'Invalid request data', null, null);
                echo json_encode(['success' => false, 'message' => 'Invalid request data.']);
                return;
            }
            
            // Extract request data
            $event_id = $data['eventId'] ?? '';
            $student_id = $data['studentId'] ?? '';
            $token = $data['token'] ?? '';  // Optional: Secure token-based QR
            $scan_mode = $data['scanMode'] ?? 'auto';  // auto, force_in, force_out
            
            // Validate required fields
            if (!$event_id || !$student_id) {
                logScanAudit($pdo, null, $event_id, $student_id, 'attempt', false, 'Missing event or student ID', $scan_mode, null);
                echo json_encode(['success' => false, 'message' => 'Missing required QR data.']);
                return;
            }
            
            // Ensure they are numeric
            if (!is_numeric($event_id) || !is_numeric($student_id)) {
                logScanAudit($pdo, null, $event_id, $student_id, 'attempt', false, 'Invalid data format', $scan_mode, null);
                echo json_encode(['success' => false, 'message' => 'Invalid QR data format.']);
                return;
            }
            
            // ======================== STEP 1: Verify Token (if provided) ========================
            if ($token) {
                $stmt = $pdo->prepare("SELECT id FROM qr_tokens WHERE token = ? AND event_id = ? AND student_id = ? AND expires_at > NOW()");
                $stmt->execute([$token, $event_id, $student_id]);
                if (!$stmt->fetch()) {
                    logScanAudit($pdo, null, $event_id, $student_id, 'attempt', false, 'Invalid or expired QR token', $scan_mode, null);
                    echo json_encode(['success' => false, 'message' => 'Invalid or expired QR code. Please request a new one.']);
                    return;
                }
            }
            
            // ======================== STEP 2: Get Student Info ========================
            $stmt = $pdo->prepare("SELECT id, first_name, last_name, course FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            $student = $stmt->fetch();
            
            if (!$student) {
                logScanAudit($pdo, null, $event_id, $student_id, 'attempt', false, 'Student not found', $scan_mode, null);
                echo json_encode(['success' => false, 'message' => 'Student not found.']);
                return;
            }
            
            $student_program = trim($student['course'] ?? '');
            $student_name = $student['first_name'] . ' ' . $student['last_name'];
            
            // ======================== STEP 3: Get Event Info ========================
            $stmt = $pdo->prepare("SELECT id, name, date, start_time, end_time, time_out_window_minutes, programs FROM events WHERE id = ? AND archived = 0");
            $stmt->execute([$event_id]);
            $event = $stmt->fetch();
            
            if (!$event) {
                logScanAudit($pdo, null, $event_id, $student_id, 'attempt', false, 'Event not found', $scan_mode, null);
                echo json_encode(['success' => false, 'message' => 'Event not found or is archived.']);
                return;
            }
            
            $event_name = $event['name'];
            
            // ======================== STEP 4: Program Authorization ========================
            $allowed_programs = json_decode($event['programs'] ?? '["ALL"]', true);
            if (is_array($allowed_programs)) {
                $allowed_programs = array_map('trim', $allowed_programs);
            }
            
            $is_authorized = false;
            if (is_array($allowed_programs) && (in_array('ALL', $allowed_programs) || in_array($student_program, $allowed_programs))) {
                $is_authorized = true;
            }
            
            if (!$is_authorized) {
                logScanAudit($pdo, null, $event_id, $student_id, 'attempt', false, "Unauthorized program: $student_program", $scan_mode, null);
                echo json_encode([
                    'success' => false,
                    'message' => "❌ $student_name — You are not authorized to attend this event (program: $student_program)."
                ]);
                return;
            }
            
            // ======================== STEP 5: Event Timing Validation ========================
            $now = new DateTime();
            $event_date = new DateTime($event['date']);
            $event_start = DateTime::createFromFormat('H:i:s', $event['start_time']);
            $event_end = DateTime::createFromFormat('H:i:s', $event['end_time']);
            $time_out_window = intval($event['time_out_window_minutes'] ?? 30);
            
            // Combine event date with time
            $event_start_full = DateTime::createFromFormat('Y-m-d H:i:s', $event['date'] . ' ' . $event['start_time']);
            $event_end_full = DateTime::createFromFormat('Y-m-d H:i:s', $event['date'] . ' ' . $event['end_time']);
            $time_out_start_full = clone $event_end_full;
            $time_out_start_full->modify("-$time_out_window minutes");
            
            // Event hasn't started yet
            if ($now < $event_start_full && $scan_mode === 'auto') {
                logScanAudit($pdo, null, $event_id, $student_id, 'attempt', false, 'Event has not started', $scan_mode, null);
                echo json_encode([
                    'success' => false,
                    'message' => "⏰ $student_name — This event has not started yet. Starts at " . $event_start->format('H:i A') . "."
                ]);
                return;
            }
            
            // ======================== STEP 6: Check Cooldown (Prevent Accidental Double Scan) ========================
            $stmt = $pdo->prepare("SELECT id, last_scan_at FROM attendance WHERE student_id = ? AND event_id = ?");
            $stmt->execute([$student_id, $event_id]);
            $existing = $stmt->fetch();
            
            $cooldown_seconds = 15;  // Configurable cooldown
            if ($existing && $existing['last_scan_at']) {
                $last_scan = new DateTime($existing['last_scan_at']);
                $seconds_since = $now->getTimestamp() - $last_scan->getTimestamp();
                
                if ($seconds_since < $cooldown_seconds) {
                    logScanAudit($pdo, $existing['id'], $event_id, $student_id, 'attempt', false, "Duplicate scan (cooldown: {$seconds_since}s)", $scan_mode, null);
                    echo json_encode([
                        'success' => false,
                        'message' => "⏱️ Duplicate scan detected. Please wait " . ($cooldown_seconds - $seconds_since) . " seconds before scanning again.",
                        'error_type' => 'cooldown_active'
                    ]);
                    return;
                }
            }
            
            // ======================== STEP 7: Determine Scan Type (Time-In vs Time-Out) ========================
            $scan_type = 'time_in';  // Default
            $next_action = 'Scanned in';
            
            if ($existing) {
                // Student already has a record
                if ($existing['time_in'] && !$existing['time_out']) {
                    // Has time-in, no time-out → can do time-out
                    
                    // Check if within time-out window (unless forced)
                    if ($scan_mode === 'auto' && $now < $time_out_start_full) {
                        logScanAudit($pdo, $existing['id'], $event_id, $student_id, 'attempt', false, "Too early for time-out (window starts at " . $time_out_start_full->format('H:i A') . ")", $scan_mode, null);
                        echo json_encode([
                            'success' => false,
                            'message' => "⏰ $student_name — Time-out scanning only available in the last " . $time_out_window . " minutes of the event.\n(" . $time_out_start_full->format('H:i A') . " — " . $event_end_full->format('H:i A') . ")"
                        ]);
                        return;
                    }
                    
                    $scan_type = 'time_out';
                    $next_action = 'Scanned out';
                } else if ($existing['time_in'] && $existing['time_out']) {
                    // Both exist → can't scan more
                    logScanAudit($pdo, $existing['id'], $event_id, $student_id, 'attempt', false, "Already checked out", $scan_mode, null);
                    echo json_encode([
                        'success' => false,
                        'message' => "✅ $student_name — You have already completed check-in and check-out for this event."
                    ]);
                    return;
                }
            }
            
            // Honor manual overrides
            if ($scan_mode === 'force_in') {
                $scan_type = 'time_in';
            } elseif ($scan_mode === 'force_out') {
                $scan_type = 'time_out';
            }
            
            // ======================== STEP 8: Record/Update Attendance ========================
            try {
                if (!$existing) {
                    // CREATE new attendance record
                    $attendance_id = generateUUID();
                    $time_in = ($scan_type === 'time_in') ? $now->format('Y-m-d H:i:s') : null;
                    $time_out = ($scan_type === 'time_out') ? $now->format('Y-m-d H:i:s') : null;
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO attendance (id, student_id, event_id, time_in, time_out, last_scan_at, scan_count)
                        VALUES (?, ?, ?, ?, ?, NOW(), 1)
                    ");
                    $stmt->execute([$attendance_id, $student_id, $event_id, $time_in, $time_out]);
                } else {
                    // UPDATE existing attendance record
                    $attendance_id = $existing['id'];
                    
                    if ($scan_type === 'time_in') {
                        // Reset time_in (force override scenario)
                        $stmt = $pdo->prepare("
                            UPDATE attendance 
                            SET time_in = NOW(), last_scan_at = NOW(), scan_count = scan_count + 1
                            WHERE id = ?
                        ");
                    } else {
                        // Set time_out
                        $stmt = $pdo->prepare("
                            UPDATE attendance 
                            SET time_out = NOW(), last_scan_at = NOW(), scan_count = scan_count + 1
                            WHERE id = ?
                        ");
                    }
                    $stmt->execute([$attendance_id]);
                }
                
                // ======================== STEP 9: Log Audit ========================
                logScanAudit($pdo, $attendance_id, $event_id, $student_id, $scan_type, true, 'Success', $scan_mode, null);
                
                // ======================== STEP 10: Calculate Duration (if both times exist) ========================
                $duration_text = '';
                if ($scan_type === 'time_out') {
                    $stmt = $pdo->prepare("SELECT time_in, time_out FROM attendance WHERE id = ?");
                    $stmt->execute([$attendance_id]);
                    $record = $stmt->fetch();
                    
                    if ($record['time_in'] && $record['time_out']) {
                        $time_in_obj = new DateTime($record['time_in']);
                        $time_out_obj = new DateTime($record['time_out']);
                        $interval = $time_in_obj->diff($time_out_obj);
                        $hours = $interval->h;
                        $mins = $interval->i;
                        $duration_text = " • Duration: {$hours}h {$mins}m";
                    }
                }
                
                // SUCCESS
                echo json_encode([
                    'success' => true,
                    'message' => "✅ $student_name — $next_action successfully!$duration_text",
                    'scan_type' => $scan_type,
                    'student_name' => $student_name,
                    'event_name' => $event_name,
                    'timestamp' => $now->format('Y-m-d H:i:s')
                ]);
                return;
            } catch (Exception $e) {
                logScanAudit($pdo, null, $event_id, $student_id, $scan_type, false, 'Database error: ' . $e->getMessage(), $scan_mode, null);
                echo json_encode(['success' => false, 'message' => 'Error recording attendance. Please try again.']);
                return;
            }

        case 'save_face_descriptor':
            $data = json_decode(file_get_contents('php://input'), true);
            $student_id = $data['student_id'] ?? '';
            $descriptor = $data['face_descriptor'] ?? '';
            
            if (!$student_id || !$descriptor) {
                echo json_encode(['success' => false, 'message' => 'Missing data.']);
                return;
            }
            
            // Use FaceRecognition module to validate and register
            // This includes duplicate face detection
            $result = registerFaceDescriptor($pdo, $student_id, $descriptor);
            
            if ($result['success']) {
                echo json_encode([
                    'success' => true,
                    'message' => $result['message']
                ]);
            } else {
                // Extract duplicate info if available
                $response = [
                    'success' => false,
                    'message' => $result['message']
                ];
                
                if (!empty($result['code']) && $result['code'] === 'DUPLICATE_FACE') {
                    $response['duplicate'] = $result['duplicate'];
                }
                
                echo json_encode($response);
            }
            return;

        case 'check_face_duplicate':
            $data = json_decode(file_get_contents('php://input'), true);
            $descriptor = $data['face_descriptor'] ?? '';
            $student_id = $data['student_id'] ?? '';
            
            if (!$descriptor) {
                echo json_encode(['success' => false, 'message' => 'Missing descriptor.']);
                return;
            }
            
            // Validate descriptor format
            $validation = validateFaceDescriptor($descriptor);
            if (!$validation['valid']) {
                echo json_encode(['success' => false, 'message' => 'Invalid face data.']);
                return;
            }
            
            // Check for duplicates
            $duplicate = checkFaceDuplicate($pdo, $validation['descriptor'], $student_id);
            
            echo json_encode([
                'success' => true,
                'is_duplicate' => $duplicate['match'],
                'confidence' => round($duplicate['confidence'] * 100, 1),
                'matched_student' => $duplicate['student_name'],
                'threshold' => floatval(defined('FACE_SIMILARITY_THRESHOLD') ? FACE_SIMILARITY_THRESHOLD : 0.6)
            ]);
            return;

        case 'get_students':
            $stmt = $pdo->query("SELECT id, first_name, last_name, student_number FROM students ORDER BY created_at");
            echo json_encode($stmt->fetchAll());
            return;

        case 'get_face_descriptor':
            $student_id = $_GET['student_id'] ?? '';
            if (!$student_id) {
                echo json_encode(['success' => false, 'message' => 'Missing student ID.']);
                return;
            }
            $stmt = $pdo->prepare("SELECT face_descriptor FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            $row = $stmt->fetch();
            echo json_encode(['success' => true, 'face_descriptor' => $row['face_descriptor'] ?? null]);
            return;
    }
}

/**
 * Log scan attempt to audit trail
 * @param PDO $pdo Database connection
 * @param string $attendance_id Attendance record ID (null if creation failed)
 * @param int $event_id Event ID
 * @param string $student_id Student ID
 * @param string $scan_type Type: time_in, time_out, or attempt
 * @param bool $success Whether scan was successful
 * @param string $error_message Error message (if failed)
 * @param string $scan_mode Scan mode: auto, force_in, force_out
 * @param string|null $ip_address IP address of scanner (optional)
 */
function logScanAudit($pdo, $attendance_id, $event_id, $student_id, $scan_type, $success, $error_message = '', $scan_mode = 'auto', $ip_address = null) {
    try {
        if (!$ip_address) {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        }
        
        $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 255);
        $log_id = generateUUID();
        
        $stmt = $pdo->prepare("
            INSERT INTO scan_audit_log 
            (id, attendance_id, event_id, student_id, scan_type, success, error_message, scan_mode, ip_address, user_agent, scanned_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $log_id,
            $attendance_id,
            $event_id,
            $student_id,
            $scan_type,
            $success ? 1 : 0,
            $error_message,
            $scan_mode,
            $ip_address,
            $user_agent
        ]);
    } catch (Exception $e) {
        error_log("Failed to log scan audit: " . $e->getMessage());
        // Don't throw - logging failures shouldn't block the main operation
    }
}
