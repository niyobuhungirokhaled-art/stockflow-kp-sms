import { useState } from "react";
import { CheckCircle2, LogOut, MapPin, Phone, User, X } from "lucide-react";
import { useCustomer } from "../context/CustomerContext";

export default function CustomerModal({ isOpen, onClose }) {
    const { customer, saveCustomerProfile, logoutCustomer, isLoggedIn } = useCustomer();

    const [name, setName] = useState(customer.name || "");
    const [phone, setPhone] = useState(customer.phone || "");
    const [address, setAddress] = useState(customer.address || "");
    const [city, setCity] = useState(customer.city || "Dar es Salaam");
    const [savedSuccess, setSavedSuccess] = useState(false);

    if (!isOpen) return null;

    const handleSubmit = (e) => {
        e.preventDefault();
        saveCustomerProfile({
            name,
            phone,
            address,
            city,
        });

        setSavedSuccess(true);
        setTimeout(() => {
            setSavedSuccess(false);
            onClose();
        }, 1200);
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm animate-fadeIn">
            <div className="relative w-full max-w-md overflow-hidden rounded-3xl bg-white p-6 shadow-2xl">
                {/* CLOSE BUTTON */}
                <button
                    onClick={onClose}
                    className="absolute right-4 top-4 flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition hover:bg-slate-200"
                >
                    <X size={18} />
                </button>

                <div className="flex items-center gap-3">
                    <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                        <User size={24} />
                    </div>
                    <div>
                        <h3 className="text-lg font-black text-slate-900">
                            {isLoggedIn ? "My Customer Account" : "Create Permanent Account"}
                        </h3>
                        <p className="text-xs text-slate-500">
                            Save your details once. Order anytime without re-typing!
                        </p>
                    </div>
                </div>

                {savedSuccess ? (
                    <div className="mt-6 flex flex-col items-center justify-center py-6 text-center">
                        <div className="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                            <CheckCircle2 size={36} />
                        </div>
                        <h4 className="mt-3 text-base font-bold text-slate-900">Account Profile Saved!</h4>
                        <p className="mt-1 text-xs text-slate-500">Your details will auto-fill on every order checkout.</p>
                    </div>
                ) : (
                    <form onSubmit={handleSubmit} className="mt-5 flex flex-col gap-4">
                        <div>
                            <label className="block text-xs font-extrabold text-slate-700">
                                Full Name (Jina Kamili) <span className="text-red-500">*</span>
                            </label>
                            <div className="relative mt-1">
                                <User size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="text"
                                    required
                                    value={name}
                                    onChange={(e) => setName(e.target.value)}
                                    placeholder="e.g. Juma Ally"
                                    className="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-xs font-semibold outline-none transition focus:border-emerald-600 focus:bg-white focus:ring-4 focus:ring-emerald-600/10"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-extrabold text-slate-700">
                                Phone Number (Namba ya Simu) <span className="text-red-500">*</span>
                            </label>
                            <div className="relative mt-1">
                                <Phone size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input
                                    type="tel"
                                    required
                                    value={phone}
                                    onChange={(e) => setPhone(e.target.value)}
                                    placeholder="e.g. 0712345678"
                                    className="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-xs font-semibold outline-none transition focus:border-emerald-600 focus:bg-white focus:ring-4 focus:ring-emerald-600/10"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-extrabold text-slate-700">
                                    Delivery City (Mji)
                                </label>
                                <input
                                    type="text"
                                    value={city}
                                    onChange={(e) => setCity(e.target.value)}
                                    placeholder="e.g. Dar es Salaam"
                                    className="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs font-semibold outline-none transition focus:border-emerald-600 focus:bg-white focus:ring-4 focus:ring-emerald-600/10"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-extrabold text-slate-700">
                                    Address (Eneo)
                                </label>
                                <input
                                    type="text"
                                    value={address}
                                    onChange={(e) => setAddress(e.target.value)}
                                    placeholder="e.g. Mikocheni B"
                                    className="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs font-semibold outline-none transition focus:border-emerald-600 focus:bg-white focus:ring-4 focus:ring-emerald-600/10"
                                />
                            </div>
                        </div>

                        <button
                            type="submit"
                            className="mt-2 h-11 w-full rounded-xl bg-emerald-700 text-xs font-bold text-white shadow-md shadow-emerald-700/20 transition hover:bg-emerald-800"
                        >
                            Save Account Profile
                        </button>

                        {isLoggedIn && (
                            <button
                                type="button"
                                onClick={() => {
                                    logoutCustomer();
                                    setName("");
                                    setPhone("");
                                    setAddress("");
                                    onClose();
                                }}
                                className="flex items-center justify-center gap-1.5 text-xs font-bold text-red-600 hover:text-red-800 transition py-1"
                            >
                                <LogOut size={14} /> Log Out / Clear Saved Profile
                            </button>
                        )}
                    </form>
                )}
            </div>
        </div>
    );
}
