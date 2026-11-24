import { AuthorizationError, authorizationErrorRedirect } from '@cloudflare/workers-oauth-provider';

export const SCOPE = 'images:generate';
const escape = value => value.replace(/[&<>"']/g, ch => '&#' + ch.charCodeAt(0) + ';');

export function allowedRedirect(value) {
  return typeof value === 'string' &&
    /^https:\/\/chatgpt\.com\/(?:connector_platform_oauth_redirect|connector\/oauth\/[A-Za-z0-9_-]{1,128})$/.test(value);
}

async function s256(value) {
  const digest = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(value));
  return new Uint8Array(digest).toBase64({ alphabet: 'base64url', omitPadding: true });
}

function noStore(message, status) {
  return new Response(message, { status, headers: { 'Cache-Control': 'no-store', 'Referrer-Policy': 'no-referrer' } });
}

function redirect(headers, location) {
  headers.set('Location', location);
  headers.set('Referrer-Policy', 'no-referrer');
  return new Response(null, { status: 302, headers });
}

export const identity = {
  async fetch(request, env) {
    const url = new URL(request.url);
    const oauth = env.OAUTH_PROVIDER;
    const callback = env.ORIGIN + '/github/callback';

    try {
      if (url.pathname === '/authorize' && request.method === 'GET') {
        if (url.searchParams.get('code_challenge_method') !== 'S256' ||
            !/^[A-Za-z0-9_-]{43}$/.test(url.searchParams.get('code_challenge') ?? '')) {
          return noStore('OAuth authorization requires PKCE S256.', 400);
        }
        const auth = await oauth.parseAuthRequest(request);
        if (!allowedRedirect(auth.redirectUri)) return noStore('OAuth redirect is not allowed.', 400);
        const details = await oauth.describeConsent(auth);
        const consent = await oauth.beginConsent(auth);
        consent.headers.set('Content-Type', 'text/html; charset=utf-8');
        // Chromium sends Origin: null on form navigations under no-referrer.
        consent.headers.set('Referrer-Policy', 'same-origin');
        // Chromium applies form-action to the OAuth redirects as well as the POST.
        consent.headers.set('Content-Security-Policy', [
          "default-src 'none'",
          "frame-ancestors 'none'",
          "form-action 'self' https://github.com/login/oauth/authorize https://chatgpt.com/connector_platform_oauth_redirect https://chatgpt.com/connector/oauth/",
          "base-uri 'none'",
        ].join('; '));
        return new Response(`<!doctype html>
<meta charset="utf-8">
<title>Authorize Image Engine</title>
<h1>Authorize ${escape(details.clientName)}</h1>
<p>Allow generation, image edits, and access to generated assets. The client will receive access at ${escape(details.redirectHost)}.</p>
<p>Scopes: ${SCOPE}, offline_access.</p>
<form method="post" action="/authorize">
<input type="hidden" name="handle" value="${escape(consent.handle)}">
<button name="decision" value="allow">Continue with GitHub</button>
<button name="decision" value="deny">Deny</button>
</form>`, { headers: consent.headers });
      }

      if (url.pathname === '/authorize' && request.method === 'POST') {
        if (request.headers.get('Origin') !== env.ORIGIN) return noStore('Invalid consent origin.', 403);
        const form = await request.formData();
        const handle = String(form.get('handle') ?? '');
        if (form.get('decision') !== 'allow') {
          const denied = await oauth.denyConsent(request, handle);
          return new Response(null, { status: 302, headers: denied.headers });
        }
        const approved = await oauth.approveConsent(request, handle, { scope: [SCOPE, 'offline_access'] });
        const verifier = crypto.randomUUID() + crypto.randomUUID();
        const upstream = await oauth.beginUpstream(approved.request, { data: { verifier }, headers: approved.headers });
        const github = new URL('https://github.com/login/oauth/authorize');
        github.search = new URLSearchParams({
          client_id: env.GITHUB_CLIENT_ID, redirect_uri: callback, scope: 'read:user',
          state: upstream.state, code_challenge: await s256(verifier), code_challenge_method: 'S256',
        }).toString();
        return redirect(upstream.headers, github.href);
      }

      if (url.pathname === '/github/callback' && request.method === 'GET') {
        const { request: original, data, headers } = await oauth.finishUpstream(request);
        const code = url.searchParams.get('code');
        if (!code || url.searchParams.has('error')) {
          return redirect(headers, authorizationErrorRedirect(original, 'access_denied'));
        }
        const tokenResponse = await fetch('https://github.com/login/oauth/access_token', {
          method: 'POST', redirect: 'manual',
          headers: { Accept: 'application/json' },
          body: new URLSearchParams({
            client_id: env.GITHUB_CLIENT_ID, client_secret: env.GITHUB_CLIENT_SECRET,
            code, redirect_uri: callback, code_verifier: data.verifier,
          }),
        });
        if (!tokenResponse.ok) return noStore('GitHub sign-in is temporarily unavailable.', 502);
        const token = await tokenResponse.json();
        if (typeof token.access_token !== 'string') {
          return redirect(headers, authorizationErrorRedirect(original, 'access_denied'));
        }
        const userResponse = await fetch('https://api.github.com/user', {
          redirect: 'manual',
          headers: { Authorization: 'Bearer ' + token.access_token, Accept: 'application/vnd.github+json', 'User-Agent': 'ANDROMEDA-Image-Engine' },
        });
        if (!userResponse.ok) return noStore('GitHub identity could not be verified.', 502);
        const user = await userResponse.json();
        if (!env.GITHUB_OWNER_ID || String(user.id) !== env.GITHUB_OWNER_ID) {
          return redirect(headers, authorizationErrorRedirect(original, 'access_denied'));
        }
        const { redirectTo } = await oauth.completeAuthorization({
          request: original, userId: env.GITHUB_OWNER_ID,
          props: { githubId: env.GITHUB_OWNER_ID },
          metadata: { label: 'ANDROMEDA Image Engine' },
          scope: original.scope,
        });
        return redirect(headers, redirectTo);
      }

      return noStore('Not found.', 404);
    } catch (error) {
      if (error instanceof AuthorizationError) return noStore('This OAuth request is invalid or expired. Start again in ChatGPT.', 400);
      return noStore('Authorization is temporarily unavailable.', 503);
    }
  },
};
