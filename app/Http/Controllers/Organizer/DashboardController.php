<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\OrderStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, OrderService $orderService): View
    {
        $orderService->expireAllPendingOrders();

        $organizer = $request->user();

        $totalEvents = Event::where('organizer_id', $organizer->id)->count();
        $publishedEvents = Event::where('organizer_id', $organizer->id)->published()->count();

        $grossTickets = (int) OrderItem::whereHas('ticketType.event', function ($query) use ($organizer) {
            $query->where('organizer_id', $organizer->id);
        })->whereHas('order', function ($query) {
            $query->whereIn('status', [OrderStatus::PAID, OrderStatus::REFUNDED]);
        })->sum('quantity');

        $cancelledTickets = (int) Ticket::where('tickets.status', TicketStatus::CANCELLED)
            ->whereHas('orderItem.order', function ($query) {
                $query->whereIn('status', [OrderStatus::PAID, OrderStatus::REFUNDED]);
            })
            ->whereHas('orderItem.ticketType.event', function ($query) use ($organizer) {
                $query->where('organizer_id', $organizer->id);
            })
            ->count();

        $totalTicketsSold = max(0, $grossTickets - $cancelledTickets);

        $reservedTicketsCount = (int) OrderItem::whereHas('ticketType.event', function ($query) use ($organizer) {
            $query->where('organizer_id', $organizer->id);
        })->whereHas('order', function ($query) {
            $query->where('status', OrderStatus::PENDING);
        })->sum('quantity');

        $totalRevenue = (int) Order::whereHas('orderItems.ticketType.event', fn ($query) => $query->where('organizer_id', $organizer->id))
            ->whereIn('status', [OrderStatus::PAID, OrderStatus::REFUNDED])
            ->selectRaw('COALESCE(SUM(total_amount - refunded_amount), 0) as net_revenue')
            ->value('net_revenue');

        $recentEvents = Event::where('organizer_id', $organizer->id)
            ->with(['category', 'venue', 'ticketTypes'])
            ->withCount('ticketTypes')
            ->latest()
            ->take(6)
            ->get();

        return view('organizer.dashboard', compact(
            'totalEvents',
            'publishedEvents',
            'totalTicketsSold',
            'reservedTicketsCount',
            'totalRevenue',
            'recentEvents'
        ));
    }
}
