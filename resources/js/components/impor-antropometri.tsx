import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Tombol } from '@/components/dasar/tombol';

export function ImporAntropometri() {
    const form = useForm<{ berkas: File | null }>({ berkas: null });

    function kirim(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/data-anak/impor-antropometri', {
            forceFormData: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <form
            onSubmit={kirim}
            className="border-line flex flex-col gap-3 rounded-lg border bg-paper p-4"
        >
            <h2 className="text-judul-2">Impor antropometri</h2>
            <p className="text-kecil">
                Pilih CSV privat hasil persiapan data, maksimal 2 MB. Data yang
                sudah cocok tidak dibuat ulang.
            </p>
            <input
                type="file"
                accept=".csv,text/csv"
                required
                onChange={(event) =>
                    form.setData('berkas', event.target.files?.[0] ?? null)
                }
            />
            {form.errors.berkas && <p role="alert">{form.errors.berkas}</p>}
            <Tombol
                type="submit"
                disabled={form.processing || !form.data.berkas}
            >
                Impor CSV
            </Tombol>
        </form>
    );
}
