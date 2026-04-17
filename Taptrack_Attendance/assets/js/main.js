// ======================== LIBRARY INITIALIZATION CHECK ========================
console.log('[MAIN.JS] Script loaded');
console.log('[MAIN.JS] QRious available:', typeof QRious !== 'undefined' ? '✓ YES' : '❌ NO');
console.log('[MAIN.JS] Html5Qrcode available:', typeof Html5Qrcode !== 'undefined' ? '✓ YES' : '❌ NO');

// ======================== MOBILE MENU FUNCTIONALITY ========================
function initializeMenuToggle() {
    const hamburger = document.querySelector('.hamburger-btn');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    
    console.log('[MENU] Initializing menu toggle');
    console.log('[MENU] Hamburger found:', !!hamburger);
    console.log('[MENU] Sidebar found:', !!sidebar);
    console.log('[MENU] Overlay found:', !!overlay);
    console.log('[MENU] Window width:', window.innerWidth);
    
    if (!hamburger || !sidebar) {
        console.error('[MENU] Failed to initialize - missing elements');
        return;
    }
    
    // Helper function to close menu
    function closeMenu() {
        console.log('[MENU] Closing menu');
        sidebar.classList.remove('active');
        hamburger.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
    }
    
    // Helper function to open menu
    function openMenu() {
        console.log('[MENU] Opening menu');
        sidebar.classList.add('active');
        hamburger.classList.add('active');
        if (overlay) overlay.classList.add('active');
    }
    
    // Toggle menu on hamburger click
    hamburger.addEventListener('click', (e) => {
        console.log('[MENU] Hamburger clicked, sidebar has active:', sidebar.classList.contains('active'));
        e.stopPropagation();
        if (sidebar.classList.contains('active')) {
            closeMenu();
        } else {
            openMenu();
        }
    });
    
    // Close menu on overlay click
    if (overlay) {
        overlay.addEventListener('click', (e) => {
            console.log('[MENU] Overlay clicked');
            e.stopPropagation();
            closeMenu();
        });
    }
    
    // Auto-close menu on mobile when link is clicked (let link navigate naturally)
    // Only close the menu after a slight delay to let the navigation happen
    if (window.innerWidth <= 768) {
        document.querySelectorAll('.sidebar-link').forEach(link => {
            // Don't add  listener - let links work naturally!
            // The menu will close due to navigation or we'll close it on resize
        });
    }
    
    // Close menu when clicking outside sidebar
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 768 && sidebar.classList.contains('active')) {
            // Allow clicks inside sidebar (including links) - don't close for those
            if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) {
                console.log('[MENU] Click outside sidebar/hamburger, closing menu');
                closeMenu();
            }
        }
    });
    
    // Close menu on window resize to desktop
    window.addEventListener('resize', () => {
        if (window.innerWidth > 768) {
            console.log('[MENU] Resized to desktop, closing menu');
            closeMenu();
        }
    });
    
    // After navigation, ensure menu is closed
    window.addEventListener('beforeunload', () => {
        closeMenu();
    });
}

// Initialize menu on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeMenuToggle();
    
    // Auto-initialize camera for face registration
    const faceVideoElement = document.getElementById('face-video');
    if (faceVideoElement) {
        console.log('[INIT] Face registration page detected, preparing camera');
        // Get student ID from button if available
        const startBtn = document.getElementById('btn-start-camera');
        if (startBtn && startBtn.onclick) {
            console.log('[INIT] Camera ready to start on user click');
        }
    }
});

// ======================== LOGIN PAGE ========================
function switchTab(tab) {
    document.getElementById('panel-student').style.display = tab === 'student' ? 'block' : 'none';
    document.getElementById('panel-admin').style.display = tab === 'admin' ? 'block' : 'none';
    document.getElementById('tab-student').className = 'tab-trigger' + (tab === 'student' ? ' active' : '');
    document.getElementById('tab-admin').className = 'tab-trigger' + (tab === 'admin' ? ' active' : '');
}

function switchStudentMode(mode) {
    document.getElementById('form-student-login').style.display = mode === 'login' ? 'block' : 'none';
    document.getElementById('form-student-register').style.display = mode === 'register' ? 'block' : 'none';
    document.getElementById('btn-login').className = 'btn flex-1 ' + (mode === 'login' ? 'btn-active' : 'btn-outline');
    document.getElementById('btn-register').className = 'btn flex-1 ' + (mode === 'register' ? 'btn-active' : 'btn-outline');
}

// Diagnostic function for camera debugging
window.diagnoseCameraIssue = function() {
    console.log('=== CAMERA DIAGNOSTIC ===');
    const video = document.getElementById('face-video');
    if (!video) {
        console.error('❌ Video element not found!');
        return;
    }
    console.log('✓ Video element found');
    console.log('  - Width:', video.videoWidth);
    console.log('  - Height:', video.videoHeight);
    console.log('  - Paused:', video.paused);
    console.log('  - Duration:', video.duration);
    console.log('  - srcObject:', video.srcObject ? 'SET' : 'NOT SET');
    const computedStyle = window.getComputedStyle(video);
    console.log('  - Computed display:', computedStyle.display);
    console.log('  - Computed opacity:', computedStyle.opacity);
    console.log('  - Computed visibility:', computedStyle.visibility);
    console.log('  - Computed zIndex:', computedStyle.zIndex);
    const rect = video.getBoundingClientRect();
    console.log('  - Position: x=' + Math.round(rect.x) + ', y=' + Math.round(rect.y));
    console.log('  - Size: ' + Math.round(rect.width) + 'x' + Math.round(rect.height));
    console.log('  - Visible on screen:', rect.width > 0 && rect.height > 0 && computedStyle.display !== 'none');
    console.log('======================');
};
console.log('[INIT] Run "window.diagnoseCameraIssue()" in console to debug camera');

// ======================== FACE REGISTRATION - MULTI-FRAME CAPTURE ========================
const MODEL_URL = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights';

// Validate face-api.js is loaded
if (typeof faceapi === 'undefined') {
    console.error('❌ face-api.js library not loaded! Check CDN link in HTML');
} else {
    console.log('[MAIN.JS] face-api.js available: ✓ YES');
}

