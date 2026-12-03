<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Proposal;
use DomainException;
use Illuminate\Support\Facades\DB;

class ProposalConversionService
{
    public function fechar(Proposal $proposal): Proposal
    {
        if ($proposal->status !== 'rascunho') {
            throw new DomainException('Apenas propostas em estado rascunho podem ser fechadas.');
        }

        $proposal->update([
            'status' => 'fechado',
            'proposal_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
        ]);

        return $proposal;
    }

    public function converterParaEncomenda(Proposal $proposal): Order
    {
        if ($proposal->status !== 'fechado') {
            throw new DomainException('Apenas propostas no estado fechado podem ser convertidas em encomenda.');
        }

        if (Order::query()->where('proposal_id', $proposal->id)->exists()) {
            throw new DomainException('Esta proposta já foi convertida numa encomenda.');
        }

        return DB::transaction(function () use ($proposal) {
            $proposal->load('items');

            $order = Order::create([
                'proposal_id' => $proposal->id,
                'client_id' => $proposal->client_id,
                'status' => 'rascunho',
                'valid_until' => $proposal->valid_until,
                'notes' => $proposal->notes,
                'total_cost' => $proposal->total_cost,
                'total_net' => $proposal->total_net,
                'total_vat' => $proposal->total_vat,
                'total_amount' => $proposal->total_amount,
            ]);

            foreach ($proposal->items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'article_id' => $item->article_id,
                    'supplier_id' => $item->supplier_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'cost_price' => $item->cost_price,
                    'vat_rate_id' => $item->vat_rate_id,
                    'vat_percentage' => $item->vat_percentage,
                    'subtotal' => $item->subtotal,
                    'total' => $item->total,
                ]);
            }

            $order->recalculateTotals();

            return $order;
        });
    }
}