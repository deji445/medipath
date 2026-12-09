let currentAudio: HTMLAudioElement | null = null;
let currentRequest: AbortController | null = null;
let generation = 0;
let finish: (() => void) | null = null;

function csrfToken(): string {
    return (
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.content ?? ''
    );
}

function chunks(text: string): string[] {
    const words = text.trim().split(/\s+/);
    const parts: string[] = [];
    let part = '';
    for (const word of words) {
        if (word.length > 450)
            throw new Error('This response is too long to read aloud.');
        if (part && `${part} ${word}`.length > 450) {
            parts.push(part);
            part = word;
        } else {
            part = part ? `${part} ${word}` : word;
        }
    }
    if (part) parts.push(part);
    return parts;
}

export function stopTwiSpeech(): void {
    generation++;
    currentRequest?.abort();
    currentRequest = null;
    currentAudio?.pause();
    currentAudio = null;
    finish?.();
    finish = null;
}

export async function playTwiSpeech(
    text: string,
    onEnd: () => void,
): Promise<void> {
    stopTwiSpeech();
    const current = generation;
    finish = onEnd;

    if (sessionStorage.getItem('twi-speech-consent') !== 'yes') {
        const accepted = window.confirm(
            'Twi playback sends this AI reply to Abena AI. Their service may keep the text and audio for up to 30 days on US servers. Continue?',
        );
        if (!accepted) {
            stopTwiSpeech();
            return;
        }
        sessionStorage.setItem('twi-speech-consent', 'yes');
    }

    try {
        for (const part of chunks(text)) {
            if (current !== generation) return;
            const controller = new AbortController();
            currentRequest = controller;
            const response = await fetch('/speech/twi', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ text: part }),
                signal: controller.signal,
            });
            const data = (await response.json()) as {
                audio?: string;
                mimeType?: string;
                message?: string;
            };
            if (!response.ok || !data.audio || data.mimeType !== 'audio/wav') {
                throw new Error(data.message || 'Twi speech is unavailable.');
            }
            if (current !== generation) return;
            const audio = new Audio(`data:audio/wav;base64,${data.audio}`);
            currentAudio = audio;
            await new Promise<void>((resolve, reject) => {
                audio.onended = () => resolve();
                audio.onerror = () =>
                    reject(
                        new Error('Twi audio could not play on this device.'),
                    );
                void audio.play().catch(reject);
            });
            currentAudio = null;
        }
    } catch (error) {
        if (current === generation) throw error;
    } finally {
        if (current === generation) stopTwiSpeech();
    }
}
