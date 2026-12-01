<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuyCreditRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CreditsController extends Controller
{
    private const PURCHASE_AMOUNTS = [1, 5, 10, 50, 100];

    public function index(Request $request): Response
    {
        return Inertia::render('credits/CreditsHome', [
            'balance' => User::query()
                ->findOrFail($request->user()->id)
                ->credits_balance,
            'purchaseAmounts' => self::PURCHASE_AMOUNTS,
        ]);
    }

    public function purchase(BuyCreditRequest $request): JsonResponse
    {
        $purchaseAmount = (float) $request->amount;

        $balance = DB::transaction(function () use ($request, $purchaseAmount): float {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($request->user()->id);

            $user->credits_balance = round(
                $user->credits_balance + $purchaseAmount,
                8,
            );
            $user->saveOrFail();

            return $user->credits_balance;
        });

        return response()->json([
            'balance' => $balance,
            'added_credits' => $purchaseAmount,
        ]);
    }
}
