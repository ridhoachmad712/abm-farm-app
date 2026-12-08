<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /**
     * Menjalankan aksi bisnis; pelanggaran aturan dikembalikan sebagai pesan
     * kesalahan ke halaman sebelumnya, bukan error 500.
     *
     * @param  callable(): (RedirectResponse|null)  $action
     */
    protected function attempt(callable $action, string $successMessage): RedirectResponse
    {
        try {
            $response = $action();
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return ($response instanceof RedirectResponse ? $response : back())->with('success', $successMessage);
    }
}
