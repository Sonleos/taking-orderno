<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchOrderRequest;
use App\Services\Orders\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(): View
    {
        return view('orders.track');
    }

    public function search(SearchOrderRequest $request): View|RedirectResponse
    {
        $order = $this->orders->findForTracking(
            (string) $request->validated('order_number'),
            (string) $request->validated('phone'),
        );

        if ($order === null) {
            return redirect()
                ->route('orders.track')
                ->withErrors(['order_number' => 'No encontramos un pedido con ese número y teléfono.'])
                ->withInput($request->only('order_number'));
        }

        $order->load('statusHistories');

        return view('orders.show', [
            'order' => $order,
            'payment' => $order->payments->sortByDesc('id')->first(),
        ]);
    }
}
