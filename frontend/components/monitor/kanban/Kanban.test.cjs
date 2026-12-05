/* eslint-disable @typescript-eslint/no-require-imports -- Node's CommonJS hook transpiles app source for this dependency-free test. */
const assert = require("node:assert/strict");
const { existsSync, readFileSync } = require("node:fs");
const { test } = require("node:test");
const { registerHooks } = require("node:module");
const { fileURLToPath, pathToFileURL } = require("node:url");
const path = require("node:path");
const ts = require("typescript");
const { createElement } = require("react");
const { renderToStaticMarkup } = require("react-dom/server");

// Run directly with Node; the repository has no React test runner.
const frontend = path.resolve(__dirname, "../../..");
registerHooks({
  resolve(specifier, context, nextResolve) {
    if (specifier.startsWith("@/") || specifier.startsWith(".")) {
      const base = specifier.startsWith("@/") ? path.join(frontend, specifier.slice(2)) : path.resolve(path.dirname(fileURLToPath(context.parentURL)), specifier);
      const files = [base, `${base}.tsx`, `${base}.ts`, path.join(base, "index.ts")];
      const candidate = files.find((file) => /\.(tsx?|module\.css|svg)$/.test(file) && existsSync(file));
      if (candidate) return { url: pathToFileURL(candidate).href, format: "commonjs", shortCircuit: true };
    }
    return nextResolve(specifier, context);
  },
  load(url, context, nextLoad) {
    if (url.startsWith("file:") && /\.tsx?$/.test(url)) {
      const input = readFileSync(fileURLToPath(url), "utf8");
      return { format: "commonjs", shortCircuit: true, source: ts.transpileModule(input, {
        compilerOptions: { module: ts.ModuleKind.CommonJS, jsx: ts.JsxEmit.ReactJSX },
      }).outputText };
    }
    if (url.endsWith(".module.css")) {
      return { format: "commonjs", shortCircuit: true, source: "module.exports = { default: {} };" };
    }
    if (url.endsWith(".svg")) {
      return { format: "commonjs", shortCircuit: true, source: `module.exports = { default: { src: ${JSON.stringify(url)} } };` };
    }
    return nextLoad(url, context);
  },
});

const route = path.join(frontend, "app/admin/dashboard/agents");
const board = () => require("./KanbanBoard.tsx").KanbanBoard;
const render = (Component, props) => renderToStaticMarkup(createElement(Component, props));
const items = { queue: [], running: [{ id: "custom", title: "Caller’s exact title", assignee: "Caller", meta: "Claim not verified" }], review: [], blocked: [], done: [] };

test("keeps all five lanes in design order with caller-owned content and true empty lanes", () => {
  const html = render(board(), { data: { state: "Ready", lanes: items } });
  assert.deepEqual([...html.matchAll(/data-stage="([^"]+)"/g)].map(([, stage]) => stage), ["queue", "running", "review", "blocked", "done"]);
  assert.match(html, /Caller’s exact title/);
  assert.match(html, /Claim not verified/);
  assert.equal((html.match(/No tasks in this lane/g) ?? []).length, 4);
  assert.doesNotMatch(html, /<button|\stitle=/);
});

test("first load renders placeholders and no zero counts", () => {
  const html = render(board(), { data: { state: "Loading" } });
  assert.match(html, /Loading board/);
  assert.equal((html.match(/Count loading/g) ?? []).length, 5);
  assert.equal((html.match(/data-kanban-placeholder/g) ?? []).length, 10);
  assert.doesNotMatch(html, />0<|No tasks in this lane/);
});

test("a successfully loaded empty board shows confirmed zero lanes", () => {
  const lanes = { ...items, running: [] };
  const html = render(board(), { data: { state: "Ready", lanes } });
  assert.match(html, /No tasks on this board/);
  assert.equal((html.match(/>0</g) ?? []).length, 5);
});

test("a stale board preserves the caller's snapshot and points to toolbar Refresh", () => {
  const html = render(board(), { data: { state: "Stale", lanes: items, lastUpdated: "09:41" } });
  assert.match(html, /Refresh failed · Showing last snapshot/);
  assert.match(html, /Last updated 09:41\. Use Refresh to retry\./);
  assert.match(html, /Caller’s exact title/);
  assert.doesNotMatch(html, /<button/);
});

test("refreshing keeps the previous board instead of replacing it with placeholders", () => {
  const html = render(board(), { data: { state: "Refreshing", lanes: items } });
  assert.match(html, /Refreshing board…/);
  assert.match(html, /Caller’s exact title/);
  assert.doesNotMatch(html, /data-kanban-placeholder/);
});

test("unavailable replaces the board without making up zero counts", () => {
  const html = render(board(), { data: { state: "Unavailable" } });
  assert.match(html, /Board unavailable/);
  assert.match(html, /Use Refresh to retry/);
  assert.doesNotMatch(html, /data-stage|>0<|<button/);
});

test("the desktop view renders the placed project board fixture, not a live status", () => {
  const View = require(path.join(route, "MonitorKanbanView.tsx")).default;
  const html = render(View, {});
  assert.match(html, /Track work across the Creative Universe project board\./);
  assert.match(html, /Sample data\s+·\s+Read only/);
  assert.match(html, /9 tasks across 5 stages/);
  assert.match(html, /Closed · TSK-005/);
  assert.match(html, /Done reflects board status, not delivery acceptance\./);
  assert.doesNotMatch(html, /<button|\stitle=/);
});

test("only the prototype-linked route card becomes a button when a drawer callback is supplied", () => {
  const View = require(path.join(route, "MonitorKanbanView.tsx")).default;
  const html = render(View, { onTaskOpen: () => assert.fail("render must not open the drawer") });
  assert.deepEqual([...html.matchAll(/<button[^>]*aria-label="([^"]+)"/g)].map(([, name]) => name), ["Main App Next.js | Home ke Panduan Bantuan"]);
});
