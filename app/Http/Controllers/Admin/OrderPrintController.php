<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Negocio;
use App\Services\OrderPrint;
use Illuminate\Http\Request;

/** Panel → Pedido → "Imprimir etiquetas" y "Hoja de envío" (solo administradores) */
class OrderPrintController extends Controller
{
    public function labels(Request $request, Order $order)
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }
        $size = array_key_exists($request->query('tamano'), OrderPrint::SHEETS) ? $request->query('tamano') : 'pequena';
        $sheet = OrderPrint::SHEETS[$size];
        $perSheet = $sheet['cols'] * $sheet['rows'];
        // "Empezar en la etiqueta N": para aprovechar una hoja ya usada
        $start = max(1, min($perSheet, (int) $request->query('desde', 1)));

        return view('print.labels', [
            'order' => $order,
            'labels' => OrderPrint::labels($order),
            'date' => OrderPrint::today(),
            'size' => $size,
            'sheet' => $sheet,
            'sheets' => OrderPrint::SHEETS,
            'start' => $start,
            'perSheet' => $perSheet,
        ]);
    }

    public function shipping(Order $order)
    {
        if ($redirect = $this->guard()) {
            return $redirect;
        }

        return view('print.shipping', [
            'order' => $order->loadMissing('items'),
            'packing' => OrderPrint::packingList($order),
            'negocio' => Negocio::publicos(),
            'date' => OrderPrint::today(),
        ]);
    }

    /** Solo el administrador (con la sesión del panel) */
    private function guard()
    {
        if (! auth()->check()) {
            return redirect('/admin/login');
        }
        abort_unless(auth()->user()->is_admin, 403);

        return null;
    }
}
