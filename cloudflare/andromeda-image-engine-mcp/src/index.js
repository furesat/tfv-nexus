import OAuthProvider, { insufficientScope } from '@cloudflare/workers-oauth-provider';
import { identity, allowedRedirect, SCOPE } from './oauth.js';
import { generate, dimensions, MODEL, MAX_IMAGE, tools, fail } from './images.js';
import { widget, widgetResource, outputSchema } from './image-ui.js';
export { Budget } from './budget.js';

const noStore = { 'Cache-Control': 'no-store', 'X-Content-Type-Options': 'nosniff' };
const resource = env => env.ORIGIN + '/mcp';
const protocols = ['2025-11-25', '2025-06-18', '2025-03-26'];
const assetPath = /^\/mcp\/assets\/([a-f0-9-]{36})$/;
const viewTool = {
  name: 'view_image',
  description: 'View or download a previously generated private image using its assetId. This does not generate an image or consume inference quota.',
  inputSchema: {
    type: 'object',
    properties: { asset_id: { type: 'string', description: 'The assetId from an earlier result, or the final UUID segment of its downloadUrl.' } },
    required: ['asset_id'],
    additionalProperties: false,
  },
  annotations: { readOnlyHint: true, openWorldHint: false },
};

const toolDescriptors = [...tools, viewTool].map(tool => ({
  ...tool,
  outputSchema,
  _meta: {
    ui: { resourceUri: widget.uri },
    'openai/outputTemplate': widget.uri,
    'openai/widgetAccessible': true,
    securitySchemes: [{ type: 'oauth2', scopes: [SCOPE] }],
  },
}));

function rpc(id, result) {
  return Response.json({ jsonrpc: '2.0', id, result }, { headers: noStore });
}

function rpcError(id, code, message, status = 200) {
  return Response.json({ jsonrpc: '2.0', id, error: { code, message } }, { status, headers: noStore });
}

async function requestJson(request) {
  const reader = request.body?.getReader();
  if (!reader) throw fail('Request body is required.');
  const limit = 6_000_000;
  const chunks = [];
  let size = 0;
  for (;;) {
    const { done, value } = await reader.read();
    if (done) break;
    size += value.length;
    if (size > limit) {
      await reader.cancel();
      throw fail('MCP request is too large.', 413);
    }
    chunks.push(value);
  }
  return new Response(new Blob(chunks)).json();
}

async function asset(env, uid, path) {
  const id = assetPath.exec(path)?.[1];
  return id && env.OAUTH_KV.getWithMetadata('asset:' + uid + ':' + id, 'arrayBuffer');
}

function imageResult(env, { data, bytes, mimeType, width, height }, assetId) {
  const filename = 'andromeda.' + (mimeType === 'image/png' ? 'png' : 'jpg');
  const content = [{ type: 'image', data, mimeType }];
  const metadata = { filename, mimeType, width, height, model: MODEL };
  if (assetId) {
    metadata.assetId = assetId;
    metadata.downloadUrl = resource(env) + '/assets/' + assetId;
    if (width <= 512 && height <= 512 && bytes.length <= MAX_IMAGE) {
      metadata.referenceId = 'andromeda-asset:' + assetId;
    }
    content.push({ type: 'resource_link', name: filename, uri: metadata.downloadUrl, mimeType });
  }
  return { content, structuredContent: metadata };
}

