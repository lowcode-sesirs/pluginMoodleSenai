define([], function () {
  return {
    init: function (cfg) {
      try {
        cfg = cfg || {};

        // Backend base (runtime)
        var fallbackApiBase = 'https://backend-311313028224.southamerica-east1.run.app/api';
        var apiBase = cfg.apiBaseUrl || window.__SENAI_API_BASE_URL__ || fallbackApiBase;
        if (!apiBase) { apiBase = fallbackApiBase; }
        window.__SENAI_API_BASE_URL__ = apiBase;

        var backendOrigin = '';
        try { backendOrigin = new URL(apiBase).origin; } catch (e) { backendOrigin = ''; }

        // Moodle user (runtime)
        var moodleUser = {
          userId: cfg.userId,
          userName: cfg.userName,
          userEmail: cfg.userEmail,
          fromMoodle: true
        };

        try {
          sessionStorage.setItem('moodle_user', JSON.stringify(moodleUser));
        } catch (e) {}

        window.__MOODLE_USER__ = moodleUser;
        window.__MOODLE_AUTHENTICATED__ = true;

        console.log('✅ Moodle user injetado:', moodleUser);
        console.log('🔧 Runtime API base:', apiBase);

        var originalFetch = window.fetch;

        window.fetch = function (input, init) {
          var url = (typeof input === 'string') ? input : (input && input.url ? input.url : '');
          var nextInit = init ? Object.assign({}, init) : {};
          var headers = new Headers(nextInit.headers || (init && init.headers) || undefined);

          // Intercepta handshake do Moodle (se o front tentar validar)
          if (url && url.indexOf('/moodle/session/handshake') !== -1) {
            console.log('🔐 Interceptando handshake do Moodle (já autenticado)');
            return Promise.resolve(new Response(JSON.stringify({
              ok: true,
              valid: true,
              user_id: moodleUser.userId,
              user_name: moodleUser.userName,
              user_email: moodleUser.userEmail
            }), { status: 200, headers: { 'Content-Type': 'application/json' } }));
          }

          // --- HOTFIX: stream_url relativo vindo do backend (ex.: /api/chat/stream/...) ---
          // Se a URL começar com /api/, sempre aponta para o backendOrigin (Cloud Run), nunca para o Moodle.
          var finalInput = input;
          var finalUrl = url;

          if (backendOrigin && finalUrl && finalUrl.indexOf('/api/') === 0) {
            var rewritten = backendOrigin + finalUrl;
            console.log('🔁 Reescrevendo URL relativa:', finalUrl, '->', rewritten);

            finalUrl = rewritten;
            if (typeof input === 'string') {
              finalInput = rewritten;
            } else if (input && input.url) {
              finalInput = new Request(rewritten, input);
            }
          }

          // Corrige endpoint legado /api/chat/save -> /api/chat/history (se ainda existir no bundle)
          if (finalUrl && finalUrl.indexOf('/api/chat/save') !== -1) {
            var fixedUrl = finalUrl.replace('/api/chat/save', '/api/chat/history');
            console.log('🔁 Reescrevendo endpoint save:', finalUrl, '->', fixedUrl);

            finalUrl = fixedUrl;
            if (typeof finalInput === 'string') {
              finalInput = fixedUrl;
            } else if (finalInput && finalInput.url) {
              finalInput = new Request(fixedUrl, finalInput);
            }
          }

          // Garante x-dev-user quando falar com o backend (ou quando reescreveu /api/)
          var isBackend = false;
          if (cfg.backendHost && finalUrl && finalUrl.indexOf(cfg.backendHost) !== -1) isBackend = true;
          if (backendOrigin && finalUrl && finalUrl.indexOf(backendOrigin) === 0) isBackend = true;

          if (isBackend) {
            var current = headers.get('x-dev-user');
            if (!current || current === '{{x-dev-user}}' || current === 'undefined' || current === 'guest') {
              headers.set('x-dev-user', String(moodleUser.userEmail));
              console.log('🔧 Ajustando x-dev-user:', moodleUser.userEmail);
            }
          }

          nextInit.headers = headers;

          var p = originalFetch.call(this, finalInput, nextInit);

          // Captura/propaga session_id atual para permitir "expandir" na mesma conversa
          try {
            var method = (nextInit && nextInit.method) ? String(nextInit.method).toUpperCase()
              : (input && input.method ? String(input.method).toUpperCase() : 'GET');
            var u = finalUrl || url;

            // Se a URL já contém session id (history/message), salva imediatamente
            try {
              var mh = u && u.match(/\/api\/chat\/history\/([^/?#]+)/);
              if (mh && mh[1]) { localStorage.setItem('senai_current_session_id', mh[1]); }
              var mm = u && u.match(/\/api\/chat\/([^/?#]+)\/message/);
              if (mm && mm[1]) { localStorage.setItem('senai_current_session_id', mm[1]); }
            } catch (e) {}

            // Se for startChat (POST /api/chat), lê o JSON para pegar session_id
            if (method === 'POST' && u && u.indexOf('/api/chat') !== -1 && u.indexOf('/message') === -1) {
              if (p && p.then) {
                p.then(function(resp) {
                  try {
                    if (!resp || !resp.clone) return;
                    resp.clone().json().then(function(data) {
                      try {
                        if (data && data.session_id) {
                          localStorage.setItem('senai_current_session_id', data.session_id);
                        }
                      } catch (e) {}
                    }).catch(function(){});
                  } catch (e) {}
                });
              }
            }
          } catch (e) {}

          return p;
        };

        console.log('✅ Override do fetch ativado');
      } catch (e) {
        console.error('❌ Erro no integration.init:', e);
      }
    }
  };
});
