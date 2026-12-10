<?php

namespace App\Http\Controllers;

use App\Enums\DepositMethod;
use App\Exceptions\FolioException;
use App\Models\CashDeposit;
use App\Models\CashExpense;
use App\Models\Shift;
use App\Services\ShiftService;
use App\Services\VoidService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Pengeluaran dan setoran kas. Tidak ada hapus: koreksi lewat void. */
class CashController extends Controller
{
    public function storeExpense(Request $request, Shift $shift, ShiftService $shifts): RedirectResponse
    {
        Gate::authorize('operate', $shift);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:2000000000'],
            'description' => ['required', 'string', 'max:255'],
        ], [], ['amount' => 'nominal', 'description' => 'keterangan']);

        return $this->attempt(
            fn () => $shifts->addExpense($shift, $request->user(), (int) $data['amount'], $data['description']),
            'Pengeluaran dicatat.',
        );
    }

    public function storeDeposit(Request $request, Shift $shift, ShiftService $shifts): RedirectResponse
    {
        Gate::authorize('operate', $shift);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:2000000000'],
            'method' => ['required', Rule::enum(DepositMethod::class)],
            'recipient' => ['required', 'string', 'max:100'],
        ], [], ['amount' => 'nominal', 'method' => 'cara setor', 'recipient' => 'penerima']);

        return $this->attempt(
            fn () => $shifts->addDeposit($shift, $request->user(), (int) $data['amount'], DepositMethod::from($data['method']), $data['recipient']),
            'Setoran dicatat, menunggu konfirmasi owner.',
        );
    }

    public function confirmDeposit(Request $request, CashDeposit $cashDeposit, ShiftService $shifts): RedirectResponse
    {
        Gate::authorize('approve', $cashDeposit->shift);

        return $this->attempt(fn () => $shifts->confirmDeposit($cashDeposit, $request->user()), 'Setoran diterima.');
    }

    public function voidExpense(Request $request, CashExpense $cashExpense, VoidService $voids): RedirectResponse
    {
        return $this->void($request, $cashExpense, $voids);
    }

    public function voidDeposit(Request $request, CashDeposit $cashDeposit, VoidService $voids): RedirectResponse
    {
        return $this->void($request, $cashDeposit, $voids);
    }

    public function approveExpenseVoid(Request $request, CashExpense $cashExpense, VoidService $voids): RedirectResponse
    {
        Gate::authorize('approve', $cashExpense->shift);

        return $this->attempt(fn () => $voids->approve($cashExpense, $request->user()), 'Void disetujui.');
    }

    public function approveDepositVoid(Request $request, CashDeposit $cashDeposit, VoidService $voids): RedirectResponse
    {
        Gate::authorize('approve', $cashDeposit->shift);

        return $this->attempt(fn () => $voids->approve($cashDeposit, $request->user()), 'Void disetujui.');
    }

    public function rejectExpenseVoid(Request $request, CashExpense $cashExpense, VoidService $voids): RedirectResponse
    {
        Gate::authorize('approve', $cashExpense->shift);

        return $this->attempt(fn () => $voids->reject($cashExpense, $request->user()), 'Pengajuan void ditolak.');
    }

    public function rejectDepositVoid(Request $request, CashDeposit $cashDeposit, VoidService $voids): RedirectResponse
    {
        Gate::authorize('approve', $cashDeposit->shift);

        return $this->attempt(fn () => $voids->reject($cashDeposit, $request->user()), 'Pengajuan void ditolak.');
    }

    /** Owner: void langsung. Resepsionis: mengajukan void. */
    private function void(Request $request, CashExpense|CashDeposit $entry, VoidService $voids): RedirectResponse
    {
        Gate::authorize('operate', $entry->shift);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']], [], ['reason' => 'alasan']);

        $isOwner = $request->user()->isOwner();

        return $this->attempt(
            fn () => $isOwner
                ? $voids->void($entry, $request->user(), $data['reason'])
                : $voids->request($entry, $request->user(), $data['reason']),
            $isOwner ? 'Baris di-void.' : 'Pengajuan void dikirim ke owner.',
        );
    }

    private function attempt(Closure $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (FolioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $success);
    }
}
