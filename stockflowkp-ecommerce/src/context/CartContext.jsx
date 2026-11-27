import { createContext, useContext, useEffect, useMemo, useState } from "react";
import { useLoading } from "./LoadingContext";

const CartContext = createContext();

const CART_STORAGE_KEY = "stockflow_cart";
const ORDERS_STORAGE_KEY = "stockflow_placed_orders";

export function CartProvider({ children }) {
    const { startLoading, stopLoading } = useLoading();
    const [cartItems, setCartItems] = useState(() => {
        try {
            const saved = localStorage.getItem(CART_STORAGE_KEY);
            return saved ? JSON.parse(saved) : [];
        } catch {
            return [];
        }
    });

    const [placedOrders, setPlacedOrders] = useState(() => {
        try {
            const saved = localStorage.getItem(ORDERS_STORAGE_KEY);
            return saved ? JSON.parse(saved) : [];
        } catch {
            return [];
        }
    });

    useEffect(() => {
        try {
            localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cartItems));
        } catch (e) {
            console.error("Failed to save cart to localStorage", e);
        }
    }, [cartItems]);

    useEffect(() => {
        try {
            localStorage.setItem(ORDERS_STORAGE_KEY, JSON.stringify(placedOrders));
        } catch (e) {
            console.error("Failed to save placed orders to localStorage", e);
        }
    }, [placedOrders]);

    const addToCart = (product, quantity = 1) => {
        const prodName = product.name || product.title || "bidhaa";
        const loadId = startLoading(`Inaongeza "${prodName}" kwenye toroli...`);
        
        setCartItems((prev) => {
            const existingIndex = prev.findIndex((item) => String(item.id) === String(product.id));

            const price = Number(
                product.sell_price ??
                product.selling_price ??
                product.retail_price ??
                product.price ??
                0
            );

            const branchName =
                product.branch?.name ||
                product.branch ||
                "Store Branch";

            const businessName =
                product.branch?.business?.name ||
                product.business ||
                "Store";
            const branchId =
                product.branch_id ??
                product.branch?.id ??
                product.branchId ??
                product.shopId ??
                product.shop_id ??
                null;

            if (existingIndex > -1) {
                const updated = [...prev];
                const newQty = updated[existingIndex].qty + quantity;
                updated[existingIndex] = {
                    ...updated[existingIndex],
                    qty: newQty,
                    branch_id: branchId ?? updated[existingIndex].branch_id,
                };
                return updated;
            } else {
                return [
                    ...prev,
                    {
                        id: product.id,
                        name: product.name || product.title,
                        price,
                        qty: quantity,
                        image: product.image,
                        branch_id: branchId,
                        branch_name: branchName,
                        business_name: businessName,
                        stock: Number(product.stocks_sum_quantity || product.stock || 99),
                    },
                ];
            }
        });

        setTimeout(() => stopLoading(loadId), 300);
    };

    const updateQuantity = (productId, qty) => {
        if (qty <= 0) {
            removeFromCart(productId);
            return;
        }

        const loadId = startLoading("Inasasisha idadi...");
        setCartItems((prev) =>
            prev.map((item) =>
                String(item.id) === String(productId) ? { ...item, qty } : item
            )
        );
        setTimeout(() => stopLoading(loadId), 200);
    };

    const removeFromCart = (productId) => {
        const loadId = startLoading("Inaondoa kwenye toroli...");
        setCartItems((prev) =>
            prev.filter((item) => String(item.id) !== String(productId))
        );
        setTimeout(() => stopLoading(loadId), 200);
    };

    const clearCart = () => {
        setCartItems([]);
        try {
            localStorage.removeItem(CART_STORAGE_KEY);
        } catch (e) {
            console.error("Failed to clear localStorage cart", e);
        }
    };

    const savePlacedOrderNumbers = (orderNumbers) => {
        if (!Array.isArray(orderNumbers)) return;
        setPlacedOrders((prev) => {
            const newList = [...orderNumbers, ...prev];
            // Remove duplicates
            return Array.from(new Set(newList));
        });
    };

    const cartCount = useMemo(() => {
        return cartItems.reduce((acc, item) => acc + item.qty, 0);
    }, [cartItems]);

    const cartTotal = useMemo(() => {
        return cartItems.reduce((acc, item) => acc + item.price * item.qty, 0);
    }, [cartItems]);

    const groupedCartItems = useMemo(() => {
        const groups = {};

        cartItems.forEach((item) => {
            const key = `${item.branch_id ?? "unknown"} • ${item.business_name} • ${item.branch_name}`;
            if (!groups[key]) {
                groups[key] = {
                    storeName: item.business_name,
                    branchName: item.branch_name,
                    branchId: item.branch_id,
                    items: [],
                    subtotal: 0,
                };
            }

            groups[key].items.push(item);
            groups[key].subtotal += item.price * item.qty;
        });

        return Object.values(groups);
    }, [cartItems]);

    return (
        <CartContext.Provider
            value={{
                cartItems,
                cartCount,
                cartTotal,
                groupedCartItems,
                addToCart,
                updateQuantity,
                removeFromCart,
                clearCart,
                placedOrders,
                savePlacedOrderNumbers,
            }}
        >
            {children}
        </CartContext.Provider>
    );
}

export function useCart() {
    const context = useContext(CartContext);
    if (!context) {
        throw new Error("useCart must be used within a CartProvider");
    }
    return context;
}