let faceStream = null;
let modelsLoaded = false;
let modelsLoading = false;
let faceDetectionActive = false;
let lastDetectionTime = 0;
let detectionDebounce = 200;

// **NEW: Multi-frame capture storage**
let capturedFaceDescriptors = [];
const REQUIRED_FRAMES = 5; // Require 5 high-quality frame samples
const QUALITY_THRESHOLD = 0.7; // 70% confidence minimum for landmarks

// Face detection feedback states
const FACE_STATE = {
    NO_FACE: 'no_face',
    FACE_DETECTED: 'face_detected',
    FACE_CENTERED: 'face_centered',
    MULTIPLE_FACES: 'multiple_faces',
    FACE_TOO_SMALL: 'face_too_small',
    FACE_TOO_LARGE: 'face_too_large',
    POOR_QUALITY: 'poor_quality',
    LOADING: 'loading'
};

let currentFaceState = FACE_STATE.NO_FACE;
let lastValidDescriptor = null;

// ======================== AUTO CAPTURE VARIABLES ========================
let autoCaptureLocked = false; // Prevent multiple auto-captures in one session
let goodFrameCount = 0; // Counter for consecutive frames with good conditions
let currentStudentId = ''; // Store student ID for auto-capture
const GOOD_FRAMES_THRESHOLD = 3; // Require 3 consecutive good frames before auto-capture
const AUTO_CAPTURE_DEBOUNCE = 1000; // Prevent rapid successive captures (1 second)

/**
 * Calculate Euclidean distance between two face descriptors
 * Used for comparing multiple frame captures
 */
function calculateDescriptorDistance(desc1, desc2) {
    if (!desc1 || !desc2 || desc1.length !== 128 || desc2.length !== 128) {
        return Infinity;
    }
    let sumSquares = 0;
    for (let i = 0; i < 128; i++) {
        const diff = desc1[i] - desc2[i];
        sumSquares += diff * diff;
    }
    return Math.sqrt(sumSquares);
}

/**
 * Check if a new descriptor matches the previously captured ones
 * Ensures all frames are from the same person (distance <= 0.5)
 */
function isConsistentWithPreviousFrames(newDescriptor) {
    if (capturedFaceDescriptors.length === 0) return true; // First frame is always consistent

    const distances = capturedFaceDescriptors.map(desc => 
        calculateDescriptorDistance(newDescriptor, desc)
    );
    
    // Average distance should be <= 0.5 for consistency
    const avgDistance = distances.reduce((a, b) => a + b) / distances.length;
    const isConsistent = avgDistance <= 0.5;
    
    console.log(`[MULTI-FRAME] Frame ${capturedFaceDescriptors.length + 1} consistency: Distance=${avgDistance.toFixed(3)}, Consistent=${isConsistent}`);
    
    return isConsistent;
}

/**
 * Calculate average face descriptor from multiple frames
 * Improves accuracy by using multiple samples
 */
function calculateAverageDescriptor(descriptors) {
    if (descriptors.length === 0) return null;
    if (descriptors.length === 1) return descriptors[0];

    const average = new Array(128).fill(0);
    for (let i = 0; i < 128; i++) {
        let sum = 0;
        for (const descriptor of descriptors) {
            sum += descriptor[i];
        }
        average[i] = sum / descriptors.length;
    }
    return average;
}

/**
 * Assess face quality based on landmarks and lighting
 */
function assessFaceQuality(detection) {
    if (!detection.landmarks || !detection.landmarks.positions) {
        return { quality: 0, issues: ['No landmarks detected'] };
    }

    const issues = [];
    let qualityScore = 100;

    // Check landmark positions for quality indicators
    const landmarks = detection.landmarks.positions;
    
    // Check for extreme eye closure (poor lighting/closed eyes)
    const leftEye = landmarks.find((p, i) => i >= 36 && i <= 41);  // Left eye region
    const rightEye = landmarks.find((p, i) => i >= 42 && i <= 47); // Right eye region
    
    // Check for face orientation (landmarks spread)
    const minX = Math.min(...landmarks.map(p => p.x));
    const maxX = Math.max(...landmarks.map(p => p.x));
    const minY = Math.min(...landmarks.map(p => p.y));
    const maxY = Math.max(...landmarks.map(p => p.y));
    
    const horizontalSpread = maxX - minX;
    const verticalSpread = maxY - minY;
    
    // Face should be relatively square shaped (not rotated)
    const aspectRatio = horizontalSpread / verticalSpread;
    if (aspectRatio < 0.6 || aspectRatio > 1.4) {
        issues.push('Face is rotated - look straight at camera');
        qualityScore -= 30;
    }

    // Check landmark confidence/detection strength
    if (detection.detection.score < 0.5) {
        issues.push('Low detection confidence - improve lighting');
        qualityScore -= 40;
    }

    return { quality: Math.max(0, qualityScore), issues };
}

async function loadModels(STUDENT_ID) {
    if (modelsLoaded) {
        console.log('[loadModels] Models already loaded');
        return;
    }
    if (modelsLoading) {
        console.log('[loadModels] Models currently loading...');
        return modelsLoading;
    }
    
    console.log('[loadModels] Starting model load from:', MODEL_URL);
    
    modelsLoading = (async () => {
        try {
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL),
                faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
            ]);
            modelsLoaded = true;
            console.log('[loadModels] ✓ All models loaded successfully');
        } catch (err) {
            console.error('[loadModels] ❌ Failed to load models:', err);
            modelsLoading = null;
            throw new Error(`Failed to load face detection models: ${err.message}`);
        }
    })();
    return modelsLoading;
}

