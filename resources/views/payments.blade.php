@extends('layout')
@section('title', 'Payments (Razorpay)')
@section('body')
<div class="card"><form method="post" class="row">@csrf<input type="number" step="0.01" name="amount" placeholder="Amount ₹" required><input name="note" placeholder="Purpose" required><button>Create order</button></form></div>
@if (!$key)<div class="err">Razorpay test keys are not configured. Add RAZORPAY_KEY and RAZORPAY_SECRET to your local .env to enable demo payments.</div>@endif
<div class="card"><table><tr><th>Purpose</th><th>Amount</th><th>Status</th><th></th></tr>
@foreach ($payments as $p)<tr><td>{{ $p->note }}</td><td>₹{{ $p->amount }}</td><td>{{ $p->status }}</td><td>@if ($p->status !== 'paid')<button type="button" onclick="pay('{{ $p->order_id }}')">Pay</button>@endif</td></tr>@endforeach
</table></div>
<form id="verify" method="post" action="{{ route('payments.verify') }}">@csrf<input type="hidden" name="razorpay_order_id"><input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_signature"></form>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function pay(order) {
    if (!@json((bool) $key)) return;
    new Razorpay({ key: @json($key), order_id: order, name: 'HR Payroll', handler: res => {
        const f = document.getElementById('verify');
        for (const k in res) if (f.elements[k]) f.elements[k].value = res[k];
        f.submit();
    } }).open();
}
</script>
@endsection
