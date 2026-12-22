<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Writes newsletter emails with Claude (Anthropic) or OpenAI.
 *
 * The calls use Joomla's HTTP client instead of a vendor SDK so the extension stays free of
 * Composer dependencies and one code path can talk to OpenAI-compatible endpoints too.
 */
final class AiHelper
{
    private const ANTHROPIC_URL     = 'https://api.anthropic.com/v1/messages';
    private const ANTHROPIC_VERSION = '2026-10-21';

    /**
     * Models that accept the server-side refusal fallback (`fallbacks: "default"`).
     */
    private const ANTHROPIC_FALLBACK_MODELS = [
        'claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5',
        'claude-fable-5', 'claude-fable-5-1', 'claude-fable-5-2',
    ];

    /**
     * @param   bool  $mjml  Write MJML for the drag and drop builder instead of HTML
     *
     * @return  array{subject: string, body: string, provider: string, model: string}
     *
     * @throws  \RuntimeException
     */
    public static function generate(string $brief, string $tone = '', string $language = '', string $currentSubject = '', string $currentBody = '', bool $mjml = false): array
    {
        $params   = MailerHelper::params();
        $provider = (string) $params->get('ai_provider', 'anthropic');

        if (trim($brief) === '') {
            throw new \RuntimeException(Text::_('COM_TZ_MAILER_AI_ERROR_EMPTY_PROMPT'));
        }

        $system = self::systemPrompt((string) $params->get('ai_instructions', ''), $mjml);
        $user   = self::userPrompt($brief, $tone, $language, $currentSubject, $currentBody, $mjml);

        @set_time_limit(max(60, (int) $params->get('ai_timeout', 180) + 30));

        switch ($provider) {
            case 'anthropic':
                $model  = trim((string) $params->get('anthropic_model', 'claude-opus-5-5')) ?: 'claude-opus-5-5';
                $result = self::callAnthropic((string) $params->get('anthropic_api_key', ''), $model, $system, $user);
                break;

            case 'openai':
                $model  = trim((string) $params->get('openai_model', 'gpt-6.2-sol')) ?: 'gpt-6.2-sol';
                $result = self::callOpenAi(
                    (string) $params->get('openai_api_key', ''),
                    $model,
                    (string) $params->get('openai_base_url', 'https://api.openai.com/v1'),
                    $system,
                    $user
                );
                break;

            default:
                throw new \RuntimeException(Text::_('COM_TZ_MAILER_AI_ERROR_DISABLED'));
        }

        $result['provider'] = $provider;
        $result['model']    = $model;

        return $result;
    }

