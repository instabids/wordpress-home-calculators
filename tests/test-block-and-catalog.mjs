import assert from "node:assert/strict";
import fs from "node:fs";
import path from "node:path";
import vm from "node:vm";

const PLUGIN_DIR = path.resolve(path.dirname(new URL(import.meta.url).pathname), "..");
const read = (rel) => fs.readFileSync(path.join(PLUGIN_DIR, rel), "utf8");

let checks = 0;
const ok = (cond, msg) => {
  checks += 1;
  assert.ok(cond, msg);
};

const EXPECTED_TRADES = [
  "Roofing",
  "HVAC & Energy",
  "Concrete & Masonry",
  "Paint & Finishes",
  "Flooring & Tile",
  "Electrical & Solar",
  "Plumbing & Water",
  "Outdoor/Decks/Fences",
  "Homeowner Laws",
];

// 1. Validate catalog.json structure, 9 clean trades, data_verified_at, primary_sources, and counts.
const catalog = JSON.parse(read("data/catalog.json"));
ok(catalog.origin === "https://instabids.ai", "catalog origin is https://instabids.ai");
ok(catalog.embed_base_url === "https://instabids.ai/us/embed", "embed_base_url is /us/embed");
ok(catalog.loader_url === undefined, "catalog has no remote w.js loader_url");
ok(catalog.dataset_csv_url === "https://instabids.ai/us/calculators/data.csv", "dataset_csv_url is /us/calculators/data.csv");
ok(catalog.data_verified_at === "2026-12-26", "catalog data_verified_at is 2026-12-26");
ok(Array.isArray(catalog.primary_sources) && catalog.primary_sources.length === 9, "catalog lists 9 trade primary_sources");
assert.deepEqual(catalog.categories, EXPECTED_TRADES, "catalog categories match exact 9 trades");
checks += 1;

ok(catalog.counts.total_calculators === 165, `expected 165 total calculators, got ${catalog.counts.total_calculators}`);
ok(catalog.counts.live_calculator_embeds === 97, `expected 97 live calculator embeds, got ${catalog.counts.live_calculator_embeds}`);
ok(catalog.counts.live_reference_embeds === 7, `expected 7 live reference embeds, got ${catalog.counts.live_reference_embeds}`);
ok(catalog.counts.total_live_embeds === 104, `expected 104 total live embeds, got ${catalog.counts.total_live_embeds}`);

