<?php
/**
 * Student Dashboard - Clean & Simple
 * Shows events, attendance status, and QR code generation
 */

$student_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();
if (!$student) { header('Location: ?page=login'); exit; }

// Get student's program (stored in 'course' field)
$student_program = trim($student['course'] ?? '');

// Filter events by student program
$stmt = $pdo->prepare("
    SELECT * FROM events 
    WHERE archived = 0 
    AND (
        JSON_CONTAINS(programs, JSON_QUOTE('ALL'), '$')
        OR JSON_CONTAINS(programs, JSON_QUOTE(?), '$')
    )
    ORDER BY date
");
$stmt->execute([$student_program]);
$events = $stmt->fetchAll();

// Get attendance records
$stmt = $pdo->prepare("SELECT event_id FROM attendance WHERE student_id = ?");
$stmt->execute([$student_id]);
$attended = array_column($stmt->fetchAll(), 'event_id');
?>

<!-- Header Bar -->
<div class="student-header">
    <div class="flex items-center gap-2">
        <div style="width: 75px; height: 75px; border-radius: 8px; background: var(--primary); display: flex; align-items: center; justify-content: center; overflow: hidden;">
            <img src="assets/src/logofeur-removebg-preview.png" alt="TapTrack Logo" style="width:100%; height:100%; object-fit:contain;" />
        </div>
        <span style="font-weight: 800; font-size: 1.25rem;">Tap<span class="text-gold">Track</span></span>
    </div>
    <div class="flex items-center gap-3">
        <span class="text-sm text-muted hide-mobile" style="font-weight: 500;"><?= e($student['first_name'] . ' ' . $student['last_name']) ?></span>
        <form method="POST" style="display: inline;">
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="btn btn-ghost btn-sm">⬅️ Logout</button>
        </form>
    </div>
</div>

<main style="padding: 2rem; max-width: 900px; margin: 0 auto;">
    <div class="space-y-6">
        <!-- Welcome Section -->
        <div style="margin-bottom: 2rem;">
            <h1 style="font-size: 1.875rem; font-weight: 800; color: var(--foreground);">Welcome back, <?= e($student['first_name']) ?>! 👋</h1>
            <p style="color: var(--muted-foreground); margin-top: 0.5rem; font-size: 0.95rem;">
                📚 <?= e($student['course']) ?> • 📍 Year <?= e($student['year_level']) ?>
            </p>
        </div>

        <!-- Face Registration Alert (if not completed) -->
        <?php if (empty($student['face_descriptor'])): ?>
            <div class="card" style="border-left: 4px solid var(--warning); background: hsl(36 93% 49% / 0.05);">
                <div class="card-content" style="padding: 1.5rem; display: flex; align-items: center; gap: 1rem;">
                    <span style="font-size: 1.75rem;">⚠️</span>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; color: var(--foreground);">Face Verification Not Completed</div>
                        <p style="font-size: 0.9rem; color: var(--muted-foreground); margin-top: 0.25rem;">
                            You haven't registered your face yet. Some events may require face verification for attendance.
                        </p>
                    </div>
                    <a href="?page=face_register" class="btn btn-primary btn-sm" style="white-space: nowrap;">
                        Register Face →
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Events Section -->
        <div>
            <h2 style="font-size: 1.375rem; font-weight: 700; margin-bottom: 1rem;">📅 Your Events</h2>
            
            <?php if (empty($events)): ?>
                <div class="card">
                    <div class="card-content" style="padding: 3rem; text-align: center;">
                        <p style="font-size: 3rem; opacity: 0.2;">📅</p>
                        <p style="color: var(--muted-foreground); margin-top: 1rem;">No upcoming events for your program</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($events as $evt):
                        $isAttended = in_array($evt['id'], $attended);
                    ?>
                        <div class="card" style="cursor: pointer; transition: all 0.2s ease;" onclick="toggleQR('<?= e($evt['id']) ?>', '<?= e($student_id) ?>')">
                            <div class="card-content">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem;">
                                    <div style="flex: 1;">
                                        <div style="font-weight: 700; font-size: 1.125rem; color: var(--foreground);">
                                            <?= e($evt['name']) ?>
                                        </div>
                                        <?php if (!empty($evt['description'])): ?>
                                            <p style="font-size: 0.9rem; color: var(--muted-foreground); margin-top: 0.25rem;">
                                                <?= e($evt['description']) ?>
                                            </p>
                                        <?php endif; ?>
                                        <div style="display: flex; gap: 1.5rem; margin-top: 0.75rem; font-size: 0.9rem; color: var(--muted-foreground);">
                                            <span>📅 <?= e($evt['date']) ?></span>
                                            <span>📍 <?= e($evt['location']) ?></span>
                                        </div>
                                    </div>
                                    <?php if ($isAttended): ?>
                                        <span class="badge badge-success" style="white-space: nowrap;">✅ Attended</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary" style="white-space: nowrap;">⏳ Pending</span>
                                    <?php endif; ?>
                                </div>

                                <!-- QR Code Preview (Hidden by default) -->
                                <div id="qr-<?= e($evt['id']) ?>" class="qr-preview" style="display: none; margin-top: 1.5rem;">
                                    <h3 style="font-weight: 600; margin-bottom: 0.5rem;">Your QR Code</h3>
                                    <p style="font-size: 0.85rem; color: var(--muted-foreground); margin-bottom: 1rem; text-align: center;">
                                        Show this to the event organizer to record your attendance
                                    </p>
                                    <div style="display: flex; justify-content: center; padding: 1rem; background: var(--card); border-radius: var(--radius); border: 2px solid var(--border);">
                                        <canvas id="qr-canvas-<?= e($evt['id']) ?>" width="200" height="200"></canvas>
                                    </div>
                                    <div id="qr-error-<?= e($evt['id']) ?>" style="display: none; margin-top: 0.75rem; padding: 0.75rem; background: hsl(0 72% 51% / 0.1); border-radius: var(--radius); color: var(--destructive); font-size: 0.85rem; text-align: center;"></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Info Section -->
        <div class="card" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%); color: var(--primary-foreground); border: none;">
            <div class="card-content">
                <h3 style="font-weight: 700; margin-bottom: 0.75rem;">💡 How to Use</h3>
                <ul style="list-style: none; font-size: 0.95rem; line-height: 1.6;">
                    <li style="display: flex; gap: 0.75rem; margin-bottom: 0.5rem;">
                        <span>1️⃣</span>
                        <span>Click on an event to reveal your unique QR code</span>
                    </li>
                    <li style="display: flex; gap: 0.75rem; margin-bottom: 0.5rem;">
                        <span>2️⃣</span>
                        <span>Show the QR code to the event organizer</span>
                    </li>
                    <li style="display: flex; gap: 0.75rem;">
                        <span>3️⃣</span>
                        <span>Your attendance will be recorded immediately</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</main>
