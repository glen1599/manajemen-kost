<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Pencatatan pengeluaran kost beserta foto nota (disimpan di disk privat).
 */
class ExpenseService
{
    public const RECEIPT_DISK = 'local';

    /**
     * @param  array{category: string, amount: int, spent_on: string, description: string}  $data
     */
    public function create(array $data, User $creator, ?UploadedFile $receipt = null): Expense
    {
        $expense = new Expense($data);
        $expense->creator()->associate($creator);
        $expense->save();

        if ($receipt) {
            $this->replaceReceipt($expense, $receipt);
        }

        return $expense;
    }

    /**
     * @param  array{category: string, amount: int, spent_on: string, description: string}  $data
     */
    public function update(Expense $expense, array $data, ?UploadedFile $receipt = null): Expense
    {
        $expense->update($data);

        if ($receipt) {
            $this->replaceReceipt($expense, $receipt);
        }

        return $expense;
    }

    public function delete(Expense $expense): void
    {
        if ($expense->receipt_path) {
            Storage::disk(self::RECEIPT_DISK)->delete($expense->receipt_path);
        }

        $expense->delete();
    }

    private function replaceReceipt(Expense $expense, UploadedFile $file): void
    {
        $old = $expense->receipt_path;

        $expense->forceFill(['receipt_path' => $file->store('nota', self::RECEIPT_DISK)])->save();

        if ($old) {
            Storage::disk(self::RECEIPT_DISK)->delete($old);
        }
    }
}