const slugs = new Set();
const liveCategoriesSeen = new Set();
let liveCalcCount = 0;
let liveRefCount = 0;
for (const w of catalog.widgets) {
  ok(/^[a-z0-9][a-z0-9-]*$/.test(w.slug), `valid slug format: ${w.slug}`);
  ok(!slugs.has(w.slug), `duplicate slug: ${w.slug}`);
  slugs.add(w.slug);
  ok(EXPECTED_TRADES.includes(w.category), `widget category in 9 trades: ${w.slug} -> ${w.category}`);
  ok(w.data_verified_at === "2026-12-26", `widget data_verified_at set: ${w.slug}`);
  ok(Array.isArray(w.primary_sources) && w.primary_sources.length >= 1, `widget primary_sources populated: ${w.slug}`);
  ok(typeof w.embed_path === "string" && w.embed_path.startsWith("/us/embed/"), `embed_path starts with /us/embed/: ${w.slug}`);
  ok(typeof w.height_key === "string" && w.height_key.length > 0, `height_key populated: ${w.slug}`);
  ok(w.canonical_path.startsWith("/us/"), `canonical_path starts with /us/: ${w.slug}`);
  ok(!/[?#]/.test(w.canonical_path), `canonical_path has no query/fragment: ${w.slug}`);
  ok(!/\/(ut|nj|ct|ri|id)\b/i.test(w.canonical_path), `no held-state path in catalog: ${w.slug}`);
  if (w.embed_live) {
    liveCategoriesSeen.add(w.category);
    if (w.kind === "calculator") liveCalcCount += 1;
    if (w.kind === "reference") liveRefCount += 1;
  }
}
ok(liveCalcCount === 97, `counted 97 live calculators, got ${liveCalcCount}`);
ok(liveRefCount === 7, `counted 7 live reference embeds, got ${liveRefCount}`);
ok(liveCategoriesSeen.size === 9, `all 9 trades populated across 104 live embeds, got ${liveCategoriesSeen.size}`);

// 2. Validate block.json metadata & local viewScript registration.
const blockJson = JSON.parse(read("blocks/calculator/block.json"));
ok(blockJson.apiVersion === 3, "block.json uses apiVersion 3");
ok(blockJson.name === "instabids/home-calculator", "block name is instabids/home-calculator");
ok(blockJson.viewScript === "instabids-home-calculators-view", "block.json registers local viewScript");
ok(blockJson.render === "file:./render.php", "block uses dynamic render.php");
ok(blockJson.attributes.slug.default === "paint", "default slug is paint");
ok(blockJson.attributes.maxWidth.default === 720, "default maxWidth is 720");
ok(blockJson.attributes.credit.default === false, "block credit defaults to false (WP.org Guideline #10)");
ok(blockJson.attributes.partner === undefined && blockJson.attributes.ref === undefined, "zero partner/ref attributes in block.json");

// 3. Validate plugin header (Tested up to 7.2 in readme, no unused Domain Path in main PHP).
const mainPhp = read("instabids-home-calculators.php");
ok(mainPhp.includes("Plugin Name:       Home Project Calculators & Remodel Tools – InstaBids"), "main PHP has high-intent Plugin Name");
ok(!mainPhp.includes("Domain Path:"), "main PHP omits unused Domain Path header when /languages does not exist");
ok(!/\/w\.js\b|\bembed\/w\.js\b/i.test(mainPhp), "main PHP has zero remote w.js loader reference");

// 4. Execute blocks/calculator/view.js in a sandboxed VM and verify strict origin & source checks.
const viewSrc = read("blocks/calculator/view.js");
ok(!/\b(?:innerHTML|outerHTML|eval|new Function|XMLHttpRequest|fetch\s*\(|document\.cookie|localStorage|sessionStorage)\b|\/w\.js\b/i.test(viewSrc), "view.js has zero unsafe DOM/network/cookie/storage/remote-loader code");

const listeners = {};
const calcContentWindow = { id: "calc-frame" };
const depositContentWindow = { id: "deposit-frame" };
const evilContentWindow = { id: "evil-frame" };
const mockFrames = [
  {
    src: "https://instabids.ai/us/embed/calculators/paint",
    heightKey: "instabidsCalculatorHeight",
    contentWindow: calcContentWindow,
    style: { height: "760px" },
    getAttribute(k) {
      if (k === "src") return this.src;
      if (k === "data-instabids-height-key") return this.heightKey;
      return null;
    },
  },
  {
    src: "https://instabids.ai/us/embed/deposit-limits",
    heightKey: "instabidsDepositHeight",
    contentWindow: depositContentWindow,
    style: { height: "520px" },
    getAttribute(k) {
      if (k === "src") return this.src;
      if (k === "data-instabids-height-key") return this.heightKey;
      return null;
    },
  },
];
const viewSandbox = {
  window: {
    addEventListener(type, fn) {
      listeners[type] = fn;
    },
  },
  document: {
    querySelectorAll(sel) {
      return sel === "iframe.instabids-calc-iframe" ? mockFrames : [];
    },
  },
};
viewSandbox.globalThis = viewSandbox.window;
new vm.Script(viewSrc, { filename: "blocks/calculator/view.js" }).runInNewContext(viewSandbox);
ok(typeof listeners.message === "function", "view.js registers window message listener");

// Valid https://instabids.ai origin resize via ib-embed-height
listeners.message({ origin: "https://instabids.ai", source: calcContentWindow, data: { type: "ib-embed-height", height: 912 } });
ok(mockFrames[0].style.height === "912px", "view.js updates iframe height for https://instabids.ai");

// Valid opaque sandbox 'null' origin paired with exact contentWindow match via heightKey
listeners.message({ origin: "null", source: depositContentWindow, data: { instabidsDepositHeight: 684 } });
ok(mockFrames[1].style.height === "684px", "view.js updates reference iframe height for sandboxed null origin + exact contentWindow");

// Reject untrusted origin
listeners.message({ origin: "https://evil.example", source: calcContentWindow, data: { type: "ib-embed-height", height: 500 } });
ok(mockFrames[0].style.height === "912px", "view.js ignores untrusted origin");

// Reject unknown source window
listeners.message({ origin: "null", source: evilContentWindow, data: { type: "ib-embed-height", height: 500 } });
ok(mockFrames[0].style.height === "912px", "view.js ignores unmatched source window");

// Reject out-of-range heights
listeners.message({ origin: "https://instabids.ai", source: calcContentWindow, data: { type: "ib-embed-height", height: 99999 } });
ok(mockFrames[0].style.height === "912px", "view.js ignores out-of-range height > 3200");
listeners.message({ origin: "https://instabids.ai", source: calcContentWindow, data: { type: "ib-embed-height", height: 50 } });
ok(mockFrames[0].style.height === "912px", "view.js ignores out-of-range height < 180");

// 5. Execute blocks/calculator/editor.js in a sandboxed VM (both livePreview OFF default and ON opt-in).
const editorSrc = read("blocks/calculator/editor.js");
ok(!/\b(?:innerHTML|outerHTML|eval|new Function|XMLHttpRequest|fetch\s*\(|data-partner|utm_|ref=)\b|\/w\.js\b/i.test(editorSrc), "editor.js has zero unsafe DOM/network/partner/tracking/w.js code");

let stateValues = [];
let stateIdx = 0;
let registeredName = null;
let registeredConfig = null;
const editorSandbox = {
  window: {
    instabidsHomeCalculatorsData: {
      version: "1.0.0",
      origin: catalog.origin,
      dataVerifiedAt: catalog.data_verified_at,
      primarySources: catalog.primary_sources,
      counts: catalog.counts,
      categories: catalog.categories,
      widgets: catalog.widgets
        .filter((w) => w.embed_live)
        .map((w) => ({
          slug: w.slug,
          name: w.name,
          title: w.title,
          category: w.category,
          kind: w.kind,
          embedPath: w.embed_path,
          canonicalPath: w.canonical_path,
          defaultHeight: w.default_height,
          heightKey: w.height_key,
          dataVerifiedAt: w.data_verified_at,
          primarySources: w.primary_sources,
        })),
    },
    wp: {
      blocks: {
        registerBlockType(name, config) {
          registeredName = name;
          registeredConfig = config;
        },
      },
      blockEditor: {
        InspectorControls: "InspectorControls",
        useBlockProps: (extra) => ({ ...extra }),
      },
      components: {
        PanelBody: "PanelBody",
        SelectControl: "SelectControl",
        TextControl: "TextControl",
        RangeControl: "RangeControl",
        ToggleControl: "ToggleControl",
      },
      element: {
        Fragment: "Fragment",
        createElement: (type, props, ...children) => ({ type, props, children }),
        useState: (init) => {
          const val = stateIdx < stateValues.length ? stateValues[stateIdx] : init;
          stateIdx += 1;
          return [val, () => {}];
        },
        useMemo: (fn) => fn(),
      },
      i18n: {
        __: (s) => s,
      },
    },
  },
};
editorSandbox.globalThis = editorSandbox.window;
new vm.Script(editorSrc, { filename: "blocks/calculator/editor.js" }).runInNewContext(editorSandbox);
ok(registeredName === "instabids/home-calculator", "editor.js registers instabids/home-calculator");
ok(typeof registeredConfig?.edit === "function", "editor.js defines edit component");
ok(registeredConfig.save() === null, "dynamic block save() returns null");

// Default render (livePreview OFF): zero editor iframe, shows shortcode + catalog date + primary sources
stateValues = ["", "", false];
stateIdx = 0;
const defaultTreeJson = JSON.stringify(
  registeredConfig.edit({
    attributes: { slug: "roof-squares", maxWidth: 800, credit: false },
    setAttributes: () => {},
  })
);
ok(defaultTreeJson.includes('[instabids_calculator slug=\\"roof-squares\\" max_width=\\"800\\" credit=\\"off\\"]'), "editor preview shows accurate credit=off shortcode");
ok(defaultTreeJson.includes("2026-12-26"), "editor inspector renders data_verified_at");
ok(defaultTreeJson.includes("NRCA Roofing Manual"), "editor inspector renders primary_sources");
ok(!defaultTreeJson.includes('"type":"iframe"'), "editor makes zero iframe requests when live preview is OFF (default)");

// Opt-in livePreview ON: renders sandboxed iframe pointing to /us/embed/calculators/roof-squares
stateValues = ["", "", true];
stateIdx = 0;
const previewTreeJson = JSON.stringify(
  registeredConfig.edit({
    attributes: { slug: "roof-squares", maxWidth: 800, credit: false },
    setAttributes: () => {},
  })
);
ok(previewTreeJson.includes('"type":"iframe"'), "editor renders iframe when opt-in live preview is toggled ON");
ok(previewTreeJson.includes("https://instabids.ai/us/embed/calculators/roof-squares"), "editor live preview iframe points to exact embed URL");

// 6. Validate WordPress.org readme.txt requirements + ALL 104 live tools listed.
const readme = read("readme.txt");
for (const required of [
  "=== Home Project Calculators & Remodel Tools – InstaBids ===",
  "Contributors: instabids",
  "Tags: calculator, home improvement, remodel, hvac, roofing",
  "Requires at least: 6.0",
  "Tested up to: 7.2",
  "Requires PHP: 7.4",
  "Stable tag: 1.0.0",
  "License: GPLv2 or later",
  "== Description ==",
  "== Installation ==",
  "== External Services ==",
  "https://instabids.ai/us/embed/calculators/{slug}",
  "https://instabids.ai/us/embed/{slug}",
  "https://instabids.ai/us/calculators/data.csv",
  "https://instabids.ai/terms",
  "https://instabids.ai/privacy",
  'credit="off"',
  'rel="nofollow noopener"',
  "== Frequently Asked Questions ==",
  "== Changelog ==",
]) {
  ok(readme.includes(required), `readme.txt contains required section/disclosure: ${required}`);
}
ok(!/\/w\.js\b/i.test(readme), "readme.txt contains zero remote w.js loader reference");
for (const trade of EXPECTED_TRADES) {
  ok(readme.includes(`**${trade} (`), `readme.txt groups tools under trade heading: ${trade}`);
}
for (const w of catalog.widgets.filter((item) => item.embed_live)) {
  ok(readme.includes(`\`${w.slug}\``), `readme.txt lists live tool slug: ${w.slug}`);
}

// 7. Validate assets/blueprints/blueprint.json (WP Playground Live Preview: Paint, HVAC BTU, Deposit Limits).
const blueprint = JSON.parse(read("assets/blueprints/blueprint.json"));
ok(blueprint.$schema === "https://playground.wordpress.net/blueprint-schema.json", "blueprint.json has official WP Playground schema");
ok(typeof blueprint.landingPage === "string" && blueprint.landingPage.includes("calculators-demo"), "blueprint.json sets demo landingPage");
ok(Array.isArray(blueprint.steps) && blueprint.steps.length >= 2, "blueprint.json includes installPlugin + demo page setup steps");
const blueprintText = JSON.stringify(blueprint);
for (const flagship of ["paint", "btu-hvac-sizing", "deposit-limits"]) {
  ok(blueprintText.includes(flagship), `blueprint.json includes flagship tool: ${flagship}`);
}

// 8. Validate .distignore excludes tests/ from release ZIP/SVN.
const distignore = read(".distignore");
ok(/^\/tests$/m.test(distignore), ".distignore excludes /tests from WP.org release ZIP/SVN");

// 9. Strict Storefront Wall scan across all shipped plugin files (excluding tests/).
const shippedFiles = [
  "instabids-home-calculators.php",
  "uninstall.php",
  "includes/class-instabids-calc-catalog.php",
  "includes/class-instabids-calc-renderer.php",
  "blocks/calculator/block.json",
  "blocks/calculator/view.js",
  "blocks/calculator/editor.js",
  "blocks/calculator/editor.css",
  "blocks/calculator/style.css",
  "blocks/calculator/render.php",
  "assets/blueprints/blueprint.json",
  ".distignore",
  "readme.txt",
  "LICENSE",
];
for (const rel of shippedFiles) {
  const txt = read(rel);
  ok(!/data-partner/i.test(txt), `Storefront wall: zero data-partner in ${rel}`);
  ok(!/\?ref=|utm_source|utm_medium|utm_campaign/i.test(txt), `Storefront wall: zero ref/utm params in ${rel}`);
  ok(!/\b(?:rev[- ]?share|commission|affiliate|monetiz|ad[- ]?slot|paywall|stripe|billing)\b/i.test(txt), `Storefront wall: zero monetization/ad/referral terms in ${rel}`);
}

console.log(`PASS: test-block-and-catalog.mjs (${checks} assertions passed)`);
