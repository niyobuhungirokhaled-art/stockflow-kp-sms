import React, { useState, useEffect } from "react";
import { useParams, useNavigate, useSearchParams } from "react-router-dom";
import { ArrowLeft, Navigation, MapPin, Target } from "lucide-react";
import { MapContainer, TileLayer, Marker, Popup, Tooltip, useMap } from "react-leaflet";
import "leaflet/dist/leaflet.css";
import L from "leaflet";
import { shopApi } from "../services/api";

// Fix leaflet default icons
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: "https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-icon-2x.png",
    iconUrl: "https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-icon.png",
    shadowUrl: "https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png",
});

const userIcon = new L.Icon({
    iconUrl: "https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-blue.png",
    shadowUrl: "https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png",
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [1, -34],
    shadowSize: [41, 41]
});

const shopIcon = new L.Icon({
    iconUrl: "https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-green.png",
    shadowUrl: "https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png",
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [1, -34],
    shadowSize: [41, 41]
});

// Helper component to center map on markers
function MapBounds({ userLoc, shopLoc }) {
    const map = useMap();
    useEffect(() => {
        if (userLoc && shopLoc) {
            const bounds = L.latLngBounds([userLoc, shopLoc]);
            map.fitBounds(bounds, { padding: [50, 50] });
        } else if (shopLoc) {
            map.setView(shopLoc, 15);
        } else if (userLoc) {
            map.setView(userLoc, 15);
        }
    }, [userLoc, shopLoc, map]);
    return null;
}

