{{-- $model: SientaRequest atau SientaProcurement --}}
<span class="badge rounded-pill bg-{{ $model->statusColor() }} {{ $model->statusColor() === 'warning' ? 'text-dark' : '' }}">{{ $model->statusLabel() }}</span>
