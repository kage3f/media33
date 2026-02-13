<!DOCTYPE html>
<html class="dark" lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Conectando - File Sync Timeline</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#0f52ba", // Sapphire Blue
                        "accent-jewel": "#0f52ba",
                        "bg-deep": "#0a0f18", // Deep charcoal/navy
                        "card-slate": "#1e293b", // Dark slate gray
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
        .timeline-line {
            position: absolute;
            left: 24px;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: rgba(15, 82, 186, 0.3);
        }
        .timeline-dot {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: theme('colors.accent-jewel');
            border: 2px solid theme('colors.bg-deep');
            z-index: 10;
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
    <script>
        async function joinSession() {
            const sessionId = "{{ $sessionId }}";
            const token = "{{ $token }}";
            const statusText = document.getElementById('status-text');
            const errorContainer = document.getElementById('error-container');
            const errorMessage = document.getElementById('error-message');

            try {
                const response = await fetch(`/api/join/${sessionId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        token
                    })
                });

                const data = await response.json();

                if (response.ok) {
                    statusText.innerText = "Conectado! Redirecionando...";
                    localStorage.setItem('device_token', data.device_token);
                    localStorage.setItem('session_id', data.session_id);
                    setTimeout(() => {
                        window.location.href = '/app';
                    }, 1000);
                } else {
                    statusText.innerText = "Falha na conexão";
                    errorContainer.classList.remove('hidden');
                    errorMessage.innerText = data.message || "Erro desconhecido ao entrar na sessão.";
                }
            } catch (error) {
                statusText.innerText = "Erro de rede";
                errorContainer.classList.remove('hidden');
                errorMessage.innerText = "Não foi possível conectar ao servidor. Verifique sua conexão.";
            }
        }
        window.onload = joinSession;
    </script>
</head>

<body class="font-display min-h-screen flex flex-col">
    <div class="h-12 w-full bg-bg-deep/80 backdrop-blur-md sticky top-0 z-50 px-6 flex items-center justify-between border-b border-slate-800">
        <h1 class="text-xl font-bold tracking-tight text-text-offwhite">Timeline</h1>
        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2">
                <div class="w-2 h-2 rounded-full bg-accent-jewel animate-pulse"></div>
                <span id="status-text" class="text-[10px] font-medium text-text-silver uppercase tracking-widest">Conectando...</span>
            </div>
        </div>
    </div>

    <main class="flex-1 pb-24 relative overflow-y-auto px-4 pt-6 flex flex-col items-center justify-center">
        <!-- Error State -->
        <div id="error-container" class="hidden max-w-sm w-full bg-red-500/10 border border-red-500/20 rounded-2xl p-6 text-center mb-8">
            <span class="material-icons text-4xl text-red-500 mb-4">error_outline</span>
            <h2 class="text-lg font-bold text-text-offwhite mb-2">Ops! Algo deu errado</h2>
            <p id="error-message" class="text-sm text-text-silver mb-6"></p>
            <button onclick="window.location.reload()" class="w-full py-3 bg-red-500 text-white rounded-xl font-bold transition-transform active:scale-95">
                Tentar Novamente
            </button>
        </div>

        <!-- Skeleton / Loading View (What users see while joining) -->
        <div class="w-full max-w-md opacity-50">
            <div class="mb-8 relative">
                <div class="flex items-center mb-6 pl-12">
                    <div class="h-3 w-32 loading-shimmer rounded"></div>
                </div>
                <div class="relative space-y-6">
                    <div class="timeline-line"></div>
                    <div class="relative pl-12">
                        <div class="timeline-dot"></div>
                        <div class="bg-card-slate p-4 rounded-xl shadow-lg border border-slate-700/50 flex items-center gap-4">
                            <div class="w-12 h-12 rounded-lg bg-slate-800 loading-shimmer"></div>
                            <div class="flex-1 space-y-2">
                                <div class="h-4 w-3/4 loading-shimmer rounded"></div>
                                <div class="h-3 w-1/2 loading-shimmer rounded"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-12 flex flex-col items-center justify-center text-center px-8 opacity-40">
            <div class="w-24 h-24 mb-4 bg-slate-800 rounded-full flex items-center justify-center border border-slate-700">
                <span class="material-icons text-4xl text-text-silver">cloud_sync</span>
            </div>
            <p class="text-xs font-medium text-text-silver italic">Preparando seu ambiente seguro...</p>
        </div>
    </main>

    <div class="fixed bottom-1 left-1/2 -translate-x-1/2 w-32 h-1 bg-slate-700 rounded-full opacity-50"></div>
</body>

</html>