import { build } from 'esbuild';
import { mkdir, writeFile } from 'node:fs/promises';

const { outputFiles } = await build({
  entryPoints: ['src/widget.js'],
  bundle: true,
  format: 'iife',
  minify: true,
  write: false,
});
await mkdir('src/.generated', { recursive: true });
await writeFile('src/.generated/widget.js', 'export default ' + JSON.stringify(outputFiles[0].text) + ';\n');
