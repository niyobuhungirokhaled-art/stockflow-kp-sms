/**
 * StockFlow KP E-Commerce API Service
 * Centralized service mapping and documenting all connected Laravel backend API endpoints.
 */

const getApiBaseUrl = () => {
  const host = typeof window !== 'undefined' && window.location.hostname;
  if (host && host !== 'localhost' && host !== '127.0.0.1') {
    return `http://${host}:8000/api`;
  }
  return 'http://192.168.3.12:8000/api';
};

export const API_BASE_URL = getApiBaseUrl();
export const STORAGE_BASE_URL = API_BASE_URL.replace('/api', '/storage');

/**
 * Interactive API Directory detailing every available backend route,
 * its purpose, Swahili localizations, and request/response specifications.
 */
export const API_DIRECTORY = [
  {
    category: 'Mteja na Usalama (Customer Auth)',
    endpoints: [
      {
        name: 'Mteja Kuingia (Customer Login)',
        method: 'POST',
        url: `${API_BASE_URL}/normalcustomer/login`,
        description: 'Allows a customer to authenticate and receive an API bearer token.',
        swahiliDescription: 'Inaruhusu mteja kuingia kwenye mfumo na kupokea token maalum.',
        payload: { email: 'mteja@stockflow.com', password: 'password123' },
        response: {
          message: 'Login successful',
          token: '1|xyz789...',
          user: { id: 5, name: 'John Doe', email: 'john@example.com', role: 'customer' }
        }
      },
      {
        name: 'Mteja Kujisajili (Customer Register)',
        method: 'POST',
        url: `${API_BASE_URL}/customer/register`,
        description: 'Creates a new customer account in the Laravel database.',
        swahiliDescription: 'Inasajili akaunti mpya ya mteja kwenye kanzidata ya Laravel.',
        payload: { name: 'Elizabeth Vedastus', email: 'eliza@example.com', phone: '0712345678', password: 'password123' },
        response: {
          message: 'Customer registration successful',
          token: '2|abc123...',
          user: { id: 6, name: 'Elizabeth Vedastus', email: 'eliza@example.com', role: 'customer' }
        }
      }
    ]
  },
  {
    category: 'Duka na Maeneo (Shops & Discovery)',
    endpoints: [
      {
        name: 'Orodha ya Maduka (Get Shops)',
        method: 'GET',
        url: `${API_BASE_URL}/shops`,
        description: 'Retrieves all synced merchant shops and active physical branches.',
        swahiliDescription: 'Inapata orodha ya maduka yote yaliyosawazishwa na matawi ya biashara.',
        payload: null,
        response: [
          { id: 1, name: 'Mega Electronics', code: 'BR-101', phone: '0712345678', address: 'Kariakoo, Dar' }
        ]
      },
      {
        name: 'Tawi Maalum (Get Shop Details)',
        method: 'GET',
        url: `${API_BASE_URL}/shops/{branch_id}`,
        description: 'Fetches details and synchronized products for a specific shop branch.',
        swahiliDescription: 'Inapata taarifa kamili na bidhaa za tawi maalum la biashara.',
        payload: null,
        response: {
          id: 1,
          name: 'Mega Electronics',
          products: [
            { id: 3, name: 'Noise Cancelling Earbuds', price: '29.99' }
          ]
        }
      },
      {
        name: 'Gundua Bidhaa (Explore Products)',
        method: 'GET',
        url: `${API_BASE_URL}/explore/products`,
        description: 'Queries active products across all merchant branches toggled visible online.',
        swahiliDescription: 'Inatafuta bidhaa zote zilizoruhusiwa kuonekana mtandaoni na wamiliki.',
        payload: null,
        response: [
          { id: 4, name: 'Classic Leather Bag', price: '45.00', merchant: 'Kariakoo Leather Co.' }
        ]
      }
    ]
  },
  {
    category: 'Usimamizi wa Maagizo (Orders & Checkouts)',
    endpoints: [
      {
        name: 'Tuma Agizo Live (Create Order)',
        method: 'POST',
        url: `${API_BASE_URL}/orders`,
        description: 'Submits a structured customer cart order straight to the Laravel merchant panel.',
        swahiliDescription: 'Inatuma oda ya mteja moja kwa moja kwenye dashibodi ya muuzaji.',
        payload: {
          customer_name: 'Elizabeth Vedastus',
          items: [
            { product_id: 2, quantity: 1, unit_price: 45.00 }
          ],
          total_amount: 45.00
        },
        response: {
          message: 'Order created successfully',
          order_id: 1240,
          status: 'pending'
        }
      }
    ]
  }
];