async function startFaceCamera(STUDENT_ID) {
    const video = document.getElementById('face-video');
    const idle = document.getElementById('face-idle');
    const btnStart = document.getElementById('btn-start-camera');
    const btnCapture = document.getElementById('btn-capture');
    const btnRestart = document.getElementById('btn-restart');
    const loading = document.getElementById('face-loading');
    const error = document.getElementById('face-error');
    const faceStatus = document.getElementById('face-status');

    console.log('[startFaceCamera] === STARTING CAMERA INITIALIZATION ===');

    // Validate browser API support FIRST
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        console.error('[startFaceCamera] ❌ getUserMedia API not supported in this browser');
        if (error) {
            error.innerHTML = '📱 <strong>Browser Not Supported</strong><br>Your browser does not support camera access. Please use Chrome, Firefox, Safari, or Edge.';
            error.style.display = 'block';
        }
        if (btnStart) {
            btnStart.disabled = false;
            btnStart.textContent = 'Start Scan';
        }
        return;
    }

    // Validate that all required DOM elements exist
    if (!video || !idle || !btnStart || !error) {
        console.error('[startFaceCamera] ❌ Missing required DOM elements');
        if (error) error.textContent = '❌ Page elements missing. Please refresh the page.';
        if (error) error.style.display = 'block';
        return;
    }
    
    // Validate face-api.js is available
    if (typeof faceapi === 'undefined') {
        console.error('[startFaceCamera] ❌ face-api.js library not loaded');
        error.textContent = '❌ Face recognition library failed to load. Please refresh the page.';
        error.style.display = 'block';
        return;
    }

    // Check security context
    const protocol = window.location.protocol;
    const hostname = window.location.hostname;
    const port = window.location.port;
    const isLocalhost = hostname === 'localhost' || hostname === '127.0.0.1' || hostname === '::1';
    const isHTTPS = protocol === 'https:';
    
    console.log('[startFaceCamera] Protocol:', protocol);
    console.log('[startFaceCamera] Hostname:', hostname);
    console.log('[startFaceCamera] Port:', port);
    console.log('[startFaceCamera] Is Localhost:', isLocalhost);
    console.log('[startFaceCamera] Is HTTPS:', isHTTPS);
    
    // Only block if both NOT localhost AND NOT HTTPS
    if (!isLocalhost && !isHTTPS) {
        console.warn('[startFaceCamera] ⚠️ Not on secure origin, may have permission issues');
        // Don't block completely - try anyway, browser will handle permissions
    }

    // Reset captured frames on restart
    capturedFaceDescriptors = [];
    
    error.style.display = 'none';
    error.textContent = '';
    error.innerHTML = '';
    btnStart.disabled = true;
    btnStart.textContent = '⏳ Opening Camera...';

    console.log('[startFaceCamera] Video element found:', {id: video.id, className: video.className});

    try {
        console.log('[startFaceCamera] Requesting camera access...');
        
        // Camera constraints - with fallback options
        const constraints = {
            video: { 
                facingMode: { ideal: 'user' },
                width: { ideal: 720 }, 
                height: { ideal: 960 }
            },
            audio: false
        };

        console.log('[startFaceCamera] Requesting permissions with constraints:', constraints);

        // Request camera stream
        faceStream = await navigator.mediaDevices.getUserMedia(constraints);
        console.log('[startFaceCamera] ✓ Camera access granted');
        console.log('[startFaceCamera] Stream active:', faceStream.active);
        console.log('[startFaceCamera] Stream tracks:', faceStream.getTracks().length);
        
        // Log each track
        faceStream.getTracks().forEach((track, idx) => {
            console.log('[startFaceCamera] Track ' + idx + ':', track.kind, 'enabled=' + track.enabled, 'readyState=' + track.readyState);
        });

        // Verify video element has required attributes
        if (!video.hasAttribute('autoplay')) video.setAttribute('autoplay', 'autoplay');
        if (!video.hasAttribute('playsinline')) video.setAttribute('playsinline', 'playsinline');
        if (!video.hasAttribute('muted')) video.setAttribute('muted', 'muted');

        console.log('[startFaceCamera] Setting video source object...');
        
        // Assign stream to video element
        video.srcObject = faceStream;
        
        // Force video to be visible immediately
        video.style.display = 'block !important';
        video.style.visibility = 'visible';
        video.style.opacity = '1';
        video.style.zIndex = '5';
        console.log('[startFaceCamera] Video source assigned, forcing visibility');
        console.log('[startFaceCamera] Video element:', {
            display: video.style.display,
            visibility: video.style.visibility,
            opacity: video.style.opacity,
            srcObject: !!video.srcObject
        });

        // Wait for video to be ready
        console.log('[startFaceCamera] Waiting for video to play...');

        return new Promise((resolve, reject) => {
            let timeoutId;
            let isResolved = false;

            const cleanup = () => {
                video.removeEventListener('canplay', onCanPlay);
                video.removeEventListener('play', onPlay);
                video.removeEventListener('error', onError);
                if (timeoutId) clearTimeout(timeoutId);
            };

            const onCanPlay = () => {
                console.log('[startFaceCamera] ✓ canplay event fired');
                if (!isResolved) {
                    isResolved = true;
                    continueInitialization();
                }
            };

            const onPlay = () => {
                console.log('[startFaceCamera] ✓ play event fired');
                if (!isResolved) {
                    isResolved = true;
                    continueInitialization();
                }
            };

            const onError = (err) => {
                console.error('[startFaceCamera] ❌ Video element error:', err);
                cleanup();
                if (!isResolved) {
                    isResolved = true;
                    error.textContent = '❌ Video stream error: ' + (err.message || 'Unknown error');
                    error.style.display = 'block';
                    btnStart.disabled = false;
                    btnStart.textContent = 'Start Scan';
                    stopFaceStream();
                    reject(err);
                }
            };

            const continueInitialization = () => {
                cleanup();
                console.log('[startFaceCamera] ✓ Video playing');
                console.log('[startFaceCamera] Video dimensions: ' + video.videoWidth + ' x ' + video.videoHeight);
                console.log('[startFaceCamera] Video srcObject:', video.srcObject ? 'SET' : 'NOT SET');
                console.log('[startFaceCamera] Video playing status:', !video.paused ? 'YES' : 'NO');

                // Update UI - force display with maximum priority
                video.classList.add('active');
                video.style.cssText = 'display: block !important; opacity: 1 !important; visibility: visible !important; z-index: 5 !important;';
                console.log('[startFaceCamera] Video element class and style applied');
                
                // Completely hide idle state
                idle.classList.add('hidden');
                idle.style.cssText = 'display: none !important; opacity: 0 !important; visibility: hidden !important; z-index: -1 !important; pointer-events: none !important;';
                console.log('[startFaceCamera] Idle state hidden');

                btnStart.style.display = 'none';
                btnCapture.style.display = 'flex';
                btnCapture.disabled = true;
                btnCapture.innerHTML = '📷 Capture Frame 1';
                btnRestart.style.display = 'flex';

                // Show loading with camera info
                loading.style.display = 'flex';
                document.getElementById('face-loading-text').textContent = 'Camera activated... Loading face detection models...';

                console.log('[startFaceCamera] Loading face-api.js models...');
                
                // Verify video is visible after a short delay
                setTimeout(() => {
                    const computedStyle = window.getComputedStyle(video);
                    console.log('[startFaceCamera] Video computed style check:',
                        'display=' + computedStyle.display +
                        ', opacity=' + computedStyle.opacity +
                        ', visibility=' + computedStyle.visibility +
                        ', zIndex=' + computedStyle.zIndex
                    );
                    if (video.videoWidth > 0) {
                        console.log('[startFaceCamera] ✓ Video feed detected, dimensions: ' + video.videoWidth + 'x' + video.videoHeight);
                    }
                }, 500);
                
                // Load models
                loadModels(STUDENT_ID)
                    .then(() => {
                        console.log('[startFaceCamera] ✓ All models loaded successfully');
                        loading.style.display = 'none';
                        
                        // Start real-time face detection with student ID for auto-capture
                        faceDetectionActive = true;
                        currentStudentId = STUDENT_ID; // Store for auto-capture
                        autoCaptureLocked = false; // Reset lock for new session
                        goodFrameCount = 0; // Reset counter
                        startRealtimeFaceDetection(video, btnCapture, faceStatus);
                        
                        resolve();
                    })
                    .catch(modelErr => {
                        console.error('[startFaceCamera] ❌ Model loading failed:', modelErr);
                        loading.style.display = 'none';
                        error.textContent = '❌ Failed to load face detection models: ' + (modelErr.message || 'Unknown error');
                        error.style.display = 'block';
                        btnStart.disabled = false;
                        btnStart.textContent = 'Start Scan';
                        stopFaceStream();
                        reject(modelErr);
                    });
            };

            // Set timeout for video stream
            timeoutId = setTimeout(() => {
                console.error('[startFaceCamera] ❌ Video stream timeout (10 seconds)');
                cleanup();
                if (!isResolved) {
                    isResolved = true;
                    error.textContent = '❌ Camera did not respond. Please check permissions and refresh the page.';
                    error.style.display = 'block';
                    btnStart.disabled = false;
                    btnStart.textContent = 'Start Scan';
                    stopFaceStream();
                    reject(new Error('Video stream timeout'));
                }
            }, 10000);

            // Listen for video to be ready
            video.addEventListener('canplay', onCanPlay, { once: false });
            video.addEventListener('play', onPlay, { once: false });
            video.addEventListener('error', onError, { once: true });

            // Force video to play
            console.log('[startFaceCamera] Calling video.play()...');
            const playPromise = video.play();
            if (playPromise !== undefined) {
                playPromise
                    .then(() => {
                        console.log('[startFaceCamera] ✓ Video.play() succeeded');
                    })
                    .catch(playErr => {
                        console.error('[startFaceCamera] ❌ Video.play() failed:', playErr);
                        cleanup();
                        if (!isResolved) {
                            isResolved = true;
                            error.textContent = '❌ Could not start video playback: ' + playErr.message;
                            error.style.display = 'block';
                            btnStart.disabled = false;
                            btnStart.textContent = 'Start Scan';
                            stopFaceStream();
                            reject(playErr);
                        }
                    });
            }
        });

    } catch (err) {
        console.error('[startFaceCamera] ❌ Camera initialization error:', err);
        console.error('Error name:', err.name);
        console.error('Error message:', err.message);
        
        btnStart.disabled = false;
        btnStart.textContent = 'Start Scan';
        loading.style.display = 'none';
        
        let msg = 'Could not access the camera. Please try again.';
        if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
            msg = '🔒 <strong>Camera Access Denied</strong><br>Please allow camera permissions:<br>' +
                  '<ol style="text-align:left;margin-top:10px;">' +
                  '<li>Look for a camera icon in your browser address bar</li>' +
                  '<li>Click it and select "Allow"</li>' +
                  '<li>Then click "Start Scan" again</li>' +
                  '</ol>' +
                  'If blocked, clear site permissions and refresh.';
        } else if (err.name === 'NotFoundError') {
            msg = '📷 <strong>No Camera Found</strong><br>Please connect a camera to your device and try again.';
        } else if (err.name === 'NotReadableError') {
            msg = '⚠️ <strong>Camera In Use</strong><br>Your camera is already in use by another application. Please close it and try again.';
        } else if (err.name === 'AbortError') {
            msg = '⚠️ <strong>Camera Request Aborted</strong><br>Please refresh the page and try again.';
        } else if (err.name === 'SecurityError' || err.message?.includes('Only secure origins')) {
            msg = '🔒 <strong>Not A Secure Origin</strong><br>Camera access requires HTTPS or localhost.';
        } else if (err.message?.includes('mediaDevices')) {
            msg = '🔒 <strong>Browser Not Supported</strong><br>Please use Chrome, Firefox, Safari, or Edge.';
        }
        
        error.innerHTML = msg;
        error.style.display = 'block';
        
        idle.classList.remove('hidden');
        video.classList.remove('active');
        
        stopFaceStream();
    }
}

