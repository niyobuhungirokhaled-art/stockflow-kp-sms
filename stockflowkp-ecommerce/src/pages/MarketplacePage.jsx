import { useEffect, useMemo, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { shopApi } from "../services/api";
import BottomNavigation from "../components/BottomNavigation";
import { useCart } from "../context/CartContext";
import { useCustomer } from "../context/CustomerContext";
import { useBranch } from "../context/BranchContext";
import CustomerModal from "../components/CustomerModal";
import { motion } from "framer-motion";
import toast from "react-hot-toast";

import {
    ArrowRight,
    BookOpen,
    BriefcaseBusiness,
    Car,
    ChevronDown,
    Clock3,
    Gem,
    GraduationCap,
    Hammer,
    HardHat,
    Heart,
    HeartPulse,
    Home,
    Hotel,
    Lock,
    MapPin,
    Menu,
    Package,
    Pill,
    Scissors,
    Search,
    Shirt,
    ShoppingBag,
    ShoppingBasket,
    ShoppingCart,
    Smartphone,
    Sofa,
    Sparkles,
    Sprout,
    Star,
    Store,
    Truck,
    UtensilsCrossed,
    Wine,
} from "lucide-react";

const BACKEND_URL =
    import.meta.env.VITE_BACKEND_URL ||
    "http://127.0.0.1:8000";

function getCategoryIcon(category) {
    const slug = (category?.slug || "").toLowerCase();

    const icons = {
        electronics: Smartphone,
        fashion: Shirt,
        grocery: ShoppingBasket,
        pharmacy: Pill,
        hardware: Hammer,
        restaurant: UtensilsCrossed,
        "bars-and-lounge": Wine,
        salon: Scissors,
        stationery: BookOpen,
        furniture: Sofa,
        cosmetics: Sparkles,
        automotive: Car,
        agriculture: Sprout,
        service: BriefcaseBusiness,
        boutique: ShoppingBag,
        jewelry: Gem,
        education: GraduationCap,
        healthcare: HeartPulse,
        construction: HardHat,
        hotel: Hotel,
        "hotel-guest-lounge": Hotel,
        "guest-house": Hotel,
        "guest-lounge": Hotel,
    };

    return icons[slug] || Store;
}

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

function isBranchOpen(branch) {
    if (!branch?.opening_time || !branch?.closing_time) {
        return true;
    }

    const now = new Date();

    const currentMinutes =
        now.getHours() * 60 + now.getMinutes();

    const [openHour, openMinute] =
        branch.opening_time.split(":").map(Number);

    const [closeHour, closeMinute] =
        branch.closing_time.split(":").map(Number);

    const openingMinutes =
        openHour * 60 + openMinute;

    const closingMinutes =
        closeHour * 60 + closeMinute;

    return (
        currentMinutes >= openingMinutes &&
        currentMinutes <= closingMinutes
    );
}

const money = (value) =>
    new Intl.NumberFormat("en-TZ").format(value);

const extractArray = (resData) => {
    if (Array.isArray(resData)) return resData;
    if (resData && Array.isArray(resData.data)) return resData.data;
    return [];
};

export default function MarketplacePage() {
    const navigate = useNavigate();
    const { cartCount, addToCart } = useCart();
    const { customer, isLoggedIn } = useCustomer();
    const { activeBranchId, activeBranch, isBranchLocked } = useBranch();
    const [isCustomerModalOpen, setIsCustomerModalOpen] = useState(false);

    const [categories, setCategories] = useState([]);
    const [shops, setShops] = useState([]);
    const [products, setProducts] = useState([]);
    const [selectedCategory, setSelectedCategory] = useState(null);
    const [search, setSearch] = useState("");
    const [loading, setLoading] = useState(true);
    const [addedProducts, setAddedProducts] = useState({});


    useEffect(() => {
        shopApi
            .getCategories()
            .then((res) => setCategories(extractArray(res.data)))
            .catch((err) => console.error("Categories fetch error:", err));
    }, []);

    useEffect(() => {
        setLoading(true);

        const params = {};
        if (selectedCategory) params.category_id = selectedCategory;
        if (search) params.search = search;
        if (activeBranchId) params.branch_id = activeBranchId;

        Promise.all([
            shopApi.getShops(params),
            shopApi.getProducts(params),
        ])
            .then(([shopsRes, productsRes]) => {
                let fetchedShops = extractArray(shopsRes.data);
                let fetchedProducts = extractArray(productsRes.data);

                if (activeBranchId) {
                    fetchedShops = fetchedShops.filter((s) => String(s.id) === String(activeBranchId));
                    fetchedProducts = fetchedProducts.filter((p) => String(p.branch_id || p.branch?.id) === String(activeBranchId));
                }

                setShops(fetchedShops);
                setProducts(fetchedProducts);
            })
            .catch((err) => console.error("Marketplace fetch error:", err))
            .finally(() => setLoading(false));
    }, [selectedCategory, search, activeBranchId]);

    const handleAddToCart = (product, e) => {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        const priceToUse = Number(product.selling_price ?? product.price ?? 0);
        
        addToCart({
            id: product.id,
            name: product.name,
            price: priceToUse,
            originalPrice: Number(product.price || priceToUse),
            image: product.image,
            branch_id: product.original?.branch_id || product.original?.branch?.id || product.original?.shop_id || product.shopId || null,
            stock: product.stock,
        });

        toast.success(`"${product.name}" added to cart!`);
        setAddedProducts((prev) => ({ ...prev, [product.id]: true }));
        
        setTimeout(() => {
            setAddedProducts((prev) => ({ ...prev, [product.id]: false }));
        }, 1800);
    };

    const displayedCategories = useMemo(() => {
        if (!categories || categories.length === 0) return [];
        
        const activeCategoryIds = new Set();
        
        if (Array.isArray(shops)) {
            shops.forEach((shop) => {
                const catId = shop.business?.business_category_id || shop.business?.category_id || shop.business?.category?.id;
                if (catId) activeCategoryIds.add(Number(catId));
            });
        }

        if (Array.isArray(products)) {
            products.forEach((prod) => {
                const catId = prod.business_category_id || prod.category_id || prod.category?.id || prod.branch?.business?.business_category_id;
                if (catId) activeCategoryIds.add(Number(catId));
            });
        }

        if (activeCategoryIds.size > 0) {
            return categories.filter((cat) => activeCategoryIds.has(Number(cat.id)));
        }

        return categories;
    }, [categories, shops, products]);

    const marketplaceStores = useMemo(() => {
        const list = Array.isArray(shops) ? shops : [];
        return list.map((shop) => ({
            id: shop.id,

            name:
                shop.business?.name ||
                "Business",

            branch: shop.name,

            address:
                shop.address ||
                shop.city ||
                "",

            productsCount:
                shop.products_count || 0,

            open: isBranchOpen(shop),

            openingTime: shop.opening_time,
            closingTime: shop.closing_time,

            image:
                mediaUrl(shop.logo) ||
                mediaUrl(shop.business?.logo),

            original: shop,
        }));
    }, [shops]);

    const marketplaceProducts = useMemo(() => {
        const list = Array.isArray(products) ? products : [];
        return list.map((product) => {
            const description =
                product.descriptions?.[0];

            return {
                id: product.id,

                name:
                    description?.title ||
                    product.name ||
                    "Product",

                price: Number(
                    product.sell_price ??
                    product.selling_price ??
                    product.retail_price ??
                    product.price ??
                    0
                ),

                selling_price: Number(
                    product.sell_price ??
                    product.selling_price ??
                    product.retail_price ??
                    product.price ??
                    0
                ),

                image:
                    mediaUrl(product.image) ||
                    mediaUrl(description?.image) ||
                    (description?.images?.length > 0 ? mediaUrl(description.images[0]) : null),

                branch:
                    product.branch?.name || "",

                business:
                    product.branch?.business?.name ||
                    "",

                stock:
                    Number(
                        product.stocks_sum_quantity || 0
                    ),

                likes:
                    product.likes_count || 0,

                original: product,
            };
        });
    }, [products]);

    return (
        <div className="min-h-screen bg-[#fafafa] text-slate-950">
            <header className="sticky top-0 z-50 border-b border-slate-200/60 bg-white/70 backdrop-blur-lg">
                <div className="mx-auto flex h-[72px] max-w-[1450px] items-center gap-4 px-4 lg:px-8">
                    <div className="flex shrink-0 items-center gap-2">
                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-green-700 text-white">
                            <ShoppingBasket size={21} />
                        </div>

                        <div>
                            <h1 className="text-lg font-black tracking-tight">
                                StockFlow<span className="text-green-700">KP</span>
                            </h1>

                            <p className="text-[10px] text-slate-500">
                                Shop local. Support local.
                            </p>
                        </div>
                    </div>

                    <button className="ml-5 hidden h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold lg:flex">
                        <MapPin size={16} />

                        Dar es Salaam

                        <ChevronDown size={15} />
                    </button>

                    <div className="mx-auto hidden max-w-xl flex-1 md:block">
                        <div className="relative">
                            <Search
                                size={18}
                                className="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"
                            />

                            <input
                                type="text"
                                placeholder="Search products or stores..."
                                value={search}
                                onChange={(e) =>
                                    setSearch(e.target.value)
                                }
                                className="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 pl-11 pr-4 text-sm outline-none transition focus:border-green-600 focus:bg-white focus:ring-4 focus:ring-green-600/10"
                            />
                        </div>
                    </div>

                    <div className="ml-auto flex items-center gap-2">
                        <button className="hidden h-10 items-center gap-2 px-2 text-sm font-semibold lg:flex">
                            <Heart size={20} />

                            Wishlist
                        </button>

                        <Link
                            to="/cart"
                            className="relative flex h-10 items-center gap-2 px-2 text-sm font-semibold text-slate-700 transition hover:text-green-700"
                        >
                            <ShoppingCart size={21} />

                            <span className="hidden sm:inline">
                                Cart
                            </span>

                            {cartCount > 0 && (
                                <span className="absolute -right-1 top-0 flex h-5 min-w-5 items-center justify-center rounded-full bg-green-700 px-1 text-[10px] font-bold text-white">
                                    {cartCount > 99 ? "99+" : cartCount}
                                </span>
                            )}
                        </Link>

                        <button
                            onClick={() => setIsCustomerModalOpen(true)}
                            className="ml-2 flex h-10 items-center gap-1.5 rounded-xl border border-green-700 px-4 text-xs font-bold text-green-700 transition hover:bg-green-700 hover:text-white"
                        >
                            👤 {isLoggedIn ? (customer.name.split(" ")[0] || "Account") : "Login / Account"}
                        </button>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-[1450px] px-4 py-6 pb-28 md:pb-6 lg:px-8">
                {isBranchLocked && (
                    <div className="mb-6 flex flex-col gap-3 rounded-2xl bg-gradient-to-r from-emerald-800 via-emerald-900 to-slate-900 p-4 text-white shadow-xl sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-center gap-3.5">
                            <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 text-amber-300 backdrop-blur">
                                <Lock size={22} />
                            </div>
                            <div>
                                <div className="flex items-center gap-2">
                                    <span className="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-black text-slate-950">
                                        SINGLE STORE MODE
                                    </span>
                                    <span className="text-xs text-emerald-200">Scanned QR Store</span>
                                </div>
                                <h3 className="mt-0.5 text-base font-black text-white">
                                    {activeBranch?.business?.name || activeBranch?.name || "Branch Store"} • {activeBranch?.name || "Main Branch"}
                                </h3>
                            </div>
                        </div>

                        <div className="flex items-center gap-2">
                            <Link
                                to={`/store/${activeBranchId}`}
                                className="flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow transition hover:bg-emerald-500"
                            >
                                <Store size={15} /> Store Page
                            </Link>
                        </div>
                    </div>
                )}

                <section className="relative overflow-hidden rounded-[30px] bg-gradient-to-br from-[#f4faef] via-[#f7fbf2] to-[#edf7e8] px-6 py-10 md:px-10 md:py-14 lg:px-14">
                    <div className="relative z-10 max-w-2xl">
                        <div className="inline-flex rounded-full bg-white px-4 py-2 text-xs font-bold shadow-sm">
                            Welcome to StockFlowKP 👋
                        </div>

                        <h2 className="mt-5 max-w-xl text-4xl font-black leading-[1.05] tracking-tight md:text-5xl">
                            Discover stores near you.
                            <span className="block text-green-700">
                                Shop with ease.
                            </span>
                        </h2>

                        <p className="mt-5 max-w-lg text-base leading-7 text-slate-600">
                            Find products from trusted local businesses,
                            compare options and order from stores around you.
                        </p>

                        <div className="relative mt-8 max-w-xl">
                            <Search
                                size={20}
                                className="absolute left-5 top-1/2 -translate-y-1/2 text-slate-400"
                            />

                            <input
                                type="text"
                                placeholder="What are you looking for today?"
                                value={search}
                                onChange={(e) =>
                                    setSearch(e.target.value)
                                }
                                className="h-16 w-full rounded-2xl border border-white bg-white pl-14 pr-5 text-sm shadow-xl shadow-green-950/5 outline-none focus:ring-4 focus:ring-green-600/10"
                            />
                        </div>
                    </div>
                </section>

                <section className="mt-10">
                    <SectionHeader
                        title="Shop by category"
                        action="View all"
                    />

                    <div className="mt-5 grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8">
                        <button
                            onClick={() =>
                                setSelectedCategory(null)
                            }
                            className={`group flex min-h-28 flex-col items-center justify-center rounded-2xl border px-2 transition ${selectedCategory === null
                                ? "border-green-700 bg-green-700 text-white shadow-lg"
                                : "border-slate-200 bg-white hover:-translate-y-1 hover:border-green-300 hover:shadow-lg"
                                }`}
                        >
                            <div
                                className={`flex h-14 w-14 items-center justify-center rounded-2xl transition ${selectedCategory === null
                                    ? "bg-white/15 text-white"
                                    : "bg-green-50 text-green-700"
                                    }`}
                            >
                                <ShoppingBasket size={25} strokeWidth={1.8} />
                            </div>

                            <span className="mt-3 text-xs font-bold sm:text-sm">
                                All
                            </span>
                        </button>

                        {displayedCategories.map((category) => {
                            const Icon =
                                getCategoryIcon(category);

                            const active =
                                selectedCategory === category.id;

                            return (
                                <button
                                    key={category.id}
                                    onClick={() =>
                                        setSelectedCategory(category.id)
                                    }
                                    className={`group flex min-h-28 flex-col items-center justify-center rounded-2xl border px-2 transition ${active
                                        ? "border-green-700 bg-green-700 text-white shadow-lg"
                                        : "border-slate-200 bg-white hover:-translate-y-1 hover:border-green-300 hover:shadow-lg"
                                        }`}
                                >
                                    <div
                                        className={`flex h-14 w-14 items-center justify-center rounded-2xl transition ${active
                                            ? "bg-white/15 text-white"
                                            : "bg-green-50 text-green-700 group-hover:bg-green-700 group-hover:text-white"
                                            }`}
                                    >
                                        <Icon size={25} strokeWidth={1.8} />
                                    </div>

                                    <span className="mt-3 text-center text-xs font-bold sm:text-sm">
                                        {category.name}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </section>

                <section className="mt-12">
                    <SectionHeader
                        title="Stores near you"
                        subtitle="Based on your location"
                        action="View all stores"
                    />

                    <div className="mt-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                        {marketplaceStores.map((store) => (
                            <StoreCard
                                key={store.id}
                                store={store}
                            />
                        ))}
                    </div>
                </section>

                <section className="mt-12">
                    <SectionHeader
                        title="Popular products near you"
                        action="View all products"
                    />

                    <motion.div 
                        className="mt-5 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5"
                        initial="hidden"
                        animate="visible"
                        variants={{
                            hidden: { opacity: 0 },
                            visible: { opacity: 1, transition: { staggerChildren: 0.05 } }
                        }}
                    >
                        {marketplaceProducts.map((product) => (
                            <motion.div key={product.id} variants={{ hidden: { opacity: 0, y: 20 }, visible: { opacity: 1, y: 0 } }}>
                                <ProductCard
                                    product={product}
                                    onAddToCart={(e) => handleAddToCart(product, e)}
                                    isAdded={addedProducts[product.id]}
                                />
                            </motion.div>
                        ))}
                    </motion.div>
                </section>

                <section className="mt-14 pb-12">
                    <h2 className="text-xl font-black">
                        Why shop with StockFlowKP?
                    </h2>

                    <div className="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        <Feature
                            icon={Store}
                            title="Shop Local"
                            description="Support businesses around your community."
                        />

                        <Feature
                            icon={Package}
                            title="Fast Delivery"
                            description="Get your orders delivered quickly."
                        />

                        <Feature
                            icon={ShoppingCart}
                            title="Easy Ordering"
                            description="Simple shopping from store to checkout."
                        />

                        <Feature
                            icon={Clock3}
                            title="Always Available"
                            description="Discover stores and products anytime."
                        />
                    </div>
                </section>
            </main>

            <BottomNavigation />
            <CustomerModal isOpen={isCustomerModalOpen} onClose={() => setIsCustomerModalOpen(false)} />
        </div>
    );
}

function SectionHeader({
    title,
    subtitle,
    action,
}) {
    return (
        <div className="flex items-end justify-between">
            <div className="flex items-center gap-3">
                <h2 className="text-xl font-black">
                    {title}
                </h2>

                {subtitle && (
                    <span className="hidden text-sm text-slate-400 sm:block">
                        {subtitle}
                    </span>
                )}
            </div>

            <button className="flex items-center gap-1 text-sm font-bold text-green-700">
                {action}

                <ArrowRight size={16} />
            </button>
        </div>
    );
}

function StoreCard({ store }) {
    return (
        <article className="group overflow-hidden rounded-3xl border border-slate-200 bg-white transition hover:-translate-y-1 hover:shadow-xl">
            <Link to={`/store/${store.id}`} className="block">
                <div className="relative h-44 overflow-hidden bg-slate-100">
                    {store.image ? (
                        <img
                            src={store.image}
                            alt={store.name}
                            loading="lazy"
                            decoding="async"
                            className="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                        />
                    ) : (
                        <div className="flex h-full items-center justify-center bg-green-50 text-green-700">
                            <Store size={50} />
                        </div>
                    )}

                    <span
                        className={`absolute left-3 top-3 rounded-full px-3 py-1 text-xs font-bold text-white ${store.open
                            ? "bg-green-600"
                            : "bg-red-500"
                            }`}
                    >
                        {store.open ? "Open" : "Closed"}
                    </span>
                </div>

                <div className="p-4">
                    <h3 className="font-black text-slate-900">
                        {store.name}
                    </h3>

                    <div className="mt-1 flex items-center gap-1.5 text-sm text-slate-500">
                        <MapPin size={13} />

                        {store.branch}
                    </div>

                    {store.address && (
                        <p className="mt-1 truncate text-xs text-slate-400">
                            {store.address}
                        </p>
                    )}

                    <div className="mt-4 flex items-center justify-between text-xs">
                        <div className="flex items-center gap-1 text-slate-500">
                            <ShoppingBasket size={14} />

                            {store.productsCount} products
                        </div>

                        {store.openingTime &&
                            store.closingTime && (
                                <div className="flex items-center gap-1 font-semibold text-slate-500">
                                    <Clock3 size={13} />

                                    {store.openingTime?.slice(
                                        0,
                                        5
                                    )}
                                    {" - "}
                                    {store.closingTime?.slice(
                                        0,
                                        5
                                    )}
                                </div>
                            )}
                    </div>

                    <div className="mt-4 flex h-10 w-full items-center justify-center rounded-xl border border-green-600 text-sm font-bold text-green-700 transition group-hover:bg-green-700 group-hover:text-white">
                        Shop Now &rarr;
                    </div>
                </div>
            </Link>
        </article>
    );
}

function ProductCard({ product }) {
    const { customer } = useCustomer();
    const [isLiked, setIsLiked] = useState(Boolean(product.is_liked));
    const [likesCount, setLikesCount] = useState(Number(product.likes_count || 0));

    const handleLike = async (e) => {
        e.preventDefault();
        e.stopPropagation();
        console.log("❤️ [LIKE CLICKED] Marketplace ProductCard:", product?.name || product?.id);
        try {
            const payload = {
                customer_phone: customer?.phone || null,
                customer_name: customer?.name || null,
            };
            console.log("👉 Sending API payload:", payload);
            const res = await shopApi.toggleLike(product.id, payload);
            console.log("✅ API Response from toggleLike:", res);

            if (res.status === "success" || res.is_liked !== undefined) {
                setIsLiked(Boolean(res.is_liked));
                if (res.likes_count !== undefined) {
                    setLikesCount(Number(res.likes_count));
                } else {
                    setLikesCount((prev) => (res.is_liked ? prev + 1 : Math.max(0, prev - 1)));
                }
            }
        } catch (err) {
            console.error("❌ Product card like error:", err);
        }
    };

    return (
        <article className="group overflow-hidden rounded-[20px] border border-slate-100 bg-white p-2.5 transition-all duration-300 hover:-translate-y-1 hover:border-green-100 hover:shadow-[0_12px_40px_rgb(0,0,0,0.06)]">
            <Link to={`/product/${btoa(String(product.id))}`} className="block">
                <div className="relative aspect-square overflow-hidden rounded-[14px] bg-slate-50">
                    {product.image ? (
                        <img
                            src={product.image}
                            alt={product.name}
                            loading="lazy"
                            decoding="async"
                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-110"
                        />
                    ) : (
                        <div className="flex h-full items-center justify-center text-slate-200">
                            <Package size={45} strokeWidth={1.5} />
                        </div>
                    )}

                    <button
                        type="button"
                        onClick={handleLike}
                        className={`absolute right-2.5 top-2.5 z-10 flex h-8 min-w-8 items-center justify-center gap-1 rounded-full px-2 shadow-sm backdrop-blur-md transition-all duration-300 hover:scale-105 ${isLiked
                            ? "bg-red-500 text-white"
                            : "bg-white/90 text-slate-500 hover:text-red-500"
                            }`}
                        title={isLiked ? "Unlike" : "Like"}
                    >
                        <Heart size={15} className={isLiked ? "fill-white" : ""} />
                        {likesCount > 0 && <span className="text-[11px] font-extrabold">{likesCount}</span>}
                    </button>
                </div>

                <div className="mt-3 px-1.5 pb-1">
                    <h3 className="truncate text-[13px] font-black text-slate-900 leading-tight">
                        {product.name}
                    </h3>

                    <p className="mt-1.5 text-sm font-black text-emerald-700">
                        TZS {money(product.selling_price ?? product.price)}
                    </p>

                    {product.branch && (
                        <p className="mt-1.5 truncate text-[11px] font-semibold text-slate-400">
                            {product.business &&
                                <span className="text-slate-500 uppercase tracking-wider">{product.business} • </span>}
                            {product.branch}
                        </p>
                    )}

                    <div className="mt-3.5 flex items-center justify-between border-t border-slate-100 pt-3">
                        <span
                            className={`text-[10px] font-bold uppercase tracking-wider ${product.stock > 0
                                ? "text-emerald-600"
                                : "text-red-500"
                                }`}
                        >
                            {product.stock > 0
                                ? `${product.stock} available`
                                : "Out of stock"}
                        </span>
                        
                        <div className="flex h-7 items-center justify-center rounded-lg bg-slate-50 px-3 text-[10px] font-bold text-slate-600 transition hover:bg-slate-100">
                            View
                        </div>
                    </div>
                </div>
            </Link>
        </article>
    );
}

function Feature({
    icon: Icon,
    title,
    description,
}) {
    return (
        <div className="flex items-center gap-4 rounded-2xl border border-slate-100 bg-white p-5">
            <div className="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-green-50 text-green-700">
                <Icon size={23} />
            </div>

            <div>
                <h3 className="font-black">
                    {title}
                </h3>

                <p className="mt-1 text-xs leading-5 text-slate-500">
                    {description}
                </p>
            </div>
        </div>
    );
}
