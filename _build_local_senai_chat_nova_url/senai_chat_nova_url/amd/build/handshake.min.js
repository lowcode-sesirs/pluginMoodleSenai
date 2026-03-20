define(['jquery'], function($) {
    function parseOrigins(rawOrigins, fallbackUrl) {
        var origins = [];
        var values = (rawOrigins || '').split(/[\n,]+/);
        values.forEach(function(value) {
            var item = (value || '').trim();
            if (!item) {
                return;
            }
            origins.push(item);
        });
        if (fallbackUrl) {
            try {
                origins.push(new URL(fallbackUrl).origin);
            } catch (e) {}
        }
        return origins;
    }

    function buildUrlWithToken(baseUrl, token, sessionId) {
        try {
            var url = new URL(baseUrl, window.location.href);
            url.searchParams.set('moodle_token', token);
            if (sessionId) {
                url.searchParams.set('session_id', sessionId);
            }
            return url.toString();
        } catch (e) {
            var separator = baseUrl.indexOf('?') === -1 ? '?' : '&';
            var out = baseUrl + separator + 'moodle_token=' + encodeURIComponent(token);
            if (sessionId) {
                out += '&session_id=' + encodeURIComponent(sessionId);
            }
            return out;
        }
    }

    function renderFrameError(message) {
        var safe = String(message || 'Falha ao abrir o chat.');
            safe = safe.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        return '<!doctype html><html><body style="margin:0;font-family:Arial,sans-serif;background:#f8fafc;color:#111827;">' +
            '<div style="display:flex;align-items:center;justify-content:center;height:100%;padding:24px;text-align:center;">' +
            '<div><h3 style="margin:0 0 8px;">Nao foi possivel abrir o chat</h3>' +
            '<p style="margin:0;color:#4b5563;">' + safe + '</p></div></div></body></html>';
    }

    function getLauncherRobotIcon() {
        return '🤖';
    }

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    return {
        init: function(cfg) {
            try {
                if (window.self !== window.top) {
                    return;
                }
            } catch (e) {
                return;
            }

            if (document.getElementById('chat-ia-container')) {
                return;
            }

            cfg = cfg || {};
            var chatUrl = (cfg.chatUrl || '').trim();
            var generateTokenUrl = cfg.generateTokenUrl || (M.cfg.wwwroot + '/local/senai_chat_nova_url/ajax/generate_token.php');
            var tokenTransport = (cfg.tokenTransport || 'query').toLowerCase();
            var allowedOrigins = parseOrigins(cfg.allowedOrigins, chatUrl);
            var isOpen = false;
            var iframeLoaded = false;
            var latestChatRoute = '';
            var latestChatRouteStorageKey = 'senai_chat_latest_route';
            var latestChatSessionStorageKey = 'senai_chat_latest_session_id';

            $('body').append(
                '<div id="chat-ia-container" style="position:fixed;bottom:20px;right:20px;z-index:9999;">' +
                    '<button id="btn-chat-ia" style="background:linear-gradient(135deg,#f15a24 0%,#e04a18 100%);color:white;border:none;width:60px;height:60px;border-radius:50%;cursor:pointer;box-shadow:0 4px 15px rgba(241,90,36,0.4);display:flex;align-items:center;justify-content:center;font-size:24px;transition:all .3s ease;">' + getLauncherRobotIcon() + '</button>' +
                    '<div id="chat-ia-tooltip" style="position:absolute;bottom:70px;right:0;background:#333;color:white;padding:8px 12px;border-radius:6px;font-size:13px;white-space:nowrap;opacity:0;transition:opacity .3s ease;pointer-events:none;">Abrir Chat IA</div>' +
                '</div>' +
                '<div id="chat-ia-window" style="position:fixed;bottom:90px;right:20px;width:400px;height:600px;background:white;border-radius:16px;box-shadow:0 10px 40px rgba(0,0,0,0.2);z-index:9998;display:none;flex-direction:column;overflow:hidden;">' +
                    '<div id="chat-ia-header" style="background:linear-gradient(135deg,#f15a24 0%,#e04a18 100%);color:white;padding:12px 16px;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;">' +
                        '<div style="display:flex;align-items:center;gap:10px;"><span style="font-weight:600;font-size:14px;">SEN.AI - Chat</span></div>' +
                        '<div style="display:flex;align-items:center;gap:8px;">' +
                            '<button id="btn-expand-chat" title="Abrir em nova aba" style="background:rgba(255,255,255,0.2);border:none;color:white;width:32px;height:32px;border-radius:6px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px;transition:background .2s;">⛶</button>' +
                            '<button id="btn-minimize-chat" title="Minimizar" style="background:rgba(255,255,255,0.2);border:none;color:white;width:32px;height:32px;border-radius:6px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:18px;transition:background .2s;">−</button>' +
                        '</div>' +
                    '</div>' +
                    '<iframe id="chat-ia-iframe" src="" style="flex:1;width:100%;border:none;background:#f5f5f5;" allow="clipboard-write"></iframe>' +
                '</div>'
            );

            function adjustChatSize() {
                var windowWidth = $(window).width();
                var windowHeight = $(window).height();
                if (windowWidth < 500) {
                    $('#chat-ia-window').css({
                        'width': 'calc(100vw - 24px)',
                        'height': 'auto',
                        'top': '16px',
                        'bottom': '16px',
                        'right': '12px',
                        'left': '12px'
                    });
                } else {
                    $('#chat-ia-window').css({
                        'width': '400px',
                        'height': Math.min(600, windowHeight - 150) + 'px',
                        'top': 'auto',
                        'bottom': '90px',
                        'right': '20px',
                        'left': 'auto'
                    });
                }
                syncLauncherVisibility();
            }

            function syncLauncherVisibility() {
                var isMobile = $(window).width() < 500;
                var shouldHideLauncher = isMobile && isOpen;
                $('#chat-ia-container').css('display', shouldHideLauncher ? 'none' : 'block');
            }

            function getToken() {
                return fetch(generateTokenUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                }).then(function(response) {
                    if (!response.ok) {
                        throw new Error('Falha ao gerar token (' + response.status + ')');
                    }
                    return response.json();
                }).then(function(data) {
                    if (!data || !data.moodle_token) {
                        throw new Error('Resposta de token invalida.');
                    }
                    return {
                        moodleToken: data.moodle_token,
                        sessionId: typeof data.session_id === 'string' ? data.session_id : ''
                    };
                });
            }

            function postTokenToIframe(iframeEl, token) {
                if (!iframeEl || !iframeEl.contentWindow) {
                    return false;
                }
                try {
                    var targetOrigin = new URL(chatUrl).origin;
                    if (allowedOrigins.indexOf(targetOrigin) === -1) {
                        allowedOrigins.push(targetOrigin);
                    }
                    iframeEl.contentWindow.postMessage({
                        type: 'MOODLE_TOKEN',
                        token: token
                    }, targetOrigin);
                    return true;
                } catch (e) {
                    return false;
                }
            }

            function normalizeRoute(route) {
                if (!route || !chatUrl) {
                    return '';
                }

                try {
                    var base = new URL(chatUrl);
                    var parsed = new URL(String(route), base);
                    if (parsed.origin !== base.origin) {
                        return '';
                    }
                    return parsed.pathname + parsed.search + parsed.hash;
                } catch (e) {
                    return '';
                }
            }

            function loadPersistedChatRoute() {
                var stored = '';
                try {
                    stored = sessionStorage.getItem(latestChatRouteStorageKey);
                    if (typeof stored !== 'string') {
                        stored = '';
                    }
                } catch (e) {
                    stored = '';
                }

                if (!stored) {
                    try {
                        stored = localStorage.getItem(latestChatRouteStorageKey) || '';
                    } catch (e) {
                        stored = '';
                    }
                }

                return normalizeRoute(stored);
            }

            function loadPersistedChatSessionId() {
                var stored = '';
                try {
                    stored = sessionStorage.getItem(latestChatSessionStorageKey);
                    if (typeof stored !== 'string') {
                        stored = '';
                    }
                } catch (e) {
                    stored = '';
                }

                if (!stored) {
                    try {
                        stored = localStorage.getItem(latestChatSessionStorageKey) || '';
                    } catch (e) {
                        stored = '';
                    }
                }

                return stored;
            }

            function persistChatRoute(route, sessionId) {
                try {
                    if (!route) {
                        sessionStorage.removeItem(latestChatRouteStorageKey);
                    } else {
                        sessionStorage.setItem(latestChatRouteStorageKey, route);
                    }
                } catch (e) {}

                try {
                    if (!route) {
                        localStorage.removeItem(latestChatRouteStorageKey);
                    } else {
                        localStorage.setItem(latestChatRouteStorageKey, route);
                    }
                } catch (e) {}

                try {
                    if (!sessionId) {
                        sessionStorage.removeItem(latestChatSessionStorageKey);
                    } else {
                        sessionStorage.setItem(latestChatSessionStorageKey, sessionId);
                    }
                } catch (e) {}

                try {
                    if (!sessionId) {
                        localStorage.removeItem(latestChatSessionStorageKey);
                    } else {
                        localStorage.setItem(latestChatSessionStorageKey, sessionId);
                    }
                } catch (e) {}
            }

            function syncChatRouteWithSession(currentSessionId) {
                var persistedSessionId = loadPersistedChatSessionId();
                if (!currentSessionId) {
                    return;
                }
                if (persistedSessionId && persistedSessionId !== currentSessionId) {
                    latestChatRoute = '';
                    persistChatRoute('', currentSessionId);
                    return;
                }
                if (!persistedSessionId) {
                    persistChatRoute(latestChatRoute, currentSessionId);
                }
            }

            function buildIframeNavigationUrl() {
                if (!latestChatRoute) {
                    return chatUrl;
                }

                try {
                    var base = new URL(chatUrl);
                    var routeUrl = new URL(latestChatRoute, base);
                    if (routeUrl.origin !== base.origin) {
                        return chatUrl;
                    }
                    routeUrl.searchParams.delete('moodle_token');
                    return routeUrl.toString();
                } catch (e) {
                    return chatUrl;
                }
            }

            function buildExpandedUrl(token) {
                if (!latestChatRoute) {
                    return buildUrlWithToken(chatUrl, token);
                }

                try {
                    var base = new URL(chatUrl);
                    var expanded = new URL(latestChatRoute, base);
                    if (expanded.origin !== base.origin) {
                        return buildUrlWithToken(chatUrl, token);
                    }
                    expanded.searchParams.set('moodle_token', token);
                    return expanded.toString();
                } catch (e) {
                    return buildUrlWithToken(chatUrl, token);
                }
            }

            function notifyExpandToIframe(iframeEl, expandedUrl) {
                if (!iframeEl || !iframeEl.contentWindow || !chatUrl) {
                    return;
                }

                try {
                    var targetOrigin = new URL(chatUrl).origin;
                    iframeEl.contentWindow.postMessage({
                        type: 'MOODLE_CHAT_EXPAND_CLICKED',
                        expanded: true,
                        expandedUrl: expandedUrl
                    }, targetOrigin);
                    iframeEl.contentWindow.postMessage({
                        type: 'CHAT_EXPANDED',
                        ts: Date.now()
                    }, targetOrigin);
                } catch (e) {}
            }

            latestChatRoute = loadPersistedChatRoute();

            function closeImageLightbox() {
                $('#senai-chat-lightbox').remove();
                $('body').css('overflow', '');
            }

            function openImageLightbox(image) {
                var url = image && typeof image.url === 'string' ? image.url.trim() : '';
                if (!url) {
                    return;
                }
                var alt = image && typeof image.alt === 'string' ? image.alt : '';
                var title = image && typeof image.title === 'string' ? image.title : '';

                closeImageLightbox();
                $('body').css('overflow', 'hidden');

                $('body').append(
                    '<div id="senai-chat-lightbox" style="position:fixed;top:0;right:0;bottom:0;left:0;z-index:10001;background:rgba(17,24,39,.82);display:flex;align-items:center;justify-content:center;padding:24px;">' +
                        '<div style="position:relative;max-width:96vw;max-height:92vh;display:flex;flex-direction:column;gap:10px;">' +
                            '<button type="button" id="senai-chat-lightbox-close" aria-label="Fechar imagem" style="align-self:flex-end;background:#ffffff;color:#111827;border:none;border-radius:999px;padding:8px 14px;cursor:pointer;font-weight:600;">Fechar</button>' +
                            '<div style="background:#fff;border-radius:12px;padding:12px;box-shadow:0 20px 50px rgba(0,0,0,.35);">' +
                                '<img src="' + escapeHtml(url) + '" alt="' + escapeHtml(alt) + '" title="' + escapeHtml(title) + '" style="display:block;max-width:92vw;max-height:78vh;width:auto;height:auto;border-radius:8px;">' +
                            '</div>' +
                            (title ? '<div style="color:#fff;font-size:14px;line-height:1.4;text-align:center;">' + escapeHtml(title) + '</div>' : '') +
                        '</div>' +
                    '</div>'
                );

                $('#senai-chat-lightbox').on('click', function(e) {
                    if (e.target === this) {
                        closeImageLightbox();
                    }
                });
                $('#senai-chat-lightbox-close').on('click', closeImageLightbox);
            }

            function loadExternalChat(iframeEl, forceQuery) {
                if (!chatUrl) {
                    iframeEl.setAttribute('srcdoc', renderFrameError('react_app_url nao configurada no plugin.'));
                    return Promise.resolve();
                }

                return getToken().then(function(auth) {
                    syncChatRouteWithSession(auth.sessionId);
                    var useQuery = forceQuery || tokenTransport !== 'postmessage';
                    if (useQuery) {
                        iframeEl.removeAttribute('srcdoc');
                        iframeEl.setAttribute('src', buildExpandedUrl(auth.moodleToken));
                        return;
                    }

                    iframeEl.removeAttribute('srcdoc');
                    iframeEl.setAttribute('src', buildIframeNavigationUrl());
                    iframeEl.onload = function() {
                        var sent = postTokenToIframe(iframeEl, auth.moodleToken);
                        if (!sent) {
                            iframeEl.setAttribute('src', buildExpandedUrl(auth.moodleToken));
                        }
                        iframeEl.onload = null;
                    };
                }).catch(function(err) {
                    iframeEl.setAttribute('srcdoc', renderFrameError(err.message || 'Erro de autenticacao.'));
                });
            }

            window.addEventListener('message', function(event) {
                if (allowedOrigins.indexOf(event.origin) === -1) {
                    return;
                }

                var data = event.data || {};
                if (data.type === 'CHAT_ROUTE_UPDATE' && typeof data.route === 'string') {
                    latestChatRoute = normalizeRoute(data.route);
                    persistChatRoute(latestChatRoute, loadPersistedChatSessionId());
                    return;
                }
                if (data.type === 'CHAT_IMAGE_LIGHTBOX_OPEN' && data.image && typeof data.image === 'object') {
                    openImageLightbox(data.image);
                }
            });

            $('#btn-chat-ia').on('mouseenter', function() {
                if (!isOpen) {
                    $(this).css({
                        'transform': 'scale(1.1)',
                        'box-shadow': '0 6px 20px rgba(241,90,36,0.5)'
                    });
                    $('#chat-ia-tooltip').css('opacity', '1');
                }
            }).on('mouseleave', function() {
                $(this).css({
                    'transform': 'scale(1)',
                    'box-shadow': '0 4px 15px rgba(241,90,36,0.4)'
                });
                $('#chat-ia-tooltip').css('opacity', '0');
            });

            $('#btn-expand-chat, #btn-minimize-chat').on('mouseenter', function() {
                $(this).css('background', 'rgba(255,255,255,0.3)');
            }).on('mouseleave', function() {
                $(this).css('background', 'rgba(255,255,255,0.2)');
            });

            $('#btn-chat-ia').on('click', function() {
                if (isOpen) {
                    $('#chat-ia-window').css('display', 'none');
                    $(this).html(getLauncherRobotIcon());
                    isOpen = false;
                } else {
                    $('#chat-ia-window').css('display', 'flex');
                    $(this).text('✕');
                    if (!iframeLoaded) {
                        var iframeEl = document.getElementById('chat-ia-iframe');
                        loadExternalChat(iframeEl, false);
                        iframeLoaded = true;
                    }
                    isOpen = true;
                }
                $('#chat-ia-tooltip').css('opacity', '0');
                syncLauncherVisibility();
            });

            $('#btn-minimize-chat').on('click', function() {
                $('#chat-ia-window').css('display', 'none');
                $('#btn-chat-ia').html(getLauncherRobotIcon());
                isOpen = false;
                syncLauncherVisibility();
            });

            $('#btn-expand-chat').on('click', function() {
                if (!chatUrl) {
                    return;
                }
                getToken().then(function(auth) {
                    syncChatRouteWithSession(auth.sessionId);
                    var expandedUrl = buildExpandedUrl(auth.moodleToken);
                    var iframeEl = document.getElementById('chat-ia-iframe');
                    notifyExpandToIframe(iframeEl, expandedUrl);
                    window.open(expandedUrl, '_blank');
                }).catch(function() {
                    var iframeEl = document.getElementById('chat-ia-iframe');
                    if (iframeEl) {
                        iframeEl.setAttribute('srcdoc', renderFrameError('Falha ao abrir chat em nova aba.'));
                    }
                });
            });

            $(window).on('resize', adjustChatSize);
            adjustChatSize();
        }
    };
});
