<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelTicketRequest;
use App\Http\Requests\Admin\RefundOrderRequest;
use App\Models\Order;
use App\Models\Refund;
use App\Models\Ticket;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    public function index(Request $request, OrderService $orderService): View
    {
        $orderService->expireAllPendingOrders();

        $query = Order::with(['user', 'orderItems.ticketType.event.venue'])->latest();

        $query->withCount(['refunds as pending_refunds_count' => fn ($q) => $q->where('status', 'pending')]);
        if ($request->input('status') === 'awaiting_refund') {
            $query->whereHas('refunds', fn ($q) => $q->where('status', 'pending'));
        } elseif ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $keyword = addcslashes(trim((string) $request->q), '%_\\');
            $query->where(function ($q) use ($keyword) {
                $q->where('order_code', 'like', "%{$keyword}%")
                    ->orWhere('customer_name', 'like', "%{$keyword}%")
                    ->orWhere('customer_email', 'like', "%{$keyword}%")
                    ->orWhere('customer_phone', 'like', "%{$keyword}%");
            });
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order, OrderService $orderService): View
    {
        $orderService->checkAndExpire($order);

        $order->load([
            'user',
            'orderItems.ticketType.event.venue',
            'tickets.orderItem.ticketType.event',
            'tickets.checkedInBy',
            'tickets.cancelledBy',
        ]);

        return view('admin.orders.show', compact('order'));
    }

    public function cancel(Order $order, OrderService $orderService): RedirectResponse
    {
        $this->authorize('cancel', $order);

        try {
            $orderService->cancelOrder($order);

            return redirect()->route('admin.orders.show', $order->order_code)
                ->with('success', "Đã hủy đơn hàng chờ thanh toán '{$order->order_code}' và hoàn trả số lượng vé đang giữ chỗ.");
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function refund(RefundOrderRequest $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $this->authorize('refund', $order);

        try {
            $result = $orderService->refundOrder($order, $request->user(), $request->validated('refund_reason'));
            $formattedAmount = number_format($result['refund_amount'], 0, ',', '.');

            $message = "Đã hủy {$result['cancelled_tickets']} vé chưa sử dụng. Số tiền chờ hoàn: {$formattedAmount} đ.";

            return redirect()->route('admin.orders.show', $order->order_code)
                ->with('success', $message);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cancelTicket(CancelTicketRequest $request, Ticket $ticket, OrderService $orderService): RedirectResponse
    {
        $this->authorize('cancel', $ticket);

        try {
            $result = $orderService->cancelTicket($ticket, $request->user(), $request->validated('cancel_reason'));
            $orderCode = $result['order']->order_code;
            $refundNote = $result['refund_amount'] > 0
                ? ' và tạo khoản chờ hoàn '.number_format($result['refund_amount'], 0, ',', '.').' đ'
                : '';

            return redirect()->route('admin.orders.show', $orderCode)
                ->with('success', "Đã hủy vé '{$ticket->ticket_code}', vô hiệu hóa mã QR{$refundNote}.");
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function processRefund(Request $request, Refund $refund, OrderService $orderService): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:completed,rejected'],
            'note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:500'],
        ]);
        try {
            $orderService->processRefund($refund, $request->user(), $data['decision'], $data['note'] ?? null);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        $refund->refresh();
        $order = Order::findOrFail($refund->order_id);
        $amount = number_format($refund->amount, 0, ',', '.');
        $text = "Đơn {$order->order_code}, vé {$refund->ticket->ticket_code}: {$refund->statusLabel()} ({$amount} đ)."
            ."\n{$refund->decision_note}\nĐây là giao dịch giả lập. Liên hệ ".config('mail.support_address').' nếu cần hỗ trợ.';
        try {
            Mail::raw($text, function (Message $message) use ($order): void {
                $message->to($order->customer_email)->subject('Kết quả xử lý hoàn tiền #'.$order->order_code);
            });
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Đã lưu kết quả nhưng không gửi được email. Vui lòng liên hệ khách hàng.');
        }

        return back()->with('success', $data['decision'] === 'completed' ? 'Đã xác nhận hoàn tiền thủ công (giả lập).' : 'Đã từ chối khoản hoàn. Vé vẫn bị hủy.');
    }
}
