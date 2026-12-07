@extends('layouts.app')

@section('content')
    <h2>Счета пользователя</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <table class="table">
        <thead>
            <tr>
                <th>Услуга</th>
                <th>Дата формирования</th>
                <th>Сумма</th>
                <th>Статус</th>
                <th>Действие</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoices as $invoice)
                <tr>
                    <td>{{ $invoice->service->description_services ?? '—' }}</td>
                    <td>{{ $invoice->date_formation }}</td>
                    <td>{{ $invoice->sum_payment }} ₽</td>
                    <td>
                        @if ($invoice->status_payment)
                            <span class="text-success">Оплачен</span>
                        @else
                            <span class="text-danger">Не оплачен</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('invoice.show', $invoice->id_invoice) }}">Открыть счёт</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
