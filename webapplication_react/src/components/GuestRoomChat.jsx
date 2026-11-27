import React, { useState, useEffect, useRef } from 'react';

export default function GuestRoomChat({ roomData, initialRoomNumber }) {
  const [conversation, setConversation] = useState(null);
  const [guestSessionId, setGuestSessionId] = useState(() => localStorage.getItem('sf_guest_session_id') || '');
  const [messages, setMessages] = useState([]);
  const [inputText, setInputText] = useState('');
  const [loading, setLoading] = useState(true);
  const [replyToMessage, setReplyToMessage] = useState(null);
  const messagesEndRef = useRef(null);

  const getHost = () => window.location.hostname || '192.168.174.223';

  // Initialize or fetch conversation
  useEffect(() => {
    let isMounted = true;

    const initConversation = async () => {
      try {
        setLoading(true);
        const host = getHost();
        const businessId = roomData?.business_id || 1;
        const branchId = roomData?.branch_id || 1;
        const roomId = roomData?.id || initialRoomNumber || 1;

        const storedSessionId = localStorage.getItem('sf_guest_session_id');

        const params = new URLSearchParams({
          business_id: businessId,
          branch_id: branchId,
          room_id: roomId,
        });
        if (storedSessionId) {
          params.append('guest_session_id', storedSessionId);
        }

        const res = await fetch(`http://${host}:8000/api/guest/chat/conversation?${params.toString()}`);
        if (res.ok) {
          const data = await res.json();
          if (isMounted && data.success && data.conversation) {
            setConversation(data.conversation);
            setGuestSessionId(data.guest_session_id);
            localStorage.setItem('sf_guest_session_id', data.guest_session_id);
          }
        }
      } catch (err) {
        console.warn("Failed to initialize guest chat:", err);
      } finally {
        if (isMounted) setLoading(false);
      }
    };

    initConversation();
  }, [roomData, initialRoomNumber]);

  // Poll for messages periodically if conversation is set
  useEffect(() => {
    if (!conversation || !guestSessionId) return;

    let isMounted = true;
    const fetchMessages = async () => {
      try {
        const host = getHost();
        const res = await fetch(`http://${host}:8000/api/guest/chat/${conversation.uuid}/messages?guest_session_id=${guestSessionId}`);
        if (res.ok) {
          const data = await res.json();
          if (isMounted && data.success && Array.isArray(data.messages)) {
            setMessages(data.messages);
          }
        }
      } catch (err) {
        console.warn("Error fetching chat messages:", err);
      }
    };

    fetchMessages();
    const interval = setInterval(fetchMessages, 3000);
    return () => { isMounted = false; clearInterval(interval); };
  }, [conversation, guestSessionId]);

  // Scroll to bottom on new messages
  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages]);

  const handleSendMessage = async (e) => {
    e.preventDefault();
    if (!inputText.trim() || !conversation || !guestSessionId) return;

    const currentText = inputText.trim();
    setInputText('');

    // Optimistic UI insert
    const tempMsg = {
      id: Date.now(),
      sender_type: 'guest',
      message: currentText,
      reply_to: replyToMessage ? { id: replyToMessage.id, message: replyToMessage.message, sender_type: replyToMessage.sender_type } : null,
      time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
      is_edited: false,
    };
    setMessages((prev) => [...prev, tempMsg]);
    setReplyToMessage(null);

    try {
      const host = getHost();
      const payload = {
        guest_session_id: guestSessionId,
        message: currentText,
        reply_to_id: replyToMessage ? replyToMessage.id : null,
        message_type: 'text',
      };

      await fetch(`http://${host}:8000/api/guest/chat/${conversation.uuid}/messages`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify(payload),
      });
    } catch (err) {
      console.warn("Failed to send message:", err);
    }
  };

  if (loading && !conversation) {
    return (
      <div className="text-center py-5">
        <div className="spinner-border text-primary" role="status">
          <span className="visually-hidden">Inapakia...</span>
        </div>
        <p className="text-muted small mt-2">Inatayarisha ChatBolt...</p>
      </div>
    );
  }

  return (
    <div className="d-flex flex-column h-100 rounded-4 overflow-hidden border border-secondary border-opacity-25" style={{ background: '#0f172a', minHeight: '480px' }}>
      
      <!-- Chat Header -->
      <div className="p-3 border-bottom border-secondary border-opacity-25 d-flex align-items-center justify-content-between" style={{ background: '#1e293b' }}>
        <div className="d-flex align-items-center gap-2">
          <div className="rounded-circle bg-primary bg-opacity-20 text-primary d-flex align-items-center justify-content-center p-2 fw-bold" style={{ width: '38px', height: '38px' }}>
            <i className="bi bi-chat-dots-fill"></i>
          </div>
          <div>
            <h6 className="fw-bold text-white mb-0" style={{ fontSize: '0.92rem' }}>Reception & Room Service Chat</h6>
            <small className="text-success font-micro">● Mhudumu yupo tayari (Online)</small>
          </div>
        </div>
      </div>

      <!-- Messages Body -->
      <div className="flex-grow-1 overflow-y-auto p-3 d-flex flex-column gap-2" style={{ maxHeight: '380px' }}>
        {messages.length === 0 ? (
          <div className="text-center text-muted my-auto py-5">
            <i className="bi bi-chat-left-dots fs-1 opacity-25 d-block mb-2"></i>
            <p className="small mb-0">Karibu! Andika ujumbe wowote hapa ili kuongea na mapokezi au room service.</p>
          </div>
        ) : (
          messages.map((msg) => {
            const isGuest = msg.sender_type === 'guest';
            return (
              <div key={msg.id} className={`d-flex flex-column ${isGuest ? 'align-self-end align-items-end' : 'align-self-start align-items-start'}`} style={{ maxWidth: '82%' }}>
                <div className={`rounded-3 p-2.5 shadow-sm ${isGuest ? 'bg-primary text-white' : 'bg-dark text-white border border-secondary border-opacity-25'}`}>
                  {msg.reply_to && (
                    <div className="p-1.5 mb-1.5 rounded bg-black bg-opacity-20 border-start border-3 border-info font-micro opacity-75">
                      <small className="fw-bold d-block text-info">{msg.reply_to.sender_type === 'staff' ? 'Staff' : 'You'}</small>
                      <span className="text-truncate d-block">{msg.reply_to.message}</span>
                    </div>
                  )}
                  <div style={{ fontSize: '0.88rem', wordBreak: 'break-word' }}>{msg.message}</div>
                  <div className="d-flex justify-content-end align-items-center gap-1 font-micro text-white-50 mt-1" style={{ fontSize: '0.65rem' }}>
                    <span>{msg.time || 'Hivi punde'}</span>
                  </div>
                </div>
                {!isGuest && (
                  <button onClick={() => setReplyToMessage(msg)} className="btn btn-link btn-xs text-white-50 p-0 font-micro mt-0.5 text-decoration-none">
                    <i className="bi bi-reply-fill"></i> Jibu
                  </button>
                )}
              </div>
            );
          })
        )}
        <div ref={messagesEndRef} />
      </div>

      <!-- Reply context preview -->
      {replyToMessage && (
        <div className="px-3 py-1.5 bg-dark border-top border-primary d-flex justify-content-between align-items-center text-white font-micro">
          <div>
            <span className="text-primary fw-bold"><i class="bi bi-reply-fill me-1"></i> Unajibu:</span>
            <span className="text-white-50 ms-2">"{replyToMessage.message.substring(0, 40)}..."</span>
          </div>
          <button onClick={() => setReplyToMessage(null)} className="btn btn-xs text-muted"><i className="bi bi-x-lg"></i></button>
        </div>
      )}

      <!-- Chat Input -->
      <div className="p-2.5 border-top border-secondary border-opacity-25" style={{ background: '#1e293b' }}>
        <form onSubmit={handleSendMessage} className="d-flex gap-2">
          <input
            type="text"
            className="form-control form-control-sm bg-dark text-white border-secondary border-opacity-50 rounded-pill px-3"
            placeholder="Andika ujumbe..."
            value={inputText}
            onChange={(e) => setInputText(e.target.value)}
          />
          <button type="submit" className="btn btn-sm btn-primary rounded-circle px-2.5 d-flex align-items-center justify-content-center" style={{ width: '36px', height: '36px' }}>
            <i className="bi bi-send-fill"></i>
          </button>
        </form>
      </div>

    </div>
  );
}
