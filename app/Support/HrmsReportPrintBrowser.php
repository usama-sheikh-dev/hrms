<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Prints report HTML without leaving the listing page.
 *
 * Prefer openFromHtmlJs() when HTML is already rendered — avoids a second HTTP
 * round-trip (disk write + download) that doubled print wait time.
 *
 * No full-page loading modal: export/print buttons already show their own spinner.
 */
final class HrmsReportPrintBrowser
{
    public static function openFromHtmlJs(string $html): string
    {
        $encoded = json_encode(
            $html,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );

        return <<<JS
(() => {
  const html = {$encoded};
  if (! html) {
    return;
  }

  const existing = document.getElementById('hrms-silent-print-frame');
  if (existing) {
    existing.remove();
  }

  const iframe = document.createElement('iframe');
  iframe.id = 'hrms-silent-print-frame';
  iframe.setAttribute('title', 'Print');
  // Must stay opacity:1 + visibility:visible or Chrome shows an empty preview.
  // Wide enough for multi-column employee sheets; keep visible so Chrome print preview is not blank.
  iframe.style.cssText = 'position:fixed;left:-10000px;top:0;width:1600px;height:900px;border:0;opacity:1;visibility:visible;background:#fff;';

  let cleaned = false;
  let printedAt = 0;

  const cleanup = () => {
    if (cleaned) {
      return;
    }
    cleaned = true;
    if (iframe.parentNode) {
      iframe.parentNode.removeChild(iframe);
    }
  };

  const printFrame = () => {
    const win = iframe.contentWindow;
    if (! win) {
      cleanup();
      return;
    }

    try {
      win.addEventListener('afterprint', () => {
        if (! printedAt || (Date.now() - printedAt) < 400) {
          return;
        }
        cleanup();
      });
    } catch (e) {}

    printedAt = Date.now();

    try {
      win.focus();
      win.print();
    } catch (e) {
      cleanup();
    }

    setTimeout(() => {
      if (! cleaned) {
        cleanup();
      }
    }, 120000);
  };

  document.body.appendChild(iframe);

  const doc = iframe.contentDocument || iframe.contentWindow.document;
  doc.open();
  doc.write(html);
  doc.close();

  // Give wide tables a beat to layout before print (avoids blank Chrome preview).
  requestAnimationFrame(() => {
    setTimeout(printFrame, 200);
  });
})()
JS;
    }

    public static function openFromUrlJs(string $url): string
    {
        $encoded = json_encode($url, JSON_UNESCAPED_SLASHES);

        return <<<JS
(() => {
  const url = {$encoded};
  if (! url) {
    return;
  }

  const existing = document.getElementById('hrms-silent-print-frame');
  if (existing) {
    existing.remove();
  }

  const iframe = document.createElement('iframe');
  iframe.id = 'hrms-silent-print-frame';
  iframe.setAttribute('title', 'Print');
  iframe.style.cssText = 'position:fixed;left:-10000px;top:0;width:1100px;height:850px;border:0;opacity:1;visibility:visible;background:#fff;';

  let cleaned = false;
  let printedAt = 0;

  const cleanup = () => {
    if (cleaned) {
      return;
    }
    cleaned = true;
    if (iframe.parentNode) {
      iframe.parentNode.removeChild(iframe);
    }
  };

  iframe.addEventListener('load', () => {
    const win = iframe.contentWindow;
    if (! win) {
      cleanup();
      return;
    }

    try {
      win.addEventListener('afterprint', () => {
        if (! printedAt || (Date.now() - printedAt) < 400) {
          return;
        }
        cleanup();
      });
    } catch (e) {}

    printedAt = Date.now();

    try {
      win.focus();
      win.print();
    } catch (e) {
      cleanup();
    }
  }, { once: true });

  document.body.appendChild(iframe);
  iframe.src = url;

  setTimeout(() => {
    if (! cleaned) {
      cleanup();
    }
  }, 120000);
})()
JS;
    }
}
