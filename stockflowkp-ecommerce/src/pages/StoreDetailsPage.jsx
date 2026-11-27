import React, { useState, useEffect, useMemo } from "react";
import { Link, useNavigate, useParams } from "react-router-dom";
import {
    ArrowLeft,
    Building2,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    Crown,
    Heart,
    MoreHorizontal,
    Package,
    Search,
    Share2,
    ShieldCheck,
    ShoppingBag,
    ShoppingCart,
    SlidersHorizontal,
    Sparkles,
    Star,
    Store,
    Truck,
    MessageCircle,
    Phone,
    MapPin,
    Map,
    Navigation,
} from "lucide-react";
import { shopApi, getGuestSessionId } from "../services/api";
import { useCart } from "../context/CartContext";
import { useCustomer } from "../context/CustomerContext";
import { useBranch } from "../context/BranchContext";
import BottomNavigation from "../components/BottomNavigation";
import CustomerModal from "../components/CustomerModal";
import { motion } from "framer-motion";
import toast from "react-hot-toast";

const getBackendUrl = () => {
    if (import.meta.env.VITE_BACKEND_URL) return import.meta.env.VITE_BACKEND_URL;
    const host = typeof window !== "undefined" && window.location?.hostname ? window.location.hostname : "127.0.0.1";
    return `http://${host}:8000`;
};
const BACKEND_URL = getBackendUrl();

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
        path.startsWith("https://")) {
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

const money = (value) =>
    new Intl.NumberFormat("en-TZ").format(value || 0);

function productImageUrl(product) {
    return mediaUrl(product?.image_url) ||
        mediaUrl(product?.image) ||
        mediaUrl(product?.descriptions?.[0]?.image) ||
        (product?.descriptions?.[0]?.images?.length > 0 ? mediaUrl(product.descriptions[0].images[0]) : null);
}

function isBranchOpen(branch) {
    if (!branch?.opening_time || !branch?.closing_time) {
        return true;
    }
    const now = new Date();
    const currentMinutes = now.getHours() * 60 + now.getMinutes();
    const [openHour, openMinute] = branch.opening_time.split(":").map(Number);
    const [closeHour, closeMinute] = branch.closing_time.split(":").map(Number);
    const openingMinutes = openHour * 60 + openMinute;
    const closingMinutes = closeHour * 60 + closeMinute;
    return currentMinutes >= openingMinutes && currentMinutes <= closingMinutes;
}

function calculateDistance(lat1, lon1, lat2, lon2) {
    if (!lat1 || !lon1 || !lat2 || !lon2) return null;
    const R = 6371; // Earth's radius in km
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = 
        Math.sin(dLat/2) * Math.sin(dLat/2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
        Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c;
}

function ProductCard({ product, isAdded, onAddToCart, onToggleLike, likedInfo, mediaUrl, money }) {
    const title = product.descriptions?.[0]?.title || product.name || "Product";
    const price = Number(product.sell_price ?? product.selling_price ?? product.price ?? 0);
    const buyPrice = Number(product.buy_price || 0);
    const isDiscounted = buyPrice > price;
    const discountPercent = isDiscounted ? Math.round(((buyPrice - price) / buyPrice) * 100) : 0;
    const imgUrl = productImageUrl(product);

    const isProductLiked = likedInfo ? likedInfo.isLiked : Boolean(product.is_liked);
    const likesCountVal = likedInfo ? likedInfo.count : Number(product.likes_count || 0);

    const stockQty = Number(product.stocks_sum_quantity ?? product.stock ?? 0);
    const isOutOfStock = stockQty <= 0;

    return (
        <article className="group relative flex h-full flex-col justify-between overflow-hidden rounded-[18px] border border-white bg-white p-2 shadow-[0_10px_28px_rgba(15,23,42,0.06)] transition-all duration-300 hover:-translate-y-1 hover:border-emerald-100 hover:shadow-[0_12px_40px_rgb(0,0,0,0.06)] sm:rounded-2xl sm:p-2.5">
            <Link to={`/product/${btoa(String(product.id))}`} className="block">
                <div className="relative aspect-square w-full overflow-hidden rounded-[14px] bg-slate-50 flex items-center justify-center">
                    {isDiscounted && (
                        <span className="absolute left-2.5 top-2.5 z-10 rounded-md bg-emerald-600 px-2 py-0.5 text-[9px] uppercase tracking-wider font-extrabold text-white shadow-sm">
                            -{discountPercent}%
                        </span>
                    )}

                    {isOutOfStock && (
                        <span className="absolute left-2.5 bottom-2.5 z-10 rounded-md bg-slate-900/80 backdrop-blur-md px-2 py-0.5 text-[9px] uppercase tracking-wider font-extrabold text-white">
                            Out of Stock
                        </span>
                    )}

                    {imgUrl ? (
                        <img
                            src={imgUrl}
                            alt={title}
                            loading="lazy"
                            decoding="async"
                            className="h-full w-full object-contain p-1 transition-transform duration-500 group-hover:scale-110 sm:object-cover sm:p-0"
                        />
                    ) : (
                        <div className="flex h-full w-full items-center justify-center text-slate-200">
                            <Package size={36} strokeWidth={1.5} />
                        </div>
                    )}

                    <button
                        type="button"
                        onClick={(e) => onToggleLike(e, product)}
                        className={`absolute right-2.5 top-2.5 z-10 flex h-7 min-w-7 items-center justify-center gap-1 rounded-full px-1.5 shadow-sm backdrop-blur-md transition-all duration-300 hover:scale-105 ${isProductLiked
                            ? "bg-red-500 text-white"
                            : "bg-white/90 text-slate-500 hover:text-red-500"
                            }`}
                        title={isProductLiked ? "Unlike product" : "Like product"}
                    >
                        <Heart size={14} className={isProductLiked ? "fill-white text-white" : ""} />
                        {likesCountVal > 0 && <span className="text-[10px] font-bold">{likesCountVal}</span>}
                    </button>
                </div>

                <div className="mt-3 px-1 sm:mt-3.5">
                    <h4 className="line-clamp-2 min-h-[30px] text-[11px] font-black uppercase leading-tight text-slate-900 sm:min-h-[32px] sm:text-xs">
                        {title}
                    </h4>

                    <div className="mt-1 flex items-baseline gap-1.5 flex-wrap">
                        <span className="text-[12px] sm:text-sm font-black text-emerald-700">
                            TZS {money(price)}
                        </span>
                        {isDiscounted && (
                            <span className="text-[10px] font-medium text-slate-400 line-through">
                                TZS {money(buyPrice)}
                            </span>
                        )}
                    </div>

                    <div className="mt-1.5 flex items-center gap-1 text-[10px] font-semibold text-slate-500">
                        {product.trust_rating ? (
                            <>
                                <Star size={11} className="fill-amber-400 text-amber-400 shrink-0" />
                                <span>{product.trust_rating}</span>
                                <span className="text-slate-300">•</span>
                            </>
                        ) : null}
                        <span className="text-slate-400 truncate">
                            {stockQty > 0 ? `${Math.round(stockQty)} sold` : "In Stock"}
                        </span>
                    </div>
                </div>
            </Link>

            <div className="px-1 mt-2.5 sm:mt-3">
                <button
                    type="button"
                    disabled={isOutOfStock}
                    onClick={(e) => onAddToCart(e, product)}
                    className={`flex h-9 w-full items-center justify-center gap-1.5 rounded-[10px] text-[10px] font-extrabold uppercase tracking-wide transition-all duration-300 shadow-sm sm:text-[11px] ${isOutOfStock
                        ? "bg-slate-100 text-slate-400 cursor-not-allowed border border-slate-200"
                        : isAdded
                            ? "bg-slate-900 text-white shadow-md scale-95"
                            : "bg-emerald-600 text-white hover:bg-emerald-700 hover:shadow-emerald-600/20 hover:shadow-lg"
                        }`}
                >
                    {isOutOfStock ? (
                        <span>Out of Stock</span>
                    ) : isAdded ? (
                        <>
                            <Check size={14} strokeWidth={3} /> Added!
                        </>
                    ) : (
                        <>
                            <ShoppingCart size={14} strokeWidth={2.5} /> Add to Cart
                        </>
                    )}
                </button>
            </div>
        </article>
    );
}

function StoreSkeleton() {
    return (
        <div className="min-h-screen bg-[#FAFAFA] text-slate-900 p-4 space-y-4 max-w-[1450px] mx-auto animate-pulse">
            <div className="h-14 bg-slate-200 rounded-2xl w-full" />
            <div className="h-28 bg-slate-200 rounded-2xl w-full" />
            <div className="h-11 bg-slate-200 rounded-xl w-full" />
            <div className="flex gap-2">
                <div className="h-8 bg-slate-200 rounded-full w-16" />
                <div className="h-8 bg-slate-200 rounded-full w-24" />
                <div className="h-8 bg-slate-200 rounded-full w-24" />
            </div>
            <div className="grid grid-cols-2 gap-3.5 sm:grid-cols-4">
                {[1, 2, 3, 4].map((i) => (
                    <div key={i} className="h-56 bg-slate-200 rounded-2xl w-full" />
                ))}
            </div>
        </div>
    );
}

export default function StoreDetailsPage() {
    const { branchId } = useParams();
    const navigate = useNavigate();
    const { cartCount, addToCart } = useCart();
    const { customer } = useCustomer();
    const { activeBranchId, isBranchLocked, lockToBranch } = useBranch();
    const [isCustomerModalOpen, setIsCustomerModalOpen] = useState(false);

    const [shopData, setShopData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [searchQuery, setSearchQuery] = useState("");
    const [selectedCategory, setSelectedCategory] = useState("all");
    const [isFavorite, setIsFavorite] = useState(false);
    const [addedProducts, setAddedProducts] = useState({});
    const [userLocation, setUserLocation] = useState(null);
    const [distance, setDistance] = useState(null);
    const [likedProducts, setLikedProducts] = useState({});
    const [shareCopied, setShareCopied] = useState(false);
    const [isStartingChat, setIsStartingChat] = useState(false);
    const [isContactOpen, setIsContactOpen] = useState(false);

    const handleStartChat = async () => {
        if (!shop?.id && !business?.id) return;
        setIsStartingChat(true);
        try {
            const res = await shopApi.initEcommerceChat({
                business_id: business?.id || shop?.business_id || shop?.id,
                branch_id: shop?.id,
                guest_session_id: getGuestSessionId()
            });
            navigate(`/chat/${res.id}`);
        } catch (error) {
            console.error("Error starting chat:", error);
            toast.error("Failed to start chat");
        } finally {
            setIsStartingChat(false);
        }
    };

    const handleToggleLikeProduct = async (e, product) => {
        e.preventDefault();
        e.stopPropagation();
        try {
            const payload = {
                customer_phone: customer?.phone || null,
                customer_name: customer?.name || null,
            };
            const res = await shopApi.toggleLike(product.id, payload);

            if (res.status === "success" || res.is_liked !== undefined) {
                const isNowLiked = Boolean(res.is_liked);
                setLikedProducts((prev) => ({
                    ...prev,
                    [product.id]: {
                        isLiked: isNowLiked,
                        count: res.likes_count ?? (isNowLiked ? ((prev[product.id]?.count || 0) + 1) : Math.max(0, (prev[product.id]?.count || 0) - 1)),
                    },
                }));
                if (isNowLiked) {
                    toast.success("Added to favorites");
                }
            }
        } catch (err) {
            console.error("Store product like error:", err);
            toast.error("Failed to like product");
        }
    };

    useEffect(() => {
        lockToBranch(branchId);
        setLoading(true);
        setError(null);
        setSearchQuery("");
        setSelectedCategory("all");
        const fetchShop = shopApi.getShopDetails ? shopApi.getShopDetails.bind(shopApi) : shopApi.getShop.bind(shopApi);
        fetchShop(branchId)
            .then((res) => {
                const data = res?.data?.data || res?.data || res;
                setShopData(data);
                
                // Get user location to calculate distance
                if ("geolocation" in navigator) {
                    navigator.geolocation.getCurrentPosition((position) => {
                        const { latitude, longitude } = position.coords;
                        setUserLocation({ lat: latitude, lng: longitude });
                        
                        const shopLat = data?.shop?.latitude || data?.latitude || data?.data?.shop?.latitude;
                        const shopLng = data?.shop?.longitude || data?.longitude || data?.data?.shop?.longitude;
                        
                        if (shopLat && shopLng) {
                            const dist = calculateDistance(latitude, longitude, parseFloat(shopLat), parseFloat(shopLng));
                            setDistance(dist);
                        }
                    }, (err) => {
                        console.log("Geolocation error:", err);
                        // Fallback user location since HTTP blocks GPS
                        const dummyLat = -6.8124;
                        const dummyLng = 39.2183;
                        setUserLocation({ lat: dummyLat, lng: dummyLng });
                        
                        const shopLat = data?.shop?.latitude || data?.latitude || data?.data?.shop?.latitude;
                        const shopLng = data?.shop?.longitude || data?.longitude || data?.data?.shop?.longitude;
                        
                        if (shopLat && shopLng) {
                            const dist = calculateDistance(dummyLat, dummyLng, parseFloat(shopLat), parseFloat(shopLng));
                            setDistance(dist);
                        } else {
                            setDistance(false);
                        }
                    }, { enableHighAccuracy: true, timeout: 5000 });
                }
            })
            .catch((err) => {
                console.error("Store details fetch error:", err);
                setError("Failed to load store information.");
            })
            .finally(() => setLoading(false));
    }, [branchId, lockToBranch]);

    const shop = shopData?.shop || shopData?.data?.shop || (shopData?.id ? shopData : {});
    const business = shop.business || shopData?.business || {};
    const products = shopData?.products || shopData?.data?.products || [];
    const categories = shopData?.categories || shopData?.data?.categories || business.categories || [];
    const visibleCategories = useMemo(() => {
        const categoryIdsInProducts = new Set(
            products
                .map((product) => product.category_id ?? product.category?.id)
                .filter((categoryId) => categoryId !== undefined && categoryId !== null)
                .map((categoryId) => String(categoryId))
        );

        return categories.filter((category) => categoryIdsInProducts.has(String(category.id)));
    }, [categories, products]);
    const branchOptions = useMemo(() => {
        const branches = Array.isArray(business.branches) ? business.branches : [];
        const seen = new Set();

        return branches
            .filter((branch) => branch?.id)
            .filter((branch) => !branch.status || branch.status === "active")
            .filter((branch) => {
                if (String(branch.id) === String(shop.id)) {
                    return true;
                }

                return Number(branch.online_products_count ?? branch.products_count ?? 0) > 0;
            })
            .filter((branch) => {
                const key = String(branch.id);
                if (seen.has(key)) return false;
                seen.add(key);
                return true;
            });
    }, [business.branches, shop.id]);
    const otherBranches = isBranchLocked
        ? []
        : branchOptions.filter((branch) => String(branch.id) !== String(shop.id));

    const isOpen = isBranchOpen(shop);
    const logoUrl = mediaUrl(shop.logo) || mediaUrl(business.logo);
    const heroProducts = products.slice(0, 3);
    const contactPhone = shop?.phone || business?.phone || null;
    const contactWhatsApp = shop?.whatsapp_number || business?.whatsapp_number || contactPhone;
    const contactEmail = shop?.email || business?.email || null;
    const contactLocation = shop?.address || shop?.city || business?.address || "Tanzania";
    const whatsappDigits = contactWhatsApp ? String(contactWhatsApp).replace(/\D/g, "") : "";
    const whatsappLink = whatsappDigits ? `https://wa.me/${whatsappDigits.startsWith("0") ? `255${whatsappDigits.slice(1)}` : whatsappDigits}` : null;

    const featuredProducts = useMemo(() => {
        const explicitlyFeatured = products.filter((p) => Boolean(p.is_featured || p.featured));
        if (explicitlyFeatured.length > 0) {
            return explicitlyFeatured.slice(0, 8);
        }
        return products.length > 3 ? products.slice(0, 4) : [];
    }, [products]);

    const featuredIdsSet = useMemo(() => {
        return new Set(featuredProducts.map((p) => p.id));
    }, [featuredProducts]);

    const filteredProducts = useMemo(() => {
        const isShowingFeatured = featuredProducts.length > 0 && selectedCategory === "all" && !searchQuery;

        return products.filter((product) => {
            if (isShowingFeatured && featuredIdsSet.has(product.id)) {
                return false;
            }
            const matchesCategory =
                selectedCategory === "all" ||
                String(product.category_id) === String(selectedCategory) ||
                String(product.category?.id) === String(selectedCategory);

            const title = (
                product.descriptions?.[0]?.title ||
                product.name ||
                ""
            ).toLowerCase();

            const matchesSearch =
                !searchQuery || title.includes(searchQuery.toLowerCase());

            return matchesCategory && matchesSearch;
        });
    }, [products, selectedCategory, searchQuery, featuredProducts, featuredIdsSet]);

    const handleAddToCart = (e, product) => {
        e.preventDefault();
        e.stopPropagation();

        const priceToUse = Number(
            product.sell_price ??
            product.selling_price ??
            product.price ??
            0
        );

        if (priceToUse <= 0) {
            toast.error("Invalid price for this product.");
            return;
        }

        const cartItem = {
            id: product.id,
            name: product.name,
            price: priceToUse,
            originalPrice: Number(product.buy_price || priceToUse),
            image: product.image_url || product.image || product.descriptions?.[0]?.image || (product.descriptions?.[0]?.images?.length > 0 ? product.descriptions[0].images[0] : null),
            quantity: 1,
            branch_id: product.branch_id || product.shop_id || shop?.id || null,
            stock: Number(product.quantity || product.stock || 999)
        };

        addToCart(cartItem);
        toast.success(`"${product.name}" added to cart!`);

        setAddedProducts(prev => ({ ...prev, [product.id]: true }));

        setTimeout(() => {
            setAddedProducts(prev => ({ ...prev, [product.id]: false }));
        }, 2000);
    };

    const handleShare = () => {
        if (navigator.share) {
            navigator.share({
                title: `${business.name || "Store"} - ${shop.name || "Branch"}`,
                url: window.location.href,
            }).catch(() => { });
        } else {
            navigator.clipboard.writeText(window.location.href);
            setShareCopied(true);
            setTimeout(() => setShareCopied(false), 2000);
            toast.success("Link copied!");
        }
    };

    const handleBranchChange = (nextBranchId) => {
        if (!nextBranchId || String(nextBranchId) === String(shop.id)) return;
        navigate(`/store/${nextBranchId}`);
    };

    const scrollToProducts = () => {
        document.getElementById("store-products")?.scrollIntoView({ behavior: "smooth", block: "start" });
    };

    if (loading) {
        return <StoreSkeleton />;
    }

    if (error || !shop.id) {
        return (
            <div className="flex min-h-screen flex-col items-center justify-center bg-[#F8FAFC] px-4 text-center">
                <div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-red-50 text-red-500">
                    <Store size={36} />
                </div>
                <h2 className="mt-4 text-xl font-bold text-slate-900">Store Not Found</h2>
                <p className="mt-1 text-sm text-slate-500">{error || "The requested store does not exist."}</p>
                <Link
                    to={isBranchLocked && activeBranchId ? `/store/${activeBranchId}` : "/"}
                    className="mt-5 inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800"
                >
                    <ArrowLeft size={16} /> {isBranchLocked ? "Back to Store" : "Back to Marketplace"}
                </Link>
            </div>
        );
    }

    return (
        <div className="min-h-screen bg-[radial-gradient(circle_at_top_left,#e8f8ff_0,#f8fbff_26%,#fff8f2_62%,#f8fafc_100%)] pb-28 font-sans text-slate-900 selection:bg-emerald-200">
            <header className="sticky top-0 z-50 bg-white/75 backdrop-blur-xl">
                <div className="mx-auto flex h-[66px] max-w-[1450px] items-center justify-between px-3 sm:h-[74px] sm:px-4 lg:px-8">
                    <div className="flex min-w-0 items-center gap-2.5 sm:gap-3">
                        <button
                            onClick={() => {
                                if (isBranchLocked && activeBranchId) {
                                    navigate(`/store/${activeBranchId}`, { replace: true });
                                } else {
                                    navigate(-1);
                                }
                            }}
                            className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-slate-700 shadow-[0_10px_28px_rgba(15,23,42,0.08)] transition hover:-translate-x-0.5 hover:bg-slate-50 sm:h-11 sm:w-11"
                            title="Go back"
                        >
                            <ArrowLeft size={19} />
                        </button>
                        <div className="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-emerald-600 p-1 shadow-[0_10px_30px_rgba(5,150,105,0.25)] sm:h-12 sm:w-12">
                            {logoUrl ? (
                                <img src={logoUrl} alt={business.name || shop.name} className="h-full w-full rounded-xl object-contain" />
                            ) : (
                                <span className="text-sm font-black text-white">{(business.name || shop.name || "S").substring(0, 2).toUpperCase()}</span>
                            )}
                        </div>
                        <div className="min-w-0">
                            <div className="flex items-center gap-1.5 text-[10px] font-black text-emerald-600 sm:text-[11px]">
                                <ShieldCheck size={13} />
                                <span>Verified Storefront</span>
                            </div>
                            <h1 className="max-w-[120px] truncate text-sm font-black leading-tight text-slate-950 min-[390px]:max-w-[155px] sm:max-w-none sm:text-lg">
                                {business.name || shop.name || "Store"}
                            </h1>
                            <p className="max-w-[140px] truncate text-[10px] font-semibold text-slate-500 min-[390px]:max-w-[175px] sm:max-w-none sm:text-[11px]">
                                {shop.city || "Tanzania"} • {shop.name || "Main Branch"}
                            </p>
                        </div>
                    </div>

                    <div className="flex shrink-0 items-center gap-1.5 sm:gap-2">
                        <button
                            onClick={() => setIsFavorite(!isFavorite)}
                            className={`relative flex h-10 w-10 items-center justify-center rounded-full bg-white shadow-[0_10px_28px_rgba(15,23,42,0.08)] transition hover:-translate-y-0.5 sm:h-11 sm:w-11 ${isFavorite ? "text-red-500" : "text-slate-700"}`}
                            title="Favorite store"
                        >
                            <Heart size={18} className={isFavorite ? "fill-red-500" : ""} />
                        </button>
                        <button
                            onClick={handleShare}
                            className="hidden h-10 w-10 items-center justify-center rounded-full bg-white text-slate-700 shadow-[0_10px_28px_rgba(15,23,42,0.08)] transition hover:-translate-y-0.5 hover:bg-slate-50 min-[370px]:flex sm:h-11 sm:w-11"
                            title="Share Store"
                        >
                            <Share2 size={18} />
                        </button>

                        <Link
                            to="/cart"
                            className="relative flex h-10 w-10 items-center justify-center rounded-full bg-white text-slate-700 shadow-[0_10px_28px_rgba(15,23,42,0.08)] transition hover:-translate-y-0.5 hover:bg-slate-50 sm:h-11 sm:w-11"
                            title="Cart"
                        >
                            <ShoppingCart size={18} />
                            {cartCount > 0 && (
                                <span className="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-black text-white ring-2 ring-white">
                                    {cartCount > 99 ? "99+" : cartCount}
                                </span>
                            )}
                        </Link>
                        <button
                            className="hidden h-11 w-11 items-center justify-center rounded-full bg-white text-slate-700 shadow-[0_10px_28px_rgba(15,23,42,0.08)] transition hover:-translate-y-0.5 hover:bg-slate-50 sm:flex"
                            title="More"
                        >
                            <MoreHorizontal size={18} />
                        </button>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-[1450px] px-3 py-3 lg:px-8">
                <section className="relative overflow-hidden rounded-[22px] bg-[#092a2e] text-white shadow-[0_18px_48px_rgba(15,23,42,0.18)] sm:rounded-[26px] sm:shadow-[0_22px_70px_rgba(15,23,42,0.22)]">
                    <div className="pointer-events-none absolute inset-0 bg-[linear-gradient(120deg,rgba(20,184,166,0.48),rgba(6,95,70,0.32)_42%,rgba(236,72,153,0.18)_100%)]" />
                    <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:22px_22px] opacity-[0.07]" />

                    <div className="relative z-10 grid gap-4 p-3.5 sm:p-5 lg:grid-cols-[0.98fr_1.08fr] lg:p-5">
                        <div className="flex min-w-0 flex-col justify-between gap-5">
                            <div>
                                <div className="inline-flex items-center gap-2 rounded-full bg-amber-300/15 px-3 py-1 text-xs font-black uppercase tracking-wide text-amber-100">
                                    <Crown size={14} className="text-amber-300" />
                                    Welcome to
                                </div>
                                <div className="mt-3 flex items-center gap-2">
                                    <h2 className="text-2xl font-black leading-none text-white sm:text-4xl">
                                        {business.name || shop.name}
                                    </h2>
                                    <CheckCircle2 size={22} className="shrink-0 fill-sky-400 text-[#092a2e]" />
                                </div>
                                <p className="mt-2 text-sm font-semibold text-emerald-50/75">
                                    Quality products • Best prices • Trusted store
                                </p>
                            </div>

                            <div className="grid gap-2.5 sm:grid-cols-[1fr_auto] sm:items-end">
                                {branchOptions.length > 0 && (
                                    <div className="rounded-2xl border border-white/10 bg-white/[0.08] p-3 backdrop-blur">
                                        <p className="text-[10px] font-black uppercase tracking-[0.18em] text-emerald-100">Shop branch</p>
                                        {otherBranches.length > 0 ? (
                                            <div className="relative mt-2">
                                                <select
                                                    value={String(shop.id)}
                                                    onChange={(event) => handleBranchChange(event.target.value)}
                                                    className="h-12 w-full appearance-none rounded-xl border border-white/15 bg-white px-3 pr-10 text-sm font-bold text-slate-800 shadow-sm outline-none transition focus:border-emerald-300 focus:ring-2 focus:ring-emerald-200/60"
                                                >
                                                    <option value={String(shop.id)}>{shop.name || "Current branch"}</option>
                                                    {otherBranches.map((branch) => (
                                                        <option key={branch.id} value={String(branch.id)}>
                                                            {branch.name || `Branch ${branch.id}`}
                                                        </option>
                                                    ))}
                                                </select>
                                                <ChevronDown size={16} className="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-500" />
                                            </div>
                                        ) : (
                                            <div className="mt-2 flex h-12 items-center rounded-xl bg-white/10 px-3 text-sm font-bold text-white">
                                                {shop.name || "Only branch available"}
                                            </div>
                                        )}
                                    </div>
                                )}

                                <div className="grid grid-cols-2 gap-2 sm:w-[286px]">
                                    <Link to={`/shop-location/${branchId}`} className="flex h-12 items-center justify-center gap-2 rounded-xl bg-white font-black text-emerald-800 shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-50">
                                        <Map size={17} /> View Map
                                    </Link>
                                    {(shop?.phone || shop?.business?.phone) ? (
                                        <a href={`tel:${shop?.phone || shop?.business?.phone}`} className="flex h-12 items-center justify-center gap-2 rounded-xl bg-emerald-500 font-black text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-400">
                                            <Phone size={17} /> Call Store
                                        </a>
                                    ) : (
                                        <button type="button" onClick={handleStartChat} className="flex h-12 items-center justify-center gap-2 rounded-xl bg-emerald-500 font-black text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-400">
                                            <MessageCircle size={17} /> Chat
                                        </button>
                                    )}
                                </div>
                            </div>
                        </div>

                        <div className="grid gap-3 lg:grid-cols-[1fr_0.56fr]">
                            <div className="min-h-[210px] overflow-hidden rounded-[20px] border border-white/10 bg-white shadow-2xl shadow-black/10 sm:min-h-[270px] sm:rounded-[22px]">
                                {heroProducts[0] ? (
                                    <div className="relative h-full min-h-[210px] bg-gradient-to-br from-fuchsia-600 via-pink-500 to-indigo-700 sm:min-h-[270px]">
                                        {productImageUrl(heroProducts[0]) ? (
                                            <img
                                                src={productImageUrl(heroProducts[0])}
                                                alt={heroProducts[0].descriptions?.[0]?.title || heroProducts[0].name || "Product"}
                                                loading="lazy"
                                                className="absolute inset-y-0 right-0 h-full w-[58%] object-cover"
                                            />
                                        ) : (
                                            <div className="absolute inset-y-0 right-0 flex h-full w-[58%] items-center justify-center bg-white/10 text-white/70">
                                                <Package size={52} />
                                            </div>
                                        )}
                                        <div className="relative z-10 flex h-full min-h-[210px] max-w-[54%] flex-col justify-center p-4 text-white sm:min-h-[270px] sm:p-5">
                                            <span className="mb-4 inline-flex w-max items-center gap-1.5 rounded-full bg-emerald-500 px-3 py-1 text-[10px] font-black uppercase">
                                                <Sparkles size={12} /> Featured deal
                                            </span>
                                            <p className="line-clamp-2 text-2xl font-black leading-tight sm:text-3xl">
                                                {heroProducts[0].descriptions?.[0]?.title || heroProducts[0].name || "Featured product"}
                                            </p>
                                            <p className="mt-2 text-base font-black text-amber-300 sm:mt-3 sm:text-xl">
                                                TZS {money(heroProducts[0].sell_price ?? heroProducts[0].selling_price ?? heroProducts[0].price)}
                                            </p>
                                            <button type="button" onClick={scrollToProducts} className="mt-4 inline-flex h-10 w-max items-center gap-2 rounded-xl bg-white px-4 text-xs font-black text-slate-950 shadow-sm transition hover:-translate-y-0.5 hover:bg-slate-50 sm:mt-5 sm:h-11 sm:px-5 sm:text-sm">
                                                Shop Now <ChevronRight size={16} />
                                            </button>
                                        </div>
                                    </div>
                                ) : (
                                    <div className="flex h-full min-h-[270px] flex-col items-center justify-center bg-white p-6 text-center text-slate-400">
                                        <ShoppingBag size={50} strokeWidth={1.5} />
                                        <p className="mt-3 text-sm font-bold">Products will appear here</p>
                                    </div>
                                )}
                            </div>

                            <div className="hidden gap-3 sm:grid">
                                {heroProducts.slice(1, 3).map((product) => (
                                    <button
                                        key={product.id}
                                        type="button"
                                        onClick={scrollToProducts}
                                        className="group overflow-hidden rounded-2xl bg-white p-2 text-left shadow-xl shadow-black/10 transition hover:-translate-y-0.5"
                                    >
                                        <div className="flex h-full items-center gap-3">
                                            <div className="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-slate-50">
                                                {productImageUrl(product) ? (
                                                    <img
                                                        src={productImageUrl(product)}
                                                        alt={product.descriptions?.[0]?.title || product.name || "Product"}
                                                        loading="lazy"
                                                        className="h-full w-full object-cover"
                                                    />
                                                ) : (
                                                    <div className="flex h-full w-full items-center justify-center text-slate-300">
                                                        <Package size={28} />
                                                    </div>
                                                )}
                                            </div>
                                            <div className="min-w-0">
                                                <p className="line-clamp-2 text-xs font-black text-slate-950">
                                                    {product.descriptions?.[0]?.title || product.name || "Product"}
                                                </p>
                                                <p className="mt-1 text-[11px] font-black text-emerald-700">
                                                    TZS {money(product.sell_price ?? product.selling_price ?? product.price)}
                                                </p>
                                            </div>
                                            <span className="ml-auto flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-700 transition group-hover:bg-emerald-50 group-hover:text-emerald-700">
                                                <ChevronRight size={17} />
                                            </span>
                                        </div>
                                    </button>
                                ))}
                                <div className="rounded-2xl border border-white/10 bg-white/10 p-4">
                                    <div className="flex items-center justify-between gap-2 text-xs font-bold text-emerald-50">
                                        <span className="inline-flex items-center gap-2">
                                            <ShieldCheck size={16} className="text-emerald-300" />
                                            Secure checkout
                                        </span>
                                        <ChevronRight size={15} />
                                    </div>
                                    <div className="mt-3 flex items-center justify-between gap-2 text-xs font-bold text-emerald-50">
                                        <span className="inline-flex items-center gap-2">
                                            <Truck size={16} className="text-amber-200" />
                                            Fast & reliable delivery
                                        </span>
                                        <ChevronRight size={15} />
                                    </div>
                                    <div className="mt-3 flex items-center justify-between gap-2 text-xs font-bold text-emerald-50">
                                        <span className="inline-flex items-center gap-2">
                                            <Package size={16} className="text-orange-200" />
                                            Branch stock only
                                        </span>
                                        <ChevronRight size={15} />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <div className="mt-4 flex items-center gap-2.5">
                    <div className="relative flex-1">
                        <Search
                            size={17}
                            className="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                        />
                        <input
                            type="text"
                            placeholder={`Search products in ${business.name || shop.name || "store"}...`}
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            className="h-[52px] w-full rounded-2xl border border-white bg-white pl-11 pr-3 text-sm font-semibold outline-none shadow-[0_10px_30px_rgba(15,23,42,0.06)] transition focus:border-emerald-300 focus:ring-4 focus:ring-emerald-100"
                        />
                    </div>
                    <button
                        className="flex h-[52px] shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-4 text-sm font-black text-slate-700 shadow-[0_10px_30px_rgba(15,23,42,0.06)] transition hover:bg-slate-50"
                        title="Filter products"
                    >
                        <SlidersHorizontal size={17} /> <span className="hidden sm:inline">Filter</span>
                    </button>
                    <button
                        className="hidden h-[52px] shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-4 text-sm font-black text-slate-700 shadow-[0_10px_30px_rgba(15,23,42,0.06)] transition hover:bg-slate-50 sm:flex"
                        title="Sort products"
                    >
                        <ArrowLeft size={16} className="rotate-90" /> Sort
                    </button>
                </div>

                <div className="no-scrollbar mt-3 flex items-center gap-2 overflow-x-auto pb-1">
                    <button
                        onClick={() => setSelectedCategory("all")}
                        className={`inline-flex shrink-0 items-center gap-2 rounded-2xl px-4 py-2.5 text-xs font-black shadow-sm transition ${selectedCategory === "all"
                            ? "bg-emerald-500 text-white shadow-emerald-500/20"
                            : "bg-white text-slate-700 hover:bg-emerald-50"
                            }`}
                    >
                        <Package size={15} /> All
                    </button>

                    {visibleCategories.map((cat) => {
                        const isCatSelected = String(selectedCategory) === String(cat.id);
                        return (
                            <button
                                key={cat.id}
                                onClick={() => setSelectedCategory(cat.id)}
                                className={`shrink-0 rounded-2xl px-4 py-2.5 text-xs font-black shadow-sm transition ${isCatSelected
                                    ? "bg-emerald-500 text-white shadow-emerald-500/20"
                                    : "bg-white text-slate-700 hover:bg-emerald-50"
                                    }`}
                            >
                                {cat.name}
                            </button>
                        );
                    })}
                </div>

                {featuredProducts.length > 0 && selectedCategory === "all" && !searchQuery && (
                    <section className="mt-5">
                        <div className="mb-3 grid gap-3 text-center sm:grid-cols-[1fr_auto_1fr] sm:items-end">
                            <div className="hidden sm:block" />
                            <div>
                                <h3 className="text-lg font-black text-slate-950">Featured Products</h3>
                                <p className="text-xs font-semibold text-slate-500">Top products from {business.name || shop.name}</p>
                            </div>
                            <button type="button" onClick={scrollToProducts} className="mx-auto inline-flex items-center gap-1 rounded-2xl bg-white px-4 py-2 text-xs font-black text-slate-700 shadow-sm sm:mx-0 sm:justify-self-end">
                                View All <ChevronRight size={15} />
                            </button>
                        </div>

                        <div className="grid grid-cols-2 gap-3 sm:flex sm:justify-center sm:overflow-x-auto sm:pb-2 sm:pt-1 sm:snap-x sm:snap-mandatory">
                            {featuredProducts.map((product) => (
                                <div key={product.id} className="min-w-0 sm:flex-none sm:w-[200px] sm:snap-start">
                                    <ProductCard
                                        product={product}
                                        isAdded={addedProducts[product.id]}
                                        onAddToCart={handleAddToCart}
                                        onToggleLike={handleToggleLikeProduct}
                                        likedInfo={likedProducts[product.id]}
                                        mediaUrl={mediaUrl}
                                        money={money}
                                    />
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                <section id="store-products" className="scroll-mt-24 mt-6">
                    <div className="mb-3 text-center">
                        <h3 className="text-base font-black text-slate-900">
                            {searchQuery ? "Search Results" : selectedCategory !== "all" ? "Category Products" : "All Products"}
                        </h3>
                        <span className="mt-1 block text-xs font-bold text-slate-400">
                            {filteredProducts.length} {filteredProducts.length === 1 ? "Item" : "Items"}
                        </span>
                    </div>

                    {filteredProducts.length === 0 ? (
                        <div className="flex flex-col items-center justify-center py-20 text-center">
                            <Store className="mb-4 h-16 w-16 text-slate-200" />
                            <h3 className="text-lg font-bold text-slate-900">No products found</h3>
                            <p className="mt-2 text-sm text-slate-500">
                                {searchQuery
                                    ? `No results for "${searchQuery}" in this store.`
                                    : "This store currently has no products available."}
                            </p>
                        </div>
                    ) : (
                        <motion.div
                            className="mt-5 grid grid-cols-2 gap-3 sm:mt-6 sm:justify-center sm:gap-3.5 sm:[grid-template-columns:repeat(auto-fit,minmax(170px,220px))]"
                            initial="hidden"
                            animate="visible"
                            variants={{
                                hidden: { opacity: 0 },
                                visible: { opacity: 1, transition: { staggerChildren: 0.05 } }
                            }}
                        >
                            {filteredProducts.map((product) => (
                                <motion.div key={product.id} variants={{ hidden: { opacity: 0, y: 20 }, visible: { opacity: 1, y: 0 } }}>
                                    <ProductCard
                                        product={product}
                                        isAdded={addedProducts[product.id]}
                                        onAddToCart={handleAddToCart}
                                        onToggleLike={handleToggleLikeProduct}
                                        likedInfo={likedProducts[product.id]}
                                        mediaUrl={mediaUrl}
                                        money={money}
                                    />
                                </motion.div>
                            ))}
                        </motion.div>
                    )}
                </section>
            </main>

            <div className="fixed bottom-24 right-3 z-40 sm:right-5">
                {isContactOpen && (
                    <motion.div
                        initial={{ opacity: 0, y: 14, scale: 0.96 }}
                        animate={{ opacity: 1, y: 0, scale: 1 }}
                        className="mb-3 w-[285px] max-w-[calc(100vw-24px)] overflow-hidden rounded-3xl bg-white shadow-[0_22px_60px_rgba(15,23,42,0.18)] ring-1 ring-slate-100"
                    >
                        <div className="bg-[#092a2e] p-4 text-white">
                            <p className="text-[10px] font-black uppercase tracking-[0.18em] text-emerald-100">Branch contacts</p>
                            <h4 className="mt-1 line-clamp-1 text-base font-black">{shop.name || business.name || "Store branch"}</h4>
                            <p className="mt-1 line-clamp-1 text-xs font-semibold text-white/70">{business.name || "Business"}</p>
                        </div>

                        <div className="space-y-2 p-3">
                            {contactPhone && (
                                <a href={`tel:${contactPhone}`} className="flex items-center gap-3 rounded-2xl bg-slate-50 p-3 text-sm font-bold text-slate-800 transition hover:bg-emerald-50">
                                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                                        <Phone size={17} />
                                    </span>
                                    <span className="min-w-0">
                                        <span className="block text-[11px] font-black uppercase text-slate-400">Call</span>
                                        <span className="block truncate">{contactPhone}</span>
                                    </span>
                                </a>
                            )}

                            {whatsappLink && (
                                <a href={whatsappLink} target="_blank" rel="noreferrer" className="flex items-center gap-3 rounded-2xl bg-slate-50 p-3 text-sm font-bold text-slate-800 transition hover:bg-emerald-50">
                                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                                        <MessageCircle size={17} />
                                    </span>
                                    <span className="min-w-0">
                                        <span className="block text-[11px] font-black uppercase text-slate-400">WhatsApp</span>
                                        <span className="block truncate">{contactWhatsApp}</span>
                                    </span>
                                </a>
                            )}

                            {contactEmail && (
                                <a href={`mailto:${contactEmail}`} className="flex items-center gap-3 rounded-2xl bg-slate-50 p-3 text-sm font-bold text-slate-800 transition hover:bg-emerald-50">
                                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
                                        <Share2 size={17} />
                                    </span>
                                    <span className="min-w-0">
                                        <span className="block text-[11px] font-black uppercase text-slate-400">Email</span>
                                        <span className="block truncate">{contactEmail}</span>
                                    </span>
                                </a>
                            )}

                            <Link to={`/shop-location/${branchId}`} className="flex items-center gap-3 rounded-2xl bg-slate-50 p-3 text-sm font-bold text-slate-800 transition hover:bg-emerald-50">
                                <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                                    <MapPin size={17} />
                                </span>
                                <span className="min-w-0">
                                    <span className="block text-[11px] font-black uppercase text-slate-400">Location</span>
                                    <span className="block truncate">{contactLocation}</span>
                                </span>
                            </Link>
                        </div>
                    </motion.div>
                )}

                <motion.button
                    initial={{ scale: 0, opacity: 0 }}
                    animate={{ scale: 1, opacity: 1 }}
                    whileHover={{ scale: 1.07 }}
                    whileTap={{ scale: 0.94 }}
                    transition={{
                        type: "spring",
                        stiffness: 260,
                        damping: 20,
                    }}
                    onClick={() => setIsContactOpen((open) => !open)}
                    className="relative ml-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#063b2c] text-white shadow-[0_14px_35px_rgba(6,78,59,0.28)] ring-8 ring-white/70 sm:h-14 sm:w-14"
                    title="Branch contacts"
                >
                    <Phone size={22} className="sm:h-[25px] sm:w-[25px]" />
                    <span className="absolute -inset-1 rounded-full animate-ping bg-[#063b2c] opacity-15 duration-1000"></span>
                </motion.button>
            </div>

            <BottomNavigation />
            <CustomerModal isOpen={isCustomerModalOpen} onClose={() => setIsCustomerModalOpen(false)} />
        </div>
    );
}
