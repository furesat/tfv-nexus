import { App } from '@modelcontextprotocol/ext-apps';

const app = new App({ name: 'ANDROMEDA Image', version: '1.0.0' });
const preview = document.getElementById('preview');
const dimensions = document.getElementById('dimensions');
const status = document.getElementById('status');
const download = document.getElementById('download');
const reference = document.getElementById('reference');
const prompt = document.getElementById('prompt');
let current;
let renderVersion = 0;

async function render(result) {
  const version = ++renderVersion;
  if (result?.isError) {
    status.textContent = result.content?.find(item => item.type === 'text')?.text ?? 'Image generation failed.';
    return;
  }
  const metadata = result?.structuredContent;
  if (!metadata) return;
  let data = result.content?.find(item => item.type === 'image' && item.mimeType === metadata.mimeType)?.data;
  if (!data && metadata.downloadUrl) {
    const stored = await app.readServerResource({ uri: metadata.downloadUrl });
    data = stored.contents.find(item => item.mimeType === metadata.mimeType)?.blob;
  }
  if (version !== renderVersion) return;
  if (!data || !['image/png', 'image/jpeg'].includes(metadata.mimeType)) {
    status.textContent = 'The image bytes are unavailable.';
    return;
  }
  current = { ...metadata, data, source: 'data:' + metadata.mimeType + ';base64,' + data };
  preview.src = current.source;
  preview.hidden = false;
  dimensions.textContent = metadata.width + ' × ' + metadata.height + ' · FLUX.2 Klein 4B';
  dimensions.hidden = download.hidden = reference.hidden = false;
  status.textContent = '';
}

function showResult(result) {
  render(result).catch(() => { status.textContent = 'The image preview could not be loaded.'; });
}

app.ontoolresult = showResult;
window.addEventListener('openai:set_globals', event => {
  const meta = event.detail?.globals?.toolResponseMetadata;
  const result = meta?.mcp_tool_result ?? meta?.call_tool_result;
  if (result?.structuredContent) showResult(result);
});

download.addEventListener('click', async () => {
  if (!current) return;
  const { filename, mimeType, data } = current;
  download.disabled = true;
  try {
    if (!app.getHostCapabilities()?.downloadFile) throw new Error('Host downloads unavailable');
    const result = await app.downloadFile({
      contents: [{ type: 'resource', resource: { uri: 'file:///' + encodeURIComponent(filename), mimeType, blob: data } }],
    });
    if (result.isError) status.textContent = 'Download was cancelled or denied.';
  } catch {
    try {
      const host = window.openai;
      if (!host?.uploadFile || !host?.getFileDownloadUrl) throw new Error();
      const bytes = Uint8Array.from(atob(data), byte => byte.charCodeAt(0));
      const file = new File([bytes], filename, { type: mimeType });
      const { fileId } = await host.uploadFile(file);
      const { downloadUrl } = await host.getFileDownloadUrl({ fileId });
      const link = document.createElement('a');
      link.href = downloadUrl;
      link.download = filename;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.textContent = 'Save ' + filename;
      status.replaceChildren(link);
    } catch {
      status.textContent = 'This ChatGPT client could not start the download.';
    }
  } finally {
    download.disabled = false;
  }
});

async function toReference(image) {
  if (image.referenceId) return image.referenceId;
  const input = new Image();
  input.src = image.source;
  await input.decode();
  const scale = Math.min(1, 512 / Math.max(input.naturalWidth, input.naturalHeight));
  const canvas = document.createElement('canvas');
  canvas.width = Math.max(1, Math.round(input.naturalWidth * scale));
  canvas.height = Math.max(1, Math.round(input.naturalHeight * scale));
  const context = canvas.getContext('2d');
  context.fillStyle = '#fff';
  context.fillRect(0, 0, canvas.width, canvas.height);
  context.drawImage(input, 0, 0, canvas.width, canvas.height);
  return canvas.toDataURL('image/jpeg', 0.9);
}

reference.addEventListener('submit', async event => {
  event.preventDefault();
  if (!current || !prompt.value.trim()) return;
  const button = reference.querySelector('button');
  button.disabled = true;
  status.textContent = 'Generating from the reference…';
  try {
    const input = await toReference(current);
    const result = await app.callServerTool({
      name: 'generate_from_reference',
      arguments: { prompt: prompt.value.trim(), reference_images: [input] },
    });
    await render(result);
  } catch {
    status.textContent = 'The reference request could not be completed.';
  } finally {
    button.disabled = false;
  }
});

const existing = window.openai?.toolResponseMetadata;
const existingResult = existing?.mcp_tool_result ?? existing?.call_tool_result;
if (existingResult?.structuredContent) showResult(existingResult);
app.connect().catch(() => {
  if (!current) status.textContent = 'ChatGPT could not start the image preview.';
});
