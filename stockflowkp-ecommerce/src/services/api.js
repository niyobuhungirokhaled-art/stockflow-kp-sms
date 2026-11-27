import echo from "./echo";
import { emitApiStart, emitApiEnd } from "../context/LoadingContext";

const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || "https://stockflow.world/api";

// Fast in-memory API response cache for instant product rendering
const apiCache = new Map();
const CACHE_TTL_MS = 30000; // 30 seconds

function getActionLabel(endpoint, method = "GET") {
    const upperMethod = (method || "GET").toUpperCase();
    if (endpoint.includes("/orders") && upperMethod === "POST") return "Inasindika Oda...";
    if (endpoint.includes("/toggle-like")) return "Inahifadhi...";
    if (endpoint.includes("/messages") && upperMethod === "POST") return "Inatuma ujumbe...";
    if (endpoint.includes("/service-requests")) return "Inatuma ombi...";
    if (endpoint.includes("/shops")) return "Inapakia maduka...";
    if (endpoint.includes("/products")) return "Inapakia bidhaa...";
    if (endpoint.includes("/categories")) return "Inapakia jamii za bidhaa...";
    if (upperMethod === "POST") return "Inasindika taarifa...";
    if (upperMethod === "DELETE") return "Inafuta...";
    return "Inapakia taarifa...";
}

async function request(endpoint, options = {}) {
    const method = (options.method || "GET").toUpperCase();
    const isSilent = Boolean(options.silent || endpoint.includes("/unread-count"));

    // Fast Cache Lookup for GET requests (instant product rendering)
    if (method === "GET" && !options.noCache) {
        const cached = apiCache.get(endpoint);
        if (cached && (Date.now() - cached.timestamp < CACHE_TTL_MS)) {
            // Revalidate in background silently
            fetch(`${API_BASE_URL}${endpoint}`, {
                headers: { Accept: "application/json", "Content-Type": "application/json" }
            }).then((r) => r.json()).then((data) => {
                if (data) apiCache.set(endpoint, { data, timestamp: Date.now() });
            }).catch(() => {});

            return cached.data;
        }
    }

    if (!isSilent) {
        const actionLabel = getActionLabel(endpoint, method);
        emitApiStart(actionLabel);
    }

    const headers = {
        Accept: "application/json",
        "Content-Type": "application/json",
        ...options.headers,
    };

    try {
        try {
            if (echo && typeof echo.socketId === 'function' && echo.socketId()) {
                headers['X-Socket-ID'] = echo.socketId();
            }
        } catch (e) {
            console.warn("Could not get socket ID", e);
        }

        const response = await fetch(`${API_BASE_URL}${endpoint}`, {
            headers,
            ...options,
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data?.message || "API request failed");
        }

        if (method === "GET") {
            apiCache.set(endpoint, { data, timestamp: Date.now() });
        } else {
            // Invalidate cache on mutations (POST/PUT/DELETE)
            apiCache.clear();
        }

        return data;
    } finally {
        if (!isSilent) {
            emitApiEnd();
        }
    }
}


function buildQuery(params = {}) {
    const query = new URLSearchParams();

    Object.entries(params).forEach(([key, value]) => {
        if (
            value !== undefined &&
            value !== null &&
            value !== ""
        ) {
            query.append(key, value);
        }
    });

    const queryString = query.toString();

    return queryString ? `?${queryString}` : "";
}

export const getGuestSessionId = () => {
    let sessionId = localStorage.getItem('guest_session_id');
    if (!sessionId) {
        sessionId = crypto.randomUUID ? crypto.randomUUID() : Math.random().toString(36).substring(2) + Date.now().toString(36);
        localStorage.setItem('guest_session_id', sessionId);
    }
    return sessionId;
};

