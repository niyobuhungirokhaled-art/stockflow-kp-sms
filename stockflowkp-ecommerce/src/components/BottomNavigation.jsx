import { NavLink } from "react-router-dom";
import { Compass, Heart, Home, Package, ShoppingCart, Store } from "lucide-react";
import { useCart } from "../context/CartContext";
import { useBranch } from "../context/BranchContext";

export default function BottomNavigation({ cartCount: propCartCount }) {
    const { cartCount: contextCartCount } = useCart();
    const { activeBranchId, isBranchLocked } = useBranch();
    const cartCount = propCartCount !== undefined ? propCartCount : contextCartCount;

    const navItems = (isBranchLocked && activeBranchId) ? [
        { label: "Store", to: `/store/${activeBranchId}`, icon: Store },
        { label: "Orders", to: "/orders", icon: Package },
        { label: "Wishlist", to: "/wishlist", icon: Heart },
    ] : [
        { label: "Home", to: "/", icon: Home },
        { label: "Explore", to: "/explore", icon: Compass },
        { label: "Orders", to: "/orders", icon: Package },
        { label: "Wishlist", to: "/wishlist", icon: Heart },
    ];
    return (
        <nav 
            className="fixed bottom-0 left-0 right-0 z-50 flex justify-center pointer-events-none"
            style={{
                paddingBottom: "env(safe-area-inset-bottom, 0px)",
            }}
        >
            <div className="pointer-events-auto flex h-16 w-full items-center justify-around border-t border-slate-200 bg-white/95 px-2 backdrop-blur sm:mb-6 sm:w-auto sm:min-w-[390px] sm:justify-center sm:gap-8 sm:rounded-full sm:border sm:border-slate-200/80 sm:bg-white/90 sm:px-8 sm:shadow-2xl md:min-w-[430px]">
                {navItems.map((item) => {
                    const Icon = item.icon;

                    return (
                        <NavLink
                            key={item.to}
                            to={item.to}
                            end={item.to === "/"}
                            className={({ isActive }) =>
                                `group relative flex h-full flex-col items-center justify-center gap-1 text-[10px] font-semibold transition ${isActive ? "text-green-700" : "text-slate-400"
                                }`
                            }
                        >
                            {({ isActive }) => (
                                <>
                                    <div
                                        className={`relative flex h-9 w-12 items-center justify-center rounded-2xl transition ${isActive ? "bg-green-50" : "bg-transparent"
                                            }`}
                                    >
                                        <Icon
                                            size={21}
                                            strokeWidth={isActive ? 2.4 : 1.8}
                                        />

                                        {isActive && (
                                            <span className="absolute -bottom-1 h-1 w-1 rounded-full bg-green-700" />
                                        )}
                                        {item.badge > 0 && (
                                            <span className="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[8px] font-bold text-white ring-2 ring-white">
                                                {item.badge}
                                            </span>
                                        )}
                                    </div>

                                    <span>{item.label}</span>
                                </>
                            )}
                        </NavLink>
                    );
                })}

                {/* CART */}
                <NavLink
                    to="/cart"
                    className={({ isActive }) =>
                        `group relative flex h-full flex-col items-center justify-center gap-1 text-[10px] font-semibold transition ${isActive ? "text-green-700" : "text-slate-400"
                        }`
                    }
                >
                    {({ isActive }) => (
                        <>
                            <div
                                className={`relative flex h-9 w-12 items-center justify-center rounded-2xl transition ${isActive ? "bg-green-50" : "bg-transparent"
                                    }`}
                            >
                                <ShoppingCart
                                    size={21}
                                    strokeWidth={isActive ? 2.4 : 1.8}
                                />

                                {cartCount > 0 && (
                                    <span className="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-green-700 px-1 text-[9px] font-bold text-white ring-2 ring-white">
                                        {cartCount > 99 ? "99+" : cartCount}
                                    </span>
                                )}
                            </div>

                            <span>Cart</span>
                        </>
                    )}
                </NavLink>
            </div>
        </nav>
    );
}
