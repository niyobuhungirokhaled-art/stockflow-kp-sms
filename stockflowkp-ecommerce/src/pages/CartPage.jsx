import { useEffect, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    Clock,
    Loader2,
    Minus,
    Package,
    Plus,
    ShieldCheck,
    ShoppingBag,
    ShoppingCart,
    Store,
    Trash2,
    Truck,
} from "lucide-react";

import { useCart } from "../context/CartContext";
import { useCustomer } from "../context/CustomerContext";
import { useLoading } from "../context/LoadingContext";
import { useBranch } from "../context/BranchContext";
import { shopApi } from "../services/api";
import BottomNavigation from "../components/BottomNavigation";

const BACKEND_URL =
    import.meta.env.VITE_BACKEND_URL ||
    "http://127.0.0.1:8000";

const money = (value) =>
    new Intl.NumberFormat("en-TZ").format(Number(value || 0));

function mediaUrl(path) {
    if (!path) return null;

    if (typeof path === "object" && path !== null) {
        path = path.url || path.path || path.src || path.image || "";
    }

    if (typeof path !== "string") {
        path = String(path || "");
    }

    path = path.trim();
    if (!path) return null;

    if (path.includes("images.unsplash.com/photo-1542838132-92c53300491e")) return null;

    if (
        path.startsWith("http://") ||
        path.startsWith("https://")
    ) {
        return path;
    }

    if (path.startsWith("/storage/")) {
        return `${BACKEND_URL}${path}`;
    }

    if (path.startsWith("storage/")) {
        return `${BACKEND_URL}/${path}`;
    }

    return `${BACKEND_URL}/storage/${path}`;
}

