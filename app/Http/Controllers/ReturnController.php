<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReturnController extends Controller
{
    /**
     * Create return request
     * POST /api/orders/{orderId}/return
     */
    public function store(Request $request, $orderId)
    {
        $user = Auth::user();
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->firstOrFail();

        $returnContext = $order->returnContext();

        if (!($returnContext['can_return'] ?? false)) {
            return response()->json([
                'message' => $returnContext['message'] ?? 'This order is not eligible for return.',
                'return_context' => $returnContext,
            ], 400);
        }

        $validated = $request->validate([
            'resolution_preference' => 'required|string|in:refund,replacement',
            'reason' => 'required|string|in:defective,damaged,not_as_described,wrong_item,changed_mind,other',
            'description' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $requestedProductIds = collect($validated['items'])->pluck('product_id');
        if ($requestedProductIds->duplicatesStrict()->isNotEmpty()) {
            return response()->json([
                'message' => 'Each product can only appear once in a return request.',
            ], 422);
        }

        $orderItems = collect($order->enrichedItems()->values());
        $normalizedItems = [];

        foreach ($validated['items'] as $item) {
            $productId = (int) $item['product_id'];
            $requestedQuantity = (int) $item['quantity'];
            $orderItem = $orderItems->first(function ($candidate) use ($productId) {
                return (int) data_get($candidate, 'product_id') === $productId;
            });

            if (!$orderItem) {
                return response()->json([
                    'message' => 'One or more items do not belong to this order.',
                ], 422);
            }

            $maxQuantity = (int) data_get($orderItem, 'quantity', 0);

            if ($requestedQuantity > $maxQuantity) {
                return response()->json([
                    'message' => 'Return quantity cannot exceed the purchased quantity for a product.',
                ], 422);
            }

            $normalizedItems[] = [
                'product_id' => $productId,
                'name' => data_get($orderItem, 'name') ?? data_get($orderItem, 'product.name') ?? 'Product',
                'quantity' => $requestedQuantity,
                'max_returnable' => $maxQuantity,
                'price' => (float) data_get($orderItem, 'price', 0),
                'image' => data_get($orderItem, 'product.image'),
            ];
        }

        $return = ReturnRequest::create([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'resolution_preference' => $validated['resolution_preference'],
            'reason' => $validated['reason'],
            'description' => $validated['description'] ?? null,
            'items' => $normalizedItems,
            'status' => 'pending',
        ]);

        $return->load(['refund', 'order', 'user']);

        return response()->json([
            'message' => 'Return request created successfully',
            'return' => $this->formatReturn($return),
        ], 201);
    }

    /**
     * Get return status
     * GET /api/returns/{returnId}
     */
    public function show($returnId)
    {
        $user = Auth::user();
        $query = ReturnRequest::with(['order', 'refund', 'user']);

        if (strtolower((string) $user->role) !== 'admin') {
            $query->where('user_id', $user->id);
        }

        $return = $query->findOrFail($returnId);

        return response()->json([
            'return' => $this->formatReturn($return),
            'refund' => $this->formatRefund($return->refund),
        ]);
    }

    /**
     * List user's returns
     * GET /api/returns
     */
    public function index()
    {
        $user = Auth::user();
        $isAdmin = strtolower((string) $user->role) === 'admin';

        $returns = ReturnRequest::query()
            ->with(['order', 'refund', 'user'])
            ->when(!$isAdmin, function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->latest()
            ->paginate(20);

        $returns->getCollection()->transform(function (ReturnRequest $return) {
            return $this->formatReturn($return);
        });

        return response()->json($returns);
    }

    /**
     * Get refund status for an order
     * GET /api/orders/{orderId}/refund-status
     */
    public function refundStatus($orderId)
    {
        $user = Auth::user();
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->firstOrFail();

        $returns = $order->returns()->with(['refund', 'order', 'user'])->latest('requested_at')->get();

        $hasPendingRefundWorkflow = $returns->contains(function (ReturnRequest $return) {
            $status = strtolower((string) ($return->status ?? ''));
            $resolutionPreference = strtolower((string) ($return->resolution_preference ?: 'refund'));

            if ($resolutionPreference !== 'refund') {
                return false;
            }

            // Refund can be in progress only while a refund-type return is still active
            // or a refund record is pending.
            if (in_array($status, ['pending', 'approved', 'shipped_back', 'received_back'], true)) {
                return true;
            }

            return strtolower((string) ($return->refund->status ?? '')) === 'pending';
        });

        $totalRefunded = Refund::where('order_id', $order->id)
            ->where('status', 'completed')
            ->sum('amount');

        return response()->json([
            'order_id' => $order->id,
            'order_total' => $order->total_amount,
            'return_context' => $order->returnContext(),
            'total_refunded' => $totalRefunded,
            'pending_refunds' => $hasPendingRefundWorkflow,
            'returns' => $returns->map(fn (ReturnRequest $return) => $this->formatReturn($return)),
            'refunds' => $returns->map(fn (ReturnRequest $return) => $this->formatRefund($return->refund))->filter()->values(),
        ]);
    }

    /**
     * Admin: Approve return request
     * PUT /admin/returns/{id}/approve
     */
    public function approveReturn($id)
    {
        $return = ReturnRequest::with(['order', 'refund', 'user'])->findOrFail($id);
        $return->approve();

        return response()->json([
            'message' => 'Return request approved',
            'return' => $this->formatReturn($return->fresh(['order', 'refund', 'user'])),
        ]);
    }

    /**
     * Admin: Reject return request
     * PUT /admin/returns/{id}/reject
     */
    public function rejectReturn(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $return = ReturnRequest::with(['order', 'refund', 'user'])->findOrFail($id);
        $return->reject($validated['reason']);

        return response()->json([
            'message' => 'Return request rejected',
            'return' => $this->formatReturn($return->fresh(['order', 'refund', 'user'])),
        ]);
    }

    /**
     * Admin: Mark return as shipped back
     * PUT /admin/returns/{id}/shipped-back
     */
    public function markShippedBack(Request $request, $id)
    {
        $validated = $request->validate([
            'tracking_number' => 'required|string|max:50',
            'courier' => 'required|string|max:50',
        ]);

        $return = ReturnRequest::with(['order', 'refund', 'user'])->findOrFail($id);
        $return->markShippedBack($validated['tracking_number'], $validated['courier']);

        return response()->json([
            'message' => 'Return marked as shipped back',
            'return' => $this->formatReturn($return->fresh(['order', 'refund', 'user'])),
        ]);
    }

    /**
     * Admin: Mark return as received
     * PUT /admin/returns/{id}/received
     */
    public function markReceivedBack($id)
    {
        $return = ReturnRequest::with(['order', 'refund', 'user'])->findOrFail($id);
        $return->markReceivedBack();

        return response()->json([
            'message' => 'Return marked as received',
            'return' => $this->formatReturn($return->fresh(['order', 'refund', 'user'])),
        ]);
    }

    /**
     * Admin: Complete return & initiate refund
     * PUT /admin/returns/{id}/complete
     */
    public function completeReturn(Request $request, $id)
    {
        $return = ReturnRequest::with(['order', 'refund', 'user'])->findOrFail($id);
        $isReplacement = strtolower((string) ($return->resolution_preference ?? 'refund')) === 'replacement';

        $validated = $request->validate([
            'refund_amount' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:500',
        ]);

        if (!$isReplacement && (!array_key_exists('refund_amount', $validated) || $validated['refund_amount'] === null)) {
            return response()->json([
                'message' => 'Refund amount is required for refund requests.',
            ], 422);
        }

        $return->complete();

        $refund = null;

        if (!$isReplacement) {
            // Create refund only for refund requests.
            $refund = Refund::create([
                'return_id' => $return->id,
                'order_id' => $return->order_id,
                'user_id' => $return->user_id,
                'amount' => $validated['refund_amount'],
                'product_amount' => $validated['refund_amount'],
                'reason' => $validated['reason'] ?? null,
                'status' => 'pending',
            ]);

            // TODO: Process refund with payment gateway
            // For now, mark as completed
            $refund->markCompleted();

            // Reverse coupon only when money is refunded.
            if ($return->order->coupon_id) {
                $redemption = $return->order->couponRedemption;
                if ($redemption) {
                    $redemption->reverse('Order returned');
                }
            }
        }

        return response()->json([
            'message' => $isReplacement
                ? 'Replacement request completed. No refund initiated.'
                : 'Return completed and refund initiated',
            'return' => $this->formatReturn($return->fresh(['order', 'refund', 'user'])),
            'refund' => $this->formatRefund($refund),
        ]);
    }

    private function formatReturn(ReturnRequest $return): array
    {
        $return->loadMissing(['order', 'refund', 'user']);

        $order = $return->order;

        return [
            'id' => $return->id,
            'order_id' => $return->order_id,
            'user_id' => $return->user_id,
            'status' => $return->status,
            'resolution_preference' => $return->resolution_preference ?: ($return->reason === 'replacement' ? 'replacement' : 'refund'),
            'reason' => $return->reason,
            'description' => $return->description,
            'items' => $this->formatReturnItems($return),
            'rejection_reason' => $return->rejection_reason,
            'return_tracking_number' => $return->return_tracking_number,
            'return_courier' => $return->return_courier,
            'requested_at' => $return->requested_at ?? $return->created_at,
            'approved_at' => $return->approved_at,
            'rejected_at' => $return->rejected_at,
            'shipped_back_at' => $return->shipped_back_at,
            'received_back_at' => $return->received_back_at,
            'completed_at' => $return->completed_at,
            'timeline' => $this->returnTimeline($return),
            'order' => $order ? [
                'id' => $order->id,
                'customer_name' => $order->customer_name,
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'total_amount' => $order->total_amount,
                'estimated_delivery' => $order->estimated_delivery,
                'tracking_number' => $order->tracking_number,
                'courier_name' => $order->courier_name,
                'shipping_address' => $order->shipping_address,
                'created_at' => $order->created_at,
                'delivered_at' => $order->delivered_at,
                'return_context' => $order->returnContext(),
                'items' => $order->enrichedItems()->values(),
            ] : null,
            'user' => $return->user ? [
                'id' => $return->user->id,
                'name' => $return->user->name,
                'email' => $return->user->email,
            ] : null,
            'refund' => $this->formatRefund($return->refund),
        ];
    }

    private function formatReturnItems(ReturnRequest $return): array
    {
        $order = $return->order;
        $requestedItems = collect($return->items ?? []);
        $orderItems = $order ? collect($order->enrichedItems()->values()) : collect();

        return $requestedItems->map(function ($item) use ($orderItems) {
            $productId = (int) data_get($item, 'product_id', 0);
            $orderItem = $orderItems->first(function ($candidate) use ($productId) {
                return (int) data_get($candidate, 'product_id') === $productId;
            });

            return [
                'product_id' => $productId,
                'name' => data_get($item, 'name') ?: data_get($orderItem, 'name') ?: data_get($orderItem, 'product.name') ?: 'Product',
                'quantity' => (int) data_get($item, 'quantity', 0),
                'max_returnable' => (int) data_get($item, 'max_returnable', data_get($orderItem, 'quantity', data_get($item, 'quantity', 0))),
                'price' => (float) data_get($item, 'price', data_get($orderItem, 'price', 0)),
                'image' => data_get($item, 'image') ?: data_get($orderItem, 'product.image'),
            ];
        })->values()->all();
    }

    private function formatRefund(?Refund $refund): ?array
    {
        if (!$refund) {
            return null;
        }

        return [
            'id' => $refund->id,
            'return_id' => $refund->return_id,
            'order_id' => $refund->order_id,
            'user_id' => $refund->user_id,
            'amount' => $refund->amount,
            'product_amount' => $refund->product_amount,
            'shipping_refund' => $refund->shipping_refund,
            'tax_refund' => $refund->tax_refund,
            'status' => $refund->status,
            'gateway_reference' => $refund->gateway_reference,
            'reason' => $refund->reason,
            'payment_method' => $refund->payment_method,
            'initiated_at' => $refund->initiated_at,
            'completed_at' => $refund->completed_at,
        ];
    }

    private function returnTimeline(ReturnRequest $return): array
    {
        $status = strtolower((string) $return->status);

        return [
            [
                'key' => 'pending',
                'label' => 'Request received',
                'completed' => true,
                'at' => $return->requested_at ?? $return->created_at,
            ],
            [
                'key' => 'approved',
                'label' => 'Return approved',
                'completed' => in_array($status, ['approved', 'shipped_back', 'completed'], true),
                'at' => $return->approved_at,
            ],
            [
                'key' => 'shipped_back',
                'label' => 'Item shipped back',
                'completed' => in_array($status, ['shipped_back', 'completed'], true),
                'at' => $return->shipped_back_at,
            ],
            [
                'key' => 'received_back',
                'label' => 'Item received',
                'completed' => in_array($status, ['completed'], true) || !empty($return->received_back_at),
                'at' => $return->received_back_at,
            ],
            [
                'key' => 'completed',
                'label' => 'Refund completed',
                'completed' => $status === 'completed',
                'at' => $return->completed_at,
            ],
        ];
    }
}
