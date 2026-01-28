<?php
session_start();
?>
<!DOCTYPE html>
<html lang="eu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Txatbota</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f7f9fc;
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100vh;
            box-sizing: border-box;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            color: #007bff;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header svg {
            width: 40px;
            height: 40px;
        }

        .header h1 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: bold;
        }

        .chat-container {
            width: 100%;
            max-width: 600px;
            background-color: #34495e;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            flex-grow: 1;
            margin-bottom: 20px;
        }

        .messages-area {
            flex-grow: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .message {
            max-width: 80%;
            padding: 12px 16px;
            border-radius: 8px;
            line-height: 1.4;
            font-size: 0.95rem;
            position: relative;
        }

        .message.user {
            align-self: flex-end;
            background-color: #007bff;
            color: white;
            border-bottom-right-radius: 2px;
        }

        .message.assistant {
            align-self: flex-start;
            background-color: #e0e0e0;
            color: #333;
            border-bottom-left-radius: 2px;
        }

        .input-area {
            padding: 15px;
            background-color: #ffffff;
            border-top: 1px solid #ddd;
            display: flex;
            gap: 10px;
        }

        .input-area input {
            flex-grow: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.3s;
        }

        .input-area input:focus {
            border-color: #007bff;
        }

        .input-area button {
            background-color: #0084ff;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.2s;
        }

        .input-area button:hover {
            background-color: #006bcf;
        }

        .input-area button:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
        }

        .messages-area::-webkit-scrollbar {
            width: 8px;
        }
        .messages-area::-webkit-scrollbar-track {
            background: #2c3e50;
        }
        .messages-area::-webkit-scrollbar-thumb {
            background: #5dade2;
            border-radius: 4px;
        }
    </style>
</head>
<body>

    <div class="header">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="24" height="24" rx="4" fill="#64B5F6"/>
            <path d="M7 11.5C7 10.6716 7.67157 10 8.5 10C9.32843 10 10 10.6716 10 11.5C10 12.3284 9.32843 13 8.5 13C7.67157 13 7 12.3284 7 11.5Z" fill="white"/>
            <path d="M14 11.5C14 10.6716 14.6716 10 15.5 10C16.3284 10 17 10.6716 17 11.5C17 12.3284 16.3284 13 15.5 13C14.6716 13 14 12.3284 14 11.5Z" fill="white"/>
            <path d="M8 16C8.5 17.5 10 18.5 12 18.5C14 18.5 15.5 17.5 16 16" stroke="white" stroke-width="2" stroke-linecap="round"/>
        </svg>
        <h1>Txatbota</h1>
    </div>

    <div class="chat-container">
        <div class="messages-area" id="messagesArea">
            <?php
            if (!empty($_SESSION['txataren_mezuak'])) {
                foreach ($_SESSION['txataren_mezuak'] as $msg) {
                    $roleClass = $msg['role'] === 'user' ? 'user' : 'assistant';
                    echo '<div class="message ' . $roleClass . '">' . htmlspecialchars($msg['content']) . '</div>';
                }
            } else {
                echo '<div class="message assistant">Kaixo! Zertan lagun zaitzaket gaur?</div>';
            }
            ?>
        </div>
        
        <form class="input-area" id="chatForm">
            <input type="text" id="messageInput" name="mezua" placeholder="Zer jakin nahi duzu?" autocomplete="off" required>
            <button type="submit" id="sendButton">Bidali</button>
        </form>
    </div>

    <script>
        const chatForm = document.getElementById('chatForm');
        const messageInput = document.getElementById('messageInput');
        const messagesArea = document.getElementById('messagesArea');
        const sendButton = document.getElementById('sendButton');

        function scrollToBottom() {
            messagesArea.scrollTop = messagesArea.scrollHeight;
        }

        scrollToBottom();

        function addMessage(content, role) {
            const div = document.createElement('div');
            div.className = `message ${role}`;
            div.textContent = content;
            messagesArea.appendChild(div);
            scrollToBottom();
        }

        chatForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const message = messageInput.value.trim();
            if (!message) return;

            addMessage(message, 'user');
            messageInput.value = '';
            messageInput.disabled = true;
            sendButton.disabled = true;
            sendButton.textContent = '...';

            try {
                const response = await fetch('process_chat.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ message: message })
                });

                const data = await response.json();

                if (data.success) {
                    addMessage(data.reply, 'assistant');
                } else {
                    addMessage("Errorea: " + (data.error || "Ezin izan da erantzuna jaso."), 'assistant');
                }

            } catch (error) {
                console.error('Error:', error);
                addMessage("Errorea konexioan.", 'assistant');
            } finally {
                messageInput.disabled = false;
                sendButton.disabled = false;
                sendButton.textContent = 'Bidali';
                messageInput.focus();
            }
        });
    </script>
</body>
</html>
