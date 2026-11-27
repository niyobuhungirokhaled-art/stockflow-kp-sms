import React, { useState, useEffect, useRef } from "react";
import { Link, useParams } from "react-router-dom";
import { Room, RoomEvent } from "livekit-client";
import { ArrowLeft, Phone, PhoneOff, Mic, MicOff, Volume2, VolumeX, MoreVertical, Paperclip, Smile, Send, CheckCheck, Trash2, Package, X } from "lucide-react";
import toast from "react-hot-toast";
import { getGuestSessionId, shopApi } from "../services/api";
import echo from "../services/echo";

const QUICK_REPLIES = [
    { id: 1, text: "👍 Great, thanks!" },
    { id: 2, text: "📦 I'll order now" },
    { id: 3, text: "😊 Thank you" },
];

export default function ChatDetailsPage() {
    const { id } = useParams();
    const [message, setMessage] = useState("");
    const [messages, setMessages] = useState([]);
    const [chatDetails, setChatDetails] = useState(null);
    const [loading, setLoading] = useState(true);
    const [showProductsModal, setShowProductsModal] = useState(false);
    const [products, setProducts] = useState([]);
    const [loadingProducts, setLoadingProducts] = useState(false);
    const [searchQuery, setSearchQuery] = useState("");
    const [activeDropdown, setActiveDropdown] = useState(null);
    const [replyingTo, setReplyingTo] = useState(null);
    const [showCustomerForm, setShowCustomerForm] = useState(false);
    const [customerForm, setCustomerForm] = useState({ name: "", phone: "", email: "" });
    const [submittingCustomer, setSubmittingCustomer] = useState(false);
    const messagesEndRef = useRef(null);

    // Voice Call States
    const [callStatus, setCallStatus] = useState(null); // null, 'ringing', 'connecting', 'connected', 'ended', 'declined', 'cancelled', 'failed'
    const [currentCall, setCurrentCall] = useState(null);
    const [callTimer, setCallTimer] = useState(0);
    const [isMuted, setIsMuted] = useState(false);
    const [speakerEnabled, setSpeakerEnabled] = useState(true);
    const [audioElements, setAudioElements] = useState([]);

    const joiningCallRef = useRef(null);
    const livekitRoomRef = useRef(null);
    const ringbackIntervalRef = useRef(null);
    const timerIntervalRef = useRef(null);

    const guestSessionId = getGuestSessionId();

    const scrollToBottom = () => {
        if (messagesEndRef.current) {
            messagesEndRef.current.scrollIntoView({ behavior: "auto", block: "end" });
        }
    };

    // Ringback sound generator via Web Audio API
    const playOutgoingRingback = () => {
        if (ringbackIntervalRef.current) return;
        ringbackIntervalRef.current = setInterval(() => {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = "sine";
                osc.frequency.setValueAtTime(440, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(480, ctx.currentTime + 0.5);
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 1.2);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 1.2);
            } catch (e) {
                console.warn("Ringback sound error:", e);
            }
        }, 2000);
    };

    const stopOutgoingRingback = () => {
        if (ringbackIntervalRef.current) {
            clearInterval(ringbackIntervalRef.current);
            ringbackIntervalRef.current = null;
        }
    };

    const handleLocalCallTeardown = (finalStatus) => {
        stopOutgoingRingback();

        if (timerIntervalRef.current) {
            clearInterval(timerIntervalRef.current);
            timerIntervalRef.current = null;
        }

        if (livekitRoomRef.current) {
            try { livekitRoomRef.current.disconnect(); } catch (e) {}
            livekitRoomRef.current = null;
        }

        audioElements.forEach(el => {
            try {
                el.pause();
                el.srcObject = null;
                el.remove();
            } catch (e) {}
        });
        setAudioElements([]);

        joiningCallRef.current = null;
        setCallStatus(finalStatus);

        setTimeout(() => {
            setCallStatus(null);
            setCurrentCall(null);
            setCallTimer(0);
            setIsMuted(false);
        }, 2500);
    };

    const connectToLiveKit = async (token, livekitUrl, roomName, callUuid) => {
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
                    el.play?.().catch(() => {});
                    setAudioElements(prev => [...prev, el]);
                }
            });

            room.on(RoomEvent.Disconnected, () => {
                handleLocalCallTeardown('ended');
            });

            await room.connect(livekitUrl, token);
            try {
                await room.localParticipant.setMicrophoneEnabled(true);
            } catch (micErr) {
                console.warn("Microphone enable error:", micErr);
            }

            setCallStatus('connected');
            setCallTimer(0);
            if (timerIntervalRef.current) clearInterval(timerIntervalRef.current);
            timerIntervalRef.current = setInterval(() => {
                setCallTimer(prev => prev + 1);
            }, 1000);

        } catch (err) {
            joiningCallRef.current = null;
            console.error("LiveKit connection error:", err);
            handleLocalCallTeardown('failed');
        }
    };

    const joinAcceptedCall = async (callUuid) => {
        if (!callUuid || joiningCallRef.current === callUuid || callStatus === 'connected') return;

        joiningCallRef.current = callUuid;
        setCallStatus('connecting');
        stopOutgoingRingback();

        try {
            const tokenData = await shopApi.getGuestCallToken(callUuid, customerForm.name || 'Guest');
            if (!tokenData.success || !tokenData.token) {
                throw new Error(tokenData.message || 'Unable to get call token.');
            }

            const livekitUrl = tokenData.livekit_url || 'ws://169.58.74.71:1520';
            await connectToLiveKit(tokenData.token, livekitUrl, tokenData.livekit_room_name, callUuid);
        } catch (err) {
            joiningCallRef.current = null;
            console.error("Join call error:", err);
            handleLocalCallTeardown('failed');
            toast.error("Failed to connect call: " + err.message);
        }
    };

    const handleStartCall = async () => {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            stream.getTracks().forEach(track => track.stop());
        } catch (e) {
            toast.error("Microphone permission is required to start a call.");
            return;
        }

        setCallStatus('ringing');
        playOutgoingRingback();

        try {
            const data = await shopApi.initiateGuestCall(id);
            if (data.success && data.call) {
                setCurrentCall(data.call);
            } else {
                throw new Error(data.message || 'Call failed to initiate.');
            }
        } catch (err) {
            stopOutgoingRingback();
            setCallStatus(null);
            toast.error(err.message || "Failed to start call.");
        }
    };

    const cancelActiveCall = async () => {
        if (currentCall) {
            try {
                await shopApi.cancelGuestCall(currentCall.uuid);
            } catch (e) {}
        }
        handleLocalCallTeardown('cancelled');
    };

    const endActiveCall = async () => {
        if (currentCall) {
            try {
                await shopApi.endGuestCall(currentCall.uuid);
            } catch (e) {}
        }
        handleLocalCallTeardown('ended');
    };

    const toggleMute = () => {
        if (livekitRoomRef.current && livekitRoomRef.current.localParticipant) {
            const nextMute = !isMuted;
            livekitRoomRef.current.localParticipant.setMicrophoneEnabled(!nextMute);
            setIsMuted(nextMute);
        }
    };

    const toggleSpeaker = () => {
        const nextSpeaker = !speakerEnabled;
        setSpeakerEnabled(nextSpeaker);
        audioElements.forEach(el => {
            el.volume = nextSpeaker ? 1 : 0;
            el.muted = !nextSpeaker;
        });
    };

    useEffect(() => {
        // Fetch existing messages and chat details
        const fetchMessages = async () => {
            try {
                const [chatRes, messagesRes] = await Promise.all([
                    shopApi.getEcommerceChat(id).catch(() => null),
                    shopApi.getEcommerceChatMessages(id)
                ]);
                
                if (chatRes) {
                    setChatDetails(chatRes);
                    if (!chatRes.customer_id) {
                        setShowCustomerForm(true);
                    }
                }

                setMessages(messagesRes);
            } catch (error) {
                console.error("Error fetching messages:", error);
            } finally {
                setLoading(false);
            }
        };

        fetchMessages();

        // Listen for chat messages and voice calls via Echo
        const channel = echo.channel(`ecommerce-chat.${id}`);
        channel.listen('.EcommerceMessageSent', (data) => {
            console.log("New message received via WebSocket:", data);
            setMessages((prev) => {
                if (prev.some(m => m.id === data.id)) return prev;
                return [...prev, data];
            });
        });
        channel.listen('.EcommerceMessageDeleted', (data) => {
            setMessages((prev) => prev.filter(m => m.id !== data.id));
        });

        // Voice call listeners on conversation channel
        channel.listen('.VoiceCallAnswered', (data) => {
            console.log("Voice call answered:", data);
            joinAcceptedCall(data.call_uuid || data.uuid);
        });
        channel.listen('VoiceCallAnswered', (data) => {
            console.log("Voice call answered:", data);
            joinAcceptedCall(data.call_uuid || data.uuid);
        });
        channel.listen('.VoiceCallEnded', () => handleLocalCallTeardown('ended'));
        channel.listen('VoiceCallEnded', () => handleLocalCallTeardown('ended'));
        channel.listen('.VoiceCallDeclined', () => handleLocalCallTeardown('declined'));
        channel.listen('VoiceCallDeclined', () => handleLocalCallTeardown('declined'));
        channel.listen('.VoiceCallCancelled', () => handleLocalCallTeardown('cancelled'));
        channel.listen('VoiceCallCancelled', () => handleLocalCallTeardown('cancelled'));

        return () => {
            channel.stopListening('.EcommerceMessageSent');
            channel.stopListening('.EcommerceMessageDeleted');
            channel.stopListening('.VoiceCallAnswered');
            channel.stopListening('.VoiceCallEnded');
            channel.stopListening('.VoiceCallDeclined');
            channel.stopListening('.VoiceCallCancelled');
            echo.leaveChannel(`ecommerce-chat.${id}`);
        };
    }, [id]);

    useEffect(() => {
        if (!chatDetails?.uuid) return;

        // Listen on guest call channel
        const guestChannel = echo.channel(`guest-call.${chatDetails.uuid}.${guestSessionId}`);
        guestChannel.listen('.VoiceCallAnswered', (data) => {
            joinAcceptedCall(data.call_uuid || data.uuid);
        });
        guestChannel.listen('VoiceCallAnswered', (data) => {
            joinAcceptedCall(data.call_uuid || data.uuid);
        });
        guestChannel.listen('.VoiceCallEnded', () => handleLocalCallTeardown('ended'));
        guestChannel.listen('VoiceCallEnded', () => handleLocalCallTeardown('ended'));
        guestChannel.listen('.VoiceCallDeclined', () => handleLocalCallTeardown('declined'));
        guestChannel.listen('VoiceCallDeclined', () => handleLocalCallTeardown('declined'));

        return () => {
            echo.leaveChannel(`guest-call.${chatDetails.uuid}.${guestSessionId}`);
        };
    }, [chatDetails?.uuid, guestSessionId]);

    useEffect(() => {
        scrollToBottom();
    }, [messages]);

    const handleDeleteMessage = async (messageId) => {
        const prevMessages = [...messages];
        setMessages((prev) => prev.filter(m => m.id !== messageId));
        try {
            await shopApi.deleteEcommerceChatMessage(id, messageId);
            toast.success("Message deleted");
        } catch (error) {
            toast.error("Failed to delete message");
            setMessages(prevMessages);
        }
    };

    const handleOpenProducts = async () => {
        setShowProductsModal(true);
        if (products.length === 0) {
            setLoadingProducts(true);
            try {
                const res = await shopApi.getChatProducts(id);
                setProducts(res);
            } catch (err) {
                toast.error("Failed to load products");
            } finally {
                setLoadingProducts(false);
            }
        }
    };

    const handleSendProduct = (product) => {
        let imageUrl = product.image_url || product.image || (product.descriptions?.[0]?.image) || null;
        if (!imageUrl) {
            toast.error("This product doesn't have an image to attach");
            return;
        }

        const host = import.meta.env.VITE_BACKEND_URL || "https://stockflow.world";
        if (imageUrl && !imageUrl.startsWith('http')) {
            imageUrl = `${host}${imageUrl.startsWith('/storage') ? '' : '/storage/'}${imageUrl.replace(/^storage\//, '')}`;
        }

        setShowProductsModal(false);
        handleSendMessage(null, `I am interested in: ${product.name || product.descriptions?.[0]?.title}`, imageUrl);
    };

    const handleSendMessage = async (e, textOverride = null, attachmentUrl = null) => {
        if (e) e.preventDefault();

        const textToSend = textOverride || message;
        if (!textToSend.trim() && !attachmentUrl) return;

        // Optimistic UI update
        const tempId = Date.now();
        const optimisticMessage = {
            id: tempId,
            sender_type: "customer",
            message: textToSend,
            attachment_url: attachmentUrl,
            created_at: new Date().toISOString(),
            isSending: true,
        };

        setMessages((prev) => [...prev, optimisticMessage]);
        if (!textOverride) setMessage("");
        setReplyingTo(null);

        try {
            const res = await shopApi.sendEcommerceChatMessage(id, textToSend, attachmentUrl);
            setMessages((prev) => prev.map((msg) => msg.id === tempId ? res : msg));
        } catch (error) {
            console.error("Error sending message:", error);
            toast.error("Failed to send: " + error.message);
            setMessages((prev) => prev.filter((msg) => msg.id !== tempId));
        }
    };

    const handleSubmitCustomer = async (e) => {
        e.preventDefault();
        if (!customerForm.name.trim()) {
            toast.error("Name is required");
            return;
        }

        setSubmittingCustomer(true);
        try {
            await shopApi.updateEcommerceChatCustomer(id, customerForm);
            setShowCustomerForm(false);
            toast.success("Details saved successfully");
        } catch (error) {
            toast.error("Failed to save details: " + (error.response?.data?.message || error.message));
        } finally {
            setSubmittingCustomer(false);
        }
    };

    const formatTime = (isoString) => {
        if (!isoString) return "";
        return new Date(isoString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    };

    const formatTimer = (seconds) => {
        const m = Math.floor(seconds / 60);
        const s = seconds % 60;
        return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
    };

    return (
        <div className="fixed inset-0 bg-slate-100/50 flex justify-center w-full h-[100dvh] overflow-hidden">
            <div className="flex flex-col bg-white text-slate-900 font-sans w-full max-w-2xl h-full shadow-sm relative border-x border-slate-200/60">
                {/* Header */}
                <header className="flex-shrink-0 sticky top-0 z-20 bg-white border-b border-slate-100 flex items-center justify-between px-3 h-16 shadow-sm">
                    <div className="flex items-center gap-3">
                        <Link to="/chats" className="w-10 h-10 flex items-center justify-center text-slate-600 rounded-full hover:bg-slate-50 transition">
                            <ArrowLeft size={22} />
                        </Link>

                        <div className="flex items-center gap-3">
                            <div className="relative">
                                <div className="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center text-green-700 font-bold border border-slate-200">
                                    {chatDetails?.branch?.name ? chatDetails.branch.name.charAt(0) : "S"}
                                </div>
                            </div>
                            <div>
                                <h2 className="font-bold text-[15px]">{chatDetails?.branch?.name || "Storefront Chat"}</h2>
                                <div className="flex items-center gap-1.5 text-xs text-slate-500 font-medium">
                                    <div className="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                                    Live Chat
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="flex items-center gap-1">
                        {/* Voice Call Button */}
                        <button 
                            onClick={handleStartCall}
                            disabled={Boolean(callStatus)}
                            className="w-10 h-10 flex items-center justify-center text-green-600 bg-green-50 rounded-full hover:bg-green-100 active:scale-95 transition border border-green-200/60"
                            title="Call Storefront Staff"
                        >
                            <Phone size={18} />
                        </button>

                        <button className="w-10 h-10 flex items-center justify-center text-slate-600 rounded-full hover:bg-slate-50 transition">
                            <MoreVertical size={20} />
                        </button>
                    </div>
                </header>

                {/* Main Chat Area */}
                <main className="flex-1 overflow-y-auto bg-slate-50 pb-4">
                    <div className="flex justify-center my-4">
                        <span className="px-3 py-1 bg-white border border-slate-100 rounded-full text-[11px] font-semibold text-slate-400 shadow-sm">
                            Conversation started
                        </span>
                    </div>

                    {/* Chat Bubbles */}
                    <div className="px-4 space-y-4">
                        {loading ? (
                            <div className="text-center text-xs text-slate-400 py-4">Loading messages...</div>
                        ) : messages.length === 0 ? (
                            <div className="text-center text-xs text-slate-400 py-4">No messages yet. Send a message to start!</div>
                        ) : (
                            messages.map((msg) => {
                                const isCustomer = msg.sender_type === 'customer';
                                return (
                                    <div key={msg.id} className={`flex flex-col w-full ${isCustomer ? 'items-end' : 'items-start'}`}>
                                        <div className="flex items-center gap-1.5 mb-1">
                                            {!isCustomer && <span className="text-[11px] font-semibold text-slate-700">{msg.staff_name || 'Staff'}</span>}
                                            <span className="text-[10px] font-medium text-slate-400">{formatTime(msg.created_at)}</span>
                                        </div>
                                        <div 
                                            className={`px-4 py-3 rounded-2xl text-[13px] leading-relaxed max-w-[85%] shadow-sm relative group cursor-pointer ${isCustomer
                                                ? 'bg-green-50 border border-green-100 rounded-tr-sm text-slate-800'
                                                : 'bg-white border border-slate-100 rounded-tl-sm text-slate-800'
                                            }`}
                                            onClick={() => setActiveDropdown(activeDropdown === msg.id ? null : msg.id)}
                                        >
                                            {msg.attachment_url && (
                                                <div className="mb-2 rounded-xl overflow-hidden border border-black/5 bg-white">
                                                    <img src={msg.attachment_url} alt="Attached product" className="w-full h-auto max-h-48 object-cover" />
                                                </div>
                                            )}
                                            {msg.message}
                                            
                                            {isCustomer && (
                                                <div className="flex justify-end items-center mt-1">
                                                    <CheckCheck size={14} className={msg.isSending ? "text-slate-300" : "text-green-600"} />
                                                </div>
                                            )}

                                            {/* Dropdown Menu */}
                                            {activeDropdown === msg.id && (
                                                <div className={`absolute top-8 ${isCustomer ? 'right-0' : 'left-0'} w-40 bg-white rounded-xl shadow-xl border border-slate-100 z-10 overflow-hidden py-1`}>
                                                    <button 
                                                        onClick={(e) => {
                                                            e.stopPropagation();
                                                            setReplyingTo(msg);
                                                            setActiveDropdown(null);
                                                        }}
                                                        className="w-full text-left px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition"
                                                    >
                                                        Reply
                                                    </button>
                                                    {isCustomer && (
                                                        <button 
                                                            onClick={(e) => {
                                                                e.stopPropagation();
                                                                handleDeleteMessage(msg.id);
                                                                setActiveDropdown(null);
                                                            }}
                                                            className="w-full text-left px-4 py-2.5 text-sm text-red-500 hover:bg-red-50 transition flex items-center gap-2"
                                                        >
                                                            <Trash2 size={14} /> Delete
                                                        </button>
                                                    )}
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                );
                            })
                        )}
                        <div ref={messagesEndRef} />
                    </div>
                </main>

                {/* Quick Replies & Input */}
                <div className="flex-shrink-0 bg-white border-t border-slate-100">
                    {/* Reply Indicator */}
                    {replyingTo && (
                        <div className="flex items-center justify-between px-4 py-2.5 bg-slate-50 border-b border-slate-100">
                            <div className="flex-1 min-w-0 border-l-4 border-green-500 pl-3">
                                <p className="text-xs font-bold text-green-600">{replyingTo.sender_type === 'customer' ? 'You' : 'Staff'}</p>
                                <p className="text-xs text-slate-600 truncate">{replyingTo.message || "Photo"}</p>
                            </div>
                            <button onClick={() => setReplyingTo(null)} className="p-2 text-slate-400 hover:text-slate-600 rounded-full hover:bg-slate-200 transition">
                                <X size={16} />
                            </button>
                        </div>
                    )}
                    
                    {/* Quick Replies */}
                    <div className="flex gap-2 overflow-x-auto no-scrollbar px-3 py-3">
                        {QUICK_REPLIES.map(reply => (
                            <button
                                key={reply.id}
                                onClick={() => handleSendMessage(null, reply.text)}
                                className="flex-shrink-0 px-3.5 py-1.5 bg-white border border-slate-200 rounded-full text-[12px] font-semibold text-slate-700 hover:bg-slate-50 transition shadow-sm"
                            >
                                {reply.text}
                            </button>
                        ))}
                    </div>

                    {/* Input Area */}
                    <form onSubmit={handleSendMessage} className="px-3 pb-3">
                        <div className="flex items-end gap-2">
                            <button type="button" onClick={handleOpenProducts} className="flex-shrink-0 w-11 h-11 flex items-center justify-center text-slate-400 border border-slate-200 rounded-full hover:bg-slate-50 transition" title="Attach Product">
                                <Package size={20} strokeWidth={1.5} />
                            </button>

                            <div className="flex-1 min-h-[44px] bg-white border border-slate-200 rounded-3xl flex items-center px-4 relative focus-within:border-green-500 focus-within:ring-1 focus-within:ring-green-500 transition-all">
                                <input
                                    type="text"
                                    placeholder="Type a message..."
                                    value={message}
                                    onChange={(e) => setMessage(e.target.value)}
                                    className="w-full h-full py-3 text-[16px] outline-none bg-transparent pr-8"
                                />
                                <button type="button" className="absolute right-3 text-slate-400 hover:text-slate-600 transition">
                                    <Smile size={20} />
                                </button>
                            </div>

                            <button type="submit" disabled={!message.trim()} className={`flex-shrink-0 w-11 h-11 rounded-full flex items-center justify-center shadow-md transition ${message.trim() ? "bg-green-600 shadow-green-600/30 text-white" : "bg-green-600/50 text-white"}`}>
                                <Send size={18} className="mr-0.5 mt-0.5" />
                            </button>
                        </div>
                    </form>
                </div>

                {/* Products Modal */}
                {showProductsModal && (
                    <div className="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/40 backdrop-blur-xs p-0 sm:p-4">
                        <div className="w-full sm:max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl flex flex-col max-h-[80vh] overflow-hidden border border-slate-100 animate-in slide-in-from-bottom duration-200">
                            <div className="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                                <div>
                                    <h3 className="font-bold text-base text-slate-800">Attach Product</h3>
                                    <p className="text-xs text-slate-400">Select a product to share with staff</p>
                                </div>
                                <button onClick={() => setShowProductsModal(false)} className="w-8 h-8 rounded-full flex items-center justify-center text-slate-400 hover:bg-slate-200/50 transition">
                                    <X size={18} />
                                </button>
                            </div>
                            
                            <div className="p-3 border-b border-slate-100">
                                <input
                                    type="text"
                                    placeholder="Search products..."
                                    value={searchQuery}
                                    onChange={(e) => setSearchQuery(e.target.value)}
                                    className="w-full bg-slate-100 border border-slate-200/60 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-green-500 focus:bg-white transition"
                                />
                            </div>

                            <div className="flex-1 overflow-y-auto p-3 space-y-2">
                                {loadingProducts ? (
                                    <div className="text-center py-8 text-xs text-slate-400">Loading shop products...</div>
                                ) : products.length === 0 ? (
                                    <div className="text-center py-8 text-xs text-slate-400">No products found for this shop.</div>
                                ) : (
                                    products
                                        .filter(p => (p.name || p.descriptions?.[0]?.title || "").toLowerCase().includes(searchQuery.toLowerCase()))
                                        .map((p) => {
                                            let img = p.image_url || p.image || p.descriptions?.[0]?.image;
                                            if (img && !img.startsWith('http')) {
                                                const host = import.meta.env.VITE_BACKEND_URL || "https://stockflow.world";
                                                img = `${host}${img.startsWith('/storage') ? '' : '/storage/'}${img.replace(/^storage\//, '')}`;
                                            }
                                            return (
                                                <div key={p.id} onClick={() => handleSendProduct(p)} className="flex items-center gap-3 p-3 rounded-2xl border border-slate-100 bg-white hover:border-green-200 hover:shadow-md transition cursor-pointer active:scale-[0.98]">
                                                    <div className="w-14 h-14 shrink-0 rounded-xl bg-slate-50 overflow-hidden flex items-center justify-center">
                                                        {img ? <img src={img} className="w-full h-full object-cover" alt="" /> : <Package size={24} className="text-slate-300" />}
                                                    </div>
                                                    <div className="flex-1 min-w-0">
                                                        <h4 className="font-bold text-sm text-slate-800 truncate">{p.name || p.descriptions?.[0]?.title}</h4>
                                                        <p className="text-xs font-semibold text-green-600 mt-0.5">TZS {new Intl.NumberFormat('en-TZ').format(p.sell_price || p.price || 0)}</p>
                                                    </div>
                                                </div>
                                            )
                                        })
                                )}
                            </div>
                        </div>
                    </div>
                )}

                {/* Customer Details Modal */}
                {showCustomerForm && (
                    <div className="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
                        <div className="w-full max-w-sm bg-white rounded-3xl shadow-2xl overflow-hidden">
                            <div className="bg-green-600 p-6 text-center text-white">
                                <div className="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <Smile size={32} />
                                </div>
                                <h2 className="text-xl font-bold">Welcome to Live Chat</h2>
                                <p className="text-green-100 text-sm mt-1">Please introduce yourself to start chatting.</p>
                            </div>
                            
                            <form onSubmit={handleSubmitCustomer} className="p-6 space-y-4">
                                <div>
                                    <label className="block text-sm font-semibold text-slate-700 mb-1">Full Name <span className="text-red-500">*</span></label>
                                    <input 
                                        type="text" 
                                        required
                                        value={customerForm.name}
                                        onChange={e => setCustomerForm(prev => ({...prev, name: e.target.value}))}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-[16px] focus:outline-none focus:border-green-500 focus:ring-1 focus:ring-green-500 transition-all"
                                        placeholder="John Doe"
                                    />
                                </div>
                                
                                <div>
                                    <label className="block text-sm font-semibold text-slate-700 mb-1">Phone Number</label>
                                    <input 
                                        type="tel" 
                                        value={customerForm.phone}
                                        onChange={e => setCustomerForm(prev => ({...prev, phone: e.target.value}))}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-[16px] focus:outline-none focus:border-green-500 focus:ring-1 focus:ring-green-500 transition-all"
                                        placeholder="+1 234 567 890"
                                    />
                                </div>
                                
                                <div>
                                    <label className="block text-sm font-semibold text-slate-700 mb-1">Email Address</label>
                                    <input 
                                        type="email" 
                                        value={customerForm.email}
                                        onChange={e => setCustomerForm(prev => ({...prev, email: e.target.value}))}
                                        className="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-[16px] focus:outline-none focus:border-green-500 focus:ring-1 focus:ring-green-500 transition-all"
                                        placeholder="john@example.com"
                                    />
                                </div>

                                <button 
                                    type="submit" 
                                    disabled={submittingCustomer}
                                    className="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 rounded-xl transition shadow-md shadow-green-600/20 mt-2 disabled:opacity-70 disabled:cursor-not-allowed"
                                >
                                    {submittingCustomer ? "Saving..." : "Start Chatting"}
                                </button>
                            </form>
                        </div>
                    </div>
                )}

                {/* Voice Call Overlay Modal */}
                {callStatus && (
                    <div className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/90 backdrop-blur-md p-4 animate-in fade-in duration-200 text-white">
                        <div className="w-full max-w-sm bg-slate-900 border border-emerald-500/30 rounded-3xl p-6 text-center shadow-2xl flex flex-col items-center">
                            <div className="text-[11px] font-bold text-emerald-400 uppercase tracking-widest mb-4">
                                {callStatus === 'ringing' && 'Ringing Staff...'}
                                {callStatus === 'connecting' && 'Connecting Audio...'}
                                {callStatus === 'connected' && 'Voice Call Active'}
                                {callStatus === 'ended' && 'Call Ended'}
                                {callStatus === 'declined' && 'Call Declined'}
                                {callStatus === 'cancelled' && 'Call Cancelled'}
                                {callStatus === 'failed' && 'Call Failed'}
                            </div>

                            <div className="relative mb-6">
                                <div className={`w-24 h-24 rounded-full flex items-center justify-center bg-gradient-to-br from-emerald-500 to-green-600 shadow-xl shadow-emerald-500/30 ${callStatus === 'ringing' ? 'animate-pulse' : ''}`}>
                                    <Phone size={40} className="text-white" />
                                </div>
                            </div>

                            <h3 className="text-xl font-bold text-white mb-1">
                                {chatDetails?.branch?.name || "Storefront Staff"}
                            </h3>

                            {callStatus === 'connected' ? (
                                <p className="text-2xl font-bold text-emerald-400 tracking-wider my-3 font-mono">
                                    {formatTimer(callTimer)}
                                </p>
                            ) : (
                                <p className="text-sm text-slate-400 my-2">
                                    {callStatus === 'ringing' ? 'Waiting for reception to pick up...' : 'Connecting...'}
                                </p>
                            )}

                            {/* Call Control Buttons */}
                            <div className="flex items-center justify-center gap-4 mt-6">
                                {callStatus === 'connected' && (
                                    <>
                                        <button
                                            onClick={toggleMute}
                                            className={`w-14 h-14 rounded-full flex items-center justify-center border transition ${isMuted ? 'bg-red-500/20 border-red-500 text-red-500' : 'bg-slate-800 border-slate-700 text-white hover:bg-slate-700'}`}
                                        >
                                            {isMuted ? <MicOff size={22} /> : <Mic size={22} />}
                                        </button>

                                        <button
                                            onClick={toggleSpeaker}
                                            className={`w-14 h-14 rounded-full flex items-center justify-center border transition ${!speakerEnabled ? 'bg-slate-800 border-slate-700 text-slate-500' : 'bg-slate-800 border-slate-700 text-white hover:bg-slate-700'}`}
                                        >
                                            {!speakerEnabled ? <VolumeX size={22} /> : <Volume2 size={22} />}
                                        </button>
                                    </>
                                )}

                                {(callStatus === 'ringing' || callStatus === 'connecting') && (
                                    <button
                                        onClick={cancelActiveCall}
                                        className="w-16 h-16 rounded-full bg-red-600 hover:bg-red-700 text-white flex items-center justify-center shadow-lg shadow-red-600/30 transition active:scale-95"
                                        title="Cancel Call"
                                    >
                                        <PhoneOff size={26} />
                                    </button>
                                )}

                                {callStatus === 'connected' && (
                                    <button
                                        onClick={endActiveCall}
                                        className="w-16 h-16 rounded-full bg-red-600 hover:bg-red-700 text-white flex items-center justify-center shadow-lg shadow-red-600/30 transition active:scale-95"
                                        title="End Call"
                                    >
                                        <PhoneOff size={26} />
                                    </button>
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