export const shopApi = {
    // Categories
    getCategories() {
        return request("/shop-categories");
    },

    // Shops / Branches
    getShops(params = {}) {
        return request(`/shops${buildQuery(params)}`);
    },

    getShop(branchId) {
        return request(`/shops/${branchId}`);
    },

    getShopDetails(branchId) {
        return request(`/shops/${branchId}`);
    },

    // Products
    getProducts(params = {}) {
        return request(
            `/explore/products${buildQuery(params)}`
        );
    },

    getProduct(productId) {
        return request(`/explore/products/${productId}`);
    },

    toggleLike(productId, payload = {}) {
        return request(`/explore/products/${productId}/toggle-like`, {
            method: "POST",
            body: JSON.stringify(payload),
        });
    },

    // Services
    getServices(params = {}) {
        return request(
            `/explore/services${buildQuery(params)}`
        );
    },

    requestService(payload) {
        return request("/explore/service-requests", {
            method: "POST",
            body: JSON.stringify(payload),
        });
    },

    // Contact
    contactBranch(payload) {
        return request("/explore/contact", {
            method: "POST",
            body: JSON.stringify(payload),
        });
    },

    // Events
    getEvents() {
        return request("/explore/events");
    },

    getBranchEvents(branchId) {
        return request(
            `/explore/branches/${branchId}/events`
        );
    },

    // Orders
    placeOrder(payload) {
        return request("/explore/orders", {
            method: "POST",
            body: JSON.stringify(payload),
        });
    },

    getMyOrders(params = {}) {
        return request(`/explore/my-orders${buildQuery(params)}`);
    },

    confirmOrderReceipt(orderId) {
        return request(`/explore/orders/${orderId}/confirm-receipt`, {
            method: "POST",
        });
    },

    // E-commerce Chats
    initEcommerceChat(payload) {
        return request("/explore/ecommerce-chats/init", {
            method: "POST",
            body: JSON.stringify(payload),
        });
    },

    getEcommerceUnreadCount(params = {}) {
        return request(`/explore/ecommerce-chats/unread-count${buildQuery(params)}`, { silent: true });
    },

    getEcommerceChat(chatId) {
        return request(`/explore/ecommerce-chats/${chatId}`);
    },

    updateEcommerceChatCustomer(chatId, payload) {
        return request(`/explore/ecommerce-chats/${chatId}/customer`, {
            method: "POST",
            body: JSON.stringify(payload),
        });
    },

    getMyEcommerceChats(params = {}) {
        return request(`/explore/ecommerce-chats${buildQuery(params)}`);
    },

    getEcommerceChatMessages(chatId) {
        return request(`/explore/ecommerce-chats/${chatId}/messages`);
    },

    sendEcommerceChatMessage(chatId, message, attachment_url = null) {
        return request(`/explore/ecommerce-chats/${chatId}/messages`, {
            method: "POST",
            body: JSON.stringify({ message, attachment_url }),
        });
    },

    deleteEcommerceChatMessage(chatId, messageId) {
        return request(`/explore/ecommerce-chats/${chatId}/messages/${messageId}`, {
            method: "DELETE",
        });
    },

    getChatProducts(chatId) {
        return request(`/explore/ecommerce-chats/${chatId}/products`);
    },

    // Voice Calls
    initiateGuestCall(conversationId) {
        return request("/guest/voice-calls", {
            method: "POST",
            body: JSON.stringify({
                conversation_id: conversationId,
                guest_session_id: getGuestSessionId(),
            }),
        });
    },

    getGuestCallToken(uuid, guestName = "Guest") {
        return request(`/guest/voice-calls/${uuid}/token`, {
            method: "POST",
            body: JSON.stringify({
                guest_session_id: getGuestSessionId(),
                guest_name: guestName,
            }),
        });
    },

    cancelGuestCall(uuid) {
        return request(`/guest/voice-calls/${uuid}/cancel`, {
            method: "POST",
            body: JSON.stringify({
                guest_session_id: getGuestSessionId(),
            }),
        });
    },

    endGuestCall(uuid) {
        return request(`/guest/voice-calls/${uuid}/end`, {
            method: "POST",
            body: JSON.stringify({
                guest_session_id: getGuestSessionId(),
            }),
        });
    },
};