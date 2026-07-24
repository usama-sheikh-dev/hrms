(function () {
  "use strict";

  var mapEl = document.getElementById("registration-geo-map");
  if (!mapEl) return;

  var sectionEl = document.getElementById("registration-geo-section");
  var dataUrl =
    (sectionEl && sectionEl.getAttribute("data-geo-data-url")) ||
    "/data/pm-dashboard-data.json";

  var DATA = {
    districts: [],
    institutes: [],
    summary: {},
    tradeWise: [],
  };
  var FILTER = {
    province: "all",
    region: "all",
    district: "all",
  };
  var map;
  var districtLayer;
  var instituteCluster;
  var regionColors = {};
  var geoTab = "region";
  var instituteTradesMap = {};

  var PALETTE = [
    "#E11D48",
    "#2563EB",
    "#059669",
    "#D97706",
    "#7C3AED",
    "#0891B2",
    "#DB2777",
    "#65A30D",
    "#EA580C",
    "#4F46E5",
  ];
  var ROW_PALETTE_ORDER = [3, 4, 5, 6, 7, 8];

  /** Pakistan viewport — prevents panning/zooming out to the full world map */
  var PAKISTAN_CENTER = [30.3753, 69.3451];
  var PAKISTAN_DEFAULT_ZOOM = 6;
  var PAKISTAN_MIN_ZOOM = 5;
  var PAKISTAN_MAX_ZOOM = 18;
  var PAKISTAN_BOUNDS = null;

  function getPakistanBounds() {
    if (PAKISTAN_BOUNDS) return PAKISTAN_BOUNDS;
    if (typeof L === "undefined") return null;
    PAKISTAN_BOUNDS = L.latLngBounds(
      [23.5, 60.5],
      [37.1, 77.8]
    );
    return PAKISTAN_BOUNDS;
  }

  function resetMapToPakistanView() {
    if (!map) return;
    var bounds = getPakistanBounds();
    if (bounds) {
      map.fitBounds(bounds, { padding: [12, 12], maxZoom: PAKISTAN_DEFAULT_ZOOM });
    } else {
      map.setView(PAKISTAN_CENTER, PAKISTAN_DEFAULT_ZOOM);
    }
  }

  function escapeHtml(value) {
    return String(value == null ? "" : value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function geoTabIconClass(tab) {
    if (tab === "region") return "ri-earth-line";
    if (tab === "district") return "ri-map-pin-2-line";
    return "ri-map-2-line";
  }

  function renderGeoNameCell(name, rowIndex) {
    var paletteIdx =
      ROW_PALETTE_ORDER[rowIndex % ROW_PALETTE_ORDER.length];
    var iconClass = geoTabIconClass(geoTab);

    return (
      '<td class="text-start">' +
      '<div class="flex items-center gap-2">' +
      '<span class="nvqf-dashboard-row-icon-wrap shrink-0" data-palette-index="' +
      paletteIdx +
      '" aria-hidden="true">' +
      '<i class="' +
      iconClass +
      ' text-[1rem]"></i>' +
      "</span>" +
      '<span class="font-medium">' +
      escapeHtml(name) +
      "</span>" +
      "</div></td>"
    );
  }

  function $(id) {
    return document.getElementById(id);
  }

  function fmt(n) {
    return (+n || 0).toLocaleString("en-PK");
  }

  function pct(n, t) {
    return t ? (((+n || 0) / t) * 100).toFixed(1) + "%" : "0%";
  }

  function hasActiveGeoFilter() {
    return (
      FILTER.province !== "all" ||
      FILTER.region !== "all" ||
      FILTER.district !== "all"
    );
  }

  function updateClearFilterVisibility() {
    var clearBtn = $("registration-geo-clear-filter");
    if (!clearBtn) return;
    clearBtn.classList.toggle("hidden", !hasActiveGeoFilter());
  }

  function filteredDistricts() {
    return DATA.districts.filter(function (d) {
      if (FILTER.province !== "all" && d.province !== FILTER.province)
        return false;
      if (FILTER.region !== "all" && d.region !== FILTER.region) return false;
      if (FILTER.district !== "all" && String(d.id) !== FILTER.district)
        return false;
      return true;
    });
  }

  function filteredInstitutes() {
    var distIds = {};
    filteredDistricts().forEach(function (d) {
      distIds[d.id] = true;
    });
    return DATA.institutes.filter(function (i) {
      return !!distIds[i.districtId];
    });
  }

  function sumDist(key) {
    return filteredDistricts().reduce(function (s, d) {
      return s + (+d[key] || 0);
    }, 0);
  }

  function assignRegionColors() {
    var regions = {};
    DATA.districts.forEach(function (d) {
      regions[d.region || "Unassigned"] = true;
    });
    Object.keys(regions).forEach(function (r, i) {
      regionColors[r] = PALETTE[i % PALETTE.length];
    });
  }

  function buildInstituteTradesMap() {
    instituteTradesMap = {};
    (DATA.tradeWise || []).forEach(function (t) {
      (t.institutes || []).forEach(function (i) {
        if (!instituteTradesMap[i.id]) instituteTradesMap[i.id] = [];
        instituteTradesMap[i.id].push(t.title);
      });
    });
  }

  function instituteStatusBadge(status, type) {
    var s = (status || "").toLowerCase();
    var cls =
      s.indexOf("complet") !== -1 ||
      s === "recommended" ||
      s === "visited" ||
      s === "printed"
        ? type === "visit"
          ? "visit"
          : "completed"
        : "pending";
    return (
      '<span class="registration-geo-tip-badge ' +
      cls +
      '">' +
      (status || "—") +
      "</span>"
    );
  }

  function instituteTooltipHtml(inst) {
    var tradeCount = (instituteTradesMap[inst.id] || []).length;
    return (
      '<div class="registration-geo-tip-title">' +
      inst.name +
      "</div>" +
      '<div class="registration-geo-tip-row"><b>Location</b><span>' +
      inst.district +
      ", " +
      inst.province +
      "</span></div>" +
      '<div class="registration-geo-tip-row"><b>Type</b><span>' +
      (inst.type || "—") +
      "</span></div>" +
      '<div class="registration-geo-tip-row"><b>Application</b><span>' +
      (inst.appType || "—") +
      "</span></div>" +
      "<div>" +
      instituteStatusBadge(inst.appStatus, "app") +
      " " +
      instituteStatusBadge(inst.visitStatus, "visit") +
      "</div>" +
      (tradeCount > 0
        ? '<div class="registration-geo-tip-row" style="margin-top:5px"><b>Trades</b><span>' +
          tradeCount +
          "</span></div>"
        : "") +
      '<div class="registration-geo-tip-hint">Click for full institute profile</div>'
    );
  }

  function buildModalIfNeeded() {
    var modal = $("registration-geo-modal");
    if (!modal) {
      modal = document.createElement("div");
      modal.id = "registration-geo-modal";
      modal.className = "registration-geo-modal";
      modal.setAttribute("role", "dialog");
      modal.setAttribute("aria-modal", "true");
      modal.setAttribute("aria-labelledby", "registration-geo-modal-title");
      modal.setAttribute("aria-hidden", "true");
      modal.innerHTML =
        '<div class="registration-geo-modal-box">' +
        '<div class="registration-geo-modal-hd">' +
        '<button type="button" id="registration-geo-modal-close" class="registration-geo-modal-x" aria-label="Close">&times;</button>' +
        '<h3 id="registration-geo-modal-title" class="mb-0">Details</h3>' +
        '<p id="registration-geo-modal-sub" class="mb-0"></p>' +
        "</div>" +
        '<div id="registration-geo-modal-body" class="registration-geo-modal-bd"></div>' +
        "</div>";
      document.body.appendChild(modal);
    }
    if (modal.parentElement !== document.body) {
      document.body.appendChild(modal);
    }
    document.querySelectorAll("#registration-geo-modal").forEach(function (el) {
      if (el !== modal) el.remove();
    });
    return modal;
  }

  function ensureModalPortal() {
    return buildModalIfNeeded();
  }

  function closeMapTooltips() {
    try {
      if (districtLayer && typeof districtLayer.eachLayer === "function") {
        districtLayer.eachLayer(function (layer) {
          if (
            layer &&
            typeof layer.isTooltipOpen === "function" &&
            layer.isTooltipOpen() &&
            typeof layer.closeTooltip === "function"
          ) {
            layer.closeTooltip();
          }
        });
      }
      if (instituteCluster && typeof instituteCluster.eachLayer === "function") {
        instituteCluster.eachLayer(function (layer) {
          if (
            layer &&
            typeof layer.isTooltipOpen === "function" &&
            layer.isTooltipOpen() &&
            typeof layer.closeTooltip === "function"
          ) {
            layer.closeTooltip();
          }
        });
      }
    } catch (err) {
      /* best-effort */
    }
    try {
      document.querySelectorAll(".leaflet-tooltip").forEach(function (el) {
        if (el && el.parentNode) {
          el.parentNode.removeChild(el);
        }
      });
    } catch (err2) {
      /* best-effort */
    }
  }

  function openModal(title, sub, bodyHtml) {
    var modal = ensureModalPortal();
    if (!modal) return;
    closeMapTooltips();
    $("registration-geo-modal-title").textContent = title || "Details";
    $("registration-geo-modal-sub").textContent = sub || "";
    $("registration-geo-modal-body").innerHTML = bodyHtml || "";
    modal.classList.add("open");
    modal.style.display = "flex";
    modal.removeAttribute("aria-hidden");
    document.body.classList.add("registration-geo-modal-open");
    requestAnimationFrame(function () {
      modal.style.display = "flex";
    });
  }

  function closeModal() {
    var modal = $("registration-geo-modal");
    if (!modal) return;
    modal.classList.remove("open");
    modal.style.display = "";
    modal.setAttribute("aria-hidden", "true");
    document.body.classList.remove("registration-geo-modal-open");
    closeMapTooltips();
  }

  function bindDistrictLayerEvents(layer, d) {
    var tooltipHtml =
      "<strong>" +
      d.name +
      "</strong><br>" +
      d.province +
      " · " +
      d.region +
      "<br><b>" +
      d.institutes +
      "</b> institutes · <b>" +
      d.totalApplications +
      "</b> apps";

    function onDistrictActivate(e) {
      if (e && L && L.DomEvent) {
        L.DomEvent.stopPropagation(e);
        if (e.originalEvent) {
          e.originalEvent.preventDefault();
        }
      }
      showDistrictModal(d);
      closeMapTooltips();
    }

    layer.on("mouseover", function () {
      layer
        .bindTooltip(tooltipHtml, {
          sticky: true,
          className: "registration-geo-rich-tip",
        })
        .openTooltip();
    });
    layer.on("click", onDistrictActivate);
  }

  function showDistrictModal(d) {
    var apps = Math.max(d.totalApplications, 1);
    var visits = Math.max(
      (d.recommended || 0) +
        (d.notRecommended || 0) +
        (d.inProcess || 0) +
        (d.visited || 0) +
        (d.visitPending || 0),
      1
    );
    var fields = [
      ["Institutes", d.institutes, ""],
      ["Applications", d.totalApplications, ""],
      [
        "New Registration",
        d.newRegistration,
        pct(d.newRegistration, apps),
      ],
      ["Renewals", d.renewal, pct(d.renewal, apps)],
      ["Completed", d.completed, pct(d.completed, apps)],
      ["Pending", d.pending, pct(d.pending, apps)],
      ["Recommended", d.recommended, pct(d.recommended, visits)],
      [
        "Certificates",
        d.certificatesPrinted,
        pct(d.certificatesPrinted, Math.max(d.institutes, 1)),
      ],
    ];
    openModal(
      d.name,
      (d.region || "—") + " · " + d.province,
      '<div class="registration-geo-stat-grid">' +
        fields
          .map(function (f) {
            return (
              '<div class="registration-geo-stat-cell"><div class="l">' +
              f[0] +
              '</div><div class="v">' +
              fmt(f[1]) +
              "</div>" +
              (f[2]
                ? '<div class="registration-geo-stat-pct">' + f[2] + "</div>"
                : "") +
              "</div>"
            );
          })
          .join("") +
        "</div>"
    );
  }

  function showInstituteModal(inst) {
    var trades = instituteTradesMap[inst.id] || [];
    var dist = DATA.districts.find(function (d) {
      return d.id === inst.districtId;
    });
    var fields = [
      ["Institute Type", inst.type],
      ["QAB", inst.qab],
      ["Application Type", inst.appType],
      ["Application Status", inst.appStatus],
      ["Visit Status", inst.visitStatus],
      ["District", inst.district],
      ["Province", inst.province],
    ];
    if (dist) {
      fields.push(["District Institutes", dist.institutes]);
      fields.push(["District Applications", dist.totalApplications]);
    }
    openModal(
      inst.name,
      "Institute ID " + inst.id + " · " + inst.district + ", " + inst.province,
      '<div class="registration-geo-stat-grid">' +
        fields
          .map(function (f) {
            return (
              '<div class="registration-geo-stat-cell"><div class="l">' +
              f[0] +
              '</div><div class="v">' +
              (f[1] != null ? f[1] : "—") +
              "</div></div>"
            );
          })
          .join("") +
        "</div>" +
        (trades.length
          ? '<h4 class="registration-geo-modal-section-title">Trades / Qualifications (' +
            trades.length +
            ")</h4><ul class=\"registration-geo-trade-list\">" +
            trades.map(function (t) {
              return "<li>" + t + "</li>";
            }).join("") +
            "</ul>"
          : '<p class="text-textmuted text-sm mt-3 mb-0">No assigned trades in demo data for this institute.</p>')
    );
  }

  function renderGeoTable() {
    var table = $("registration-geo-table");
    if (!table) return;
    var tbody = table.querySelector("tbody");
    if (!tbody) return;

    var dists = filteredDistricts();
    var totalInst = Math.max(sumDist("institutes"), 1);
    var rows = [];

    if (geoTab === "province") {
      var pmap = {};
      dists.forEach(function (d) {
        if (!pmap[d.province]) pmap[d.province] = { institutes: 0, apps: 0 };
        pmap[d.province].institutes += d.institutes;
        pmap[d.province].apps += d.totalApplications;
      });
      rows = Object.keys(pmap)
        .map(function (n) {
          return {
            name: n,
            institutes: pmap[n].institutes,
            apps: pmap[n].apps,
            key: n,
            type: "province",
          };
        })
        .sort(function (a, b) {
          return b.institutes - a.institutes;
        });
    } else if (geoTab === "region") {
      var rmap = {};
      dists.forEach(function (d) {
        var r = d.region || "Unassigned";
        if (!rmap[r]) rmap[r] = { institutes: 0, apps: 0 };
        rmap[r].institutes += d.institutes;
        rmap[r].apps += d.totalApplications;
      });
      rows = Object.keys(rmap)
        .map(function (n) {
          return {
            name: n,
            institutes: rmap[n].institutes,
            apps: rmap[n].apps,
            key: n,
            type: "region",
          };
        })
        .sort(function (a, b) {
          return b.institutes - a.institutes;
        });
    } else {
      rows = dists
        .slice()
        .sort(function (a, b) {
          return b.institutes - a.institutes;
        })
        .slice(0, 50)
        .map(function (d) {
          return {
            name: d.name,
            institutes: d.institutes,
            apps: d.totalApplications,
            key: d.id,
            type: "district",
            data: d,
          };
        });
    }

    tbody.innerHTML =
      rows
        .map(function (r, index) {
          return (
            '<tr class="registration-geo-row" data-key="' +
            r.key +
            '" data-type="' +
            r.type +
            '">' +
            renderGeoNameCell(r.name, index) +
            '<td class="text-center">' +
            fmt(r.institutes) +
            '</td><td class="text-center">' +
            fmt(r.apps) +
            '</td><td class="text-center">' +
            pct(r.institutes, totalInst) +
            "</td></tr>"
          );
        })
        .join("") ||
      '<tr><td colspan="4" class="text-center text-textmuted py-4">No data</td></tr>';

    tbody.querySelectorAll(".registration-geo-row").forEach(function (tr) {
      tr.addEventListener("click", function () {
        tbody.querySelectorAll("tr").forEach(function (x) {
          x.classList.remove("sel");
        });
        tr.classList.add("sel");
        var type = tr.getAttribute("data-type");
        var key = tr.getAttribute("data-key");
        if (type === "province") {
          FILTER.province = key;
          FILTER.region = "all";
          FILTER.district = "all";
        } else if (type === "region") {
          FILTER.region = key;
          FILTER.district = "all";
        } else {
          FILTER.district = key;
          var d = DATA.districts.find(function (x) {
            return String(x.id) === key;
          });
          if (d) FILTER.province = d.province;
        }
        renderGeoTable();
        refreshMap();
        if (type === "district") {
          var dist = DATA.districts.find(function (x) {
            return String(x.id) === key;
          });
          if (dist && map) {
            map.setView([dist.lat, dist.lng], 10);
            showDistrictModal(dist);
          }
        }
      });
    });

    updateClearFilterVisibility();
  }

  function refreshMap() {
    if (!map || typeof L === "undefined") return;

    var list = filteredDistricts();
    if (districtLayer) map.removeLayer(districtLayer);
    if (instituteCluster) map.removeLayer(instituteCluster);

    var maxI = Math.max(
      1,
      list.reduce(function (m, d) {
        return Math.max(m, d.institutes);
      }, 0)
    );

    districtLayer = L.layerGroup();
    list.forEach(function (d) {
      var color = regionColors[d.region || "Unassigned"] || "#64748B";
      var intensity = 0.2 + (d.institutes / maxI) * 0.6;
      var circle = L.circle([d.lat, d.lng], {
        radius: Math.max(8000, d.institutes * 3000 + 5000),
        color: color,
        weight: 2,
        fillColor: color,
        fillOpacity: intensity,
      });
      bindDistrictLayerEvents(circle, d);
      districtLayer.addLayer(circle);
      if (d.institutes > 0) {
        var labelMarker = L.marker([d.lat, d.lng], {
          icon: L.divIcon({
            className: "registration-geo-district-label",
            html:
              '<span class="registration-geo-district-count" style="background:' +
              color +
              '">' +
              d.institutes +
              "</span>",
            iconSize: [30, 30],
            iconAnchor: [15, 15],
          }),
          interactive: true,
          keyboard: false,
          zIndexOffset: 1000,
        });
        bindDistrictLayerEvents(labelMarker, d);
        districtLayer.addLayer(labelMarker);
      }
    });
    districtLayer.addTo(map);

    if (typeof L.markerClusterGroup === "function") {
      instituteCluster = L.markerClusterGroup({
        maxClusterRadius: 42,
        showCoverageOnHover: false,
        spiderfyOnMaxZoom: true,
        iconCreateFunction: function (c) {
          return L.divIcon({
            html:
              '<div class="registration-geo-cluster-icon">' +
              c.getChildCount() +
              "</div>",
            className: "",
            iconSize: [34, 34],
          });
        },
      });

      filteredInstitutes().forEach(function (inst) {
        var icon = L.divIcon({
          html: '<div class="registration-geo-inst-pin"></div>',
          iconSize: [14, 14],
          iconAnchor: [7, 7],
          className: "",
        });
        var m = L.marker([inst.lat, inst.lng], { icon: icon, alt: inst.name });
        m.bindTooltip(instituteTooltipHtml(inst), {
          sticky: true,
          direction: "top",
          offset: [0, -8],
          className: "registration-geo-institute-tip",
          opacity: 1,
        });
        m.on("mouseover", function () {
          m.openTooltip();
        });
        m.on("click", function (e) {
          if (L && L.DomEvent) {
            L.DomEvent.stopPropagation(e);
            if (e.originalEvent) e.originalEvent.preventDefault();
          }
          closeMapTooltips();
          showInstituteModal(inst);
        });
        instituteCluster.addLayer(m);
      });

      if (map.getZoom() >= 9) instituteCluster.addTo(map);
    }

    var side = $("registration-geo-map-side");
    if (side) {
      side.innerHTML =
        "<strong>" +
        list.length +
        "</strong> districts<br><strong>" +
        fmt(sumDist("institutes")) +
        "</strong> institutes<br><strong>" +
        fmt(sumDist("totalApplications")) +
        "</strong> applications";
    }

    var hint = $("registration-geo-map-hint");
    if (hint) {
      var z = map.getZoom();
      hint.style.opacity = z >= 9 ? "0" : "1";
      hint.textContent =
        z < 7
          ? "District view — zoom in to see institute pins"
          : "Institute pins visible — hover for summary, click for full profile";
    }
  }

  function initMap() {
    if (typeof L === "undefined") return;
    var bounds = getPakistanBounds();
    map = L.map("registration-geo-map", {
      scrollWheelZoom: true,
      attributionControl: false,
      maxBounds: bounds || undefined,
      maxBoundsViscosity: 1.0,
      minZoom: PAKISTAN_MIN_ZOOM,
      maxZoom: PAKISTAN_MAX_ZOOM,
    });
    if (bounds) {
      map.fitBounds(bounds, { padding: [12, 12], maxZoom: PAKISTAN_DEFAULT_ZOOM });
    } else {
      map.setView(PAKISTAN_CENTER, PAKISTAN_DEFAULT_ZOOM);
    }
    L.tileLayer(
      "https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png",
      { minZoom: PAKISTAN_MIN_ZOOM, maxZoom: PAKISTAN_MAX_ZOOM }
    ).addTo(map);
    map.on("zoomend", refreshMap);
    setTimeout(function () {
      map.invalidateSize();
      refreshMap();
    }, 150);
  }

  function bindTabs() {
    document.querySelectorAll("#registration-geo-tabs .registration-geo-tab").forEach(
      function (btn) {
        btn.addEventListener("click", function () {
          document
            .querySelectorAll("#registration-geo-tabs .registration-geo-tab")
            .forEach(function (x) {
              x.classList.remove("ti-btn-primary");
              x.classList.add("ti-btn-light");
              x.classList.remove("active");
            });
          btn.classList.remove("ti-btn-light");
          btn.classList.add("ti-btn-primary");
          btn.classList.add("active");
          geoTab = btn.getAttribute("data-tab") || "region";
          renderGeoTable();
        });
      }
    );
  }

  function bindModal() {
    buildModalIfNeeded();
    var closeBtn = $("registration-geo-modal-close");
    var modal = $("registration-geo-modal");
    if (closeBtn && !closeBtn.dataset.bound) {
      closeBtn.dataset.bound = "1";
      closeBtn.addEventListener("click", closeModal);
    }
    if (modal && !modal.dataset.bound) {
      modal.dataset.bound = "1";
      modal.addEventListener("click", function (e) {
        if (e.target === modal) closeModal();
      });
    }
    if (!document.body.dataset.registrationGeoModalEscBound) {
      document.body.dataset.registrationGeoModalEscBound = "1";
      document.addEventListener("keydown", function (e) {
        var activeModal = $("registration-geo-modal");
        if (e.key === "Escape" && activeModal && activeModal.classList.contains("open")) {
          closeModal();
        }
      });
    }
    var clearBtn = $("registration-geo-clear-filter");
    if (clearBtn) {
      clearBtn.addEventListener("click", function () {
        FILTER = { province: "all", region: "all", district: "all" };
        renderGeoTable();
        refreshMap();
        if (map) resetMapToPakistanView();
      });
    }
  }

  function renderAll() {
    assignRegionColors();
    buildInstituteTradesMap();
    renderGeoTable();
    if (map) refreshMap();
    else initMap();
  }

  function loadData() {
    if (
      window.registrationGeoDemoData &&
      Array.isArray(window.registrationGeoDemoData.districts)
    ) {
      DATA = window.registrationGeoDemoData;
      renderAll();
      return;
    }

    fetch(dataUrl + "?_=" + Date.now())
      .then(function (r) {
        if (!r.ok) throw new Error("Failed to load geo data");
        return r.json();
      })
      .then(function (json) {
        DATA = json || DATA;
        renderAll();
      })
      .catch(function () {
        // Demo geo data failed to load; map section stays empty.
      });
  }

  bindTabs();
  bindModal();
  loadData();

  if (typeof window.Livewire !== "undefined") {
    window.Livewire.hook("morph.updated", function () {
      buildModalIfNeeded();
      bindModal();
      if (map && typeof map.invalidateSize === "function") {
        setTimeout(function () {
          map.invalidateSize();
        }, 200);
      }
    });
  }

  window.addEventListener("nvqf-text-scale-changed", function () {
    if (map && typeof map.invalidateSize === "function") {
      setTimeout(function () {
        map.invalidateSize();
      }, 100);
    }
  });

  window.initRegistrationGeoDashboard = function () {
    if (map && typeof map.invalidateSize === "function") {
      map.invalidateSize();
      refreshMap();
    }
  };
})();
