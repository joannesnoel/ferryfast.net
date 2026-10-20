<template>
  <div class="qr-scanner">
    <!-- Collapsed State (after successful scan) -->
    <div v-if="scanCompleted && !isScanning" class="scanner-collapsed q-pa-md">
      <div class="row items-center justify-center q-gutter-sm">
        <q-icon name="mdi-check-circle" color="positive" size="sm" />
        <span class="text-body2 text-grey-7">Code scanned successfully</span>
        <q-btn
          flat
          dense
          color="primary"
          label="Scan Another"
          icon="mdi-qrcode-scan"
          @click="resumeScanning"
        />
      </div>
    </div>

    <!-- Camera View -->
    <div v-else class="scanner-container" :class="{ 'scanner-container--active': isScanning }">
      <video
        ref="videoRef"
        class="scanner-video"
        playsinline
        autoplay
        muted
      />
      
      <!-- Scanning Overlay -->
      <div v-if="isScanning" class="scanner-overlay">
        <div class="scanner-frame">
          <div class="scanner-corner scanner-corner--tl"></div>
          <div class="scanner-corner scanner-corner--tr"></div>
          <div class="scanner-corner scanner-corner--bl"></div>
          <div class="scanner-corner scanner-corner--br"></div>
          <div class="scanner-line"></div>
        </div>
        <div class="scanner-hint">Position QR code within the frame</div>
      </div>

      <!-- Permission Denied -->
      <div v-if="permissionDenied" class="scanner-error">
        <q-icon name="mdi-camera-off" size="60px" color="negative" />
        <div class="text-h6 q-mt-md">Camera Access Denied</div>
        <div class="text-body2 text-grey-7 q-mt-sm">
          Please allow camera access to scan QR codes.
        </div>
        <q-btn
          color="primary"
          label="Request Permission"
          class="q-mt-lg"
          @click="requestCameraPermission"
        />
      </div>

      <!-- No Camera -->
      <div v-else-if="noCameraAvailable" class="scanner-error">
        <q-icon name="mdi-camera-off" size="60px" color="warning" />
        <div class="text-h6 q-mt-md">No Camera Found</div>
        <div class="text-body2 text-grey-7 q-mt-sm">
          No camera device was detected on this device.
        </div>
      </div>

      <!-- Loading -->
      <div v-else-if="loading" class="scanner-loading">
        <q-spinner-dots size="50px" color="primary" />
        <div class="text-body2 text-grey-7 q-mt-md">Starting camera...</div>
      </div>

      <!-- Controls (only show when camera is active) -->
      <div v-if="isScanning" class="scanner-controls q-pa-sm">
        <div class="row items-center justify-between">
          <!-- Camera Selection -->
          <q-select
            v-if="cameras.length > 1"
            v-model="selectedCamera"
            :options="cameras"
            option-value="deviceId"
            option-label="label"
            label="Camera"
            outlined
            dense
            dark
            class="col-5"
            @update:model-value="switchCamera"
          />
          <div v-else class="col"></div>

          <!-- Action Buttons -->
          <div class="row q-gutter-sm">
            <q-btn
              v-if="hasFlash"
              :icon="flashOn ? 'mdi-flash' : 'mdi-flash-off'"
              round
              flat
              size="sm"
              :color="flashOn ? 'warning' : 'white'"
              @click="toggleFlash"
            >
              <q-tooltip>Toggle Flash</q-tooltip>
            </q-btn>
          </div>
        </div>
      </div>
    </div>

    <!-- Manual Entry (always visible) -->
    <div class="q-mt-sm">
      <q-expansion-item
        dense
        label="Enter code manually"
        header-class="text-grey-7 text-caption"
      >
        <div class="row q-gutter-sm q-pa-sm">
          <q-input
            v-model="manualCode"
            label="Booking Reference or Ticket Number"
            outlined
            dense
            class="col"
            @keyup.enter="submitManualCode"
          />
          <q-btn
            color="primary"
            icon="mdi-check"
            :disable="!manualCode"
            @click="submitManualCode"
          />
        </div>
      </q-expansion-item>
    </div>

    <!-- Invalid Code Dialog (only for errors) -->
    <q-dialog v-model="showErrorDialog">
      <q-card style="min-width: 300px">
        <q-card-section class="row items-center">
          <q-avatar color="negative" text-color="white" icon="mdi-alert-circle" />
          <span class="q-ml-sm text-h6">Invalid Code</span>
        </q-card-section>

        <q-card-section>
          <div class="text-body2 text-grey-7">
            The scanned code could not be recognized. Please try again.
          </div>
        </q-card-section>

        <q-card-actions align="right">
          <q-btn flat label="Try Again" color="primary" @click="dismissError" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import { BrowserMultiFormatReader, NotFoundException } from '@zxing/library';

