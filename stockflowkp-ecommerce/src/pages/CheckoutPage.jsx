import { useState, useEffect, useRef } from "react";
import { useNavigate } from "react-router-dom";
import {
    ArrowLeft,
    CheckCircle2,
    MapPin,
    CreditCard,
    User,
    Store,
    AlertCircle,
    Info,
    Copy,
    Navigation,
    Clock,
    ShoppingBag,
    Check,
    Smartphone
} from "lucide-react";
import { MapContainer, TileLayer, Marker, useMapEvents } from "react-leaflet";
import "leaflet/dist/leaflet.css";

import { useCart } from "../context/CartContext";
import { useCustomer } from "../context/CustomerContext";
import { shopApi } from "../services/api";
import BottomNavigation from "../components/BottomNavigation";
import L from "leaflet";
import toast from "react-hot-toast";

// Leaflet icon fix
import icon from "leaflet/dist/images/marker-icon.png";
import iconShadow from "leaflet/dist/images/marker-shadow.png";

let DefaultIcon = L.icon({
    iconUrl: icon,
    shadowUrl: iconShadow,
    iconAnchor: [12, 41],
});
L.Marker.prototype.options.icon = DefaultIcon;

const money = (value) =>
    new Intl.NumberFormat("en-TZ").format(Number(value || 0));

const isBankPayment = (method) =>
    String(method?.type || "").toLowerCase().includes("bank");

function withConfiguredPaymentMethods(shop) {
    const settings = shop?.business?.settings || shop?.settings;
    const instructions = settings?.payment_instructions || "";
    const methodsFromSettings = [];

    if (settings?.lipa_namba) {
        methodsFromSettings.push({
            type: "mobile_money",
            provider: settings.lipa_operator || "Mobile Money",
            name: settings.lipa_operator || "Mobile Money",
            account_number: settings.lipa_namba,
            account_name: settings.lipa_name || "",
            instructions,
        });
    }

    if (settings?.bank_account_number) {
        methodsFromSettings.push({
            type: "bank",
            provider: settings.bank_name || "Bank Transfer",
            name: settings.bank_name || "Bank Transfer",
            account_number: settings.bank_account_number,
            account_name: settings.bank_account_name || "",
            instructions,
        });
    }

    if (methodsFromSettings.length > 0) {
        return {
            ...shop,
            payment_methods: methodsFromSettings,
            payment_instructions: shop?.payment_instructions || instructions,
        };
    }

    const existingMethods = Array.isArray(shop?.payment_methods)
        ? shop.payment_methods.filter((method) => method?.account_number)
        : [];

    if (existingMethods.length > 0) {
        return {
            ...shop,
            payment_methods: existingMethods.map((method) => ({
                ...method,
                type: isBankPayment(method) ? "bank" : (method.type || "mobile_money"),
            })),
        };
    }

    return {
        ...shop,
        payment_methods: [],
        payment_instructions: shop?.payment_instructions || instructions,
    };
}

function LocationPicker({ position, setPosition }) {
    useMapEvents({
        click(e) {
            setPosition(e.latlng);
        },
    });

    return position === null ? null : (
        <Marker position={position}></Marker>
    );
}

const calculateDistance = (lat1, lon1, lat2, lon2) => {
    if (!lat1 || !lon1 || !lat2 || !lon2) return null;
    const R = 6371; // Earth's radius in km
    const dLat = ((lat2 - lat1) * Math.PI) / 180;
    const dLon = ((lon2 - lon1) * Math.PI) / 180;
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos((lat1 * Math.PI) / 180) * Math.cos((lat2 * Math.PI) / 180) *
        Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c; // Distance in km
};

