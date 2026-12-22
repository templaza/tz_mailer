# TZ Mailer

Newsletter extension for **Joomla 5 and Joomla 6** (PHP 8.1+, MySQL/MariaDB).

It sends email campaigns to Joomla users and to visitors who subscribe through a module. Sending runs in batches from a cron job using Joomla's own mailer, and an AI assistant (Claude or OpenAI) can write the emails for you.

## What is in the package

| Extension | Purpose |
|---|---|
| `com_tz_mailer` | Component: email templates, campaigns, subscribers, sending log, options |
| `mod_tz_mailer_subscribe` | Site module: sign-up form for visitors without an account |
| `plg_console_tzmailer` | Adds `php cli/joomla.php tzmailer:send` for cron jobs |

## Features

- **Drag and drop builder** for email templates: header, hero, column, image, button, social and footer blocks, common colours and font, images from Joomla's media manager, desktop and mobile preview. Emails are built with MJML, so they adapt to phones and to Outlook. Templates can still be written in the Joomla HTML editor instead.
- **Placeholders** in every template: `{name}`, `{email}`, `{username}`, `{site_name}`, `{site_url}`, `{date}`, `{unsubscribe_link}`. Relative image and link paths are made absolute when sending.
- **Write with AI**: describe the email, pick a tone and language, and the AI fills in the subject and HTML body. It can also revise the current draft. Supports Claude (Anthropic Messages API, default model `claude-opus-5-5`) and OpenAI or any OpenAI compatible Chat Completions endpoint. Extra brand instructions can be set in Options.
- **Campaigns** pick a template and the recipients: Joomla user groups (child groups included) and/or confirmed subscribers. Blocked, unactivated and unsubscribed addresses are skipped and each address gets the email once. Campaigns can be tested, sent, paused, resumed and reset to draft.
- **Queue and cron**: emails are queued and sent in batches. The batch size, a pause between emails and the number of retries are set in Options. A file lock stops two runs from overlapping.
- **Secure cron URL** protected by a secret key (generated on install, `hash_equals` check), plus the CLI command.
- **Subscriptions**: double opt-in confirmation email, honeypot field, optional consent checkbox, a personal unsubscribe link and a `List-Unsubscribe` header in every newsletter. Confirm and unsubscribe links are signed with HMAC using the site secret.
- **Sending log** with status, attempts and the last error, retry of failed emails, CSV export of subscribers.
- English and Vietnamese language files.
- Permissions: the standard Joomla actions plus `Send newsletters` and `Use AI writing`.

## Install

1. Build the package: `./build.sh` (needs `zip`). It creates `dist/pkg_tz_mailer_<version>.zip`.
2. In Joomla, go to **System → Install → Extensions** and upload that zip, or run
   `php cli/joomla.php extension:install --path=/path/to/pkg_tz_mailer_1.1.0.zip`.
3. Open **Components → TZ Mailer → Options** to check the sending settings and, if you want AI writing, choose a provider and enter its API key.
4. Publish the **TZ Mailer - Newsletter Subscribe** module in a template position if visitors should be able to subscribe.

## Set up the cron job

The dashboard (**Components → TZ Mailer**) shows the exact lines for your site. Use one of them, for example every 5 minutes:

```cron
# Option 1: Joomla CLI (recommended when you have shell access)
*/5 * * * * php /path/to/joomla/cli/joomla.php tzmailer:send >/dev/null 2>&1

# Option 2: cron URL with the secret key from Options
*/5 * * * * curl -fsS "https://example.com/index.php?option=com_tz_mailer&task=cron.send&key=YOUR_KEY" >/dev/null 2>&1
```

Each run sends up to **Emails per run** messages (default 50). `--limit=N` on the CLI or `&limit=N` on the URL overrides it for one run. The URL answers with JSON, for example `{"success":true,"processed":50,"sent":49,"failed":1,"remaining":120}`. A wrong key gets HTTP 403.

## Sending a newsletter

1. **Email Templates → New**: drag blocks into the email, click an image to choose one from the media manager, double-click text to edit it; or open **Write with AI**, describe it and click **Generate**. Save.
2. **Campaigns → New**: choose the template, the user groups and whether to include subscribers. Save & Close.
3. Select the campaign and click **Send test to me** to check it in your inbox.
4. Select it again and click **Send**. The recipients are fixed at this moment and the cron job sends them in batches. Progress shows in the list; failures are listed in **Sending Log**, where they can be retried.

**Send next batch now** on the dashboard or in the Sending Log runs one batch from the browser, which is handy for testing without cron.

## Development notes

- Source lives in `src/`, one folder per extension; `pkg_tz_mailer.xml` and `pkg_script.php` build the package.
- Releases: publish a GitHub release with a tag such as `v1.1.0`. The `Build release package` workflow writes that version into every manifest, runs `build.sh` and attaches `pkg_tz_mailer_<version>.zip` to the release.
- Namespace: `Templaza\Component\TzMailer`, `Templaza\Module\TzMailerSubscribe`, `Templaza\Plugin\Console\TzMailer`.
- The builder is `media/js/builder.js`. It uses [GrapesJS](https://grapesjs.com) 0.23.9 and [grapesjs-mjml](https://github.com/GrapesJS/mjml) 1.0.8 (BSD-3-Clause, with mjml-browser 4.18.0, MIT), copied unchanged except for the source map comment into `media/vendor`. A template stores the builder's source in `design` and the compiled HTML in `body`, which is what gets sent. HTML templates cannot be converted into blocks.
- The queue, rendering and sending logic is in `src/com_tz_mailer/admin/src/Helper/MailerHelper.php`; the AI calls are in `AiHelper.php`. They use Joomla's HTTP client rather than a vendor SDK so the extension has no Composer dependencies.
- Tested by installing the package on Joomla 5.4.12 and 6.2.2 with error reporting set to maximum, then running the whole flow in a browser (subscribe and confirm, AI panel, template, campaign, test email, queue, cron URL, CLI, SMTP failure and retry, pause/resume, unsubscribe, CSV export).

---

## Hướng dẫn nhanh (Tiếng Việt)

1. Chạy `./build.sh` rồi cài file `dist/pkg_tz_mailer_<version>.zip` trong **Hệ thống → Cài đặt → Tiện ích mở rộng**.
2. Vào **Components → TZ Mailer → Tùy chọn**: chỉnh số thư mỗi lần chạy, mã bảo mật cron, và nhập API key nếu dùng AI (Claude hoặc OpenAI).
3. Thêm cronjob theo dòng lệnh hiển thị trên trang Tổng quan của component (CLI hoặc URL có mã bảo mật).
4. Tạo **Mẫu email** bằng trình kéo thả: kéo khối từ bên trái, bấm vào ảnh để chọn ảnh từ Media, bấm đúp vào chữ để sửa (có thể bấm **Viết bằng AI**), tạo **Chiến dịch**, bấm **Gửi thử cho tôi**, rồi bấm **Gửi**. Cronjob sẽ gửi dần theo từng đợt.
5. Bật module **TZ Mailer - Đăng ký nhận tin** để khách không có tài khoản đăng ký nhận email (có xác nhận qua email và link hủy đăng ký).
6. Phát hành bản mới: tạo Release trên GitHub với tag dạng `v1.1.0`. Workflow sẽ tự cập nhật version, đóng gói và đính kèm file zip vào release.

## License

GNU General Public License version 2 or later.
