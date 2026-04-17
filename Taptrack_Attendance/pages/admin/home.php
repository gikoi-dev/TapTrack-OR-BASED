<?php
/**
 * Admin Dashboard Home - Modern & Professional Design
 * FEU Branded with Green & Gold Color Scheme
 */

$eventCount = $pdo->query("SELECT COUNT(*) FROM events WHERE archived = 0")->fetchColumn();
$studentCount = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$scanCount = $pdo->query("SELECT COUNT(*) FROM attendance")->fetchColumn();
$uniqueCount = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM attendance")->fetchColumn();

// Get recent events
$recentEvents = $pdo->query("SELECT id, name, date, location FROM events WHERE archived = 0 ORDER BY date DESC LIMIT 5")->fetchAll();

// Get recent attendance
$recentAttendance = $pdo->query("
    SELECT a.id, a.scanned_at, s.first_name, s.last_name, e.name as event_name
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    JOIN events e ON a.event_id = e.id
    ORDER BY a.scanned_at DESC
    LIMIT 5
")->fetchAll();
?>

<div class="space-y-6">
    <!-- Page Header -->
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; font-weight: 800; color: var(--foreground); margin-bottom: 0.5rem;">Dashboard</h1>
        <p style="color: var(--muted-foreground); font-size: 0.95rem;">Welcome back! Here's an overview of your attendance system.</p>
    </div>

    <!-- Key Metrics - Stats Cards -->
    <div class="stats-grid">
        <!-- Total Events Card -->
        <div class="stat-card" style="border-left: 4px solid var(--primary);">
            <div class="stat-icon" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%); color: var(--primary-foreground);">
                📅
            </div>
            <div class="stat-content">
                <div class="stat-label">Total Events</div>
                <div class="stat-value"><?= $eventCount ?></div>
                <p style="font-size: 0.8rem; color: var(--muted-foreground); margin-top: 0.25rem;">Active events</p>
            </div>
        </div>

        <!-- Registered Students Card -->
        <div class="stat-card" style="border-left: 4px solid var(--secondary);">
            <div class="stat-icon" style="background: linear-gradient(135deg, var(--secondary) 0%, var(--accent-light) 100%); color: var(--secondary-foreground);">
                👥
            </div>
            <div class="stat-content">
                <div class="stat-label">Registered Students</div>
                <div class="stat-value"><?= $studentCount ?></div>
                <p style="font-size: 0.8rem; color: var(--muted-foreground); margin-top: 0.25rem;">Total enrollment</p>
            </div>
        </div>

        <!-- Total Scans Card -->
        <div class="stat-card" style="border-left: 4px solid hsl(0, 72%, 51%);">
            <div class="stat-icon" style="background: linear-gradient(135deg, hsl(0, 72%, 51%) 0%, hsl(0, 80%, 60%) 100%); color: white;">
                ▣
            </div>
            <div class="stat-content">
                <div class="stat-label">Total QR Scans</div>
                <div class="stat-value"><?= $scanCount ?></div>
                <p style="font-size: 0.8rem; color: var(--muted-foreground); margin-top: 0.25rem;">Attendance records</p>
            </div>
        </div>

        <!-- Unique Attendees Card -->
        <div class="stat-card" style="border-left: 4px solid hsl(152, 60%, 40%);">
            <div class="stat-icon" style="background: linear-gradient(135deg, hsl(152, 60%, 40%) 0%, hsl(152, 65%, 50%) 100%); color: white;">
                ✓
            </div>
            <div class="stat-content">
                <div class="stat-label">Unique Attendees</div>
                <div class="stat-value"><?= $uniqueCount ?></div>
                <p style="font-size: 0.8rem; color: var(--muted-foreground); margin-top: 0.25rem;">Students scanned</p>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(500px, 1fr)); gap: 1.5rem;">
        
        <!-- Recent Events Section -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">📅 Recent Events</div>
                <div class="card-desc">Active events scheduled</div>
            </div>
            <div class="card-content" style="padding: 0;">
                <?php if (empty($recentEvents)): ?>
                    <div style="padding: 2rem; text-align: center; color: var(--muted-foreground); font-size: 0.95rem;">
                        <p style="opacity: 0.6;">No events created yet</p>
                    </div>
                <?php else: ?>
                    <div style="border-collapse: collapse; width: 100%;">
                        <?php foreach ($recentEvents as $idx => $evt): ?>
                            <div style="padding: 1rem 1.5rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <div style="font-weight: 600; color: var(--foreground);"><?= e($evt['name']) ?></div>
                                    <div style="font-size: 0.85rem; color: var(--muted-foreground); margin-top: 0.25rem;">
                                        📅 <?= e($evt['date']) ?> • 📍 <?= e($evt['location']) ?>
                                    </div>
                                </div>
                                <a href="?page=admin_qr_generator" class="btn btn-sm btn-outline" title="Generate QR for this event">QR →</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Attendance Section -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">📋 Recent Attendance</div>
                <div class="card-desc">Latest QR code scans</div>
            </div>
            <div class="card-content" style="padding: 0;">
                <?php if (empty($recentAttendance)): ?>
                    <div style="padding: 2rem; text-align: center; color: var(--muted-foreground); font-size: 0.95rem;">
                        <p style="opacity: 0.6;">No attendance records yet</p>
                    </div>
                <?php else: ?>
                    <div style="border-collapse: collapse; width: 100%;">
                        <?php foreach ($recentAttendance as $idx => $att): ?>
                            <div style="padding: 1rem 1.5rem; border-bottom: 1px solid var(--border);">
                                <div style="font-weight: 600; color: var(--foreground);">
                                    <?= e($att['first_name'] . ' ' . $att['last_name']) ?>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--muted-foreground); margin-top: 0.25rem;">
                                    📚 <?= e($att['event_name']) ?> at <?= e($att['scanned_at']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
