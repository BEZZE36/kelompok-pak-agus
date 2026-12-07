<script setup>
import { ref, nextTick, onMounted, onBeforeUnmount, computed, watch } from 'vue';
import { 
    MessageCircle, X, Send, Bot, User, Zap, Headphones, CheckCheck, 
    LogIn, Mountain, Clock, Ticket, Hand, Mic, MicOff, Volume2, VolumeX, 
    Radio, AudioWaveform, Sparkles, RefreshCw, Square, PhoneCall
} from '@/components/Icons';
import { getEcho } from '@/bootstrap';

const props = defineProps({ visible: { type: Boolean, default: true } });
const emit = defineEmits(['toggle']);

// Chat mode: 'ai' or 'admin'
const chatMode = ref('ai');
const isOpen = ref(false);
const tooltipVisible = ref(true);
const isHovered = ref(false);

// AI Chat state
const aiMessages = ref([]);
const aiLoading = ref(false);

// Admin Chat state
const adminMessages = ref([]);
const adminLoading = ref(false);
const conversationId = ref(null);
const conversationStatus = ref(null);
const adminOnline = ref(true);
const adminTyping = ref(false);
const unreadAdminMessages = ref(0);

// Authentication state
const isAuthenticated = ref(false);
const currentUser = ref(null);
const statusChecked = ref(false);

// Shared text input
const newMessage = ref('');
let pollingInterval = null;
let typingTimeout = null;
let echoChannel = null;

// ==========================================
// VOICE TO TEXT & SPECTRUM VISUALIZER STATE
// ==========================================
const isRecordingVoice = ref(false);
const speechSupported = ref(true);
const recordingTranscript = ref('');
const spectrumBars = ref(Array(32).fill(18));
let speechRecognition = null;
let audioContext = null;
let audioAnalyser = null;
let audioSourceNode = null;
let audioStream = null;
let spectrumAnimationId = null;

// ==========================================
// GEMINI LIVE VOICE AGENT STATE
// ==========================================
const isLiveVoiceMode = ref(false);
const liveAgentState = ref('idle'); // 'idle' | 'listening' | 'thinking' | 'speaking'
const liveTranscriptUser = ref('');
const liveTranscriptAi = ref('');
const liveMuted = ref(false);
const liveHistory = ref([]);
const liveSpectrumBars = ref(Array(28).fill(20));
let liveRecognition = null;
let liveSpeechSynthesis = null;
let liveCurrentUtterance = null;
let liveAudioStream = null;
let liveAudioContext = null;
let liveAnalyser = null;
let liveAnimId = null;
let silenceTimer = null;

// Quick action suggestions for AI
const quickActions = [
    { text: 'Destinasi populer TNLL', icon: Mountain },
    { text: 'Info Tiket & SIMAKSI', icon: Ticket },
    { text: 'Situs Megalitikum Lembah Bada', icon: Sparkles },
    { text: 'Satwa & Flora Endemik', icon: Clock },
];

// Short landscape screens (e.g. phones in landscape): compact fullscreen chat
const isShortLandscape = ref(false);
let shortLandscapeMq = null;

