<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\ServiceActivation;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{
    /**
     * Показать счёт по подключённой услуге.
     */
    public function show($id)
    {
        $invoice = Invoice::with('service')
            ->where('id_invoice', $id)
            ->where('id_user', Auth::user()->id_user)
            ->firstOrFail();

        return view('invoices.show', compact('invoice'));
    }



    /**
     * Отключить услугу.
     */
    public function disconnect($id)
    {
        $activation = ServiceActivation::findOrFail($id);

        if ($activation->id_user !== Auth::user()->id_user) {
            abort(403);
        }

        $activation->update(['date_disconnection' => now()]);

        return redirect()->route('dashboard')->with('success', 'Услуга отключена');
    }
}
