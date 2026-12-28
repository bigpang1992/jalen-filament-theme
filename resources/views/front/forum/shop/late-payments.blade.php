@foreach (\App\Support\Shop\Payment\LatePayments::notesFor($order) as $lateNote)
    <p class="jf-mall-muted" role="status">{{ $lateNote }}</p>
@endforeach