interface CameraDevice {
  deviceId: string;
  label: string;
}

const emit = defineEmits<{
  (e: 'scan', code: string): void;
  (e: 'error', error: Error): void;
}>();

const props = withDefaults(defineProps<{
  autoStart?: boolean;
  preferredCamera?: 'front' | 'back';
}>(), {
  autoStart: true,
  preferredCamera: 'back',
});

// Refs
const videoRef = ref<HTMLVideoElement | null>(null);
const codeReader = ref<BrowserMultiFormatReader | null>(null);

// State
const loading = ref(false);
const isScanning = ref(false);
const scanCompleted = ref(false);
const permissionDenied = ref(false);
const noCameraAvailable = ref(false);
const cameras = ref<CameraDevice[]>([]);
const selectedCamera = ref<CameraDevice | null>(null);
const hasFlash = ref(false);
const flashOn = ref(false);
const manualCode = ref('');
const showErrorDialog = ref(false);

let mediaStream: MediaStream | null = null;

// Methods
async function initializeScanner() {
  loading.value = true;
  
  try {
    codeReader.value = new BrowserMultiFormatReader();
    
    // Get available cameras
    const devices = await codeReader.value.listVideoInputDevices();
    
    if (devices.length === 0) {
      noCameraAvailable.value = true;
      loading.value = false;
      return;
    }

    cameras.value = devices.map((device, index) => ({
      deviceId: device.deviceId,
      label: device.label || `Camera ${index + 1}`,
    }));

    // Select preferred camera
    if (props.preferredCamera === 'back') {
      const backCamera = cameras.value.find(c => 
        c.label.toLowerCase().includes('back') ||
        c.label.toLowerCase().includes('rear') ||
        c.label.toLowerCase().includes('environment')
      );
      selectedCamera.value = backCamera || cameras.value[0];
    } else {
      const frontCamera = cameras.value.find(c =>
        c.label.toLowerCase().includes('front') ||
        c.label.toLowerCase().includes('user')
      );
      selectedCamera.value = frontCamera || cameras.value[0];
    }

    if (props.autoStart) {
      await startScanning();
    }
  } catch (error) {
    if ((error as Error).name === 'NotAllowedError') {
      permissionDenied.value = true;
    } else {
      console.error('Scanner initialization error:', error);
      emit('error', error as Error);
    }
  } finally {
    loading.value = false;
  }
}

async function startScanning() {
  if (!codeReader.value || !videoRef.value || !selectedCamera.value) return;

  try {
    scanCompleted.value = false;
    isScanning.value = true;

    await codeReader.value.decodeFromVideoDevice(
      selectedCamera.value.deviceId,
      videoRef.value,
      (result, error) => {
        if (result) {
          handleScanResult(result.getText());
        }
        if (error && !(error instanceof NotFoundException)) {
          console.error('Scan error:', error);
        }
      }
    );

    // Get stream for flash control
    mediaStream = videoRef.value.srcObject as MediaStream;
    checkFlashCapability();
  } catch (error) {
    isScanning.value = false;
    if ((error as Error).name === 'NotAllowedError') {
      permissionDenied.value = true;
      return;
    }
    console.error('Start scanning error:', error);
    emit('error', error as Error);
  }
}

function stopScanning() {
  if (codeReader.value) {
    codeReader.value.reset();
  }
  if (mediaStream) {
    mediaStream.getTracks().forEach(track => track.stop());
    mediaStream = null;
  }
  isScanning.value = false;
}

async function switchCamera(camera: CameraDevice) {
  stopScanning();
  selectedCamera.value = camera;
  await startScanning();
}

function checkFlashCapability() {
  if (mediaStream) {
    const track = mediaStream.getVideoTracks()[0];
    const capabilities = track.getCapabilities?.() as MediaTrackCapabilities & { torch?: boolean };
    hasFlash.value = !!capabilities?.torch;
  }
}

async function toggleFlash() {
  if (!mediaStream || !hasFlash.value) return;

  try {
    const track = mediaStream.getVideoTracks()[0];
    await track.applyConstraints({
      advanced: [{ torch: !flashOn.value } as MediaTrackConstraintSet]
    });
    flashOn.value = !flashOn.value;
  } catch (error) {
    console.error('Flash toggle error:', error);
  }
}

