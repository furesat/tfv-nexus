import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { test } from 'node:test';
import { Miniflare, convertV4MiniflareOptions } from 'miniflare';

const origin = 'https://andromeda.example';
const callback = 'https://chatgpt.com/connector_platform_oauth_redirect';
const ownerId = '197773282';
const scope = 'images:generate';
const verifier = 'test-code-verifier-for-sha256-andromeda-image-engine';
const pkce = value => createHash('sha256').update(value).digest('base64url');
const png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+Xl5sAAAAASUVORK5CYII=';

test('Worker OAuth and authenticated MCP integration', async t => {
  let allowOwner = true;
  let upstreamChallenge;
  const mf = new Miniflare(convertV4MiniflareOptions({
    workers: [
      {
        name: 'andromeda',
        modules: true,
        scriptPath: '.wrangler/dry-run/index.js',
        compatibilityDate: '2026-11-24',
        bindings: { ORIGIN: origin, GITHUB_OWNER_ID: ownerId, GITHUB_CLIENT_ID: 'local-client', GITHUB_CLIENT_SECRET: 'local-secret', WORKERS_FREE_PLAN_CONFIRMED: 'yes' },
        kvNamespaces: ['OAUTH_KV'],
        durableObjects: { BUDGET: { className: 'Budget', useSQLite: true } },
        serviceBindings: { AI: 'ai-fixture' },
        outboundService: async request => {
          if (request.url === 'https://github.com/login/oauth/access_token') {
            const body = new URLSearchParams(await request.text());
            assert.equal(body.get('client_secret'), 'local-secret');
            assert.equal(body.get('redirect_uri'), origin + '/github/callback');
            assert.equal(pkce(body.get('code_verifier')), upstreamChallenge);
            return Response.json({ access_token: 'local-github-token' });
          }
          if (request.url === 'https://api.github.com/user') {
            assert.equal(request.headers.get('authorization'), 'Bearer local-github-token');
            return Response.json({ id: allowOwner ? Number(ownerId) : 1001 });
          }
          return new Response('Unmatched outbound call', { status: 503 });
        },
      },
      {
        name: 'ai-fixture',
        compatibilityDate: '2026-11-24',
        modules: true,
        script: `import { WorkerEntrypoint } from 'cloudflare:workers';
export default class extends WorkerEntrypoint {
  async run(model, input) {
    const form = await new Response(input.multipart.body, {headers:{'Content-Type':input.multipart.contentType}}).formData();
    if (model !== '@cf/black-forest-labs/flux-2-klein-4b' || form.get('width') !== '512' ||
        form.get('height') !== '512' || form.get('seed') !== '17') throw new Error('Bad model or dimensions');
    const prompt = form.get('prompt');
    const count = [...form.keys()].filter(key => key.startsWith('input_image_')).length;
    if (count !== ['test-generate','test-edit','test-reference'].indexOf(prompt)) throw new Error('Bad references');
    if (count && form.get('input_image_0').type !== 'image/png') throw new Error('Bad reference type');
    return { image: '${png}' };
  }
}`,
      },
    ],
  }));
  t.after(() => mf.dispose());
  const call = (path, init) => mf.dispatchFetch(origin + path, { ...init, redirect: 'manual' });
  const json = body => ({ method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body) });
  const tokenForm = body => ({ method: 'POST', body: new URLSearchParams(body) });
  const postMcp = (method, params, accessToken) => {
    const init = json({ jsonrpc: '2.0', id: 1, method, params });
    if (accessToken) init.headers.Authorization = 'Bearer ' + accessToken;
    return call('/mcp', init);
  };

  await t.test('rejects anonymous MCP and advertises resource, DCR, and PKCE', async () => {
    const anonymous = await postMcp('tools/list');
    assert.equal(anonymous.status, 401);
    assert.match(anonymous.headers.get('www-authenticate'), /oauth-protected-resource\/mcp/);
    assert.equal((await call('/mcp/assets/00000000-0000-4000-8000-000000000000')).status, 401);
    const resource = await (await call('/.well-known/oauth-protected-resource/mcp')).json();
    assert.equal(resource.resource, origin + '/mcp');
    assert.deepEqual(resource.authorization_servers, [origin]);
    const issuer = await (await call('/.well-known/oauth-authorization-server')).json();
    assert.equal(issuer.registration_endpoint, origin + '/register');
    assert.equal(issuer.authorization_endpoint, origin + '/authorize');
    assert.deepEqual(issuer.code_challenge_methods_supported, ['S256']);
    assert.ok(issuer.grant_types_supported.includes('refresh_token'));
  });

  await t.test('serializes concurrent reservations and enforces the free cutoff', async () => {
    const { BUDGET } = await mf.getBindings('andromeda');
    const budget = BUDGET.getByName('test-budget');
    const burst = await Promise.all(Array.from({ length: 8 }, () => budget.reserve(27, true)));
    assert.equal(burst.filter(result => result === 'ok').length, 3);
    assert.equal(burst.filter(result => result === 'rate').length, 5);
    assert.equal(await budget.reserve(8_000, false), 'quota');
    await budget.stop();
    assert.equal(await budget.reserve(27, false), 'quota');
  });

  let clientId;
  await t.test('registers a public ChatGPT client and rejects callback lookalikes', async () => {
    const options = {
      client_name: 'ChatGPT Test',
      redirect_uris: [callback],
      grant_types: ['authorization_code', 'refresh_token'],
      token_endpoint_auth_method: 'none',
    };
    const invalid = await call('/register', json({ ...options, redirect_uris: [callback.replace('chatgpt.com', 'chatgpt.com.example')] }));
    assert.equal(invalid.status, 400);
    const callbackSpecific = await call('/register', json({
      ...options, redirect_uris: ['https://chatgpt.com/connector/oauth/test_callback'],
    }));
    assert.equal(callbackSpecific.status, 201);
    const created = await call('/register', json(options));
    assert.equal(created.status, 201, await created.clone().text());
    ({ client_id: clientId } = await created.json());
    assert.ok(clientId);
  });

  function authorize(method = 'S256') {
    return call('/authorize?' + new URLSearchParams({
      response_type: 'code', client_id: clientId, redirect_uri: callback,
      scope, code_challenge_method: method, code_challenge: pkce(verifier),
      resource: origin + '/mcp', state: 'client-state-fixture',
    }));
  }

  async function githubRoundTrip() {
    const consent = await authorize();
    assert.equal(consent.status, 200, await consent.clone().text());
    assert.equal(consent.headers.get('referrer-policy'), 'same-origin');
    const csp = consent.headers.get('content-security-policy').split('; ');
    assert.ok(csp.includes("frame-ancestors 'none'"));
    assert.ok(csp.includes("form-action 'self' https://github.com/login/oauth/authorize https://chatgpt.com/connector_platform_oauth_redirect https://chatgpt.com/connector/oauth/"));
    const handle = (await consent.text()).match(/name="handle" value="([^"]+)"/)[1];
    const body = { handle, decision: 'allow' };
    assert.equal((await call('/authorize', tokenForm(body))).status, 403);
    assert.equal((await call('/authorize', {
      ...tokenForm(body), headers: { Origin: 'null' },
    })).status, 403);
    const consentCookie = consent.headers.getSetCookie().find(cookie => cookie.startsWith('__Host-oauth-consent')).split(';')[0];
    const outgoing = await call('/authorize', {
      ...tokenForm(body), headers: { Origin: origin, Cookie: consentCookie },
    });
    assert.equal(outgoing.status, 302, await outgoing.clone().text());
    const upstream = new URL(outgoing.headers.get('location'));
    assert.equal(upstream.hostname, 'github.com');
    upstreamChallenge = upstream.searchParams.get('code_challenge');
    assert.equal(upstream.searchParams.get('code_challenge_method'), 'S256');
    const cookie = outgoing.headers.getSetCookie().find(value => value.startsWith('__Host-oauth-upstream')).split(';')[0];
    const result = await call('/github/callback?' + new URLSearchParams({
      state: upstream.searchParams.get('state'), code: 'local-github-code',
    }), { headers: { Cookie: cookie } });
    assert.equal(result.status, 302, await result.clone().text());
    return new URL(result.headers.get('location'));
  }

  let token;
  await t.test('enforces S256 and numeric owner ID, then issues and refreshes an owner token', async () => {
    assert.equal((await authorize('plain')).status, 400);
    allowOwner = false;
    const denied = await githubRoundTrip();
    assert.equal(denied.searchParams.get('error'), 'access_denied');
    assert.equal(denied.searchParams.has('code'), false);
    allowOwner = true;
    const approved = await githubRoundTrip();
    assert.equal(approved.origin + approved.pathname, callback);
    assert.equal(approved.searchParams.get('state'), 'client-state-fixture');
    assert.equal(approved.searchParams.get('iss'), origin);
    const exchange = {
      grant_type: 'authorization_code', client_id: clientId, redirect_uri: callback,
      code: approved.searchParams.get('code'), resource: origin + '/mcp', code_verifier: verifier,
    };
    assert.equal((await call('/token', tokenForm({ ...exchange, code_verifier: 'a'.repeat(43) }))).status, 400);
    const issued = await call('/token', tokenForm(exchange));
    assert.equal(issued.status, 200, await issued.clone().text());
    const first = await issued.json();
    assert.ok(first.access_token);
    assert.ok(first.refresh_token);
    const refreshed = await call('/token', tokenForm({
      grant_type: 'refresh_token', client_id: clientId,
      refresh_token: first.refresh_token, resource: origin + '/mcp',
    }));
    assert.equal(refreshed.status, 200, await refreshed.clone().text());
    token = (await refreshed.json()).access_token;
    assert.ok(token);
  });

  await t.test('discovers and calls all three tools then reads the private image asset', async () => {
    assert.ok(token, 'requires completed OAuth and refresh');
    const init = await postMcp('initialize', { protocolVersion: '2025-11-25' }, token);
    assert.equal((await init.json()).result.protocolVersion, '2025-11-25');
    const listing = await postMcp('tools/list', {}, token);
    const descriptors = (await listing.json()).result.tools;
    assert.deepEqual(descriptors.map(tool => tool.name),
      ['generate_image', 'edit_image', 'generate_from_reference', 'view_image']);
    const widgetUri = descriptors[0]._meta.ui.resourceUri;
    for (const tool of descriptors) {
      assert.equal(tool._meta.ui.resourceUri, widgetUri);
      assert.equal(tool.outputSchema.properties.filename.type, 'string');
    }
    assert.equal((await postMcp('resources/read', { uri: widgetUri })).status, 401);
    const template = (await (await postMcp('resources/read', { uri: widgetUri }, token)).json()).result.contents[0];
    assert.equal(template.mimeType, 'text/html;profile=mcp-app');
    assert.match(template.text, /Download original/);

    let original;
    for (const [name, prompt, count] of [
      ['generate_image', 'test-generate', 0], ['edit_image', 'test-edit', 1],
      ['generate_from_reference', 'test-reference', 2],
    ]) {
      const args = { prompt, width: 512, height: 512, seed: 17 };
      if (count) args.reference_images = Array(count).fill('data:image/png;base64,' + png);
      if (count === 2) args.reference_images[0] = original.referenceId;
      const response = await postMcp('tools/call', { name, arguments: args }, token);
      assert.equal(response.status, 200);
      const { result } = await response.json();
      assert.deepEqual(result.content[0], { type: 'image', mimeType: 'image/png', data: png });
      if (!count) original = result.structuredContent;
      const uri = result.structuredContent.downloadUrl;
      assert.ok(uri);
      const resource = await postMcp('resources/read', { uri }, token);
      assert.equal((await resource.json()).result.contents[0].blob, png);
      const download = await call(new URL(uri).pathname, { headers: { Authorization: 'Bearer ' + token } });
      assert.equal(download.status, 200);
      assert.equal(download.headers.get('content-type'), 'image/png');
      assert.equal(Buffer.from(await download.arrayBuffer()).toString('base64'), png);
    }
    const throttled = await postMcp('tools/call', { name: 'generate_image', arguments: { prompt: 'test-generate' } }, token);
    assert.match((await throttled.json()).result.content[0].text, /Rate limit reached/);
    const view = await postMcp('tools/call', { name: 'view_image', arguments: { asset_id: original.assetId } }, token);
    const viewed = (await view.json()).result;
    assert.deepEqual(viewed.structuredContent, original);
    assert.equal(viewed.content[0].data, png);
    const missing = await postMcp('tools/call', {
      name: 'view_image', arguments: { asset_id: '00000000-0000-4000-8000-000000000000' },
    }, token);
    assert.equal((await missing.json()).result.isError, true);
  });
});
