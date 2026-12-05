/**
 * Sentinelle Santé — lecture vocale française hors ligne de toute la page.
 * Utilise uniquement l'API native window.speechSynthesis (fr-FR).
 */
(() => {
    const NOTICE_ID = "audio-reader-notice";
    const MAX_CHUNK_LENGTH = 900;

    let currentButton = null;
    let playbackId = 0;
    let noticeTimer = null;

    const clearButtonState = (button = currentButton) => {
        if (!button) return;

        button.classList.remove("is-playing");
        button.removeAttribute("aria-busy");
        button.setAttribute("aria-pressed", "false");

        if (currentButton === button) {
            currentButton = null;
        }
    };

    const stopAudio = () => {
        playbackId += 1;

        if ("speechSynthesis" in window) {
            window.speechSynthesis.cancel();
        }

        clearButtonState(currentButton);
    };

    const showNotice = (message) => {
        window.clearTimeout(noticeTimer);

        let notice = document.getElementById(NOTICE_ID);
        if (!notice) {
            notice = document.createElement("div");
            notice.id = NOTICE_ID;
            notice.className = "audio-reader-notice";
            notice.setAttribute("role", "status");
            notice.setAttribute("aria-live", "polite");
            document.body.appendChild(notice);
        }

        notice.textContent = message;
        notice.classList.add("is-visible");

        noticeTimer = window.setTimeout(() => {
            notice.classList.remove("is-visible");
        }, 3600);
    };

    const pickFrenchVoice = () => {
        const voices = window.speechSynthesis.getVoices();
        return voices.find((voice) => voice.lang?.toLowerCase() === "fr-fr")
            ?? voices.find((voice) => voice.lang?.toLowerCase().startsWith("fr"))
            ?? null;
    };

    const getPageRoot = () => {
        return document.querySelector(".landing-page")
            ?? document.querySelector(".app-main")
            ?? document.querySelector("main")
            ?? document.body;
    };

    const getPageText = () => {
        const root = getPageRoot();
        if (!root) return "";

        let text = root.innerText || root.textContent || "";
        const button = document.querySelector("[data-page-audio]");

        if (button) {
            const buttonLabel = button.innerText.trim();
            if (buttonLabel) {
                text = text.split(buttonLabel).join(" ");
            }
        }

        return text
            .replace(/Écouter la page/gi, " ")
            .replace(/🔊/g, " ")
            .replace(/\s+/g, " ")
            .trim();
    };

    const chunkText = (text) => {
        const words = text.split(" ");
        const chunks = [];
        let current = "";

        words.forEach((word) => {
            if (!word) return;

            if (current.length > 0 && current.length + word.length + 1 > MAX_CHUNK_LENGTH) {
                chunks.push(current);
                current = word;
                return;
            }

            current = current ? `${current} ${word}` : word;
        });

        if (current) chunks.push(current);

        return chunks;
    };

    const playPage = (button = null) => {
        if (!("speechSynthesis" in window) || typeof window.SpeechSynthesisUtterance !== "function") {
            stopAudio();
            showNotice("La lecture vocale n’est pas disponible sur ce navigateur.");
            return;
        }

        const text = getPageText();
        if (!text) {
            stopAudio();
            showNotice("Aucun contenu n’est disponible à lire sur cette page.");
            return;
        }

        stopAudio();
        const sessionId = playbackId;
        const chunks = chunkText(text);
        const voice = pickFrenchVoice();

        if (button) {
            currentButton = button;
            button.classList.add("is-playing");
            button.setAttribute("aria-busy", "true");
            button.setAttribute("aria-pressed", "true");
        }

        chunks.forEach((chunk, index) => {
            const utterance = new SpeechSynthesisUtterance(chunk);
            utterance.lang = "fr-FR";
            utterance.rate = 0.95;
            utterance.pitch = 1;

            if (voice) utterance.voice = voice;

            const finish = (event = null) => {
                if (playbackId !== sessionId) return;

                if (event && event.error !== "interrupted" && event.error !== "canceled") {
                    stopAudio();
                    showNotice("La lecture vocale a été interrompue. Réessayez.");
                    return;
                }

                if (index === chunks.length - 1) {
                    clearButtonState(button);
                }
            };

            utterance.addEventListener("end", () => finish(), { once: true });
            utterance.addEventListener("error", (event) => finish(event), { once: true });

            window.speechSynthesis.speak(utterance);
        });
    };

    const boot = () => {
        document.querySelectorAll("[data-page-audio]").forEach((button) => {
            button.addEventListener("click", (event) => {
                event.preventDefault();

                if (button === currentButton) {
                    stopAudio();
                    return;
                }

                playPage(button);
            });
        });

        window.addEventListener("pagehide", stopAudio);
    };

    window.playPage = playPage;
    window.AudioReader = { playPage, stop: stopAudio, getText: getPageText };

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", boot);
    } else {
        boot();
    }
})();
