# local_senai_chat_nova_url - Moodle launcher for external React chat

This plugin no longer serves a local React bundle. It is now a Moodle launcher that:

1. renders the floating chat button;
2. generates short-lived `moodle_token` JWT for logged users;
3. opens the external React app in an iframe.

## Architecture

1. User clicks floating button (`amd/src/handshake.js`).
2. Frontend calls `GET /local/senai_chat_nova_url/ajax/generate_token.php`.
3. Plugin validates Moodle session via `require_login()`.
4. Plugin returns:

```json
{
  "moodle_token": "<jwt>",
  "expires_in": 120,
  "token_type": "Bearer"
}
```

5. Iframe opens external React app URL:
- query mode: `https://chat.example.com/?moodle_token=...`
- postMessage mode: send `{type:"MOODLE_TOKEN", token:"..."}` after iframe load.

## Moodle plugin settings

Go to `Site administration > Plugins > Local plugins > SEN.Ai Chat`.

### Runtime / iframe

1. `react_app_url`: external React app URL (required).
2. `allowed_iframe_origins`: optional allowed origins list (line or comma separated).
3. `token_transport`:
- `query` (migration-safe default)
- `postmessage` (recommended)

### JWT

1. `jwt_alg`: `HS256` or `RS256`.
2. `jwt_hs256_secret`: required for HS256.
3. `jwt_rs256_private_key`: required for RS256 (PEM private key).
4. `jwt_audience`: `aud` claim expected by backend.
5. `jwt_ttl_seconds`: token TTL in seconds (plugin enforces 60-180).

## Environment-specific config (optional via config.php)

You can override settings per environment without changing plugin DB settings:

```php
$CFG->local_senai_chat_nova_url_react_app_url = 'https://chat.example.com/';
$CFG->local_senai_chat_nova_url_allowed_iframe_origins = "https://chat.example.com\nhttps://chat-staging.example.com";
$CFG->local_senai_chat_nova_url_token_transport = 'postmessage';

$CFG->local_senai_chat_nova_url_jwt_alg = 'HS256';
$CFG->local_senai_chat_nova_url_jwt_hs256_secret = 'CHANGE_ME';
$CFG->local_senai_chat_nova_url_jwt_audience = 'senai-chat';
$CFG->local_senai_chat_nova_url_jwt_ttl_seconds = 120;
```

For RS256:

```php
$CFG->local_senai_chat_nova_url_jwt_alg = 'RS256';
$CFG->local_senai_chat_nova_url_jwt_rs256_private_key = "-----BEGIN PRIVATE KEY-----\n...\n-----END PRIVATE KEY-----";
```

## Staging validation checklist

1. Configure `react_app_url`.
2. Configure JWT algorithm + key/secret.
3. Purge Moodle caches.
4. Open any Moodle page and click floating chat button.
5. Confirm request `ajax/generate_token.php` returns 200 for logged users.
6. Confirm iframe origin is external React host.
7. Confirm chat endpoints work end-to-end against backend auth (`/auth/moodle/exchange` and protected `/chat/*`).
8. Confirm guest or logged-out access to token endpoint is denied.

## Troubleshooting

### Iframe blocked

1. React hosting must allow Moodle domain in CSP `frame-ancestors`.
2. Do not send `X-Frame-Options: DENY` for chat pages.

### Token exchange fails

1. Verify backend JWT validation algorithm matches plugin setting (`HS256` or `RS256`).
2. Verify issuer/audience values expected by backend.
3. Verify server clocks are synchronized (short TTL).

### CORS

Token generation is same-origin (Moodle page -> Moodle endpoint), so CORS is usually not needed there.
If backend performs cross-origin checks for exchange/chat, allow the React app origin.