    private static function systemPrompt(string $extra, bool $mjml): string
    {
        $site = (string) Factory::getApplication()->get('sitename');

        $format = $mjml
            ? <<<'FORMAT'
the email body as MJML 4, starting with <mjml><mj-body> and ending with </mj-body></mjml>. Use only mj-section, mj-column, mj-text, mj-image, mj-button, mj-divider, mj-spacer, mj-social and mj-social-element. Always write a closing tag, also for mj-image, mj-divider and mj-spacer. Put headings in their own mj-text (font-size 28px, or 20px for smaller ones, font-weight 700, line-height 1.3); give other text font-size 16px and line-height 1.5, and the footer 13px. Do not set font-family, and set colours only where the administrator asks for them, because the builder applies the template's own style. Do not use mj-head, mj-raw or <script>. Where an image helps, add an mj-image with src="placeholder" and a short alt text; never invent image addresses, but keep the images of an existing draft.
FORMAT
            : 'the email body as HTML that renders well in common email clients: inline CSS styles, a single centred column at most 600px wide built with tables, web-safe fonts, no <script>, no external stylesheets, no <html>, <head> or <body> tags.';

        $prompt = <<<PROMPT
You write newsletter emails for the website "{$site}". The site administrator describes the email they want, and you write it.

Return the email as JSON with two fields:
- "subject": the subject line, plain text, under 90 characters.
- "body_html": {$format}

You may use these placeholders, which are replaced for each recipient when the email is sent: {name} (recipient's name), {email}, {site_name}, {site_url}, {date}. End the body with a short footer that contains a link whose href is exactly {unsubscribe_link}.

Write in the language the administrator asks for; if none is given, use the language of their request. Do not invent facts, prices, dates or links the administrator did not give; where something is missing, leave a clearly marked placeholder such as [LINK] for them to fill in.
PROMPT;

        if (trim($extra) !== '') {
            $prompt .= "\n\nAdditional instructions from the site owner:\n" . trim($extra);
        }

        return $prompt;
    }

    private static function userPrompt(string $brief, string $tone, string $language, string $subject, string $body, bool $mjml): string
    {
        $parts = ['Request: ' . trim($brief)];

        if (trim($tone) !== '') {
            $parts[] = 'Tone: ' . trim($tone);
        }

        if (trim($language) !== '') {
            $parts[] = 'Language: ' . trim($language);
        }

        if (trim(strip_tags($body)) !== '') {
            $parts[] = "This is the current draft. Revise it according to the request instead of starting over.\nSubject: "
                . trim($subject) . "\nBody " . ($mjml ? 'MJML' : 'HTML') . ":\n" . $body;
        }

        return implode("\n\n", $parts);
    }

    /**
     * @return  array{subject: string, body: string}
     */
    private static function callAnthropic(string $apiKey, string $model, string $system, string $user): array
    {
        if (trim($apiKey) === '') {
            throw new \RuntimeException(Text::_('COM_TZ_MAILER_AI_ERROR_NO_KEY'));
        }

        $payload = [
            'model'         => $model,
            'max_tokens'    => 16000,
            'system'        => $system,
            'messages'      => [['role' => 'user', 'content' => $user]],
            'output_config' => [
                'format' => [
                    'type'   => 'json_schema',
                    'schema' => [
                        'type'                 => 'object',
                        'properties'           => [
                            'subject'   => ['type' => 'string'],
                            'body_html' => ['type' => 'string'],
                        ],
                        'required'             => ['subject', 'body_html'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
        ];

        $headers = [
            'Content-Type'      => 'application/json',
            'x-api-key'         => trim($apiKey),
            'anthropic-version' => self::ANTHROPIC_VERSION,
        ];

        // On a safety decline, let the API retry on a suitable model inside the same call.
        if (\in_array($model, self::ANTHROPIC_FALLBACK_MODELS, true)) {
            $payload['fallbacks']      = 'default';
            $headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
        }

        $data = self::post(self::ANTHROPIC_URL, $payload, $headers);

        $stop = (string) ($data['stop_reason'] ?? '');

        if ($stop === 'refusal') {
            throw new \RuntimeException(Text::_('COM_TZ_MAILER_AI_ERROR_REFUSED'));
        }

        if ($stop === 'max_tokens') {
            throw new \RuntimeException(Text::_('COM_TZ_MAILER_AI_ERROR_TRUNCATED'));
        }

        $text = '';

        foreach ((array) ($data['content'] ?? []) as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= (string) ($block['text'] ?? '');
            }
        }

        return self::parseEmail($text);
    }

    /**
     * @return  array{subject: string, body: string}
     */
    private static function callOpenAi(string $apiKey, string $model, string $baseUrl, string $system, string $user): array
    {
        if (trim($apiKey) === '') {
            throw new \RuntimeException(Text::_('COM_TZ_MAILER_AI_ERROR_NO_KEY'));
        }

        $url = rtrim(trim($baseUrl) ?: 'https://api.openai.com/v1', '/') . '/chat/completions';

        $payload = [
            'model'           => $model,
            'messages'        => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'response_format' => ['type' => 'json_object'],
        ];

        $data = self::post($url, $payload, [
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . trim($apiKey),
        ]);

        $choice = $data['choices'][0] ?? [];

        if (($choice['finish_reason'] ?? '') === 'length') {
            throw new \RuntimeException(Text::_('COM_TZ_MAILER_AI_ERROR_TRUNCATED'));
        }

        if (!empty($choice['message']['refusal'])) {
            throw new \RuntimeException(Text::_('COM_TZ_MAILER_AI_ERROR_REFUSED'));
        }

        return self::parseEmail((string) ($choice['message']['content'] ?? ''));
    }

    /**
     * @param   array<string, mixed>   $payload
     * @param   array<string, string>  $headers
     *
     * @return  array<string, mixed>
     */
    private static function post(string $url, array $payload, array $headers): array
    {
        $timeout = max(10, (int) MailerHelper::params()->get('ai_timeout', 180));

        try {
            $http     = HttpFactory::getHttp([], ['curl', 'stream']);
            $response = $http->post($url, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $headers, $timeout);
        } catch (\Throwable $e) {
            throw new \RuntimeException(Text::sprintf('COM_TZ_MAILER_AI_ERROR_REQUEST', $e->getMessage()), 0, $e);
        }

        $code = (int) $response->getStatusCode();
        $body = (string) $response->getBody();
        $data = json_decode($body, true);

        if ($code < 200 || $code >= 300) {
            $message = \is_array($data) ? (string) ($data['error']['message'] ?? '') : '';

            throw new \RuntimeException(Text::sprintf('COM_TZ_MAILER_AI_ERROR_HTTP', $code, $message !== '' ? $message : mb_substr(strip_tags($body), 0, 300)));
        }

        if (!\is_array($data)) {
            throw new \RuntimeException(Text::_('COM_TZ_MAILER_AI_ERROR_INVALID'));
        }

        return $data;
    }

    /**
     * @return  array{subject: string, body: string}
     */
    private static function parseEmail(string $text): array
    {
        $text = trim($text);

        // Tolerate a fenced code block around the JSON.
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $text, $m)) {
            $text = $m[1];
        }

        $json = json_decode($text, true);

        if (!\is_array($json) || !isset($json['body_html'])) {
            throw new \RuntimeException(Text::_('COM_TZ_MAILER_AI_ERROR_INVALID'));
        }

        $body = (string) $json['body_html'];
        // Never pass scripts or inline event handlers into the editor.
        $body = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $body);
        $body = preg_replace('#\son[a-z]+\s*=\s*(["\']).*?\1#is', '', $body);

        return [
            'subject' => trim((string) ($json['subject'] ?? '')),
            'body'    => trim($body),
        ];
    }
}
