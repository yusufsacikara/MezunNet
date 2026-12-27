
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('chatbot-toggle');
    const close = document.getElementById('chatbot-close');
    const windowBox = document.getElementById('chatbot-window');
    const form = document.getElementById('chatbot-form');
    const input = document.getElementById('chatbot-input');
    const messages = document.getElementById('chatbot-messages');
    const sendButton = document.getElementById('chatbot-send');

    if (!toggle || !close || !windowBox || !form || !input || !messages || !sendButton) {
        return;
    }

    toggle.addEventListener('click', function () {
        windowBox.hidden = !windowBox.hidden;
        if (!windowBox.hidden) input.focus();
    });

    close.addEventListener('click', function () {
        windowBox.hidden = true;
    });

    function addMessage(text, type) {
        const element = document.createElement('div');
        element.className = 'chatbot-message ' + type;
        element.textContent = text;
        messages.appendChild(element);
        messages.scrollTop = messages.scrollHeight;
        return element;
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const userMessage = input.value.trim();

        if (!userMessage || sendButton.disabled) return;

        addMessage(userMessage, 'user');
        input.value = '';

        sendButton.disabled = true;
        input.disabled = true;
        sendButton.textContent = 'Gönderiliyor...';

        const loading = addMessage('Yanıt hazırlanıyor...', 'bot');

        try {
            const response = await fetch('/mezunlar_portali/chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ message: userMessage })
            });

            const rawResponse = await response.text();

            let result;

            try {
                result = JSON.parse(rawResponse);
            } catch (error) {
                throw new Error('Sunucudan geçersiz yanıt geldi: ' + rawResponse.substring(0, 250));
            }

            if (!response.ok) {
                throw new Error(result.error || 'Sunucu hatası: ' + response.status);
            }

            if (!result.answer) {
                throw new Error(result.error || 'Yapay zekâ boş yanıt verdi.');
            }

            loading.remove();
            addMessage(result.answer, 'bot');

        } catch (error) {
            loading.remove();
            console.error('MezunNet chatbot hatası:', error);
            addMessage('Hata: ' + error.message, 'bot');

        } finally {
            sendButton.disabled = false;
            input.disabled = false;
            sendButton.textContent = 'Gönder';
            input.focus();
        }
    });
});
