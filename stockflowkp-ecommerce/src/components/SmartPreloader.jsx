import { useEffect, useState } from "react";
import { useLocation } from "react-router-dom";
import { motion, AnimatePresence } from "framer-motion";
import { Loader2, Sparkles, CheckCircle2 } from "lucide-react";
import { useLoading } from "../context/LoadingContext";

// Component 1: Top Glowing Progress Bar
export function TopProgressBar() {
    const { isLoading, activeCount } = useLoading();
    const [progress, setProgress] = useState(0);

    useEffect(() => {
        let interval;
        if (isLoading) {
            setProgress((prev) => (prev < 15 ? 20 : prev));
            interval = setInterval(() => {
                setProgress((prev) => {
                    if (prev >= 90) return prev;
                    const diff = Math.random() * 10;
                    return Math.min(prev + diff, 90);
                });
            }, 250);
        } else {
            setProgress(100);
            const timeout = setTimeout(() => {
                setProgress(0);
            }, 350);
            return () => clearTimeout(timeout);
        }

        return () => clearInterval(interval);
    }, [isLoading, activeCount]);

    if (progress === 0) return null;

    return (
        <div className="fixed top-0 left-0 right-0 z-[99999] pointer-events-none h-1 bg-transparent overflow-hidden">
            <motion.div
                className="h-full bg-gradient-to-r from-emerald-500 via-teal-400 to-indigo-500 shadow-[0_0_12px_rgba(20,184,166,0.9)] relative"
                initial={{ width: "0%" }}
                animate={{ width: `${progress}%` }}
                transition={{ ease: "easeOut", duration: progress === 100 ? 0.2 : 0.4 }}
            >
                {/* Glowing tail pulse */}
                <div className="absolute right-0 top-0 bottom-0 w-20 bg-gradient-to-r from-transparent to-white/60 blur-[2px]" />
            </motion.div>
        </div>
    );
}

// Component 2: Smart Action Floating Badge
export function ActionBadgeOverlay() {
    const { activeActions, isLoading } = useLoading();
    const latestAction = activeActions[activeActions.length - 1];

    return (
        <AnimatePresence>
            {isLoading && latestAction?.label && (
                <motion.div
                    initial={{ opacity: 0, y: -20, scale: 0.9 }}
                    animate={{ opacity: 1, y: 0, scale: 1 }}
                    exit={{ opacity: 0, y: -15, scale: 0.95 }}
                    transition={{ type: "spring", stiffness: 400, damping: 25 }}
                    className="fixed top-4 right-4 z-[9999] pointer-events-none"
                >
                    <div className="flex items-center gap-2.5 px-4 py-2.5 rounded-full bg-slate-900/90 backdrop-blur-md border border-slate-700/80 text-white shadow-xl shadow-slate-950/20 text-xs font-medium tracking-wide">
                        <span className="relative flex h-2.5 w-2.5">
                            <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span className="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                        </span>
                        <Loader2 className="w-3.5 h-3.5 animate-spin text-emerald-400" />
                        <span className="text-slate-200">{latestAction.label}</span>
                    </div>
                </motion.div>
            )}
        </AnimatePresence>
    );
}

// Component 3: Route Change Navigation Progress Listener
export function NavigationProgress() {
    const location = useLocation();
    const { startRouteLoading, stopRouteLoading } = useLoading();

    useEffect(() => {
        startRouteLoading();
        const timer = setTimeout(() => {
            stopRouteLoading();
        }, 180);

        return () => clearTimeout(timer);
    }, [location.pathname, location.search, startRouteLoading, stopRouteLoading]);

    return null;
}

// Component 4: Premium Branded Page Suspense Fallback
export function BrandedPagePreloader() {
    return (
        <div className="flex flex-col items-center justify-center min-h-[70vh] w-full bg-slate-950 text-slate-100 p-6">
            <motion.div
                initial={{ scale: 0.8, opacity: 0 }}
                animate={{ scale: 1, opacity: 1 }}
                transition={{ repeat: Infinity, repeatType: "reverse", duration: 1.2 }}
                className="relative flex items-center justify-center w-20 h-20 rounded-3xl bg-gradient-to-tr from-emerald-500/20 via-teal-500/10 to-indigo-500/20 border border-emerald-500/30 backdrop-blur-xl mb-6 shadow-2xl shadow-emerald-500/10"
            >
                <div className="absolute inset-0 rounded-3xl border border-emerald-400/40 animate-ping opacity-25" />
                <Sparkles className="w-10 h-10 text-emerald-400" />
            </motion.div>

            <motion.div
                initial={{ opacity: 0, y: 10 }}
                animate={{ opacity: 1, y: 0 }}
                className="flex items-center gap-3"
            >
                <Loader2 className="w-4 h-4 text-emerald-400 animate-spin" />
                <span className="text-sm font-semibold tracking-wider uppercase text-slate-300">
                    Stockflow Marketplace
                </span>
            </motion.div>
            <p className="text-xs text-slate-500 mt-1 font-mono">Inapakia kurasa...</p>
        </div>
    );
}

// Combined Main Smart Preloader wrapper
export default function SmartPreloader() {
    return (
        <>
            <NavigationProgress />
            <TopProgressBar />
            <ActionBadgeOverlay />
        </>
    );
}