// Helper function to stop camera stream
function stopFaceStream() {
    if (faceStream) {
        console.log('[stopFaceStream] Stopping all tracks...');
        faceStream.getTracks().forEach(track => {
            console.log('[stopFaceStream] Stopping track:', track.kind);
            track.stop();
        });
        faceStream = null;
    }
    faceDetectionActive = false;
}

// Real-time face detection with visual feedback
async function startRealtimeFaceDetection(video, btnCapture, faceStatus) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const detectionInterval = 300; // Check every 300ms for performance
    let lastCheck = 0;

    const detectFace = async () => {
        const now = Date.now();
        if (now - lastCheck < detectionInterval) {
            if (faceDetectionActive) requestAnimationFrame(detectFace);
            return;
        }
        lastCheck = now;

        if (!video || !video.srcObject || !modelsLoaded) {
            if (faceDetectionActive) requestAnimationFrame(detectFace);
            return;
        }

        try {
            canvas.width = video.videoWidth || 640;
            canvas.height = video.videoHeight || 480;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            // Detect all faces first
            const detections = await faceapi
                .detectAllFaces(canvas, new faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.3 }))
                .withFaceLandmarks(true)
                .withFaceDescriptors();

            updateFaceState(detections, btnCapture, faceStatus);

            // Also check with single face detection for better accuracy
            if (detections.length === 0) {
                const singleDetection = await faceapi
                    .detectSingleFace(canvas, new faceapi.TinyFaceDetectorOptions({ inputSize: 512, scoreThreshold: 0.2 }))
                    .withFaceLandmarks(true)
                    .withFaceDescriptor();
                
                if (singleDetection?.descriptor) {
                    updateFaceState([singleDetection], btnCapture, faceStatus);
                }
            }
        } catch (err) {
            console.error('Detection error:', err);
        }

        if (faceDetectionActive) requestAnimationFrame(detectFace);
    };

    detectFace();
}

