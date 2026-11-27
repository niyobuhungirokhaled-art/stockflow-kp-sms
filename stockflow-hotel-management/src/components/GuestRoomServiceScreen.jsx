import { useEffect, useMemo, useRef, useState } from 'react';
import echo from '../echo';
import { Room, RoomEvent } from 'livekit-client';
import {
  ConciergeBell, Wifi, Sparkles, Phone,
  Info, X, Bell, Check, Paperclip, Smile, Send, Mic, MicOff, Volume2, VolumeX, PhoneOff,
  ArrowLeft, MoreVertical, Plus, CheckCheck, Clock
} from 'lucide-react';
import './GuestRoomServiceScreen.css';

// Web Audio API Ringtone Generators
let audioCtx = null;
let ringOsc1 = null;
let ringOsc2 = null;
let ringGain = null;
let ringInterval = null;
let incomingRingInterval = null;

const playOutgoingRingback = () => {
  try {
    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    ringGain = audioCtx.createGain();
    ringGain.gain.setValueAtTime(0.0, audioCtx.currentTime);
    ringGain.connect(audioCtx.destination);

    const playPulse = () => {
      if (!audioCtx || audioCtx.state === 'closed') return;

      ringOsc1 = audioCtx.createOscillator();
      ringOsc2 = audioCtx.createOscillator();

      ringOsc1.frequency.value = 440;
      ringOsc2.frequency.value = 480;

      ringOsc1.connect(ringGain);
      ringOsc2.connect(ringGain);

      ringOsc1.start();
      ringOsc2.start();

      ringGain.gain.setValueAtTime(0.12, audioCtx.currentTime);
      ringGain.gain.exponentialRampToValueAtTime(0.12, audioCtx.currentTime + 1.8);
      ringGain.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + 2.0);

      setTimeout(() => {
        try {
          if (ringOsc1) { ringOsc1.stop(); ringOsc1.disconnect(); }
          if (ringOsc2) { ringOsc2.stop(); ringOsc2.disconnect(); }
        } catch (e) { }
      }, 2000);
    };

    playPulse();
    ringInterval = setInterval(playPulse, 4000);
  } catch (e) {
    console.warn("AudioContext failed to start ringback:", e);
  }
};

const stopOutgoingRingback = () => {
  if (ringInterval) { clearInterval(ringInterval); ringInterval = null; }
  try {
    if (ringOsc1) { ringOsc1.stop(); ringOsc1.disconnect(); }
    if (ringOsc2) { ringOsc2.stop(); ringOsc2.disconnect(); }
  } catch (e) { }
  if (audioCtx) { audioCtx.close().catch(() => { }); audioCtx = null; }
};

const stopIncomingRingtone = () => {
  if (incomingRingInterval) { clearInterval(incomingRingInterval); incomingRingInterval = null; }
  if (audioCtx) { audioCtx.close().catch(() => { }); audioCtx = null; }
};

import { BACKEND_URL } from '../apiConfig';

const getApiHost = () => {
  return BACKEND_URL;
};

