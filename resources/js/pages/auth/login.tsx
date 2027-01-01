import { Head, useForm } from '@inertiajs/react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { IsianTeks } from '@/components/dasar/isian-teks';
import { Tombol } from '@/components/dasar/tombol';
import { TombolPasangAplikasi } from '@/components/dasar/tombol-pasang-aplikasi';
import { store } from '@/routes/login';

type GalatIsian = { username?: string; password?: string };

/**
 * S01 Masuk (FR-01, DESIGN 6.1 Tabel 22): nama pengguna dan kata sandi,
 * tanpa daftar akun, tanpa login Google, tanpa lupa sandi via email.
 * Pesan gagal dari server bersifat umum dan tampil di bawah tombol.
 */
export default function Masuk() {
    const form = useForm({ username: '', password: '' });
    const [galatIsian, setGalatIsian] = useState<GalatIsian>({});
    const refUsername = useRef<HTMLInputElement>(null);
    const refPassword = useRef<HTMLInputElement>(null);

    const pesanUmum = form.errors.username ?? form.errors.password;

    function kirim(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const galat: GalatIsian = {
            username: form.data.username.trim()
                ? undefined
                : 'Isi nama pengguna.',
            password: form.data.password ? undefined : 'Isi kata sandi.',
        };
        setGalatIsian(galat);

        if (galat.username) {
            refUsername.current?.focus();

            return;
        }

        if (galat.password) {
            refPassword.current?.focus();

            return;
        }

        form.post(store.url(), {
            onError: () => form.reset('password'),
        });
    }

    return (
        <>
            <Head title="Masuk" />
            <main className="latar-masuk grid min-h-dvh place-items-center px-4 py-5 tablet:py-6">
                <div className="kartu-masuk flex w-full max-w-[27rem] flex-col rounded-lg border p-4 tablet:p-5">
                    <div className="ilustrasi-masuk mb-5 grid h-40 place-items-center overflow-hidden rounded-md tablet:h-44">
                        {/* Pinterest, pin 390265123982933746. */}
                        <img
                            src="/images/login-bayi.jpg"
                            alt=""
                            width={736}
                            height={785}
                            fetchPriority="high"
                            decoding="async"
                            className="h-full max-h-36 w-auto object-contain mix-blend-multiply select-none tablet:max-h-40"
                        />
                    </div>
                    <header className="flex items-center gap-4">
                        <img
                            src="/images/logo-posyandu-tersayang.svg"
                            alt=""
                            aria-hidden="true"
                            width={80}
                            height={80}
                            decoding="async"
                            className="size-16 shrink-0"
                        />
                        <div className="min-w-0">
                            <p
                                aria-hidden="true"
                                className="text-label-seksi tracking-[0.18em] text-brand-700 uppercase"
                            >
                                Posyandu
                            </p>
                            <h1 className="judul-masuk text-brand-900">
                                <span className="sr-only">Posyandu </span>
                                Tersayang
                            </h1>
                            <p className="mt-1 text-kecil text-brand-800">
                                Khusus kader posyandu
                            </p>
                        </div>
                    </header>

                    <form
                        noValidate
                        onSubmit={kirim}
                        className="mt-5 mb-5 flex flex-col gap-4"
                    >
                        <IsianTeks
                            ref={refUsername}
                            label="Nama pengguna"
                            name="username"
                            autoComplete="username"
                            autoCapitalize="none"
                            autoCorrect="off"
                            spellCheck={false}
                            enterKeyHint="next"
                            required
                            value={form.data.username}
                            onChange={(event) =>
                                form.setData('username', event.target.value)
                            }
                            galat={galatIsian.username}
                        />
                        <IsianTeks
                            ref={refPassword}
                            jenis="kata-sandi"
                            label="Kata sandi"
                            name="password"
                            autoComplete="current-password"
                            enterKeyHint="go"
                            required
                            value={form.data.password}
                            onChange={(event) =>
                                form.setData('password', event.target.value)
                            }
                            galat={galatIsian.password}
                        />

                        <div className="mt-1 flex flex-col gap-3">
                            <Tombol
                                type="submit"
                                lebarPenuh
                                memuat={form.processing}
                                teksMemuat="Memeriksa…"
                            >
                                Masuk
                            </Tombol>
                            {pesanUmum && (
                                <p
                                    role="alert"
                                    className="text-teks font-bold text-status-bahaya-teks"
                                >
                                    {pesanUmum}
                                </p>
                            )}
                        </div>
                    </form>

                    <p className="rounded-md bg-brand-200/55 px-4 py-3 text-kecil text-brand-900">
                        Akun dibuat oleh Ketua Kader. Lupa kata sandi? Minta
                        Ketua Kader mengatur ulang.
                    </p>
                    <div className="mt-4">
                        <TombolPasangAplikasi />
                    </div>
                </div>
            </main>
        </>
    );
}
