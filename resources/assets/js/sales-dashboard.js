(function () {
  "use strict";

 /* Registration Trends */
 var registrationTrendsData = window.dashboardData?.registrationTrends || { labels: [], data: [] };
 
 // Prepare series data - create three series for mixed chart (line, area, bar)
 var registrationSeries = [];
 
 // Series 1: New Registrations (Line chart - like "Sales")
 if (registrationTrendsData.data && Array.isArray(registrationTrendsData.data)) {
   registrationSeries.push({
     name: "New Registrations",
     data: registrationTrendsData.data,
     type: "line"
   });
 } else {
   registrationSeries.push({
     name: "New Registrations",
     data: registrationTrendsData.data || [],
     type: "line"
   });
 }
 
 // Series 2: Renewals (Area chart - like "Profit")
 if (registrationTrendsData.renewalData && Array.isArray(registrationTrendsData.renewalData)) {
   registrationSeries.push({
     name: "Renewals",
     data: registrationTrendsData.renewalData,
     type: "area"
   });
 } else {
   // Use empty array or calculate from data if available
   registrationSeries.push({
     name: "Renewals",
     data: [],
     type: "area"
   });
 }
 
 // Series 3: Total Applications (Bar chart - like "Growth")
 if (registrationTrendsData.totalData && Array.isArray(registrationTrendsData.totalData)) {
   registrationSeries.push({
     name: "Total Applications",
     data: registrationTrendsData.totalData,
     type: "bar"
   });
 } else {
   // Calculate total from new registrations and renewals if available
   var totalData = [];
   if (registrationTrendsData.data && Array.isArray(registrationTrendsData.data)) {
     totalData = registrationTrendsData.data.map((val, idx) => {
       var renewal = registrationTrendsData.renewalData && registrationTrendsData.renewalData[idx] ? registrationTrendsData.renewalData[idx] : 0;
       return val + renewal;
     });
   }
   registrationSeries.push({
     name: "Total Applications",
     data: totalData,
     type: "bar"
   });
 }
 
 var registrationTrendsOptions = {
  chart: {
    height: 290,
    type: 'line', // Base type for mixed charts
    toolbar: {
      show: false,
    },
    dropShadow: {
      enabled: true,
      enabledOnSeries: undefined,
      top: 10,
      left: 0,
      blur: 1,
      color: ["rgba(0, 0, 0, 0.1)"],
      opacity: 0.3,
    },
  },
  grid: {
    show: true,
    borderColor: "rgba(119, 119, 142, 0.1)",
    strokeDashArray: 4,
  },
  dataLabels: {
    enabled: false,
  },
  stroke: {
    width: [1.5, 1.5, 1], // Different widths for line, area, bar
    curve: ["smooth", "straight"], // Smooth for line, straight for area
    dashArray: [4, 4, 0], // Dashed line, dashed area, solid bar
  },
  legend: {
    show: true,
    position: "top",
    horizontalAlign: "center",
    fontWeight: 600,
    fontSize: "11px",
    tooltipHoverFormatter: function (val, opts) {
      return (
        val +
        " - " +
        opts.w.globals.series[opts.seriesIndex][opts.dataPointIndex] +
        ""
      );
    },
    labels: {
      colors: "#74767c",
    },
    markers: {
      strokeWidth: 0,
      size: 4,
      shape: "circle",
      radius: 12,
      offsetX: 0,
      offsetY: 0,
    },
  },
  series: registrationSeries,
  plotOptions: {
    bar: {
      horizontal: false,
      borderRadius: 6,
      borderRadiusApplication: "all",
      borderRadiusWhenStacked: "last",
      columnWidth: "15%",
    },
  },
  fill: {
    type: ['solid', 'solid', 'solid'],
    gradient: {
      opacityFrom: 0.6,
      opacityTo: 1,
    },
  },
  colors: (function() {
    var root = document.getElementById('nvqf-dashboard-root');
    if (root && document.querySelector('#registration-trends') && root.contains(document.querySelector('#registration-trends'))) {
      var r = getComputedStyle(root);
      var c1 = r.getPropertyValue('--nvqf-palette-1-rgb').trim() || '92, 103, 247';
      var c2 = r.getPropertyValue('--nvqf-palette-2-rgb').trim() || '227, 84, 212';
      var c3 = r.getPropertyValue('--nvqf-palette-3-rgb').trim() || '92, 103, 247';
      return ['rgba(' + c1 + ', 1)', 'rgba(' + c2 + ', 0.6)', 'rgba(' + c3 + ', 1)'];
    }
    return ["rgba(227, 84, 212, 1)", "rgba(255, 93, 159, 0.06)", "rgba(var(--primary-rgb))"];
  })(),
  yaxis: {
    title: {
      style: {
        color: "#adb5be",
        fontSize: "14px",
        fontFamily: "poppins, sans-serif",
        fontWeight: 600,
        cssClass: "apexcharts-yaxis-label",
      },
    },
    labels: {
      style: {
        colors: "#8c9097",
        fontSize: "11px",
        fontWeight: 600,
      },
    },
  },
  xaxis: {
    type: "category",
    categories: registrationTrendsData.labels || [],
    axisBorder: {
      show: true,
      color: "rgba(119, 119, 142, 0.05)",
      offsetX: 0,
      offsetY: 0,
    },
    axisTicks: {
      show: true,
      borderType: "solid",
      color: "rgba(119, 119, 142, 0.05)",
      width: 6,
      offsetX: 0,
      offsetY: 0,
    },
    labels: {
      rotate: -90, // Vertical labels like Sales Overview
      style: {
        colors: "#8c9097",
        fontSize: "11px",
        fontWeight: 600,
        cssClass: "apexcharts-xaxis-label",
      },
    },
  },
};

// Function to initialize/update Registration Trends chart
window.initRegistrationTrendsChart = function() {
  var chartElement = document.querySelector("#registration-trends");
  if (!chartElement) {
    return;
  }
  
  // Get latest data from window.dashboardData
  var registrationTrendsData = window.dashboardData?.registrationTrends || { labels: [], data: [] };
  
  // Prepare series data
  var registrationSeries = [];
  
  // Series 1: New Registrations (Line chart)
  if (registrationTrendsData.data && Array.isArray(registrationTrendsData.data)) {
    registrationSeries.push({
      name: "New Registrations",
      data: registrationTrendsData.data,
      type: "line"
    });
  } else {
    registrationSeries.push({
      name: "New Registrations",
      data: registrationTrendsData.data || [],
      type: "line"
    });
  }
  
  // Series 2: Renewals (Area chart)
  if (registrationTrendsData.renewalData && Array.isArray(registrationTrendsData.renewalData)) {
    registrationSeries.push({
      name: "Renewals",
      data: registrationTrendsData.renewalData,
      type: "area"
    });
  } else {
    registrationSeries.push({
      name: "Renewals",
      data: [],
      type: "area"
    });
  }
  
  // Series 3: Total Applications (Bar chart)
  if (registrationTrendsData.totalData && Array.isArray(registrationTrendsData.totalData)) {
    registrationSeries.push({
      name: "Total Applications",
      data: registrationTrendsData.totalData,
      type: "bar"
    });
  } else {
    var totalData = [];
    if (registrationTrendsData.data && Array.isArray(registrationTrendsData.data)) {
      totalData = registrationTrendsData.data.map((val, idx) => {
        var renewal = registrationTrendsData.renewalData && registrationTrendsData.renewalData[idx] ? registrationTrendsData.renewalData[idx] : 0;
        return val + renewal;
      });
    }
    registrationSeries.push({
      name: "Total Applications",
      data: totalData,
      type: "bar"
    });
  }
  
  // Use taller chart when inside registration dashboard (right column has two stacked cards)
  var chartHeight = 290;
  var root = document.getElementById('nvqf-dashboard-root');
  var el = document.querySelector('#registration-trends');
  if (root && el && root.contains(el)) {
    chartHeight = 330;
  }
  // Build complete options object with new data
  var options = {
    chart: {
      height: chartHeight,
      type: 'line',
      toolbar: {
        show: false,
      },
      dropShadow: {
        enabled: true,
        enabledOnSeries: undefined,
        top: 10,
        left: 0,
        blur: 1,
        color: ["rgba(0, 0, 0, 0.1)"],
        opacity: 0.3,
      },
    },
    grid: {
      show: true,
      borderColor: "rgba(119, 119, 142, 0.1)",
      strokeDashArray: 4,
    },
    dataLabels: {
      enabled: false,
    },
    stroke: {
      width: [1.5, 1.5, 1],
      curve: ["smooth", "straight"],
      dashArray: [4, 4, 0],
    },
    legend: {
      show: true,
      position: "top",
      horizontalAlign: "center",
      fontWeight: 600,
      fontSize: "11px",
      tooltipHoverFormatter: function (val, opts) {
        return (
          val +
          " - " +
          opts.w.globals.series[opts.seriesIndex][opts.dataPointIndex] +
          ""
        );
      },
      labels: {
        colors: "#74767c",
      },
      markers: {
        strokeWidth: 0,
        size: 4,
        shape: "circle",
        radius: 12,
        offsetX: 0,
        offsetY: 0,
      },
    },
    series: registrationSeries,
    plotOptions: {
      bar: {
        horizontal: false,
        borderRadius: 6,
        borderRadiusApplication: "all",
        borderRadiusWhenStacked: "last",
        columnWidth: "15%",
      },
    },
    fill: {
      type: ['solid', 'solid', 'solid'],
      gradient: {
        opacityFrom: 0.6,
        opacityTo: 1,
      },
    },
    colors: (function() {
      var root = document.getElementById('nvqf-dashboard-root');
      var el = document.querySelector('#registration-trends');
      if (root && el && root.contains(el)) {
        var r = getComputedStyle(root);
        var c1 = r.getPropertyValue('--nvqf-palette-1-rgb').trim() || '92, 103, 247';
        var c2 = r.getPropertyValue('--nvqf-palette-2-rgb').trim() || '227, 84, 212';
        var c3 = r.getPropertyValue('--nvqf-palette-3-rgb').trim() || '92, 103, 247';
        return ['rgba(' + c1 + ', 1)', 'rgba(' + c2 + ', 0.6)', 'rgba(' + c3 + ', 1)'];
      }
      return ["rgba(227, 84, 212, 1)", "rgba(255, 93, 159, 0.06)", "rgba(var(--primary-rgb))"];
    })(),
    yaxis: {
      title: {
        style: {
          color: "#adb5be",
          fontSize: "14px",
          fontFamily: "poppins, sans-serif",
          fontWeight: 600,
          cssClass: "apexcharts-yaxis-label",
        },
      },
      labels: {
        style: {
          colors: "#8c9097",
          fontSize: "11px",
          fontWeight: 600,
        },
      },
    },
    xaxis: {
      type: "category",
      categories: registrationTrendsData.labels || [],
      axisBorder: {
        show: true,
        color: "rgba(119, 119, 142, 0.05)",
        offsetX: 0,
        offsetY: 0,
      },
      axisTicks: {
        show: true,
        borderType: "solid",
        color: "rgba(119, 119, 142, 0.05)",
        width: 6,
        offsetX: 0,
        offsetY: 0,
      },
      labels: {
        rotate: -90,
        style: {
          colors: "#8c9097",
          fontSize: "11px",
          fontWeight: 600,
          cssClass: "apexcharts-xaxis-label",
        },
      },
    },
  };
  
  // If chart already exists, update it; otherwise create new one
  if (window.registrationTrendsChart) {
    try {
      window.registrationTrendsChart.updateOptions({
        series: registrationSeries,
        xaxis: {
          categories: registrationTrendsData.labels || []
        }
      }, false, true);
    } catch (e) {
      console.error('Error updating chart:', e);
    }
  } else {
    window.registrationTrendsChart = new ApexCharts(chartElement, options);
    window.registrationTrendsChart.render();
  }
};

// Initialize chart on load
if (document.querySelector("#registration-trends")) {
  window.initRegistrationTrendsChart();
}
/* Registration Trends */

   /* Visit Status */
   var visitStatusData = window.dashboardData?.visitStatus || {};
   var visitStatusLabels = Object.keys(visitStatusData);
   var visitStatusValues = Object.values(visitStatusData);
   var totalVisits = visitStatusValues.reduce((a, b) => a + b, 0);
   
   var visitStatusOptions = {
    series: visitStatusValues,
    labels: visitStatusLabels,
    chart: {
      height: 175,
      type: 'donut',
    },
    dataLabels: {
      enabled: false,
    },
    legend: {
      show: true,
      position: 'bottom',
      horizontalAlign: 'center',
      height: 52,
      markers: {
        width: 8,
        height: 8,
        radius: 2,
        shape: "circle",
        size: 4,
        strokeWidth: 0
      },
      offsetY: 10,
    },
    stroke: {
      show: true,
      curve: 'smooth',
      lineCap: 'round',
      colors: "#fff",
      width: 0,
      dashArray: 0,
    },
    plotOptions: {
      pie: {
        startAngle: -90,
        endAngle: 90,
        offsetY: 10,
        expandOnClick: false,
        donut: {
          size: '80%',
          background: 'transparent',
          labels: {
            show: true,
            name: {
              show: true,
              fontSize: '20px',
              color: '#495057',
              offsetY: -25
            },
            value: {
              show: true,
              fontSize: '15px',
              color: undefined,
              offsetY: -20,
              formatter: function (val) {
                return val + ""
              }
            },
            total: {
              show: true,
              showAlways: true,
              label: 'Total',
              fontSize: '22px',
              fontWeight: 600,
              color: '#495057',
              formatter: function () {
                return totalVisits
              }
            }

          }
        }
      }
    },
    grid: {
      padding: {
        bottom: -100
      }
    },
    colors: ["rgba(var(--primary-rgb))", "rgba(227, 84, 212, 1)", "rgba(255, 93, 159, 1)", "rgba(255, 142, 111, 1)", "rgba(158, 92, 247, 1)"],
  };
  
  if (document.querySelector("#visit-status")) {
    var visitStatusChart = new ApexCharts(document.querySelector("#visit-status"), visitStatusOptions);
    visitStatusChart.render();
  }
  /* Visit Status */

  /* Sales Statistics */
  var options = {
    series: [{
      name: 'Total',
      type: 'bar',
      data: [80, 90, 59, 86, 120, 165, 115]
    }, {
      name: 'This Year',
      type: 'bar',
      data: [55, 25, 25, 165, 75, 64, 70]
    }, {
      name: 'Last Year',
      type: 'bar',
      data: [71, 97, 72, 52, 73, 51, 71]
    }
    ],
    chart: {
      height: 265,
      type: 'line',
      stacked: {
        enabled: true,
      },
      toolbar: {
        show: false,
      }
    },
    grid: {
      borderColor: '#f1f1f1',
      strokeDashArray: 3
    },
    legend: {
      show: true,
      position: 'bottom',
      horizontalAlign: 'center',
      markers: {
        shape: "circle",
        size: 4,
        strokeWidth: 0
      },
    },
    stroke: {
      curve: 'smooth',
      width: [0],
    },
    plotOptions: {
      bar: {
        columnWidth: "30%",
        borderRadius: [3],
        borderRadiusWhenStacked: "all",
      }
    },
    colors: ["rgba(var(--primary-rgb))", "rgba(227, 84, 212, 1)", "rgba(255, 142, 111, 1)"],
    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
  };
  
  if (document.querySelector("#sales-statistics")) {
    var chart1 = new ApexCharts(document.querySelector("#sales-statistics"), options);
    chart1.render();
  }
  /* Sales Statistics */

   // linegraph1
   var options = {
    chart: {
        type: 'line',
        height: 30,
        width: 100,
        sparkline: {
        enabled: true
        },
        dropShadow: {
        enabled: false,
        blur: 3,
        opacity: 0.2,
        }
        },
        stroke: {
        show: true,
        curve: 'smooth',
        lineCap: 'butt',
        colors: undefined,
        width: 2,
        dashArray: 0,
        },
        fill: {
        gradient: {
        enabled: false
        }
    },
    series: [{
        name: 'Total Income',
        data: [0, 30, 10, 35, 26, 31, 14, 22, 40, 12]
    }],
    yaxis: {
        min: 0
    },
    colors: ['rgb(126, 103, 221)'],
};
if (document.querySelector("#line-graph1")) {
  var chart = new ApexCharts(document.querySelector("#line-graph1"), options);
  chart.render();
}

//linegarph2
var options = {
    chart: {
        type: 'line',
        height: 30,
        width: 100,
        sparkline: {
        enabled: true
        },
        dropShadow: {
        enabled: false,
        blur: 3,
        opacity: 0.2,
        }
        },
        stroke: {
        show: true,
        curve: 'smooth',
        lineCap: 'butt',
        colors: undefined,
        width: 2,
        dashArray: 0,
        },
        fill: {
        gradient: {
        enabled: false
        }
    },
    series: [{
        name: 'Total Income',
        data: [0, 20, 15, 25, 15, 25, 6, 25, 32, 15]
    }],
    yaxis: {
        min: 0
    },
    colors: ['rgb(227, 84, 212)'],
};
if (document.querySelector("#line-graph2")) {
  var chart = new ApexCharts(document.querySelector("#line-graph2"), options);
  chart.render();
}

//linegraph3
var options = {
    chart: {
        type: 'line',
        height: 30,
        width: 100,
        sparkline: {
        enabled: true
        },
        dropShadow: {
        enabled: false,
        blur: 3,
        opacity: 0.2,
        }
        },
        stroke: {
        show: true,
        curve: 'smooth',
        lineCap: 'butt',
        colors: undefined,
        width: 2,
        dashArray: 0,
        },
        fill: {
        gradient: {
        enabled: false
        }
    },
    series: [{
        name: 'Total Income',
        data: [0, 10, 30, 12, 16, 25, 4, 35, 26, 15]
    }],
    yaxis: {
        min: 0
    },
    colors: ['rgb(255, 93, 159)'],
};
if (document.querySelector("#line-graph3")) {
  var chart = new ApexCharts(document.querySelector("#line-graph3"), options);
  chart.render();
}

//linegraph4
var options = {
    chart: {
        type: 'line',
        height: 30,
        width: 100,
        sparkline: {
        enabled: true
        },
        dropShadow: {
        enabled: false,
        blur: 3,
        opacity: 0.2,
        }
        },
        stroke: {
        show: true,
        curve: 'smooth',
        lineCap: 'butt',
        colors: undefined,
        width: 2,
        dashArray: 0,
        },
        fill: {
        gradient: {
        enabled: false
        }
    },
    series: [{
        name: 'Total Income',
        data: [0, 12, 19, 26, 10, 18, 8, 17, 35, 14]
    }],
    yaxis: {
        min: 0
    },
    colors: ['rgb(255, 142, 111)'],
};
if (document.querySelector("#line-graph4")) {
  var chart = new ApexCharts(document.querySelector("#line-graph4"), options);
  chart.render();
}

//linegraph5
var options = {
    chart: {
        type: 'line',
        height: 30,
        width: 100,
        sparkline: {
        enabled: true
        },
        dropShadow: {
        enabled: false,
        blur: 3,
        opacity: 0.2,
        }
        },
        stroke: {
        show: true,
        curve: 'smooth',
        lineCap: 'butt',
        colors: undefined,
        width: 2,
        dashArray: 0,
        },
        fill: {
        gradient: {
        enabled: false
        }
    },
    series: [{
        name: 'Total Income',
        data: [0, 12, 19, 17, 35, 14, 26, 10, 18, 8]
    }],
    yaxis: {
        min: 0
    },
    colors: ['rgb(158, 92, 247)'],
};
if (document.querySelector("#line-graph5")) {
  var chart = new ApexCharts(document.querySelector("#line-graph5"), options);
  chart.render();
}

})();