export default function GuestRoomServiceScreen({ hotelHeaderInfo }) {
  const urlParams = useMemo(() => new URLSearchParams(window.location.search), []);
  const roomIdentifier = urlParams.get('room_id') || urlParams.get('room');
  const roomNumberParam = urlParams.get('room') || '';
  const branchIdParam = urlParams.get('branch_id') || '';
  const [room, setRoom] = useState(null);
  const [recentRequests, setRecentRequests] = useState([]);
  const [chatMessages, setChatMessages] = useState([]);
  const [conversation, setConversation] = useState(null);
  const [guestSessionId, setGuestSessionId] = useState(() => localStorage.getItem('sf_guest_session_id') || '');
  const [roomOccupancy, setRoomOccupancy] = useState(null);
  const [replyToMessage, setReplyToMessage] = useState(null);
  const [unreadBadgeCount, setUnreadBadgeCount] = useState(0);

  // Call states
  const [currentCall, setCurrentCall] = useState(null);
  const [callStatus, setCallStatus] = useState(null); // ringing, accepted, connecting, connected, ended
  const [callTimer, setCallTimer] = useState(0);
  const [isMuted, setIsMuted] = useState(false);
  const [speakerEnabled, setSpeakerEnabled] = useState(true);
  const [audioElements, setAudioElements] = useState([]);

  const livekitRoomRef = useRef(null);
  const timerIntervalRef = useRef(null);
  const joiningCallRef = useRef(null);

  const [selectedType, setSelectedType] = useState('housekeeping');
  const [selectedRequests, setSelectedRequests] = useState([]);
  const [details, setDetails] = useState('');
  const [priority, setPriority] = useState('normal');
  const [status, setStatus] = useState({ loading: true, sending: false, error: '', success: '' });
  const [showInfoDrawer, setShowInfoDrawer] = useState(false);
  const [selectedOrderModal, setSelectedOrderModal] = useState(null);
  const [showFoodMenuSheet, setShowFoodMenuSheet] = useState(false);
  const [foodTab, setFoodTab] = useState('all');

  const detailsInputRef = useRef(null);
  const chatFeedRef = useRef(null);

  const apiHost = useMemo(() => getApiHost(), []);
  const roomNumber = room?.room_number || roomNumberParam || roomIdentifier || 'Guest';
  const hotelName = hotelHeaderInfo?.name || room?.business_name || 'Hotel';
  const knownGuestName = room?.guest_name || '';
  const knownGuestPhone = room?.guest_phone || '';

  // VisualViewport height calculation for mobile keyboard
  useEffect(() => {
    const root = document.documentElement;
    const visualViewport = window.visualViewport;

    const updateViewport = () => {
      const viewportHeight = visualViewport?.height || window.innerHeight;
      root.style.setProperty('--wa-app-height', `${viewportHeight}px`);
    };

    updateViewport();

    visualViewport?.addEventListener('resize', updateViewport);
    visualViewport?.addEventListener('scroll', updateViewport);
    window.addEventListener('resize', updateViewport);
    window.addEventListener('orientationchange', updateViewport);

    return () => {
      visualViewport?.removeEventListener('resize', updateViewport);
      visualViewport?.removeEventListener('scroll', updateViewport);
      window.removeEventListener('resize', updateViewport);
      window.removeEventListener('orientationchange', updateViewport);
    };
  }, []);

  // Speaker audio element volume toggle handler
  useEffect(() => {
    audioElements.forEach(el => {
      if (el) {
        el.volume = speakerEnabled ? 1 : 0;
        el.muted = !speakerEnabled;
      }
    });
  }, [speakerEnabled, audioElements]);

  const joinAcceptedCall = async (callUuid) => {
    if (!callUuid || joiningCallRef.current === callUuid || callStatus === 'connected') return;

    joiningCallRef.current = callUuid;
    setCallStatus('connecting');
    stopOutgoingRingback();

    try {
      const res = await fetch(`${apiHost}/api/guest/voice-calls/${callUuid}/token`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ guest_session_id: guestSessionId, guest_name: knownGuestName })
      });
      const tokenData = await res.json();
      if (!res.ok || !tokenData.success) {
        throw new Error(tokenData.message || 'Unable to get call token.');
      }

      await connectToLiveKit(tokenData.token, tokenData.livekit_url, tokenData.livekit_room_name, callUuid);
    } catch (err) {
      joiningCallRef.current = null;
      console.error("LiveKit connection failure:", err);
      setCallStatus('failed');
    }
  };

  const [dynamicFoodMenu, setDynamicFoodMenu] = useState([]);

  // Fetch Room Details
  const fetchDetails = () => {
    if (!roomIdentifier) return;
    const branchQuery = branchIdParam ? `?branch_id=${encodeURIComponent(branchIdParam)}` : '';

    fetch(`${apiHost}/api/guest/room-details/${encodeURIComponent(roomIdentifier)}${branchQuery}`)
      .then(response => response.json())
      .then(data => {
        if (!data.success) throw new Error(data.message || 'Room details not found');
        setRoom(data.room);
        setRecentRequests(Array.isArray(data.recent_requests) ? data.recent_requests : []);
        if (Array.isArray(data.food_menu) && data.food_menu.length > 0) {
          setDynamicFoodMenu(data.food_menu);
        }
        setStatus(prev => ({ ...prev, loading: false, error: '' }));
      })
      .catch(error => {
        setStatus(prev => ({ ...prev, loading: false, error: error.message || 'Unable to load room details' }));
      });
  };

  // Initialize Conversation
  useEffect(() => {
    if (!roomIdentifier) return;

    const initChatConversation = async () => {
      try {
        const businessId = room?.business_id || 1;
        const branchId = room?.branch_id || branchIdParam || 1;
        const roomId = room?.id || roomIdentifier;

        // Reset session if scanned room changed
        const lastScanned = localStorage.getItem('sf_last_scanned_room');
        let currentGuestSession = guestSessionId;
        if (lastScanned && lastScanned !== String(roomId)) {
          currentGuestSession = '';
          setGuestSessionId('');
          setChatMessages([]);
          setConversation(null);
          localStorage.removeItem('sf_guest_session_id');
        }
        localStorage.setItem('sf_last_scanned_room', String(roomId));

        const params = new URLSearchParams({
          business_id: businessId,
          branch_id: branchId,
          room_id: roomId,
        });
        if (currentGuestSession) {
          params.append('guest_session_id', currentGuestSession);
        }

        const res = await fetch(`${apiHost}/api/guest/chat/conversation?${params.toString()}`);
        if (res.ok) {
          const data = await res.json();
          if (data.success && data.conversation) {
            setConversation(data.conversation);
            setGuestSessionId(data.guest_session_id);
            setRoomOccupancy({
              isOccupied: Boolean(data.is_occupied),
              checkIn: data.check_in
            });
            localStorage.setItem('sf_guest_session_id', data.guest_session_id);
          }
        }
      } catch (err) {
        console.warn("ChatBolt Init Warning:", err);
      }
    };

    initChatConversation();
  }, [apiHost, roomIdentifier, room, branchIdParam]);

  // Fetch Messages & WebSockets listeners
  useEffect(() => {
    if (!conversation || !guestSessionId) return;

    let isMounted = true;
    const fetchChatMessages = async () => {
      try {
        const res = await fetch(`${apiHost}/api/guest/chat/${conversation.uuid}/messages?guest_session_id=${guestSessionId}`);
        if (res.ok) {
          const data = await res.json();
          if (isMounted && data.success && Array.isArray(data.messages)) {
            setChatMessages(prev => {
              if (prev.length > 0) {
                const newIncoming = data.messages.filter(m =>
                  m.sender_type !== 'guest' &&
                  !prev.some(p => p.id === m.id)
                );
                if (newIncoming.length > 0) {
                  setUnreadBadgeCount(c => c + newIncoming.length);
                }
              }
              return data.messages;
            });
          }
        }
      } catch (err) {
        console.warn("ChatBolt Messages Fetch Error:", err);
      }
    };

    fetchChatMessages();
    const interval = setInterval(fetchChatMessages, 2500);

    if (echo) {
      const guestChannel = echo.channel(`guest-call.${conversation.uuid}.${guestSessionId}`);

      guestChannel.listen('.VoiceCallAnswered', async (e) => {
        joinAcceptedCall(e.call_uuid);
      })
        .listen('.VoiceCallDeclined', () => { handleLocalCallTeardown('declined'); })
        .listen('.VoiceCallCancelled', () => { handleLocalCallTeardown('cancelled'); })
        .listen('.VoiceCallMissed', () => { handleLocalCallTeardown('missed'); })
        .listen('.VoiceCallEnded', () => { handleLocalCallTeardown('ended'); })
        .listen('.VoiceCallBusy', () => { handleLocalCallTeardown('busy'); });

      return () => {
        clearInterval(interval);
        isMounted = false;
        guestChannel.stopListening('.VoiceCallAnswered')
          .stopListening('.VoiceCallDeclined')
          .stopListening('.VoiceCallCancelled')
          .stopListening('.VoiceCallMissed')
          .stopListening('.VoiceCallEnded')
          .stopListening('.VoiceCallBusy');
      };
    }

    return () => {
      clearInterval(interval);
      isMounted = false;
    };
  }, [apiHost, conversation, guestSessionId]);

  useEffect(() => {
    fetchDetails();

    // Auto-refresh room details & status every 3 seconds for 100% backend status sync
    const interval = setInterval(fetchDetails, 3000);

    if (echo) {
      const channel = echo.channel('hotel-room-service');
      const handleRoomEvent = () => fetchDetails();

      channel.listen('.NewRoomServiceRequestEvent', handleRoomEvent)
        .listen('NewRoomServiceRequestEvent', handleRoomEvent)
        .listen('.FoodOrderStatusUpdated', handleRoomEvent)
        .listen('FoodOrderStatusUpdated', handleRoomEvent)
        .listen('.FoodOrderAccepted', handleRoomEvent)
        .listen('.FoodOrderPreparationStarted', handleRoomEvent)
        .listen('.FoodOrderReady', handleRoomEvent)
        .listen('.FoodOrderDelivered', handleRoomEvent);

      return () => {
        clearInterval(interval);
        channel.stopListening('.NewRoomServiceRequestEvent')
          .stopListening('NewRoomServiceRequestEvent')
          .stopListening('.FoodOrderStatusUpdated')
          .stopListening('FoodOrderStatusUpdated')
          .stopListening('.FoodOrderAccepted')
          .stopListening('.FoodOrderPreparationStarted')
          .stopListening('.FoodOrderReady')
          .stopListening('.FoodOrderDelivered');
      };
    }

    return () => clearInterval(interval);
  }, [apiHost, roomIdentifier, branchIdParam]);

  const scrollToBottom = () => {
    if (chatFeedRef.current) {
      chatFeedRef.current.scrollTop = chatFeedRef.current.scrollHeight;
    }
  };

  useEffect(() => {
    scrollToBottom();
  }, [recentRequests, chatMessages]);

  const toggleSelectedRequest = (request) => {
    const title = request.title;
    const detail = request.detail || title;
    const priceFormatted = request.price_formatted || (request.price ? `TZS ${Number(request.price).toLocaleString()}` : '');
    const serviceType = request.type || (request.category ? 'food_drink' : 'housekeeping');

    setStatus(prev => ({ ...prev, error: '', success: '' }));
    setSelectedRequests(prev => {
      const exists = prev.some(item => item.title === title);
      if (exists) {
        return prev.filter(item => item.title !== title);
      }
      return [...prev, { type: serviceType, title, detail, price_formatted: priceFormatted }];
    });
  };

  // Submit Text Message / Request
  const submitRequest = async () => {
    const typedDetails = details.trim();
    const requestsToSend = selectedRequests.length > 0 ? [...selectedRequests] : [];

    if (requestsToSend.length === 0 && !typedDetails) return;

    const chatMsgText = typedDetails || requestsToSend.map(r => r.title).join(' + ');
    const tempId = `temp_${Date.now()}`;
    const nowTime = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

    if (chatMsgText) {
      const optimisticMsg = {
        id: tempId,
        sender_type: 'guest',
        sender_name: knownGuestName || 'Guest',
        message: chatMsgText,
        time: nowTime,
        created_at: new Date().toISOString(),
      };
      setChatMessages(prev => [...prev, optimisticMsg]);
      setTimeout(scrollToBottom, 50);
    }

    setDetails('');
    setSelectedRequests([]);
    setStatus(prev => ({ ...prev, sending: true, error: '', success: 'Message sent.' }));

    const targetRoomId = room?.id || room?.room_number || roomIdentifier || roomNumberParam || '1';

    try {
      if (requestsToSend.length > 0) {
        const branchQuery = branchIdParam ? `?branch_id=${encodeURIComponent(branchIdParam)}` : '';
        const requestGroupId = Math.random().toString(36).substring(2);

        const createdRequests = await Promise.all(requestsToSend.map(async (requestItem) => {
          const response = await fetch(`${apiHost}/api/guest/room/${encodeURIComponent(targetRoomId)}/request${branchQuery}`, {
            method: 'POST',
            headers: {
              Accept: 'application/json',
              'Content-Type': 'application/json',
            },
            body: JSON.stringify({
              service_type: requestItem.type || 'housekeeping',
              service_title: requestItem.title,
              request_details: `${requestItem.detail || requestItem.title}${requestItem.price_formatted ? ` - Price: ${requestItem.price_formatted}` : ''}`,
              guest_name: knownGuestName,
              guest_phone: knownGuestPhone,
              priority: 'normal',
              quantity: 1,
              request_group_id: requestGroupId,
              branch_id: branchIdParam || undefined,
            }),
          });
          const data = await response.json();
          if (!response.ok || !data.success) throw new Error(data.message || 'Request failed');
          return data.request;
        }));

        setRecentRequests(prev => [...createdRequests.filter(Boolean).reverse(), ...prev]);
      }

      if (conversation && guestSessionId && chatMsgText) {
        const payload = {
          guest_session_id: guestSessionId,
          message: chatMsgText,
          message_type: 'text',
        };

        const chatRes = await fetch(`${apiHost}/api/guest/chat/${conversation.uuid}/messages`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify(payload),
        });

        if (chatRes.ok) {
          const chatData = await chatRes.json();
          if (chatData.success && chatData.message) {
            setChatMessages(prev => prev.map(m => m.id === tempId ? chatData.message : m));
            setTimeout(scrollToBottom, 100);
          }
        }
      }

      setStatus(prev => ({ ...prev, sending: false, success: '', error: '' }));
    } catch (error) {
      console.error("submitRequest Error:", error);
      setStatus(prev => ({ ...prev, sending: false, error: error.message || 'Unable to send request.', success: '' }));
    }
  };

  // --- Voice Call WebRTC Connection Methods ---
  const startVoiceCall = async () => {
    if (!conversation) return;

    try {
      const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
      stream.getTracks().forEach(track => track.stop());
    } catch (e) {
      alert("Microphone permission was denied.");
      return;
    }

    setCallStatus('ringing');
    playOutgoingRingback();

    try {
      const res = await fetch(`${apiHost}/api/guest/voice-calls`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          conversation_id: conversation.id,
          guest_session_id: guestSessionId
        })
      });
      const data = await res.json();
      if (data.success && data.call) {
        setCurrentCall(data.call);
      } else {
        throw new Error(data.message || 'Call failed to initiate.');
      }
    } catch (err) {
      stopOutgoingRingback();
      setCallStatus(null);
      alert(err.message || "Failed to make call.");
    }
  };

  const connectToLiveKit = async (token, livekitUrl, roomName, callUuid = currentCall?.uuid) => {
    try {
      const room = new Room({ adaptiveStream: false, dynacast: false });
      livekitRoomRef.current = room;

      room.on(RoomEvent.TrackSubscribed, (track) => {
        if (track.kind === 'audio') {
          const el = track.attach();
          el.autoplay = true;
          el.playsInline = true;
          el.volume = speakerEnabled ? 1 : 0;
          el.muted = !speakerEnabled;
          document.body.appendChild(el);
          el.play?.().catch(() => { });
          setAudioElements(prev => [...prev, el]);
        }
      });

      room.on(RoomEvent.Disconnected, () => { handleLocalCallTeardown('ended'); });
      await room.connect(livekitUrl, token);
      try {
        await room.localParticipant.setMicrophoneEnabled(true);
      } catch (micErr) { }

      setCallStatus('connected');
      setCallTimer(0);
      timerIntervalRef.current = setInterval(() => { setCallTimer(prev => prev + 1); }, 1000);

    } catch (err) {
      joiningCallRef.current = null;
      handleLocalCallTeardown('failed');
    }
  };

  const cancelActiveCall = async () => {
    if (currentCall) {
      try {
        await fetch(`${apiHost}/api/guest/voice-calls/${currentCall.uuid}/cancel`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ guest_session_id: guestSessionId })
        });
      } catch (e) { }
    }
    handleLocalCallTeardown('cancelled');
  };

  const endActiveCall = async () => {
    if (currentCall) {
      try {
        await fetch(`${apiHost}/api/guest/voice-calls/${currentCall.uuid}/end`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ guest_session_id: guestSessionId })
        });
      } catch (e) { }
    }
    handleLocalCallTeardown('ended');
  };

  const handleLocalCallTeardown = (finalStatus) => {
    stopOutgoingRingback();
    stopIncomingRingtone();

    if (timerIntervalRef.current) {
      clearInterval(timerIntervalRef.current);
      timerIntervalRef.current = null;
    }

    if (livekitRoomRef.current) {
      livekitRoomRef.current.disconnect();
      livekitRoomRef.current = null;
    }

    audioElements.forEach(el => el.remove());
    setAudioElements([]);

    joiningCallRef.current = null;
    setCallStatus(null);
    setCurrentCall(null);
    setCallTimer(0);
    setIsMuted(false);
  };

  const toggleMute = () => {
    if (livekitRoomRef.current) {
      const localParticipant = livekitRoomRef.current.localParticipant;
      if (isMuted) {
        localParticipant.setMicrophoneEnabled(true);
        setIsMuted(false);
      } else {
        localParticipant.setMicrophoneEnabled(false);
        setIsMuted(true);
      }
    }
  };

  const formatTimer = (seconds) => {
    const min = String(Math.floor(seconds / 60)).padStart(2, '0');
    const sec = String(seconds % 60).padStart(2, '0');
    return `${min}:${sec}`;
  };

  const selectedCount = selectedRequests.length;

  const buildRequestKey = (request) => `${request.type || (request.category ? 'food_drink' : 'housekeeping')}:${request.title || request.detail}`;

  const filteredFoodItems = useMemo(() => {
    if (foodTab === 'all') return dynamicFoodMenu;
    return dynamicFoodMenu.filter(item => item.category === foodTab);
  }, [foodTab, dynamicFoodMenu]);

  // Combine & Sort Service Requests + Chat Messages
  const unifiedFeed = useMemo(() => {
    const feedItems = [];

    recentRequests.forEach(req => {
      feedItems.push({
        kind: 'service_request',
        id: `sr_${req.id}`,
        rawId: req.id,
        timestamp: new Date(req.created_at || Date.now()).getTime(),
        timeStr: req.created_at ? new Date(req.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '09:32',
        title: req.service_title || 'Room Service Request',
        details: req.request_details,
        requestNumber: req.request_number || 'RS-2035',
        status: req.status || 'pending',
        statusLabel: req.status_label || req.status || 'Confirmed',
        notes: req.notes || '',
      });
    });

    chatMessages.forEach(msg => {
      feedItems.push({
        kind: 'chat_message',
        id: `msg_${msg.id}`,
        rawId: msg.id,
        timestamp: new Date(msg.created_at || Date.now()).getTime(),
        timeStr: msg.time || (msg.created_at ? new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '09:30'),
        senderType: msg.sender_type,
        senderName: msg.sender_name || (msg.sender_type === 'guest' ? 'Guest' : 'Reception'),
        message: msg.message,
      });
    });

    // Default reference welcome messages if empty
    if (feedItems.length === 0) {
      feedItems.push({
        kind: 'chat_message',
        id: 'welcome_1',
        timestamp: Date.now() - 120000,
        timeStr: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        senderType: 'staff',
        senderName: 'Reception',
        message: `Welcome to ${hotelName}! 👋\nHow can we make your stay more comfortable?`,
      });

      if (dynamicFoodMenu && dynamicFoodMenu.length > 0) {
        feedItems.push({
          kind: 'food_catalog_carousel',
          id: 'food_carousel',
          timestamp: Date.now() - 60000,
        });
      }
    }

    return feedItems.sort((a, b) => a.timestamp - b.timestamp);
  }, [recentRequests, chatMessages, hotelName]);

  const receptionistAvatar = 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?q=80&w=200&auto=format&fit=crop';

  return (
    <div className="wa-viewport-wrapper">
      <div className="wa-app-container">

        {/* OUTGOING / ACTIVE VOICE CALL OVERLAY */}
        {callStatus && (
          <div className="wa-call-overlay" aria-label="Voice call overlay">
            <div className="wa-call-top">
              <div className="wa-call-badge">ChatBolt Voice Call</div>
              <h2 className="wa-call-hotel-name">{hotelName}</h2>
              <div className="wa-call-subtitle">Room {roomNumber} • Reception Desk</div>

              <div className="wa-call-status-text">
                {callStatus === 'ringing' && 'Ringing...'}
                {callStatus === 'connecting' && 'Connecting...'}
                {callStatus === 'connected' && 'Connected'}
              </div>

              {callStatus === 'connected' && (
                <div className="wa-call-timer">{formatTimer(callTimer)}</div>
              )}
            </div>

            <div className="wa-call-avatar-circle">
              <Sparkles size={56} color="#00a884" />
            </div>

            <div className="wa-call-controls">
              <button onClick={toggleMute} className={`wa-call-ctrl-btn ${isMuted ? 'active-red' : ''}`}>
                {isMuted ? <MicOff size={22} /> : <Mic size={22} />}
              </button>

              <button onClick={callStatus === 'connected' ? endActiveCall : cancelActiveCall} className="wa-call-hangup-btn">
                <PhoneOff size={28} />
              </button>

              <button onClick={() => setSpeakerEnabled(!speakerEnabled)} className="wa-call-ctrl-btn">
                {speakerEnabled ? <Volume2 size={22} /> : <VolumeX size={22} />}
              </button>
            </div>
          </div>
        )}

        {/* HOTEL APPBAR HEADER */}
        <header className="wa-header">
          <div className="wa-header-left">
            <button className="wa-back-btn" onClick={() => window.history.back()} title="Back">
              <ArrowLeft size={20} />
            </button>
            <div
              className="wa-room-number-avatar"
              onClick={() => setShowInfoDrawer(!showInfoDrawer)}
              style={{ cursor: 'pointer' }}
            >
              {roomNumber}
            </div>
            <div className="wa-header-info" onClick={() => setShowInfoDrawer(!showInfoDrawer)} style={{ cursor: 'pointer' }}>
              <h2 className="wa-header-title">{hotelName}</h2>
              <div className="wa-header-subtitle">
                <span className="wa-online-dot"></span>
                <span>Room {roomNumber} • Reception Online</span>
              </div>
            </div>
          </div>

          <div className="wa-header-actions">
            <button onClick={startVoiceCall} className="wa-header-icon-btn" title="Call Reception Desk">
              <Phone size={19} />
            </button>
            <button onClick={() => setShowInfoDrawer(!showInfoDrawer)} className="wa-header-icon-btn" title="Room Information & Wi-Fi">
              <Info size={19} />
            </button>
            <button onClick={() => setShowInfoDrawer(!showInfoDrawer)} className="wa-header-icon-btn" title="More Options">
              <MoreVertical size={19} />
            </button>
          </div>
        </header>

        {/* MAIN BODY */}
        <div className="wa-main-body">

          {/* CHAT MESSAGES FEED */}
          <main ref={chatFeedRef} className="wa-chat-feed">

            {/* ROOM OCCUPANCY & STAY STATUS BANNER */}
            {roomOccupancy && (
              <div style={{
                margin: '0 12px 12px 12px',
                padding: '10px 14px',
                borderRadius: '12px',
                display: 'flex',
                alignItems: 'center',
                justify: 'space-between',
                fontSize: '13px',
                fontWeight: 600,
                backgroundColor: roomOccupancy.isOccupied ? 'rgba(16, 185, 129, 0.12)' : 'rgba(245, 158, 11, 0.12)',
                border: roomOccupancy.isOccupied ? '1px solid rgba(16, 185, 129, 0.3)' : '1px solid rgba(245, 158, 11, 0.3)',
                color: roomOccupancy.isOccupied ? '#10b981' : '#f59e0b',
              }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                  <span style={{ width: '8px', height: '8px', borderRadius: '50%', backgroundColor: roomOccupancy.isOccupied ? '#10b981' : '#f59e0b' }}></span>
                  <span>
                    {roomOccupancy.isOccupied
                      ? `Active Stay • Guest: ${roomOccupancy.checkIn?.guest_name || 'Checked-In'}`
                      : `Room ${roomNumber} • Available / Unoccupied`}
                  </span>
                </div>
                <span style={{ fontSize: '11px', opacity: 0.8 }}>
                  {roomOccupancy.isOccupied ? 'Session Isolated' : 'New Session'}
                </span>
              </div>
            )}

            {/* RESPONSE TIME SUB-BANNER */}
            <div className="wa-response-banner">
              <div className="wa-response-icon">
                <Sparkles size={18} />
              </div>
              <div className="wa-response-text">
                <span className="wa-response-title">We typically reply in a few minutes</span>
                <span className="wa-response-sub">24/7 Service</span>
              </div>
            </div>

            {/* DATE DIVIDER */}
            <div className="wa-date-divider">Today</div>

            {/* ROOM AVAILABLE / NO CHECKIN BOOKING BANNER */}
            {room && room.is_checked_in === false && (
              <div className="wa-no-checkin-card">
                <div className="wa-no-checkin-badge">🛎️ Room {roomNumber} Available</div>
                <h3 className="wa-no-checkin-title">Welcome to {hotelName}</h3>
                <p className="wa-no-checkin-desc">
                  Room <strong>{roomNumber}</strong> ({room?.room_type || 'Standard Room'}) is currently available for check-in & booking.
                </p>

                <div className="wa-no-checkin-actions">
                  <button onClick={startVoiceCall} className="wa-no-checkin-btn primary">
                    <Phone size={15} /> Call Reception Desk
                  </button>
                  <button
                    onClick={() => {
                      setDetails(`Hello Reception, I am at Room ${roomNumber} and would like to book / check-in to this room.`);
                      if (detailsInputRef.current) detailsInputRef.current.focus();
                    }}
                    className="wa-no-checkin-btn secondary"
                  >
                    <ConciergeBell size={15} /> Request Booking
                  </button>
                </div>
              </div>
            )}

            {/* UNIFIED MESSAGES & CARDS */}
            {unifiedFeed.map(item => {
              if (item.kind === 'food_catalog_carousel') {
                return (
                  <div key={item.id} className="wa-bubble-row staff" style={{ flexDirection: 'column', alignItems: 'flex-start' }}>
                    <div style={{ display: 'flex', alignItems: 'flex-end', gap: '8px', width: '100%' }}>
                      <div className="wa-room-number-bubble-avatar">{roomNumber}</div>
                      <div className="wa-bubble staff">
                        Great choice! 🍳<br />Here are our breakfast options:
                        <div className="wa-bubble-timestamp">09:31</div>
                      </div>
                    </div>

                    {/* HORIZONTAL FOOD CARDS CAROUSEL INSIDE THREAD */}
                    <div className="wa-food-cards-container">
                      {dynamicFoodMenu.map(food => {
                        const isAdded = selectedRequests.some(r => r.title === food.title);
                        return (
                          <div key={food.id} className="wa-chat-food-card">
                            <img src={food.image_url} alt={food.title} className="wa-chat-food-img" />
                            <div className="wa-chat-food-title">{food.title}</div>
                            <div className="wa-chat-food-price">{food.price_formatted}</div>
                            <button
                              onClick={() => toggleSelectedRequest(food)}
                              className={`wa-chat-food-add-btn ${isAdded ? 'added' : ''}`}
                            >
                              <Plus size={14} /> {isAdded ? 'Added' : 'Add'}
                            </button>
                          </div>
                        );
                      })}
                    </div>
                  </div>
                );
              }

              if (item.kind === 'service_request') {
                const titleLower = (item.title || '').toLowerCase();
                const detailsLower = (item.details || '').toLowerCase();

                const isFoodRequest = titleLower.includes('food') ||
                  titleLower.includes('break') ||
                  titleLower.includes('burg') ||
                  titleLower.includes('pizz') ||
                  titleLower.includes('drink') ||
                  titleLower.includes('juic') ||
                  titleLower.includes('cake') ||
                  titleLower.includes('coffee') ||
                  titleLower.includes('tea') ||
                  titleLower.includes('meal') ||
                  titleLower.includes('snack') ||
                  (item.requestNumber || '').startsWith('FO-');

                const st = (item.status || '').toLowerCase();
                const isAccepted = st === 'accepted';
                const isPreparing = st === 'preparing';
                const isReady = st === 'ready' || st === 'in_progress';
                const isDelivering = st === 'delivering' || st === 'on_the_way';
                const isDelivered = st === 'delivered' || st === 'completed' || st === 'served';
                const isCancelled = st === 'cancelled';

                const stepPreparingActive = isAccepted || isPreparing || isReady || isDelivering || isDelivered;
                const stepOnTheWayActive = isReady || isDelivering || isDelivered;
                const stepDeliveredActive = isDelivered;

                // Non-Food requests (Wi-Fi, Room Cleaning, Laundry, Towels, Maintenance)
                if (!isFoodRequest) {
                  let reqBadgeText = 'Received';
                  let reqBadgeStyle = { backgroundColor: 'rgba(56,189,248,0.15)', color: '#38bdf8', borderColor: 'rgba(56,189,248,0.4)' };

                  if (isReady || isPreparing || isAccepted) {
                    reqBadgeText = 'In Progress';
                    reqBadgeStyle = { backgroundColor: 'rgba(251,191,36,0.15)', color: '#fbbf24', borderColor: 'rgba(251,191,36,0.4)' };
                  } else if (isDelivered) {
                    reqBadgeText = 'Completed';
                    reqBadgeStyle = { backgroundColor: 'rgba(16,185,129,0.2)', color: '#10b981', borderColor: 'rgba(16,185,129,0.5)' };
                  } else if (isCancelled) {
                    reqBadgeText = 'Cancelled';
                    reqBadgeStyle = { backgroundColor: 'rgba(234,67,53,0.2)', color: '#ea4335', borderColor: 'rgba(234,67,53,0.5)' };
                  }

                  return (
                    <div key={item.id} className="wa-order-card">
                      <div className="wa-order-header-row">
                        <span className="wa-order-title">Request #{item.requestNumber}</span>
                        <span className="wa-order-badge" style={reqBadgeStyle}>
                          {reqBadgeText}
                        </span>
                      </div>

                      <div style={{ fontSize: '13px', fontWeight: 'bold', color: 'var(--wa-text-primary)', marginBottom: '4px' }}>
                        {item.title}
                      </div>
                      {item.details && (
                        <div style={{ fontSize: '12px', color: 'var(--wa-text-secondary)', marginBottom: '10px' }}>
                          {item.details}
                        </div>
                      )}

                      <div className="wa-order-steps-list">
                        <div className="wa-order-step-item active">
                          <div className="wa-order-step-icon">✓</div>
                          <span>Request Received</span>
                          <span className="wa-order-step-time">{item.timeStr}</span>
                        </div>

                        <div className={`wa-order-step-item ${stepPreparingActive ? 'active' : ''}`}>
                          <div className="wa-order-step-icon">{stepPreparingActive ? '✓' : ''}</div>
                          <span>Staff Notified</span>
                        </div>

                        <div className={`wa-order-step-item ${stepDeliveredActive ? 'active' : ''}`}>
                          <div className="wa-order-step-icon">{stepDeliveredActive ? '✓' : ''}</div>
                          <span>Service Completed</span>
                        </div>
                      </div>

                      <button
                        onClick={() => setSelectedOrderModal(item)}
                        className="wa-order-details-btn"
                      >
                        View Request Details
                      </button>
                    </div>
                  );
                }

                // Food Orders (Continental Breakfast, Pizza, Drinks, etc.)
                let badgeText = 'Confirmed';
                let badgeStyle = { backgroundColor: 'rgba(0,168,132,0.15)', color: '#00a884', borderColor: 'rgba(0,168,132,0.4)' };

                if (isAccepted) {
                  badgeText = 'Accepted';
                  badgeStyle = { backgroundColor: 'rgba(56,189,248,0.15)', color: '#38bdf8', borderColor: 'rgba(56,189,248,0.4)' };
                } else if (isPreparing) {
                  badgeText = 'Preparing';
                  badgeStyle = { backgroundColor: 'rgba(251,191,36,0.15)', color: '#fbbf24', borderColor: 'rgba(251,191,36,0.4)' };
                } else if (isReady || isDelivering) {
                  badgeText = 'On the way';
                  badgeStyle = { backgroundColor: 'rgba(168,85,247,0.15)', color: '#c084fc', borderColor: 'rgba(168,85,247,0.4)' };
                } else if (isDelivered) {
                  badgeText = 'Delivered';
                  badgeStyle = { backgroundColor: 'rgba(16,185,129,0.2)', color: '#10b981', borderColor: 'rgba(16,185,129,0.5)' };
                } else if (isCancelled) {
                  badgeText = 'Cancelled';
                  badgeStyle = { backgroundColor: 'rgba(234,67,53,0.2)', color: '#ea4335', borderColor: 'rgba(234,67,53,0.5)' };
                }

                return (
                  <div key={item.id} className="wa-order-card">
                    <div className="wa-order-header-row">
                      <span className="wa-order-title">Order #{item.requestNumber}</span>
                      <span className="wa-order-badge" style={badgeStyle}>
                        {badgeText}
                      </span>
                    </div>

                    <div className="wa-order-steps-list">
                      <div className="wa-order-step-item active">
                        <div className="wa-order-step-icon">✓</div>
                        <span>Order Received</span>
                        <span className="wa-order-step-time">{item.timeStr}</span>
                      </div>

                      <div className={`wa-order-step-item ${stepPreparingActive ? 'active' : ''}`}>
                        <div className="wa-order-step-icon">{stepPreparingActive ? '✓' : ''}</div>
                        <span>Preparing</span>
                      </div>

                      <div className={`wa-order-step-item ${stepOnTheWayActive ? 'active' : ''}`}>
                        <div className="wa-order-step-icon">{stepOnTheWayActive ? '✓' : ''}</div>
                        <span>On the way</span>
                      </div>

                      <div className={`wa-order-step-item ${stepDeliveredActive ? 'active' : ''}`}>
                        <div className="wa-order-step-icon">{stepDeliveredActive ? '✓' : ''}</div>
                        <span>Delivered</span>
                      </div>
                    </div>

                    <button
                      onClick={() => setSelectedOrderModal(item)}
                      className="wa-order-details-btn"
                    >
                      View Order Details
                    </button>
                  </div>
                );
              }

              // Chat Message Bubble
              const isGuest = item.senderType === 'guest';

              return (
                <div key={item.id} className={`wa-bubble-row ${isGuest ? 'guest' : 'staff'}`}>
                  {!isGuest && (
                    <div className="wa-room-number-bubble-avatar">{roomNumber}</div>
                  )}

                  <div className={`wa-bubble ${isGuest ? 'guest' : 'staff'}`}>
                    <div>{item.message}</div>
                    <div className={`wa-bubble-timestamp ${isGuest ? 'guest' : ''}`}>
                      {item.timeStr} {isGuest && <CheckCheck size={14} color="#34d399" style={{ marginLeft: '3px' }} />}
                    </div>
                  </div>
                </div>
              );
            })}
          </main>

          {/* ORDER DETAILS MODAL / BOTTOM SHEET */}
          {selectedOrderModal && (
            <div className="wa-food-sheet-overlay" onClick={() => setSelectedOrderModal(null)}>
              <div className="wa-food-sheet" onClick={e => e.stopPropagation()} style={{ padding: '20px' }}>
                <div className="wa-food-sheet-header">
                  <h3>📌 Order #{selectedOrderModal.requestNumber || selectedOrderModal.rawId}</h3>
                  <button
                    onClick={() => setSelectedOrderModal(null)}
                    style={{ background: 'none', border: 'none', color: 'var(--wa-text-secondary)', cursor: 'pointer' }}
                  >
                    <X size={20} />
                  </button>
                </div>

                <div style={{ display: 'flex', flexDirection: 'column', gap: '12px', marginTop: '8px' }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', backgroundColor: '#162228', padding: '10px 14px', borderRadius: '12px' }}>
                    <span style={{ fontSize: '13px', color: 'var(--wa-text-secondary)' }}>Status:</span>
                    <span className="wa-order-badge">{selectedOrderModal.statusLabel || selectedOrderModal.status || 'Confirmed'}</span>
                  </div>

                  <div className="wa-info-card" style={{ backgroundColor: '#162228' }}>
                    <strong style={{ color: 'var(--wa-primary)' }}>Order Item / Requested Service</strong>
                    <div style={{ fontSize: '14px', fontWeight: 'bold', color: '#ffffff', marginTop: '4px' }}>
                      {selectedOrderModal.title}
                    </div>
                    <div style={{ fontSize: '12px', color: 'var(--wa-text-secondary)', marginTop: '4px', lineHeight: 1.4 }}>
                      {selectedOrderModal.details}
                    </div>
                  </div>

                  <div className="wa-info-card" style={{ backgroundColor: '#162228' }}>
                    <strong style={{ color: 'var(--wa-info)' }}>Delivery & Room Information</strong>
                    <div style={{ fontSize: '12px', color: 'var(--wa-text-primary)', marginTop: '4px' }}>
                      📍 Location: <strong>Room {roomNumber}</strong>
                    </div>
                    <div style={{ fontSize: '12px', color: 'var(--wa-text-primary)', marginTop: '2px' }}>
                      👤 Guest Name: <strong>{knownGuestName || 'Guest'}</strong>
                    </div>
                    <div style={{ fontSize: '12px', color: 'var(--wa-text-primary)', marginTop: '2px' }}>
                      🕒 Placed At: {selectedOrderModal.timeStr || 'Today'}
                    </div>
                    <div style={{ fontSize: '12px', color: 'var(--wa-text-primary)', marginTop: '2px' }}>
                      ⏱️ Est. Delivery: 15–20 minutes
                    </div>
                    <div style={{ fontSize: '12px', color: 'var(--wa-text-primary)', marginTop: '2px' }}>
                      🛎️ Handled by: Reception & Kitchen
                    </div>
                  </div>

                  {selectedOrderModal.notes && (
                    <div className="wa-info-card" style={{ backgroundColor: '#162228', borderColor: 'var(--wa-primary)' }}>
                      <strong style={{ color: 'var(--wa-primary)' }}>💬 Note from Reception</strong>
                      <div style={{ fontSize: '12px', color: '#ffffff', marginTop: '4px' }}>
                        {selectedOrderModal.notes}
                      </div>
                    </div>
                  )}

                  <button
                    onClick={() => setSelectedOrderModal(null)}
                    className="wa-order-details-btn"
                    style={{ backgroundColor: 'var(--wa-primary)', color: '#ffffff', border: 'none', fontWeight: 800, padding: '12px 0', borderRadius: '16px', marginTop: '6px' }}
                  >
                    Close Details
                  </button>
                </div>
              </div>
            </div>
          )}

        </div>

        {/* SMART LUXURY FOOD & DRINKS MENU BOTTOM SHEET MODAL */}
        {showFoodMenuSheet && (
          <div className="wa-food-sheet-overlay" onClick={() => setShowFoodMenuSheet(false)}>
            <div className="wa-food-sheet" onClick={e => e.stopPropagation()}>
              <div className="wa-sheet-drag-handle" onClick={() => setShowFoodMenuSheet(false)} />

              <div className="wa-food-sheet-header">
                <h3>
                  <span>✨</span> Gourmet Room Service Menu
                  <span style={{ fontSize: '12px', fontWeight: 600, color: 'var(--wa-primary)', backgroundColor: 'rgba(0,168,132,0.15)', padding: '2px 8px', borderRadius: '12px', marginLeft: 'auto', marginRight: '8px' }}>
                    {filteredFoodItems.length} items
                  </span>
                </h3>
                <button
                  onClick={() => setShowFoodMenuSheet(false)}
                  style={{ background: 'none', border: 'none', color: 'var(--wa-text-secondary)', cursor: 'pointer' }}
                >
                  <X size={20} />
                </button>
              </div>

              {/* CATEGORY FILTER TABS */}
              <div className="wa-food-tabs">
                <button className={`wa-food-tab ${foodTab === 'all' ? 'active' : ''}`} onClick={() => setFoodTab('all')}>All Items</button>
                <button className={`wa-food-tab ${foodTab === 'breakfast' ? 'active' : ''}`} onClick={() => setFoodTab('breakfast')}>🍳 Breakfast</button>
                <button className={`wa-food-tab ${foodTab === 'mains' ? 'active' : ''}`} onClick={() => setFoodTab('mains')}>🍔 Meals & Pizza</button>
                <button className={`wa-food-tab ${foodTab === 'drinks' ? 'active' : ''}`} onClick={() => setFoodTab('drinks')}>🥤 Drinks & Coffee</button>
                <button className={`wa-food-tab ${foodTab === 'snacks' ? 'active' : ''}`} onClick={() => setFoodTab('snacks')}>🍰 Desserts & Snacks</button>
              </div>

              {/* SMART FOOD ITEMS LIST */}
              <div className="wa-food-items-list">
                {filteredFoodItems.map(item => {
                  const isAdded = selectedRequests.some(req => req.title === item.title);
                  return (
                    <div key={item.id} className="wa-smart-food-card">
                      {item.image_url ? (
                        <img src={item.image_url} alt={item.title} className="wa-smart-food-img" />
                      ) : (
                        <div className="wa-smart-food-icon-placeholder">
                          {item.icon || '🍽️'}
                        </div>
                      )}

                      <div className="wa-smart-food-info">
                        <div className="wa-smart-food-title">
                          <span>{item.icon}</span> {item.title}
                        </div>
                        <div className="wa-smart-food-desc">{item.detail}</div>
                        <div className="wa-smart-food-meta">
                          <span className="wa-smart-food-price">{item.price_formatted}</span>
                          {item.prep_time && (
                            <span className="wa-smart-food-prep">⏱️ {item.prep_time}</span>
                          )}
                        </div>
                      </div>

                      <button
                        onClick={() => toggleSelectedRequest(item)}
                        className={`wa-smart-food-add-btn ${isAdded ? 'added' : ''}`}
                      >
                        {isAdded ? '✓ Added' : '+ Add'}
                      </button>
                    </div>
                  );
                })}
              </div>

              {/* FLOATING ORDER CONFIRMATION SUMMARY BAR */}
              {selectedRequests.length > 0 && (
                <div style={{ paddingTop: '8px', borderTop: '1px solid var(--wa-border)' }}>
                  <button
                    onClick={() => {
                      setShowFoodMenuSheet(false);
                      submitRequest();
                    }}
                    style={{
                      width: '100%',
                      background: 'linear-gradient(135deg, #00a884 0%, #005c4b 100%)',
                      color: '#ffffff',
                      border: 'none',
                      borderRadius: '16px',
                      padding: '12px 16px',
                      fontSize: '14px',
                      fontWeight: 800,
                      cursor: 'pointer',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'space-between',
                      boxShadow: '0 4px 16px rgba(0, 168, 132, 0.4)'
                    }}
                  >
                    <span>🛒 Place Order ({selectedRequests.length} items)</span>
                    <span>Send to Reception →</span>
                  </button>
                </div>
              )}
            </div>
          </div>
        )}

        {/* BOTTOM ACTION & COMPOSER FOOTER WRAPPER */}
        <div className="wa-footer-wrapper">

          {/* QUICK SERVICE CAROUSEL CHIPS */}
          <div className="wa-chips-carousel" aria-label="Quick service requests">
            <button
              onClick={() => setShowFoodMenuSheet(true)}
              className="wa-chip-btn food-menu-trigger"
            >
              <span>🍽️ Food & Drinks Menu</span>
            </button>
          </div>

          {/* SELECTED CHIPS BADGES */}
          {selectedRequests.length > 0 && (
            <div className="wa-selected-bar">
              <span style={{ fontSize: '11px', color: 'var(--wa-text-secondary)', fontWeight: 600 }}>Selected ({selectedCount}):</span>
              {selectedRequests.map(req => (
                <span key={buildRequestKey(req)} className="wa-selected-badge">
                  {req.title}
                  <button onClick={() => toggleSelectedRequest(req)} style={{ background: 'none', border: 'none', color: '#ffffff', cursor: 'pointer', padding: 0 }}>
                    <X size={12} />
                  </button>
                </span>
              ))}
            </div>
          )}

          {/* WHATSAPP COMPOSER ROW */}
          <div className="wa-composer-wrapper">
            <button className="wa-attach-btn" title="Attachment">
              <Paperclip size={20} />
            </button>

            <div className="wa-input-pill">
              <input
                ref={detailsInputRef}
                type="text"
                value={details}
                onChange={e => setDetails(e.target.value)}
                onKeyDown={e => {
                  if (e.key === 'Enter') {
                    e.preventDefault();
                    submitRequest();
                  }
                }}
                placeholder={selectedCount > 0 ? `Details for ${selectedRequests.map(r => r.title).join(' + ')}...` : "Type a message..."}
                className="wa-input-field"
              />
              <button className="wa-emoji-btn" title="Emoji">
                <Smile size={20} />
              </button>
            </div>

            <button
              onClick={submitRequest}
              className="wa-action-btn"
              title={details.trim() || selectedCount > 0 ? "Send Message" : "Voice Note"}
            >
              {details.trim() || selectedCount > 0 ? <Send size={20} /> : <Mic size={22} />}
            </button>
          </div>

        </div>

      </div>
    </div>
  );
}