function calculateDistance(lat1, lon1, lat2, lon2) {
    if (!lat1 || !lon1 || !lat2 || !lon2) return null;
    const R = 6371;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
        Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

export default function ShopLocationMap() {
    const { branchId } = useParams();
    const navigate = useNavigate();
    const [searchParams] = useSearchParams();
    const isDirectionsAction = searchParams.get("action") === "directions";

    const [shopData, setShopData] = useState(null);
    const [userLocation, setUserLocation] = useState(null);
    const [distance, setDistance] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        const fetchShop = shopApi.getShopDetails ? shopApi.getShopDetails.bind(shopApi) : shopApi.getShop.bind(shopApi);
        fetchShop(branchId)
            .then((res) => {
                const data = res?.data?.data || res?.data || res;
                setShopData(data);

                if ("geolocation" in navigator) {
                    navigator.geolocation.getCurrentPosition((position) => {
                        const { latitude, longitude } = position.coords;
                        setUserLocation({ lat: latitude, lng: longitude });

                        const sLat = data?.shop?.latitude || data?.latitude || data?.data?.shop?.latitude;
                        const sLng = data?.shop?.longitude || data?.longitude || data?.data?.shop?.longitude;

                        if (sLat && sLng) {
                            const dist = calculateDistance(latitude, longitude, parseFloat(sLat), parseFloat(sLng));
                            setDistance(dist);
                        }
                    }, (err) => {
                        console.log("Geolocation error:", err);
                        // Fallback user location since HTTP blocks GPS
                        const dummyLat = -6.8124;
                        const dummyLng = 39.2183;
                        setUserLocation({ lat: dummyLat, lng: dummyLng });

                        const sLat = data?.shop?.latitude || data?.latitude || data?.data?.shop?.latitude;
                        const sLng = data?.shop?.longitude || data?.longitude || data?.data?.shop?.longitude;

                        if (sLat && sLng) {
                            const dist = calculateDistance(dummyLat, dummyLng, parseFloat(sLat), parseFloat(sLng));
                            setDistance(dist);
                        } else {
                            setDistance(false);
                        }
                    }, { enableHighAccuracy: true, timeout: 5000 });
                } else {
                    setDistance(false); // Indicates not supported
                }
            })
            .catch((err) => console.error(err))
            .finally(() => setLoading(false));
    }, [branchId]);

    const shop = shopData?.shop || shopData?.data?.shop || (shopData?.id ? shopData : null);

    // Default to a fallback if shop has no coordinates at all
    const shopLat = shop?.latitude ? parseFloat(shop.latitude) : -6.7924;
    const shopLng = shop?.longitude ? parseFloat(shop.longitude) : 39.2083;
    const shopLoc = [shopLat, shopLng];

    const userLoc = userLocation ? [userLocation.lat, userLocation.lng] : null;

    const handleDirectionsClick = () => {
        // Fallback to Google Maps if they really want directions outside the app
        const url = `https://www.google.com/maps/dir/?api=1&destination=${shopLat},${shopLng}`;
        window.open(url, "_blank");
    };

    if (loading) {
        return <div className="min-h-screen bg-slate-50 flex items-center justify-center font-bold text-slate-500">Loading map...</div>;
    }

    return (
        <div className="relative h-[100dvh] w-full bg-slate-100 flex flex-col overflow-hidden">
            {/* Header */}
            <header className="absolute top-0 left-0 right-0 z-[9999] flex items-center justify-between bg-white/95 backdrop-blur-md px-4 py-3 shadow-sm mt-2 mx-2 rounded-2xl">
                <div className="flex items-center gap-3">
                    <button onClick={() => navigate(-1)} className="p-2 -ml-2 rounded-full hover:bg-slate-100 transition">
                        <ArrowLeft size={20} className="text-slate-800" />
                    </button>
                    <h1 className="text-base font-bold text-slate-900">Shop Location</h1>
                </div>
                <button
                    onClick={() => {
                        if (userLocation) {
                            // Focus on user location if we had map ref
                        }
                    }}
                    className="p-2 -mr-2 rounded-full hover:bg-slate-100 transition"
                >
                    <Target size={20} className="text-slate-600" />
                </button>
            </header>

            {/* Map Area */}
            <div className="flex-1 w-full relative z-0">
                <MapContainer
                    center={shopLoc}
                    zoom={15}
                    className="h-full w-full"
                    zoomControl={false}
                >
                    <TileLayer
                        url="https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}"
                        attribution="Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community"
                    />

                    <Marker position={shopLoc} icon={shopIcon}>
                        <Tooltip permanent direction="top" offset={[0, -40]} className="bg-white/90 backdrop-blur-sm border-none shadow-md font-bold text-slate-800 rounded-lg px-3 py-1.5 text-xs">
                            {shop?.name || "Shop Location"}
                        </Tooltip>
                        <Popup className="custom-popup">
                            <div className="font-bold text-emerald-600">{shop?.name || "Shop Location"}</div>
                        </Popup>
                    </Marker>

                    {userLoc && (
                        <Marker position={userLoc} icon={userIcon}>
                            <Popup className="custom-popup">
                                <div className="font-bold text-blue-600">You are here</div>
                            </Popup>
                        </Marker>
                    )}

                    <MapBounds userLoc={userLoc} shopLoc={shopLoc} />
                </MapContainer>
            </div>

            {/* Bottom Sheet UI */}
            <div className="absolute bottom-0 left-0 right-0 z-[1000] bg-white rounded-t-3xl shadow-[0_-10px_40px_rgba(0,0,0,0.1)] px-5 py-6">
                <div className="flex items-center gap-4 mb-4">
                    <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 text-xl font-black">
                        {(shop?.name || 'S').substring(0, 2).toLowerCase()}.
                    </div>
                    <div className="flex-1 min-w-0">
                        <div className="flex items-center gap-2">
                            <h2 className="truncate text-lg font-black text-slate-900">{shop?.name || "Store Name"}</h2>
                            <span className="shrink-0 text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">Open</span>
                        </div>
                        <p className="truncate text-xs font-medium text-slate-500 mt-0.5">
                            {shop?.city || shop?.address || "Dar es Salaam, Tanzania"}
                        </p>
                    </div>
                </div>

                <div className="flex items-center gap-4 text-xs font-medium text-slate-500 mb-5">
                    <div className="flex items-center gap-1.5">
                        <MapPin size={14} className="text-slate-400" />
                        {distance !== null && distance !== false ? (
                            <span>{distance < 1 ? (distance * 1000).toFixed(0) + ' m away' : distance.toFixed(1) + ' km away'}</span>
                        ) : distance === false ? (
                            <span>Distance unavailable</span>
                        ) : (
                            <span>Calculating distance...</span>
                        )}
                    </div>
                    <div className="w-1 h-1 rounded-full bg-slate-300"></div>
                    <div className="flex items-center gap-1.5 text-slate-600">
                        <span>Closes 9:00 PM</span>
                    </div>
                </div>

                {shop?.phone && (
                    <div className="flex items-center gap-2 mb-5">
                        <div className="flex items-center justify-center h-8 w-8 rounded-full bg-emerald-50 text-emerald-600">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" /></svg>
                        </div>
                        <a href={`tel:${shop.phone}`} className="text-sm font-bold text-slate-700">
                            {shop.phone}
                        </a>
                    </div>
                )}

                <button
                    onClick={() => navigate(-1)}
                    className="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#063b2c] font-bold text-white shadow-lg shadow-[#063b2c]/30 transition hover:bg-[#084f3c]"
                >
                    <ArrowLeft size={18} /> Continue to Shop
                </button>
            </div>
        </div>
    );
}
