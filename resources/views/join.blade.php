<!DOCTYPE html>
<html class="dark" lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Connecting - File Sync Timeline</title>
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
        .loading-shimmer {
            background: linear-gradient(90deg, #1e293b 25%, #334155 50%, #1e293b 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
    </style>
</head>

<body class="font-display min-h-screen flex flex-col">
    <div class="h-12 w-full bg-bg-deep/80 backdrop-blur-md sticky top-0 z-50 px-6 flex items-center justify-between border-b border-slate-800">
        <h1 class="text-xl font-bold tracking-tight text-text-offwhite">Linha do Tempo</h1>
        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2">
                <div class="w-2 h-2 rounded-full bg-accent-jewel animate-pulse"></div>
                <span id="header-status" class="text-[10px] font-medium text-text-silver uppercase tracking-widest">Conectar</span>
            </div>
        </div>
    </div>

    <main class="flex-1 flex flex-col items-center justify-center px-6 pb-24">
        <div class="w-full max-w-sm space-y-8">
            <!-- Connecting State -->
            <div id="connecting-state" class="flex flex-col items-center">
                <div class="relative mb-8">
                    <div class="w-24 h-24 bg-accent-jewel/10 rounded-3xl flex items-center justify-center border border-accent-jewel/20">
                        <span class="material-icons text-5xl text-accent-jewel animate-pulse">sync</span>
                    </div>
                    <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-bg-deep rounded-full flex items-center justify-center border border-slate-800">
                        <div class="w-4 h-4 bg-accent-jewel rounded-full animate-ping"></div>
                    </div>
                </div>

                <div class="text-center space-y-3">
                    <h2 id="status-text" class="text-2xl font-bold text-text-offwhite tracking-tight">Conectando...</h2>
                    <p class="text-text-silver text-sm">Servidor: <span class="text-text-offwhite font-mono">{{ $name }}</span></p>
                </div>

                <div class="w-full h-1 bg-slate-800 rounded-full mt-8 overflow-hidden">
                    <div class="h-full bg-accent-jewel loading-shimmer w-1/3"></div>
                </div>
            </div>

            <!-- Error State -->
            <div id="error-container" class="hidden flex flex-col items-center">
                <div class="w-20 h-20 bg-red-500/10 rounded-2xl flex items-center justify-center mb-6 border border-red-500/20">
                    <span class="material-icons text-4xl text-red-500">error_outline</span>
                </div>
                <h3 class="text-lg font-bold text-text-offwhite mb-2">Falha na Conexão</h3>
                <p id="error-message" class="text-text-silver text-sm text-center mb-8 px-4 leading-relaxed"></p>
                <button onclick="window.location.reload()" class="bg-slate-800 hover:bg-slate-700 text-text-offwhite px-8 py-3 rounded-xl font-semibold transition-all">
                    Tentar Novamente
                </button>
                <button onclick="window.location.href='/'" class="mt-4 text-accent-jewel hover:underline text-sm font-medium">
                    Sair e Voltar ao Início
                </button>
            </div>
        </div>
    </main>

    <script>
        const currentToken = "{{ $token }}";

        async function joinSession() {
            const name = "{{ $name }}";
            const statusText = document.getElementById('status-text');
            const headerStatus = document.getElementById('header-status');
            const errorContainer = document.getElementById('error-container');
            const errorMessage = document.getElementById('error-message');
            const connectingState = document.getElementById('connecting-state');

            // Metadata de dispositivo
            const isMobile = /iPhone|iPad|iPod|Android/i.test(navigator.userAgent);
            const deviceType = isMobile ? 'mobile' : 'desktop';
            const deviceName = isMobile ? 'Celular' : 'Computador';

            try {
                const response = await fetch(`/api/join/${name}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        token: currentToken,
                        device_type: deviceType,
                        device_name: deviceName
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    statusText.innerText = 'Conectado!';
                    headerStatus.innerText = 'Conectado';
                    localStorage.setItem('device_token', data.device_token);
                    localStorage.setItem('session_id', data.session_id);
                    setTimeout(() => window.location.href = '/app', 800);
                } else {
                    showError(data.message || 'Falha na conexão.');
                }
            } catch (error) {
                showError('Erro de rede. Verifique sua conexão.');
            }
        }

        function showError(msg) {
            document.getElementById('connecting-state').classList.add('hidden');
            document.getElementById('error-container').classList.remove('hidden');
            document.getElementById('error-message').innerText = msg;
        }

        window.onload = joinSession;
    </script>
    <div class="fixed bottom-1 left-1/2 -translate-x-1/2 w-32 h-1 bg-slate-700 rounded-full opacity-50"></div>
</body>

</html>