/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 *
 * Drag and drop email builder: GrapesJS for the canvas, MJML for the email markup.
 *
 * The design is stored as JSON: {version, settings, mjml}. Image addresses below the site root are
 * stored without the domain and made absolute when the email is sent, like in the HTML editor.
 */
((Joomla, window, document) => {
  'use strict';

  const t = (key) => Joomla.Text._(`COM_TZ_MAILER_BUILDER_${key}`);
  const escapeHtml = (value) => String(value).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

  const DEFAULT_SETTINGS = {
    bodyBg: '#f1f3f7',
    contentBg: '#ffffff',
    font: 'Arial, Helvetica, sans-serif',
    text: '#1f2937',
    link: '#2563eb',
    buttonBg: '#2563eb',
    buttonText: '#ffffff',
    width: 600,
  };

  // Fonts every mail client has. Web fonts are ignored by Outlook and Gmail.
  const FONTS = [
    ['Arial, Helvetica, sans-serif', 'Arial'],
    ['Verdana, Geneva, sans-serif', 'Verdana'],
    ['Tahoma, Geneva, sans-serif', 'Tahoma'],
    ['Trebuchet MS, Helvetica, sans-serif', 'Trebuchet MS'],
    ['Georgia, Times, serif', 'Georgia'],
    ['Times New Roman, Times, serif', 'Times New Roman'],
    ['Courier New, Courier, monospace', 'Courier New'],
  ];

  // "-noshare" links straight to the address instead of a share dialog. MJML gives every network its colour,
  // the icons are our own (media/images/social) so that emails do not load them from another company's server.
  const NETWORKS = [
    ['facebook-noshare', 'Facebook'], ['x-noshare', 'X'], ['instagram', 'Instagram'], ['youtube', 'YouTube'],
    ['linkedin-noshare', 'LinkedIn'], ['pinterest-noshare', 'Pinterest'], ['github', 'GitHub'], ['vimeo', 'Vimeo'],
    ['medium', 'Medium'], ['web', 'Website'],
  ];

  const IMAGE_FILE = '\\.(?:png|jpe?g|gif|webp|avif|svg|bmp)';

  class EmailBuilder {
    constructor(root, options) {
      this.root = root;
      this.options = options;
      this.siteRoot = options.root;
      this.placeholder = this.siteRoot + options.placeholder;
      this.settings = { ...DEFAULT_SETTINGS };
      this.buildLayout();
      this.buildEditor();
      this.renderSettings();
    }

    /* ---------- Addresses ---------- */

    toAbsolute(mjml) {
      return mjml.replace(
        /(\s(?:src|background-url)=)(["'])(?!https?:|data:|\/\/|\{)([^"']+)\2/gi,
        (match, attr, quote, path) => `${attr}${quote}${this.siteRoot}${path.replace(/^\/+/, '')}${quote}`,
      );
    }

    toRelative(markup) {
      const root = this.siteRoot.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

      return markup.replace(new RegExp(`(["'(])${root}([^"'()]*?${IMAGE_FILE})(?=["')?#])`, 'gi'), '$1$2');
    }

    /* ---------- Layout ---------- */

    buildLayout() {
      const button = (action, icon, label, extra = '') => `<button type="button" class="btn btn-sm btn-outline-secondary" data-action="${action}" title="${escapeHtml(label)}" aria-label="${escapeHtml(label)}"${extra}><span class="fa fa-${icon}" aria-hidden="true"></span></button>`;

      this.root.innerHTML = `
        <div class="tzb-bar">
          <div>${button('undo', 'undo', t('UNDO'))} ${button('redo', 'redo', t('REDO'))}</div>
          <div class="btn-group">
            ${button('desktop', 'desktop', t('DESKTOP'), ' aria-pressed="true"')}
            ${button('mobile', 'mobile-alt', t('MOBILE'), ' aria-pressed="false"')}
          </div>
          <div>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-action="preview"><span class="fa fa-eye" aria-hidden="true"></span> ${escapeHtml(t('PREVIEW'))}</button>
            ${button('fullscreen', 'expand', t('FULLSCREEN'), ' aria-pressed="false"')}
          </div>
        </div>
        <div class="tzb-main">
          <div class="tzb-blocks"></div>
          <div class="tzb-canvas"></div>
          <div class="tzb-side">
            <div class="tzb-tabs">
              <button type="button" data-tab="style" aria-pressed="true">${escapeHtml(t('TAB_STYLE'))}</button>
              <button type="button" data-tab="block" aria-pressed="false">${escapeHtml(t('TAB_BLOCK'))}</button>
            </div>
            <div class="tzb-settings" data-panel="style"></div>
            <div data-panel="block" hidden>
              <p class="tzb-hint">${escapeHtml(t('SELECT_HINT'))}</p>
              <div class="tzb-selected" hidden><strong class="tzb-name"></strong><div class="tzb-traits"></div><div class="tzb-styles"></div></div>
            </div>
          </div>
        </div>`;

      this.root.addEventListener('click', (event) => {
        const action = event.target.closest('[data-action]');
        const tab = event.target.closest('[data-tab]');

        if (action) {
          this.runAction(action.dataset.action);
        } else if (tab) {
          this.showTab(tab.dataset.tab);
        }
      });
    }

    $(selector) {
      return this.root.querySelector(selector);
    }

    showTab(name) {
      this.root.querySelectorAll('[data-tab]').forEach((el) => el.setAttribute('aria-pressed', String(el.dataset.tab === name)));
      this.root.querySelectorAll('[data-panel]').forEach((el) => { el.hidden = el.dataset.panel !== name; });
    }

    runAction(action) {
      const { editor } = this;

      switch (action) {
        case 'undo':
          editor.UndoManager.undo();
          break;
        case 'redo':
          editor.UndoManager.redo();
          break;
        case 'desktop':
        case 'mobile':
          editor.setDevice(action);
          ['desktop', 'mobile'].forEach((name) => this.$(`[data-action="${name}"]`).setAttribute('aria-pressed', String(name === action)));
          break;
        case 'preview':
          this.preview();
          break;
        case 'fullscreen': {
          const on = this.root.classList.toggle('tzb-fullscreen');
          document.body.classList.toggle('tzb-noscroll', on);
          this.$('[data-action="fullscreen"]').setAttribute('aria-pressed', String(on));
          editor.refresh();
          break;
        }
        default:
      }
    }

    /* ---------- Editor ---------- */

    buildEditor() {
      const plugin = window['grapesjs-mjml'].default || window['grapesjs-mjml'];

      this.editor = window.grapesjs.init({
        container: this.$('.tzb-canvas'),
        height: '100%',
        width: 'auto',
        storageManager: false,
        telemetry: false,
        cssIcons: '',
        noticeOnUnload: false,
        panels: { defaults: [] },
        // Images only come from Joomla's media manager: files dropped into the email would be embedded as
        // base64, which Outlook and Gmail do not show.
        assetManager: {
          upload: false,
          dropzone: false,
          embedAsBase64: false,
          custom: { open: (props) => this.pickImage(props), close: () => {} },
        },
        deviceManager: {
          default: 'desktop',
          devices: [{ id: 'desktop', name: 'desktop', width: '' }, { id: 'mobile', name: 'mobile', width: '375px', widthMedia: '480px' }],
        },
        blockManager: { appendTo: this.$('.tzb-blocks') },
        traitManager: { appendTo: this.$('.tzb-traits') },
        styleManager: { appendTo: this.$('.tzb-styles'), sectors: this.styleSectors() },
        selectorManager: { componentFirst: true },
        i18n: {
          messagesAdd: {
            en: {
              styleManager: { fileButton: t('L_CHOOSE') },
              traitManager: { traits: { attributes: { href: { placeholder: 'https://' }, alt: { placeholder: '' } } } },
            },
          },
        },
        plugins: [
          (editor) => plugin(editor, {
            blocks: [],
            resetStyleManager: false,
            resetDevices: false,
            useCustomTheme: false,
            fonts: {},
            imagePlaceholderSrc: this.placeholder,
            columnsPadding: '',
          }),
          (editor) => this.extendComponents(editor),
        ],
      });

      const { editor } = this;

      this.addBlocks();
      this.setupRichText();

      editor.on('component:selected', (component) => {
        const type = component.get('type');
        const visible = type !== 'wrapper' && type !== 'mjml';

        this.$('.tzb-hint').hidden = visible;
        this.$('.tzb-selected').hidden = !visible;
        this.$('.tzb-name').textContent = component.getName();

        if (visible) {
          this.showTab('block');
        }
      });
      editor.on('component:deselected', () => {
        if (!editor.getSelected()) {
          this.$('.tzb-hint').hidden = false;
          this.$('.tzb-selected').hidden = true;
        }
      });
    }

    /**
     * Translated names, only the settings that matter in emails, and safe attribute output.
     */
    extendComponents(editor) {
      const { Components } = editor;
      const chooser = {
        type: 'button',
        name: 'choose',
        label: false,
        text: t('L_CHOOSE'),
        full: true,
        command: (ed) => {
          const target = ed.getSelected();
          ed.AssetManager.open({
            select: (asset, complete) => {
              target.set('src', asset.getSrc());

              if (complete) {
                ed.AssetManager.close();
              }
            },
          });
        },
      };
      const href = { name: 'href', label: t('L_HREF'), placeholder: 'https://' };
      const types = {
        'mj-body': { name: t('N_BODY'), traits: [] },
        'mj-section': {
          name: t('N_SECTION'),
          traits: [{ type: 'checkbox', name: 'full-width', label: t('L_FULL_WIDTH'), valueTrue: 'full-width', valueFalse: '' }],
        },
        'mj-column': { name: t('N_COLUMN'), traits: [] },
        'mj-text': { name: t('B_TEXT'), traits: [] },
        'mj-button': { name: t('B_BUTTON'), traits: [href] },
        'mj-image': { name: t('IMAGE'), traits: [chooser, { name: 'alt', label: t('L_ALT') }, href] },
        'mj-divider': { name: t('B_DIVIDER'), traits: [] },
        'mj-spacer': { name: t('B_SPACER'), traits: [] },
        'mj-navbar': { name: t('N_MENU'), traits: [] },
        'mj-navbar-link': { name: t('N_MENU_LINK'), traits: [href] },
        'mj-social': { name: t('B_SOCIAL'), traits: [] },
        'mj-social-element': {
          name: t('N_SOCIAL_LINK'),
          traits: [{ type: 'select', name: 'name', label: t('L_NETWORK'), options: NETWORKS.map(([id, label]) => ({ id, value: id, label, name: label })) }, href],
        },
      };

      Object.entries(types).forEach(([type, defaults]) => {
        const original = Components.getType(type).model.prototype;
        const escaped = (attributes) => {
          const result = { ...attributes };
          Object.keys(result).forEach((key) => {
            if (typeof result[key] === 'string') {
              // The MJML plugin writes attributes without escaping them.
              result[key] = result[key].replace(/&quot;/g, '"').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }
          });

          if (type === 'mj-social-element' && result.name) {
            result.src = `${this.siteRoot}media/com_tz_mailer/images/social/${result.name.replace('-noshare', '')}.png`;
          }

          if (type === 'mj-section' && result['background-url']) {
            result['background-size'] = result['background-size'] || 'cover';
            result['background-repeat'] = result['background-repeat'] || 'no-repeat';
          }

          return result;
        };

        Components.addType(type, {
          model: {
            defaults,
            getAttrToHTML() {
              return escaped(original.getAttrToHTML.call(this));
            },
            getMjmlAttributes() {
              return escaped(original.getMjmlAttributes.call(this));
            },
          },
        });
      });

      Components.addType('link', { model: { defaults: { name: t('N_LINK'), traits: [href], stylable: ['color', 'font-size', 'font-weight'] } } });
    }

    styleSectors() {
      const px = (property, name, extra = {}) => ({ type: 'number', property, name, units: ['px'], min: 0, ...extra });
      const color = (property, name) => ({ type: 'color', property, name });
      const choice = (property, name, options) => ({ type: 'radio', property, name, options: options.map(([id, label]) => ({ id, label, value: id, name: label })) });
      const align = [['left', t('P_LEFT')], ['center', t('P_CENTER')], ['right', t('P_RIGHT')]];

      return [
        {
          id: 'content',
          name: t('P_CONTENT'),
          open: true,
          properties: [
            {
              type: 'select', property: 'font-family', name: t('S_FONT'), full: true, options: FONTS.map(([id, label]) => ({ id, label, value: id, name: label })),
            },
            px('font-size', t('P_SIZE')),
            choice('font-weight', t('P_WEIGHT'), [['400', t('P_NORMAL')], ['700', t('P_BOLD')]]),
            { type: 'number', property: 'line-height', name: t('P_LINE_HEIGHT'), units: ['', 'px'], step: 0.1, min: 0 },
            color('color', t('P_COLOR')),
            choice('align', t('P_ALIGN'), align),
          ],
        },
        {
          id: 'spacing',
          name: t('P_SPACING'),
          open: true,
          properties: [
            { type: 'number', property: 'width', name: t('P_WIDTH'), units: ['px', '%'], min: 0 },
            px('height', t('P_HEIGHT')),
            px('icon-size', t('P_ICON_SIZE')),
            px('padding-top', t('P_TOP')),
            px('padding-bottom', t('P_BOTTOM')),
            px('padding-left', t('P_PAD_LEFT')),
            px('padding-right', t('P_PAD_RIGHT')),
            choice('vertical-align', t('P_VALIGN'), [['top', '↑'], ['middle', t('P_MIDDLE')], ['bottom', '↓']]),
          ],
        },
        {
          id: 'look',
          name: t('P_LOOK'),
          open: true,
          properties: [
            color('background-color', t('P_BG')),
            color('container-background-color', t('P_BG')),
            { type: 'file', property: 'background-url', name: t('P_BG_IMAGE'), functionName: '', full: true },
            { type: 'number', property: 'border-radius', name: t('P_RADIUS'), units: ['px', '%'], min: 0 },
            color('border-color', t('P_LINE_COLOR')),
            px('border-width', t('P_LINE_WIDTH')),
          ],
        },
      ];
    }

    setupRichText() {
      const rte = this.editor.RichTextEditor;
      const icon = (name) => `<span class="fa fa-${name}" aria-hidden="true"></span>`;

      ['bold', 'italic', 'underline', 'strikethrough', 'link', 'wrap'].forEach((name) => rte.remove(name));

      [['bold', 'R_BOLD'], ['italic', 'R_ITALIC'], ['underline', 'R_UNDERLINE']].forEach(([name, label]) => {
        rte.add(name, { icon: icon(name), attributes: { title: t(label) }, result: (r) => r.exec(name) });
      });
      rte.add('list', { icon: icon('list-ul'), attributes: { title: t('R_LIST') }, result: (r) => r.exec('insertUnorderedList') });
      rte.add('link', {
        icon: icon('link'),
        attributes: { title: t('R_LINK') },
        result: (r) => {
          const selection = r.selection();
          const range = selection.rangeCount ? selection.getRangeAt(0).cloneRange() : null;
          const node = selection.anchorNode;
          const anchor = node && (node.nodeType === 1 ? node : node.parentElement).closest('a');
          const url = window.prompt(t('R_LINK_PROMPT'), anchor ? anchor.getAttribute('href') : 'https://');

          if (url === null) {
            return;
          }

          if (range) {
            selection.removeAllRanges();
            selection.addRange(range);
          }

          const address = url.trim();

          if (anchor) {
            if (address === '' || address === 'https://') {
              anchor.replaceWith(...anchor.childNodes);
            } else {
              anchor.setAttribute('href', address);
            }
          } else if (address !== '' && address !== 'https://') {
            const text = selection.toString() || address;
            r.insertHTML(`<a href="${escapeHtml(address)}" style="color:${this.settings.link}">${escapeHtml(text)}</a>`);
          }
        },
      });
      rte.add('variable', {
        icon: `<select class="gjs-field" aria-label="${escapeHtml(t('R_VARIABLE'))}"><option value="">{…}</option>${this.options.variables
          .filter((name) => name !== '{unsubscribe_link}')
          .map((name) => `<option value="${name}">${name}</option>`).join('')}</select>`,
        event: 'change',
        attributes: { title: t('R_VARIABLE'), style: 'width:auto' },
        result: (r, action) => {
          const select = action.btn.firstChild;
          r.insertHTML(select.value);
          select.value = '';
        },
      });
    }

    /* ---------- Images ---------- */

    /**
     * Opens Joomla's own media field and hands the chosen image to GrapesJS.
     */
    pickImage(props) {
      const field = document.querySelector('#tzmailer-pane-builder joomla-field-media');
      const input = field.querySelector('.field-media-input');

      if (this.onImage) {
        input.removeEventListener('change', this.onImage);
      }

      this.onImage = () => {
        const path = input.value.split('#')[0];

        if (path === '') {
          return;
        }

        input.removeEventListener('change', this.onImage);
        this.onImage = null;

        const src = /^(https?:)?\/\//.test(path)
          ? path
          : this.siteRoot + encodeURI(decodeURI(path.replace(/^\/+/, ''))).replace(/[()']/g, (c) => `%${c.charCodeAt(0).toString(16)}`);

        props.select(this.editor.AssetManager.add({ type: 'image', src }), true);
      };

      input.value = '';
      input.addEventListener('change', this.onImage);
      field.querySelector('.button-select').click();
    }

    /* ---------- Blocks ---------- */

    parts() {
      const s = this.settings;
      const font = `font-family="${s.font}"`;
      const text = (content, extra = '') => `<mj-text ${font} font-size="16px" line-height="1.5" color="${s.text}" ${extra}>${content}</mj-text>`;

      return {
        section: (content, extra = '') => `<mj-section background-color="${s.contentBg}" ${extra}>${content}</mj-section>`,
        column: (content, extra = '') => `<mj-column ${extra}>${content}</mj-column>`,
        text,
        heading: (content, size = 28, extra = '') => `<mj-text ${font} font-size="${size}px" font-weight="700" line-height="1.3" color="${s.text}" ${extra}>${content}</mj-text>`,
        image: (extra = '') => `<mj-image src="${this.placeholder}" alt="" ${extra}></mj-image>`,
        button: (extra = '') => `<mj-button ${font} font-size="16px" background-color="${s.buttonBg}" color="${s.buttonText}" border-radius="6px" href="{site_url}" ${extra}>${escapeHtml(t('T_BUTTON'))}</mj-button>`,
        divider: () => '<mj-divider border-width="1px" border-color="#d9dee7"></mj-divider>',
        spacer: () => '<mj-spacer height="30px"></mj-spacer>',
        social: () => `<mj-social mode="horizontal" icon-size="24px" border-radius="12px" ${font}>${['facebook-noshare', 'x-noshare', 'youtube'].map((name) => `<mj-social-element name="${name}" href="{site_url}"></mj-social-element>`).join('')}</mj-social>`,
        menu: () => `<mj-navbar>${['T_ABOUT', 'T_NEWS', 'T_CONTACT'].map((key) => `<mj-navbar-link ${font} font-size="15px" color="${s.text}" text-transform="none" padding-top="10px" padding-bottom="10px" href="{site_url}">${escapeHtml(t(key))}</mj-navbar-link>`).join('')}</mj-navbar>`,
        footerText: () => `<mj-text ${font} font-size="13px" line-height="1.6" color="#6b7280" align="center">{site_name}<br>${escapeHtml(t('T_REASON'))}<br><a href="{unsubscribe_link}" style="color:${s.link}">${escapeHtml(t('T_UNSUBSCRIBE'))}</a></mj-text>`,
      };
    }

    blockDefinitions() {
      const p = this.parts();
      const title = escapeHtml(t('T_TITLE'));
      const body = escapeHtml(t('T_TEXT'));
      const center = 'align="center"';
      const fluid = 'fluid-on-mobile="true"';
      const card = () => p.column(p.image(fluid) + p.heading(escapeHtml(t('T_ITEM')), 18) + p.text(escapeHtml(t('T_SHORT'))));
      const side = () => p.column(p.heading(title, 22) + p.text(body) + p.button('align="left"'), 'vertical-align="middle"');
      const sideImage = () => p.column(p.image(fluid), 'vertical-align="middle"');

      // [id, category, label, preview, content]
      return [
        ['logo', 'HEADER', 'B_LOGO', 'l', p.section(p.column(p.image('width="160px"')))],
        ['logo-menu', 'HEADER', 'B_LOGO_MENU', 'l/m', p.section(p.column(p.image('width="160px"') + p.menu()))],
        ['hero', 'HERO', 'B_HERO', 'i/h/t/b', p.section(p.column(p.image() + p.heading(title, 30, center) + p.text(body, center) + p.button()))],
        ['hero-title', 'HERO', 'B_HERO_TITLE', 'h/i/t/b', p.section(p.column(p.heading(title, 30, center) + p.image() + p.text(body, center) + p.button()))],
        ['side', 'HERO', 'B_SIDE', 'i|htb', p.section(sideImage() + side())],
        ['side-reverse', 'HERO', 'B_SIDE_REVERSE', 'htb|i', p.section(side() + sideImage())],
        ['col-1', 'SECTIONS', 'B_COL1', 'tt', p.section(p.column(p.text(body)))],
        ['col-2', 'SECTIONS', 'B_COL2', 'tt|tt', p.section(p.column(p.text(body)) + p.column(p.text(body)))],
        ['col-3', 'SECTIONS', 'B_COL3', 'tt|tt|tt', p.section(p.column(p.text(body)) + p.column(p.text(body)) + p.column(p.text(body)))],
        ['cards-2', 'SECTIONS', 'B_CARDS2', 'iht|iht', p.section(card() + card())],
        ['cards-3', 'SECTIONS', 'B_CARDS3', 'iht|iht|iht', p.section(card() + card() + card())],
        ['heading', 'ELEMENTS', 'B_HEADING', 'h', p.heading(title)],
        ['text', 'ELEMENTS', 'B_TEXT', 'tt', p.text(body)],
        ['image', 'ELEMENTS', 'IMAGE', 'i', p.image()],
        ['button', 'ELEMENTS', 'B_BUTTON', 'b', p.button()],
        ['divider', 'ELEMENTS', 'B_DIVIDER', 'd', p.divider()],
        ['spacer', 'ELEMENTS', 'B_SPACER', 's', p.spacer()],
        ['social', 'ELEMENTS', 'B_SOCIAL', 'o', p.social()],
        ['footer', 'FOOTER', 'B_FOOTER', 't', p.section(p.column(p.footerText()))],
        ['footer-social', 'FOOTER', 'B_FOOTER_SOCIAL', 'o/t', p.section(p.column(p.social() + p.footerText()))],
      ];
    }

    addBlocks() {
      this.blockDefinitions().forEach(([id, category, label, preview, content]) => {
        this.editor.Blocks.add(id, {
          label: escapeHtml(t(label)),
          category: { id: category, label: t(`CAT_${category}`), open: true },
          media: EmailBuilder.wireframe(preview),
          content,
          select: true,
          attributes: { title: t(label) },
          onClick: (block) => this.appendBlock(block),
        });
      });
    }

    /**
     * Small drawing of a block: "|" separates columns, "/" is only for readability.
     */
    static wireframe(preview) {
      const columns = preview.replace(/\//g, '').split('|');
      const heights = { i: 18, l: 9, h: 5, t: 6, b: 7, d: 2, s: 12, o: 7, m: 4 };
      const total = Math.max(...columns.map((c) => [...c].reduce((sum, part) => sum + heights[part] + 3, -3)));
      const gap = 5;
      const width = (80 - gap * (columns.length - 1)) / columns.length;
      let shapes = '';

      columns.forEach((column, index) => {
        const x = 10 + index * (width + gap);
        const mid = x + width / 2;
        let y = (56 - [...column].reduce((sum, part) => sum + heights[part] + 3, -3)) / 2;

        [...column].forEach((part) => {
          const rect = (w, h, o, dy = 0, r = 1) => `<rect x="${mid - w / 2}" y="${y + dy}" width="${w}" height="${h}" rx="${r}" opacity="${o}"/>`;

          if (part === 'i') shapes += rect(width, 18, 0.25, 0, 2);
          if (part === 'l') shapes += rect(22, 9, 0.45, 0, 2);
          if (part === 'h') shapes += rect(width * 0.7, 4, 0.8);
          if (part === 't') shapes += rect(width, 2, 0.4) + rect(width * 0.8, 2, 0.4, 4);
          if (part === 'b') shapes += rect(Math.min(26, width * 0.7), 7, 0.9, 0, 2);
          if (part === 'd') shapes += rect(width, 1.5, 0.7);
          if (part === 's') shapes += rect(width, 12, 0.12, 0, 2);
          if (part === 'm') shapes += [-18, 0, 18].map((dx) => `<rect x="${mid + dx - 6}" y="${y}" width="12" height="2.5" rx="1" opacity=".6"/>`).join('');
          if (part === 'o') shapes += [-10, 0, 10].map((dx) => `<circle cx="${mid + dx}" cy="${y + 3.5}" r="3.5" opacity=".6"/>`).join('');
          y += heights[part] + 3;
        });
      });

      return `<svg viewBox="0 0 100 ${Math.max(56, total)}" fill="currentColor" aria-hidden="true">${shapes}</svg>`;
    }

    body() {
      return this.editor.getWrapper().findType('mj-body')[0];
    }

    /**
     * Clicking a block adds it below the selected one, for people who cannot or do not want to drag.
     */
    appendBlock(block) {
      const { editor } = this;
      const content = block.get('content');
      const selected = editor.getSelected();
      const up = (component, type) => (component && component.get('type') !== type ? component.closestType(type) : component);
      const body = this.body();
      let added;

      if (content.startsWith('<mj-section')) {
        const section = up(selected, 'mj-section');
        added = body.append(content, section ? { at: section.index() + 1 } : {});
      } else {
        let column = up(selected, 'mj-column');

        if (!column) {
          const sections = body.findType('mj-section');
          const columns = sections.length ? sections[sections.length - 1].findType('mj-column') : [];
          column = columns[0] || body.append(this.parts().section(this.parts().column('')))[0].findType('mj-column')[0];
        }

        let child = selected;

        while (child && child.parent() && child.parent() !== column) {
          child = child.parent();
        }

        added = column.append(content, child && child.parent() === column ? { at: child.index() + 1 } : {});
      }

      editor.select(added[0]);
      editor.Canvas.scrollTo(added[0], { behavior: 'smooth', block: 'nearest' });
    }

    /* ---------- Email style ---------- */

    renderSettings() {
      const panel = this.$('.tzb-settings');
      const color = (name, label) => `<label class="tzb-field"><span>${escapeHtml(t(label))}</span><input type="color" data-setting="${name}"></label>`;

      panel.innerHTML = `
        <label class="tzb-field"><span>${escapeHtml(t('S_FONT'))}</span><select class="form-select form-select-sm" data-setting="font">${FONTS.map(([value, label]) => `<option value="${value}">${label}</option>`).join('')}</select></label>
        ${color('bodyBg', 'S_BODY_BG')}${color('contentBg', 'S_CONTENT_BG')}${color('text', 'S_TEXT')}${color('link', 'S_LINK')}${color('buttonBg', 'S_BUTTON_BG')}${color('buttonText', 'S_BUTTON_TEXT')}
        <label class="tzb-field"><span>${escapeHtml(t('S_WIDTH'))}</span><input type="number" class="form-control form-control-sm" min="320" max="800" step="10" data-setting="width"></label>
        <p class="tzb-note">${escapeHtml(t('S_NOTE'))}</p>`;

      panel.addEventListener('change', (event) => {
        const { setting } = event.target.dataset;

        if (!setting) {
          return;
        }

        let { value } = event.target;

        if (setting === 'width') {
          value = Math.min(800, Math.max(320, parseInt(value, 10) || DEFAULT_SETTINGS.width));
        }

        const previous = this.settings;
        this.settings = { ...previous, [setting]: value };
        this.applySettings(previous);
        this.showSettings();
      });
      this.showSettings();
    }

    showSettings() {
      this.root.querySelectorAll('[data-setting]').forEach((input) => { input.value = this.settings[input.dataset.setting]; });
    }

    /**
     * Writes the common style into every block that has no own value, that is: the previous common one, or for new
     * content (no previous settings) none or the MJML default.
     */
    applySettings(previous) {
      const s = this.settings;
      const wrapper = this.editor.getWrapper();
      const probe = document.createElement('i').style;
      // Browsers turn the colours of links into rgb(), so compare both sides in the browser's own notation.
      const normalize = (value) => {
        probe.color = '';
        probe.color = value;

        return (probe.color || String(value)).replace(/\s/g, '').toLowerCase();
      };
      const same = (a, b) => normalize(a) === normalize(b);
      const apply = (type, property, key) => wrapper.findType(type).forEach((component) => {
        const current = component.getStyle()[property];

        const isDefault = !current || (!previous && same(current, (component.get('style-default') || {})[property]));

        if ((isDefault || (previous && same(current, previous[key]))) && !(current && same(current, s[key]))) {
          component.addStyle({ [property]: s[key] });
        }
      });

      const body = this.body();

      if (body) {
        body.addStyle({ 'background-color': s.bodyBg, width: `${s.width}px` });
      }

      apply('mj-section', 'background-color', 'contentBg');
      ['mj-text', 'mj-button', 'mj-navbar-link', 'mj-social'].forEach((type) => apply(type, 'font-family', 'font'));
      ['mj-text', 'mj-navbar-link'].forEach((type) => apply(type, 'color', 'text'));
      apply('mj-button', 'background-color', 'buttonBg');
      apply('mj-button', 'color', 'buttonText');
      apply('link', 'color', 'link');
      this.refreshBlocks();
    }

    /**
     * New blocks start with the current common style.
     */
    refreshBlocks() {
      this.blockDefinitions().forEach(([id, , , , content]) => this.editor.Blocks.get(id).set('content', content));
    }

    /* ---------- Load, save, preview ---------- */

    starter() {
      const blocks = Object.fromEntries(this.blockDefinitions().map(([id, , , , content]) => [id, content]));

      return `<mjml><mj-body>${blocks.logo}${blocks.hero}${blocks.footer}</mj-body></mjml>`;
    }

    load(design) {
      this.settings = { ...DEFAULT_SETTINGS, ...(design && design.settings) };

      if (design && design.mjml) {
        this.editor.setComponents(this.toAbsolute(design.mjml));
        this.refreshBlocks();
        this.editor.UndoManager.clear();
      } else {
        this.setMjml(this.starter());
      }

      this.showSettings();
    }

    /**
     * Replaces the email with new content and gives it the common style.
     */
    setMjml(mjml) {
      this.editor.setComponents(mjml.replace(/\ssrc=(["'])placeholder\1/g, ` src="${this.placeholder}"`));
      this.applySettings(null);
      this.editor.UndoManager.clear();
      this.showTab('style');
    }

    getMjml() {
      // Leaves text editing, so that the last typed words are included.
      if (this.editor.getEditing()) {
        this.editor.getEditing().trigger('disable');
      }

      // Browsers write link colours as rgb(), which old Outlook versions do not read.
      return this.editor.runCommand('mjml-code').replace(
        /\brgb\((\d+),\s*(\d+),\s*(\d+)\)/g,
        (match, ...channels) => `#${channels.slice(0, 3).map((c) => Number(c).toString(16).padStart(2, '0')).join('')}`,
      );
    }

    compile(mjml) {
      const result = this.editor.runCommand('mjml-code-to-html', { mjml });

      if (!result || !result.html) {
        throw new Error('MJML');
      }

      return result.html;
    }

    serialize() {
      const mjml = this.getMjml();

      return {
        design: JSON.stringify({ version: 1, settings: this.settings, mjml: this.toRelative(mjml) }),
        html: this.toRelative(this.compile(mjml)),
      };
    }

    preview() {
      const markup = this.compile(this.getMjml());
      const dialog = document.createElement('dialog');
      dialog.className = 'tzb-preview';
      dialog.innerHTML = `
        <div class="tzb-bar">
          <strong>${escapeHtml(t('PREVIEW'))}</strong>
          <div class="btn-group">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-width="100%" aria-pressed="true">${escapeHtml(t('DESKTOP'))}</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-width="375px" aria-pressed="false">${escapeHtml(t('MOBILE'))}</button>
          </div>
          <button type="button" class="btn-close" data-close aria-label="${escapeHtml(Joomla.Text._('JCLOSE'))}"></button>
        </div>
        <iframe sandbox="" title="${escapeHtml(t('PREVIEW'))}"></iframe>`;
      dialog.querySelector('iframe').srcdoc = markup;
      dialog.addEventListener('click', (event) => {
        const width = event.target.closest('[data-width]');

        if (width) {
          dialog.querySelector('iframe').style.width = width.dataset.width;
          dialog.querySelectorAll('[data-width]').forEach((el) => el.setAttribute('aria-pressed', String(el === width)));
        } else if (event.target.closest('[data-close]')) {
          dialog.close();
        }
      });
      dialog.addEventListener('close', () => dialog.remove());
      document.body.appendChild(dialog);
      dialog.showModal();
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    const options = Joomla.getOptions('com_tz_mailer.builder');
    const root = document.getElementById('tzmailer-builder');

    if (!options || !root) {
      return;
    }

    const form = document.getElementById('adminForm');
    const mode = document.getElementById('jform_editor');
    const design = document.getElementById('jform_design');
    const html = document.getElementById('jform_builder_html');
    const panes = { builder: document.getElementById('tzmailer-pane-builder'), html: document.getElementById('tzmailer-pane-html') };
    const hasHtmlContent = mode.value === 'html';
    let builder = null;

    const start = () => {
      if (builder) {
        return;
      }

      try {
        let saved = null;

        if (design.value.trim() !== '') {
          saved = JSON.parse(design.value);
        }

        builder = new EmailBuilder(root, options);
        builder.load(saved);
      } catch (error) {
        builder = null;
        Joomla.renderMessages({ error: [t('ERROR_LOAD').replace('%s', escapeHtml(error.message))] });
      }
    };

    const setMode = (name) => {
      mode.value = name;
      Object.entries(panes).forEach(([key, pane]) => {
        if (pane) {
          pane.hidden = key !== name;
        }
      });

      if (name === 'builder') {
        start();
      }
    };

    document.querySelectorAll('input[name="tzmailer_mode"]').forEach((input) => {
      input.addEventListener('change', () => {
        if (input.value === 'builder' && hasHtmlContent && !builder && !window.confirm(t('CONFIRM_REPLACE'))) {
          document.getElementById('tzmailer-mode-html').checked = true;
          return;
        }

        setMode(input.value);
      });
    });

    form.addEventListener('submit', (event) => {
      const task = form.task.value;

      // Enter in one of the builder's fields must not send the form.
      if (task === '') {
        event.preventDefault();
        return;
      }

      if (mode.value !== 'builder' || task === 'template.cancel') {
        return;
      }

      try {
        if (!builder) {
          throw new Error(t('TAB_STYLE'));
        }

        const result = builder.serialize();
        design.value = result.design;
        html.value = result.html;
      } catch (error) {
        event.preventDefault();
        form.task.value = '';
        Joomla.renderMessages({ error: [t('ERROR_COMPILE').replace('%s', escapeHtml(error.message))] });
      }
    });

    // Used by the "Write with AI" panel.
    window.TzMailerBuilder = {
      isActive: () => mode.value === 'builder' && builder !== null,
      getValue: () => builder.toRelative(builder.getMjml()),
      setValue: (mjml) => {
        if (!/<mj-section[\s>]/i.test(mjml)) {
          throw new Error(Joomla.Text._('COM_TZ_MAILER_AI_ERROR_INVALID'));
        }

        builder.setMjml(builder.toAbsolute(mjml.replace(/\ssrc=(["'])placeholder\1/g, ` src="${options.placeholder}"`)));
      },
    };

    if (mode.value === 'builder') {
      start();
    }
  });
})(Joomla, window, document);
