<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use RuntimeException;
use Throwable;

class ImporAntropometriController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isKetua(), 403);

        $request->validate([
            'berkas' => ['required', 'file', 'extensions:csv', 'max:2048'],
        ]);

        $path = $request->file('berkas')->getPathname();

        try {
            $status = Artisan::call('anak:impor-antropometri', ['berkas' => $path]);
            if ($status !== 0) {
                return back()->withErrors(['berkas' => 'Impor gagal. Periksa berkas CSV.']);
            }
        } catch (RuntimeException $e) {
            $message = preg_match('/^(Data tidak valid|Jumlah kolom tidak sesuai) pada baris [0-9]+\.$/', $e->getMessage())
                ? $e->getMessage() : 'Impor gagal. Periksa berkas CSV.';

            return back()->withErrors(['berkas' => $message]);
        } catch (Throwable $e) {
            return back()->withErrors(['berkas' => 'Impor gagal. Tidak ada perubahan yang disimpan.']);
        }

        Inertia::flash('toast', ['pesan' => 'Impor antropometri selesai.']);

        return back();
    }
}
