export const MODEL = '@cf/black-forest-labs/flux-2-klein-4b';
export const MAX_IMAGE = 1_000_000;
const assetReference = /^andromeda-asset:([a-f0-9-]{36})$/;
const props = { prompt:{type:'string',description:'Send only the visual brief or edit instruction for this image. Keep unrelated conversation, reports and project copy out of this field.',minLength:1,maxLength:4000},width:{type:'integer',minimum:256,maximum:1920,default:1024},height:{type:'integer',minimum:256,maximum:1920,default:768},seed:{type:'integer',minimum:0,maximum:4294967295} };
const refs = (max) => ({type:'array',minItems:1,maxItems:max,items:{type:'string',description:'Use the exact referenceId from a recent ANDROMEDA image result, or a PNG/JPEG base64 data URL no larger than 512 × 512 and 1 MB.'}});
export const tools = ['generate_image','edit_image','generate_from_reference'].map((name,i)=>({name,description:['Generate a new image using FLUX.2 Klein 4B.','Edit one supplied image with FLUX.2 Klein 4B.','Generate from one to four supplied reference images.'][i],inputSchema:{type:'object',properties:{...props,...(i?{reference_images:refs(i===1?1:4)}:{})},required:i?['prompt','reference_images']:['prompt'],additionalProperties:false}}));
export function dimensions(bytes,mime){
  const v=new DataView(bytes.buffer,bytes.byteOffset,bytes.byteLength);
  if(mime==='image/png' && bytes.length>=24 && v.getUint32(0)===0x89504e47 && v.getUint32(4)===0x0d0a1a0a && v.getUint32(12)===0x49484452) return [v.getUint32(16),v.getUint32(20)];
  if(mime==='image/jpeg' && bytes[0]===255 && bytes[1]===216){
    let p=2;while(p+4<bytes.length){if(bytes[p++]!==255)break;while(bytes[p]===255)p++;const m=bytes[p++];if(m===0xda||m===0xd9)break;if(p+2>bytes.length)break;const len=v.getUint16(p);if(len<2||p+len>bytes.length)break;if([0xc0,0xc1,0xc2,0xc3,0xc5,0xc6,0xc7,0xc9,0xca,0xcb,0xcd,0xce,0xcf].includes(m)&&len>=7)return [v.getUint16(p+5),v.getUint16(p+3)];p+=len;}
  }throw fail('Invalid PNG or JPEG image.');
}
function checkReference(bytes, mime) {
  if (!['image/png', 'image/jpeg'].includes(mime)) throw fail('Use a PNG or JPEG image.');
  if (bytes.length > MAX_IMAGE) throw fail('Reference exceeds 1 MB.');
  const [width, height] = dimensions(bytes, mime);
  if (width < 1 || height < 1 || width > 512 || height > 512) throw fail('Reference dimensions must be at most 512 × 512.');
  return { bytes, mime };
}

