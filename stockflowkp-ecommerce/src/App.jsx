import React, { Suspense } from "react";
import { Route, Routes } from "react-router-dom";
import { Toaster } from "react-hot-toast";
import SmartPreloader, { BrandedPagePreloader } from "./components/SmartPreloader";

// Lazy load pages for much faster initial UI rendering
const MarketplacePage = React.lazy(() => import("./pages/MarketplacePage"));
const ProductDetailsPage = React.lazy(() => import("./pages/ProductDetailsPage"));
const StoreDetailsPage = React.lazy(() => import("./pages/StoreDetailsPage"));
const CartPage = React.lazy(() => import("./pages/CartPage"));
const CheckoutPage = React.lazy(() => import("./pages/CheckoutPage"));
const OrdersPage = React.lazy(() => import("./pages/OrdersPage"));
const ChatsPage = React.lazy(() => import("./pages/ChatsPage"));
const ChatDetailsPage = React.lazy(() => import("./pages/ChatDetailsPage"));
const ShopLocationMap = React.lazy(() => import("./pages/ShopLocationMap"));

export default function App() {
  return (
    <>
      <SmartPreloader />
      <Suspense fallback={<BrandedPagePreloader />}>
        <Routes>
          <Route path="/" element={<MarketplacePage />} />
          <Route path="/marketplace" element={<MarketplacePage />} />
          <Route path="/store/:branchId" element={<StoreDetailsPage />} />
          <Route path="/shop/:branchId" element={<StoreDetailsPage />} />
          <Route path="/shop-location/:branchId" element={<ShopLocationMap />} />
          <Route path="/product/:productId" element={<ProductDetailsPage />} />
          <Route path="/explore" element={<MarketplacePage />} />
          <Route path="/orders" element={<OrdersPage />} />
          <Route path="/cart" element={<CartPage />} />
          <Route path="/checkout" element={<CheckoutPage />} />
          <Route path="/chats" element={<ChatsPage />} />
          <Route path="/chat/:id" element={<ChatDetailsPage />} />
          <Route path="/wishlist" element={<MarketplacePage />} />
          <Route path="*" element={<MarketplacePage />} />
        </Routes>
        <Toaster position="top-right" />
      </Suspense>
    </>
  );
}