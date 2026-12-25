@php
    $refunds = $order->refunds()->with($manageRefunds ? ['ticket', 'processor'] : ['ticket'])->latest('id')->get();
@endphp
@if ($refunds->isNotEmpty() || (!$manageRefunds && $order->total_amount > 0))
    <section class="card shadow-sm mb-4 no-print">
        <div class="card-body">
            <h5 class="fw-bold">Hỗ trợ hoàn tiền</h5>
            @if ($manageRefunds)
                <p>Đối chiếu mã vé rồi xác nhận từng khoản sau khi hoàn thủ công. Đây là giao dịch giả lập, hệ thống không chuyển tiền thật.</p>
            @else
                <p>Gửi mã đơn, mã vé và lý do đến
                    <a href="mailto:{{ config('mail.support_address') }}?subject={{ rawurlencode('Hỗ trợ hoàn tiền '.$order->order_code) }}">{{ config('mail.support_address') }}</a>.
                    Admin sẽ kiểm tra và xử lý thủ công. Đây là giao dịch giả lập.</p>
            @endif
            @foreach ($refunds as $refund)
                <div class="border-top py-3">
                    <strong>{{ $refund->ticket->ticket_code }} · {{ number_format($refund->amount, 0, ',', '.') }} đ</strong>
                    <span class="badge {{ $refund->status === 'pending' ? 'text-bg-warning' : ($refund->status === 'completed' ? 'text-bg-success' : 'text-bg-secondary') }}">{{ $refund->statusLabel() }}</span>
                    <div class="small text-muted">{{ $refund->created_at->format('d/m/Y H:i') }} · {{ $refund->reason }}</div>
                    @if ($refund->processed_at)
                        <div>Đã xử lý lúc {{ $refund->processed_at->format('d/m/Y H:i') }}
                            @if ($manageRefunds) · {{ $refund->processor?->name }} @endif
                            {{ $refund->decision_note }}</div>
                    @elseif ($manageRefunds)
                        <form method="POST" action="{{ route('admin.refunds.process', $refund) }}" class="mt-2 d-flex gap-2 flex-wrap"
                              onsubmit="return confirm(event.submitter.value === 'completed' ? 'Xác nhận đã hoàn thủ công {{ number_format($refund->amount, 0, ',', '.') }} đ (giả lập)?' : 'Từ chối hoàn tiền? Vé vẫn bị hủy.')">
                            @csrf
                            <input class="form-control" name="note" maxlength="500" aria-label="Ghi chú xử lý" placeholder="Ghi chú cho khách (bắt buộc nếu từ chối)">
                            <button name="decision" value="completed" class="btn btn-success btn-sm">Xác nhận đã hoàn</button>
                            <button name="decision" value="rejected" class="btn btn-outline-danger btn-sm">Từ chối hoàn tiền</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