// Update UI based on detected face state
function updateFaceState(detections, btnCapture, faceStatus) {
    let newState = FACE_STATE.NO_FACE;
    let statusText = '🔍 No face detected';
    let statusClass = '';

    if (detections.length === 0) {
        newState = FACE_STATE.NO_FACE;
        statusText = '🔍 No face detected';
        statusClass = '';
        btnCapture.disabled = true;
    } else if (detections.length > 1) {
        newState = FACE_STATE.MULTIPLE_FACES;
        statusText = `⚠️ ${detections.length} faces - keep only one`;
        statusClass = 'detecting';
        btnCapture.disabled = true;
    } else {
        const detection = detections[0];
        const box = detection.detection.box;
        const canvasWidth = 640;
        const canvasHeight = 480;
        
        // **NEW: Assess face quality**
        const qualityAssessment = assessFaceQuality(detection);
        const qualityScore = qualityAssessment.quality;
        const qualityIssues = qualityAssessment.issues;
        
        // Calculate if face is centered and appropriately sized
        const faceCenterX = box.x + box.width / 2;
        const faceCenterY = box.y + box.height / 2;
        const canvasCenterX = canvasWidth / 2;
        const canvasCenterY = canvasHeight / 2;
        
        // Deviation tolerance (in pixels)
        const centerTolerance = 80;
        const isCentered = Math.abs(faceCenterX - canvasCenterX) < centerTolerance && 
                          Math.abs(faceCenterY - canvasCenterY) < centerTolerance;
        
        // Face size check (should be 25-75% of video width)
        const faceSize = box.width / canvasWidth;
        const isSizeOK = faceSize > 0.25 && faceSize < 0.75;

        if (faceSize < 0.25) {
            newState = FACE_STATE.FACE_TOO_SMALL;
            statusText = '📍 Move closer';
            statusClass = 'detecting';
            btnCapture.disabled = true;
        } else if (faceSize > 0.75) {
            newState = FACE_STATE.FACE_TOO_LARGE;
            statusText = '📍 Move away';
            statusClass = 'detecting';
            btnCapture.disabled = true;
        } else if (!isCentered) {
            newState = FACE_STATE.FACE_CENTERED;
            statusText = '↔️ Center face';
            statusClass = 'detecting';
            btnCapture.disabled = true;
        } else if (qualityScore < QUALITY_THRESHOLD * 100) {
            // **NEW: Check quality threshold**
            newState = FACE_STATE.POOR_QUALITY;
            const issue = qualityIssues[0] || 'Better lighting';
            statusText = `⚠️ ${issue}`;
            statusClass = 'detecting';
            btnCapture.disabled = true;
        } else {
            newState = FACE_STATE.FACE_CENTERED;
            
            // ======================== AUTO CAPTURE LOGIC ========================
            // If conditions are perfect for this frame
            if (!autoCaptureLocked && capturedFaceDescriptors.length === 0) {
                goodFrameCount++;
                
                // Auto-capture when enough consecutive good frames detected
                if (goodFrameCount >= GOOD_FRAMES_THRESHOLD) {
                    console.log('[AUTO_CAPTURE] Conditions perfect for ' + goodFrameCount + ' frames - triggering auto-capture');
                    autoCaptureLocked = true;
                    btnCapture.disabled = true;
                    
                    // Show capturing status
                    const statusTextEl = faceStatus.querySelector('.face-status-text');
                    if (statusTextEl) {
                        statusTextEl.textContent = '⚡ Capturing automatically...';
                    }
                    faceStatus.className = 'face-status-indicator ready';
                    
                    // Trigger auto-capture after a tiny delay to ensure UI updates
                    setTimeout(() => {
                        autoCaptureFace(currentStudentId, btnCapture, faceStatus);
                    }, 100);
                    
                    return; // Don't update UI further, let auto-capture handle it
                }
            } else {
                // Reset counter if conditions break or already capturing
                goodFrameCount = 0;
            }
            
            // Update status display for ongoing detection
            const frameCount = capturedFaceDescriptors.length;
            if (goodFrameCount > 0 && goodFrameCount < GOOD_FRAMES_THRESHOLD) {
                // Show progress toward auto-capture
                statusText = `🎯 Hold steady... (${goodFrameCount}/${GOOD_FRAMES_THRESHOLD})`;
            } else {
                statusText = frameCount === 0 
                    ? '✅ Hold position for auto-capture' 
                    : `✅ ${frameCount}/${REQUIRED_FRAMES} captured`;
            }
            
            statusClass = 'ready';
            btnCapture.disabled = false;
            lastValidDescriptor = detection.descriptor;
        }
    }

    // Update status display with classes
    if (faceStatus) {
        const statusTextEl = faceStatus.querySelector('.face-status-text');
        if (statusTextEl) {
            statusTextEl.textContent = statusText;
        }
        // Update classes properly
        faceStatus.className = 'face-status-indicator' + (statusClass ? ' ' + statusClass : '');
    }

    currentFaceState = newState;
}

