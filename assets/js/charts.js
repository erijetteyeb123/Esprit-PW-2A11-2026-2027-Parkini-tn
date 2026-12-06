/* Graphiques circulaires (donut) du dashboard admin - SVG pur, sans bibliothèque (compatible CSP).
   Usage : <div class="donut" data-donut='[{"label":"..","value":3,"color":"#39b879"}]'></div> */
(function () {
  'use strict';
  var NS = 'http://www.w3.org/2000/svg';
  function el(name, attrs) {
    var n = document.createElementNS(NS, name);
    for (var k in attrs) n.setAttribute(k, attrs[k]);
    return n;
  }

  document.querySelectorAll('[data-donut]').forEach(function (box) {
    var data;
    try { data = JSON.parse(box.getAttribute('data-donut')); } catch (e) { return; }
    var total = data.reduce(function (s, d) { return s + d.value; }, 0);

    var wrap = document.createElement('div');
    wrap.className = 'donut-wrap';
    var svg = el('svg', { viewBox: '0 0 36 36', role: 'img', 'aria-label': 'Graphique circulaire' });
    svg.appendChild(el('circle', { cx: 18, cy: 18, r: 15.9155, fill: 'none', stroke: '#eef3f9', 'stroke-width': 4.5 }));

    var offset = 0;
    if (total > 0) {
      data.forEach(function (d) {
        if (d.value <= 0) return;
        var pct = d.value / total * 100;
        var seg = el('circle', {
          cx: 18, cy: 18, r: 15.9155, fill: 'none', stroke: d.color, 'stroke-width': 4.5,
          'stroke-dasharray': (pct - (data.length > 1 && pct < 100 ? 0.6 : 0)).toFixed(2) + ' ' + (100 - pct + (data.length > 1 && pct < 100 ? 0.6 : 0)).toFixed(2),
          'stroke-dashoffset': (25 - offset).toFixed(2), 'class': 'donut-seg'
        });
        var t = el('title', {});
        t.textContent = d.label + ' : ' + d.value + ' (' + Math.round(pct) + ' %)';
        seg.appendChild(t);
        svg.appendChild(seg);
        offset += pct;
      });
    }
    wrap.appendChild(svg);

    var center = document.createElement('div');
    center.className = 'donut-center';
    center.innerHTML = '<strong></strong><span>total</span>';
    center.firstChild.textContent = total;
    wrap.appendChild(center);
    box.appendChild(wrap);

    var legend = document.createElement('ul');
    legend.className = 'donut-legend';
    data.forEach(function (d) {
      var li = document.createElement('li');
      var dot = document.createElement('i');
      dot.style.background = d.color;
      var txt = document.createElement('span');
      txt.textContent = d.label;
      var num = document.createElement('b');
      num.textContent = d.value + (total > 0 ? ' (' + Math.round(d.value / total * 100) + ' %)' : '');
      li.appendChild(dot); li.appendChild(txt); li.appendChild(num);
      legend.appendChild(li);
    });
    box.appendChild(legend);
    if (total === 0) {
      var empty = document.createElement('p');
      empty.className = 'donut-empty';
      empty.textContent = 'Aucune donnée pour le moment.';
      box.appendChild(empty);
    }
  });
})();
