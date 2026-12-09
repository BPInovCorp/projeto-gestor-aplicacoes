<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SupplierOrder;
use App\Models\SupplierOrderItem;
use DomainException;
use Illuminate\Support\Facades\DB;

class SupplierOrderConversionService
{
    public function converter(Order $order): array
    {
        if ($order->status !== 'fechado') {
            throw new DomainException('Apenas encomendas de clientes no estado fechado podem ser convertidas para fornecedores.');
        }

        if ($order->supplierOrders()->exists()) {
            throw new DomainException('Esta encomenda de cliente já foi convertida para encomendas de fornecedores.');
        }

        $order->load(['items.article', 'items.vatRate']);

        $linhasComFornecedor = $order->items->filter(fn ($item) => !empty($item->supplier_id));

        if ($linhasComFornecedor->isEmpty()) {
            throw new DomainException('A encomenda não possui linhas com fornecedor associado.');
        }

        foreach ($linhasComFornecedor as $linha) {
            if ($linha->cost_price === null || (float) $linha->cost_price <= 0) {
                throw new DomainException('Existem artigos com fornecedor sem preço de custo definido.');
            }
        }

        return DB::transaction(function () use ($order, $linhasComFornecedor) {
            $agrupadas = $linhasComFornecedor->groupBy('supplier_id');
            $encomendasGeradas = [];

            foreach ($agrupadas as $supplierId => $linhas) {
                $supplierOrder = SupplierOrder::create([
                    'client_order_id' => $order->id,
                    'supplier_id' => $supplierId,
                    'order_date' => null,
                    'status' => 'rascunho',
                    'notes' => "Gerada a partir da Encomenda de Cliente #{$order->number}",
                ]);

                foreach ($linhas as $linha) {
                    $qty = (float) $linha->quantity;
                    $price = (float) $linha->cost_price;
                    $vatPercentage = (float) $linha->vat_percentage;

                    $subtotal = round($qty * $price, 2);
                    $vatAmount = round($subtotal * ($vatPercentage / 100), 2);
                    $total = round($subtotal + $vatAmount, 2);

                    SupplierOrderItem::create([
                        'supplier_order_id' => $supplierOrder->id,
                        'article_id' => $linha->article_id,
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'vat_rate_id' => $linha->vat_rate_id,
                        'vat_percentage' => $vatPercentage,
                        'subtotal' => $subtotal,
                        'total' => $total,
                    ]);
                }

                $supplierOrder->recalculateTotals();
                $encomendasGeradas[] = $supplierOrder;
            }

            return $encomendasGeradas;
        });
    }
}