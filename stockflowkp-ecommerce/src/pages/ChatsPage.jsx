import React, { useState, useEffect } from "react";
import { Link, useNavigate } from "react-router-dom";
import { Search, Settings2, Edit } from "lucide-react";
import BottomNavigation from "../components/BottomNavigation";
import { shopApi, getGuestSessionId } from "../services/api";
import { useBranch } from "../context/BranchContext";
import toast from "react-hot-toast";

const TABS = ["All", "Unread", "Orders", "Offers"];

export default function ChatsPage() {
    const navigate = useNavigate();
    const { activeBranchId } = useBranch();
    const [activeTab, setActiveTab] = useState("All");
    const [chats, setChats] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        const fetchChats = async () => {
            try {
                const res = await shopApi.getMyEcommerceChats({ guest_session_id: getGuestSessionId() });
                setChats(res);
            } catch (error) {
                console.error("Error fetching chats:", error);
            } finally {
                setLoading(false);
            }
        };

        fetchChats();
    }, []);

    return (
        <div className="min-h-screen bg-white text-slate-900 pb-24 font-sans">
            <header className="sticky top-0 z-10 bg-white/90 backdrop-blur-md border-b border-slate-100">
                <div className="px-5 pt-6 pb-4">
                    <div className="flex items-center justify-between">
                        <h1 className="text-2xl font-bold tracking-tight">Chats</h1>
                    </div>

                    <div className="mt-4 flex items-center gap-2">
                        <div className="relative flex-1">
                            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" size={18} />
                            <input 
                                type="text" 
                                placeholder="Search messages or orders..."
                                className="w-full h-11 bg-slate-50 border border-slate-200 rounded-full pl-10 pr-4 text-[16px] outline-none focus:border-green-600 focus:bg-white transition"
                            />
                        </div>
                        <button className="h-11 w-11 flex-shrink-0 flex items-center justify-center border border-slate-200 bg-white rounded-full text-slate-600">
                            <Settings2 size={18} />
                        </button>
                    </div>

                    <div className="mt-5 flex gap-1 overflow-x-auto no-scrollbar border-b border-slate-100 pb-0">
                        {TABS.map(tab => (
                            <button 
                                key={tab}
                                onClick={() => setActiveTab(tab)}
                                className={`px-4 py-2 text-sm font-semibold whitespace-nowrap border-b-2 transition ${activeTab === tab ? "border-green-600 text-green-700" : "border-transparent text-slate-500"}`}
                            >
                                {tab}
                            </button>
                        ))}
                    </div>
                </div>
            </header>

            <main className="px-3">
                {loading ? (
                    <div className="py-8 text-center text-sm text-slate-500">Loading chats...</div>
                ) : chats.length === 0 ? (
                    <div className="py-8 text-center text-sm text-slate-500">No chats found.</div>
                ) : (
                    chats.map((chat) => (
                        <Link to={`/chat/${chat.id}`} key={chat.id} className="block relative px-2 py-4 border-b border-slate-50 active:bg-slate-50 transition">
                            <div className="flex gap-4">
                                <div className="relative shrink-0">
                                    {(() => {
                                        let img = chat.branch?.image || chat.business?.logo || null;
                                        if (img && !img.startsWith('http')) {
                                            const host = import.meta.env.VITE_BACKEND_URL || "https://stockflow.world";
                                            img = `${host}${img.startsWith('/storage') ? '' : '/storage/'}${img.replace(/^storage\//, '')}`;
                                        }
                                        
                                        const name = chat.branch?.name || chat.business?.name || 'Shop';
                                        
                                        if (img) {
                                            return <img src={img} alt={name} className="w-14 h-14 rounded-full object-cover border border-slate-200 p-0.5 bg-slate-100" />;
                                        } else {
                                            return (
                                                <div className="w-14 h-14 rounded-full border border-slate-200 bg-green-100 text-green-700 flex items-center justify-center font-bold text-xl p-0.5">
                                                    {name.charAt(0).toUpperCase()}
                                                </div>
                                            );
                                        }
                                    })()}
                                    <div className="absolute bottom-0 right-0 w-3.5 h-3.5 bg-green-500 border-2 border-white rounded-full"></div>
                                </div>
                                
                                <div className="flex-1 min-w-0">
                                    <div className="flex justify-between items-center mb-1">
                                        <div className="flex items-center gap-1.5 truncate">
                                            <h3 className="font-bold text-[15px] truncate text-slate-800">{chat.branch?.name || chat.business?.name || 'Shop'}</h3>
                                        </div>
                                        <span className="text-[11px] font-medium text-slate-400 shrink-0">
                                            {chat.last_message_at ? new Date(chat.last_message_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : ''}
                                        </span>
                                    </div>
                                    
                                    <p className={`text-[13px] truncate pr-4 ${chat.unread_count > 0 ? "text-slate-800 font-semibold" : "text-slate-500"}`}>
                                        {chat.last_message?.message || chat.lastMessage?.message || (chat.last_message?.attachment_url || chat.lastMessage?.attachment_url ? "📷 Photo" : (chat.unread_count > 0 ? "New message..." : "Open chat to view messages"))}
                                    </p>
                                </div>
                                
                                {chat.unread_count > 0 && (
                                    <div className="absolute right-2 top-12">
                                        <div className="min-w-[20px] h-5 px-1.5 bg-green-600 rounded-full flex items-center justify-center text-[10px] font-bold text-white">
                                            {chat.unread_count}
                                        </div>
                                    </div>
                                )}
                            </div>
                        </Link>
                    ))
                )}

                {!loading && chats.length > 0 && (
                    <div className="py-8 text-center text-xs font-semibold text-slate-400">
                        No more chats
                    </div>
                )}
            </main>

            <button 
                onClick={async () => {
                    if (!activeBranchId) {
                        toast.error("Tafadhali chagua duka kwanza.");
                        navigate("/");
                        return;
                    }
                    try {
                        const res = await shopApi.initEcommerceChat({
                            branch_id: activeBranchId,
                            guest_session_id: getGuestSessionId()
                        });
                        navigate(`/chat/${res.id}`);
                    } catch (error) {
                        toast.error("Failed to start chat");
                    }
                }}
                className="fixed bottom-24 right-5 w-14 h-14 bg-green-600 rounded-full shadow-lg shadow-green-600/30 flex items-center justify-center text-white active:scale-95 transition" 
                title="New Chat"
            >
                <Edit size={22} fill="currentColor" className="text-white" />
            </button>

            <BottomNavigation />
        </div>
    );
}
