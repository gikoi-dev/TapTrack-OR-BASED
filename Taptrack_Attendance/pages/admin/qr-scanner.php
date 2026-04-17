<?php
/**
 * Admin QR Scanner
 */

$events = $pdo->query("SELECT * FROM events WHERE archived = 0 ORDER BY date")->fetchAll();
?>
<div class="space-y-6 max-w-lg">
    <h2 style="font-size:1.5rem;" class="font-bold">QR Scanner</h2>
    <div class="card">
        <div class="card-header"><div class="card-title">📷 Scan Student QR Codes</div></div>
        <div class="card-content space-y-4">
            <div>
                <label class="label">Event</label>
                <select class="select" id="scan-event">
                    <option value="">Select event to scan for...</option>
                    <?php foreach ($events as $ev): ?>
                        <option value="<?= e($ev['id']) ?>"><?= e($ev['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- SCAN MODE SELECTOR -->
            <div>
                <label class="label">Scan Mode</label>
                <div class="flex gap-2">
                    <button class="btn btn-secondary flex-1 mode-btn" data-mode="auto" id="mode-auto" style="border-width:2px;border-color:var(--primary);background:var(--primary);color:white;">
                        🤖 Auto
                    </button>
                    <button class="btn btn-secondary flex-1 mode-btn" data-mode="force_in" id="mode-force-in">
                        🟢 Force In
                    </button>
                    <button class="btn btn-secondary flex-1 mode-btn" data-mode="force_out" id="mode-force-out">
                        🔴 Force Out
                    </button>
                </div>
                <p class="text-xs text-muted mt-2">
                    • <strong>Auto:</strong> System decides (Time-In first, then Time-Out)<br>
                    • <strong>Force In:</strong> Always record as Time-In<br>
                    • <strong>Force Out:</strong> Always record as Time-Out
                </p>
            </div>

            <div style="position:relative;width:100%;min-height:280px;border-radius:8px;overflow:hidden;background:var(--muted);">
                <div id="scanner-placeholder" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;text-align:center;color:var(--muted-foreground);padding:1.5rem;">
                    <div><p style="font-size:3rem;opacity:0.4;">📷</p><p class="text-sm">Camera preview will appear here</p></div>
                </div>
                <div id="qr-reader"></div>
            </div>

            <div class="flex gap-2">
                <button class="btn btn-primary flex-1" id="btn-start-scan" onclick="startScanning()">📷 Start Scanning</button>
                <button class="btn btn-destructive flex-1" id="btn-stop-scan" onclick="stopScanning()" style="display:none;">Stop Scanning</button>
            </div>

            <div id="scan-error" class="flash flash-error" style="display:none;"></div>
            <div id="scan-result" style="display:none;" class="p-3" style="border-radius:var(--radius);"></div>
        </div>
    </div>
</div>

<script>
// Track selected scan mode
let selectedScanMode = 'auto';

// Handle mode button clicks
document.querySelectorAll('.mode-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.mode-btn').forEach(b => {
            b.style.borderWidth = '1px';
            b.style.borderColor = 'var(--border)';
            b.style.background = 'var(--secondary)';
            b.style.color = 'var(--foreground)';
        });
        
        this.style.borderWidth = '2px';
        this.style.borderColor = 'var(--primary)';
        this.style.background = 'var(--primary)';
        this.style.color = 'white';
        
        selectedScanMode = this.getAttribute('data-mode');
        console.log('[SCAN] Mode changed to:', selectedScanMode);
    });
});
</script>
