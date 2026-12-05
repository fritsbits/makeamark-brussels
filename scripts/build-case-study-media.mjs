import { readFile, mkdir } from 'node:fs/promises';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import sharp from 'sharp';

const projectRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..');

// Writes one WebP per declared width next to the case-study originals.
// The media route serves these as `{alias}.{width}`; originals stay available as `{alias}`.
export async function buildCaseStudyMedia(root = projectRoot) {
    const manifest = JSON.parse(await readFile(join(root, 'resources/content/case-studies/solumob-media.json'), 'utf8'));
    if (manifest.version !== 1) throw new Error('Unknown case-study media manifest version.');
    const output = join(root, 'resources/images/case-studies/solumob/variants');
    await mkdir(output, { recursive: true });
    let count = 0;

    for (const [alias, media] of Object.entries(manifest.media)) {
        if (!media.widths) continue;
        let source = sharp(join(root, media.source));
        let { width, height } = await source.metadata();
        if (media.cropHeight) {
            if (media.cropHeight > height) throw new Error(`${alias}: crop is taller than the ${height}px source.`);
            source = sharp(await source.extract({ left: 0, top: 0, width, height: media.cropHeight }).toBuffer());
            height = media.cropHeight;
        }
        if (width !== media.width || height !== media.height) throw new Error(`${alias}: manifest says ${media.width}x${media.height}, output is ${width}x${height}.`);
        for (const target of media.widths) {
            if (target > width) throw new Error(`${alias}: ${target}w is wider than the ${width}px source.`);
            await source.clone().resize({ width: target }).webp({ quality: 82 }).toFile(join(output, `${alias}.${target}.webp`));
            count++;
        }
    }
    return count;
}

if (process.argv[1] && import.meta.url === pathToFileURL(resolve(process.argv[1])).href) {
    console.log(`Case-study media: ${await buildCaseStudyMedia()} variants built.`);
}
