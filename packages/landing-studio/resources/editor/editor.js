(function () {
  'use strict';

  var boot = window.LANDING_EDITOR || {};
  var definitions = boot.definitions || {};
  var token = String(boot.token || '');
  var previewBase = String(boot.previewBase || '/preview/');
  var site = clone(boot.site || {});

  var pageIndex = 0;
  var sectionIndex = null;
  var history = [];
  var future = [];
  var autosave = null;
  var saving = false;
  var focused = false;

  var dom = {
    pageSelect: byId('page-select'),
    sectionList: byId('section-list'),
    addType: byId('add-type'),
    addSection: byId('add-section'),
    properties: byId('properties'),
    status: byId('status'),
    save: byId('save'),
    undo: byId('undo'),
    redo: byId('redo'),
    frame: byId('frame'),
    preview: byId('preview'),
    showTheme: byId('show-theme'),
    showPage: byId('show-page'),
    addPage: byId('add-page')
  };

  function byId(id) {
    return document.getElementById(id);
  }

  function clone(value) {
    return JSON.parse(JSON.stringify(value));
  }

  function pages() {
    return Array.isArray(site.pages) ? site.pages : [];
  }

  function currentPage() {
    return pages()[pageIndex] || null;
  }

  function currentSection() {
    var page = currentPage();

    if (!page || sectionIndex === null || !Array.isArray(page.sections)) {
      return null;
    }

    return page.sections[sectionIndex] || null;
  }

  function definition(type) {
    return definitions[type] || { label: type, variants: [], fields: [] };
  }

  function sectionId() {
    let id = '';
    const alphabet = '0123456789abcdef';

    for (let index = 0; index < 8; index++) {
      id += alphabet.charAt(Math.floor(Math.random() * alphabet.length));
    }

    return id;
  }

  function slugify(value) {
    return String(value)
      .toLowerCase()
      .trim()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '') || 'halaman';
  }

  function fileName(slug) {
    return slug === '' ? 'index.html' : slug + '.html';
  }

  function previewUrl() {
    var page = currentPage();
    var slug = page ? String(page.slug || '') : '';

    return previewBase + fileName(slug) + '?v=' + Date.now();
  }

  function status(message, isError, isSaved) {
    if (!dom.status) {
      return;
    }

    dom.status.textContent = message;
    dom.status.className = 'status' + (isError ? ' error' : '') + (isSaved ? ' saved' : '');
  }

  function remember() {
    history.push(JSON.stringify(site));
    future = [];
    updateHistoryButtons();
  }

  function updateHistoryButtons() {
    if (dom.undo) {
      dom.undo.disabled = history.length === 0;
    }

    if (dom.redo) {
      dom.redo.disabled = future.length === 0;
    }
  }

  function undo() {
    if (history.length === 0) {
      return;
    }

    future.push(JSON.stringify(site));
    site = JSON.parse(history.pop());
    clampSelection();
    render();
    queue();
  }

  function redo() {
    if (future.length === 0) {
      return;
    }

    history.push(JSON.stringify(site));
    site = JSON.parse(future.pop());
    clampSelection();
    render();
    queue();
  }

  function clampSelection() {
    if (pageIndex >= pages().length) {
      pageIndex = 0;
    }

    var page = currentPage();

    if (!page || !Array.isArray(page.sections) || sectionIndex === null) {
      sectionIndex = null;

      return;
    }

    if (sectionIndex >= page.sections.length) {
      sectionIndex = page.sections.length === 0 ? null : page.sections.length - 1;
    }
  }

  function queue() {
    status('Perubahan belum disimpan');
    window.clearTimeout(autosave);
    autosave = window.setTimeout(function () {
      save(false);
    }, 900);
  }

  function save(manual) {
    window.clearTimeout(autosave);
    saving = true;
    status('Menyimpan…');

    window.fetch('/api/site', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Landing-Token': token
      },
      body: JSON.stringify({ site: site })
    }).then(function (response) {
      return response.json().then(function (data) {
        return { ok: response.ok, data: data };
      }).catch(function () {
        return { ok: false, data: {} };
      });
    }).then(function (result) {
      saving = false;

      if (!result.ok) {
        status(String(result.data.error || 'Gagal menyimpan.'), true);

        return;
      }

      if (result.data.site) {
        site = result.data.site;
        clampSelection();
        renderNavigator();
        renderProperties();
      }

      status('Tersimpan ' + new Date().toLocaleTimeString('id-ID'), false, true);
      reloadPreview();
    }).catch(function () {
      saving = false;
      status('Editor terputus dari server lokal.', true);
    });
  }

  function reloadPreview() {
    if (dom.preview) {
      dom.preview.src = previewUrl();
    }
  }

  function render() {
    renderPageSelect();
    renderNavigator();
    renderProperties();
    updateHistoryButtons();
  }

  function renderPageSelect() {
    if (!dom.pageSelect) {
      return;
    }

    dom.pageSelect.innerHTML = '';

    pages().forEach(function (page, index) {
      var option = document.createElement('option');
      option.value = String(index);
      option.textContent = String(page.title || ('Halaman ' + (index + 1)));
      option.selected = index === pageIndex;
      dom.pageSelect.appendChild(option);
    });
  }

  function renderNavigator() {
    if (!dom.sectionList) {
      return;
    }

    dom.sectionList.innerHTML = '';

    var page = currentPage();

    if (!page || !Array.isArray(page.sections) || page.sections.length === 0) {
      var empty = document.createElement('li');
      empty.className = 'notice';
      empty.textContent = 'Halaman ini belum punya section. Tambahkan dari pilihan di bawah.';
      dom.sectionList.appendChild(empty);

      return;
    }

    page.sections.forEach(function (section, index) {
      dom.sectionList.appendChild(sectionRow(section, index));
    });
  }

  function sectionRow(section, index) {
    var item = document.createElement('li');
    item.className = 'section-item'
      + (index === sectionIndex ? ' selected' : '')
      + (section.visible === false ? ' hidden-section' : '');

    var main = document.createElement('button');
    main.type = 'button';
    main.className = 'section-item__main';
    main.addEventListener('click', function () {
      sectionIndex = index;
      renderNavigator();
      renderProperties();
    });

    var name = document.createElement('span');
    name.className = 'section-item__name';
    name.textContent = definition(section.type).label || section.type;

    var variant = document.createElement('span');
    variant.className = 'section-item__variant';
    variant.textContent = String(section.variant || '');

    main.appendChild(name);
    main.appendChild(variant);

    var tools = document.createElement('div');
    tools.className = 'section-item__tools';
    tools.appendChild(toolButton('↑', 'Naikkan', function () {
      move(index, -1);
    }));
    tools.appendChild(toolButton('↓', 'Turunkan', function () {
      move(index, 1);
    }));
    tools.appendChild(toolButton(section.visible === false ? '○' : '●', 'Sembunyikan/tampilkan', function () {
      remember();
      section.visible = section.visible === false;
      render();
      queue();
    }));
    tools.appendChild(toolButton('⧉', 'Duplikat', function () {
      duplicate(index);
    }));
    tools.appendChild(toolButton('×', 'Hapus', function () {
      remove(index);
    }));

    item.appendChild(main);
    item.appendChild(tools);

    return item;
  }

  function toolButton(label, title, handler) {
    var button = document.createElement('button');
    button.type = 'button';
    button.textContent = label;
    button.title = title;
    button.setAttribute('aria-label', title);
    button.addEventListener('click', function (event) {
      event.stopPropagation();
      handler();
    });

    return button;
  }

  function move(index, delta) {
    var page = currentPage();
    var target = index + delta;

    if (!page || !Array.isArray(page.sections) || target < 0 || target >= page.sections.length) {
      return;
    }

    remember();

    var sections = page.sections;
    var moved = sections.splice(index, 1)[0];
    sections.splice(target, 0, moved);
    sectionIndex = target;
    render();
    queue();
  }

  function duplicate(index) {
    var page = currentPage();

    if (!page || !Array.isArray(page.sections)) {
      return;
    }

    remember();

    var copy = clone(page.sections[index]);
    copy.id = sectionId();
    page.sections.splice(index + 1, 0, copy);
    sectionIndex = index + 1;
    render();
    queue();
  }

  function remove(index) {
    var page = currentPage();

    if (!page || !Array.isArray(page.sections)) {
      return;
    }

    remember();
    page.sections.splice(index, 1);

    if (sectionIndex !== null && sectionIndex >= index) {
      sectionIndex = sectionIndex <= 0 ? null : sectionIndex - 1;
    }

    render();
    queue();
  }

  function addSection(type) {
    var page = currentPage();

    if (!page || !definitions[type]) {
      return;
    }

    remember();

    if (!Array.isArray(page.sections)) {
      page.sections = [];
    }

    var preset = definitions[type];
    page.sections.push({
      id: sectionId(),
      type: type,
      variant: (preset.variants && preset.variants[0]) || '',
      visible: true,
      content: clone(preset.defaults || {}),
      style: {}
    });

    sectionIndex = page.sections.length - 1;
    render();
    queue();
  }

  function addPage() {
    var title = window.prompt('Judul halaman baru', 'Halaman Baru');

    if (title === null) {
      return;
    }

    title = title.trim();

    if (title === '') {
      return;
    }

    var slug = slugify(title);
    var existing = pages().some(function (page) {
      return String(page.slug) === slug;
    });

    if (existing) {
      window.alert('Slug "' + slug + '" sudah dipakai. Pilih judul lain.');

      return;
    }

    remember();
    pages().push({
      title: title,
      slug: slug,
      nav: true,
      seo: { title: title, description: '', image: '', noindex: false },
      sections: [{
        id: sectionId(),
        type: 'hero',
        variant: 'centered',
        visible: true,
        content: clone((definitions.hero || {}).defaults || {}),
        style: {}
      }]
    });

    pageIndex = pages().length - 1;
    sectionIndex = null;
    render();
    queue();
  }

  function renderProperties() {
    if (!dom.properties) {
      return;
    }

    dom.properties.innerHTML = '';

    var section = currentSection();

    if (section) {
      renderSectionProperties(section);
    } else {
      renderSiteProperties();
      renderPageProperties();
      renderThemeProperties();
    }
  }

  function heading(text, subtitle) {
    var title = document.createElement('h2');
    title.textContent = text;
    dom.properties.appendChild(title);

    if (subtitle) {
      var sub = document.createElement('p');
      sub.className = 'sub';
      sub.textContent = subtitle;
      dom.properties.appendChild(sub);
    }
  }

  function group(text) {
    var title = document.createElement('h3');
    title.textContent = text;
    dom.properties.appendChild(title);
  }

  function renderSectionProperties(section) {
    var preset = definition(section.type);
    heading(preset.label || section.type, 'Section');

    var variantField = document.createElement('label');
    variantField.className = 'field';
    var variantLabel = document.createElement('span');
    variantLabel.textContent = 'Varian layout';
    variantField.appendChild(variantLabel);

    var select = document.createElement('select');
    (preset.variants || []).forEach(function (variant) {
      var option = document.createElement('option');
      option.value = variant;
      option.textContent = variant;
      option.selected = String(section.variant) === variant;
      select.appendChild(option);
    });
    select.addEventListener('change', function () {
      remember();
      section.variant = select.value;
      renderNavigator();
      queue();
    });
    variantField.appendChild(select);
    dom.properties.appendChild(variantField);

    var visible = checkbox('Tampilkan section', section.visible !== false);
    visible.input.addEventListener('change', function () {
      remember();
      section.visible = visible.input.checked;
      renderNavigator();
      queue();
    });
    dom.properties.appendChild(visible.field);

    group('Konten');

    (preset.fields || []).forEach(function (field) {
      dom.properties.appendChild(fieldControl(field, section.content || {}));
    });
  }

  function renderSiteProperties() {
    heading('Pengaturan situs', 'Berlaku untuk semua halaman.');

    dom.properties.appendChild(textControl('Nama situs', site.name || '', 'text', function (value) {
      site.name = value;
    }));

    dom.properties.appendChild(textControl('Deskripsi situs', site.description || '', 'textarea', function (value) {
      site.description = value;
    }));

    dom.properties.appendChild(textControl('Base URL (untuk SEO absolut)', site.baseUrl || '', 'url', function (value) {
      site.baseUrl = value;
    }));
  }

  function renderPageProperties() {
    var page = currentPage();

    if (!page) {
      return;
    }

    group('Halaman: ' + String(page.title || ''));

    dom.properties.appendChild(textControl('Judul halaman', page.title || '', 'text', function (value) {
      page.title = value;
      renderPageSelect();
      renderNavigator();
    }));

    dom.properties.appendChild(textControl('Slug (tanpa .html)', page.slug || '', 'text', function (value) {
      page.slug = value;
    }));

    var nav = checkbox('Tampilkan di navigasi', page.nav !== false);
    nav.input.addEventListener('change', function () {
      remember();
      page.nav = nav.input.checked;
      queue();
    });
    dom.properties.appendChild(nav.field);

    page.seo = page.seo || { title: '', description: '', image: '', noindex: false };

    dom.properties.appendChild(textControl('SEO title', page.seo.title || '', 'text', function (value) {
      page.seo.title = value;
    }));

    dom.properties.appendChild(textControl('SEO description', page.seo.description || '', 'textarea', function (value) {
      page.seo.description = value;
    }));

    dom.properties.appendChild(textControl('SEO image', page.seo.image || '', 'url', function (value) {
      page.seo.image = value;
    }));

    var noindex = checkbox('Jangan indeks (noindex)', page.seo.noindex === true);
    noindex.input.addEventListener('change', function () {
      remember();
      page.seo.noindex = noindex.input.checked;
      queue();
    });
    dom.properties.appendChild(noindex.field);
  }

  function renderThemeProperties() {
    var theme = site.theme || (site.theme = {});

    group('Tema');

    [
      ['primary', 'Warna utama'],
      ['accent', 'Warna aksen'],
      ['background', 'Latar'],
      ['surface', 'Permukaan'],
      ['text', 'Teks']
    ].forEach(function (pair) {
      dom.properties.appendChild(colorControl(pair[1], theme[pair[0]] || '#000000', function (value) {
        theme[pair[0]] = value;
      }));
    });

    dom.properties.appendChild(textControl('Radius sudut', theme.radius || '', 'text', function (value) {
      theme.radius = value;
    }));

    var field = document.createElement('label');
    field.className = 'field';
    var label = document.createElement('span');
    label.textContent = 'Font';
    field.appendChild(label);

    var select = document.createElement('select');

    [
      ['system', 'System UI'],
      ['serif', 'Serif'],
      ['mono', 'Monospace']
    ].forEach(function (pair) {
      var option = document.createElement('option');
      option.value = pair[0];
      option.textContent = pair[1];
      option.selected = String(theme.font || 'system') === pair[0];
      select.appendChild(option);
    });

    select.addEventListener('change', function () {
      remember();
      theme.font = select.value;
      queue();
    });

    field.appendChild(select);
    dom.properties.appendChild(field);
  }

  function textControl(label, value, type, apply) {
    var field = document.createElement('label');
    field.className = 'field';

    var text = document.createElement('span');
    text.textContent = label;
    field.appendChild(text);

    var input = document.createElement(type === 'textarea' ? 'textarea' : 'input');

    if (type !== 'textarea') {
      input.type = type === 'url' ? 'text' : type;
    }

    if (type === 'url') {
      input.placeholder = 'https://contoh.test atau halaman.html';
    }

    input.value = value;

    input.addEventListener('focus', function () {
      if (!focused) {
        remember();
        focused = true;
      }
    });
    input.addEventListener('blur', function () {
      focused = false;
    });

    input.addEventListener('input', function () {
      apply(input.value);
      queue();
    });

    input.addEventListener('change', function () {
      apply(input.value);

      if (type === 'url' || label.indexOf('Slug') === 0) {
        renderNavigator();
        renderPageSelect();
      }

      queue();
    });

    field.appendChild(input);

    return field;
  }

  function colorControl(label, value, apply) {
    var field = document.createElement('label');
    field.className = 'field';

    var text = document.createElement('span');
    text.textContent = label;
    field.appendChild(text);

    var input = document.createElement('input');
    input.type = 'color';
    input.value = /^#[0-9a-fA-F]{6}$/.test(value) ? value : '#000000';
    input.addEventListener('focus', function () {
      remember();
    });
    input.addEventListener('input', function () {
      apply(input.value);
      queue();
    });

    field.appendChild(input);

    return field;
  }

  function checkbox(label, checked) {
    var field = document.createElement('label');
    field.className = 'field check';

    var input = document.createElement('input');
    input.type = 'checkbox';
    input.checked = checked;

    var text = document.createElement('span');
    text.textContent = label;

    field.appendChild(input);
    field.appendChild(text);

    return { field: field, input: input };
  }

  function fieldControl(field, content) {
    if (field.type === 'repeater') {
      return repeaterControl(field, content);
    }

    if (field.type === 'lines') {
      var wrapper = document.createElement('label');
      wrapper.className = 'field';
      var label = document.createElement('span');
      label.textContent = field.label;
      wrapper.appendChild(label);

      var area = document.createElement('textarea');
      var values = Array.isArray(content[field.key]) ? content[field.key] : [];
      area.value = values.join('\n');
      area.addEventListener('focus', function () {
        remember();
      });
      area.addEventListener('input', function () {
        content[field.key] = area.value.split('\n').map(function (line) {
          return line.trim();
        }).filter(function (line) {
          return line !== '';
        });
        queue();
      });
      wrapper.appendChild(area);

      return wrapper;
    }

    if (field.type === 'boolean') {
      var toggle = checkbox(field.label, content[field.key] === true);
      toggle.input.addEventListener('change', function () {
        remember();
        content[field.key] = toggle.input.checked;
        queue();
      });

      return toggle.field;
    }

    var type = field.type === 'textarea' ? 'textarea' : 'text';
    var control = textControl(field.label, content[field.key] === undefined ? '' : String(content[field.key]), type, function (value) {
      content[field.key] = value;
    });

    return control;
  }

  function repeaterControl(field, content) {
    var items = Array.isArray(content[field.key]) ? content[field.key] : (content[field.key] = []);

    var block = document.createElement('div');
    var title = document.createElement('h3');
    title.textContent = field.label;
    block.appendChild(title);

    items.forEach(function (item, index) {
      var card = document.createElement('div');
      card.className = 'repeater-item';

      var head = document.createElement('div');
      head.className = 'repeater-item__head';

      var caption = document.createElement('span');
      caption.textContent = 'Item ' + (index + 1);
      head.appendChild(caption);

      var removeButton = document.createElement('button');
      removeButton.type = 'button';
      removeButton.textContent = '×';
      removeButton.title = 'Hapus item';
      removeButton.addEventListener('click', function () {
        remember();
        items.splice(index, 1);
        renderProperties();
        queue();
      });
      head.appendChild(removeButton);

      card.appendChild(head);

      (field.fields || []).forEach(function (sub) {
        card.appendChild(fieldControl(sub, item));
      });

      block.appendChild(card);
    });

    var add = document.createElement('button');
    add.type = 'button';
    add.className = 'repeater-add';
    add.textContent = '+ Tambah ' + field.label.toLowerCase();
    add.addEventListener('click', function () {
      remember();
      var blank = {};
      (field.fields || []).forEach(function (sub) {
        blank[sub.key] = sub.type === 'lines' || sub.type === 'repeater' ? [] : (sub.type === 'boolean' ? false : '');
      });
      items.push(blank);
      renderProperties();
      queue();
    });
    block.appendChild(add);

    return block;
  }

  function bindEvents() {
    if (dom.pageSelect) {
      dom.pageSelect.addEventListener('change', function () {
        pageIndex = Number(dom.pageSelect.value) || 0;
        sectionIndex = null;
        renderNavigator();
        renderProperties();
        reloadPreview();
      });
    }

    if (dom.addSection) {
      dom.addSection.addEventListener('click', function () {
        addSection(dom.addType ? dom.addType.value : '');
      });
    }

    if (dom.save) {
      dom.save.addEventListener('click', function () {
        save(true);
      });
    }

    if (dom.undo) {
      dom.undo.addEventListener('click', undo);
    }

    if (dom.redo) {
      dom.redo.addEventListener('click', redo);
    }

    if (dom.showTheme || dom.showPage) {
      var show = function () {
        sectionIndex = null;
        renderNavigator();
        renderProperties();
      };

      if (dom.showTheme) {
        dom.showTheme.addEventListener('click', show);
      }

      if (dom.showPage) {
        dom.showPage.addEventListener('click', show);
      }
    }

    if (dom.addPage) {
      dom.addPage.addEventListener('click', addPage);
    }

    document.querySelectorAll('.devices button').forEach(function (button) {
      button.addEventListener('click', function () {
        document.querySelectorAll('.devices button').forEach(function (other) {
          other.classList.toggle('active', other === button);
        });

        var width = button.getAttribute('data-width');

        if (dom.frame) {
          dom.frame.style.justifyContent = width === '100%' ? 'center' : 'flex-start';
        }

        if (dom.preview) {
          dom.preview.style.width = width === '100%' ? '100%' : width + 'px';
        }
      });
    });

    document.addEventListener('keydown', function (event) {
      var modifier = event.metaKey || event.ctrlKey;

      if (!modifier) {
        return;
      }

      if (event.key === 's') {
        event.preventDefault();
        save(true);
      } else if (event.key === 'z' && event.shiftKey) {
        event.preventDefault();
        redo();
      } else if (event.key === 'z') {
        event.preventDefault();
        undo();
      }
    });

    window.addEventListener('beforeunload', function (event) {
      if (saving) {
        return;
      }

      if (dom.status && dom.status.classList.contains('saved')) {
        return;
      }

      event.preventDefault();
      event.returnValue = '';
    });
  }

  function init() {
    if (!Array.isArray(site.pages) || site.pages.length === 0) {
      return;
    }

    if (dom.addType) {
      Object.keys(definitions).forEach(function (type) {
        var option = document.createElement('option');
        option.value = type;
        option.textContent = definitions[type].label || type;
        dom.addType.appendChild(option);
      });
    }

    bindEvents();
    render();
    status('Siap');
  }

  init();
}());
