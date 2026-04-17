<?php
/**
 * Face Registration Page - Modern Minimalist Design
 */

$studentId = $_SESSION['face_reg_student_id'] ?? '';
$studentName = $_SESSION['user_name'] ?? 'Student';
?>
<div class="face-registration-container">
    <!-- Main Card -->
    <div class="face-verification-card">
        <!-- Header Section -->
        <div class="face-header">
            <div class="face-header-icon">🔐</div>
            <h1 class="face-header-title">Verify Your Identity</h1>
            <p class="face-header-subtitle">Capture a clear photo to secure your account</p>
        </div>

        <!-- Camera Section -->
        <div class="face-scanner-section" id="face-scanner-section">
            <!-- Circular Camera Frame -->
            <div class="face-circle-frame">
                <div class="face-circle-bg"></div>
                <video id="face-video" class="face-video-feed" playsinline muted autoplay></video>
                <div id="face-idle" class="face-idle-state">
                    <div class="face-idle-icon">📷</div>
                    <p class="face-idle-text">Ready to scan</p>
                </div>
            </div>

            <!-- Real-time Status Indicator -->
            <div id="face-status" class="face-status-indicator">
                <span class="face-status-dot"></span>
                <span class="face-status-text">🔍 No face detected</span>
            </div>
        </div>

        <!-- Instructions Section -->
        <div class="face-instructions">
            <div class="instruction-item">
                <span class="instruction-icon">✓</span>
                <span class="instruction-text">Good lighting</span>
            </div>
            <div class="instruction-item">
                <span class="instruction-icon">↔</span>
                <span class="instruction-text">Face centered</span>
            </div>
            <div class="instruction-item">
                <span class="instruction-icon">👁</span>
                <span class="instruction-text">Eyes open</span>
            </div>
        </div>

        <!-- Error Message -->
        <div id="face-error" class="face-error-message" style="display:none;"></div>

        <!-- Loading State -->
        <div id="face-loading" class="face-loading-state" style="display:none;">
            <div class="loading-spinner"></div>
            <p id="face-loading-text">Processing...</p>
        </div>

        <!-- Action Buttons -->
        <div class="face-button-group">
            <button class="btn btn-primary" id="btn-start-camera" onclick="startFaceCamera('<?= e($studentId) ?>')">
                Start Scan
            </button>
            <button class="btn btn-primary" id="btn-capture" onclick="captureFace('<?= e($studentId) ?>')" style="display:none;" disabled>
                📷 Capture
            </button>
            <button class="btn btn-secondary" id="btn-restart" onclick="startFaceCamera('<?= e($studentId) ?>')" style="display:none;">
                🔄 Restart
            </button>
        </div>
    </div>

    <!-- Success State (Hidden initially) -->
    <div class="face-success-container" id="face-success-card" style="display:none;">
        <div class="face-success-content">
            <div class="success-icon">✅</div>
            <h2 class="success-title">Perfect!</h2>
            <p class="success-subtitle">Your identity has been verified</p>
            <form method="POST" class="success-form">
                <input type="hidden" name="action" value="skip_face_reg">
                <button type="submit" class="btn btn-primary btn-large">
                    Continue to Dashboard
                </button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