async function requestCameraPermission() {
  permissionDenied.value = false;
  await initializeScanner();
}

function handleScanResult(code: string) {
  // Stop scanning
  stopScanning();
  
  if (isValidCode(code)) {
    // Valid code - auto-process and show collapsed state
    scanCompleted.value = true;
    playFeedback(true);
    emit('scan', code);
  } else {
    // Invalid code - show error dialog
    playFeedback(false);
    showErrorDialog.value = true;
  }
}

function isValidCode(code: string): boolean {
  // Validate the scanned code format
  const bookingRefPattern = /^[A-Z]{2,3}-[A-Z0-9]{6,10}$/i;
  const ticketPattern = /^TKT-[A-Z0-9]+$/i;
  
  // Check for plain booking reference or ticket number
  if (bookingRefPattern.test(code) || ticketPattern.test(code)) {
    return true;
  }
  
  // Check for JSON QR code format
  try {
    const parsed = JSON.parse(code);
    if (parsed.ticket || parsed.booking) {
      return true;
    }
  } catch {
    // Not JSON
  }
  
  return false;
}

function playFeedback(success: boolean) {
  try {
    const audioContext = new (window.AudioContext || (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext)();
    const oscillator = audioContext.createOscillator();
    const gainNode = audioContext.createGain();

    oscillator.connect(gainNode);
    gainNode.connect(audioContext.destination);

    oscillator.frequency.value = success ? 880 : 220;
    oscillator.type = 'sine';
    gainNode.gain.value = 0.3;

    oscillator.start();
    setTimeout(() => oscillator.stop(), 150);
  } catch {
    // Audio not supported
  }
}

function resumeScanning() {
  scanCompleted.value = false;
  startScanning();
}

function dismissError() {
  showErrorDialog.value = false;
  startScanning();
}

function submitManualCode() {
  if (!manualCode.value) return;

  if (isValidCode(manualCode.value)) {
    stopScanning();
    scanCompleted.value = true;
    emit('scan', manualCode.value);
    manualCode.value = '';
  } else {
    showErrorDialog.value = true;
  }
}

// Lifecycle
onMounted(() => {
  initializeScanner();
});

onUnmounted(() => {
  stopScanning();
});

// Expose methods for parent component
defineExpose({
  startScanning,
  stopScanning,
  resumeScanning,
});
</script>

<style lang="scss" scoped>
.qr-scanner {
  width: 100%;
  max-width: 500px;
  margin: 0 auto;
}

.scanner-collapsed {
  background-color: #f5f5f5;
  border-radius: 12px;
  border: 1px solid #e0e0e0;
}

.scanner-container {
  position: relative;
  width: 100%;
  aspect-ratio: 1;
  background-color: #000;
  border-radius: 12px;
  overflow: hidden;
}

.scanner-video {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.scanner-overlay {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.scanner-frame {
  position: relative;
  width: 70%;
  aspect-ratio: 1;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 8px;
}

.scanner-corner {
  position: absolute;
  width: 30px;
  height: 30px;
  border: 4px solid var(--q-primary);

  &--tl {
    top: -2px;
    left: -2px;
    border-right: none;
    border-bottom: none;
    border-radius: 8px 0 0 0;
  }

  &--tr {
    top: -2px;
    right: -2px;
    border-left: none;
    border-bottom: none;
    border-radius: 0 8px 0 0;
  }

  &--bl {
    bottom: -2px;
    left: -2px;
    border-right: none;
    border-top: none;
    border-radius: 0 0 0 8px;
  }

  &--br {
    bottom: -2px;
    right: -2px;
    border-left: none;
    border-top: none;
    border-radius: 0 0 8px 0;
  }
}

.scanner-line {
  position: absolute;
  left: 10%;
  right: 10%;
  height: 3px;
  background: linear-gradient(90deg, transparent, var(--q-primary), transparent);
  animation: scan 2s ease-in-out infinite;
}

@keyframes scan {
  0%, 100% {
    top: 10%;
  }
  50% {
    top: 90%;
  }
}

.scanner-hint {
  position: absolute;
  bottom: 20px;
  color: white;
  font-size: 14px;
  text-align: center;
  text-shadow: 0 1px 3px rgba(0, 0, 0, 0.5);
}

.scanner-error,
.scanner-loading {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background-color: rgba(0, 0, 0, 0.9);
  color: white;
  text-align: center;
  padding: 20px;
}

.scanner-controls {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  background: linear-gradient(transparent, rgba(0, 0, 0, 0.7));
}
</style>
