import { Download } from 'lucide-react';
import { useId, useState } from 'react';
import { Tombol } from './tombol';

interface PromptPemasangan extends Event {
    prompt(): Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

interface NavigatorPemasangan extends Navigator {
    install?: () => Promise<unknown>;
}

let promptPemasangan: PromptPemasangan | undefined;

if (typeof window !== 'undefined') {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        promptPemasangan = event as PromptPemasangan;
    });
    window.addEventListener('appinstalled', () => {
        promptPemasangan = undefined;
    });
}

export function TombolPasangAplikasi() {
    const idPetunjuk = useId();
    const [petunjukTerbuka, setPetunjukTerbuka] = useState(false);
    const [sedangMemasang, setSedangMemasang] = useState(false);
    const [terpasang, setTerpasang] = useState(false);

    async function pasang() {
        const prompt = promptPemasangan;
        const browser: NavigatorPemasangan = navigator;

        if (!prompt && !browser.install) {
            setPetunjukTerbuka(!petunjukTerbuka);

            return;
        }

        promptPemasangan = undefined;
        setPetunjukTerbuka(false);
        setSedangMemasang(true);

        try {
            if (prompt) {
                const { outcome } = await prompt.prompt();
                setTerpasang(outcome === 'accepted');
            } else if (browser.install) {
                await browser.install();
                setTerpasang(true);
            }
        } catch (galat) {
            if (
                !(galat instanceof DOMException && galat.name === 'AbortError')
            ) {
                setPetunjukTerbuka(true);
            }
        } finally {
            setSedangMemasang(false);
        }
    }

    if (terpasang) {
        return (
            <p role="status" className="text-kecil font-bold text-brand-800">
                Aplikasi siap dibuka.
            </p>
        );
    }

    return (
        <div className="[@media(display-mode:standalone)]:hidden">
            <Tombol
                varian="sekunder"
                disabled={sedangMemasang}
                aria-expanded={petunjukTerbuka}
                aria-controls={idPetunjuk}
                onClick={() => void pasang()}
            >
                <Download aria-hidden="true" className="size-5 shrink-0" />
                Unduh Aplikasi
            </Tombol>
            <div
                id={idPetunjuk}
                hidden={!petunjukTerbuka}
                className="mt-2 max-w-lg space-y-2 rounded-md border border-brand-200 bg-brand-50 p-3 text-kecil text-ink-700"
            >
                <p>
                    <strong>Android:</strong> buka menu Chrome, lalu pilih
                    “Tambahkan ke layar utama” atau “Instal aplikasi”.
                </p>
                <p>
                    <strong>iPhone:</strong> buka di Safari, ketuk Bagikan, lalu
                    pilih “Tambah ke Layar Utama”.
                </p>
                <p>
                    <strong>Komputer:</strong> buka menu Chrome atau Edge, lalu
                    pilih “Instal halaman sebagai aplikasi”.
                </p>
            </div>
        </div>
    );
}
