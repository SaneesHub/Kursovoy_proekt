<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServiceAdminController extends Controller
{
    public function create() {
        return view('admin.services.create');
    }

    public function edit($id) {
        $service = Service::findOrFail($id);
        return view('admin.services.edit', compact('service'));
    }

    public function store(Request $request)
    {
        $values = $request->validate([
            'description_services' => 'required|string|max:255',
            'type_services' => 'required|string',
            'tariff_price' => 'required|numeric'
        ]);

        Service::create($values);

        return redirect()->route('home')->with('success', 'Услуга успешно добавлена!');
    }

    public function update(Request $request, $id) {
        $service = Service::findOrFail($id);

        $values = $request->validate([
            'description_services' => 'required|string|max:255',
            'tariff_price' => 'required|numeric',
            'type_services' => 'required|string'
        ]);

        $service->update($values);
        return redirect()->route('home')->with('success', 'Услуга обновлена.');
    }

    public function destroy($id) {
        Service::destroy($id);
        return redirect()->route('home')->with('success', 'Услуга удалена.');
    }
}

