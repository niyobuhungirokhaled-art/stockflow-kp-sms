import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import {
    ArrowLeft,
    CheckCircle2,
    Clock,
    Package,
    RefreshCw,
    ShoppingBag,
    Store,
    Truck,
    XCircle,
} from "lucide-react";

import { useCart } from "../context/CartContext";
import { useBranch } from "../context/BranchContext";
import { shopApi } from "../services/api";
import BottomNavigation from "../components/BottomNavigation";
import echo from "../services/echo";

const money = (value) =>
    new Intl.NumberFormat("en-TZ").format(Number(value || 0));

export default function OrdersPage() {
    const { placedOrders } = useCart();
    const { activeBranchId, isBranchLocked } = useBranch();
    const shoppingPath = isBranchLocked && activeBranchId ? `/store/${activeBranchId}` : "/";
    const shoppingLabel = isBranchLocked ? "Back to Store" : "Back to Marketplace";

    const [orders, setOrders] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    const fetchOrders = () => {
        setLoading(true);
        setError(null);

        const params = {};
        if (placedOrders && placedOrders.length > 0) {
            params.order_numbers = placedOrders.join(",");
        }

        shopApi
            .getMyOrders(params)
            .then((res) => {
                const raw = res.data?.data || res.data || [];
                const list = Array.isArray(raw) ? raw : [];
                setOrders(list);
            })
            .catch((err) => {
                console.error("Fetch my orders error:", err);
                setError(err.message || "Failed to fetch orders.");
            })
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        fetchOrders();

        // ⚡ Real-Time WebSocket Listener via Laravel Reverb
        try {
            const channel = echo.channel("storefront-orders");
            channel.listen(".StorefrontOrderStatusUpdated", (e) => {
                console.log("⚡ WebSocket Order Status Updated:", e);
                if (e && e.order_number) {
                    setOrders((prevOrders) =>
                        prevOrders.map((ord) =>
                            ord.order_number === e.order_number
                                ? { ...ord, status: e.status, payment_status: e.payment_status }
                                : ord
                        )
                    );
                }
            });

            return () => {
                echo.leaveChannel("storefront-orders");
            };
        } catch (err) {
            console.warn("WebSocket listener initialization error:", err);
        }
    }, [placedOrders]);

    const getStatusBadge = (status) => {
        switch (status) {
            case "completed":
                return (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1 text-xs font-bold text-green-700">
                        <CheckCircle2 size={14} /> Completed
                    </span>
                );
            case "accepted":
                return (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1 text-xs font-bold text-sky-700">
                        <CheckCircle2 size={14} /> Accepted
                    </span>
                );
            case "processing":
                return (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700">
                        <RefreshCw size={14} className="animate-spin" /> Processing
                    </span>
                );
            case "out_for_delivery":
                return (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-3 py-1 text-xs font-bold text-purple-700">
                        <Truck size={14} /> Out for Delivery
                    </span>
                );
            case "ready_for_pickup":
                return (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700">
                        <Store size={14} /> Ready for Pickup
                    </span>
                );
            case "cancelled":
                return (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-700">
                        <XCircle size={14} /> Cancelled
                    </span>
                );
            default:
                return (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">
                        <Clock size={14} /> Pending Confirmation
                    </span>
                );
        }
    };

    return (
        <div className="min-h-screen bg-[#F8FAFC] text-slate-900 pb-32 md:pb-16">
            {/* HEADER */}
            <header className="sticky top-0 z-50 border-b border-slate-200 bg-white/95 backdrop-blur">
                <div className="mx-auto flex h-[72px] max-w-[1450px] items-center justify-between px-4 lg:px-8">
                    <Link
                        to={shoppingPath}
                        className="flex items-center gap-2 text-sm font-bold text-slate-700 transition hover:text-[#15803D]"
                    >
                        <ArrowLeft size={20} />
                        <span>{shoppingLabel}</span>
                    </Link>

                    <button
                        onClick={fetchOrders}
                        className="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50"
                    >
                        <RefreshCw size={14} className={loading ? "animate-spin" : ""} /> Refresh
                    </button>
                </div>
            </header>

            <main className="mx-auto max-w-[1450px] px-4 py-8 lg:px-8">
                <div className="mb-6 flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-black text-slate-900 sm:text-3xl">My Orders</h1>
                        <p className="mt-1 text-xs text-slate-500">Track and manage your online marketplace purchases.</p>
                    </div>
                </div>

                {loading ? (
                    <div className="flex min-h-[300px] items-center justify-center">
                        <div className="flex flex-col items-center gap-3">
                            <div className="h-9 w-9 animate-spin rounded-full border-4 border-[#15803D] border-t-transparent" />
                            <p className="text-xs font-semibold text-slate-500">Loading your orders...</p>
                        </div>
                    </div>
                ) : orders.length === 0 ? (
                    <div className="flex min-h-[350px] flex-col items-center justify-center rounded-3xl border border-slate-200 bg-white px-4 py-12 text-center shadow-sm">
                        <div className="flex h-16 w-16 items-center justify-center rounded-full bg-slate-50 text-slate-400">
                            <ShoppingBag size={32} />
                        </div>

                        <h2 className="mt-4 text-xl font-black text-slate-900">No Orders Found</h2>
                        <p className="mt-1 text-xs text-slate-500 max-w-sm">
                            {placedOrders.length > 0
                                ? `You have ${placedOrders.length} order numbers placed locally.`
                                : "You haven't placed any orders on StockFlowKP Marketplace yet."}
                        </p>

                        <Link
                            to={shoppingPath}
                            className="mt-6 inline-flex items-center gap-2 rounded-xl bg-[#15803D] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#166534]"
                        >
                            {isBranchLocked ? "Continue Shopping" : "Start Shopping"}
                        </Link>
                    </div>
                ) : (
                    <div className="flex flex-col gap-6">
                        {orders.map((order) => (
                            <div
                                key={order.id}
                                className="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm"
                            >
                                {/* ORDER HEADER */}
                                <div className="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                                    <div className="flex flex-wrap items-center gap-3">
                                        <span className="font-mono text-sm font-black text-[#15803D]">
                                            #{order.order_number}
                                        </span>

                                        <span className="text-slate-300">•</span>

                                        <div className="flex items-center gap-1.5 text-xs font-bold text-slate-700">
                                            <Store size={14} className="text-[#15803D]" />
                                            <span>
                                                {order.branch?.business?.name || "Store"}
                                                {order.branch?.name && ` • ${order.branch.name}`}
                                            </span>
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-3">
                                        {getStatusBadge(order.status)}

                                        <span className="text-xs font-bold text-slate-900">
                                            TZS {money(order.total_amount)}
                                        </span>
                                    </div>
                                </div>

                                {/* ORDER ITEMS LIST */}
                                <div className="divide-y divide-slate-100 p-6">
                                    {order.items?.map((item) => (
                                        <div key={item.id} className="flex items-center justify-between py-3 first:pt-0 last:pb-0 text-xs">
                                            <div className="flex items-center gap-3">
                                                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                                                    <Package size={18} />
                                                </div>

                                                <div>
                                                    <span className="font-bold text-slate-900 block">
                                                        {item.product?.name || item.name || `Product #${item.product_id}`}
                                                    </span>
                                                    <span className="text-slate-400">
                                                        Qty: {item.quantity} × TZS {money(item.unit_price)}
                                                    </span>
                                                </div>
                                            </div>

                                            <span className="font-bold text-slate-900">
                                                TZS {money(item.total_price)}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </main>

            <BottomNavigation />
        </div>
    );
}