export default function CartPage() {
    const navigate = useNavigate();
    const {
        cartItems,
        cartCount,
        cartTotal,
        groupedCartItems,
        updateQuantity,
        removeFromCart,
        clearCart,
        savePlacedOrderNumbers,
    } = useCart();

    const { customer, saveCustomerProfile } = useCustomer();
    const { activeBranchId, isBranchLocked } = useBranch();
    const shoppingPath = isBranchLocked && activeBranchId ? `/store/${activeBranchId}` : "/";
    const shoppingLabel = isBranchLocked ? "Continue Shopping" : "Explore Marketplace";

    const [customerName, setCustomerName] = useState(customer.name || "");
    const [customerPhone, setCustomerPhone] = useState(customer.phone || "");
    const [note, setNote] = useState("");

    const { startLoading, stopLoading } = useLoading();
    const [isNavigatingCheckout, setIsNavigatingCheckout] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [orderSuccess, setOrderSuccess] = useState(null);
    const [errorMessage, setErrorMessage] = useState("");

    useEffect(() => {
        if (customer.name && !customerName) setCustomerName(customer.name);
        if (customer.phone && !customerPhone) setCustomerPhone(customer.phone);
    }, [customer]);

    const handleProceedToCheckout = () => {
        if (cartItems.length === 0 || isNavigatingCheckout) return;
        setIsNavigatingCheckout(true);
        const loadId = startLoading("Inaelekea kwenye Checkout...");
        setTimeout(() => {
            navigate("/checkout");
            setTimeout(() => {
                stopLoading(loadId);
                setIsNavigatingCheckout(false);
            }, 500);
        }, 250);
    };

    if (orderSuccess) {
        return (
            <div className="flex min-h-screen flex-col items-center justify-center bg-[#F8FAFC] px-4 text-center pb-24">
                <div className="flex h-20 w-20 items-center justify-center rounded-full bg-green-50 text-[#15803D]">
                    <CheckCircle2 size={48} />
                </div>

                <h1 className="mt-4 text-3xl font-black text-slate-900">
                    Order Placed Successfully! 🎉
                </h1>

                <p className="mt-2 max-w-md text-sm text-slate-600">
                    Your order has been sent to {orderSuccess.count} store branch{orderSuccess.count > 1 ? "es" : ""}. They will process and contact you shortly.
                </p>

                <div className="mt-6 flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-5 text-left w-full max-w-md">
                    <span className="text-xs font-bold uppercase tracking-wider text-slate-400">Order Numbers</span>
                    {orderSuccess.orders.map((ordNum, idx) => (
                        <div key={idx} className="flex items-center justify-between font-mono text-sm font-bold text-[#15803D] border-b border-slate-100 pb-2 last:border-0 last:pb-0">
                            <span>#{ordNum}</span>
                            <span className="text-xs font-semibold text-slate-500 font-sans">Pending</span>
                        </div>
                    ))}
                </div>

                <div className="mt-8 flex flex-wrap items-center justify-center gap-4">
                    <Link
                        to="/orders"
                        className="rounded-xl bg-[#15803D] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#166534]"
                    >
                        Track My Orders →
                    </Link>

                    <Link
                        to={shoppingPath}
                        className="rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50"
                    >
                        {shoppingLabel}
                    </Link>
                </div>

                <BottomNavigation />
            </div>
        );
    }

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
                        <span>Continue Shopping</span>
                    </Link>

                    <div className="flex items-center gap-4">
                        <div className="flex items-center gap-2 font-bold text-slate-900">
                            <ShoppingCart size={22} className="text-[#15803D]" />
                            <span>Shopping Cart ({cartCount})</span>
                        </div>
                        {cartItems.length > 0 && (
                            <button
                                onClick={clearCart}
                                className="flex items-center gap-1 text-xs font-semibold text-red-600 hover:text-red-800 transition bg-red-50 hover:bg-red-100 px-2.5 py-1 rounded-lg"
                                title="Empty Cart"
                            >
                                <Trash2 size={13} /> Clear Cart
                            </button>
                        )}
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-[1450px] px-4 py-8 lg:px-8">
                {cartItems.length === 0 ? (
                    <div className="flex min-h-[400px] flex-col items-center justify-center rounded-3xl border border-slate-200 bg-white px-4 py-12 text-center shadow-sm">
                        <div className="flex h-20 w-20 items-center justify-center rounded-full bg-slate-50 text-slate-400">
                            <ShoppingBag size={40} />
                        </div>
                        <h2 className="mt-4 text-2xl font-black text-slate-900">Your Cart is Empty</h2>
                        <p className="mt-2 text-sm text-slate-500 max-w-sm">
                            Browse stores around you and add items to your cart to get started.
                        </p>
                        <Link
                        to={shoppingPath}
                            className="mt-6 inline-flex items-center gap-2 rounded-xl bg-[#15803D] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#166534]"
                        >
                            {shoppingLabel}
                        </Link>
                    </div>
                ) : (
                    <div className="grid gap-8 lg:grid-cols-12 lg:items-start">
                        {/* LEFT: CART ITEMS GROUPED BY STORE (7 COLS) */}
                        <div className="flex flex-col gap-6 lg:col-span-7">
                            <div className="flex items-center justify-between">
                                <h1 className="text-xl font-black text-slate-900 sm:text-2xl">
                                    Cart Items ({groupedCartItems.length} Store{groupedCartItems.length > 1 ? "s" : ""})
                                </h1>

                                <button
                                    onClick={clearCart}
                                    className="flex items-center gap-1.5 text-xs font-bold text-red-600 transition hover:text-red-700"
                                >
                                    <Trash2 size={14} /> Clear Cart
                                </button>
                            </div>

                            {/* GROUPED STORES */}
                            {groupedCartItems.map((group, groupIdx) => (
                                <div
                                    key={groupIdx}
                                    className="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm"
                                >
                                    {/* STORE HEADER */}
                                    <div className="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                                        <div className="flex items-center gap-2">
                                            <Store size={18} className="text-[#15803D]" />
                                            <span className="font-black text-slate-900 text-sm">
                                                {group.storeName}
                                                {group.branchName && (
                                                    <span className="text-slate-500 font-medium"> • {group.branchName}</span>
                                                )}
                                            </span>
                                        </div>

                                        <span className="text-xs font-bold text-[#15803D] bg-green-50 px-2.5 py-1 rounded-md">
                                            Subtotal: TZS {money(group.subtotal)}
                                        </span>
                                    </div>

                                    {/* ITEMS LIST */}
                                    <div className="divide-y divide-slate-100 p-6">
                                        {group.items.map((item) => (
                                            <div
                                                key={item.id}
                                                className="flex flex-col gap-4 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                <div className="flex items-center gap-4 min-w-0">
                                                    <div className="h-16 w-16 shrink-0 overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                                                        {item.image ? (
                                                            <img
                                                                src={mediaUrl(item.image)}
                                                                alt={item.name}
                                                                className="h-full w-full object-cover"
                                                            />
                                                        ) : (
                                                            <div className="flex h-full items-center justify-center text-slate-300">
                                                                <Package size={24} />
                                                            </div>
                                                        )}
                                                    </div>

                                                    <div className="min-w-0">
                                                        <Link
                                                            to={`/product/${btoa(String(item.id))}`}
                                                            className="truncate font-black text-slate-900 text-sm block hover:text-[#15803D]"
                                                        >
                                                            {item.name}
                                                        </Link>
                                                        <p className="mt-1 text-xs font-bold text-[#15803D]">
                                                            TZS {money(item.price)}
                                                        </p>
                                                    </div>
                                                </div>

                                                {/* QUANTITY & ACTIONS */}
                                                <div className="flex items-center justify-between gap-4 sm:justify-end">
                                                    <div className="flex h-10 w-28 items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-2">
                                                        <button
                                                            onClick={() => updateQuantity(item.id, item.qty - 1)}
                                                            className="flex h-7 w-7 items-center justify-center rounded-lg text-slate-600 transition hover:bg-white"
                                                        >
                                                            <Minus size={14} />
                                                        </button>

                                                        <span className="font-black text-slate-900 text-xs">{item.qty}</span>

                                                        <button
                                                            onClick={() => updateQuantity(item.id, item.qty + 1)}
                                                            className="flex h-7 w-7 items-center justify-center rounded-lg text-slate-600 transition hover:bg-white"
                                                        >
                                                            <Plus size={14} />
                                                        </button>
                                                    </div>

                                                    <button
                                                        onClick={() => removeFromCart(item.id)}
                                                        className="flex h-9 w-9 items-center justify-center rounded-xl text-slate-400 transition hover:bg-red-50 hover:text-red-600"
                                                        title="Remove item"
                                                    >
                                                        <Trash2 size={16} />
                                                    </button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            ))}
                        </div>

                        {/* RIGHT: CHECKOUT SUMMARY & CUSTOMER DETAILS (5 COLS) */}
                        <div className="flex flex-col gap-6 lg:col-span-5">
                            <div className="flex flex-col gap-6 rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
                                <h2 className="text-xl font-black text-slate-900">Order Summary</h2>

                                {/* ORDER TOTALS */}
                                <div className="flex flex-col gap-3 border-slate-100 text-sm">
                                    <div className="flex items-center justify-between text-slate-600 font-semibold">
                                        <span>Total Items</span>
                                        <span>{cartCount}</span>
                                    </div>

                                    <div className="flex items-center justify-between text-slate-600 font-semibold">
                                        <span>Stores / Sub-Orders</span>
                                        <span>{groupedCartItems.length}</span>
                                    </div>

                                    <div className="flex items-center justify-between border-t border-slate-100 pt-3 text-base font-black text-slate-900">
                                        <span>Grand Total</span>
                                        <span className="text-[#15803D] text-xl">
                                            TZS {money(cartTotal)}
                                        </span>
                                    </div>
                                </div>

                                <button
                                    onClick={handleProceedToCheckout}
                                    disabled={isNavigatingCheckout}
                                    className={`flex h-13 w-full items-center justify-center gap-2 rounded-2xl bg-[#15803D] text-sm font-black text-white transition hover:bg-[#166534] shadow-lg shadow-green-950/10 ${
                                        isNavigatingCheckout ? "cursor-wait opacity-80" : "cursor-pointer"
                                    }`}
                                >
                                    {isNavigatingCheckout ? (
                                        <>
                                            <Loader2 className="w-5 h-5 animate-spin text-white" />
                                            <span>Inafungua Checkout...</span>
                                        </>
                                    ) : (
                                        <>
                                            <span>Proceed to Checkout</span>
                                            <ArrowRight className="w-4 h-4" />
                                        </>
                                    )}
                                </button>
                            </div>
                        </div>
                    </div>
                )}
            </main>

            <BottomNavigation />
        </div>
    );
}
