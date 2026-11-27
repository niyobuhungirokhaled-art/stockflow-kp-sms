import { createContext, useContext, useEffect, useState } from "react";
import { shopApi } from "../services/api";

const BranchContext = createContext();

const ACTIVE_BRANCH_KEY = "stockflow_active_branch_id";

export function BranchProvider({ children }) {
    const [activeBranchId, setActiveBranchIdState] = useState(() => {
        // 1. Check URL query params e.g. ?b=34 or ?branch=34 (QR Code scan)
        try {
            const params = new URLSearchParams(window.location.search);
            const b = params.get("b") || params.get("branch") || params.get("branch_id");
            if (b) {
                // If base64 encoded by Laravel
                try {
                    const decoded = atob(b);
                    if (decoded && !isNaN(decoded)) return String(decoded);
                } catch {
                    if (!isNaN(b)) return String(b);
                }
            }
        } catch {}

        try {
            const storedBranchId = localStorage.getItem(ACTIVE_BRANCH_KEY);
            if (storedBranchId) return storedBranchId;
        } catch {}

        return null;
    });

    const [activeBranch, setActiveBranch] = useState(null);

    useEffect(() => {
        if (activeBranchId) {
            try {
                localStorage.setItem(ACTIVE_BRANCH_KEY, activeBranchId);
            } catch {}

            // Fetch branch details to populate activeBranch state
            const fetchShop = shopApi.getShopDetails ? shopApi.getShopDetails.bind(shopApi) : shopApi.getShop.bind(shopApi);
            fetchShop(activeBranchId)
                .then((res) => {
                    const data = res?.data?.data || res?.data || res;
                    if (data?.shop || data?.id) {
                        setActiveBranch(data.shop || data);
                    }
                })
                .catch(() => {});
        } else {
            setActiveBranch(null);
            try {
                localStorage.removeItem(ACTIVE_BRANCH_KEY);
            } catch {}
        }
    }, [activeBranchId]);

    const lockToBranch = (branchId) => {
        if (branchId) {
            const strId = String(branchId);
            setActiveBranchIdState(strId);
            try {
                localStorage.setItem(ACTIVE_BRANCH_KEY, strId);
            } catch {}
        }
    };

    const unlockBranch = () => {
        setActiveBranchIdState(null);
        setActiveBranch(null);
        try {
            localStorage.removeItem(ACTIVE_BRANCH_KEY);
        } catch {}
    };

    return (
        <BranchContext.Provider
            value={{
                activeBranchId,
                activeBranch,
                isBranchLocked: Boolean(activeBranchId),
                lockToBranch,
                unlockBranch,
            }}
        >
            {children}
        </BranchContext.Provider>
    );
}

export function useBranch() {
    return useContext(BranchContext);
}