/**
 * Auto-capture face when all conditions are perfect
 * Triggered automatically by updateFaceState when face quality is good for N consecutive frames
 */
async function autoCaptureFace(STUDENT_ID, btnCapture, faceStatus) {
    console.log('[AUTO_CAPTURE] Starting automatic face capture for student:', STUDENT_ID);
    
    // Disable interaction while capturing
    btnCapture.disabled = true;
    
    try {
        // Use the existing captureFace logic
        await captureFace(STUDENT_ID);
        
        // Success feedback
        console.log('[AUTO_CAPTURE] ✅ Face auto-captured successfully');
        if (faceStatus) {
            const statusTextEl = faceStatus.querySelector('.face-status-text');
            if (statusTextEl) {
                statusTextEl.textContent = '✅ Face captured automatically!';
            }
        }
        
    } catch (error) {
        console.error('[AUTO_CAPTURE] ❌ Auto-capture failed:', error);
        
        // Reset lock on failure to allow retry
        autoCaptureLocked = false;
        goodFrameCount = 0;
        btnCapture.disabled = false;
        
        // Show error status
        if (faceStatus) {
            const statusTextEl = faceStatus.querySelector('.face-status-text');
            if (statusTextEl) {
                statusTextEl.textContent = '❌ Auto-capture failed, try again';
            }
        }
    }
}

async function captureFace(STUDENT_ID) {
    const video = document.getElementById('face-video');
    const btnCapture = document.getElementById('btn-capture');
    const btnRestart = document.getElementById('btn-restart');
    const loading = document.getElementById('face-loading');
    const error = document.getElementById('face-error');
    const faceStatus = document.getElementById('face-status');

    btnCapture.disabled = true;
    btnRestart.disabled = true;
    error.style.display = 'none';

    try {
        if (!lastValidDescriptor) {
            error.textContent = '❌ No valid face detected. Please adjust your position and try again.';
            error.style.display = 'block';
            btnCapture.disabled = false;
            btnRestart.disabled = false;
            return;
        }

        // **NEW: Multi-frame capture logic**
        const frameNumber = capturedFaceDescriptors.length + 1;
        
        // Check if this frame is consistent with previous frames
        if (!isConsistentWithPreviousFrames(lastValidDescriptor)) {
            error.textContent = `❌ Frame ${frameNumber} is inconsistent. This doesn't look like the same person. Please stay still and keep your face in the same position.`;
            error.style.display = 'block';
            btnCapture.disabled = false;
            btnRestart.disabled = false;
            return;
        }

        btnCapture.innerHTML = `<span class="animate-spin" style="display:inline-block;width:1rem;height:1rem;border:2px solid hsl(50 100% 95%);border-top-color:transparent;border-radius:50%;margin-right:0.5rem;"></span> Capturing Frame ${frameNumber}/${REQUIRED_FRAMES}...`;
        
        // Store this frame's descriptor
        capturedFaceDescriptors.push(lastValidDescriptor);
        faceStatus.querySelector('.face-status-text').textContent = `✅ Frame ${frameNumber}/${REQUIRED_FRAMES} captured`;
        faceStatus.className = 'face-status-indicator ready';
        
        // If we haven't captured enough frames yet
        if (frameNumber < REQUIRED_FRAMES) {
            btnCapture.innerHTML = `📷 Capture Frame ${frameNumber + 1}`;
            btnCapture.disabled = false;
            error.textContent = '';
            error.style.display = 'none';
            console.log(`[CAPTURE] Frame ${frameNumber} saved. Waiting for more frames...`);
            return;
        }

        // **NEW: All frames captured - proceed with verification**
        console.log(`[CAPTURE] All ${REQUIRED_FRAMES} frames captured. Processing...`);
        
        loading.style.display = 'flex';
        document.getElementById('face-loading-text').textContent = 'Processing captured frames...';
        
        // Calculate average descriptor from all frames
        const averageDescriptor = calculateAverageDescriptor(capturedFaceDescriptors);
        const json = JSON.stringify(Array.from(averageDescriptor));
        
        // Check for duplicate faces BEFORE saving
        document.getElementById('face-loading-text').textContent = 'Verifying against existing faces...';
        
        const checkResp = await fetch('?ajax=check_face_duplicate', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                student_id: STUDENT_ID, 
                face_descriptor: json 
            })
        });
        const checkResult = await checkResp.json();

        if (!checkResult.success) {
            loading.style.display = 'none';
            error.textContent = '❌ ' + (checkResult.message || 'Error checking face data.');
            error.style.display = 'block';
            faceStatus.querySelector('.face-status-text').textContent = '❌ Verification failed';
            faceStatus.className = 'face-status-indicator detecting';
            btnCapture.disabled = false;
            btnRestart.disabled = false;
            // Reset for retry
            capturedFaceDescriptors = [];
            return;
        }

        // If duplicate detected, block registration
        if (checkResult.is_duplicate) {
            loading.style.display = 'none';
            const dupName = checkResult.matched_student || 'unknown student';
            const confidence = checkResult.confidence ? Math.round(checkResult.confidence) : 0;
            
            error.innerHTML = `<strong>⚠️ Duplicate Face Detected!</strong><br>` +
                `This face is already registered with <strong>${dupName}</strong>`;
            if (confidence > 0) {
                error.innerHTML += ` (${confidence}% match)`;
            }
            error.innerHTML += `.<br><br>` +
                `<em>Each student can only have one registered face.</em><br>` +
                `Please contact your administrator if you believe this is an error.`;
            error.style.display = 'block';
            faceStatus.querySelector('.face-status-text').textContent = '❌ Duplicate face - blocked';
            faceStatus.className = 'face-status-indicator detecting';
            btnCapture.disabled = false;
            btnRestart.disabled = false;
            // Reset for retry
            capturedFaceDescriptors = [];
            return;
        }

        // No duplicate - proceed with registration
        document.getElementById('face-loading-text').textContent = 'Registering face...';
        const resp = await fetch('?ajax=save_face_descriptor', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ student_id: STUDENT_ID, face_descriptor: json })
        });
        const result = await resp.json();
        loading.style.display = 'none';

        if (!result.success) {
            error.textContent = '❌ ' + (result.message || 'Could not save your face data. Please try again.');
            error.style.display = 'block';
            faceStatus.querySelector('.face-status-text').textContent = '❌ Registration failed';
            faceStatus.className = 'face-status-indicator detecting';
            btnCapture.disabled = false;
            btnRestart.disabled = false;
            // Reset for retry
            capturedFaceDescriptors = [];
            return;
        }

        // Success!
        faceDetectionActive = false;
        stopFaceStream();
        
        // Reset auto-capture state for next session
        autoCaptureLocked = false;
        goodFrameCount = 0;
        
        faceStatus.querySelector('.face-status-text').textContent = '✅ Face registered!';
        faceStatus.className = 'face-status-indicator ready';
        
        document.querySelector('.face-verification-card').style.display = 'none';
        document.getElementById('face-success-card').style.display = 'block';

    } catch (err) {
        console.error('Face capture error:', err);
        loading.style.display = 'none';
        error.textContent = '❌ ' + (err.message || 'An error occurred during face registration. Please try again.');
        error.style.display = 'block';
        faceStatus.querySelector('.face-status-text').textContent = '❌ Error occurred';
        faceStatus.className = 'face-status-indicator detecting';
        btnCapture.disabled = false;
        btnRestart.disabled = false;
        // Reset for retry
        capturedFaceDescriptors = [];
    }
}

