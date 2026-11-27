import { createContext, useContext, useEffect, useState } from "react";

const CustomerContext = createContext();

const CUSTOMER_STORAGE_KEY = "stockflow_customer_profile";

export function CustomerProvider({ children }) {
    const [customer, setCustomer] = useState(() => {
        try {
            const saved = localStorage.getItem(CUSTOMER_STORAGE_KEY);
            return saved
                ? JSON.parse(saved)
                : {
                    name: "",
                    phone: "",
                    address: "",
                    city: "Dar es Salaam",
                    email: "",
                    isLoggedIn: false,
                };
        } catch {
            return {
                name: "",
                phone: "",
                address: "",
                city: "Dar es Salaam",
                email: "",
                isLoggedIn: false,
            };
        }
    });

    useEffect(() => {
        try {
            localStorage.setItem(CUSTOMER_STORAGE_KEY, JSON.stringify(customer));
        } catch (e) {
            console.error("Failed to save customer profile to localStorage", e);
        }
    }, [customer]);

    const saveCustomerProfile = (profileData) => {
        setCustomer((prev) => ({
            ...prev,
            ...profileData,
            isLoggedIn: true,
        }));
    };

    const logoutCustomer = () => {
        setCustomer({
            name: "",
            phone: "",
            address: "",
            city: "Dar es Salaam",
            email: "",
            isLoggedIn: false,
        });
        try {
            localStorage.removeItem(CUSTOMER_STORAGE_KEY);
        } catch (e) {
            console.error("Failed to remove customer profile", e);
        }
    };

    return (
        <CustomerContext.Provider
            value={{
                customer,
                saveCustomerProfile,
                logoutCustomer,
                isLoggedIn: Boolean(customer.isLoggedIn && customer.name && customer.phone),
            }}
        >
            {children}
        </CustomerContext.Provider>
    );
}

export function useCustomer() {
    return useContext(CustomerContext);
}