const api = {
  async fetch(request, env, ctx) {
    if (ctx.props?.githubId !== env.GITHUB_OWNER_ID || !env.GITHUB_OWNER_ID) {
      return new Response('Owner authorization required.', { status: 403, headers: noStore });
    }
    if (!ctx.auth.scope.includes(SCOPE)) return insufficientScope(ctx.auth, [SCOPE]);
    const path = new URL(request.url).pathname;
    if (assetPath.test(path) && request.method === 'GET') {
      const entry = await asset(env, ctx.props.githubId, path);
      if (!entry?.value) return new Response('Image unavailable or expired.', { status: 404, headers: noStore });
      return new Response(entry.value, { headers: {
        ...noStore, 'Content-Type': entry.metadata.mimeType,
        'Content-Disposition': 'attachment; filename="' + entry.metadata.filename + '"',
        'Content-Security-Policy': "default-src 'none'",
      } });
    }
    if (path !== '/mcp') return new Response('Not found.', { status: 404, headers: noStore });
    if (request.method !== 'POST') return new Response(null, { status: 405, headers: { ...noStore, Allow: 'POST' } });

    let message;
    try {
      message = await requestJson(request);
    } catch (error) {
      return rpcError(null, -32700, error.status === 413 ? error.message : 'Invalid JSON.', error.status ?? 400);
    }
    const id = message?.id ?? null;
    if (message?.jsonrpc !== '2.0' || typeof message.method !== 'string') return rpcError(id, -32600, 'Invalid request.');
    if (message.id === undefined) return new Response(null, { status: 202, headers: noStore });

    switch (message.method) {
      case 'initialize':
        return rpc(id, {
          protocolVersion: protocols.includes(message.params?.protocolVersion) ? message.params.protocolVersion : protocols[0],
          capabilities: { tools: {}, resources: {} },
          serverInfo: { name: 'ANDROMEDA Image Engine', version: '1.0.0' },
        });
      case 'server/discover':
        return rpc(id, { supportedVersions: ['2026-07-28'], capabilities: { tools: {}, resources: {} } });
      case 'ping':
        return rpc(id, {});
      case 'tools/list':
        return rpc(id, { tools: toolDescriptors });
      case 'resources/list':
        return rpc(id, { resources: [widget] });
      case 'resources/templates/list':
        return rpc(id, { resourceTemplates: [] });
      case 'resources/read': {
        const uri = message.params?.uri;
        if (uri === widget.uri) return rpc(id, { contents: [widgetResource()] });
        if (typeof uri !== 'string' || !uri.startsWith(env.ORIGIN + '/mcp/assets/')) {
          return rpcError(id, -32002, 'Image unavailable or expired.');
        }
        const entry = await asset(env, ctx.props.githubId, uri.slice(env.ORIGIN.length));
        if (!entry?.value) return rpcError(id, -32002, 'Image unavailable or expired.');
        return rpc(id, { contents: [{ uri, mimeType: entry.metadata.mimeType, blob: new Uint8Array(entry.value).toBase64() }] });
      }
      case 'tools/call':
        try {
          if (message.params?.name === 'view_image') {
            const assetId = message.params.arguments?.asset_id;
            const entry = typeof assetId === 'string' && await asset(env, ctx.props.githubId, '/mcp/assets/' + assetId);
            if (!entry?.value) throw fail('Image unavailable or expired.', 404);
            const bytes = new Uint8Array(entry.value);
            const mimeType = entry.metadata.mimeType;
            const [width, height] = dimensions(bytes, mimeType);
            return rpc(id, imageResult(env, { bytes, data: bytes.toBase64(), mimeType, width, height }, assetId));
          }
          const image = await generate(
            message.params?.name, message.params?.arguments, env,
            assetId => asset(env, ctx.props.githubId, '/mcp/assets/' + assetId),
          );
          const { bytes, mimeType } = image;
          const filename = 'andromeda.' + (mimeType === 'image/png' ? 'png' : 'jpg');
          const assetId = crypto.randomUUID();
          try {
            await env.OAUTH_KV.put('asset:' + ctx.props.githubId + ':' + assetId, bytes, {
              metadata: { filename, mimeType }, expirationTtl: 86_400,
            });
          } catch {
            const result = imageResult(env, image);
            result.content.push({ type: 'text', text: 'The image could not be stored. Save the original bytes from the preview.' });
            return rpc(id, result);
          }
          return rpc(id, imageResult(env, image, assetId));
        } catch (error) {
          return rpc(id, { isError: true, content: [{ type: 'text', text: error.status ? error.message : 'Image generation is temporarily unavailable.' }] });
        }
      default:
        return rpcError(id, -32601, 'Method not found.');
    }
  },
};

export default {
  fetch(request, env, ctx) {
    const origin = new URL(request.url).origin;
    if (origin !== env.ORIGIN) return new Response('Wrong server origin.', { status: 421, headers: noStore });
    if (!env.GITHUB_CLIENT_ID || !env.GITHUB_CLIENT_SECRET || !env.GITHUB_OWNER_ID ||
        (origin.startsWith('https:') && env.WORKERS_FREE_PLAN_CONFIRMED !== 'yes')) {
      return new Response('Worker setup is incomplete.', { status: 503, headers: noStore });
    }

    const provider = new OAuthProvider({
      apiRoute: '/mcp',
      apiHandler: api,
      defaultHandler: identity,
      authorizeEndpoint: '/authorize',
      tokenEndpoint: '/token',
      clientRegistrationEndpoint: '/register',
      accessTokenTTL: 3600,
      refreshTokenTTL: 30 * 86_400,
      scopesSupported: [SCOPE, 'offline_access'],
      requiredScopes: [SCOPE],
      resourceMetadata: {
        resource: resource(env), authorization_servers: [env.ORIGIN],
        bearer_methods_supported: ['header'], resource_name: 'ANDROMEDA Image Engine',
      },
      async clientRegistrationCallback({ clientMetadata }) {
        const redirects = clientMetadata.redirect_uris;
        if (!Array.isArray(redirects) || redirects.length < 1 || redirects.length > 3 || !redirects.every(allowedRedirect)) {
          return { code: 'invalid_redirect_uri', description: 'Use the HTTPS ChatGPT OAuth redirect URI.' };
        }
        if (!await env.BUDGET.getByName('image-engine').reserveRegistration()) {
          return { code: 'access_denied', status: 429, description: 'Client registration rate limit reached.' };
        }
      },
    });
    return provider.fetch(request, env, ctx);
  },
};