async function decodeRef(value, resolveReference){
  if(typeof value!=='string'||value.length>MAX_IMAGE*1.4)throw fail('Reference exceeds the size limit.');
  const id = assetReference.exec(value)?.[1];
  if (id) {
    const entry = await resolveReference(id);
    if (!entry?.value) throw fail('Reference image expired or is unavailable. Use a new image or a PNG/JPEG data URL.');
    return checkReference(new Uint8Array(entry.value), entry.metadata?.mimeType);
  }
  const m=/^data:(image\/(?:png|jpeg));base64,([A-Za-z0-9+/]+={0,2})$/.exec(value);if(!m)throw fail('Use a PNG or JPEG base64 data URL.');
  let bytes;try{bytes=Uint8Array.from(atob(m[2]),c=>c.charCodeAt(0));}catch{throw fail('Invalid base64 reference.');}
  return checkReference(bytes, m[1]);
}
async function validate(name,a,resolveReference){
  if(!tools.some(t=>t.name===name)||!a||typeof a!=='object'||Array.isArray(a))throw fail('Unknown tool or invalid arguments.');
  const allowed=['prompt','width','height','seed',...(name==='generate_image'?[]:['reference_images'])];if(Object.keys(a).some(k=>!allowed.includes(k)))throw fail('Unexpected input field.');
  if(typeof a.prompt!=='string'||!a.prompt.trim()||a.prompt.length>4000)throw fail('Prompt must contain 1–4000 characters.');
  const width=a.width??1024,height=a.height??768;for(const v of [width,height])if(!Number.isInteger(v)||v<256||v>1920)throw fail('Dimensions must be integer values from 256 to 1920.');
  if(a.seed!==undefined&&(!Number.isInteger(a.seed)||a.seed<0||a.seed>4294967295))throw fail('Invalid seed.');
  const images=a.reference_images??[];if(!Array.isArray(images)||images.length>(name==='edit_image'?1:name==='generate_image'?0:4)||(name!=='generate_image'&&!images.length))throw fail('Invalid number of reference images.');
  return {prompt:a.prompt.trim(),width,height,seed:a.seed,images:await Promise.all(images.map(value=>decodeRef(value,resolveReference)))};
}
export function formFor(a){const form=new FormData();for(const k of ['prompt','width','height','seed'])if(a[k]!==undefined)form.append(k,String(a[k]));a.images.forEach((im,i)=>form.append('input_image_'+i,new Blob([im.bytes],{type:im.mime}),'reference-'+i+(im.mime==='image/png'?'.png':'.jpg')));return form;}

export function fail(message, status = 400) {
  return Object.assign(new Error(message), { status });
}

export const QUOTA_MESSAGE = 'The free image budget is exhausted until 00:00 UTC.';

function providerCode(error) {
  const match = String(error?.message ?? '').match(/\b(3036|3040|5035)\b/);
  return String(error?.code ?? match?.[1] ?? '');
}

export async function generate(name, args, env, resolveReference) {
  if (env.WORKERS_FREE_PLAN_CONFIRMED !== 'yes') {
    throw fail('Image generation requires confirmation that this account uses Workers Free.', 503);
  }
  const input = await validate(name, args, resolveReference);
  const budget = env.BUDGET.getByName('image-engine');
  // Cloudflare meters by 512 px tiles. Round each published tile price up.
  const cost = 27 * Math.ceil(input.width / 512) * Math.ceil(input.height / 512) + 6 * input.images.length;
  let output;
  for (let attempt = 0; attempt < 2; attempt++) {
    const reservation = await budget.reserve(cost, attempt === 0);
    if (reservation === 'quota') throw fail(QUOTA_MESSAGE, 429);
    if (reservation === 'rate') throw fail('Rate limit reached. Try again in a minute.', 429);
    const multipart = new Request('https://unused.invalid/', { method: 'POST', body: formFor(input) });
    try {
      output = await env.AI.run(MODEL, {
        multipart: { body: multipart.body, contentType: multipart.headers.get('content-type') },
      });
      break;
    } catch (error) {
      const code = providerCode(error);
      if (code === '3036') {
        await budget.stop();
        throw fail(QUOTA_MESSAGE, 429);
      }
      if (code === '5035') throw fail('Workers AI rejected the model on this plan.', 503);
      if (code !== '3040') throw fail('Workers AI failed without returning an image.', 502);
      if (attempt === 1) throw fail('Workers AI is at capacity. Try again later.', 503);
      await new Promise(resolve => setTimeout(resolve, 1000));
    }
  }

  const encoded = output?.image;
  if (typeof encoded !== 'string' || encoded.length === 0 || encoded.length > 12_000_000) {
    throw fail('Workers AI returned no usable image.', 502);
  }
  const data = encoded.replace(/^data:image\/(png|jpeg);base64,/, '');
  let bytes;
  try {
    bytes = Uint8Array.fromBase64(data);
  } catch {
    throw fail('Workers AI returned invalid image encoding.', 502);
  }
  const mimeType = bytes[0] === 137 ? 'image/png' : 'image/jpeg';
  let width, height;
  try {
    [width, height] = dimensions(bytes, mimeType);
    if (width < 1 || height < 1) throw new Error();
  } catch {
    throw fail('Workers AI returned an invalid PNG or JPEG.', 502);
  }
  return { data, bytes, mimeType, width, height };
}
