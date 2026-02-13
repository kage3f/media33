<!DOCTYPE html>
<html class="dark" lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Connect to Server - File Sync Timeline</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet" />
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#0f52ba",
                        "accent-jewel": "#0f52ba",
                        "bg-deep": "#0a0f18",
                        "card-slate": "#1e293b",
                        "text-offwhite": "#f8fafc",
                        "text-silver": "#94a3b8",
                    },
                    fontFamily: {
                        "display": ["Inter", "sans-serif"]
                    },
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                },
            },
        }
    </script>
    <style type="text/tailwindcss">
        body {
            font-family: 'Inter', sans-serif;
            -webkit-tap-highlight-color: transparent;
            background-color: theme('colors.bg-deep');
            color: theme('colors.text-offwhite');
        }
    </style>
    <style>
        body {
            height: 100dvh;
            overflow: hidden;
        }
    </style>
</head>

<body class="font-display min-h-screen flex flex-col">
    <div class="h-12 w-full bg-bg-deep/80 backdrop-blur-md sticky top-0 z-50 px-6 flex items-center justify-between border-b border-slate-800">
        <h1 class="text-xl font-bold tracking-tight text-text-offwhite">Conectar ao Servidor</h1>
        <div class="flex items-center gap-4">
            <button class="text-text-silver hover:text-accent-jewel transition-colors">
                <span class="material-icons text-xl">help_outline</span>
            </button>
        </div>
    </div>

    <main class="flex-1 flex flex-col items-center justify-center px-6 pb-24">
        <div class="w-full max-w-sm space-y-8">
            <div class="flex flex-col items-center mb-8">
                <div class="w-20 h-20 bg-accent-jewel/10 rounded-2xl flex items-center justify-center mb-4 border border-accent-jewel/20">
                    <span class="material-icons text-4xl text-accent-jewel">lan</span>
                </div>
                <h2 class="text-2xl font-bold text-text-offwhite">Entrar em um Workspace</h2>
                <p class="text-text-silver text-sm mt-2 text-center">Digite o nome do servidor para sincronizar sua timeline.</p>
            </div>

            <div class="bg-card-slate p-8 rounded-2xl shadow-2xl border border-slate-700/50 w-full">
                <label class="block text-xs font-bold uppercase tracking-widest text-text-silver mb-4 text-center">Nome do Servidor</label>
                <div class="mb-8">
                    <input id="server-name" class="w-full bg-bg-deep border-slate-700 text-text-offwhite text-center text-2xl py-4 rounded-xl focus:ring-accent-jewel focus:border-accent-jewel placeholder:text-slate-800" placeholder="ex: MeuServidor" type="text" />
                </div>
                <button onclick="joinServer()" class="w-full bg-accent-jewel hover:bg-blue-600 text-text-offwhite font-bold py-4 rounded-xl shadow-lg shadow-accent-jewel/30 transition-all active:scale-[0.98]">
                    Entrar no Servidor
                </button>
            </div>

            <div class="relative flex items-center py-4">
                <div class="flex-grow border-t border-slate-800"></div>
                <span class="flex-shrink mx-4 text-xs font-medium text-slate-600 uppercase tracking-widest">ou</span>
                <div class="flex-grow border-t border-slate-800"></div>
            </div>

            <div class="w-full">
                <button id="create-btn" onclick="createServer()" class="w-full bg-slate-800/50 hover:bg-slate-800 border border-slate-700 text-text-offwhite font-semibold py-4 rounded-xl flex items-center justify-center gap-2 transition-all active:scale-[0.98]">
                    <span id="create-icon" class="material-icons text-xl text-accent-jewel">add_circle_outline</span>
                    <span id="create-text">Criar Novo Servidor</span>
                </button>
                <p class="text-[11px] text-text-silver mt-4 text-center px-4 leading-relaxed">
                    Criar um novo servidor permite sincronizar arquivos entre seus dispositivos atuais e o armazenamento em nuvem.
                </p>
            </div>

            <div id="error-container" class="hidden mt-4 p-4 bg-red-500/10 border border-red-500/20 rounded-xl">
                <p id="error-message" class="text-xs text-red-400 text-center"></p>
            </div>
        </div>
    </main>

    <script>
        function joinServer() {
            const name = document.getElementById('server-name').value.trim();
            if (!name) {
                showError("Por favor, digite o nome do servidor.");
                return;
            }
            window.location.href = `/join/${encodeURIComponent(name)}`;
        }

        async function createServer() {
            const btn = document.getElementById('create-btn');
            const icon = document.getElementById('create-icon');
            const text = document.getElementById('create-text');
            const nameInput = document.getElementById('server-name').value.trim();

            btn.disabled = true;
            icon.innerText = 'sync';
            icon.classList.add('animate-spin');
            text.innerText = 'Criando...';

            try {
                const response = await fetch('/api/sessions', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        name: nameInput || undefined
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    window.location.href = data.join_url;
                } else {
                    showError(data.message || "Erro ao criar servidor.");
                    resetButton();
                }
            } catch (error) {
                showError("Erro de conexão. Tente novamente.");
                resetButton();
            }
        }

        function showError(msg) {
            const container = document.getElementById('error-container');
            const message = document.getElementById('error-message');
            message.innerText = msg;
            container.classList.remove('hidden');
        }

        function resetButton() {
            const btn = document.getElementById('create-btn');
            const icon = document.getElementById('create-icon');
            const text = document.getElementById('create-text');
            btn.disabled = false;
            icon.innerText = 'add_circle_outline';
            icon.classList.remove('animate-spin');
            text.innerText = 'Criar Novo Servidor';
        }
    </script>

    <div class="fixed bottom-1 left-1/2 -translate-x-1/2 w-32 h-1 bg-slate-700 rounded-full opacity-50"></div>
</body>

</html>