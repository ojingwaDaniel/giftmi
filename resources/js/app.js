import { createApp } from 'vue';
import Storefront from './components/Storefront.vue';
import SellerDashboard from './components/SellerDashboard.vue';
import SellerListings from './components/SellerListings.vue';
import AdminDashboard from './components/AdminDashboard.vue';
import CustomerDashboard from './components/CustomerDashboard.vue';
import SellerPublicProfile from './components/SellerPublicProfile.vue';
import ShoppingCart from './components/ShoppingCart.vue';
import { setupImageNormalizer } from './image-normalizer';
import { setupActionConfirmation } from './action-confirmation';

setupActionConfirmation();

const storefrontRoot = document.getElementById('app');

if (storefrontRoot) {
    createApp(Storefront, window.merrivantaPage ?? {}).mount(storefrontRoot);
}

const sellerDashboardRoot = document.getElementById('seller-dashboard');

if (sellerDashboardRoot) {
    createApp(SellerDashboard, {
        businessName: sellerDashboardRoot.dataset.businessName,
        ownerName: sellerDashboardRoot.dataset.ownerName,
        homeUrl: sellerDashboardRoot.dataset.homeUrl,
        logoutUrl: sellerDashboardRoot.dataset.logoutUrl,
        logoUrl: sellerDashboardRoot.dataset.logoUrl,
        dashboardUrl: sellerDashboardRoot.dataset.dashboardUrl,
        listingIndexUrl: sellerDashboardRoot.dataset.listingIndexUrl,
        ordersUrl: sellerDashboardRoot.dataset.ordersUrl,
        payoutUrl: sellerDashboardRoot.dataset.payoutUrl,
        ordersCount: Number(sellerDashboardRoot.dataset.ordersCount ?? 0),
        applicationUrl: sellerDashboardRoot.dataset.applicationUrl,
        applicationStatus: sellerDashboardRoot.dataset.applicationStatus,
        listingCount: Number(sellerDashboardRoot.dataset.listingCount ?? 0),
        publishedListingCount: Number(sellerDashboardRoot.dataset.publishedListingCount ?? 0),
        businessCategory: sellerDashboardRoot.dataset.businessCategory,
        csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
    }).mount(sellerDashboardRoot);
}

const sellerListingsRoot = document.getElementById('seller-listings');

if (sellerListingsRoot) {
    createApp(SellerListings, { page: window.merrivantaListingsPage ?? {} }).mount(sellerListingsRoot);
}

const adminDashboardRoot = document.getElementById('admin-dashboard');

if (adminDashboardRoot) {
    createApp(AdminDashboard, { page: window.merrivantaAdminPage ?? {} }).mount(adminDashboardRoot);
}

const customerDashboardRoot = document.getElementById('customer-dashboard');

if (customerDashboardRoot) {
    createApp(CustomerDashboard, { page: window.merrivantaCustomerPage ?? {} }).mount(customerDashboardRoot);
}

const sellerPublicProfileRoot = document.getElementById('seller-public-profile');

if (sellerPublicProfileRoot) {
    createApp(SellerPublicProfile, { page: window.merrivantaSellerProfilePage ?? {} }).mount(sellerPublicProfileRoot);
}

const shoppingCartRoot = document.getElementById('shopping-cart');

if (shoppingCartRoot) {
    createApp(ShoppingCart, { page: window.merrivantaCartPage ?? {} }).mount(shoppingCartRoot);
}

setupImageNormalizer();
