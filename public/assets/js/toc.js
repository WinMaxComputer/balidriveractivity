(function () {
  document.querySelectorAll('[data-toc-scope]').forEach(function (nav) {
    var scope = document.querySelector(nav.getAttribute('data-toc-scope'));
    if (!scope) return;

    var exclude = nav.getAttribute('data-toc-exclude');
    var levels = nav.getAttribute('data-toc-levels') || 'h1, h2, h3, h4';
    var body = nav.querySelector('.toc-body');
    var mobile = window.matchMedia('(max-width: 991px)');
    var observer = null;
    var timer = null;

    function build() {
      var used = {};
      var items = [];

      scope.querySelectorAll(levels).forEach(function (heading) {
        var text = heading.textContent.replace(/\s+/g, ' ').trim();
        if (!text || nav.contains(heading)) return;
        if (exclude && heading.closest(exclude)) return;

        if (!heading.id || used[heading.id]) {
          var base = text.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'section';
          var id = base;
          for (var i = 2; used[id] || document.getElementById(id); i++) id = base + '-' + i;
          heading.id = id;
        }
        used[heading.id] = true;
        items.push({ id: heading.id, text: text, level: heading.tagName <= 'H2' ? 2 : 3, el: heading });
      });

      if (observer) observer.disconnect();
      body.innerHTML = '';

      if (items.length < 2) {
        nav.hidden = true;
        return;
      }

      var list = document.createElement('ul');
      list.className = 'toc-list';
      var links = {};
      items.forEach(function (item) {
        var li = document.createElement('li');
        li.className = 'toc-level-' + item.level;
        var a = document.createElement('a');
        a.href = '#' + item.id;
        a.textContent = item.text;
        li.appendChild(a);
        list.appendChild(li);
        links[item.id] = a;
      });
      body.appendChild(list);
      var firstBuild = nav.hidden;
      nav.hidden = false;
      if (firstBuild && mobile.matches) nav.open = false;

      list.addEventListener('click', function (event) {
        if (event.target.closest('a') && mobile.matches) nav.open = false;
      });

      if (!('IntersectionObserver' in window)) return;
      observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting || !links[entry.target.id]) return;
          Object.keys(links).forEach(function (key) { links[key].classList.remove('active'); });
          links[entry.target.id].classList.add('active');
        });
      }, { rootMargin: '-90px 0px -70% 0px' });
      items.forEach(function (item) { observer.observe(item.el); });
    }

    build();

    if ('MutationObserver' in window) {
      new MutationObserver(function (mutations) {
        var relevant = mutations.some(function (m) { return !nav.contains(m.target); });
        if (!relevant) return;
        clearTimeout(timer);
        timer = setTimeout(build, 200);
      }).observe(scope, { childList: true, subtree: true, characterData: true });
    }
  });
})();
