
<div id="chatbot-widget">
    <button type="button" id="chatbot-toggle" aria-label="Yapay zekâ asistanını aç">
        🤖
    </button>

    <section id="chatbot-window" hidden aria-label="MezunNet yapay zekâ asistanı">
        <div id="chatbot-header">
            <div>
                <strong>MezunNet Asistan</strong>
                <small>Sana yardımcı olmak için buradayım</small>
            </div>

            <button type="button" id="chatbot-close" aria-label="Sohbeti kapat">
                ✕
            </button>
        </div>

        <div id="chatbot-messages" aria-live="polite">
            <div class="chatbot-message bot">Merhaba! 👋 Ben MezunNet yapay zekâ asistanıyım. Mentor bulma, kariyer planlama ve siteyi kullanma konularında sana yardımcı olabilirim.</div>
        </div>

        <form id="chatbot-form">
            <input
                type="text"
                id="chatbot-input"
                placeholder="Mesajını yaz..."
                maxlength="1000"
                autocomplete="off"
                required
            >

            <button type="submit" id="chatbot-send">
                Gönder
            </button>
        </form>
    </section>
</div>