export default function CheckoutPage() {
    const navigate = useNavigate();
    const {
        cartItems,
        cartTotal,
        groupedCartItems,
        clearCart,
        savePlacedOrderNumbers,
    } = useCart();
    const { customer, saveCustomerProfile } = useCustomer();

    // Steps: 0: Delivery, 1: Payment Method, 2: Lipa Number Details, 3: Transaction ID Review
    const [step, setStep] = useState(0);

    // Customer
    const [customerName, setCustomerName] = useState(customer.name || "");
    const [customerPhone, setCustomerPhone] = useState(customer.phone || "");

    // Delivery Method
    const [deliveryMethod, setDeliveryMethod] = useState("delivery");
    const [addressText, setAddressText] = useState("");
    const [mapPosition, setMapPosition] = useState(null);
    const [gettingLocation, setGettingLocation] = useState(false);
    const [showMap, setShowMap] = useState(false);

    // Payment Method
    const [paymentMethod, setPaymentMethod] = useState("");
    const [selectedPaymentDetails, setSelectedPaymentDetails] = useState(null);
    const [branchDetails, setBranchDetails] = useState({});
    const [loadingBranch, setLoadingBranch] = useState(false);
    const [paymentOptionsLoadFailed, setPaymentOptionsLoadFailed] = useState(false);
    const [transactionId, setTransactionId] = useState("");

    // Submission
    const [submitting, setSubmitting] = useState(false);
    const [errorMessage, setErrorMessage] = useState("");
    const [orderSuccess, setOrderSuccess] = useState(null);

    // Fetch primary branch for payment methods
    useEffect(() => {
        let cancelled = false;

        if (groupedCartItems.length > 0) {
            const firstCartGroup = groupedCartItems[0];
            const firstCartItem = firstCartGroup.items[0];
            const mainBranchId = firstCartGroup.branchId || firstCartItem.branch_id;
            setLoadingBranch(true);
            setPaymentOptionsLoadFailed(false);
            const loadShopDetails = async () => {
                try {
                    if (mainBranchId) {
                        const res = await shopApi.getShop(mainBranchId);
                        const shop = res?.data?.shop || res?.shop || res;
                        console.log("Backend shop/payment response:", res);
                        console.log("Backend payment details:", {
                            branchId: shop?.id || mainBranchId,
                            payment_methods: shop?.payment_methods || [],
                            payment_instructions: shop?.payment_instructions || "",
                            settings: shop?.settings || shop?.business?.settings || null,
                        });
                        const configuredShop = withConfiguredPaymentMethods(shop);
                        console.log("Checkout payment methods after Settings mapping:", {
                            branchId: configuredShop?.id || mainBranchId,
                            payment_methods: configuredShop?.payment_methods || [],
                            payment_instructions: configuredShop?.payment_instructions || "",
                        });
                        if (!cancelled) {
                            setBranchDetails(configuredShop);
                            setPaymentOptionsLoadFailed(false);
                            setLoadingBranch(false);
                        }
                        return;
                    }
                } catch (detailsError) {
                    console.error("Failed to load branch details:", detailsError);
                }

                try {
                    const res = await shopApi.getShops();
                    const listedShops = res?.data?.shops || res?.shops;
                    const shops = Array.isArray(res?.data)
                        ? res.data
                        : (Array.isArray(listedShops) ? listedShops : []);
                    let resolvedBranchId = mainBranchId;
                    let fallbackShop = resolvedBranchId
                        ? shops.find((shop) => Number(shop.id) === Number(resolvedBranchId))
                        : null;

                    // Older saved cart entries may contain the previous hard-coded branch ID.
                    if (!fallbackShop) {
                        const productRes = await shopApi.getProduct(firstCartItem.id);
                        const product = productRes?.data?.data || productRes?.data || productRes;
                        resolvedBranchId = product?.branch_id || product?.branch?.id || null;
                        fallbackShop = shops.find((shop) => Number(shop.id) === Number(resolvedBranchId));
                    }

                    if (fallbackShop && !cancelled) {
                        const configuredShop = withConfiguredPaymentMethods(fallbackShop);
                        console.log("Backend payment details (storefront fallback):", {
                            branchId: fallbackShop.id,
                            payment_methods: fallbackShop.payment_methods || [],
                            payment_instructions: fallbackShop.payment_instructions || "",
                            settings: fallbackShop.settings || fallbackShop.business?.settings || null,
                        });
                        console.log("Checkout payment methods after Settings mapping:", {
                            branchId: configuredShop.id,
                            payment_methods: configuredShop.payment_methods || [],
                            payment_instructions: configuredShop.payment_instructions || "",
                        });
                        setBranchDetails(configuredShop);
                        setPaymentOptionsLoadFailed(false);
                    } else {
                        console.error("Unable to resolve the cart product's storefront branch.", {
                            branchId: mainBranchId,
                            productId: firstCartItem.id,
                        });
                        if (!cancelled) setPaymentOptionsLoadFailed(true);
                    }
                } catch (fallbackError) {
                    console.error("Failed to load storefront payment options:", fallbackError);
                    if (!cancelled) setPaymentOptionsLoadFailed(true);
                } finally {
                    if (!cancelled) setLoadingBranch(false);
                }
            };
            loadShopDetails();
        } else {
            navigate("/cart");
        }

        return () => {
            cancelled = true;
        };
    }, [groupedCartItems, navigate]);

    useEffect(() => {
        if (customer.name && !customerName) setCustomerName(customer.name);
        if (customer.phone && !customerPhone) setCustomerPhone(customer.phone);
    }, [customer]);

    const handleNavigateToStore = () => {
        const lat = Number(branchDetails?.latitude);
        const lng = Number(branchDetails?.longitude);

        if (!lat || !lng) {
            toast.error("Store location is not available.");
            return;
        }

        const destination = `${lat},${lng}`;
        const url = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destination)}&travelmode=driving&basemap=satellite`;
        window.open(url, "_blank");
    };

    const getPickupDirections = () => {
        const shopLat = Number(branchDetails?.latitude);
        const shopLng = Number(branchDetails?.longitude);

        if (!shopLat || !shopLng) {
            toast.error("Store location is unavailable.");
            return;
        }

        if (!navigator.geolocation) {
            handleNavigateToStore();
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                const currentLat = position.coords.latitude;
                const currentLng = position.coords.longitude;

                setCustomerLocation({
                    lat: currentLat,
                    lng: currentLng,
                });

                const url =
                    `https://www.google.com/maps/dir/?api=1` +
                    `&origin=${currentLat},${currentLng}` +
                    `&destination=${shopLat},${shopLng}` +
                    `&travelmode=driving` +
                    `&basemap=satellite`;

                window.open(url, "_blank");
            },
            () => {
                handleNavigateToStore();
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
            }
        );
    };

    const handleGetLocation = () => {
        setGettingLocation(true);
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    setMapPosition({
                        lat: position.coords.latitude,
                        lng: position.coords.longitude,
                    });
                    setShowMap(true);
                    setGettingLocation(false);
                },
                (error) => {
                    console.error("Error getting location", error);
                    setErrorMessage("Failed to get location. Please select manually on map.");
                    setGettingLocation(false);
                    setMapPosition({
                        lat: Number(branchDetails?.latitude) || -6.369028,
                        lng: Number(branchDetails?.longitude) || 34.888822
                    });
                    setShowMap(true);
                }
            );
        } else {
            setGettingLocation(false);
            setMapPosition({
                lat: Number(branchDetails?.latitude) || -6.369028,
                lng: Number(branchDetails?.longitude) || 34.888822
            });
            setShowMap(true);
        }
    };

    const handlePlaceOrder = async () => {
        if (!customerName.trim() || !customerPhone.trim()) {
            setErrorMessage("Please enter your name and phone number.");
            return;
        }

        if (paymentMethod && paymentMethod !== "cash" && !transactionId.trim()) {
            setErrorMessage("Please enter the Transaction ID / Reference.");
            return;
        }

        setSubmitting(true);
        setErrorMessage("");

        try {
            // Append transaction details to note
            let formattedNote = addressText.trim() ? `Address: ${addressText.trim()}` : "";
            if (paymentMethod && paymentMethod !== "cash" && transactionId) {
                formattedNote += `\nPayment Method: ${paymentMethod}\nTransaction Ref: ${transactionId.trim()}`;
            }

            const payload = {
                cart_items: cartItems.map((item) => ({
                    id: item.id,
                    qty: item.qty,
                    price: item.price,
                })),
                customer_name: customerName.trim(),
                customer_phone: customerPhone.trim(),
                payment_method: paymentMethod || "not_selected",
                delivery_method: deliveryMethod,
                delivery_fee: 0,
                delivery_latitude: deliveryMethod === "delivery" && mapPosition ? mapPosition.lat : null,
                delivery_longitude: deliveryMethod === "delivery" && mapPosition ? mapPosition.lng : null,
                transaction_id: paymentMethod !== "cash" && transactionId ? transactionId.trim() : null,
                note: formattedNote.trim() || null,
            };

            const res = await shopApi.placeOrder(payload);

            const rawOrders = res.data?.order_numbers || res.order_numbers || res.data || [];
            const createdOrders = Array.isArray(rawOrders)
                ? rawOrders.map((item) => (typeof item === "object" ? item.order_number || String(item) : String(item)))
                : typeof rawOrders === "string"
                    ? [rawOrders]
                    : [];

            savePlacedOrderNumbers(createdOrders);
            saveCustomerProfile({
                name: customerName.trim(),
                phone: customerPhone.trim(),
            });

            clearCart();
            setOrderSuccess({ orders: createdOrders });
        } catch (err) {
            console.error("Place order failed:", err);
            setErrorMessage(err.message || "Failed to place order. Please try again.");
        } finally {
            setSubmitting(false);
        }
    };

    const copyToClipboard = (text) => {
        navigator.clipboard.writeText(text);
        toast.success("Copied to clipboard!");
    };

    const renderStepper = () => (
        <div className="flex items-center justify-between mb-8 relative px-4">
            <div className="absolute left-6 right-6 top-1/2 -translate-y-1/2 h-1 bg-slate-200 z-0 rounded-full" />
            <div
                className="absolute left-6 top-1/2 -translate-y-1/2 h-1 bg-[#15803D] z-0 transition-all duration-500 ease-in-out rounded-full"
                style={{ width: `calc(${(Math.min(step, 2) / 2) * 100}% - ${step === 0 ? 0 : 48}px)` }} // Approximate fill
            />

            {[
                { title: "Delivery", idx: 0 },
                { title: "Payment", idx: 1 },
                { title: "Review", idx: 2 }, // Merged step 2 & 3 for stepper UI simplicity
            ].map((s) => {
                const isActive = step >= s.idx;
                const isPassed = step > s.idx;

                return (
                    <div key={s.idx} className="relative z-10 flex flex-col items-center gap-2 bg-[#F8FAFC]">
                        <div
                            className={`w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs transition-colors duration-300 ${isActive ? "bg-[#15803D] text-white" : "bg-white border-2 border-slate-300 text-slate-400"
                                }`}
                        >
                            {isPassed ? <CheckCircle2 size={16} /> : <span className={isActive ? "text-white" : "text-slate-400"}>●</span>}
                        </div>
                        <span className={`text-[10px] font-bold uppercase tracking-wider ${isActive ? "text-slate-900" : "text-slate-400"}`}>
                            {s.title}
                        </span>
                    </div>
                );
            })}
        </div>
    );

    if (orderSuccess) {
        return (
            <div className="flex min-h-screen flex-col items-center justify-center bg-[#F8FAFC] px-4 pb-24 relative overflow-hidden">
                {/* Decorative background circles */}
                <div className="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[300px] h-[300px] bg-green-100 rounded-full blur-3xl opacity-50 pointer-events-none" />

                <div className="flex flex-col items-center text-center z-10 w-full max-w-md animate-in zoom-in-95 duration-500">
                    <div className="relative mb-6">
                        <div className="flex h-24 w-24 items-center justify-center rounded-full bg-[#15803D] text-white shadow-xl shadow-green-900/20">
                            <Check size={48} strokeWidth={3} />
                        </div>
                        <div className="absolute -top-2 -right-2 w-8 h-8 bg-yellow-400 rounded-full flex items-center justify-center text-yellow-900 animate-bounce shadow-md">
                            <SparklesIcon size={16} />
                        </div>
                    </div>

                    <h1 className="text-3xl font-black text-slate-900 tracking-tight">
                        Order Received!
                    </h1>
                    <p className="mt-3 text-sm text-slate-600 font-medium px-4">
                        Your order has been received and is waiting for payment confirmation from the seller.
                    </p>

                    <div className="mt-8 flex flex-col gap-0 rounded-2xl border border-slate-200 bg-white w-full overflow-hidden shadow-sm">
                        <div className="bg-slate-50 border-b border-slate-200 px-5 py-3">
                            <h3 className="text-xs font-bold uppercase tracking-wider text-slate-500 text-left">Order Details</h3>
                        </div>

                        <div className="p-5 flex flex-col gap-4">
                            {orderSuccess.orders.map((num, i) => (
                                <div key={i} className="flex items-center justify-between font-medium text-sm">
                                    <span className="text-slate-500">Order Number</span>
                                    <span className="font-bold text-slate-900">#{num}</span>
                                </div>
                            ))}
                            <div className="flex items-center justify-between font-medium text-sm">
                                <span className="text-slate-500">Date</span>
                                <span className="font-bold text-slate-900">{new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })}</span>
                            </div>
                            <div className="flex items-center justify-between font-medium text-sm">
                                <span className="text-slate-500">Total Amount</span>
                                <span className="font-bold text-slate-900">TZS {money(cartTotal)}</span>
                            </div>
                            <div className="flex items-center justify-between font-medium text-sm">
                                <span className="text-slate-500">Payment Method</span>
                                <span className="font-bold text-slate-900 capitalize">
                                    {paymentMethod === "cash"
                                        ? "Cash"
                                        : selectedPaymentDetails
                                            ? `${selectedPaymentDetails.type === "bank" ? "Bank" : "Lipa Number"}${selectedPaymentDetails.provider || selectedPaymentDetails.name ? ` · ${selectedPaymentDetails.provider || selectedPaymentDetails.name}` : ""}`
                                            : "Payment to be arranged"}
                                </span>
                            </div>
                            {paymentMethod !== "cash" && transactionId && (
                                <div className="flex items-center justify-between font-medium text-sm">
                                    <span className="text-slate-500">Transaction ID</span>
                                    <span className="font-bold text-slate-900 uppercase">{transactionId}</span>
                                </div>
                            )}
                            <div className="flex items-center justify-between font-medium text-sm pt-3 border-t border-dashed border-slate-200">
                                <span className="text-slate-500">Status</span>
                                <span className="font-bold text-orange-600 flex items-center gap-1.5">
                                    <Clock size={14} /> Pending Confirmation
                                </span>
                            </div>
                        </div>
                    </div>

                    <div className="mt-6 flex flex-col gap-3 w-full">
                        <button onClick={() => navigate("/orders")} className="w-full rounded-2xl bg-[#15803D] py-4 text-sm font-black text-white shadow-lg shadow-green-900/10 transition hover:bg-[#166534]">
                            View My Orders
                        </button>
                        <button onClick={() => navigate("/")} className="w-full rounded-2xl border-2 border-slate-200 bg-white py-4 text-sm font-bold text-slate-700 transition hover:bg-slate-50 hover:border-slate-300">
                            Continue Shopping
                        </button>
                    </div>
                </div>

                <BottomNavigation />
            </div>
        );
    }

    // Determine primary branch name
    const branchName = branchDetails?.name || (groupedCartItems[0] ? groupedCartItems[0].branchName : "Store");

    return (
        <div className="min-h-screen bg-[#F8FAFC] text-slate-900 pb-32">
            <header className="sticky top-0 z-50 border-b border-slate-200 bg-white/95 backdrop-blur">
                <div className="mx-auto flex h-16 max-w-xl items-center px-4">
                    <button
                        onClick={() => {
                            if (step > 0) {
                                if (step === 3) setStep(selectedPaymentDetails ? 2 : 1);
                                else if (step === 2) setStep(1);
                                else if (step === 1) setStep(0);
                            } else {
                                navigate("/cart");
                            }
                        }}
                        className="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 transition hover:bg-slate-200"
                    >
                        <ArrowLeft size={20} />
                    </button>
                    <h1 className="ml-4 text-lg font-black text-slate-900">
                        {step === 0 && "Delivery Summary"}
                        {step === 1 && "Payment"}
                        {step === 2 && (isBankPayment(selectedPaymentDetails) ? "Bank Transfer Details" : "Pay with Lipa Number")}
                        {step === 3 && "I Have Paid"}
                    </h1>
                </div>
            </header>

            <main className="mx-auto max-w-xl px-4 py-6">
                {(step === 0 || step === 1) && renderStepper()}

                {errorMessage && (
                    <div className="mb-6 flex items-start gap-3 rounded-2xl bg-red-50 p-4 text-sm font-semibold text-red-600 animate-in slide-in-from-top-2">
                        <AlertCircle size={20} className="shrink-0 mt-0.5" />
                        <p>{errorMessage}</p>
                    </div>
                )}

                {/* STEP 0: DELIVERY SUMMARY */}
                {step === 0 && (
                    <div className="space-y-4 animate-in slide-in-from-right-4 duration-300">

                        <div className="bg-white rounded-3xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
                            {/* Decorative line */}
                            <div className="absolute left-9 top-[60px] bottom-[60px] w-0.5 border-l-2 border-dashed border-slate-200 z-0" />

                            <div className="flex gap-4 relative z-10 mb-6">
                                <div className="flex flex-col items-center gap-1 mt-1">
                                    <div className="w-5 h-5 rounded-full bg-slate-100 border-2 border-slate-300 flex items-center justify-center z-10">
                                        <Store size={10} className="text-slate-500" />
                                    </div>
                                </div>
                                <div className="flex-1">
                                    <p className="text-xs font-semibold text-slate-500 mb-0.5">From (Shop)</p>
                                    <p className="font-bold text-slate-900">{branchName}</p>
                                </div>
                            </div>

                            <div className="flex gap-4 relative z-10">
                                <div className="flex flex-col items-center gap-1 mt-1">
                                    <div className="w-5 h-5 rounded-full bg-green-100 border-2 border-[#15803D] flex items-center justify-center z-10">
                                        <MapPin size={10} className="text-[#15803D]" />
                                    </div>
                                </div>
                                <div className="flex-1">
                                    <p className="text-xs font-semibold text-slate-500 mb-0.5">To (You)</p>

                                    <div className="flex gap-2 mb-3">
                                        <button
                                            onClick={() => setDeliveryMethod("delivery")}
                                            className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-colors ${deliveryMethod === "delivery" ? "bg-[#15803D] text-white" : "bg-slate-100 text-slate-600"}`}
                                        >
                                            Deliver to me
                                        </button>
                                        <button
                                            onClick={() => setDeliveryMethod("pickup")}
                                            className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-colors ${deliveryMethod === "pickup" ? "bg-[#15803D] text-white" : "bg-slate-100 text-slate-600"}`}
                                        >
                                            Pickup
                                        </button>
                                    </div>

                                    {deliveryMethod === "pickup" && (
                                        <div className="mt-4 rounded-2xl border border-green-200 bg-green-50/60 p-4">
                                            <div className="flex items-start gap-3">
                                                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#15803D] text-white">
                                                    <Store size={18} />
                                                </div>

                                                <div className="min-w-0 flex-1">
                                                    <p className="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                        Pickup Location
                                                    </p>

                                                    <h3 className="mt-0.5 font-black text-slate-900">
                                                        {branchDetails?.business?.name || branchName}
                                                    </h3>

                                                    {branchDetails?.address && (
                                                        <p className="mt-1 flex items-start gap-1 text-xs text-slate-500">
                                                            <MapPin size={13} className="mt-0.5 shrink-0 text-[#15803D]" />
                                                            <span>{branchDetails.address}</span>
                                                        </p>
                                                    )}
                                                </div>
                                            </div>

                                            <button
                                                type="button"
                                                onClick={getPickupDirections}
                                                className="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-[#15803D] py-3 text-sm font-black text-white transition hover:bg-[#166534]"
                                            >
                                                <Navigation size={17} />
                                                Get Directions
                                            </button>
                                        </div>
                                    )}

                                    {deliveryMethod === "delivery" && (
                                        <div className="space-y-3 mt-2">
                                            <p className="text-xs text-slate-500">
                                                Delivery location is optional. You can continue without setting it.
                                            </p>
                                            {!showMap && !gettingLocation ? (
                                                <button
                                                    onClick={handleGetLocation}
                                                    className="w-full flex items-center justify-center gap-2 bg-green-50 text-[#15803D] font-bold py-3 rounded-xl transition hover:bg-green-100 text-sm border border-green-200"
                                                >
                                                    <Navigation size={16} />
                                                    Set Delivery Location
                                                </button>
                                            ) : (
                                                <div className="space-y-3">
                                                    {gettingLocation ? (
                                                        <div className="h-[180px] bg-slate-100 animate-pulse rounded-xl flex items-center justify-center">
                                                            <MapPin size={24} className="text-slate-400 animate-bounce" />
                                                        </div>
                                                    ) : (
                                                        <div className="h-[180px] rounded-xl overflow-hidden border border-slate-200 relative">
                                                            <MapContainer
                                                                key="delivery-map"
                                                                center={mapPosition || [Number(branchDetails?.latitude) || -6.369, Number(branchDetails?.longitude) || 34.888]}
                                                                zoom={14}
                                                                style={{ height: "100%", width: "100%" }}
                                                                className="z-0"
                                                            >
                                                                <TileLayer url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png" />
                                                                <LocationPicker position={mapPosition} setPosition={setMapPosition} />
                                                            </MapContainer>
                                                            <div className="absolute top-2 left-2 right-2 bg-white/90 backdrop-blur rounded-lg p-1.5 text-[10px] font-bold text-slate-700 shadow-sm border border-slate-200 text-center pointer-events-none z-[400]">
                                                                Tap map to adjust pin
                                                            </div>
                                                        </div>
                                                    )}
                                                    <input
                                                        type="text"
                                                        placeholder="Street / Landmark (e.g. Sinza Mori)"
                                                        value={addressText}
                                                        onChange={(e) => setAddressText(e.target.value)}
                                                        className="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm outline-none focus:border-[#15803D]"
                                                    />
                                                </div>
                                            )}
                                        </div>
                                    )}
                                </div>
                            </div>
                        </div>

                        <button
                            onClick={() => {
                                setErrorMessage("");
                                setStep(1);
                            }}
                            className="w-full flex items-center justify-center bg-[#15803D] text-white font-black py-4 rounded-2xl shadow-lg shadow-green-900/10 transition hover:bg-[#166534] mt-6"
                        >
                            Continue to Payment
                        </button>
                    </div>
                )}

                {/* STEP 1: PAYMENT METHOD */}
                {step === 1 && (
                    <div className="space-y-6 animate-in slide-in-from-right-4 duration-300">
                        <div className="bg-white rounded-3xl p-5 border border-slate-200 shadow-sm">
                            <h2 className="text-base font-black mb-4 text-slate-900">Choose Payment Method</h2>

                            {loadingBranch ? (
                                <div className="py-8 flex justify-center">
                                    <div className="h-8 w-8 animate-spin rounded-full border-4 border-green-200 border-t-[#15803D]" />
                                </div>
                            ) : (
                                <div className="space-y-3">
                                    {/* Dynamic branch payment methods */}
                                    {branchDetails?.payment_methods && Array.isArray(branchDetails.payment_methods) && branchDetails.payment_methods.map((method, idx) => (
                                        <label key={idx} onClick={() => setPaymentMethod(method.provider || method.name)} className={`flex items-center gap-4 p-4 rounded-2xl border-2 transition-all cursor-pointer ${paymentMethod === (method.provider || method.name) ? "border-[#15803D] bg-green-50/50" : "border-slate-100 hover:border-slate-200"}`}>
                                            <div className="flex-1 flex items-center gap-3">
                                                <div className="w-10 h-10 bg-slate-100 rounded-full flex items-center justify-center shrink-0 border border-slate-200 overflow-hidden">
                                                    {/* Generic initials or icons for providers */}
                                                    <span className="font-black text-slate-400 text-xs">{(method.provider || method.name)?.substring(0, 2).toUpperCase()}</span>
                                                </div>
                                                <div>
                                                    <p className="font-bold text-slate-900 text-sm leading-tight">
                                                        {isBankPayment(method) ? "Bank Account" : "Lipa Number"} ({method.provider || method.name})
                                                    </p>
                                                    <p className="text-[10px] text-slate-500 font-medium mt-0.5">
                                                        {isBankPayment(method) ? "Bank account" : "Pay using"} {method.provider || method.name}
                                                    </p>
                                                </div>
                                            </div>
                                            <div className={`w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 ${paymentMethod === (method.provider || method.name) ? "border-[#15803D]" : "border-slate-300"}`}>
                                                {paymentMethod === (method.provider || method.name) && <div className="w-2.5 h-2.5 rounded-full bg-[#15803D]" />}
                                            </div>
                                        </label>
                                    ))}
                                    {paymentOptionsLoadFailed ? (
                                        <div className="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                                            Could not load payment details right now. You can still place your order; the seller will contact you to arrange payment.
                                        </div>
                                    ) : (!Array.isArray(branchDetails?.payment_methods) || branchDetails.payment_methods.length === 0) && (
                                        <div className="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                                            No payment option is available right now. You can still place your order; the seller will contact you to arrange payment.
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>

                        <div className="bg-white rounded-3xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
                            <span className="font-bold text-slate-900">Total Amount</span>
                            <span className="font-black text-lg text-slate-900">TZS {money(cartTotal)}</span>
                        </div>

                        <button
                            onClick={() => {
                                setErrorMessage("");
                                if (!paymentMethod || paymentMethod === "cash") {
                                    setStep(3); // Skip Lipa details
                                } else {
                                    const methodDetails = branchDetails.payment_methods.find(m => (m.provider || m.name) === paymentMethod);
                                    setSelectedPaymentDetails(methodDetails);
                                    setStep(2);
                                }
                            }}
                            className="w-full flex items-center justify-center bg-[#15803D] text-white font-black py-4 rounded-2xl shadow-lg shadow-green-900/10 transition hover:bg-[#166534]"
                        >
                            Continue
                        </button>
                    </div>
                )}

                {/* STEP 2: LIPA NUMBER DETAILS */}
                {step === 2 && selectedPaymentDetails && (
                    <div className="space-y-6 animate-in slide-in-from-right-4 duration-300">

                        <div className="flex items-center gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
                            <div className="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center overflow-hidden shrink-0">
                                {/* placeholder for shop avatar */}
                                <Store size={18} className="text-slate-400" />
                            </div>
                            <div>
                                <p className="font-bold text-slate-900 text-sm flex items-center gap-1">
                                    {branchDetails?.business?.name || branchName}
                                    <CheckCircle2 size={14} className="text-green-500" />
                                </p>
                                <p className="text-[10px] text-slate-500">{branchName}</p>
                            </div>
                        </div>

                        <div className="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm text-center">
                            <p className="text-xs text-slate-500 font-medium mb-2">
                                Pay the exact amount below to the {isBankPayment(selectedPaymentDetails) ? "bank account" : "Lipa Number"}.
                            </p>
                            <h2 className="text-3xl font-black text-[#15803D] mb-1">
                                TZS {money(cartTotal)}
                            </h2>
                            <p className="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-8">Amount to pay</p>

                            <div className="text-left mb-6">
                                <p className="text-xs font-bold text-slate-700 mb-1">
                                    {isBankPayment(selectedPaymentDetails) ? "Bank Account" : "Lipa Number"}
                                    {" · "}{selectedPaymentDetails.provider || selectedPaymentDetails.name}
                                </p>
                                <div className="flex items-center justify-between border border-slate-200 rounded-xl p-3 bg-slate-50">
                                    <span className="font-black text-2xl tracking-widest text-slate-900">{selectedPaymentDetails.account_number}</span>
                                    <button
                                        onClick={() => copyToClipboard(selectedPaymentDetails.account_number)}
                                        className="text-[#15803D] font-bold text-xs flex items-center gap-1 bg-green-100 px-3 py-1.5 rounded-lg transition hover:bg-green-200"
                                    >
                                        Copy
                                    </button>
                                </div>
                            </div>

                            <div className="text-left mb-8">
                                <p className="text-[10px] uppercase font-bold text-slate-400 mb-0.5">Account Name</p>
                                <p className="font-bold text-slate-900 text-sm uppercase">{selectedPaymentDetails.account_name}</p>
                            </div>

                            {(selectedPaymentDetails.instructions || branchDetails?.payment_instructions) && (
                                <div className="text-left rounded-xl border border-blue-100 bg-blue-50 p-3">
                                    <p className="text-[10px] uppercase font-bold text-slate-500 mb-1">Payment Instructions</p>
                                    <p className="text-xs text-slate-700 leading-relaxed">
                                        {selectedPaymentDetails.instructions || branchDetails.payment_instructions}
                                    </p>
                                </div>
                            )}

                        </div>

                        <button
                            onClick={() => setStep(3)}
                            className="w-full flex items-center justify-center bg-[#15803D] text-white font-black py-4 rounded-2xl shadow-lg shadow-green-900/10 transition hover:bg-[#166534]"
                        >
                            I Have Paid
                        </button>
                    </div>
                )}

                {/* STEP 3: TRANSACTION ID (or Final Review for Cash) */}
                {step === 3 && (
                    <div className="space-y-6 animate-in slide-in-from-right-4 duration-300">
                        <div className="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm text-center pt-8">

                            <div className="flex justify-center mb-6 relative">
                                <div className="absolute w-24 h-24 bg-yellow-100/50 rounded-full animate-pulse" />
                                <div className="w-16 h-16 bg-white border-2 border-slate-100 rounded-2xl shadow-sm flex items-center justify-center relative z-10">
                                    <Smartphone className="text-slate-700" size={28} />
                                    <div className="absolute -bottom-2 -right-2 w-7 h-7 bg-green-500 rounded-full flex items-center justify-center border-2 border-white">
                                        <Check size={14} className="text-white" strokeWidth={3} />
                                    </div>
                                </div>
                            </div>

                            <h2 className="text-lg font-black text-slate-900 mb-2">Thank you!</h2>

                            {paymentMethod && paymentMethod !== "cash" ? (
                                <p className="text-xs text-slate-500 font-medium leading-relaxed mb-8 px-4">
                                    Please enter your transaction ID / reference number to help the seller confirm your payment.
                                </p>
                            ) : !paymentMethod ? (
                                <p className="text-xs text-slate-500 font-medium leading-relaxed mb-8 px-4">
                                    No payment option was provided by the seller. Confirm your details to place the order; the seller will contact you to arrange payment.
                                </p>
                            ) : (
                                <p className="text-xs text-slate-500 font-medium leading-relaxed mb-8 px-4">
                                    Please confirm your details to place your Cash on Delivery order.
                                </p>
                            )}

                            <div className="text-left space-y-4">
                                {/* Name and Phone inputs required for final submission */}
                                <div>
                                    <label className="block text-[10px] font-bold text-slate-700 uppercase mb-1">
                                        Your Name
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={customerName}
                                        onChange={(e) => setCustomerName(e.target.value)}
                                        className="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm outline-none transition focus:border-[#15803D]"
                                    />
                                </div>

                                <div>
                                    <label className="block text-[10px] font-bold text-slate-700 uppercase mb-1">
                                        Phone Number
                                    </label>
                                    <input
                                        type="tel"
                                        required
                                        value={customerPhone}
                                        onChange={(e) => setCustomerPhone(e.target.value)}
                                        className="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm outline-none transition focus:border-[#15803D]"
                                    />
                                </div>

                                {paymentMethod && paymentMethod !== "cash" && (
                                    <div className="pt-2">
                                        <label className="block text-[10px] font-bold text-slate-700 uppercase mb-1">
                                            Transaction ID / Reference
                                        </label>
                                        <input
                                            type="text"
                                            required
                                            placeholder="e.g. AB12CD34EF"
                                            value={transactionId}
                                            onChange={(e) => setTransactionId(e.target.value)}
                                            className="h-12 w-full rounded-xl border-2 border-slate-200 bg-white px-4 text-sm font-bold uppercase tracking-wider outline-none transition focus:border-[#15803D] focus:ring-4 focus:ring-green-700/10 placeholder:font-normal placeholder:normal-case placeholder:tracking-normal"
                                        />
                                        <div className="mt-2 flex items-start gap-1.5 px-1">
                                            <Info size={12} className="text-slate-400 mt-0.5 shrink-0" />
                                            <p className="text-[10px] text-slate-500 font-medium">
                                                You can find the transaction ID in your payment confirmation message.
                                            </p>
                                        </div>
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="space-y-3">
                            <button
                                onClick={handlePlaceOrder}
                                disabled={submitting}
                                className="w-full flex items-center justify-center gap-2 bg-[#15803D] text-white font-black py-4 rounded-2xl shadow-lg shadow-green-900/10 transition hover:bg-[#166534] disabled:opacity-50"
                            >
                                {submitting ? (
                                    <>
                                        <div className="h-5 w-5 animate-spin rounded-full border-2 border-white border-t-transparent" />
                                        <span>Submitting...</span>
                                    </>
                                ) : (
                                    <span>Submit Order</span>
                                )}
                            </button>
                            <button
                                onClick={() => setStep(selectedPaymentDetails ? 2 : 1)}
                                disabled={submitting}
                                className="w-full font-bold text-sm text-slate-500 py-3 rounded-2xl transition hover:bg-slate-100 disabled:opacity-50"
                            >
                                Cancel
                            </button>
                        </div>
                    </div>
                )}
            </main>

            {/* Show bottom nav unless we are in the success screen (handled above) */}
            <BottomNavigation />
        </div>
    );
}
// Helper icon to mock decorations
function SparklesIcon(props) {
    return <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" {...props}><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z" /><path d="M20 3v4" /><path d="M22 5h-4" /><path d="M4 17v2" /><path d="M5 18H3" /></svg>;
}
