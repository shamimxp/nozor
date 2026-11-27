#!/usr/bin/env node
import { removeBackground } from '@imgly/background-removal-node';
import fs from 'node:fs/promises';
import path from 'node:path';
import { pathToFileURL } from 'node:url';

const [, , inputPath, outputPath] = process.argv;

if (!inputPath || !outputPath) {
    console.error('Usage: node scripts/remove-bg.mjs <inputPath> <outputPath>');
    process.exit(1);
}

try {
    const resolvedInput = path.resolve(inputPath);
    const resolvedOutput = path.resolve(outputPath);

    const blob = await removeBackground(pathToFileURL(resolvedInput).href, {
        model: 'medium',
        output: {
            format: 'image/png',
            quality: 1.0,
        },
    });

    const buffer = Buffer.from(await blob.arrayBuffer());
    await fs.writeFile(resolvedOutput, buffer);
} catch (err) {
    console.error(err?.stack || String(err));
    process.exit(1);
}
