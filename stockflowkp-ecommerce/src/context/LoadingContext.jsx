import { createContext, useContext, useState, useCallback, useRef, useEffect } from "react";

const LoadingContext = createContext();

// Global pub/sub listener for non-React modules like api.js
const listeners = new Set();
export const subscribeLoading = (fn) => {
    listeners.add(fn);
    return () => listeners.delete(fn);
};

export const emitApiStart = (actionLabel = "Loading...") => {
    listeners.forEach((fn) => fn("START", actionLabel));
};

export const emitApiEnd = () => {
    listeners.forEach((fn) => fn("END"));
};

export function LoadingProvider({ children }) {
    const [activeCount, setActiveCount] = useState(0);
    const [isRouteLoading, setIsRouteLoading] = useState(false);
    const [activeActions, setActiveActions] = useState([]);
    const actionIdCounter = useRef(0);

    // Register API listener to sync with api.js automatically
    const handleApiEvent = useCallback((type, label) => {
        if (type === "START") {
            setActiveCount((prev) => prev + 1);
            if (label) {
                setActiveActions((prev) => [...prev, { id: `api-${Date.now()}-${Math.random()}`, label }]);
            }
        } else if (type === "END") {
            setActiveCount((prev) => Math.max(0, prev - 1));
            setActiveActions((prev) => prev.slice(1));
        }
    }, []);

    useState(() => {
        return subscribeLoading(handleApiEvent);
    });

    const startLoading = useCallback((label = null) => {
        actionIdCounter.current += 1;
        const id = `action-${actionIdCounter.current}-${Date.now()}`;
        
        setActiveCount((prev) => prev + 1);
        if (label) {
            setActiveActions((prev) => [...prev, { id, label }]);
        }
        
        return id;
    }, []);

    const stopLoading = useCallback((id = null) => {
        setActiveCount((prev) => Math.max(0, prev - 1));
        if (id) {
            setActiveActions((prev) => prev.filter((a) => a.id !== id));
        } else {
            setActiveActions((prev) => prev.slice(0, -1));
        }
    }, []);

    const startRouteLoading = useCallback(() => {
        setIsRouteLoading(true);
    }, []);

    const stopRouteLoading = useCallback(() => {
        setIsRouteLoading(false);
    }, []);

    const withLoading = useCallback(async (asyncFn, label = "Processing...") => {
        const id = startLoading(label);
        try {
            return await asyncFn();
        } finally {
            stopLoading(id);
        }
    }, [startLoading, stopLoading]);

    const isLoading = activeCount > 0 || isRouteLoading;

    useEffect(() => {
        if (isLoading) {
            document.body.classList.add("is-loading");
        } else {
            document.body.classList.remove("is-loading");
        }
    }, [isLoading]);

    return (
        <LoadingContext.Provider
            value={{
                isLoading,
                activeCount,
                isRouteLoading,
                activeActions,
                startLoading,
                stopLoading,
                startRouteLoading,
                stopRouteLoading,
                withLoading,
            }}
        >
            {children}
        </LoadingContext.Provider>
    );
}

export function useLoading() {
    const context = useContext(LoadingContext);
    if (!context) {
        throw new Error("useLoading must be used within a LoadingProvider");
    }
    return context;
}
