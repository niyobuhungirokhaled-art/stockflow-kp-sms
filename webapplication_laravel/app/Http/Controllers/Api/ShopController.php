<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\BusinessCategory;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ShopController extends Controller
{
    /**
     * List all business categories that have active businesses.
     */
    public function categories(): JsonResponse
    {
        try {
            $categories = BusinessCategory::query()
                ->where('status', 'active')
                ->where(function ($query) {
                    $query->whereRaw('LOWER(name) NOT LIKE ?', ['%guest%'])
                        ->whereRaw('LOWER(name) NOT LIKE ?', ['%lounge%'])
                        ->whereRaw('LOWER(slug) NOT LIKE ?', ['%guest%'])
                        ->whereRaw('LOWER(slug) NOT LIKE ?', ['%lounge%']);
                })
                ->whereHas('businesses.branches', function ($query) {
                    $query->where('status', 'active')
                        ->whereHas('business', function ($q) {
                            $q->withActiveSubscription();
                        })
                        ->where(function ($q) {
                            $q->whereHas('products.descriptions', function ($pq) {
                                $pq->where('is_online_visible', true);
                            })->orWhereHas('products', function ($pq) {
                                $pq->where('status', 'active');
                            });
                        });
                })
                ->orderBy('name')
                ->get();

            return response()->json([
                'status' => 'success',
                'data' => $categories,
            ]);

    } catch (\Exception $e) {

        return response()->json([
            'status' => 'error',
            'message' => 'Failed to fetch categories',
            'error' => $e->getMessage(),
        ], 500);
    }
}

    /**
     * List all branches (shops) with optional category filtering.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Branch::where('status', 'active')
                ->whereHas('business', function (Builder $query) {
                    $query->withActiveSubscription();
                });

            if ($request->has('category_id')) {
                $query->whereHas('business', function ($q) use ($request) {
                    $q->where('business_category_id', $request->category_id);
                });
            }

            $shops = $query->whereHas('products.descriptions', function (Builder $query) {
                $query->where('is_online_visible', true);
            })
                ->withCount(['products' => function (Builder $query) {
                    $query->whereHas('descriptions', function (Builder $q) {
                        $q->where('is_online_visible', true);
                    });
                }])
                ->with(['business.category', 'business.settings'])
                ->get();
            $shops = $shops->map(function (Branch $branch) {
                $shopData = $branch->toArray();
                unset($shopData['business']['settings']);
                $shopData['payment_methods'] = $this->paymentMethodsForBranch($branch);
                $shopData['payment_instructions'] = $branch->business?->settings?->payment_instructions;

                return $shopData;
            });

            return response()->json([
                'status' => 'success',
                'data' => $shops
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch shops',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show branch details and its online visible products.
     */
    public function show($id): JsonResponse
    {
        try {
            $branch = Branch::whereHas('business', function ($q) {
                $q->withActiveSubscription();
            })->with([
                'business.categories',
                'business.category',
                'business.branches' => function ($query) {
                    $query->where('status', 'active')
                        ->whereHas('products', function ($productQuery) {
                            $productQuery->where('status', 'active')
                                ->whereHas('descriptions', function (Builder $descriptionQuery) {
                                    $descriptionQuery->where('is_online_visible', true);
                                });
                        })
                        ->withCount(['products as online_products_count' => function ($productQuery) {
                            $productQuery->where('status', 'active')
                                ->whereHas('descriptions', function (Builder $descriptionQuery) {
                                    $descriptionQuery->where('is_online_visible', true);
                                });
                        }]);
                },
                'business.settings',
            ])->findOrFail($id);

            $products = Product::where('branch_id', $id)
                ->where('status', 'active')
                ->whereHas('descriptions', function (Builder $query) {
                    $query->where('is_online_visible', true);
                })
                ->with(['descriptions' => function ($query) {
                    $query->where('is_online_visible', true);
                }, 'category', 'unit'])
                ->withSum('stocks', 'quantity')
                ->withSum(['orderItems as pending_reserved_quantity' => function ($q) {
                    $q->whereHas('order', function ($o) {
                        $o->where('status', 'pending')
                          ->where('created_at', '>=', now()->subHours(2));
                    });
                }], 'quantity')
                ->get();

            $services = \App\Models\Service::where(function($query) use ($id, $branch) {
                    $query->where('branch_id', $id)
                          ->orWhere(function($q) use ($branch) {
                              $q->whereNull('branch_id')
                                ->where('business_id', $branch->business_id);
                          });
                })
                ->where('status', true)
                ->where('is_online_visible', true)
                ->with(['category', 'images'])
                ->get();

            $shopData = $branch->toArray();
            unset($shopData['business']['settings']);
            $shopData['payment_instructions'] = $branch->business?->settings?->payment_instructions;
            $shopData['payment_methods'] = $this->paymentMethodsForBranch($branch);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'shop' => $shopData,
                    'products' => $products,
                    'services' => $services,
                    'categories' => $branch->business->categories ?? []
                ]
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Shop not found or business inactive',
            ], 404);
        } catch (\Throwable $e) {
            Log::error('Failed to load storefront shop details.', [
                'branch_id' => $id,
                'exception' => $e,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Unable to load shop details',
            ], 500);
        }
    }

    private function paymentMethodsForBranch(Branch $branch): array
    {
        $settings = $branch->business?->settings;
        $instructions = trim((string) ($settings?->payment_instructions ?? ''));
        $methods = [];

        if (trim((string) ($settings?->lipa_namba ?? '')) !== '') {
            $provider = trim((string) ($settings->lipa_operator ?? ''));
            $methods[] = [
                'type' => 'mobile_money',
                'provider' => $provider !== '' ? $provider : 'Mobile Money',
                'name' => $provider !== '' ? $provider : 'Mobile Money',
                'account_number' => $settings->lipa_namba,
                'account_name' => $settings->lipa_name,
                'instructions' => $instructions,
            ];
        }

        if (trim((string) ($settings?->bank_account_number ?? '')) !== '') {
            $bankName = trim((string) ($settings->bank_name ?? ''));
            $methods[] = [
                'type' => 'bank',
                'provider' => $bankName !== '' ? $bankName : 'Bank Transfer',
                'name' => $bankName !== '' ? $bankName : 'Bank Transfer',
                'account_number' => $settings->bank_account_number,
                'account_name' => $settings->bank_account_name,
                'instructions' => $instructions,
            ];
        }

        if ($methods !== []) {
            return $methods;
        }

        return collect($branch->payment_methods ?? [])
            ->filter(fn ($method) => is_array($method) && !empty($method['account_number']))
            ->map(function (array $method) {
                if (str_contains(strtolower((string) ($method['type'] ?? '')), 'bank')) {
                    $method['type'] = 'bank';
                }

                return $method;
            })
            ->values()
            ->all();
    }

    /**
     * Explore all online visible products across all branches.
     */
    public function exploreProducts(Request $request): JsonResponse
    {
        try {
            $query = Product::where('status', 'active')
                ->whereHas('branch.business', function (Builder $query) {
                    $query->withActiveSubscription();
                });

            if ($request->has('category_id')) {
                $query->whereHas('branch.business', function ($q) use ($request) {
                    $q->where('business_category_id', $request->category_id);
                });
            }

            if ($request->has('category_name') && $request->category_name !== 'All') {
                $query->whereHas('branch.business.category', function ($q) use ($request) {
                    $q->where('name', $request->category_name);
                });
            }

            $query->whereHas('descriptions', function (Builder $query) {
                $query->where('is_online_visible', true);
            })
                ->with([
                    'descriptions' => function ($q) {
                        $q->where('is_online_visible', true);
                    },
                    'branch.business:id,name,logo',
                    'category',
                    'unit',
                ])
                ->withSum('stocks', 'quantity')
                ->withSum(['orderItems as pending_reserved_quantity' => function ($q) {
                    $q->whereHas('order', function ($o) {
                        $o->where('status', 'pending')
                          ->where('created_at', '>=', now()->subHours(2));
                    });
                }], 'quantity')
                ->withCount(['likes', 'orderItems as completed_orders_count' => function ($q) {
                    $q->whereHas('order', function ($o) {
                        $o->where('status', 'completed');
                    });
                }]);

            if ($request->has('search') && $request->search !== '') {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%$search%")
                        ->orWhereHas('descriptions', function ($qd) use ($search) {
                            $qd->where('title', 'like', "%$search%")
                                ->orWhere('short_description', 'like', "%$search%");
                        })
                        ->orWhereHas('branch.business.category', function ($qcat) use ($search) {
                            $qcat->where('name', 'like', "%$search%");
                        });
                });
            }

            $products = $query->latest()->paginate(20);

            return response()->json([
                'status' => 'success',
                'data' => $products
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to explore products',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Explore all online visible services across all branches.
     */
    public function exploreServices(Request $request): JsonResponse
    {
        try {
            $query = \App\Models\Service::where('status', true)
                ->where('is_online_visible', true)
                ->where(function ($q) {
                    $q->whereHas('branch.business', function ($q2) {
                        $q2->withActiveSubscription();
                    })
                    ->orWhereHas('business', function ($q3) {
                        $q3->withActiveSubscription();
                    });
                })
                ->with(['category', 'images', 'branch.business', 'business']);

            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%$search%")
                      ->orWhere('description', 'like', "%$search%");
                });
            }

            $services = $query->paginate(20);

            return response()->json([
                'status' => 'success',
                'data' => $services
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch services',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show a single online visible product's details.
     */
    public function showProduct($id): JsonResponse
    {
        try {
            $product = Product::where('status', 'active')
                ->whereHas('branch.business', function (Builder $query) {
                    $query->withActiveSubscription();
                })
                ->whereHas('descriptions', function (Builder $query) {
                    $query->where('is_online_visible', true);
                })
                ->with(['descriptions' => function ($q) {
                    $q->where('is_online_visible', true);
                }, 'branch.business', 'category', 'unit'])
                ->withSum('stocks', 'quantity')
                ->withSum(['orderItems as pending_reserved_quantity' => function ($q) {
                    $q->whereHas('order', function ($o) {
                        $o->where('status', 'pending')
                          ->where('created_at', '>=', now()->subHours(2));
                    });
                }], 'quantity')
                ->withCount(['likes', 'orderItems as completed_orders_count' => function ($q) {
                    $q->whereHas('order', function ($o) {
                        $o->where('status', 'completed');
                    });
                }])
                ->findOrFail($id);

            return response()->json([
                'status' => 'success',
                'data' => $product
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Product not found or inactive',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Place a new order from the storefront.
     */
    public function placeOrder(Request $request): JsonResponse
    {
        $request->validate([
            'cart_items' => 'required|array|min:1',
            'cart_items.*.id' => 'required|exists:products,id',
            'cart_items.*.qty' => 'required|numeric|min:0.01',
            'cart_items.*.price' => 'required|numeric|min:0',
            'customer_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:50',
            'note' => 'nullable|string',
            'delivery_method' => 'nullable|in:pickup,delivery',
            'delivery_fee' => 'nullable|numeric|min:0',
            'delivery_latitude' => 'nullable|numeric',
            'delivery_longitude' => 'nullable|numeric',
            'transaction_id' => 'nullable|string',
            'payment_method' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $items = $request->cart_items;
            
            // Group items by branch and business
            $groupedOrders = [];
            foreach ($items as $item) {
                $prod = Product::with('branch.business')->findOrFail($item['id']);
                $itemBusinessId = $prod->branch->business->id ?? null;
                $itemBranchId = $prod->branch_id ?? null;

                if (!$itemBusinessId || !$itemBranchId) {
                    continue; // Skip invalid products
                }

                $groupKey = $itemBusinessId . '_' . $itemBranchId;
                if (!isset($groupedOrders[$groupKey])) {
                    $groupedOrders[$groupKey] = [
                        'business_id' => $itemBusinessId,
                        'branch_id' => $itemBranchId,
                        'total_amount' => 0,
                        'items' => [],
                        'email_items' => []
                    ];
                }

                $groupedOrders[$groupKey]['items'][] = [
                    'id' => $item['id'],
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'total_price' => $item['qty'] * $item['price']
                ];
                $groupedOrders[$groupKey]['total_amount'] += ($item['qty'] * $item['price']);
                
                $groupedOrders[$groupKey]['email_items'][] = [
                    'name' => $prod->name,
                    'qty' => $item['qty'],
                    'price' => $item['price']
                ];
            }

            if (empty($groupedOrders)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No valid products found in the cart.'
                ], 400);
            }

            $createdOrders = [];

            $customerName = $request->customer_name ?? 'Storefront Customer';
            $customerPhone = $request->customer_phone;
            $deliveryMethod = $request->delivery_method ?? 'pickup';
            $deliveryFee = $request->delivery_fee ?? 0;
            $deliveryLat = $request->delivery_latitude;
            $deliveryLng = $request->delivery_longitude;
            $transactionId = $request->transaction_id;
            $paymentMethod = $request->payment_method ?? 'online';
            // Get authenticated user ID (using Sanctum)
            $userId = auth('sanctum')->id(); 

            // Process each group as a separate Order
            foreach ($groupedOrders as $group) {
                $businessId = $group['business_id'];
                $branchId = $group['branch_id'];

                // Find Table if table_token or table_number is provided
                $tableId = null;
                $table = null;

                $effectiveUserId = $userId;
                if (!$effectiveUserId) {
                    $effectiveUserId = \App\Models\User::where('business_id', $businessId)->value('id')
                        ?? \App\Models\User::value('id')
                        ?? 1;
                }
                
                if ($request->table_token) {
                    $table = \App\Models\Table::where(function($query) use ($request) {
                            $query->where('qr_code_token', $request->table_token)
                                  ->orWhere('table_number', $request->table_token);
                        })
                        ->where('branch_id', $branchId)
                        ->first();
                } elseif ($request->table_number) {
                    $table = \App\Models\Table::where('table_number', $request->table_number)
                        ->where('branch_id', $branchId)
                        ->first();
                }

                if ($table) {
                    $tableId = $table->id;
                }

                // Check for existing unpaid active order for this table or user
                $existingOrder = null;
                
                if ($tableId) {
                    $existingOrder = Order::where('table_id', $tableId)
                        ->where('branch_id', $branchId)
                        ->where('payment_status', 'unpaid')
                        ->whereIn('status', ['pending', 'processing', 'completed']) // Include completed if unpaid so they remain on same bill
                        ->latest()
                        ->first();
                } elseif ($userId) {
                    $existingOrder = Order::where('user_id', $userId)
                        ->where('branch_id', $branchId)
                        ->where('payment_status', 'unpaid')
                        ->whereIn('status', ['pending', 'processing', 'completed'])
                        ->latest()
                        ->first();
                }

                if ($existingOrder) {
                    $order = $existingOrder;
                    $order->total_amount += $group['total_amount'];
                    
                    // If order was completed, move it back to pending because new items need preparation
                    if ($order->status == 'completed') {
                        $order->status = 'pending';
                    }
                    
                    // Update external details on existing order just in case they were updated
                    if ($deliveryMethod) $order->delivery_method = $deliveryMethod;
                    if ($deliveryFee) {
                        $order->total_amount += $deliveryFee;
                        $order->delivery_fee = $deliveryFee;
                    }
                    if ($deliveryLat) $order->delivery_latitude = $deliveryLat;
                    if ($deliveryLng) $order->delivery_longitude = $deliveryLng;
                    if ($transactionId) $order->transaction_id = $transactionId;
                    if ($paymentMethod) $order->payment_method = $paymentMethod;
                    
                    $order->save();

                    // Update or Add Order Items
                    foreach ($group['items'] as $itemData) {
                        $existingItem = \App\Models\OrderItem::where('order_id', $order->id)
                            ->where('product_id', $itemData['id'])
                            ->first();

                        if ($existingItem) {
                            $existingItem->quantity += $itemData['qty'];
                            $existingItem->total_price += $itemData['total_price'];
                            $existingItem->save();
                        } else {
                            \App\Models\OrderItem::create([
                                'order_id' => $order->id,
                                'product_id' => $itemData['id'],
                                'quantity' => $itemData['qty'],
                                'unit_price' => $itemData['price'],
                                'total_price' => $itemData['total_price'],
                            ]);
                        }
                    }
                } else {
                    // Create New Order
                    $order = Order::create([
                        'business_id' => $businessId,
                        'branch_id' => $branchId,
                        'user_id' => $effectiveUserId,
                        'order_number' => 'ORD-' . strtoupper(\Illuminate\Support\Str::random(12)),
                        'total_amount' => $group['total_amount'] + $deliveryFee,
                        'status' => 'pending',
                        'payment_status' => 'unpaid',
                        'payment_method' => $paymentMethod,
                        'customer_name' => $customerName,
                        'customer_phone' => $customerPhone,
                        'note' => $request->note,
                        'table_id' => $tableId,
                        'delivery_method' => $deliveryMethod,
                        'delivery_fee' => $deliveryFee,
                        'delivery_latitude' => $deliveryLat,
                        'delivery_longitude' => $deliveryLng,
                        'transaction_id' => $transactionId,
                    ]);

                    // Create Order Items
                    foreach ($group['items'] as $itemData) {
                        \App\Models\OrderItem::create([
                            'order_id' => $order->id,
                            'product_id' => $itemData['id'],
                            'quantity' => $itemData['qty'],
                            'unit_price' => $itemData['price'],
                            'total_price' => $itemData['total_price'],
                        ]);
                    }
                }

                $createdOrders[] = $order->order_number;

                // Dispatch Realtime WebSocket Event
                try {
                    event(new \App\Events\StorefrontOrderPlaced($order));
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Failed to broadcast StorefrontOrderPlaced event: " . $e->getMessage());
                }

                // Send Mshastra SMS Notification to Customer
                if (!empty($order->customer_phone)) {
                    $message = "Hello {$order->customer_name}, your order {$order->order_number} for TZS " . number_format($order->total_amount, 2) . " has been received successfully.";
                    \App\Services\MshastraSmsService::sendSms($order->customer_phone, $message);
                }

                // Send Mshastra SMS Notification to Branch / Business Owner
                $branchPhone = \App\Models\Branch::where('id', $branchId)->value('phone');
                if (!empty($branchPhone)) {
                    $ownerMessage = "New order {$order->order_number} received for TZS " . number_format($order->total_amount, 2) . " from {$order->customer_name}.";
                    \App\Services\MshastraSmsService::sendSms($branchPhone, $ownerMessage);
                }

                // Notify Business Owner and Branch Sellers via Email
                $usersToNotify = \App\Models\User::where('status', 'active')
                    ->whereNotNull('email')
                    ->where(function($query) use ($businessId, $branchId) {
                        $query->where(function($q) use ($businessId) {
                            $q->where('business_id', $businessId)
                              ->where('role', 'business_owner');
                        })->orWhere(function($q) use ($branchId) {
                            $q->where('branch_id', $branchId)
                              ->where('role', 'seller');
                        });
                    })->pluck('email')->toArray();

                if (!empty($usersToNotify)) {
                    try {
                        \Illuminate\Support\Facades\Mail::to($usersToNotify)->send(new \App\Mail\NewStorefrontOrder($order, $group['email_items']));
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error("Failed to send storefront order email for order {$orderNumber}: " . $e->getMessage());
                    }
                }
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Orders placed successfully.',
                'data' => [
                    'order_numbers' => $createdOrders,
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error("Order Placement Failed: " . $e->getMessage() . " on line " . $e->getLine() . " in " . $e->getFile());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to place order.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Request a service from the storefront.
     */
    public function requestService(Request $request): JsonResponse
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:50',
            'target_date' => 'nullable|date',
            'note' => 'nullable|string'
        ]);

        try {
            DB::beginTransaction();

            $service = \App\Models\Service::with('branch.business')->findOrFail($request->service_id);
            $businessId = $service->business_id;
            $branchId = $service->branch_id;

            // Find or create customer
            $customer = \App\Models\Customer::firstOrCreate(
                ['phone' => $request->customer_phone, 'business_id' => $businessId],
                ['name' => $request->customer_name]
            );

            $serviceRequest = \App\Models\ServiceRequest::create([
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'service_id' => $service->id,
                'customer_id' => $customer->id,
                'request_number' => 'SRV-' . strtoupper(\Illuminate\Support\Str::random(10)),
                'problem' => $request->note,
                'target_date' => $request->target_date,
                'requested_date' => now(),
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            // Notify Business Owner / Branch Sellers
            $usersToNotify = \App\Models\User::where('status', 'active')
                ->whereNotNull('email')
                ->where(function($query) use ($businessId, $branchId) {
                    $query->where(function($q) use ($businessId) {
                        $q->where('business_id', $businessId)
                          ->where('role', 'business_owner');
                    });
                    if ($branchId) {
                        $query->orWhere(function($q) use ($branchId) {
                            $q->where('branch_id', $branchId)
                              ->where('role', 'seller');
                        });
                    }
                })->pluck('email')->toArray();

            if (!empty($usersToNotify)) {
                // For now just log it, or send an email if a mailable exists
                \Illuminate\Support\Facades\Log::info("New Service Request {$serviceRequest->request_number} to notify: " . implode(',', $usersToNotify));
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Service requested successfully.',
                'data' => [
                    'request_number' => $serviceRequest->request_number,
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error("Service Request Failed: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to request service.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get the authenticated user's orders
     */
    public function myOrders(Request $request)
    {
        $userId = auth('sanctum')->id();

        $query = \App\Models\Order::with(['items.product', 'business:id,name', 'branch:id,name']);

        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($request->has('order_numbers')) {
            $numbers = is_array($request->order_numbers)
                ? $request->order_numbers
                : explode(',', $request->order_numbers);
            $query->whereIn('order_number', array_map('trim', $numbers));
        } elseif ($request->has('phone')) {
            $query->where('customer_phone', $request->phone);
        } else {
            return response()->json([
                'status' => 'success',
                'data' => []
            ]);
        }

        $orders = $query->latest()->get();

        return response()->json([
            'status' => 'success',
            'data' => $orders
        ]);
    }

    /**
     * Confirm receipt of an order by the customer
     */
    public function confirmOrderReceipt(Request $request, $id)
    {
        $userId = auth('sanctum')->id();

        if (!$userId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthenticated'
            ], 401);
        }

        $order = \App\Models\Order::where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found.'
            ], 404);
        }

        if ($order->status !== 'completed') {
            return response()->json([
                'status' => 'error',
                'message' => 'You can only confirm receipt for completed orders.'
            ], 400);
        }

        $order->update([
            'customer_confirmed_at' => now()
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Order receipt confirmed successfully.',
            'data' => $order
        ]);
    }
    /**
     * Store/toggle the like of a product for storefront customers and visitors
     */
    public function toggleProductLike(Request $request, $id): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user) {
                $identifier = $request->customer_phone ?? $request->device_id ?? $request->header('X-Device-Id') ?? $request->ip();
                $cleanPhone = preg_replace('/[^0-9]/', '', (string)$identifier);
                if (empty($cleanPhone)) {
                    $cleanPhone = 'guest_' . substr(md5((string)$identifier), 0, 12);
                }

                $user = \App\Models\User::firstOrCreate(
                    ['phone' => $cleanPhone],
                    [
                        'name' => $request->customer_name ?? 'Marketplace Customer',
                        'email' => $cleanPhone . '@storefront.local',
                        'password' => bcrypt('guestPass123!'),
                    ]
                );
            }

            $product = Product::findOrFail($id);

            $like = \App\Models\ProductLike::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->first();

            if ($like) {
                $like->delete();
                $isLiked = false;
                $message = 'Umeondoa bidhaa kwenye orodha unayoipenda.';
            } else {
                \App\Models\ProductLike::create([
                    'user_id' => $user->id,
                    'product_id' => $product->id
                ]);
                $isLiked = true;
                $message = 'Umeongeza bidhaa kwenye orodha unayoipenda.';
            }

            $likesCount = \App\Models\ProductLike::where('product_id', $product->id)->count();

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'is_liked' => $isLiked,
                'likes_count' => $likesCount,
                'new_trust_rating' => $product->trust_rating
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Imeshindwa kukamilisha zoezi hili',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send a contact message to the branch/business owner from storefront.
     */
    public function contactBranch(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'branch_id' => 'nullable|exists:branches,id',
            'business_id' => 'nullable|exists:businesses,id',
        ]);

        try {
            // Determine recipient email
            $recipientEmail = null;
            $branch = null;

            if ($request->branch_id) {
                $branch = Branch::with('business')->find($request->branch_id);
                if ($branch) {
                    $recipientEmail = $branch->email ?? $branch->business->email ?? null;
                }
            } elseif ($request->business_id) {
                $business = Business::find($request->business_id);
                if ($business) {
                    $recipientEmail = $business->email;
                }
            }

            if (!$recipientEmail) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Duka hili halijaweka barua pepe ya mawasiliano.',
                ], 400);
            }

            // Save to DB
            $storefrontMessage = \App\Models\StorefrontMessage::create([
                'business_id' => $request->business_id ?? ($branch ? $branch->business_id : null),
                'branch_id' => $request->branch_id,
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'subject' => $request->subject,
                'message' => $request->message,
                'is_read' => false,
            ]);

            // Send Email using Queue
            \Illuminate\Support\Facades\Mail::to($recipientEmail)
                ->send(new \App\Mail\StorefrontContactMessage($request->all(), $branch));

            return response()->json([
                'status' => 'success',
                'message' => 'Ujumbe umetumwa kikamilifu.'
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Contact Branch Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Imeshindwa kutuma ujumbe: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all upcoming events across all active branches/businesses.
     */
    public function allEvents()
    {
        $events = \App\Models\Event::with(['branch', 'business'])
            ->where('end_time', '>=', now())
            ->orderBy('start_time', 'asc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $events
        ]);
    }

    /**
     * Get upcoming events for a branch.
     */
    public function branchEvents(Branch $branch)
    {
        $events = \App\Models\Event::where('branch_id', $branch->id)
            ->where('end_time', '>=', now())
            ->orderBy('start_time', 'asc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $events
        ]);
    }

    /**
     * Book a reservation for an event from the storefront.
     */
    public function bookBranchEvent(Request $request, Branch $branch, \App\Models\Event $event)
    {
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:50',
            'guests_count' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            // Find or create customer
            $customer = \App\Models\Customer::firstOrCreate(
                [
                    'business_id' => $branch->business_id,
                    'phone' => $request->customer_phone
                ],
                [
                    'name' => $request->customer_name,
                    'status' => 'active'
                ]
            );

            // Create reservation (table_id is now nullable)
            $reservation = \App\Models\Reservation::create([
                'business_id' => $branch->business_id,
                'branch_id' => $branch->id,
                'event_id' => $event->id,
                'customer_id' => $customer->id,
                'guests_count' => $request->guests_count,
                'reserved_from' => $event->start_time,
                'reserved_until' => $event->end_time,
                'status' => 'pending', // Pending Admin Assignment
                'table_id' => null
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Reservation submitted successfully! Please wait for confirmation.',
                'data' => $reservation
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Event Booking Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process reservation: ' . $e->getMessage()
            ], 500);
        }
    }
}
