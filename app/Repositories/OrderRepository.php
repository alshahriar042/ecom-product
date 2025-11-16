<?php

namespace App\Repositories;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class OrderRepository
{
    public function findById(int $id): ?Order
    {
        return Order::with(['customer', 'items.product', 'items.productVariant'])->find($id);
    }

    public function findByOrderNumber(string $orderNumber): ?Order
    {
        return Order::with(['customer', 'items.product', 'items.productVariant'])
            ->where('order_number', $orderNumber)
            ->first();
    }

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Order::with(['customer', 'items']);

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function getCustomerOrders(int $customerId, int $perPage = 15): LengthAwarePaginator
    {
        return Order::with(['items.product', 'items.productVariant'])
            ->where('customer_id', $customerId)
            ->latest()
            ->paginate($perPage);
    }

    public function create(array $data): Order
    {
        return Order::create($data);
    }

    public function update(Order $order, array $data): bool
    {
        return $order->update($data);
    }

    public function updateStatus(Order $order, string $status): bool
    {
        $data = ['status' => $status];

        switch ($status) {
            case 'processing':
                $data['confirmed_at'] = now();
                break;
            case 'shipped':
                $data['shipped_at'] = now();
                break;
            case 'delivered':
                $data['delivered_at'] = now();
                break;
            case 'cancelled':
                $data['cancelled_at'] = now();
                break;
        }

        return $order->update($data);
    }
}