// ======================== STUDENT DASHBOARD ========================
function toggleQR(eventId, studentId) {
    console.log('[toggleQR] Called with eventId:', eventId, 'studentId:', studentId);

    const el = document.getElementById('qr-' + eventId);
    if (!el) {
        console.error('❌ QR container not found for event:', eventId);
        console.error('Looking for element with ID: qr-' + eventId);
        return;
    }
    console.log('✓ Found QR container element:', el);

    const isOpen = el.style.display !== 'none';
    console.log('[toggleQR] Current display state:', el.style.display, '(isOpen:', isOpen, ')');

    // Close all other QR codes
    document.querySelectorAll('[id^="qr-"]').forEach(e => {
        if (e.id.startsWith('qr-') && e !== el) e.style.display = 'none';
    });

    if (!isOpen) {
        // Show parent container
        el.style.display = 'block';
        console.log('[toggleQR] ✓ Parent container set to visible');

        const qrContainer = document.getElementById('qr-canvas-' + eventId);
        if (!qrContainer) {
            console.error('❌ QR canvas not found for event:', eventId);
            console.error('Looking for canvas with ID: qr-canvas-' + eventId);
            return;
        }
        console.log('✓ Found QR canvas element:', qrContainer);
        console.log('Canvas type:', qrContainer.tagName);
        console.log('Canvas width:', qrContainer.width, 'height:', qrContainer.height);

        // ⭐ IMPORTANT: Make sure canvas is visible
        qrContainer.style.display = 'block';
        console.log('[toggleQR] ✓ Canvas visibility set to block');

        // QR code data
        const qrData = `EVENT_${eventId}|USER_${studentId}`;
        console.log('[toggleQR] Generating QR for:', qrData);
        console.log('[toggleQR] QRious library available:', typeof QRious);

        try {
            // Verify QRious is available
            if (!window.QRious) {
                throw new Error('QRious library not loaded! Check if qrious.min.js is properly included.');
            }

            console.log('[toggleQR] Creating new QRious instance...');
            
            // Generate QR code using QRious library
            const qr = new QRious({
                element: qrContainer,
                value: qrData,
                size: 200,
                level: 'H',
                mime: 'image/png'
            });

            console.log('[toggleQR] ✓ QR generated successfully');
            console.log('[toggleQR] QRious instance:', qr);
            
            const errorDiv = document.getElementById('qr-error-' + eventId);
            if (errorDiv) errorDiv.style.display = 'none';
        } catch (err) {
            console.error('[toggleQR] ❌ Error generating QR:', err);
            console.error('[toggleQR] Error message:', err.message);
            console.error('[toggleQR] Error stack:', err.stack);
            
            const errorDiv = document.getElementById('qr-error-' + eventId);
            if (errorDiv) {
                errorDiv.innerHTML = '❌ Failed to generate QR: ' + err.message;
                errorDiv.style.display = 'block';
            }
        }
    } else {
        console.log('[toggleQR] Hiding QR container');
        el.style.display = 'none';
    }
}

// ======================== ADMIN QR GENERATOR ========================
function generateQR() {
    const studentId = document.getElementById('gen-student').value;
    const eventId = document.getElementById('gen-event').value;
    const output = document.getElementById('gen-output');
    const container = document.getElementById('gen-canvas');

    console.log('generateQR called - Student:', studentId, 'Event:', eventId);

    if (!studentId || !eventId) {
        output.style.display = 'none';
        return;
    }

    if (!container) {
        console.error('QR container element not found');
        return;
    }

    // QR DATA (text format: EVENT_X|USER_Y)
    const qrData = `EVENT_${eventId}|USER_${studentId}`;
    console.log('Generating QR code with data:', qrData);

    try {
        // Generate QR code using QRious library directly on canvas
        new QRious({
            element: container,
            value: qrData,
            size: 200,
            level: 'H',
            mime: 'image/png'
        });
        
        // Show QR output container
        output.style.display = 'flex';
        console.log('✓ QR code generated successfully');

        // Display names
        const studentOption = document.getElementById('gen-student').selectedOptions[0];
        const eventOption = document.getElementById('gen-event').selectedOptions[0];

        if (studentOption) {
            document.getElementById('gen-name').textContent = studentOption.text;
        }
        if (eventOption) {
            document.getElementById('gen-event-name').textContent = eventOption.text;
        }
    } catch (err) {
        console.error('Error generating QR:', err);
        alert('Error generating QR: ' + err.message);
    }
}

