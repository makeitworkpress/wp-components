import * as esbuild from "esbuild";
import { lessLoader } from "esbuild-plugin-less";
import fs from "fs";
import path from "path";
import { fileURLToPath } from "url";
import { glob } from "glob";

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const isWatch = process.argv.includes("--watch");

/**
 * Each src/components/{atoms|molecules}/{name}/edit.tsx becomes public/blocks/wpc-{name}-edit.min.js.
 * The entry is a generated (virtual) module, which registers the block on the client as wpc/{name}.
 * An edit.tsx can export a save function, such as for blocks with inner blocks.
 * The block settings (title, attributes, category...) are registered in PHP and merged in by WordPress.
 */
const editFiles = glob.sync("src/components/*/*/edit.tsx").sort();
const blockEntryPoints = editFiles.map((file) => {
  const componentName = path.basename(path.dirname(file));
  return { in: `wpc-block:${componentName}`, out: `blocks/wpc-${componentName}-edit.min` };
});

const blockEntryPlugin = {
  name: "wpc-block-entry",
  setup(build) {
    build.onResolve({ filter: /^wpc-block:/ }, (args) => ({
      path: args.path.replace("wpc-block:", ""),
      namespace: "wpc-block",
    }));

    build.onLoad({ filter: /.*/, namespace: "wpc-block" }, (args) => {
      const file = editFiles.find((editFile) => path.basename(path.dirname(editFile)) === args.path);
      // Blocks with inner blocks export a save function that saves them, the others are rendered on the server only
      const hasSave = /export const save\b/.test(fs.readFileSync(file, "utf8"));
      return {
        contents: [
          `import Edit${hasSave ? ", { save }" : ""} from ${JSON.stringify(path.resolve(__dirname, file))};`,
          `const { registerBlockType, getBlockType } = window.wp.blocks;`,
          `if (!getBlockType("wpc/${args.path}")) {`,
          `  registerBlockType("wpc/${args.path}", { edit: Edit, save: ${hasSave ? "save" : "() => null"} });`,
          `}`,
        ].join("\n"),
        loader: "tsx",
        resolveDir: __dirname,
        watchFiles: [path.resolve(__dirname, file)],
      };
    });
  },
};

const ctx = await esbuild.context({
  // Multiple entry points for separate output files
  entryPoints: [
    { in: "src/assets/styles/styles.less", out: "wpc-styles.min" },
    { in: "src/assets/scripts/scripts.ts", out: "wpc-scripts.min" },
    { in: "src/assets/scripts/editor/part-styles.ts", out: "wpc-part-styles.min" },
    ...blockEntryPoints,
  ],
  bundle: true,
  outdir: "public",

  alias: {
    "@components": path.resolve(__dirname, "./src/components"),
    "@scripts": path.resolve(__dirname, "./src/assets/scripts"),
    "@styles": path.resolve(__dirname, "./src/assets/styles"),
  },

  jsx: "transform",
  jsxFactory: "wp.element.createElement",
  jsxFragment: "wp.element.Fragment",
  minify: !isWatch,
  sourcemap: isWatch,
  // Prevent WP core from being bundled into the blocks script. Editor scripts use the window.wp globals.
  external: ["react", "react-dom", "react/jsx-runtime", "react/jsx-dev-runtime", "@wordpress/*"],
  plugins: [
    blockEntryPlugin,
    lessLoader({ javascriptEnabled: true }),
    {
      name: "version-gen",
      setup(build) {
        build.onEnd((result) => {
          if (result.errors.length) {
            return;
          }
          const version = Date.now();
          const content = `<?php return ['version' => '${version}'];`;
          fs.writeFileSync("src/assets/version.php", content);
          console.log(`✓ Assets updated: ${version}`);
        });
      },
    },
  ],
});

/**
 * Copies MapLibre GL JS to public/vendor/maplibre. It is an ES module that loads its worker relative to its own url,
 * so the module and worker are kept side by side. The map script imports it only when a MapLibre map is displayed.
 */
const maplibreDir = path.resolve(__dirname, "node_modules/maplibre-gl/dist");
const maplibreTarget = path.resolve(__dirname, "public/vendor/maplibre");
if (fs.existsSync(maplibreDir)) {
  fs.mkdirSync(maplibreTarget, { recursive: true });
  for (const file of ["maplibre-gl.mjs", "maplibre-gl-worker.mjs", "maplibre-gl.css"]) {
    fs.copyFileSync(path.join(maplibreDir, file), path.join(maplibreTarget, file));
  }
  fs.copyFileSync(path.resolve(__dirname, "node_modules/maplibre-gl/LICENSE.txt"), path.join(maplibreTarget, "LICENSE.txt"));
  console.log("✓ MapLibre GL JS copied to public/vendor/maplibre");
}

/**
 * Bundles the Google Maps MarkerClusterer (with its dependencies) to an ES module in public/vendor/js.
 * The map script imports it only when a Google map uses clustering.
 */
await esbuild.build({
  entryPoints: { "markerclusterer.min": "node_modules/@googlemaps/markerclusterer/dist/index.esm.mjs" },
  bundle: true,
  format: "esm",
  minify: true,
  legalComments: "inline",
  outdir: "public/vendor/js",
  outExtension: { ".js": ".mjs" },
});
console.log("✓ MarkerClusterer bundled to public/vendor/js");

if (isWatch) {
  await ctx.watch();
  console.log("Watching for changes...");
} else {
  await ctx.rebuild();
  await ctx.dispose();
}
