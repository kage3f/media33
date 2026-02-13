<!DOCTYPE html>
<html class="dark" lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Timeline - File Sync</title>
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
        function formatBytes(bytes, decimals = 2) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const dm = decimals < 0 ? 0 : decimals;
            const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
        }

        function getFileIcon(mime) {
            if (!mime) return {
                icon: 'insert_drive_file',
                color: 'text-text-silver',
                bg: 'bg-slate-800'
            };
            const m = mime.toLowerCase();
            if (m.includes('pdf')) return {
                icon: 'picture_as_pdf',
                color: 'text-accent-jewel',
                bg: 'bg-accent-jewel/20'
            };
            if (m.includes('image')) return {
                icon: 'image',
                color: 'text-orange-400',
                bg: 'bg-orange-500/10'
            };
            if (m.includes('zip') || m.includes('rar') || m.includes('compressed')) return {
                icon: 'folder_zip',
                color: 'text-purple-400',
                bg: 'bg-purple-500/10'
            };
            if (m.includes('word') || m.includes('text') || m.includes('document')) return {
                icon: 'description',
                color: 'text-blue-400',
                bg: 'bg-blue-500/10'
            };
            return {
                icon: 'insert_drive_file',
                color: 'text-text-silver',
                bg: 'bg-slate-800'
            };
        }

        function formatDateGroup(dateStr) {
            const date = new Date(dateStr);
            const today = new Date();
            const yesterday = new Date();
            yesterday.setDate(yesterday.getDate() - 1);
            if (date.toDateString() === today.toDateString()) return 'Hoje';
            if (date.toDateString() === yesterday.toDateString()) return 'Ontem';
            return date.toLocaleDateString('pt-BR', {
                day: 'numeric',
                month: 'long'
            });
        }

        async function fetchFiles() {
            const deviceToken = localStorage.getItem('device_token');
            if (!deviceToken) {
                window.location.href = '/';
                return;
            }
            try {
                const response = await fetch('/api/files', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Device-Token': deviceToken
                    }
                });
                if (response.status === 401) {
                    window.location.href = '/';
                    return;
                }
                const files = await response.json();
                renderTimeline(files);
            } catch (error) {
                console.error('Erro ao buscar arquivos:', error);
            }
        }

        function renderTimeline(files) {
            const container = document.getElementById('timeline-content');
            if (files.length === 0) {
                container.innerHTML = '<div class="mt-20 flex flex-col items-center justify-center text-center px-12 opacity-60"><div class="w-24 h-24 mb-6 bg-slate-800/50 rounded-full flex items-center justify-center border border-slate-700/50"><span class="material-icons text-5xl text-text-silver">cloud_off</span></div><h2 class="text-lg font-bold text-text-offwhite mb-2">Sem arquivos ainda</h2><p class="text-sm text-text-silver italic">Faça o upload do seu primeiro arquivo para vê-lo aqui na timeline.</p></div>';
                return;
            }

            const groups = files.reduce((acc, file) => {
                const date = formatDateGroup(file.created_at);
                if (!acc[date]) acc[date] = [];
                acc[date].push(file);
                return acc;
            }, {});

            let html = '';
            for (const [date, items] of Object.entries(groups)) {
                html += '<div class="mb-8 relative"><div class="flex items-center mb-6 pl-12"><span class="text-xs font-bold uppercase tracking-wider text-text-silver">' + date + '</span></div><div class="relative space-y-6"><div class="timeline-line"></div>';

                items.forEach(file => {
                    const style = getFileIcon(file.mime_type);
                    const time = new Date(file.created_at).toLocaleTimeString('pt-BR', {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                    const size = formatBytes(file.file_size);

                    html += '<div class="relative pl-12"><div class="timeline-dot"></div>' +
                        '<div class="bg-card-slate p-4 rounded-xl shadow-lg border border-slate-700/50 flex items-center gap-4 transition-all active:scale-[0.98]">' +
                        '<div class="w-12 h-12 rounded-lg ' + style.bg + ' flex items-center justify-center">' +
                        '<span class="material-icons ' + style.color + '">' + style.icon + '</span></div>' +
                        '<div class="flex-1 min-w-0"><h3 class="font-semibold text-sm truncate text-text-offwhite">' + file.file_name + '</h3>' +
                        '<div class="flex items-center gap-2 mt-1"><span class="text-[10px] font-medium px-2 py-0.5 rounded-full bg-slate-800 text-text-silver border border-slate-700">Arquivo</span>' +
                        '<span class="text-[11px] text-text-silver">' + time + ' • ' + size + '</span></div></div>' +
                        '<button onclick="window.location.href=\'/api/files/' + file.id + '/download?device_token=\' + localStorage.getItem(\'device_token\')" class="text-slate-500 hover:text-accent-jewel transition-colors">' +
                        '<span class="material-icons text-xl">download</span></button></div></div>';
                });

                html += '</div></div>';
            }
            container.innerHTML = html;
        }

        window.onload = fetchFiles;
    </script>
    <style>
        body {
            min-height: max(884px, 100dvh);
        }
    </style>
</head>

<body class="font-display min-h-screen flex flex-col">
    <div class="h-12 w-full bg-bg-deep/80 backdrop-blur-md sticky top-0 z-50 px-6 flex items-center justify-between border-b border-slate-800">
        <h1 class="text-xl font-bold tracking-tight text-text-offwhite">Linha do Tempo</h1>
        <div class="flex items-center gap-4">
            <button class="text-text-silver hover:text-accent-jewel transition-colors">
                <span class="material-icons text-xl">search</span>
            </button>
            <button class="text-text-silver hover:text-accent-jewel transition-colors">
                <span class="material-icons text-xl">tune</span>
            </button>
        </div>
    </div>

    <main id="timeline-view" class="flex-1 pb-24 relative overflow-y-auto px-4 pt-6">
        <div id="timeline-content">
            <div class="mb-8 relative opacity-50">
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
    </main>

    <main id="devices-view" class="hidden flex-1 pb-24 relative overflow-y-auto px-6 pt-6">
        <div class="flex flex-col items-center mb-8">
            <h2 class="text-2xl font-bold text-text-offwhite">Dispositivos Conectados</h2>
            <p class="text-text-silver text-xs mt-1">Dispositivos ativos nesta sessão</p>
        </div>
        <div id="devices-content" class="space-y-4"></div>
    </main>

    <div class="fixed bottom-24 right-6 z-50">
        <input type="file" id="file-input" class="hidden" multiple onchange="handleFileSelect(event)">
        <button onclick="document.getElementById('file-input').click()" class="bg-accent-jewel text-text-offwhite w-14 h-14 rounded-full shadow-2xl shadow-accent-jewel/40 flex items-center justify-center transition-transform active:scale-90 ring-4 ring-bg-deep">
            <span class="material-icons text-3xl">add</span>
        </button>
    </div>

    <div id="upload-toast" class="hidden fixed bottom-28 left-6 right-6 bg-card-slate border border-slate-700 p-4 rounded-2xl shadow-2xl z-50">
        <div class="flex items-center gap-4">
            <div class="w-10 h-10 bg-accent-jewel/10 rounded-full flex items-center justify-center">
                <span class="material-icons text-accent-jewel animate-spin">sync</span>
            </div>
            <div class="flex-1">
                <p id="upload-filename" class="text-xs font-bold text-text-offwhite truncate">Enviando...</p>
                <div class="w-full h-1 bg-slate-800 rounded-full mt-2 overflow-hidden">
                    <div id="upload-progress" class="h-full bg-accent-jewel transition-all duration-300" style="width: 0%"></div>
                </div>
            </div>
        </div>
    </div>

    <nav class="h-20 bg-bg-deep/90 backdrop-blur-md border-t border-slate-800 fixed bottom-0 left-0 right-0 px-8 flex items-center justify-around pb-4">
        <button onclick="switchTab('timeline')" id="nav-timeline" class="flex flex-col items-center text-accent-jewel">
            <span class="material-icons text-2xl">history</span>
            <span class="text-[10px] font-medium mt-1">Linha do Tempo</span>
        </button>
        <button onclick="switchTab('devices')" id="nav-devices" class="flex flex-col items-center text-text-silver hover:text-text-offwhite transition-colors">
            <span class="material-icons text-2xl">devices</span>
            <span class="text-[10px] font-medium mt-1">Dispositivos</span>
        </button>
    </nav>
    <div class="fixed bottom-1 left-1/2 -translate-x-1/2 w-32 h-1 bg-slate-700 rounded-full opacity-50"></div>

    <script>
        function switchTab(tab) {
            const timelineView = document.getElementById('timeline-view');
            const devicesView = document.getElementById('devices-view');
            const navTimeline = document.getElementById('nav-timeline');
            const navDevices = document.getElementById('nav-devices');
            const headerTitle = document.querySelector('h1');

            if (tab === 'timeline') {
                timelineView.classList.remove('hidden');
                devicesView.classList.add('hidden');
                navTimeline.className = 'flex flex-col items-center text-accent-jewel';
                navDevices.className = 'flex flex-col items-center text-text-silver hover:text-text-offwhite transition-colors';
                headerTitle.innerText = 'Linha do Tempo';
                fetchFiles();
            } else {
                timelineView.classList.add('hidden');
                devicesView.classList.remove('hidden');
                navDevices.className = 'flex flex-col items-center text-accent-jewel';
                navTimeline.className = 'flex flex-col items-center text-text-silver hover:text-text-offwhite transition-colors';
                headerTitle.innerText = 'Dispositivos';
                fetchDevices();
            }
        }

        async function fetchDevices() {
            const deviceToken = localStorage.getItem('device_token');
            try {
                const response = await fetch('/api/devices', {
                    headers: {
                        'X-Device-Token': deviceToken
                    }
                });
                const devices = await response.json();
                renderDevices(devices);
            } catch (error) {
                console.error('Erro ao buscar dispositivos:', error);
            }
        }

        function renderDevices(devices) {
            const container = document.getElementById('devices-content');
            container.innerHTML = devices.map(device => {
                const isMobile = device.device_type === 'mobile';
                const icon = isMobile ? 'smartphone' : 'laptop';
                const name = device.device_name || (isMobile ? 'Celular' : 'Computador');
                return '<div class="bg-card-slate p-4 rounded-2xl border border-slate-700/50 flex items-center gap-4">' +
                    '<div class="w-12 h-12 bg-slate-800 rounded-xl flex items-center justify-center">' +
                    '<span class="material-icons text-text-silver text-2xl">' + icon + '</span></div>' +
                    '<div class="flex-1 min-w-0"><h3 class="font-bold text-text-offwhite truncate">' + name + '</h3>' +
                    '<div class="flex items-center gap-2 mt-0.5"><span class="w-2 h-2 rounded-full bg-green-500"></span>' +
                    '<span class="text-[11px] text-text-silver font-medium uppercase tracking-wider">Online</span></div></div></div>';
            }).join('');
        }

        async function handleFileSelect(event) {
            const files = event.target.files;
            if (!files.length) return;
            for (const file of files) {
                await uploadFile(file);
            }
        }

        async function uploadFile(file) {
            const deviceToken = localStorage.getItem('device_token');
            const toast = document.getElementById('upload-toast');
            const progress = document.getElementById('upload-progress');
            const filenameLabel = document.getElementById('upload-filename');

            toast.classList.remove('hidden');
            filenameLabel.innerText = 'Enviando ' + file.name + '...';
            progress.style.width = '0%';

            const CHUNK_SIZE = 1024 * 512;
            const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
            const fileId = crypto.randomUUID();

            for (let i = 0; i < totalChunks; i++) {
                const start = i * CHUNK_SIZE;
                const chunk = file.slice(start, Math.min(start + CHUNK_SIZE, file.size));
                const base64Chunk = await new Promise((resolve) => {
                    const reader = new FileReader();
                    reader.onload = () => resolve(reader.result.split(',')[1]);
                    reader.readAsDataURL(chunk);
                });

                await fetch('/api/files/chunk', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Device-Token': deviceToken,
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        file_id: fileId,
                        chunk_index: i,
                        total_chunks: totalChunks,
                        file_name: file.name,
                        file_size: file.size,
                        mime_type: file.type,
                        chunk_data: base64Chunk
                    })
                });
                progress.style.width = Math.round(((i + 1) / totalChunks) * 100) + '%';
            }
            setTimeout(() => {
                toast.classList.add('hidden');
                fetchFiles();
            }, 1000);
        }
    </script>
</body>

</html>