// ======================== ADMIN QR SCANNER ========================
let scanner = null;
let isScanning = false;

async function startScanning() {
    const eventId = document.getElementById('scan-event').value;
    if (!eventId) { 
        alert('Please select an event first.'); 
        return; 
    }
    if (isScanning) return;

    document.getElementById('scan-error').style.display = 'none';
    document.getElementById('scan-result').style.display = 'none';
    document.getElementById('btn-start-scan').disabled = true;
    document.getElementById('btn-start-scan').textContent = '⏳ Starting camera...';

    try {
        const readerElement = document.getElementById('qr-reader');
        if (!readerElement) {
            throw new Error('QR reader element not found');
        }

        // Create Html5Qrcode instance
        scanner = new Html5Qrcode('qr-reader');
        
        // Check if camera is already in use
        if (scanner._isScanning) {
            await scanner.stop();
        }

        // Get available cameras
        const cameras = await Html5Qrcode.getCameras();
        if (!cameras || cameras.length === 0) {
            throw new Error('No cameras found on this device.');
        }

        // Prefer rear/environment camera for QR scanning
        let selectedCamera = cameras[0];
        const rearCamera = cameras.find(camera => 
            camera.label && /back|rear|environment|landscape/i.test(camera.label)
        );
        if (rearCamera) {
            selectedCamera = rearCamera;
        }

        // Configuration for QR scanning
        const config = {
            fps: 10,
            qrbox: { width: 250, height: 250 },
            aspectRatio: 1.0,
            disableFlip: false
        };

        // Start scanning
        await scanner.start(
            selectedCamera.id,
            config,
            onScanSuccess,
            onScanFailure
        );

        isScanning = true;
        document.getElementById('scanner-placeholder').style.display = 'none';
        document.getElementById('btn-start-scan').style.display = 'none';
        document.getElementById('btn-stop-scan').style.display = 'flex';
        document.getElementById('btn-start-scan').disabled = false;
        document.getElementById('btn-start-scan').textContent = '📷 Start Scanning';

        console.log('✓ QR scanning started successfully with camera:', selectedCamera.label);
    } catch (err) {
        console.error('Scanning error:', err);
        let msg = 'Unable to start camera: ' + (err.message || err);
        
        if (err.name === 'NotAllowedError' || err.message?.includes('NotAllowedError')) {
            msg = 'Camera access denied. Please allow camera permission in your browser settings.';
        } else if (err.name === 'NotFoundError' || err.message?.includes('No camera')) {
            msg = 'No camera found on this device.';
        } else if (err.name === 'NotReadableError') {
            msg = 'Camera is in use by another app or browser tab.';
        }
        
        document.getElementById('scan-error').textContent = msg;
        document.getElementById('scan-error').style.display = 'block';
        stopScanning();
        document.getElementById('btn-start-scan').disabled = false;
        document.getElementById('btn-start-scan').textContent = '📷 Start Scanning';
    }
}

async function stopScanning() {
    if (scanner) {
        try {
            await scanner.stop();
            scanner.clear();
        } catch (err) {
            console.error('Error stopping scanner:', err);
        }
        scanner = null;
    }
    isScanning = false;
    document.getElementById('scanner-placeholder').style.display = 'flex';
    document.getElementById('btn-start-scan').style.display = 'flex';
    document.getElementById('btn-stop-scan').style.display = 'none';
    console.log('✓ QR scanning stopped');
}

function onScanSuccess(decodedText) {
    console.log('Decoded QR text:', decodedText);
    try {
        // Parse QR format: EVENT_{event_id}|USER_{student_id}
        const match = decodedText.match(/^EVENT_(\d+)\|USER_(\d+)$/);
        if (!match) {
            console.warn('Invalid QR format:', decodedText);
            showScanResult(false, 'Invalid QR code — not a TapTrack code.');
            return;
        }
        
        const eventId = match[1];
        const studentId = match[2];
        const scanMode = typeof selectedScanMode !== 'undefined' ? selectedScanMode : 'auto';
        
        console.log('Processing attendance - Event:', eventId, 'Student:', studentId, 'Mode:', scanMode);
        
        // Send to backend with scan mode
        fetch('?ajax=scan_qr', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({
                eventId: eventId, 
                studentId: studentId,
                scanMode: scanMode
            })
        })
        .then(resp => resp.json())
        .then(data => {
            console.log('Server response:', data);
            showScanResult(data.success, data.message);
        })
        .catch(err => {
            console.error('Error sending scan data:', err);
            showScanResult(false, 'Error processing QR code. Please try again.');
        });
    } catch (err) {
        console.error('Error parsing QR code:', err);
        showScanResult(false, 'Could not read QR code data.');
    }
}

function onScanFailure(error) {
    // This is called continuously - only log errors that aren't timeout-related
    if (error && !error.message?.includes('No QR code found')) {
        console.debug('Scan status:', error.message || error);
    }
}

function showScanResult(success, message) {
    const el = document.getElementById('scan-result');
    el.style.display = 'flex';
    el.style.background = success ? 'hsl(152 60% 40% / 0.1)' : 'hsl(0 72% 51% / 0.1)';
    el.style.borderRadius = 'var(--radius)';
    el.style.alignItems = 'center';
    el.style.gap = '0.5rem';
    el.innerHTML = `<span style="font-size:1.25rem;">${success ? '✅' : '❌'}</span><span class="text-sm">${message}</span>`;
}

// ======================== ADMIN ARCHIVED ========================
function toggleCollapsible(id) {
    const el = document.getElementById(id);
    const arrow = document.getElementById('arrow-' + id);
    const isOpen = el.classList.contains('open');
    el.classList.toggle('open');
    if (arrow) arrow.textContent = isOpen ? '▸' : '▾';
}

// ======================== CLEANUP ========================
window.addEventListener('beforeunload', () => {
    if (faceStream) faceStream.getTracks().forEach(t => t.stop());
});
