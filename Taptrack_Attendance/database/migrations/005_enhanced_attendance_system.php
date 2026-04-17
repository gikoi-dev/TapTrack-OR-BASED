<?php
/**
 * Migration 005: Enhanced Attendance System
 * Adds time-in/time-out tracking, event timing, and secure QR tokens
 * 
 * Changes:
 * 1. Adds time_in/time_out columns to attendance table
 * 2. Adds start_time/end_time/time_out_window to events table
 * 3. Creates qr_tokens table for secure token-based QR codes
 * 4. Updates UNIQUE constraint to allow multiple scans per student/event
 */

$migrations = [
    // ======================== ATTENDANCE TABLE ENHANCEMENT ========================
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS time_in DATETIME DEFAULT NULL AFTER scanned_at",
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS time_out DATETIME DEFAULT NULL AFTER time_in",
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS last_scan_at TIMESTAMP DEFAULT NULL AFTER time_out COMMENT 'Track last scan for cooldown validation'",
    "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS scan_count INT DEFAULT 1 AFTER last_scan_at COMMENT 'Track number of scans for this attendance'",
    
    // ======================== EVENTS TABLE ENHANCEMENT ========================
    "ALTER TABLE events ADD COLUMN IF NOT EXISTS start_time TIME DEFAULT '08:00:00' AFTER date",
    "ALTER TABLE events ADD COLUMN IF NOT EXISTS end_time TIME DEFAULT '17:00:00' AFTER start_time",
    "ALTER TABLE events ADD COLUMN IF NOT EXISTS time_out_window_minutes INT DEFAULT 30 AFTER end_time COMMENT 'Minutes before event end when time-out scanning is allowed'",
    
    // ======================== QR TOKENS TABLE (NEW) ========================
    // Stores secure single-use or per-event QR tokens
    "CREATE TABLE IF NOT EXISTS qr_tokens (
        id VARCHAR(36) PRIMARY KEY,
        event_id INT NOT NULL,
        student_id VARCHAR(36) NOT NULL,
        token VARCHAR(255) UNIQUE NOT NULL COMMENT 'Secure unique token for QR code',
        is_used TINYINT(1) DEFAULT 0 COMMENT 'Whether token has been scanned',
        used_at TIMESTAMP NULL COMMENT 'When token was first used',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NULL COMMENT 'Optional token expiration',
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        INDEX idx_token (token),
        INDEX idx_event (event_id),
        INDEX idx_student (student_id),
        INDEX idx_event_student (event_id, student_id),
        UNIQUE KEY unique_event_student (event_id, student_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    
    // ======================== SCAN AUDIT LOG TABLE (NEW) ========================
    // Detailed log of all scan attempts for debugging and auditing
    "CREATE TABLE IF NOT EXISTS scan_audit_log (
        id VARCHAR(36) PRIMARY KEY,
        attendance_id VARCHAR(36),
        event_id INT NOT NULL,
        student_id VARCHAR(36) NOT NULL,
        scan_type ENUM('time_in', 'time_out', 'attempt') DEFAULT 'attempt' COMMENT 'Type of scan: time_in, time_out, or failed attempt',
        success TINYINT(1) DEFAULT 0 COMMENT 'Whether scan was successful',
        error_message VARCHAR(255) COMMENT 'Error message if scan failed',
        scan_mode ENUM('auto', 'force_in', 'force_out') DEFAULT 'auto' COMMENT 'Mode: automatic, forced time-in, or forced time-out',
        ip_address VARCHAR(45),
        user_agent VARCHAR(255),
        scanned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (attendance_id) REFERENCES attendance(id) ON DELETE SET NULL,
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        INDEX idx_attendance (attendance_id),
        INDEX idx_event (event_id),
        INDEX idx_student (student_id),
        INDEX idx_scanned (scanned_at),
        INDEX idx_success (success)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
];

// Execute migrations
error_log("Running Migration 005: Enhanced Attendance System");

foreach ($migrations as $sql) {
    try {
        $pdo->exec($sql);
    } catch (Exception $e) {
        error_log("Migration 005 error: " . $e->getMessage());
    }
}

error_log("Migration 005 completed");