// Clean text helper (removes markdown asterisks for natural reading)
const cleanMessageText = (text) => {
    if (!text) return '';
    return text
        .replace(/\*\*(.*?)\*\*/g, '$1')
        .replace(/^#{1,6}\s+/gm, '')
        .replace(/`{1,3}/g, '')
        .trim();
};

// Natural Speech Pre-processor for TTS
const prepareTextForNaturalSpeech = (rawText) => {
    if (!rawText) return '';
    let text = cleanMessageText(rawText);
    text = text
        .replace(/\bTNLL\b/gi, 'Taman Nasional Lore Lindu')
        .replace(/\bmdpl\b/gi, 'meter di atas permukaan laut')
        .replace(/\bSIMAKSI\b/gi, 'Simaksi')
        .replace(/\bRp\s?(\d+)/gi, '$1 rupiah')
        .replace(/\bUNESCO\b/gi, 'Unesco')
        .replace(/\bASEAN\b/gi, 'Asean')
        .replace(/[•\-\*]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
    return text;
};

// Computed
const currentMessages = computed(() => 
    chatMode.value === 'ai' ? aiMessages.value : adminMessages.value
);

const isLoading = computed(() => 
    chatMode.value === 'ai' ? aiLoading.value : adminLoading.value
);

const showQuickActions = computed(() => 
    chatMode.value === 'ai' && aiMessages.value.length === 1 && !aiLoading.value && !isLiveVoiceMode.value
);

onMounted(() => {
    if (!('webkitSpeechRecognition' in window) && !('SpeechRecognition' in window)) {
        speechSupported.value = false;
    }

    // Track short landscape viewports for compact fullscreen chat mode
    shortLandscapeMq = window.matchMedia('(max-height: 500px) and (orientation: landscape)');
    isShortLandscape.value = shortLandscapeMq.matches;
    shortLandscapeMq.addEventListener('change', (e) => { isShortLandscape.value = e.matches; });

    // AI initial welcome message with warm, natural human greeting
    aiMessages.value.push({ 
        text: 'Halo! Senang bisa terhubung dengan Anda.\n\nAda yang bisa saya bantu seputar keindahan alam, flora dan fauna endemik, destinasi wisata menarik seperti Danau Tambing atau Situs Megalitikum Lembah Bada, informasi tiket (SIMAKSI), atau berita terbaru di Taman Nasional Lore Lindu?\n\nSilakan tanyakan apa saja, saya siap membantu!', 
        isUser: false,
        isSystem: false,
        timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
    });
});

onBeforeUnmount(() => {
    if (pollingInterval) clearInterval(pollingInterval);
    if (typingTimeout) clearTimeout(typingTimeout);
    if (shortLandscapeMq) shortLandscapeMq.removeEventListener('change', () => {});
    stopVoiceToText();
    stopLiveVoiceSession();
    leaveChannel();
});

// Watch for mode changes
watch(chatMode, (newMode) => {
    if (newMode === 'admin') {
        if (isLiveVoiceMode.value) stopLiveVoiceSession();
        if (!conversationId.value && isAuthenticated.value) {
            startAdminConversation();
        }
    }
    unreadAdminMessages.value = 0;
});

// Watch for visibility
watch(isOpen, (open) => {
    if (open) {
        if (!statusChecked.value) {
            statusChecked.value = true;
            checkAdminStatus();
            checkAuthStatus();
        }
        if (chatMode.value === 'admin') {
            startPolling();
        }
    } else {
        stopPolling();
        if (isRecordingVoice.value) stopVoiceToText();
        if (isLiveVoiceMode.value) stopLiveVoiceSession();
    }
});

const toggleChat = () => {
    tooltipVisible.value = false;
    isOpen.value = !isOpen.value;
    emit('toggle', isOpen.value);
};

const closeChat = () => {
    isOpen.value = false;
    if (isRecordingVoice.value) stopVoiceToText();
    if (isLiveVoiceMode.value) stopLiveVoiceSession();
    emit('toggle', false);
};

const scrollToBottom = () => {
    nextTick(() => {
        const container = document.getElementById('vue-chat-messages');
        if (container) container.scrollTop = container.scrollHeight;
    });
};

// =====================
// AI CHAT METHODS
// =====================

const sendAiMessage = async (text = null) => {
    const prompt = text || newMessage.value;
    if (!prompt.trim() || aiLoading.value) return;
    
    const userMsg = { 
        text: prompt, 
        isUser: true,
        timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
    };
    aiMessages.value.push(userMsg);
    newMessage.value = '';
    aiLoading.value = true;
    scrollToBottom();
    
    try {
        const historyData = aiMessages.value.slice(-6).map(m => ({
            text: m.text,
            isUser: m.isUser
        }));

        const response = await fetch('/chat', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ 
                message: prompt,
                history: historyData
            })
        });
        const data = await response.json();
        aiMessages.value.push({ 
            text: cleanMessageText(data.reply || 'Halo! Ada yang bisa saya bantu tentang Lore Lindu?'), 
            isUser: false,
            cards: Array.isArray(data.cards) ? data.cards : [],
            timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
        });
    } catch (error) {
        aiMessages.value.push({ 
            text: 'Maaf, terjadi gangguan koneksi sementara. Silakan tanyakan kembali ya!', 
            isUser: false,
            timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
        });
    } finally {
        aiLoading.value = false;
        scrollToBottom();
    }
};

// ==========================================
// VOICE TO TEXT & AUDIO SPECTRUM EQUALIZER
// ==========================================

const startVoiceToText = async () => {
    if (isRecordingVoice.value) {
        stopVoiceToText();
        return;
    }

    const SpeechClass = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SpeechClass) {
        alert('Browser Anda belum mendukung fitur Speech to Text.');
        return;
    }

    isRecordingVoice.value = true;
    recordingTranscript.value = '';

    // 1. Attempt getUserMedia for live AudioContext analyser
    try {
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            audioStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            audioContext = new AudioCtx();
            audioAnalyser = audioContext.createAnalyser();
            audioAnalyser.fftSize = 64;
            audioAnalyser.smoothingTimeConstant = 0.75;
            audioSourceNode = audioContext.createMediaStreamSource(audioStream);
            audioSourceNode.connect(audioAnalyser);
        }
    } catch (e) {
        audioStream = null;
        audioAnalyser = null;
    }

    // Start wave spectrum animation (handles real analyzer or organic wave)
    renderSpectrumAnimation();

    // 2. Initialize Speech Recognition
    try {
        speechRecognition = new SpeechClass();
        speechRecognition.lang = 'id-ID';
        speechRecognition.continuous = true;
        speechRecognition.interimResults = true;
        speechRecognition.maxAlternatives = 1;

        speechRecognition.onresult = (event) => {
            let transcript = '';
            for (let i = 0; i < event.results.length; ++i) {
                transcript += event.results[i][0].transcript;
            }
            recordingTranscript.value = transcript.trimStart();
            newMessage.value = recordingTranscript.value;
        };

        speechRecognition.onerror = (event) => {
            if (event.error === 'not-allowed') {
                alert('Izin mikrofon belum aktif. Silakan aktifkan izin mikrofon pada address bar browser.');
                stopVoiceToText();
            } else if (event.error !== 'no-speech') {
                stopVoiceToText();
            }
        };

        speechRecognition.onend = () => {
            if (isRecordingVoice.value) stopVoiceToText();
        };
        speechRecognition.start();

    } catch (err) {
        console.error('Error starting speech recognition:', err);
        stopVoiceToText();
    }
};

const renderSpectrumAnimation = () => {
    if (!isRecordingVoice.value) return;

    if (audioAnalyser) {
        const bufferLength = audioAnalyser.frequencyBinCount;
        const dataArray = new Uint8Array(bufferLength);
        audioAnalyser.getByteFrequencyData(dataArray);

        const bars = [];
        const step = Math.floor(bufferLength / 32) || 1;
        for (let i = 0; i < 32; i++) {
            const val = dataArray[i * step] || 0;
            const distanceFromCenter = Math.abs(i - 15.5) / 15.5;
            const envelope = 1 - (distanceFromCenter * 0.28);
            const height = Math.max(12, Math.min(92, Math.round((val / 255) * 100 * envelope)));
            bars.push(height);
        }
        spectrumBars.value = bars;
    } else {
        // Organic dynamic spring waveform simulation
        const now = Date.now() / 120;
        const bars = [];
        for (let i = 0; i < 32; i++) {
            const distanceFromCenter = Math.abs(i - 15.5) / 15.5;
            const envelope = 1 - (distanceFromCenter * 0.42);
            const wave = (Math.sin(now + i * 0.42) * 24 + Math.cos(now * 0.72 + i * 0.24) * 13 + 46) * envelope;
            bars.push(Math.max(12, Math.min(82, Math.round(wave))));
        }
        spectrumBars.value = bars;
    }

    spectrumAnimationId = requestAnimationFrame(renderSpectrumAnimation);
};

const stopVoiceToText = () => {
    isRecordingVoice.value = false;

    if (spectrumAnimationId) {
        cancelAnimationFrame(spectrumAnimationId);
        spectrumAnimationId = null;
    }

    if (speechRecognition) {
        try { speechRecognition.stop(); } catch (e) {}
        speechRecognition = null;
    }

    if (audioStream) {
        audioStream.getTracks().forEach(t => t.stop());
        audioStream = null;
    }

    if (audioContext) {
        try { audioContext.close(); } catch (e) {}
        audioContext = null;
    }
};

// ==========================================
// GEMINI LIVE VOICE AGENT MODE (VOICE AGENT)
// ==========================================

const startLiveVoiceSession = async () => {
    chatMode.value = 'ai';
    isLiveVoiceMode.value = true;
    liveAgentState.value = 'idle';
    liveTranscriptUser.value = '';
    liveTranscriptAi.value = 'Halo! Senang banget bisa ngobrol langsung sama kamu. Ada yang mau kamu tanyakan tentang Lore Lindu?';
    liveHistory.value = [];

    if ('speechSynthesis' in window) {
        liveSpeechSynthesis = window.speechSynthesis;
    }

    await speakLiveResponse(liveTranscriptAi.value);
};

const stopLiveVoiceSession = () => {
    isLiveVoiceMode.value = false;
    liveAgentState.value = 'idle';
    
    if (liveSpeechSynthesis) {
        liveSpeechSynthesis.cancel();
    }

    if (liveRecognition) {
        try { liveRecognition.stop(); } catch (e) {}
        liveRecognition = null;
    }

    if (liveAudioStream) {
        liveAudioStream.getTracks().forEach(t => t.stop());
        liveAudioStream = null;
    }

    if (liveAudioContext) {
        try { liveAudioContext.close(); } catch (e) {}
        liveAudioContext = null;
    }

    if (liveAnimId) {
        cancelAnimationFrame(liveAnimId);
        liveAnimId = null;
    }

    if (silenceTimer) clearTimeout(silenceTimer);
};

const startListeningLive = async () => {
    if (!isLiveVoiceMode.value || liveMuted.value) return;

    const SpeechClass = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SpeechClass) return;

    // Try live audio analyzer or procedural fallback
    try {
        if (!liveAudioStream && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            liveAudioStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            liveAudioContext = new AudioCtx();
            liveAnalyser = liveAudioContext.createAnalyser();
            liveAnalyser.fftSize = 64;
            liveAnalyser.smoothingTimeConstant = 0.7;
            const src = liveAudioContext.createMediaStreamSource(liveAudioStream);
            src.connect(liveAnalyser);
        }
    } catch (err) {
        liveAudioStream = null;
        liveAnalyser = null;
    }

    if (!liveAnimId) {
        renderLiveSpectrum();
    }

    liveAgentState.value = 'listening';
    liveTranscriptUser.value = '';

    if (liveRecognition) {
        try { liveRecognition.stop(); } catch (e) {}
    }

    try {
        liveRecognition = new SpeechClass();
        liveRecognition.lang = 'id-ID';
        liveRecognition.continuous = true;
        liveRecognition.interimResults = true;

        liveRecognition.onresult = (event) => {
            let transcript = '';
            for (let i = event.resultIndex; i < event.results.length; ++i) {
                transcript += event.results[i][0].transcript;
            }
            liveTranscriptUser.value = transcript;

            clearTimeout(silenceTimer);
            if (transcript.trim()) {
                silenceTimer = setTimeout(() => {
                    handleLiveUserFinishedSpeaking(transcript.trim());
                }, 1600);
            }
        };

        liveRecognition.onerror = (e) => {
            console.warn('Live speech error:', e.error);
        };

        liveRecognition.start();

    } catch (err) {
        console.error('Error starting live speech:', err);
    }
};

const renderLiveSpectrum = () => {
    if (!isLiveVoiceMode.value) return;

    if (liveAnalyser) {
        const bufferLength = liveAnalyser.frequencyBinCount;
        const dataArray = new Uint8Array(bufferLength);
        liveAnalyser.getByteFrequencyData(dataArray);

        const bars = [];
        const step = Math.floor(bufferLength / 28) || 1;
        for (let i = 0; i < 28; i++) {
            let val = dataArray[i * step] || 0;
            if (liveAgentState.value === 'speaking') {
                val = Math.max(val, Math.floor(Math.random() * 190 + 50));
            }
            const height = Math.max(14, Math.min(100, Math.round((val / 255) * 100)));
            bars.push(height);
        }
        liveSpectrumBars.value = bars;
    } else {
        const now = Date.now() / 110;
        const bars = [];
        for (let i = 0; i < 28; i++) {
            let wave = Math.sin(now + i * 0.35) * 35 + Math.cos(now * 0.8 + i * 0.25) * 20 + 45;
            if (liveAgentState.value === 'speaking') {
                wave = Math.max(wave, Math.floor(Math.random() * 75 + 25));
            }
            bars.push(Math.max(15, Math.min(95, Math.round(wave))));
        }
        liveSpectrumBars.value = bars;
    }

    liveAnimId = requestAnimationFrame(renderLiveSpectrum);
};

const handleLiveUserFinishedSpeaking = async (userText) => {
    if (!userText || liveAgentState.value === 'thinking' || liveAgentState.value === 'speaking') return;

    if (liveRecognition) {
        try { liveRecognition.stop(); } catch (e) {}
    }
    clearTimeout(silenceTimer);

    liveAgentState.value = 'thinking';
    liveHistory.value.push({ text: userText, isUser: true });

    try {
        const response = await fetch('/chat/live', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
                message: userText,
                history: liveHistory.value.slice(-6)
            })
        });

        const data = await response.json();
        const replyText = cleanMessageText(data.reply || 'Ada yang mau ditanyakan lagi seputar Lore Lindu?');
        
        liveTranscriptAi.value = replyText;
        liveHistory.value.push({ text: replyText, isUser: false });

        aiMessages.value.push({
            text: `🗣️ ${userText}`,
            isUser: true,
            timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
        });
        aiMessages.value.push({
            text: `🎙️ ${replyText}`,
            isUser: false,
            timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
        });

        await speakLiveResponse(replyText);

    } catch (err) {
        liveTranscriptAi.value = 'Maaf, suaramu tadi agak terputus. Boleh diulang lagi ya?';
        await speakLiveResponse(liveTranscriptAi.value);
    }
};

const speakLiveResponse = (text) => {
    return new Promise((resolve) => {
        if (!liveSpeechSynthesis || !('speechSynthesis' in window)) {
            liveAgentState.value = 'listening';
            startListeningLive();
            resolve();
            return;
        }

        liveSpeechSynthesis.cancel();
        liveAgentState.value = 'speaking';

        const naturalText = prepareTextForNaturalSpeech(text);
        const utterance = new SpeechSynthesisUtterance(naturalText);
        utterance.lang = 'id-ID';
        utterance.rate = 1.0; // Natural casual conversational cadence
        utterance.pitch = 1.02; // Warm, friendly intonation

        // Pick best natural Indonesian voice available
        const voices = liveSpeechSynthesis.getVoices();
        const naturalIdVoice = voices.find(v => 
            (v.lang.includes('id') || v.lang.includes('ID')) && 
            (v.name.toLowerCase().includes('natural') || v.name.toLowerCase().includes('google') || v.name.toLowerCase().includes('gadis') || v.name.toLowerCase().includes('damayanti') || v.name.toLowerCase().includes('indonesia'))
        ) || voices.find(v => v.lang.includes('id') || v.lang.includes('ID'));

        if (naturalIdVoice) utterance.voice = naturalIdVoice;

        utterance.onend = () => {
            if (isLiveVoiceMode.value && !liveMuted.value) {
                liveAgentState.value = 'listening';
                startListeningLive();
            } else {
                liveAgentState.value = 'idle';
            }
            resolve();
        };

        utterance.onerror = () => {
            if (isLiveVoiceMode.value) {
                liveAgentState.value = 'listening';
                startListeningLive();
            }
            resolve();
        };

        liveCurrentUtterance = utterance;
        liveSpeechSynthesis.speak(utterance);
    });
};

const interruptLiveAi = () => {
    if (liveSpeechSynthesis) {
        liveSpeechSynthesis.cancel();
    }
    liveAgentState.value = 'listening';
    startListeningLive();
};

const toggleLiveMute = () => {
    liveMuted.value = !liveMuted.value;
    if (liveMuted.value) {
        if (liveSpeechSynthesis) liveSpeechSynthesis.cancel();
        if (liveRecognition) {
            try { liveRecognition.stop(); } catch (e) {}
        }
        liveAgentState.value = 'idle';
    } else {
        startListeningLive();
    }
};

// =====================
// ADMIN CHAT METHODS
// =====================

const checkAuthStatus = async () => {
    try {
        const response = await fetch('/api/live-chat/check-auth', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        isAuthenticated.value = data.authenticated;
        currentUser.value = data.user;
    } catch (error) {
        isAuthenticated.value = false;
        currentUser.value = null;
    }
};

const checkAdminStatus = async () => {
    try {
        const response = await fetch('/api/live-chat/admin-status', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'include'
        });
        const data = await response.json();
        adminOnline.value = data.online;
    } catch (error) {
        adminOnline.value = false;
    }
};

const goToLogin = () => {
    window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname);
};

const startAdminConversation = async () => {
    if (!isAuthenticated.value) return;
    if (conversationId.value) {
        await loadConversation();
        return;
    }
    
    adminLoading.value = true;
    try {
        const response = await fetch('/api/live-chat/start', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            credentials: 'include',
            body: JSON.stringify({})
        });
        
        if (response.status === 401) {
            isAuthenticated.value = false;
            currentUser.value = null;
            return;
        }
        
        const data = await response.json();
        if (data.success) {
            conversationId.value = data.conversation.id;
            conversationStatus.value = data.conversation.status;
            adminMessages.value = data.messages.map(msg => ({
                text: msg.message,
                isUser: msg.sender_type === 'user',
                isSystem: msg.sender_type === 'system',
                isAdmin: msg.sender_type === 'admin',
                isRead: msg.is_read,
                timestamp: msg.formatted_time,
            }));
            subscribeToChannel(data.conversation.id);
            startPolling();
        }
    } catch (error) {
        console.error('Error starting conversation:', error);
    } finally {
        adminLoading.value = false;
        scrollToBottom();
    }
};

const loadConversation = async () => {
    if (!conversationId.value) return;
    try {
        const response = await fetch(`/api/live-chat/conversation/${conversationId.value}`);
        const data = await response.json();
        if (data.success) {
            conversationStatus.value = data.conversation.status;
            adminMessages.value = data.messages.map(msg => ({
                text: msg.message,
                isUser: msg.sender_type === 'user',
                isSystem: msg.sender_type === 'system',
                isAdmin: msg.sender_type === 'admin',
                isRead: msg.is_read,
                timestamp: msg.formatted_time,
            }));
        }
    } catch (error) {}
    scrollToBottom();
};

const sendAdminMessage = async () => {
    if (!newMessage.value.trim() || adminLoading.value || !conversationId.value) return;
    const messageText = newMessage.value;
    newMessage.value = '';
    
    adminMessages.value.push({
        text: messageText,
        isUser: true,
        isRead: false,
        timestamp: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
    });
    scrollToBottom();
    
    try {
        await fetch('/api/live-chat/message', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
                conversation_id: conversationId.value,
                message: messageText,
            })
        });
    } catch (error) {}
};

const sendTypingIndicator = async () => {
    if (!conversationId.value) return;
    clearTimeout(typingTimeout);
    try {
        await fetch('/api/live-chat/typing', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ conversation_id: conversationId.value, is_typing: true })
        });
    } catch (error) {}
};

const startPolling = () => {
    if (pollingInterval) return;
    pollingInterval = setInterval(() => {
        if (conversationId.value && isOpen.value && chatMode.value === 'admin') {
            loadConversation();
        }
    }, 3000);
};

const stopPolling = () => {
    if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }
};

const subscribeToChannel = async (convId) => {
    try {
        const echo = await getEcho();
        if (!echo) return;
        leaveChannel();
        echoChannel = echo.private(`chat.conversation.${convId}`)
            .listen('.message.new', (data) => {
                if (data.sender_type === 'admin' || data.sender_type === 'system') {
                    const exists = adminMessages.value.some(m => m.id === data.id);
                    if (!exists) {
                        adminMessages.value.push({
                            id: data.id,
                            text: data.message,
                            isUser: false,
                            isSystem: data.sender_type === 'system',
                            isAdmin: data.sender_type === 'admin',
                            isRead: data.is_read,
                            timestamp: data.formatted_time,
                        });
                        scrollToBottom();
                        if (!isOpen.value || chatMode.value !== 'admin') {
                            unreadAdminMessages.value++;
                        }
                    }
                }
            })
            .listen('.typing', (data) => {
                if (data.typer_type === 'admin') {
                    adminTyping.value = data.is_typing;
                    if (data.is_typing) scrollToBottom();
                }
            });
    } catch (e) {}
};

const leaveChannel = () => {
    if (echoChannel && window.Echo) {
        window.Echo.leave(`chat.conversation.${conversationId.value}`);
        echoChannel = null;
    }
};

const sendMessage = async (text = null) => {
    if (chatMode.value === 'ai') {
        const messageText = text ?? newMessage.value;
        if (isRecordingVoice.value) stopVoiceToText();
        await sendAiMessage(messageText);
    } else {
        await sendAdminMessage();
    }
};

const sendQuickAction = (action) => {
    sendAiMessage(action.text);
};

const switchMode = (mode) => {
    chatMode.value = mode;
    if (mode === 'admin') stopLiveVoiceSession();
    scrollToBottom();
};
</script>

<template>
    <div v-if="visible" :class="isShortLandscape && isOpen ? 'contents' : 'fixed right-3 sm:right-4 lg:right-5 bottom-3 sm:bottom-4 lg:bottom-5 z-[9990] flex flex-col items-end gap-3 sm:gap-4 font-sans'">
        
        <!-- Main Chat Window -->
        <Transition
            enter-active-class="transition-all duration-400 ease-[cubic-bezier(0.16,1,0.3,1)]"
            enter-from-class="opacity-0 translate-y-8 scale-90"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition-all duration-300 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 translate-y-8 scale-90"
        >
            <div v-if="isOpen" :class="['chat-window relative rounded-3xl overflow-hidden flex flex-col bg-white/95 dark:bg-[#0b111b]/97 backdrop-blur-2xl shadow-2xl border border-emerald-500/25 dark:border-slate-600/20',
                isShortLandscape
                    ? 'fixed inset-0 z-[9990] w-screen h-[100dvh] max-w-none max-h-none rounded-none border-0'
                    : 'w-[calc(100vw-1.5rem)] max-w-[330px] sm:w-[calc(100vw-2rem)] sm:max-w-[380px] lg:max-w-[420px] max-h-[calc(100dvh-6.5rem)] h-[min(540px,calc(100dvh-6.5rem))] sm:max-h-[calc(100dvh-7rem)] sm:h-[min(580px,calc(100dvh-7rem))] lg:h-[min(620px,calc(100dvh-7.5rem))] lg:max-h-[calc(100dvh-7.5rem)]']">
                
                <!-- Background Glowing Gradients -->
                <div class="absolute inset-0 bg-gradient-to-br from-emerald-50/80 via-white/80 to-teal-50/80 pointer-events-none dark:from-[#0b111b] dark:via-[#111a27] dark:to-[#0b111b] dark:opacity-100"></div>
                <div class="absolute top-0 right-0 w-48 h-48 bg-gradient-to-br from-emerald-400/25 to-teal-400/15 dark:from-emerald-500/10 dark:to-teal-500/5 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2 pointer-events-none [clip-path:inset(-10%_-10%_0_0)]"></div>
                <div class="absolute bottom-20 left-0 w-40 h-40 bg-gradient-to-br from-cyan-400/20 to-emerald-400/15 dark:from-cyan-500/8 dark:to-emerald-500/5 rounded-full blur-2xl -translate-x-1/2 pointer-events-none [clip-path:inset(0_0_-10%_-10%)]"></div>
                
                <!-- Header -->
                <div class="relative z-10 px-3 sm:px-4 py-3 flex items-center justify-between gap-2 border-b border-gray-100/80 bg-white/60 backdrop-blur-md dark:border-slate-600/15 dark:bg-[#151f2c]/90">
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <!-- Animated Avatar -->
                        <div class="relative flex-shrink-0">
                            <div :class="['w-9 h-9 sm:w-10 sm:h-10 rounded-2xl flex items-center justify-center shadow-lg transition-all duration-300', 
                                isLiveVoiceMode
                                    ? 'bg-gradient-to-br from-amber-400 to-slate-700 shadow-amber-500/25 ring-2 ring-amber-400/30'
                                    : chatMode === 'ai' 
                                        ? 'bg-gradient-to-br from-emerald-500 to-teal-600 shadow-emerald-500/25 ring-2 ring-emerald-400/30' 
                                        : 'bg-gradient-to-br from-violet-500 to-purple-600 shadow-violet-500/25 ring-2 ring-violet-400/30']">
                                <Radio v-if="isLiveVoiceMode" class="w-5 h-5 text-white animate-spin" style="animation-duration: 5s;" />
                                <Bot v-else-if="chatMode === 'ai'" class="w-5 h-5 text-white" />
                                <Headphones v-else class="w-5 h-5 text-white" />
                            </div>
                            <span :class="['absolute -top-0.5 -right-0.5 w-3 h-3 rounded-full border-2 border-white',
                                isLiveVoiceMode ? 'bg-amber-400 animate-ping' : (chatMode === 'ai' || adminOnline ? 'bg-emerald-500 animate-pulse' : 'bg-gray-400')]"></span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <h3 class="font-bold text-gray-900 dark:text-white text-sm tracking-tight truncate">
                                    {{ chatMode === 'ai' ? 'TNLL Assistant' : 'Live Chat Admin' }}
                                </h3>
                                <span v-if="false" class="flex-shrink-0 px-2 py-0.5 text-[9px] font-extrabold bg-gradient-to-r from-emerald-500 to-cyan-500 text-white rounded-full uppercase tracking-wider shadow-sm animate-pulse">Live</span>
                            </div>
                            <p v-if="!isLiveVoiceMode" class="text-[11px] font-medium flex items-center gap-1 text-emerald-600 dark:text-emerald-400 min-w-0">
                                <span class="w-1.5 h-1.5 flex-shrink-0 rounded-full bg-emerald-500 animate-ping"></span>
                                <span class="truncate">{{ isLiveVoiceMode ? 'Bicara Langsung Suara' : (chatMode === 'ai' ? 'Sahabat Wisata • 24/7' : (adminOnline ? 'Admin Online' : 'Offline')) }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 sm:gap-1.5 flex-shrink-0">
                        <!-- Switch to Gemini Live Mode Button -->
                        <button 
                            v-if="chatMode === 'ai' && !isLiveVoiceMode"
                            @click="startLiveVoiceSession"
                            class="group px-3 py-1.5 bg-gradient-to-r from-emerald-500/15 via-teal-500/15 to-cyan-500/15 hover:from-emerald-500 hover:to-teal-600 border border-emerald-500/30 hover:border-transparent text-emerald-800 dark:text-emerald-300 hover:text-white rounded-xl text-xs font-bold flex items-center gap-1.5 transition-all duration-300 shadow-sm hover:shadow-emerald-500/25 active:scale-95"
                            title="Ngobrol Suara Langsung dengan Teman Live TNLL"
                        >
                            <PhoneCall class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 group-hover:text-white transition-colors animate-pulse" />
                            <span class="hidden min-[420px]:inline text-[11px]">Bicara Langsung</span>
                        </button>

                        <button 
                            v-if="false"
                            @click="stopLiveVoiceSession"
                            class="px-2.5 sm:px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl text-xs font-semibold transition-all duration-200 flex items-center gap-1"
                        >
                            <span class="hidden min-[420px]:inline">Teks Chat</span>
                        </button>

                        <button 
                            @click="closeChat" 
                            class="w-11 h-11 rounded-xl bg-gray-100/80 hover:bg-red-50 dark:bg-slate-700/50 dark:hover:bg-red-500/15 text-gray-400 hover:text-red-500 dark:text-slate-400 dark:hover:text-red-400 flex items-center justify-center transition-all duration-300 hover:rotate-90 flex-shrink-0"
                            aria-label="Tutup chat"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>
                </div>
                
                <!-- Mode Navigation Tabs (Hidden in Live Voice Mode) -->
                <div v-if="!isLiveVoiceMode" class="relative z-10 flex border-b border-gray-100/80 dark:border-slate-600/15 bg-white/50 dark:bg-[#111a27]/80">
                    <button 
                        @click="switchMode('ai')"
                        :class="['flex-1 py-2.5 px-4 text-xs font-bold transition-all relative flex items-center justify-center gap-1.5',
                            chatMode === 'ai' ? 'text-emerald-700 dark:text-emerald-400 bg-white/90 dark:bg-white/5 shadow-sm' : 'text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-200 hover:bg-white/40 dark:hover:bg-white/5']"
                    >
                        <Bot class="w-3.5 h-3.5" />
                        <span>TNLL Assistant</span>
                        <span v-if="chatMode === 'ai'" class="absolute bottom-0 left-2 right-2 h-0.5 bg-gradient-to-r from-emerald-500 to-teal-600 rounded-full"></span>
                    </button>
                    <button 
                        @click="switchMode('admin')"
                        :class="['flex-1 py-2.5 px-4 text-xs font-bold transition-all relative flex items-center justify-center gap-1.5',
                            chatMode === 'admin' ? 'text-violet-700 dark:text-violet-400 bg-white/90 dark:bg-white/5 shadow-sm' : 'text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-200 hover:bg-white/40 dark:hover:bg-white/5']"
                    >
                        <Headphones class="w-3.5 h-3.5" />
                        <span>Live Admin</span>
                        <span v-if="unreadAdminMessages > 0 && chatMode !== 'admin'" 
                              class="ml-1 px-1.5 py-0.5 bg-red-500 text-white text-[9px] font-bold rounded-full">
                            {{ unreadAdminMessages }}
                        </span>
                        <span v-if="chatMode === 'admin'" class="absolute bottom-0 left-2 right-2 h-0.5 bg-gradient-to-r from-violet-500 to-purple-600 rounded-full"></span>
                    </button>
                </div>

                <!-- ========================================== -->
                <!-- GEMINI LIVE VOICE AGENT INTERFACE OVERLAY  -->
                <!-- ========================================== -->
                <div v-if="isLiveVoiceMode" class="relative z-10 flex flex-1 flex-col items-center justify-center overflow-hidden bg-gradient-to-b from-[#0a1628] via-[#0d1a2d] to-[#0a1628] text-white">
                    <!-- Subtle ambient glow -->
                    <div :class="['absolute w-64 h-64 rounded-full blur-[80px] transition-all duration-1000 pointer-events-none',
                        liveAgentState === 'listening' ? 'bg-emerald-500/20 scale-110' :
                        liveAgentState === 'thinking' ? 'bg-teal-500/15 scale-100 animate-pulse' :
                        liveAgentState === 'speaking' ? 'bg-cyan-500/20 scale-125' : 'bg-emerald-500/8 scale-90']"></div>

                    <!-- Modern circular visualizer -->
                    <div class="live-modern-visualizer" role="status" :aria-label="`TNLL Assistant ${liveAgentState}`">
                        <!-- Outer rotating ring -->
                        <div :class="['live-outer-ring', `is-${liveAgentState}`]"></div>
                        <!-- Inner rotating ring (reverse) -->
                        <div :class="['live-inner-ring', `is-${liveAgentState}`]"></div>
                        <!-- Spectrum bars arranged in circle -->
                        <span
                            v-for="(barHeight, idx) in liveSpectrumBars"
                            :key="idx"
                            class="live-modern-bar"
                            :style="{
                                '--i': idx,
                                '--h': `${Math.max(6, Math.round(barHeight / 4))}px`,
                                opacity: 0.4 + (barHeight / 180),
                            }"
                        />
                        <!-- Core orb with glassmorphism -->
                        <div :class="['live-modern-core', `is-${liveAgentState}`]">
                            <Mic v-if="liveAgentState === 'listening'" class="w-7 h-7 sm:w-8 sm:h-8 text-white drop-shadow-lg" />
                            <Bot v-else-if="liveAgentState === 'thinking'" class="w-7 h-7 sm:w-8 sm:h-8 text-white/90 animate-pulse" />
                            <AudioWaveform v-else-if="liveAgentState === 'speaking'" class="w-7 h-7 sm:w-8 sm:h-8 text-white drop-shadow-lg" />
                            <Mic v-else class="w-7 h-7 sm:w-8 sm:h-8 text-white/60" />
                        </div>
                    </div>

                    <!-- Status text -->
                    <p class="mt-5 text-xs sm:text-sm font-semibold tracking-wide text-center">
                        <span v-if="liveAgentState === 'listening'" class="text-emerald-300">Mendengarkan...</span>
                        <span v-else-if="liveAgentState === 'thinking'" class="text-teal-300 animate-pulse">Memikirkan jawaban...</span>
                        <span v-else-if="liveAgentState === 'speaking'" class="text-cyan-300">Berbicara...</span>
                        <span v-else class="text-slate-400">Siap mendengarkan</span>
                    </p>
                    <p class="mt-1 text-[10px] text-slate-500">TNLL Live Voice Assistant</p>
                    
                    <!-- Top Live State Badge -->
                    <div class="hidden flex-shrink-0 items-center justify-between bg-white/10 backdrop-blur-md rounded-2xl p-2.5 sm:p-3 border border-white/15 shadow-lg gap-2">
                        <div class="flex items-center gap-2.5">
                            <span :class="['w-3 h-3 rounded-full shadow-lg', 
                                liveAgentState === 'listening' ? 'bg-emerald-400 shadow-emerald-400/80 animate-ping' : 
                                liveAgentState === 'thinking' ? 'bg-amber-400 shadow-amber-400/80 animate-pulse' : 
                                liveAgentState === 'speaking' ? 'bg-cyan-400 shadow-cyan-400/80 animate-bounce' : 'bg-gray-400']"></span>
                            <div>
                                <h4 class="text-xs font-bold text-white tracking-wide">
                                    {{ liveAgentState === 'listening' ? 'Lagi mendengarkan kamu...' : 
                                       liveAgentState === 'thinking' ? 'Lagi memikirkan jawaban...' : 
                                       liveAgentState === 'speaking' ? 'Lagi bercerita sama kamu...' : 'Siap Ngobrol Kapan Saja' }}
                                </h4>
                                <p class="text-[10px] text-emerald-300/80">Suara lisan alami seperti teman</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button 
                                v-if="liveAgentState === 'speaking'"
                                @click="interruptLiveAi"
                                class="px-2.5 py-1 bg-red-500/20 hover:bg-red-500/30 text-red-300 border border-red-500/30 rounded-xl text-[11px] font-bold flex items-center gap-1 transition-all"
                            >
                                <Square class="w-3 h-3" />
                                Stop
                            </button>
                            <button 
                                @click="toggleLiveMute"
                                :class="['p-2 rounded-xl transition-all border', liveMuted ? 'bg-red-500/20 text-red-400 border-red-500/30' : 'bg-white/10 text-gray-200 border-white/15 hover:bg-white/20']"
                                :title="liveMuted ? 'Unmute Mikrofon' : 'Mute Mikrofon'"
                            >
                                <MicOff v-if="liveMuted" class="w-4 h-4" />
                                <Mic v-else class="w-4 h-4 text-emerald-400" />
                            </button>
                        </div>
                    </div>

                    <!-- Holographic 3D Glowing AI Orb & Equalizer Spectrum -->
                    <div class="hidden flex-1 min-h-0 flex-col items-center justify-center my-2 relative">
                        <!-- Multi-Stage Aurora Glow Halo -->
                        <div :class="['absolute w-44 h-44 rounded-full transition-all duration-700 blur-3xl',
                            liveAgentState === 'listening' ? 'bg-emerald-500/40 scale-125 animate-pulse' :
                            liveAgentState === 'thinking' ? 'bg-amber-500/35 scale-110 animate-spin' :
                            liveAgentState === 'speaking' ? 'bg-cyan-500/45 scale-130 animate-pulse' : 'bg-teal-500/20 scale-95']"></div>
                        
                        <!-- Rotating Concentric Orbit Ring -->
                        <div class="absolute w-36 h-36 rounded-full border border-emerald-400/20 animate-spin opacity-60" style="animation-duration: 12s;"></div>
                        <div class="absolute w-40 h-40 rounded-full border border-dashed border-teal-400/20 animate-spin opacity-40" style="animation-duration: 20s; animation-direction: reverse;"></div>

                        <!-- Core Sphere -->
                        <div :class="['relative z-10 w-20 h-20 sm:w-28 sm:h-28 rounded-full flex items-center justify-center shadow-2xl transition-all duration-500',
                            liveAgentState === 'listening' ? 'bg-gradient-to-tr from-emerald-500 via-teal-400 to-cyan-400 shadow-emerald-400/60 scale-105 ring-4 ring-emerald-400/30' :
                            liveAgentState === 'thinking' ? 'bg-gradient-to-tr from-amber-500 via-orange-400 to-pink-500 shadow-amber-400/50 animate-pulse ring-4 ring-amber-400/30' :
                            liveAgentState === 'speaking' ? 'bg-gradient-to-tr from-cyan-400 via-teal-400 to-emerald-300 shadow-cyan-400/60 scale-110 ring-4 ring-cyan-400/30' : 'bg-gradient-to-tr from-gray-700 to-teal-800 shadow-teal-500/20']">
                            
                            <AudioWaveform v-if="liveAgentState === 'speaking'" class="w-10 h-10 text-white animate-bounce" />
                            <Mic v-else-if="liveAgentState === 'listening'" class="w-10 h-10 text-white animate-pulse" />
                            <Bot v-else class="w-10 h-10 text-white" />
                        </div>

                        <!-- 28-Band Fluid Dynamic Audio Visualizer Bar -->
                        <div class="w-full max-w-[320px] h-12 flex items-center justify-center gap-1 mt-5 px-2 bg-black/30 backdrop-blur-md rounded-2xl border border-white/10">
                            <div 
                                v-for="(barHeight, idx) in liveSpectrumBars" 
                                :key="idx"
                                :style="{ height: `${barHeight}%` }"
                                :class="['w-1 sm:w-1.5 rounded-full transition-all duration-75',
                                    liveAgentState === 'speaking' 
                                        ? 'bg-gradient-to-t from-cyan-500 via-teal-300 to-emerald-200 shadow-sm shadow-cyan-400/60' 
                                        : (liveAgentState === 'listening' 
                                            ? 'bg-gradient-to-t from-emerald-500 via-teal-400 to-cyan-300 shadow-sm shadow-emerald-400/60' 
                                            : 'bg-white/20')]"
                            ></div>
                        </div>
                    </div>

                    <!-- Live Transcript Bubble Dialog Stream -->
                    <div class="hidden flex-shrink-0 bg-white/10 backdrop-blur-xl rounded-2xl p-3 sm:p-4 shadow-xl border border-white/15 space-y-2 max-h-[140px] overflow-y-auto overscroll-contain scrollbar-thin">
                        <div v-if="liveTranscriptUser" class="text-xs text-emerald-200 bg-emerald-900/40 p-2.5 rounded-xl flex items-start gap-2 border border-emerald-500/20">
                            <User class="w-3.5 h-3.5 text-emerald-400 flex-shrink-0 mt-0.5" />
                            <span class="font-medium italic leading-relaxed">"{{ liveTranscriptUser }}"</span>
                        </div>
                        <div v-if="liveTranscriptAi" class="text-xs text-gray-100 bg-teal-900/30 p-2.5 rounded-xl flex items-start gap-2 border border-teal-500/20">
                            <Bot class="w-3.5 h-3.5 text-teal-400 flex-shrink-0 mt-0.5" />
                            <span class="font-normal leading-relaxed">{{ cleanMessageText(liveTranscriptAi) }}</span>
                        </div>
                    </div>

                    <!-- Bottom Live Control Buttons -->
                    <div class="hidden flex-shrink-0 pt-3 flex-wrap items-center justify-center gap-3">
                        <button 
                            @click="liveAgentState === 'listening' ? handleLiveUserFinishedSpeaking(liveTranscriptUser) : startListeningLive()"
                            :disabled="liveMuted"
                            :class="['px-6 py-3 rounded-2xl font-bold text-xs text-white shadow-xl transition-all duration-300 hover:scale-105 active:scale-95 flex items-center gap-2',
                                liveAgentState === 'listening' 
                                    ? 'bg-gradient-to-r from-amber-500 to-orange-500 shadow-amber-500/35 ring-2 ring-amber-400/30' 
                                    : 'bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500 shadow-emerald-500/35 ring-2 ring-emerald-400/30']"
                        >
                            <Send v-if="liveAgentState === 'listening'" class="w-4 h-4" />
                            <Mic v-else class="w-4 h-4" />
                            <span>{{ liveAgentState === 'listening' ? 'Selesai Bicara & Kirim' : 'Mulai Bicara' }}</span>
                        </button>

                        <button 
                            @click="stopLiveVoiceSession"
                            class="px-4 py-3 bg-white/10 hover:bg-white/20 text-gray-200 font-semibold rounded-2xl text-xs transition-all border border-white/10"
                        >
                            Chat Teks
                        </button>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- STANDARD TEXT & MESSAGES CONTAINER         -->
                <!-- ========================================== -->
                <div v-else id="vue-chat-messages" class="relative z-10 flex-1 overflow-y-auto p-3 sm:p-4 space-y-3 sm:space-y-4 scrollbar-thin dark:scrollbar-dark">
                    
                    <!-- Login Required for Admin Chat -->
                    <div v-if="chatMode === 'admin' && !isAuthenticated" class="flex flex-col items-center justify-center h-full text-center px-4">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-br from-violet-100 to-purple-100 dark:from-violet-500/20 dark:to-purple-500/15 flex items-center justify-center mb-4 shadow-md">
                            <LogIn class="w-8 h-8 sm:w-10 sm:h-10 text-violet-600" />
                        </div>
                        <h3 class="font-bold text-gray-800 dark:text-white text-base sm:text-lg mb-1">Login Diperlukan</h3>
                        <p class="text-xs text-gray-500 dark:text-slate-400 mb-4 max-w-[220px]">
                            Silakan login terlebih dahulu untuk dapat chat langsung dengan admin kami.
                        </p>
                        <button 
                            @click="goToLogin"
                            class="px-5 py-2.5 bg-gradient-to-r from-violet-500 to-purple-600 text-white text-sm font-semibold rounded-xl shadow-lg shadow-violet-500/20 hover:shadow-violet-500/40 transition-all hover:scale-105 active:scale-95 flex items-center gap-2"
                        >
                            <LogIn class="w-4 h-4" />
                            Login Sekarang
                        </button>
                    </div>
                    
                    <!-- Chat Messages List -->
                    <template v-else v-for="(msg, i) in currentMessages" :key="i">
                        <!-- System Message -->
                        <div v-if="msg.isSystem" class="flex justify-center animate-message-in">
                            <div class="px-3.5 py-1.5 bg-gray-100/95 dark:bg-slate-700/60 text-gray-600 dark:text-slate-300 text-[10px] sm:text-xs rounded-full shadow-sm font-medium">
                                {{ msg.text }}
                            </div>
                        </div>
                        
                        <!-- Regular Message -->
                        <div v-else :class="['flex gap-2.5 sm:gap-3', msg.isUser ? 'justify-end' : 'justify-start']" class="animate-message-in">
                            <!-- Bot/Admin Avatar -->
                            <div v-if="!msg.isUser" :class="['flex-shrink-0 w-8 h-8 rounded-2xl flex items-center justify-center shadow-md',
                                chatMode === 'ai' 
                                    ? 'bg-gradient-to-br from-emerald-500 to-teal-600 shadow-emerald-500/20 ring-1 ring-emerald-400/30' 
                                    : 'bg-gradient-to-br from-violet-500 to-purple-600 shadow-violet-500/20 ring-1 ring-violet-400/30']">
                                <Bot v-if="chatMode === 'ai'" class="w-4 h-4 text-white" />
                                <Headphones v-else class="w-4 h-4 text-white" />
                            </div>
                            
                            <!-- Message Bubble -->
                            <div class="max-w-[82%] space-y-1">
                                <div :class="[
                                    'px-4 py-3 text-xs sm:text-sm leading-relaxed whitespace-pre-wrap break-words shadow-sm',
                                    msg.isUser 
                                        ? (chatMode === 'ai' 
                                            ? 'bg-gradient-to-br from-emerald-600 to-teal-600' 
                                            : 'bg-gradient-to-br from-violet-600 to-purple-600') + ' text-white rounded-2xl rounded-tr-sm shadow-md font-medium'
                                        : 'bg-white dark:bg-slate-700/50 text-gray-800 dark:text-slate-100 rounded-2xl rounded-tl-sm border border-gray-100/90 dark:border-slate-600/20 font-normal leading-relaxed'
                                ]">
                                    {{ cleanMessageText(msg.text) }}
                                </div>
                                <div v-if="!msg.isUser && msg.cards?.length" class="grid gap-2 pt-1">
                                    <a
                                        v-for="card in msg.cards"
                                        :key="card.href"
                                        :href="card.href"
                                        class="group flex overflow-hidden rounded-xl border border-gray-200 bg-white text-left shadow-sm transition-colors hover:border-emerald-400 dark:border-slate-600/20 dark:bg-slate-700/40 dark:hover:border-emerald-400/40"
                                    >
                                        <img v-if="card.image" :src="card.image" :alt="card.title" class="h-20 w-20 flex-none object-cover" loading="lazy">
                                        <span class="min-w-0 p-3">
                                            <span class="block text-[9px] font-bold uppercase tracking-[0.12em] text-emerald-700 dark:text-emerald-400">{{ card.type || 'Rekomendasi' }}</span>
                                            <span class="mt-1 block truncate text-xs font-bold text-gray-900 dark:text-white">{{ card.title }}</span>
                                            <span v-if="card.description" class="mt-1 line-clamp-2 text-[10px] leading-4 text-gray-500 dark:text-gray-300">{{ card.description }}</span>
                                            <span class="mt-1.5 block text-[10px] font-bold text-emerald-700 dark:text-emerald-400">{{ card.cta || 'Lihat detail' }} →</span>
                                        </span>
                                    </a>
                                </div>
                                <p :class="['text-[9px] sm:text-[10px] flex items-center gap-1 font-medium', msg.isUser ? 'text-right justify-end text-gray-400' : 'text-gray-400']">
                                    {{ msg.timestamp }}
                                    <CheckCheck v-if="msg.isUser && msg.isRead" class="w-3 h-3 text-emerald-500" />
                                </p>
                            </div>
                            
                            <!-- User Avatar -->
                            <div v-if="msg.isUser" class="flex-shrink-0 w-8 h-8 rounded-2xl bg-gradient-to-br from-slate-600 to-slate-700 flex items-center justify-center shadow-md">
                                <User class="w-4 h-4 text-white" />
                            </div>
                        </div>
                    </template>
                    
                    <!-- AI Loading Skeleton -->
                    <div v-if="isLoading" class="flex gap-2.5 justify-start animate-message-in">
                        <div class="w-8 h-8 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center flex-shrink-0 shadow-md">
                            <Bot class="w-4 h-4 text-white animate-spin" style="animation-duration: 4s;" />
                        </div>
                        <div class="bg-white dark:bg-slate-700/50 px-4 py-3 rounded-2xl rounded-tl-sm shadow-sm border border-gray-100/80 dark:border-slate-600/20 space-y-2">
                            <div class="text-xs text-emerald-700 dark:text-emerald-400 font-semibold mb-1">
                                <span>Sedang menyusun jawaban yang relevan...</span>
                            </div>
                            <div class="h-2.5 bg-gradient-to-r from-gray-200 via-gray-100 to-gray-200 dark:from-slate-600 dark:via-slate-500 dark:to-slate-600 rounded-full w-48 animate-skeleton"></div>
                            <div class="h-2.5 bg-gradient-to-r from-gray-200 via-gray-100 to-gray-200 dark:from-slate-600 dark:via-slate-500 dark:to-slate-600 rounded-full w-36 animate-skeleton" style="animation-delay: 0.15s"></div>
                        </div>
                    </div>

                    <!-- Quick Actions Suggestions -->
                    <div v-if="showQuickActions" class="pt-2 space-y-2">
                        <p class="text-xs text-gray-500 dark:text-slate-400 font-medium flex items-center gap-1.5">
                            <Zap class="w-3.5 h-3.5 text-amber-500" />
                            Mau tahu tentang apa nih?
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <button 
                                v-for="action in quickActions" 
                                :key="action.text"
                                @click="sendQuickAction(action)"
                                class="px-3.5 py-2 bg-white dark:bg-slate-700/40 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 border border-emerald-500/20 dark:border-emerald-500/15 hover:border-emerald-400 dark:hover:border-emerald-400/30 rounded-2xl text-xs font-semibold text-gray-700 dark:text-slate-200 hover:text-emerald-700 dark:hover:text-emerald-300 transition-all duration-200 flex items-center gap-1.5 shadow-sm hover:shadow-md hover:scale-[1.02] active:scale-95"
                            >
                                <component :is="action.icon" class="w-3.5 h-3.5 text-emerald-500" />
                                <span>{{ action.text }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- BOTTOM INPUT AREA                          -->
                <!-- ========================================== -->
                <div v-if="!isLiveVoiceMode && (chatMode === 'ai' || isAuthenticated)" class="relative z-10 p-3 sm:p-4 border-t border-gray-100/80 dark:border-slate-600/15 bg-white/80 dark:bg-[#151f2c]/90 backdrop-blur-md">
                    <Transition
                        enter-active-class="transition-all duration-200 ease-out"
                        enter-from-class="opacity-0 translate-y-1 scale-x-90"
                        enter-to-class="opacity-100 translate-y-0 scale-x-100"
                        leave-active-class="transition-all duration-150 ease-in"
                        leave-from-class="opacity-100 translate-y-0 scale-x-100"
                        leave-to-class="opacity-0 translate-y-1 scale-x-90"
                    >
                        <div
                            v-if="isRecordingVoice"
                            class="voice-spectrum h-8 sm:h-9 -mt-1 mb-2 flex items-center justify-center gap-[3px] px-5"
                            role="status"
                            aria-label="Mendengarkan suara"
                        >
                            <span
                                v-for="(barHeight, i) in spectrumBars"
                                :key="i"
                                :style="{
                                    height: `${barHeight}%`,
                                    opacity: 0.46 + (1 - Math.abs(i - 15.5) / 15.5) * 0.54
                                }"
                                class="voice-spectrum-bar w-[2px] rounded-full bg-emerald-500"
                            ></span>
                        </div>
                    </Transition>

                    <form @submit.prevent="sendMessage()" class="relative flex items-center gap-2">
                        <input 
                            v-model="newMessage"
                            @input="chatMode === 'admin' && sendTypingIndicator()"
                            type="text" 
                            :placeholder="isRecordingVoice ? 'Mulai bicara...' : (chatMode === 'ai' ? 'Tanyakan apa saja seputar TNLL atau klik mic...' : 'Ketik pesan ke admin...')"
                            class="flex-1 min-w-0 px-4 py-3 bg-white dark:bg-slate-700/40 border border-gray-200/90 dark:border-slate-600/25 rounded-2xl focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 text-[16px] sm:text-sm text-gray-800 dark:text-white placeholder:text-gray-400 dark:placeholder:text-slate-500 shadow-sm transition-all"
                        >

                        <!-- Voice to Text Button (Speech to Text with Equalizer) -->
                        <button 
                            v-if="chatMode === 'ai'"
                            type="button"
                            @click="startVoiceToText"
                            :class="['w-11 h-11 rounded-2xl flex items-center justify-center shadow-md transition-all duration-300 active:scale-95',
                                isRecordingVoice 
                                    ? 'bg-red-500 text-white animate-pulse shadow-red-500/30' 
                                    : 'bg-emerald-50 dark:bg-emerald-500/10 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 border border-emerald-300/60 dark:border-emerald-500/20 shadow-emerald-500/10']"
                            title="Bicara untuk ketik otomatis (Voice to Text)"
                            aria-label="Voice to text"
                        >
                            <Mic class="w-5 h-5" />
                        </button>

                        <!-- Send Button -->
                        <button 
                            type="submit" 
                            :disabled="!newMessage.trim() || isLoading"
                            :class="['w-11 h-11 text-white rounded-2xl flex items-center justify-center shadow-lg hover:scale-105 active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:scale-100 transition-all duration-300',
                                chatMode === 'ai' 
                                    ? 'bg-gradient-to-br from-emerald-500 to-teal-600 shadow-emerald-500/25' 
                                    : 'bg-gradient-to-br from-violet-500 to-purple-600 shadow-violet-500/25']"
                            aria-label="Kirim pesan"
                        >
                            <Send class="w-4 h-4" />
                        </button>
                    </form>
                </div>
            </div>
        </Transition>

        <!-- Floating Chatbot Launcher Button -->
        <div v-if="!isOpen" class="relative">
            <!-- Tooltip Bubble -->
            <Transition
                enter-active-class="transition-all duration-400 ease-out"
                enter-from-class="opacity-0 translate-x-3 scale-90"
                enter-to-class="opacity-100 translate-x-0 scale-100"
                leave-active-class="transition-all duration-300 ease-in"
                leave-from-class="opacity-100 translate-x-0 scale-100"
                leave-to-class="opacity-0 translate-x-3 scale-90"
            >
                <div 
                    v-if="isHovered && !isOpen" 
                    class="absolute right-full mr-2 sm:mr-3 top-1/2 -translate-y-1/2 whitespace-nowrap max-w-[240px] sm:max-w-[280px]"
                >
                    <div class="relative px-3 sm:px-4 py-2.5 bg-white rounded-2xl shadow-xl border border-emerald-500/20 flex items-center gap-2 animate-tooltip-bounce">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <Hand class="w-5 h-5 flex-shrink-0 text-emerald-500 animate-wave" />
                            <span class="text-xs sm:text-sm font-bold text-gray-800 truncate">
                                Butuh info TNLL? Yuk ngobrol di sini!
                            </span>
                        </div>
                        <div class="absolute right-0 top-1/2 -translate-y-1/2 translate-x-full">
                            <div class="border-8 border-transparent border-l-white drop-shadow-sm"></div>
                        </div>
                    </div>
                </div>
            </Transition>
            
            <!-- Main Chat Button -->
            <button
                @click="toggleChat"
                @mouseenter="isHovered = true"
                @mouseleave="isHovered = false"
                class="chat-button group relative flex items-center justify-center transition-transform hover:scale-105 active:scale-95 overflow-hidden rounded-full"
                aria-label="Buka chat"
            >
                <span class="absolute inset-0 rounded-full animate-ripple"></span>
                <span class="absolute inset-0 rounded-full animate-ripple" style="animation-delay: 0.5s"></span>
                
                <div class="relative z-10 w-14 h-14 sm:w-16 sm:h-16 lg:w-20 lg:h-20 flex items-center justify-center">
                    <div class="relative animate-morph-in">
                        <div class="animate-float-gentle">
                            <img 
                                src="/assets/chatbot.svg" 
                                alt="Chat TNLL" 
                                class="w-14 h-14 sm:w-16 sm:h-16 lg:w-20 lg:h-20 object-contain drop-shadow-xl"
                            />
                            <span class="absolute top-2.5 right-2.5 sm:top-3 sm:right-3 lg:top-3.5 lg:right-4 w-3 h-3 bg-green-500 rounded-full border-2 border-white shadow-md animate-pulse"></span>
                        </div>
                    </div>
                </div>
            </button>
        </div>
    </div>
</template>

<style scoped>
.chat-window {
    box-shadow: 
        0 30px 60px -12px rgba(0, 0, 0, 0.25),
        0 0 50px rgba(16, 185, 129, 0.2);
}

.voice-spectrum {
    -webkit-mask-image: linear-gradient(to right, transparent, black 14%, black 86%, transparent);
    mask-image: linear-gradient(to right, transparent, black 14%, black 86%, transparent);
}

.voice-spectrum-bar {
    min-height: 4px;
    transition: height 80ms linear, opacity 150ms ease-out;
}

/* ============================================
   MODERN LIVE VOICE AGENT VISUALIZER
   ============================================ */
.live-modern-visualizer {
    position: relative;
    width: 13rem;
    height: 13rem;
    display: flex;
    align-items: center;
    justify-content: center;
    filter: drop-shadow(0 0 24px rgba(16, 185, 129, 0.15));
}

/* Outer rotating ring */
.live-outer-ring {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    border: 1.5px solid rgba(16, 185, 129, 0.15);
    border-top-color: rgba(16, 185, 129, 0.5);
    border-right-color: rgba(20, 184, 166, 0.3);
    animation: ring-rotate 8s linear infinite;
    transition: border-color 0.5s ease;
}
.live-outer-ring.is-listening {
    border-top-color: rgba(52, 211, 153, 0.7);
    border-right-color: rgba(16, 185, 129, 0.4);
    animation-duration: 3s;
}
.live-outer-ring.is-thinking {
    border-top-color: rgba(20, 184, 166, 0.6);
    border-right-color: rgba(6, 182, 212, 0.4);
    animation-duration: 1.5s;
}
.live-outer-ring.is-speaking {
    border-top-color: rgba(6, 182, 212, 0.7);
    border-right-color: rgba(16, 185, 129, 0.5);
    animation-duration: 2s;
}

/* Inner rotating ring (reverse direction) */
.live-inner-ring {
    position: absolute;
    inset: 1rem;
    border-radius: 50%;
    border: 1px dashed rgba(16, 185, 129, 0.1);
    border-top-color: rgba(20, 184, 166, 0.3);
    animation: ring-rotate 12s linear infinite reverse;
    transition: border-color 0.5s ease;
}
.live-inner-ring.is-listening {
    border-top-color: rgba(52, 211, 153, 0.5);
    animation-duration: 5s;
}
.live-inner-ring.is-thinking {
    border-top-color: rgba(20, 184, 166, 0.4);
    animation-duration: 2.5s;
}
.live-inner-ring.is-speaking {
    border-top-color: rgba(6, 182, 212, 0.5);
    animation-duration: 3.5s;
}

@keyframes ring-rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Spectrum bars arranged in circle */
.live-modern-bar {
    position: absolute;
    top: 0.5rem;
    left: calc(50% - 1.5px);
    width: 3px;
    height: var(--h, 6px);
    min-height: 4px;
    border-radius: 999px;
    background: linear-gradient(to top, rgba(16, 185, 129, 0.6), rgba(52, 211, 153, 0.9));
    transform: rotate(calc(var(--i) * 12.857deg));
    transform-origin: 1.5px 6rem;
    transition: height 60ms linear, opacity 80ms ease;
}

/* Core orb with glassmorphism */
.live-modern-core {
    position: relative;
    z-index: 10;
    width: 5.5rem;
    height: 5.5rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(15, 23, 42, 0.8) 50%, rgba(6, 182, 212, 0.1) 100%);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(16, 185, 129, 0.2);
    box-shadow:
        0 0 0 6px rgba(16, 185, 129, 0.05),
        0 0 30px rgba(16, 185, 129, 0.12),
        inset 0 0 20px rgba(16, 185, 129, 0.05);
    animation: modern-orb-breathe 2.5s ease-in-out infinite;
    transition: all 0.5s ease;
}

.live-modern-core.is-listening {
    background: linear-gradient(135deg, rgba(52, 211, 153, 0.25) 0%, rgba(15, 23, 42, 0.7) 50%, rgba(16, 185, 129, 0.15) 100%);
    border-color: rgba(52, 211, 153, 0.35);
    box-shadow:
        0 0 0 6px rgba(52, 211, 153, 0.08),
        0 0 40px rgba(52, 211, 153, 0.2),
        inset 0 0 20px rgba(52, 211, 153, 0.08);
    animation-duration: 1.8s;
}

.live-modern-core.is-thinking {
    background: linear-gradient(135deg, rgba(20, 184, 166, 0.2) 0%, rgba(15, 23, 42, 0.75) 50%, rgba(6, 182, 212, 0.12) 100%);
    border-color: rgba(20, 184, 166, 0.3);
    box-shadow:
        0 0 0 6px rgba(20, 184, 166, 0.06),
        0 0 35px rgba(20, 184, 166, 0.15),
        inset 0 0 20px rgba(20, 184, 166, 0.06);
    animation-duration: 1s;
}

.live-modern-core.is-speaking {
    background: linear-gradient(135deg, rgba(6, 182, 212, 0.25) 0%, rgba(15, 23, 42, 0.65) 50%, rgba(52, 211, 153, 0.15) 100%);
    border-color: rgba(6, 182, 212, 0.4);
    box-shadow:
        0 0 0 8px rgba(6, 182, 212, 0.08),
        0 0 50px rgba(6, 182, 212, 0.22),
        inset 0 0 25px rgba(6, 182, 212, 0.08);
    animation-duration: 0.7s;
}

@keyframes modern-orb-breathe {
    0%, 100% { transform: scale(0.96); }
    50% { transform: scale(1.04); }
}

/* Fallback for browsers without dvh unit support (older Safari) */
@supports not (height: 100dvh) {
    .chat-window {
        height: min(540px, calc(100vh - 6.5rem));
    }
}

@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-4px); }
}

.animate-float {
    animation: float 3s ease-in-out infinite;
}

@keyframes message-in {
    from { 
        opacity: 0; 
        transform: translateY(8px) scale(0.96);
    }
    to { 
        opacity: 1; 
        transform: translateY(0) scale(1);
    }
}

.animate-message-in {
    animation: message-in 0.25s ease-out forwards;
}

@keyframes tooltip-bounce {
    0%, 100% { transform: translateX(0) translateY(-50%); }
    50% { transform: translateX(-3px) translateY(-50%); }
}

.animate-tooltip-bounce {
    animation: tooltip-bounce 2s ease-in-out infinite;
}

@keyframes wave {
    0%, 100% { transform: rotate(0deg); }
    25% { transform: rotate(20deg); }
    75% { transform: rotate(-10deg); }
}

.animate-wave {
    animation: wave 1.5s ease-in-out infinite;
    display: inline-block;
    transform-origin: 70% 70%;
}

@keyframes ripple {
    0% { transform: scale(1); opacity: 0.4; }
    100% { transform: scale(1.8); opacity: 0; }
}

.animate-ripple {
    animation: ripple 2s ease-out infinite;
    background: radial-gradient(circle, rgba(16, 185, 129, 0.35) 0%, transparent 70%);
}

@keyframes skeleton {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

.animate-skeleton {
    background-size: 200% 100%;
    animation: skeleton 1.5s ease-in-out infinite;
}

@keyframes morph-in {
    0% { transform: scale(0) rotate(-45deg); opacity: 0; }
    60% { transform: scale(1.1) rotate(4deg); opacity: 1; }
    100% { transform: scale(1) rotate(0deg); opacity: 1; }
}

.animate-morph-in {
    animation: morph-in 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
}

@keyframes float-gentle {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50% { transform: translateY(-4px) rotate(1.5deg); }
}

.animate-float-gentle {
    animation: float-gentle 3.5s ease-in-out infinite;
}

.scrollbar-thin::-webkit-scrollbar {
    width: 4px;
}

.scrollbar-thin::-webkit-scrollbar-track {
    background: transparent;
}

.scrollbar-thin::-webkit-scrollbar-thumb {
    background: rgba(16, 185, 129, 0.3);
    border-radius: 20px;
}

.scrollbar-thin::-webkit-scrollbar-thumb:hover {
    background: rgba(16, 185, 129, 0.6);
}

/* Dark mode scrollbar */
.dark .scrollbar-dark::-webkit-scrollbar-thumb {
    background: rgba(148, 163, 184, 0.2);
}
.dark .scrollbar-dark::-webkit-scrollbar-thumb:hover {
    background: rgba(148, 163, 184, 0.35);
}

@media (prefers-reduced-motion: reduce) {
    .voice-spectrum-bar {
        transition: none;
    }
    .live-outer-ring,
    .live-inner-ring {
        animation: none;
    }
}
</style>