export const apiService = {
  /**
   * Helper to perform standardized JSON HTTP requests with active token headers.
   */
  async request(endpoint, options = {}) {
    const token = localStorage.getItem('apiToken');
    const headers = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
      ...(options.headers || {})
    };

    const response = await fetch(`${API_BASE_URL}${endpoint}`, {
      ...options,
      headers
    });

    const data = await response.json();
    if (!response.ok) {
      throw new Error(data.message || `API error: ${response.status}`);
    }
    return data;
  },

  // Auth Operations
  async loginCustomer(email, password) {
    return this.request('/normalcustomer/login', {
      method: 'POST',
      body: JSON.stringify({ email, password })
    });
  },

  async registerCustomer(name, email, phone, password) {
    return this.request('/customer/register', {
      method: 'POST',
      body: JSON.stringify({ name, email, phone, password })
    });
  },

  async logoutCustomer() {
    try {
      await this.request('/logout', { method: 'POST' });
    } catch (e) {
      console.warn('API logout ignored or unreachable', e);
    } finally {
      localStorage.removeItem('apiToken');
      localStorage.removeItem('currentUser');
    }
  },

  // Discovery Operations
  async getShops() {
    return this.request('/shops');
  },

  async getShopDetails(branchId) {
    return this.request(`/shops/${branchId}`);
  },

  async getExploreProducts(params = {}) {
    const query = new URLSearchParams();
    if (params.search) query.append('search', params.search);
    if (params.category_name && params.category_name !== 'All') query.append('category_name', params.category_name);

    const queryString = query.toString() ? `?${query.toString()}` : '';
    return this.request(`/explore/products${queryString}`);
  },

  async getExploreServices() {
    return this.request('/explore/services');
  },

  async getExploreProductDetails(productId) {
    return this.request(`/explore/products/${productId}`);
  },

  async placeStorefrontOrder(orderPayload) {
    return this.request('/explore/orders', {
      method: 'POST',
      body: JSON.stringify(orderPayload)
    });
  },

  async requestService(payload) {
    return this.request('/explore/service-requests', {
      method: 'POST',
      body: JSON.stringify(payload)
    });
  },

  async sendContactMessage(payload) {
    return this.request('/explore/contact', {
      method: 'POST',
      body: JSON.stringify(payload)
    });
  },

  async getMyOrders() {
    return this.request('/explore/my-orders');
  },

  async toggleProductLike(productId) {
    return this.request(`/explore/products/${productId}/toggle-like`, {
      method: 'POST'
    });
  },

  async confirmOrderReceipt(orderId) {
    return this.request(`/explore/orders/${orderId}/confirm-receipt`, {
      method: 'POST'
    });
  },

  async getNearbyBranches() {
    return this.request('/external');
  },

  async getShopCategories() {
    return this.request('/shop-categories');
  },

  async getBranchEvents(branchId) {
    return this.request(`/explore/branches/${branchId}/events`);
  },

  async getAllEvents() {
    return this.request('/explore/events');
  },

  async bookBranchEvent(branchId, eventId, payload) {
    return this.request(`/explore/branches/${branchId}/events/${eventId}/book`, {
      method: 'POST',
      body: JSON.stringify(payload)
    });
  },

  async getLoungeImages(bTokenOrBranchId) {
    const query = bTokenOrBranchId ? `?b=${encodeURIComponent(bTokenOrBranchId)}` : '';
    return this.request(`/lounge-images${query}`);
  }
};
