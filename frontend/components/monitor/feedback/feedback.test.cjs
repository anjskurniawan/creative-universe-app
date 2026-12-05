/* eslint-disable @typescript-eslint/no-require-imports -- Tests install TSX/CSS loaders before importing components. */
const assert = require('node:assert/strict');
const { test } = require('node:test');
const { createElement } = require('react');
const { renderToStaticMarkup } = require('react-dom/server');
const ts = require('typescript');
const fs = require('node:fs');
const Module = require('node:module');
const path = require('node:path');

// Run against the actual TSX with the project's existing dependencies.
for (const extension of ['.ts', '.tsx']) {
  require.extensions[extension] = (module, filename) => {
    const { outputText } = ts.transpileModule(fs.readFileSync(filename, 'utf8'), {
      compilerOptions: { jsx: ts.JsxEmit.ReactJSX, module: ts.ModuleKind.CommonJS, esModuleInterop: true },
      fileName: filename,
    });
    module._compile(outputText, filename);
  };
}
require.extensions['.css'] = (module) => { module.exports = {}; };
const resolve = Module._resolveFilename;
Module._resolveFilename = function (request, ...rest) {
  return resolve.call(this, request.startsWith('@/') ? path.join(__dirname, '../../..', request.slice(2)) : request, ...rest);
};

function render(Component, props, children) {
  return renderToStaticMarkup(createElement(Component, props, children));
}

test('loading announces a single status with three decorative rows by default', () => {
  const { LoadingSkeleton } = require('./LoadingSkeleton');
  const html = render(LoadingSkeleton);
  assert.match(html, /role="status"[^>]*>Loading records…</);
  assert.equal((html.match(/data-monitor-feedback="skeleton-row"/g) ?? []).length, 3);
  assert.match(html, /aria-hidden="true"[^>]*data-monitor-feedback="skeleton-row"/);
});

test('loss indicator announces the supplied label and keeps the dot decorative', () => {
  const { ConnectionLostIndicator } = require('./ConnectionLostIndicator');
  const html = render(ConnectionLostIndicator, { label: 'Gateway connection lost' });
  assert.match(html, /role="status"/);
  assert.match(html, /aria-hidden="true"/);
  assert.match(html, />Gateway connection lost</);
  assert.doesNotMatch(html, /<button/);
});

test('timestamp has a dash when unknown and only uses time for caller-supplied dateTime', () => {
  const { LastUpdatedLabel } = require('./LastUpdatedLabel');
  const unknown = render(LastUpdatedLabel);
  assert.match(unknown, /Last updated: —</);
  assert.doesNotMatch(unknown, /<time/);
  const actual = render(LastUpdatedLabel, { timestamp: { text: '10:42 AM', dateTime: '2026-12-04T03:42:00Z' } });
  assert.match(actual, /Last updated: <time dateTime="2026-12-04T03:42:00Z">10:42 AM<\/time>/i);
});

test('timestamp help uses a keyboard-focusable trigger and shared non-native tooltip', () => {
  const { LastUpdatedLabel } = require('./LastUpdatedLabel');
  const html = render(LastUpdatedLabel, { tooltip: 'Last successful refresh' });
  assert.match(html, /tabindex="0"/i);
  assert.match(html, /role="tooltip"[^>]*>Last successful refresh</);
  assert.doesNotMatch(html, /\stitle=/);
});

function renderView(props) {
  const { MonitorFeedbackView } = require('../../../app/admin/dashboard/agents/MonitorFeedbackView');
  return render(MonitorFeedbackView, props, createElement('p', null, 'Agent records'));
}

test('ready fixture content does not claim a known timestamp or a connection state by default', () => {
  const html = renderView();
  assert.match(html, /Agent records/);
  assert.doesNotMatch(html, /data-monitor-feedback=/);
});

test('initial loading replaces only the records slot', () => {
  const html = renderView({ state: 'loading' });
  assert.match(html, /data-monitor-feedback="loading"/);
  assert.doesNotMatch(html, /Agent records|Connection lost/);
});

test('connection loss keeps the last snapshot and only offers retry if supplied', () => {
  const props = { state: 'disconnected', timestamp: { text: '10:42 AM', dateTime: '2026-12-04T03:42:00Z' } };
  const html = renderView(props);
  assert.match(html, /Connection lost/);
  assert.match(html, /Agent records/);
  assert.match(html, /10:42 AM/);
  assert.doesNotMatch(html, /<button/);
  assert.match(renderView({ ...props, onRetry: () => {} }), /<button(?![^>]*\saria-disabled=)[^>]*>Retry</);
});

test('pending retry preserves the button and guards repeat activation', () => {
  const html = renderView({ state: 'retrying', onRetry: () => {} });
  assert.match(html, /<button[^>]*aria-disabled="true"[^>]*>Retrying…</);
  assert.match(html, /Agent records/);
});
