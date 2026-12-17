<?php

namespace App\Http\Controllers;

use App\Data\PaymentDateRange;
use App\Models\Client;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ClientController extends Controller
{
    public function index(?string $from_date = null, ?string $to_date = null): View
    {
        $query = Client::query();

        if ($from_date !== null || $to_date !== null) {
            $validator = Validator::make(
                ['from_date' => $from_date, 'to_date' => $to_date],
                PaymentDateRange::rules(),
            );
            abort_if($validator->fails(), 404);

            $range = PaymentDateRange::fromValidated($validator->validated());
            $query->with(['last_payment' => fn ($payment) => $payment->whereBetween('created_at', [$range->from, $range->to])]);
        } else {
            $query->with('last_payment');
        }

        return view('clients', [
            'clients' => $query->get(),
            'from_date' => $from_date,
            'to_date' => $to_date,
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $data = $request->validate(PaymentDateRange::rules());

        return redirect()->to($data['from_date'].'/'.$data['to_date']);
    }
}
