define(['jquery'], function($) {
    return {
        init: function() {try{if(window.self!==window.top){console.log("[SEN.AI] Widget não inicia em iframe.");return;}var p=(window.location&&window.location.pathname)?window.location.pathname:"";if(p.indexOf("/local/teste_dev/chat.php")!==-1){console.log("[SEN.AI] Widget não inicia na página do chat.");return;}}catch(e){}
            // Evita inicialização duplicada (alguns temas carregam o footer mais de uma vez).
            if (document.getElementById('chat-ia-container')) {
                console.log('[SEN.AI] Widget já existe, ignorando init duplicado');
                return;
            }
            console.log("🚀 Plugin Moodle: Iniciando Chat IA...");

            // URL do chat - usa a página PHP que já autentica o usuário
            var chatUrl = M.cfg.wwwroot + '/local/teste_dev/chat.php';
            var isOpen = false;

            // Criar o container do chat flutuante
            $('body').append(`
                <div id="chat-ia-container" style="position: fixed; bottom: 20px; right: 20px; z-index: 9999;">
                    <!-- Botão flutuante -->
                    <button id="btn-chat-ia" style="
                        background: linear-gradient(135deg, #f15a24 0%, #e04a18 100%);
                        color: white;
                        border: none;
                        width: 60px;
                        height: 60px;
                        border-radius: 50%;
                        cursor: pointer;
                        box-shadow: 0 4px 15px rgba(241, 90, 36, 0.4);
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 24px;
                        transition: all 0.3s ease;
                    ">
                        🤖
                    </button>
                    
                    <!-- Tooltip -->
                    <div id="chat-ia-tooltip" style="
                        position: absolute;
                        bottom: 70px;
                        right: 0;
                        background: #333;
                        color: white;
                        padding: 8px 12px;
                        border-radius: 6px;
                        font-size: 13px;
                        white-space: nowrap;
                        opacity: 0;
                        transition: opacity 0.3s ease;
                        pointer-events: none;
                    ">
                        Abrir Chat IA
                        <div style="
                            position: absolute;
                            bottom: -6px;
                            right: 20px;
                            width: 0;
                            height: 0;
                            border-left: 6px solid transparent;
                            border-right: 6px solid transparent;
                            border-top: 6px solid #333;
                        "></div>
                    </div>
                </div>
                
                <!-- Janela do Chat (iframe) -->
                <div id="chat-ia-window" style="
                    position: fixed;
                    bottom: 90px;
                    right: 20px;
                    width: 400px;
                    height: 600px;
                    background: white;
                    border-radius: 16px;
                    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
                    z-index: 9998;
                    display: none;
                    flex-direction: column;
                    overflow: hidden;
                ">
                    <!-- Header da janela -->
                    <div id="chat-ia-header" style="
                        background: linear-gradient(135deg, #f15a24 0%, #e04a18 100%);
                        color: white;
                        padding: 12px 16px;
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        flex-shrink: 0;
                    ">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 20px;">🤖</span>
                            <span style="font-weight: 600; font-size: 14px;">SEN.AI - Chat</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <!-- Botão Expandir (nova aba) -->
                            <button id="btn-expand-chat" title="Abrir em nova aba" style="
                                background: rgba(255,255,255,0.2);
                                border: none;
                                color: white;
                                width: 32px;
                                height: 32px;
                                border-radius: 6px;
                                cursor: pointer;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                font-size: 16px;
                                transition: background 0.2s;
                            ">⛶</button>
                            <!-- Botão Minimizar -->
                            <button id="btn-minimize-chat" title="Minimizar" style="
                                background: rgba(255,255,255,0.2);
                                border: none;
                                color: white;
                                width: 32px;
                                height: 32px;
                                border-radius: 6px;
                                cursor: pointer;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                font-size: 18px;
                                transition: background 0.2s;
                            ">−</button>
                        </div>
                    </div>
                    
                    <!-- Iframe do chat -->
                    <iframe id="chat-ia-iframe" 
                        src="" 
                        style="
                            flex: 1;
                            width: 100%;
                            border: none;
                            background: #f5f5f5;
                        "
                        allow="clipboard-write"
                    ></iframe>
                </div>
            `);

            // Efeitos hover no botão
            $('#btn-chat-ia').on('mouseenter', function() {
                if (!isOpen) {
                    $(this).css({
                        'transform': 'scale(1.1)',
                        'box-shadow': '0 6px 20px rgba(241, 90, 36, 0.5)'
                    });
                    $('#chat-ia-tooltip').css('opacity', '1');
                }
            }).on('mouseleave', function() {
                $(this).css({
                    'transform': 'scale(1)',
                    'box-shadow': '0 4px 15px rgba(241, 90, 36, 0.4)'
                });
                $('#chat-ia-tooltip').css('opacity', '0');
            });

            // Hover nos botões do header
            $('#btn-expand-chat, #btn-minimize-chat').on('mouseenter', function() {
                $(this).css('background', 'rgba(255,255,255,0.3)');
            }).on('mouseleave', function() {
                $(this).css('background', 'rgba(255,255,255,0.2)');
            });

            // Toggle do chat ao clicar no botão
            $('#btn-chat-ia').on('click', function() {
                if (isOpen) {
                    // Fecha o chat
                    $('#chat-ia-window').css('display', 'none');
                    $(this).html('🤖');
                    isOpen = false;
                } else {
                    // Abre o chat
                    $('#chat-ia-window').css('display', 'flex');
                    $(this).html('✕');
                    
                    // Carrega o iframe se ainda não foi carregado
                    var iframe = $('#chat-ia-iframe');
                    if (!iframe.attr('src') || iframe.attr('src') === '') {
                        iframe.attr('src', chatUrl);
                    }
                    isOpen = true;
                }
                $('#chat-ia-tooltip').css('opacity', '0');
            });

            // Minimizar chat
            $('#btn-minimize-chat').on('click', function() {
                $('#chat-ia-window').css('display', 'none');
                $('#btn-chat-ia').html('🤖');
                isOpen = false;
            });

            // Expandir em nova aba
            $('#btn-expand-chat').on('click', function() {
                var sid=null;
                try{sid=localStorage.getItem('senai_current_session_id');}catch(e){}
                var url=chatUrl;
                if(sid){url += (url.indexOf('?')>=0?'&':'?')+'sid='+encodeURIComponent(sid);}
                window.open(url, '_blank');
            });

            // Responsividade - ajusta tamanho em telas menores
            function adjustChatSize() {
                var windowWidth = $(window).width();
                var windowHeight = $(window).height();
                
                if (windowWidth < 500) {
                    $('#chat-ia-window').css({
                        'width': 'calc(100vw - 40px)',
                        'height': 'calc(100vh - 120px)',
                        'bottom': '90px',
                        'right': '20px',
                        'left': '20px'
                    });
                } else {
                    $('#chat-ia-window').css({
                        'width': '400px',
                        'height': Math.min(600, windowHeight - 150) + 'px',
                        'bottom': '90px',
                        'right': '20px',
                        'left': 'auto'
                    });
                }
            }

            $(window).on('resize', adjustChatSize);
            adjustChatSize();

            console.log("✅ Chat IA flutuante carregado com sucesso!");
        }
    };
});
