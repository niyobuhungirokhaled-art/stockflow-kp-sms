import { useEffect, useMemo, useState } from "react";
import { Link, useNavigate, useParams } from "react-router-dom";
import {
    ArrowLeft,
    Check,
    Heart,
    MessageCircle,
    Minus,
    Package,
    Plus,
    Share2,
    ShieldCheck,
    ShoppingCart,
    Star,
    Store,
    Truck,
    ArrowRight,
    Tag,
    Clock3,
    MapPin,
} from "lucide-react";
import { motion } from "framer-motion";
import toast from "react-hot-toast";

import { shopApi } from "../services/api";
import { useCart } from "../context/CartContext";
import { useCustomer } from "../context/CustomerContext";
import { useBranch } from "../context/BranchContext";
import BottomNavigation from "../components/BottomNavigation";

const getBackendUrl = () => {
    if (import.meta.env.VITE_BACKEND_URL) return import.meta.env.VITE_BACKEND_URL;
    const host = typeof window !== "undefined" && window.location?.hostname ? window.location.hostname : "127.0.0.1";
    return `http://${host}:8000`;
};
const BACKEND_URL = getBackendUrl();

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

export default function ProductDetailsPage() {
    const { productId: encodedId } = useParams();
    
    let productId = encodedId;
    try {
        if (encodedId) {
            const decoded = atob(encodedId);
            if (decoded && !isNaN(Number(decoded))) {
                productId = decoded;
            }
        }
    } catch (e) {}

    const navigate = useNavigate();

    const [product, setProduct] = useState(null);
    const [relatedProducts, setRelatedProducts] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [selectedImage, setSelectedImage] = useState(null);
    const [quantity, setQuantity] = useState(1);
    const [activeTab, setActiveTab] = useState("overview");
    const [addedToCart, setAddedToCart] = useState(false);

    const { customer } = useCustomer();
    const { activeBranchId, isBranchLocked } = useBranch();
    const [isLiked, setIsLiked] = useState(false);
    const [likesCount, setLikesCount] = useState(0);

    const { cartCount, addToCart } = useCart();

    useEffect(() => {
        if (product) {
            setLikesCount(Number(product.likes_count || 0));
            setIsLiked(Boolean(product.is_liked));
        }
    }, [product]);

    const handleShare = async () => {
        const productName = product?.name || "Product";
        const shareUrl = window.location.href;

        if (navigator.share) {
            try {
                await navigator.share({
                    title: productName,
                    url: shareUrl,
                });
                return;
            } catch (err) {}
        }

        try {
            await navigator.clipboard.writeText(shareUrl);
            toast.success("Link copied to clipboard!");
        } catch (err) {
            console.error("Failed to copy link:", err);
        }
    };

    const handleWhatsAppShare = () => {
        const productName = product?.name || "Product";
        const text = `Habari! Angalia bidhaa hii: ${productName} (TZS ${money(price)}) kupitia StockFlowKP: ${window.location.href}`;
        window.open(`https://api.whatsapp.com/send?text=${encodeURIComponent(text)}`, "_blank");
    };

    const handleToggleLike = async () => {
        if (!product) return;
        try {
            const payload = {
                customer_phone: customer?.phone || null,
                customer_name: customer?.name || null,
            };
            const res = await shopApi.toggleLike(product.id, payload);

            if (res.status === "success" || res.is_liked !== undefined) {
                setIsLiked(Boolean(res.is_liked));
                if (res.likes_count !== undefined) {
                    setLikesCount(Number(res.likes_count));
                } else {
                    setLikesCount((prev) => (res.is_liked ? prev + 1 : Math.max(0, prev - 1)));
                }
            }
        } catch (err) {
            console.error("❌ Toggle product like failed:", err);
        }
    };

    useEffect(() => {
        setLoading(true);
        setError(null);
        window.scrollTo(0, 0);

        shopApi
            .getProduct(productId)
            .then((res) => {
                const data = res.data || res;
                setProduct(data);

                const primaryImage =
                    mediaUrl(data.image) ||
                    mediaUrl(data.descriptions?.[0]?.image) ||
                    (data.descriptions?.[0]?.images?.length > 0
                        ? mediaUrl(data.descriptions[0].images[0])
                        : null);

                setSelectedImage(primaryImage);
            })
            .catch((err) => {
                console.error("Fetch product error:", err);
                setError(err.message || "Failed to load product details.");
            })
            .finally(() => setLoading(false));
    }, [productId]);

    useEffect(() => {
        const fetchRelated = async () => {
            const branchId = product?.branch_id || product?.branch?.id;
            if (!branchId) return;

            try {
                const fetchShop = shopApi.getShopDetails ? shopApi.getShopDetails.bind(shopApi) : shopApi.getShop.bind(shopApi);
                const res = await fetchShop(branchId);
                const data = res?.data?.data || res?.data || res || {};
                let list = Array.isArray(data.products) ? data.products : [];
                
                const catId = product?.category_id || product?.category?.id;
                if (catId) {
                    list.sort((a, b) => {
                        const aCat = a.category_id || a.category?.id;
                        const bCat = b.category_id || b.category?.id;
                        if (aCat === catId && bCat !== catId) return -1;
                        if (aCat !== catId && bCat === catId) return 1;
                        return 0;
                    });
                }

                const finalProducts = list.filter(p => String(p.id) !== String(product?.id)).slice(0, 4);
                
                setRelatedProducts(finalProducts);
            } catch (err) {
                console.error("Failed to load related products", err);
            }
        };

        if (product?.id) {
            fetchRelated();
        }
    }, [product]);

    const descriptionData = useMemo(() => {
        return product?.descriptions?.[0] || {};
    }, [product]);

    const galleryImages = useMemo(() => {
        const list = [];
        if (product?.image) {
            const mainUrl = mediaUrl(product.image);
            if (mainUrl) list.push(mainUrl);
        }
        if (Array.isArray(descriptionData?.images)) {
            descriptionData.images.forEach((img) => {
                const imgUrl = mediaUrl(img);
                if (imgUrl && !list.includes(imgUrl)) {
                    list.push(imgUrl);
                }
            });
        }
        return list;
    }, [product, descriptionData]);

    const specifications = useMemo(() => {
        const specs = descriptionData?.specifications;

        if (!specs) return null;

        if (typeof specs === "object" && !Array.isArray(specs)) {
            return Object.entries(specs).map(([key, val]) => ({
                label: key.replace(/_/g, " ").replace(/\b\w/g, (l) => l.toUpperCase()),
                value: String(val),
            }));
        }

        if (Array.isArray(specs)) {
            return specs.map((item) => {
                if (typeof item === "object") {
                    return {
                        label: item.key || item.name || item.label || "Spec",
                        value: item.value || item.val || "",
                    };
                }
                return { label: "Note", value: String(item) };
            });
        }

        return null;
    }, [descriptionData]);

    const tags = useMemo(() => {
        const t = descriptionData?.tags;
        if (Array.isArray(t)) return t;
        if (typeof t === "string") return t.split(",").map((s) => s.trim());
        return [];
    }, [descriptionData]);

    const totalStock = Number(product?.stocks_sum_quantity || 0);
    const reservedStock = Number(product?.pending_reserved_quantity || 0);
    const availableStock = Math.max(0, totalStock - reservedStock);

    const price = Number(
        product?.sell_price ??
        product?.selling_price ??
        product?.retail_price ??
        product?.price ??
        0
    );

    const handleAddToCart = () => {
        if (product) {
            addToCart(product, quantity);
            toast.success(`"${product.name}" added to cart!`);
            setAddedToCart(true);
            setTimeout(() => setAddedToCart(false), 2000);
        }
    };

    if (loading) {
        return (
            <div className="min-h-screen bg-[#F8FAFC] p-4 lg:p-8 animate-pulse">
                <div className="mx-auto max-w-[1450px]">
                    <div className="h-14 bg-slate-200 rounded-2xl w-full mb-6" />
                    <div className="flex flex-col md:flex-row gap-8">
                        <div className="w-full md:w-[45%] h-[400px] lg:h-[500px] bg-slate-200 rounded-[30px]" />
                        <div className="flex-1 space-y-4">
                            <div className="h-8 bg-slate-200 rounded-lg w-3/4" />
                            <div className="h-6 bg-slate-200 rounded-lg w-1/4" />
                            <div className="h-12 bg-slate-200 rounded-xl w-full mt-6" />
                            <div className="h-40 bg-slate-200 rounded-2xl w-full mt-6" />
                        </div>
                    </div>
                </div>
            </div>
        );
    }

    if (error || !product) {
        return (
            <div className="flex min-h-screen flex-col items-center justify-center bg-[#F8FAFC] px-4 text-center">
                <div className="flex h-16 w-16 items-center justify-center rounded-full bg-red-50 text-red-600">
                    <Package size={32} />
                </div>
                <h2 className="mt-4 text-2xl font-black text-slate-900">Product Not Found</h2>
                <p className="mt-2 text-sm text-slate-500">
                    {error || "The requested product is not available or offline."}
                </p>
                <Link
                    to={(isBranchLocked && activeBranchId) ? `/store/${activeBranchId}` : "/"}
                    className="mt-6 inline-flex items-center gap-2 rounded-xl bg-[#15803D] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#166534]"
                >
                    <ArrowLeft size={18} /> {isBranchLocked ? "Back to Store" : "Back to Marketplace"}
                </Link>
            </div>
        );
    }

    return (
        <div className="min-h-screen bg-[#F8FAFC] text-slate-900 pb-36 md:pb-16 overflow-x-hidden">
            <header className="sticky top-0 z-50 border-b border-slate-200 bg-white/70 backdrop-blur-lg">
                <div className="mx-auto flex h-[64px] md:h-[72px] max-w-[1450px] items-center justify-between px-3 md:px-4 lg:px-8">
                    <Link
                        to={(isBranchLocked && activeBranchId) ? `/store/${activeBranchId}` : (product?.branch_id ? `/store/${product.branch_id}` : "/")}
                        className="flex items-center gap-1.5 md:gap-2 text-sm font-bold text-slate-700 transition hover:text-[#15803D] truncate pr-2"
                    >
                        <ArrowLeft size={20} className="shrink-0" />
                        <span className="hidden sm:inline truncate">{(isBranchLocked || product?.branch_id) ? `Back to Store` : "Back to Marketplace"}</span>
                        <span className="sm:hidden">Back</span>
                    </Link>

                    <div className="flex items-center gap-1.5 md:gap-2 shrink-0">
                        <button
                            onClick={handleToggleLike}
                            className={`flex h-9 w-9 md:h-10 md:w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 transition ${isLiked
                                    ? "bg-red-50 text-red-600 border-red-200"
                                    : "bg-white text-slate-700 hover:bg-slate-50"
                                }`}
                            title="Like product"
                        >
                            <Heart size={18} className={isLiked ? "fill-red-600 text-red-600" : ""} />
                        </button>

                        <button
                            onClick={handleWhatsAppShare}
                            className="flex h-9 md:h-10 items-center gap-1 md:gap-1.5 rounded-xl border border-emerald-500/30 bg-emerald-50 text-emerald-700 px-2 md:px-3 text-xs font-bold transition hover:bg-emerald-100/80 shadow-2xs shrink-0"
                            title="Share to WhatsApp"
                        >
                            <MessageCircle size={16} className="text-emerald-600 fill-emerald-600/20" />
                            <span className="hidden md:inline">WhatsApp</span>
                        </button>

                        <button
                            onClick={handleShare}
                            className="flex h-9 md:h-10 items-center gap-1 md:gap-1.5 rounded-xl border border-slate-200 bg-white px-2 md:px-3 text-xs font-bold text-slate-700 transition hover:bg-slate-50 shadow-2xs shrink-0"
                            title="Share product"
                        >
                            <Share2 size={16} />
                            <span className="hidden md:inline">Share</span>
                        </button>

                        <Link
                            to="/cart"
                            className="relative flex h-9 md:h-10 items-center gap-1 md:gap-2 rounded-xl border border-slate-200 bg-white px-2 md:px-3 text-xs font-bold text-slate-700 transition hover:border-[#15803D] hover:bg-green-50/50 hover:text-[#15803D] shrink-0"
                        >
                            <ShoppingCart size={18} className="text-[#15803D]" />
                            <span className="hidden md:inline">Cart</span>
                            {cartCount > 0 && (
                                <span className="absolute -top-1.5 -right-1.5 md:relative md:top-0 md:right-0 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#15803D] px-1 text-[10px] font-bold text-white border-2 border-white md:border-none shadow-sm md:shadow-none">
                                    {cartCount > 99 ? "99+" : cartCount}
                                </span>
                            )}
                        </Link>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-[1450px] px-3 md:px-4 py-4 md:py-6 lg:px-8">
                <div className="mb-4 md:mb-6 flex flex-wrap items-center gap-1.5 md:gap-2 text-[11px] md:text-xs font-semibold text-slate-500">
                    <Link
                        to={(isBranchLocked && activeBranchId) ? `/store/${activeBranchId}` : (product?.branch_id ? `/store/${product.branch_id}` : "/")}
                        className="hover:text-[#15803D] whitespace-nowrap"
                    >
                        {product?.branch?.business?.name || (isBranchLocked ? "Store" : "Marketplace")}
                    </Link>
                    <span className="text-slate-300">/</span>
                    {product.category && (
                        <>
                            <span className="whitespace-nowrap truncate max-w-[100px] md:max-w-none">{product.category.name}</span>
                            <span className="text-slate-300">/</span>
                        </>
                    )}
                    <span className="truncate text-slate-900 font-bold min-w-0 flex-1">{descriptionData.title || product.name}</span>
                </div>

                {/* PRODUCT HERO GRID: 45% Gallery + 55% Purchase Panel */}
                <div className="grid gap-4 md:gap-8 lg:grid-cols-12 lg:items-start">
                    {/* LEFT: GALLERY (45% / lg:col-span-5) */}
                    <div className="flex flex-col gap-3 md:gap-4 lg:col-span-5 w-full">
                        <div className="relative overflow-hidden rounded-[20px] md:rounded-3xl border border-slate-200 bg-white p-1 md:p-4 shadow-sm w-full">
                            <div className="relative flex aspect-[4/5] md:aspect-square max-h-[500px] md:max-h-[600px] w-full items-center justify-center overflow-hidden rounded-[16px] md:rounded-2xl bg-slate-50">
                                {selectedImage ? (
                                    <img
                                        src={selectedImage}
                                        alt={descriptionData.title || product.name}
                                        className="h-full w-full object-cover transition duration-300"
                                    />
                                ) : (
                                    <div className="flex h-full items-center justify-center text-slate-300">
                                        <Package size={60} strokeWidth={1.2} className="md:w-[70px] md:h-[70px]" />
                                    </div>
                                )}

                                <span
                                    className={`absolute left-3 top-3 md:left-4 md:top-4 rounded-full px-2.5 py-1 md:px-3 md:py-1 text-[10px] md:text-xs font-bold text-white shadow ${availableStock > 0 ? "bg-[#15803D]" : "bg-red-500"
                                        }`}
                                >
                                    {availableStock > 0 ? "In Stock" : "Out of Stock"}
                                </span>
                            </div>
                        </div>

                        {/* THUMBNAILS */}
                        {galleryImages.length > 1 && (
                            <div className="flex items-center gap-2 md:gap-3 overflow-x-auto pb-2 scrollbar-hide snap-x">
                                {galleryImages.map((img, idx) => (
                                    <button
                                        key={idx}
                                        onClick={() => setSelectedImage(img)}
                                        className={`h-16 w-16 md:h-20 md:w-20 shrink-0 overflow-hidden rounded-xl md:rounded-2xl border-2 transition snap-start ${selectedImage === img
                                                ? "border-[#15803D] shadow-md scale-[1.02] md:scale-105"
                                                : "border-slate-200 bg-white hover:border-slate-300"
                                            }`}
                                    >
                                        <img src={img} alt="" className="h-full w-full object-cover" />
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    {/* RIGHT: PURCHASE PANEL (55% / lg:col-span-7) */}
                    <div className="flex flex-col gap-4 md:gap-6 lg:col-span-7 w-full">
                        {/* UNIFIED PURCHASE CARD */}
                        <div className="flex flex-col gap-4 md:gap-5 rounded-[20px] md:rounded-3xl border border-slate-200 bg-white p-4 md:p-6 lg:p-8 shadow-sm">
                            {/* STORE PILL */}
                            <div className="flex items-center gap-1.5 md:gap-2 text-[10px] md:text-xs font-bold text-[#15803D]">
                                <Store size={14} className="md:w-[15px] md:h-[15px]" />
                                <span className="uppercase tracking-wider break-words line-clamp-1">
                                    {product.branch?.business?.name || "Store"}
                                    {product.branch?.name && ` • ${product.branch.name}`}
                                </span>
                            </div>

                            {/* PRODUCT TITLE */}
                            <h1 className="text-xl md:text-3xl lg:text-4xl font-black text-slate-900 leading-tight break-words">
                                {descriptionData.title || product.name}
                            </h1>

                            {/* COMBINED RATING • STOCK • BRANCH LINE */}
                            <div className="flex flex-wrap items-center gap-2 md:gap-3 text-[11px] md:text-xs font-bold text-slate-600">
                                <div className="flex items-center gap-1 rounded-md bg-amber-50 px-2 py-1 text-amber-800">
                                    <Star size={12} className="md:w-3.5 md:h-3.5 fill-amber-400 text-amber-400" />
                                    <span>{product.trust_rating || "3.5"}</span>
                                </div>

                                <span className="text-slate-300 hidden min-[360px]:inline">•</span>

                                <span className={availableStock > 0 ? "text-[#15803D]" : "text-red-500"}>
                                    {availableStock > 0 ? `${availableStock} available` : "Out of Stock"}
                                </span>

                                {product.branch?.name && (
                                    <>
                                        <span className="text-slate-300 hidden sm:inline">•</span>
                                        <span className="text-slate-500 font-medium truncate max-w-full block sm:inline">{product.branch.name}</span>
                                    </>
                                )}
                            </div>

                            {/* SHORT DESCRIPTION */}
                            {descriptionData.short_description && (
                                <p className="text-sm leading-relaxed text-slate-600 border-t border-slate-100 pt-3 break-words">
                                    {descriptionData.short_description}
                                </p>
                            )}

                            {/* PRICE DISPLAY */}
                            <div className="flex flex-wrap items-baseline gap-1 md:gap-2 border-t border-slate-100 pt-3 md:pt-4">
                                <span className="text-2xl md:text-3xl font-black text-[#15803D] break-words">
                                    TZS {money(price)}
                                </span>

                                {product.unit?.name && (
                                    <span className="text-[11px] md:text-xs font-semibold text-slate-500 whitespace-nowrap">
                                        / {product.unit.short_name || product.unit.name}
                                    </span>
                                )}
                            </div>

                            {/* QUANTITY & PRIMARY ACTION CTA */}
                            <div className="flex flex-col sm:flex-row gap-3 pt-2 items-stretch sm:items-center">
                                <div className="flex h-12 md:h-13 w-full sm:w-32 md:w-36 items-center justify-between rounded-xl md:rounded-2xl border border-slate-200 bg-slate-50 px-2 md:px-3">
                                    <button
                                        onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                                        disabled={quantity <= 1}
                                        className="flex h-8 w-8 md:h-9 md:w-9 items-center justify-center rounded-lg md:rounded-xl text-slate-700 transition hover:bg-white disabled:opacity-30"
                                    >
                                        <Minus size={14} className="md:w-4 md:h-4" />
                                    </button>

                                    <span className="font-black text-slate-900 text-sm md:text-base">{quantity}</span>

                                    <button
                                        onClick={() => setQuantity((q) => Math.min(availableStock || 99, q + 1))}
                                        disabled={availableStock <= 0 || quantity >= availableStock}
                                        className="flex h-8 w-8 md:h-9 md:w-9 items-center justify-center rounded-lg md:rounded-xl text-slate-700 transition hover:bg-white disabled:opacity-30"
                                    >
                                        <Plus size={14} className="md:w-4 md:h-4" />
                                    </button>
                                </div>

                                <div className="flex gap-2 w-full sm:w-auto flex-1">
                                    <button
                                        onClick={handleAddToCart}
                                        disabled={availableStock <= 0}
                                        className={`flex h-12 md:h-13 flex-1 items-center justify-between px-4 md:px-6 rounded-xl md:rounded-2xl text-xs md:text-sm font-black text-white transition shadow-md md:shadow-lg cursor-pointer ${addedToCart
                                                ? "bg-[#166534]"
                                                : availableStock > 0
                                                    ? "bg-[#15803D] hover:bg-[#166534] shadow-green-950/10"
                                                    : "bg-slate-300 cursor-not-allowed shadow-none"
                                            }`}
                                    >
                                        <div className="flex items-center gap-1.5 md:gap-2 whitespace-nowrap">
                                            {addedToCart ? <Check size={16} className="md:w-5 md:h-5" /> : <ShoppingCart size={16} className="md:w-5 md:h-5" />}
                                            <span>{addedToCart ? "Added!" : "Add to Cart"}</span>
                                        </div>

                                        <span className="text-[10px] md:text-xs font-extrabold text-white/90 hidden min-[360px]:inline ml-2">
                                            TZS {money(price * quantity)}
                                        </span>
                                    </button>

                                    <button
                                        onClick={handleToggleLike}
                                        className={`flex h-12 w-12 md:h-13 md:min-w-[52px] shrink-0 items-center justify-center gap-1 md:gap-1.5 rounded-xl md:rounded-2xl border px-1 md:px-3 transition ${isLiked
                                                ? "border-red-500 bg-red-50 text-red-600 shadow-sm"
                                                : "border-slate-200 bg-white text-slate-500 hover:border-red-200 hover:text-red-500"
                                            }`}
                                        title={isLiked ? "Unlike product" : "Like product"}
                                    >
                                        <Heart size={18} className={`md:w-5 md:h-5 ${isLiked ? "fill-red-600 text-red-600" : ""}`} />
                                        {likesCount > 0 && <span className="text-[10px] md:text-xs font-black hidden md:inline">{likesCount}</span>}
                                    </button>
                                </div>
                            </div>

                            {/* TRUST BADGES */}
                            <div className="grid grid-cols-1 min-[360px]:grid-cols-2 gap-2 md:gap-3 border-t border-slate-100 pt-3 md:pt-4 text-[10px] md:text-xs font-semibold text-slate-600">
                                <div className="flex items-center gap-1.5 md:gap-2">
                                    <ShieldCheck size={16} className="text-[#15803D] md:w-[18px] md:h-[18px]" />
                                    <span className="break-words">Verified Merchant</span>
                                </div>

                                <div className="flex items-center gap-1.5 md:gap-2">
                                    <Truck size={16} className="text-[#15803D] md:w-[18px] md:h-[18px]" />
                                    <span className="break-words">Store Pickup & Delivery</span>
                                </div>
                            </div>
                        </div>

                        {/* MERCHANT CARD ("SOLD BY") - PLACED DIRECTLY UNDER PURCHASE PANEL */}
                        {product.branch && (
                            <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 md:gap-4 rounded-[20px] md:rounded-3xl border border-slate-200 bg-white p-4 md:p-5 shadow-sm">
                                <div className="flex items-center gap-3 w-full min-w-0">
                                    {product.branch.logo || product.branch.business?.logo ? (
                                        <img
                                            src={mediaUrl(product.branch.logo) || mediaUrl(product.branch.business?.logo)}
                                            alt={product.branch.name}
                                            className="h-10 w-10 md:h-12 md:w-12 shrink-0 rounded-full border border-slate-200 object-cover"
                                        />
                                    ) : (
                                        <div className="flex h-10 w-10 md:h-12 md:w-12 shrink-0 items-center justify-center rounded-full bg-[#15803D] text-base md:text-lg font-black text-white">
                                            {product.branch.business?.name?.charAt(0) || "S"}
                                        </div>
                                    )}

                                    <div className="min-w-0 flex-1">
                                        <p className="text-[10px] md:text-[11px] font-bold uppercase tracking-wider text-slate-400">Sold by</p>
                                        <h4 className="truncate font-black text-slate-900 text-xs md:text-sm">
                                            {product.branch.business?.name || "Store"} • {product.branch.name}
                                        </h4>
                                        {product.branch.address && (
                                            <p className="truncate text-[10px] md:text-xs text-slate-500">
                                                {product.branch.address}
                                            </p>
                                        )}
                                    </div>
                                </div>

                                <Link
                                    to={`/store/${product.branch.id}`}
                                    className="shrink-0 w-full sm:w-auto text-center rounded-lg md:rounded-xl border border-[#15803D] px-3 md:px-4 py-1.5 md:py-2 text-[11px] md:text-xs font-bold text-[#15803D] transition hover:bg-[#15803D] hover:text-white whitespace-nowrap"
                                >
                                    View Store →
                                </Link>
                            </div>
                        )}
                    </div>
                </div>

                {/* TABS & DETAILS SECTION */}
                <div className="mt-8 md:mt-12 overflow-hidden w-full">
                    <div className="flex items-center gap-1 md:gap-2 border-b border-slate-200 pb-px overflow-x-auto scrollbar-hide whitespace-nowrap w-full">
                        <button
                            onClick={() => setActiveTab("overview")}
                            className="relative px-4 md:px-5 py-2 md:py-3 text-[13px] md:text-sm font-bold transition text-slate-500 hover:text-slate-900 shrink-0"
                        >
                            {activeTab === "overview" && (
                                <motion.div
                                    layoutId="activeProductTab"
                                    className="absolute bottom-0 left-0 right-0 h-0.5 bg-[#15803D]"
                                    transition={{ type: "spring", stiffness: 300, damping: 30 }}
                                />
                            )}
                            <span className={activeTab === "overview" ? "text-[#15803D] font-extrabold" : ""}>
                                Overview & Specs
                            </span>
                        </button>

                        <button
                            onClick={() => setActiveTab("store")}
                            className="relative px-4 md:px-5 py-2 md:py-3 text-[13px] md:text-sm font-bold transition text-slate-500 hover:text-slate-900 shrink-0"
                        >
                            {activeTab === "store" && (
                                <motion.div
                                    layoutId="activeProductTab"
                                    className="absolute bottom-0 left-0 right-0 h-0.5 bg-[#15803D]"
                                    transition={{ type: "spring", stiffness: 300, damping: 30 }}
                                />
                            )}
                            <span className={activeTab === "store" ? "text-[#15803D] font-extrabold" : ""}>
                                Store Info
                            </span>
                        </button>
                    </div>

                    <motion.div 
                        key={activeTab}
                        initial={{ opacity: 0, y: 12 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.25, ease: "easeOut" }}
                        className="mt-4 md:mt-6"
                    >
                        {activeTab === "overview" && (
                            <div className="grid gap-4 md:gap-8 lg:grid-cols-12 w-full">
                                <div className="flex flex-col gap-4 md:gap-6 lg:col-span-8 w-full min-w-0">
                                    {/* FULL DESCRIPTION */}
                                    {descriptionData.full_description && (
                                        <div className="rounded-[20px] md:rounded-3xl border border-slate-200 bg-white p-4 md:p-6 lg:p-8 w-full min-w-0 overflow-hidden">
                                            <h3 className="text-base md:text-lg font-black text-slate-900">Product Description</h3>
                                            <div className="prose prose-sm md:prose-base prose-slate mt-3 md:mt-4 max-w-none text-[13px] md:text-sm leading-relaxed text-slate-600 break-words overflow-hidden w-full">
                                                {descriptionData.full_description}
                                            </div>
                                        </div>
                                    )}

                                    {/* SPECIFICATIONS */}
                                    {specifications && specifications.length > 0 && (
                                        <div className="rounded-[20px] md:rounded-3xl border border-slate-200 bg-white p-4 md:p-6 lg:p-8 w-full">
                                            <h3 className="text-base md:text-lg font-black text-slate-900">Specifications</h3>
                                            <div className="mt-3 md:mt-4 divide-y divide-slate-100 border-t border-slate-100 text-[13px] md:text-sm">
                                                {specifications.map((spec, idx) => (
                                                    <div key={idx} className="flex flex-col sm:flex-row py-2.5 md:py-3 gap-1 md:gap-0">
                                                        <span className="w-full sm:w-1/3 shrink-0 font-bold text-slate-500 break-words pr-2">
                                                            {spec.label}
                                                        </span>
                                                        <span className="w-full sm:w-2/3 font-semibold text-slate-900 break-words">
                                                            {spec.value}
                                                        </span>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    )}

                                    {/* TAGS */}
                                    {tags.length > 0 && (
                                        <div className="flex flex-wrap items-center gap-1.5 md:gap-2">
                                            <Tag size={14} className="text-slate-400 md:w-[15px] md:h-[15px]" />
                                            {tags.map((tag, idx) => (
                                                <span
                                                    key={idx}
                                                    className="rounded-full bg-slate-100 px-2.5 py-1 md:px-3 text-[10px] md:text-xs font-semibold text-slate-600 break-words max-w-full truncate"
                                                >
                                                    #{tag}
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </div>
                        )}

                        {activeTab === "store" && product.branch && (
                            <div className="max-w-xl rounded-[20px] md:rounded-3xl border border-slate-200 bg-white p-4 md:p-6 lg:p-8 w-full min-w-0">
                                <h3 className="text-base md:text-lg font-black text-slate-900">Branch Details</h3>

                                <div className="mt-3 md:mt-4 flex flex-col gap-2 md:gap-3 text-[13px] md:text-sm text-slate-600">
                                    <p className="font-bold text-slate-900 break-words">
                                        {product.branch.business?.name || "Business"} — {product.branch.name}
                                    </p>

                                    {product.branch.address && (
                                        <div className="flex items-start md:items-center gap-1.5 md:gap-2">
                                            <MapPin size={16} className="text-[#15803D] mt-0.5 md:mt-0 shrink-0" />
                                            <span className="break-words">{product.branch.address}</span>
                                        </div>
                                    )}

                                    {product.branch.opening_time && product.branch.closing_time && (
                                        <div className="flex items-start md:items-center gap-1.5 md:gap-2">
                                            <Clock3 size={16} className="text-[#15803D] mt-0.5 md:mt-0 shrink-0" />
                                            <span className="break-words">
                                                Business Hours: {product.branch.opening_time.slice(0, 5)} - {product.branch.closing_time.slice(0, 5)}
                                            </span>
                                        </div>
                                    )}
                                </div>
                            </div>
                        )}
                    </motion.div>
                </div>

                {/* RELATED PRODUCTS / YOU MAY ALSO LIKE */}
                {relatedProducts.length > 0 && (
                    <div className="mt-8 md:mt-14 border-t border-slate-200 pt-6 md:pt-10 w-full min-w-0">
                        <div className="flex items-center justify-between gap-2">
                            <h3 className="text-lg md:text-xl font-black text-slate-900 truncate">More from this store</h3>
                            <Link to={`/store/${product?.branch_id || product?.branch?.id}`} className="flex items-center gap-1 text-[10px] md:text-xs font-bold text-[#15803D] shrink-0 whitespace-nowrap">
                                View Store <ArrowRight size={12} className="md:w-3.5 md:h-3.5" />
                            </Link>
                        </div>

                        <div className="mt-4 md:mt-5 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-4 w-full">
                            {relatedProducts.map((relProduct) => {
                                const relPrice = Number(
                                    relProduct.sell_price ??
                                    relProduct.selling_price ??
                                    relProduct.price ??
                                    0
                                );

                                const relImgUrl = mediaUrl(relProduct.image_url) || 
                                                  mediaUrl(relProduct.image) || 
                                                  mediaUrl(relProduct.descriptions?.[0]?.image) ||
                                                  (relProduct.descriptions?.[0]?.images?.length > 0 ? mediaUrl(relProduct.descriptions[0].images[0]) : null);

                                return (
                                    <Link
                                        key={relProduct.id}
                                        to={`/product/${btoa(String(relProduct.id))}`}
                                        className="group overflow-hidden rounded-[16px] md:rounded-[20px] border border-slate-100 bg-white p-1.5 md:p-2.5 transition-all duration-300 hover:-translate-y-1 hover:border-emerald-100 hover:shadow-[0_12px_40px_rgb(0,0,0,0.06)] min-w-0 w-full"
                                    >
                                        <div className="relative aspect-square overflow-hidden rounded-[12px] md:rounded-[14px] bg-slate-50 w-full">
                                            {relImgUrl ? (
                                                <img
                                                    src={relImgUrl}
                                                    alt={relProduct.name}
                                                    loading="lazy"
                                                    decoding="async"
                                                    className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-110"
                                                />
                                            ) : (
                                                <div className="flex h-full items-center justify-center text-slate-200">
                                                    <Package size={30} strokeWidth={1.5} className="md:w-10 md:h-10" />
                                                </div>
                                            )}
                                        </div>

                                        <div className="mt-2 md:mt-3 px-1 md:px-1.5 pb-1 w-full min-w-0">
                                            <h4 className="truncate text-[11px] md:text-[13px] font-black text-slate-900 leading-tight w-full">
                                                {relProduct.name}
                                            </h4>

                                            <p className="mt-1 md:mt-1.5 text-xs md:text-sm font-black text-[#15803D] truncate w-full">
                                                TZS {money(relPrice)}
                                            </p>
                                        </div>
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                )}
            </main>

            {/* MOBILE STICKY BOTTOM PURCHASE BAR */}
            <div className="fixed bottom-[56px] min-[400px]:bottom-16 left-0 right-0 z-40 flex items-center justify-between gap-2 border-t border-slate-200 bg-white/95 px-3 py-2.5 min-[400px]:px-4 min-[400px]:py-3 shadow-[0_-4px_12px_rgba(0,0,0,0.05)] backdrop-blur md:hidden overflow-hidden">
                <div className="flex-1 min-w-0 truncate">
                    <span className="block text-[9px] min-[400px]:text-[10px] font-bold text-slate-400 uppercase truncate">Total Price</span>
                    <span className="text-[15px] min-[360px]:text-base min-[400px]:text-lg font-black text-[#15803D] truncate block">
                        TZS {money(price * quantity)}
                    </span>
                </div>

                <button
                    onClick={handleAddToCart}
                    disabled={availableStock <= 0}
                    className={`flex shrink-0 items-center gap-1 min-[400px]:gap-2 rounded-lg min-[400px]:rounded-xl px-3 py-2 min-[360px]:px-4 min-[360px]:py-2 min-[400px]:px-5 min-[400px]:py-2.5 text-[11px] min-[400px]:text-xs font-bold text-white transition cursor-pointer ${addedToCart
                            ? "bg-[#166534]"
                            : availableStock > 0
                                ? "bg-[#15803D] hover:bg-[#166534]"
                                : "bg-slate-300 cursor-not-allowed"
                        }`}
                >
                    {addedToCart ? <Check size={14} className="min-[400px]:w-4 min-[400px]:h-4" /> : <ShoppingCart size={14} className="min-[400px]:w-4 min-[400px]:h-4" />}
                    <span className="whitespace-nowrap">{addedToCart ? "Added!" : "Add to Cart"}</span>
                </button>
            </div>

            <BottomNavigation />
        </div>
    );
}
