/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 *
 * "Write with AI" panel of the email template editor.
 */
((Joomla, document) => {
  'use strict';

  const getEditor = (id) => {
    if (window.TzMailerBuilder && window.TzMailerBuilder.isActive()) {
      return window.TzMailerBuilder;
    }

    if (window.JoomlaEditor && typeof window.JoomlaEditor.get === 'function') {
      const editor = window.JoomlaEditor.get(id);
      if (editor) {
        return editor;
      }
    }

    if (Joomla.editors && Joomla.editors.instances && Joomla.editors.instances[id]) {
      return Joomla.editors.instances[id];
    }

    const textarea = document.getElementById(id);

    return {
      getValue: () => (textarea ? textarea.value : ''),
      setValue: (value) => {
        if (textarea) {
          textarea.value = value;
        }
      },
    };
  };

  document.addEventListener('DOMContentLoaded', () => {
    const options = Joomla.getOptions('com_tz_mailer.ai');
    const button = document.getElementById('tzmailer-ai-generate');

    if (!options || !button) {
      return;
    }

    const status = document.getElementById('tzmailer-ai-status');
    const setStatus = (text, cls) => {
      status.textContent = text;
      status.className = `ms-2 ${cls || ''}`;
    };

    button.addEventListener('click', async () => {
      const prompt = document.getElementById('tzmailer-ai-prompt').value.trim();

      if (!prompt) {
        setStatus(Joomla.Text._('COM_TZ_MAILER_AI_ERROR_EMPTY_PROMPT'), 'text-danger');
        return;
      }

      const editor = getEditor('jform_body');
      const subjectField = document.getElementById('jform_subject');
      const revise = document.getElementById('tzmailer-ai-revise').checked;
      const currentBody = editor.getValue() || '';

      if (!revise && currentBody.replace(/<[^>]*>/g, '').trim() !== ''
        && !window.confirm(Joomla.Text._('COM_TZ_MAILER_AI_CONFIRM_REPLACE'))) {
        return;
      }

      const data = new FormData();
      data.append(options.token, '1');
      data.append('prompt', prompt);
      data.append('body_format', editor === window.TzMailerBuilder ? 'mjml' : 'html');
      data.append('tone', document.getElementById('tzmailer-ai-tone').value);
      data.append('language', document.getElementById('tzmailer-ai-language').value);

      if (revise) {
        data.append('subject', subjectField ? subjectField.value : '');
        data.append('body', currentBody);
      }

      button.disabled = true;
      setStatus(Joomla.Text._('COM_TZ_MAILER_AI_WORKING'), 'text-muted');

      try {
        const response = await fetch(options.url, {
          method: 'POST',
          body: data,
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const json = await response.json();

        if (!json.success || !json.data) {
          throw new Error(json.message || `HTTP ${response.status}`);
        }

        if (subjectField && json.data.subject) {
          subjectField.value = json.data.subject;
        }

        editor.setValue(json.data.body || '');
        setStatus(Joomla.Text._('COM_TZ_MAILER_AI_DONE').replace('%s', json.data.model || ''), 'text-success');
      } catch (error) {
        setStatus(error.message, 'text-danger');
      } finally {
        button.disabled = false;
      }
    });
  });
})(Joomla, document);
