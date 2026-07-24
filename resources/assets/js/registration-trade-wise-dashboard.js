(function () {
  "use strict";

  var TOP_TRADES_LIMIT = 10;
  var ROW_PALETTE_ORDER = [3, 4, 5, 6, 7, 8];
  var sectionEl = document.getElementById("registration-trade-wise-section");
  if (!sectionEl) return;

  function $(id) {
    return document.getElementById(id);
  }

  function fmt(n) {
    return (+n || 0).toLocaleString("en-PK");
  }

  function escapeHtml(value) {
    return String(value == null ? "" : value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function getLivewireComponent() {
    var componentId = sectionEl.getAttribute("data-livewire-id");
    if (!componentId || typeof window.Livewire === "undefined") {
      return null;
    }
    return window.Livewire.find(componentId) || null;
  }

  function getTradeData() {
    var data =
      window.dashboardData && window.dashboardData.registrationTradeWiseDemo;
    if (Array.isArray(data)) {
      return data.slice();
    }
    if (Array.isArray(window.registrationTradeWiseDemo)) {
      return window.registrationTradeWiseDemo.slice();
    }
    try {
      var raw = sectionEl.getAttribute("data-trade-wise");
      return raw ? JSON.parse(raw) : [];
    } catch (e) {
      return [];
    }
  }

  function sortTrades(trades) {
    return (trades || []).slice().sort(function (a, b) {
      return (Number(b.instituteCount) || 0) - (Number(a.instituteCount) || 0);
    });
  }

  function getTradeModal() {
    var modal = $("registration-trade-wise-modal");
    if (!modal) return null;

    if (modal.parentElement !== document.body) {
      document.body.appendChild(modal);
    }

    return modal;
  }

  function showModalLoader() {
    var loaderEl = $("registration-trade-wise-modal-loader");
    var contentEl = $("registration-trade-wise-modal-content");
    if (loaderEl) loaderEl.classList.remove("hidden");
    if (contentEl) {
      contentEl.classList.add("hidden");
      contentEl.innerHTML = "";
    }
  }

  function hideModalLoader() {
    var loaderEl = $("registration-trade-wise-modal-loader");
    var contentEl = $("registration-trade-wise-modal-content");
    if (loaderEl) loaderEl.classList.add("hidden");
    if (contentEl) contentEl.classList.remove("hidden");
  }

  function closeTradeModal() {
    var modal = getTradeModal();
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
    document.body.classList.remove("registration-geo-modal-open");
    hideModalLoader();
  }

  function openTradeModalShell(tradeSummary) {
    var modal = getTradeModal();
    var titleEl = $("registration-trade-wise-modal-title");
    var subEl = $("registration-trade-wise-modal-sub");
    if (!modal || !titleEl || !subEl) return false;

    titleEl.textContent = (tradeSummary && tradeSummary.title) || "Trade details";
    subEl.textContent = "Loading trade details...";
    showModalLoader();

    modal.classList.add("open");
    modal.setAttribute("aria-hidden", "false");
    document.body.classList.add("registration-geo-modal-open");

    return true;
  }

  function renderTradeModalContent(payload) {
    var titleEl = $("registration-trade-wise-modal-title");
    var subEl = $("registration-trade-wise-modal-sub");
    var contentEl = $("registration-trade-wise-modal-content");
    if (!titleEl || !subEl || !contentEl) return;

    titleEl.textContent = (payload && payload.title) || "Trade details";
    subEl.textContent = (payload && payload.subtitle) || "";
    contentEl.innerHTML = (payload && payload.bodyHtml) || "";
    hideModalLoader();
  }

  function showTradeModalError(message) {
    renderTradeModalContent({
      title: "Trade details",
      subtitle: "Unable to load trade information.",
      bodyHtml:
        '<p class="text-center text-textmuted dark:text-textmuted/50 py-4 mb-0">' +
        escapeHtml(message || "Something went wrong. Please try again.") +
        "</p>",
    });
  }

  function openTradeModal(tradeSummary) {
    if (!tradeSummary || !tradeSummary.id) return;

    if (!openTradeModalShell(tradeSummary)) return;

    var component = getLivewireComponent();
    if (!component) {
      showTradeModalError("Dashboard connection is unavailable.");
      return;
    }

    component
      .call("renderTradeWiseModal", Number(tradeSummary.id))
      .then(function (payload) {
        renderTradeModalContent(payload);
      })
      .catch(function () {
        showTradeModalError("Failed to load trade details.");
      });
  }

  function renderTradeNameCell(title, rowIndex) {
    var paletteIdx =
      ROW_PALETTE_ORDER[rowIndex % ROW_PALETTE_ORDER.length];

    return (
      '<td class="text-start">' +
      '<div class="flex items-center gap-2">' +
      '<span class="nvqf-dashboard-row-icon-wrap shrink-0" data-palette-index="' +
      paletteIdx +
      '" aria-hidden="true">' +
      '<i class="ri-tools-line text-[1rem]"></i>' +
      "</span>" +
      "<span>" +
      escapeHtml(title) +
      "</span>" +
      "</div></td>"
    );
  }

  function bindModalEvents() {
    var modal = getTradeModal();
    if (!modal) return;

    var closeBtn = $("registration-trade-wise-modal-close");
    if (closeBtn && !closeBtn.dataset.bound) {
      closeBtn.dataset.bound = "1";
      closeBtn.addEventListener("click", closeTradeModal);
    }
    if (!document.body.dataset.tradeModalEscBound) {
      document.body.dataset.tradeModalEscBound = "1";
      document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") closeTradeModal();
      });
    }
  }

  function renderTradeTable(trades) {
    var tbody = document.querySelector("#registration-trade-wise-table tbody");
    if (!tbody) return;

    var tableTrades = trades.slice(0, TOP_TRADES_LIMIT);
    if (!tableTrades.length) {
      tbody.innerHTML =
        '<tr><td colspan="5" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td></tr>';
      return;
    }

    tbody.innerHTML = tableTrades
      .map(function (trade, index) {
        var topDistrict = trade.topDistrict || null;
        var topDistrictLabel = topDistrict
          ? topDistrict.district + " (" + fmt(topDistrict.institutes) + ")"
          : "—";
        var share =
          trade.percent != null && !isNaN(Number(trade.percent))
            ? Number(trade.percent).toFixed(1)
            : "0.0";

        return (
          '<tr class="registration-trade-wise-row" data-qualification-id="' +
          escapeHtml(trade.id) +
          '">' +
          renderTradeNameCell(trade.title, index) +
          "<td class=\"text-center\">" +
          escapeHtml(trade.code || "—") +
          '</td><td class="text-center">' +
          fmt(trade.instituteCount) +
          '</td><td class="text-center">' +
          share +
          "%</td>" +
          '<td class="text-center">' +
          escapeHtml(topDistrictLabel) +
          "</td></tr>"
        );
      })
      .join("");

    tbody.querySelectorAll(".registration-trade-wise-row").forEach(function (row) {
      row.addEventListener("click", function () {
        tbody.querySelectorAll("tr").forEach(function (tr) {
          tr.classList.remove("sel");
        });
        row.classList.add("sel");

        var qualificationId = Number(row.getAttribute("data-qualification-id"));
        var tradeSummary = tableTrades.find(function (trade) {
          return Number(trade.id) === qualificationId;
        });

        openTradeModal(tradeSummary || { id: qualificationId });
      });
    });
  }

  window.initRegistrationTradeWiseReport = function () {
    var trades = sortTrades(getTradeData());
    bindModalEvents();
    renderTradeTable(trades);
  };

  bindModalEvents();
  window.initRegistrationTradeWiseReport();
})();
